<?php

namespace App\Services;

use App\Dto\Product\StoreProductDto;
use App\Helpers\ImageHandler;
use App\Jobs\ProcessProductImages;
use App\Models\AffiliateCommissionRuleSku;
use App\Models\AffiliateSkuRate;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductSku;
use App\Traits\GeneratesSkuCode;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductService
{
    use GeneratesSkuCode;

    public function __construct(
        private ImageHandler $imageHandler,
    ) {}

    public function getProducts(
        ?string $search,
        int $perPage,
        ?string $categoryId = null,
        ?string $brandId = null,
        ?string $status = null,
        ?float $priceMin = null,
        ?float $priceMax = null,
    ) {
        return Product::query()
            // select eksplisit wajib: scopeSearchTerms menambahkan kolom
            // search_score lewat selectRaw, dan tanpa select dasar kolom itu
            // akan jadi satu-satunya yang diambil.
            ->select('products.*')
            ->with(['category', 'skus', 'brand', 'images' => fn ($q) => $q->orderBy('order')])
            // Logika pencarian sama persis dengan katalog publik — lihat
            // Product::scopeSearchTerms(). online_code khusus admin.
            ->searchTerms($search, ['online_code'])
            ->when($categoryId, fn ($query, $categoryId) => $query->where('category_id', $categoryId))
            ->when($brandId, fn ($query, $brandId) => $query->where('brand_id', $brandId))
            ->when($status, fn ($query, $status) => $query->where('is_active', $status === 'active'))
            ->when($priceMin !== null && $priceMax !== null, fn ($query) => $query->whereHas('skus', fn ($sq) => $sq->whereBetween('price', [$priceMin, $priceMax])))
            ->when($priceMin !== null && $priceMax === null, fn ($query) => $query->whereHas('skus', fn ($sq) => $sq->where('price', '>=', $priceMin)))
            ->when($priceMin === null && $priceMax !== null, fn ($query) => $query->whereHas('skus', fn ($sq) => $sq->where('price', '<=', $priceMax)))
            // Relevansi mendahului urutan terbaru saat ada kata pencarian.
            ->when($search, fn ($query) => $query->orderByDesc('search_score'))
            ->latest()
            ->paginate($perPage)
            ->withQueryString()
            ->through(fn ($product) => [
                'id'            => $product->id,
                'product_code'  => $product->product_code,
                'online_code'   => $product->online_code,
                'name'          => $product->name,
                'slug'          => $product->slug,
                'category'      => $product->category->name ?? 'Uncategorized',
                'category_id'   => $product->category_id,
                'image'         => ImageHandler::firstImagePath($product->images) ?: null,
                'min_price'     => $product->skus->min('price'),
                'max_price'     => $product->skus->max('price'),
                'total_stock'   => $product->skus->sum('stock'),
                'total_variant' => $product->skus->count(),
                'brand'         => $product->brand->name ?? 'No Brand',
                'brand_id'      => $product->brand_id,
                'warranty'      => $product->warranty,
                'tags'          => $product->tags,
                'is_active'     => $product->is_active,
            ]);
    }

    public function findById(string $id)
    {
        return Product::with([
            'category', 'skus.attributeValues.attribute', 'skus.image', 'brand',
            'images' => fn ($q) => $q->orderBy('order'),
        ])->findOrFail($id);
    }

    /**
     * Cek dampak jika brand/category produk diganti: kode online baru dan
     * berapa banyak sku_code yang dipakai oleh aturan komisi affiliate
     * (AffiliateSkuRate / AffiliateCommissionRuleSku menyimpan sku_code
     * sebagai string biasa, bukan foreign key, jadi bisa jadi orphan).
     */
    public function previewCodeChange(string $id, ?string $brandId, string $categoryId): array
    {
        $product = Product::with('skus')->findOrFail($id);

        if ((string) $product->brand_id === (string) $brandId && (string) $product->category_id === (string) $categoryId) {
            return ['changed' => false];
        }

        $brand    = $brandId ? Brand::find($brandId) : null;
        $category = Category::find($categoryId);
        $newCode  = $this->generateProductBaseCode($brand?->name, $category?->name ?? '');

        $skuCodes = $product->skus->pluck('sku_code')->toArray();
        $affectedRules = $skuCodes
            ? AffiliateSkuRate::whereIn('sku_code', $skuCodes)->count()
                + AffiliateCommissionRuleSku::whereIn('sku_code', $skuCodes)->count()
            : 0;

        return [
            'changed'        => true,
            'old_code'       => $product->online_code,
            'new_code'       => $newCode,
            'affected_skus'  => count($skuCodes),
            'affected_rules' => $affectedRules,
        ];
    }

    /**
     * Regenerate online_code produk saat brand/category berubah.
     * action 'keep'    -> sku_code & referensi affiliate lama dibiarkan apa adanya.
     * action lain/null -> sku_code turunan & referensi affiliate ikut dipindah ke kode baru (default, aman).
     */
    public function applyCodeChange(Product $product, ?string $newBrandId, string $newCategoryId, ?string $action): void
    {
        if ((string) $product->brand_id === (string) $newBrandId && (string) $product->category_id === (string) $newCategoryId) {
            return;
        }

        $brand    = $newBrandId ? Brand::find($newBrandId) : null;
        $category = Category::find($newCategoryId);
        $newCode  = $this->generateProductBaseCode($brand?->name, $category?->name ?? '');

        $product->update(['online_code' => $newCode]);

        if ($action === 'keep') return;

        foreach ($product->skus as $sku) {
            // Base code selalu 4 segmen "PRD-BRAND-CATEGORY-NNNN" (skuSlug buang semua
            // karakter non-alfanumerik jadi brand/category tidak pernah mengandung "-"),
            // jadi sisa segmen ke-5 dst selalu variant slug — tidak bergantung pada
            // online_code produk saat ini (yang bisa nyasar kalau sebelumnya "keep").
            $oldSkuCode    = $sku->sku_code;
            $segments      = explode('-', $oldSkuCode);
            $variantSuffix = implode('-', array_slice($segments, 4));
            $newSkuCode    = $variantSuffix !== '' ? "{$newCode}-{$variantSuffix}" : $newCode;

            if ($newSkuCode === $oldSkuCode) continue;

            $sku->update(['sku_code' => $newSkuCode]);
            AffiliateSkuRate::where('sku_code', $oldSkuCode)->update(['sku_code' => $newSkuCode]);
            AffiliateCommissionRuleSku::where('sku_code', $oldSkuCode)->update(['sku_code' => $newSkuCode]);
        }
    }

    public function editProduct(string $id)
    {
        $product = $this->findById($id);

        $attributes = $product->skus->flatMap->attributeValues
            ->groupBy('attribute.name')
            ->map(fn ($values, $name) => [
                'name'   => $name,
                'values' => $values->pluck('value')->unique()->values()->toArray(),
            ])->values()->toArray();

        // If no SKUs yet, fall back to stored attribute_names as empty-value hints
        if (empty($attributes) && ! empty($product->attribute_names)) {
            $attributes = array_map(fn ($name) => ['name' => $name, 'values' => []], $product->attribute_names);
        }

        $productData                       = $product->toArray();
        $productData['attributes']         = $attributes;
        $productData['extra_category_ids'] = $product->extraCategories()->pluck('categories.id')->map(fn ($id) => (string) $id)->all();
        $productData['extra_brand_ids']    = $product->extraBrands()->pluck('brands.id')->map(fn ($id) => (string) $id)->all();

        return $productData;
    }

    public function makePublicSlug(string $name, ?string $excludeId = null): string
    {
        return $this->makeUniqueSlug($name, $excludeId);
    }

    private function makeUniqueSlug(string $name, ?string $excludeId = null): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $i    = 2;
        while (Product::where('slug', $slug)
            ->when($excludeId, fn ($q) => $q->where('id', '!=', $excludeId))
            ->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }
        return $slug;
    }

    public function storeProduct(StoreProductDto $dto)
    {
        $slug = $this->makeUniqueSlug($dto->name);

        $product = DB::transaction(function () use ($dto, $slug) {
            return $this->persistProduct($dto, $slug, array_fill(0, count($dto->images), ''));
        });

        if (! empty($dto->images)) {
            $imageIds     = $product->images->pluck('id')->values()->toArray();
            $pendingPaths = $this->stagePendingFiles($dto->images);
            ProcessProductImages::dispatch($imageIds, $pendingPaths);
        }

        return $product;
    }

    public function updateProduct(StoreProductDto $dto, string $id)
    {
        $product = $this->findById($id);
        $slug    = $this->makeUniqueSlug($dto->name, $id);

        $keepIds        = $dto->existing_image_order;
        $imagesToDelete = $product->images->filter(fn ($img) => ! in_array($img->id, $keepIds));
        $oldPerfPaths   = $this->collectPerformanceImagePaths($product->performance_data);

        $product = DB::transaction(function () use ($id, $dto, $slug, $imagesToDelete) {
            foreach ($imagesToDelete as $img) {
                $img->delete();
            }
            return $this->persistProductUpdate($id, $dto, $slug, array_fill(0, count($dto->images), ''));
        });

        foreach ($imagesToDelete as $img) {
            $this->imageHandler->delete($img->image_path);
        }

        $newPerfPaths = $this->collectPerformanceImagePaths($product->performance_data);
        foreach (array_diff($oldPerfPaths, $newPerfPaths) as $stalePath) {
            $this->imageHandler->delete($stalePath);
        }

        if (! empty($dto->images)) {
            $newImageIds  = $product->images
                ->filter(fn ($img) => $img->image_path === '')
                ->pluck('id')
                ->values()
                ->toArray();
            $pendingPaths = $this->stagePendingFiles($dto->images);
            ProcessProductImages::dispatch($newImageIds, $pendingPaths);
        }

        return $product;
    }

    public function deleteProduct(string $id)
    {
        $product    = $this->findById($id);
        $imagePaths = $product->images->pluck('image_path')->toArray();
        $perfPaths  = $this->collectPerformanceImagePaths($product->performance_data);

        DB::transaction(fn () => $product->delete());

        foreach ($imagePaths as $path) {
            $this->imageHandler->delete($path);
        }
        foreach ($perfPaths as $path) {
            $this->imageHandler->delete($path);
        }
    }

    // ── Move uploaded files to a staging dir so the queue worker can access them
    //    after the HTTP request ends. Uses move_uploaded_file (O(1) rename on same FS).
    private function stagePendingFiles(array $files): array
    {
        $dir = storage_path('app/pending');
        if (! is_dir($dir)) mkdir($dir, 0755, true);

        $paths = [];
        foreach ($files as $file) {
            $ext     = $file->getClientOriginalExtension() ?: 'tmp';
            $moved   = $file->move($dir, Str::random(20) . '.' . $ext);
            $paths[] = $moved->getPathname();
        }

        return $paths;
    }

    private function collectPerformanceImagePaths(?array $data): array
    {
        if (! $data) return [];

        $paths = [];
        foreach (['gaming', 'office', 'editing'] as $type) {
            foreach ($data[$type] ?? [] as $item) {
                $path = $item['image'] ?? null;
                if ($path && ! str_starts_with($path, 'data:')) {
                    $paths[] = $path;
                }
            }
        }
        return $paths;
    }

    private function handleBase64PerformanceImages(?array $data): ?array
    {
        if (! $data) return null;

        foreach (['gaming', 'office', 'editing'] as $type) {
            foreach ($data[$type] ?? [] as $index => $item) {
                if (isset($item['image']) && str_starts_with($item['image'], 'data:image/')) {
                    $parts = explode(',', $item['image']);
                    if (count($parts) < 2) continue;

                    $content = base64_decode($parts[1]);
                    if (! $content) continue;

                    preg_match('/data:image\/(.*?);base64/', $item['image'], $matches);
                    $ext = $matches[1] ?? 'png';
                    if ($ext === 'jpeg') $ext = 'jpg';

                    $path = 'products/performance/' . Str::random(20) . ".{$ext}";
                    Storage::disk('public')->put($path, $content);

                    $data[$type][$index]['image'] = $path;
                }
            }
        }

        return $data;
    }

    private function persistProduct(StoreProductDto $dto, string $slug, array $uploadedImages): Product
    {
        $brand    = $dto->brand_id ? Brand::find($dto->brand_id) : null;
        $category = Category::find($dto->category_id);
        $baseCode = $this->generateProductBaseCode($brand?->name, $category?->name ?? '');

        $performanceData = $this->handleBase64PerformanceImages($dto->performance_data);

        $product = Product::create([
            'category_id'       => $dto->category_id,
            'product_code'      => $dto->product_code,
            'online_code'       => $baseCode,
            'name'              => $dto->name,
            'slug'              => $slug,
            'brand_id'          => $dto->brand_id,
            'description'       => $dto->description,
            'specifications'    => $dto->specifications,
            'short_description' => $dto->short_description,
            'warranty'          => $dto->warranty,
            'installment_note'  => $dto->installment_note,
            'tags'              => $dto->tags,
            'performance_data'  => $performanceData,
            'is_active'         => $dto->is_active,
        ]);

        foreach ($uploadedImages as $order => $path) {
            $product->images()->create(['image_path' => $path, 'order' => $order]);
        }

        $imageIds     = $product->images->pluck('id')->values()->toArray();
        $attributeMap = $this->buildAttributeMap($dto->attributes ?? []);

        foreach ($dto->skus as $skuData) {
            $variantValues = array_values($skuData['variant_values'] ?? []);
            $skuCode       = $this->generateUniqueSkuCode(
                $dto->name, $brand?->name, $category?->name ?? '', $variantValues, $baseCode,
            );

            $imageId = $skuData['image_id'] ?? null ?: null;
            if (! $imageId && isset($skuData['image_index'])) {
                $imageId = $imageIds[$skuData['image_index']] ?? null;
            }

            $sku = $product->skus()->create([
                'sku_code'      => $skuCode,
                'image_id'      => $imageId,
                'warehouse_sku' => $skuData['warehouse_sku'] ?? null ?: null,
                'price'         => $skuData['price'],
                'stock'         => $skuData['stock'],
                'weight'        => $skuData['weight'],
                'length'        => $skuData['length'] ?? null,
                'width'         => $skuData['width'] ?? null,
                'height'        => $skuData['height'] ?? null,
            ]);

            foreach ($skuData['variant_values'] ?? [] as $attrName => $value) {
                if (isset($attributeMap[$attrName])) {
                    $sku->attributeValues()->create([
                        'attribute_id' => $attributeMap[$attrName],
                        'value'        => $value,
                    ]);
                }
            }
        }

        $product->syncExtras($dto->extra_category_ids, $dto->extra_brand_ids);

        return $product->load(['skus.attributeValues', 'images', 'category']);
    }

    /**
     * Terapkan satu set nilai yang sama ke banyak produk sekaligus. Key yang
     * tidak ada di $updates tidak disentuh. Kalau category_id / brand_id ikut
     * berubah, online_code & sku_code turunan di-regenerate seperti edit satuan.
     */
    public function bulkSetUniform(array $ids, array $updates): void
    {
        $touchesCode = array_key_exists('category_id', $updates) || array_key_exists('brand_id', $updates);

        foreach (Product::with('skus')->whereIn('id', $ids)->get() as $product) {
            if ($touchesCode) {
                $this->applyCodeChange(
                    $product,
                    array_key_exists('brand_id', $updates) ? $updates['brand_id'] : $product->brand_id,
                    (string) ($updates['category_id'] ?? $product->category_id),
                    null,
                );
            }

            $product->update($updates);
        }
    }

    private function persistProductUpdate(string $id, StoreProductDto $dto, string $slug, array $uploadedImages): Product
    {
        $product = Product::with('skus')->findOrFail($id);

        $this->applyCodeChange($product, $dto->brand_id, $dto->category_id, $dto->code_change_action);

        $performanceData = $this->handleBase64PerformanceImages($dto->performance_data);

        $product->update([
            'category_id'       => $dto->category_id,
            'product_code'      => $dto->product_code,
            'name'              => $dto->name,
            'slug'              => $slug,
            'brand_id'          => $dto->brand_id,
            'description'       => $dto->description,
            'specifications'    => $dto->specifications,
            'short_description' => $dto->short_description,
            'warranty'          => $dto->warranty,
            'installment_note'  => $dto->installment_note,
            'tags'              => $dto->tags,
            'is_active'         => $dto->is_active,
            'performance_data'  => $performanceData,
        ]);

        $existingOrder = $dto->existing_image_order;
        foreach ($existingOrder as $order => $imageId) {
            $product->images()->where('id', $imageId)->update(['order' => $order]);
        }

        $newImageIds = [];
        if (! empty($uploadedImages)) {
            $nextOrder = count($existingOrder);
            foreach ($uploadedImages as $path) {
                $img           = $product->images()->create(['image_path' => $path, 'order' => $nextOrder++]);
                $newImageIds[] = $img->id;
            }
        }

        $product->refresh();
        $brand    = $product->brand;
        $category = $product->category;

        $submittedSkuIds = collect($dto->skus)->pluck('id')->filter()->values()->toArray();
        $product->skus()
            ->when(! empty($submittedSkuIds), fn ($q) => $q->whereNotIn('id', $submittedSkuIds))
            ->delete();

        $attributeMap = $this->buildAttributeMap($dto->attributes ?? []);

        foreach ($dto->skus as $skuData) {
            $imageId = $skuData['image_id'] ?? null ?: null;
            if (! $imageId && isset($skuData['image_index'])) {
                $imageId = $newImageIds[$skuData['image_index']] ?? null;
            }

            if (! empty($skuData['id'])) {
                $sku = $product->skus()->where('id', $skuData['id'])->first();
                if ($sku) {
                    $sku->update([
                        'image_id'      => $imageId,
                        'warehouse_sku' => $skuData['warehouse_sku'] ?? null ?: null,
                        'price'         => $skuData['price'],
                        'stock'         => $skuData['stock'],
                        'weight'        => $skuData['weight'],
                        'length'        => $skuData['length'] ?? null,
                        'width'         => $skuData['width'] ?? null,
                        'height'        => $skuData['height'] ?? null,
                    ]);
                    $sku->attributeValues()->delete();
                    foreach ($skuData['variant_values'] ?? [] as $attrName => $value) {
                        if (isset($attributeMap[$attrName])) {
                            $sku->attributeValues()->create([
                                'attribute_id' => $attributeMap[$attrName],
                                'value'        => $value,
                            ]);
                        }
                    }
                }
            } else {
                $variantValues = array_values($skuData['variant_values'] ?? []);
                $skuCode       = $this->generateUniqueSkuCode(
                    $dto->name, $brand?->name, $category?->name ?? '', $variantValues, $product->online_code,
                );

                $sku = $product->skus()->create([
                    'sku_code'      => $skuCode,
                    'image_id'      => $imageId,
                    'warehouse_sku' => $skuData['warehouse_sku'] ?? null ?: null,
                    'price'         => $skuData['price'],
                    'stock'         => $skuData['stock'],
                    'weight'        => $skuData['weight'],
                    'length'        => $skuData['length'] ?? null,
                    'width'         => $skuData['width'] ?? null,
                    'height'        => $skuData['height'] ?? null,
                ]);

                foreach ($skuData['variant_values'] ?? [] as $attrName => $value) {
                    if (isset($attributeMap[$attrName])) {
                        $sku->attributeValues()->create([
                            'attribute_id' => $attributeMap[$attrName],
                            'value'        => $value,
                        ]);
                    }
                }
            }
        }

        $product->syncExtras($dto->extra_category_ids, $dto->extra_brand_ids);

        return $product->load(['skus.attributeValues', 'images', 'category']);
    }

    private function buildAttributeMap(array $attributes): array
    {
        $map = [];
        foreach ($attributes as $attr) {
            $attribute      = ProductAttribute::firstOrCreate(['name' => $attr['name']]);
            $map[$attr['name']] = $attribute->id;
        }
        return $map;
    }
}
