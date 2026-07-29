<?php

namespace App\Http\Controllers;

use App\Helpers\ImageHandler;
use App\Http\Requests\Product\StoreProductRequest;
use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\BrandService;
use App\Services\CategoryService;
use App\Services\ProductService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ProductController extends Controller implements HasMiddleware
{
    public function __construct(
        private ProductService $service,
        private CategoryService $categoryService,
        private BrandService $brandService
    ){}

    public static function middleware(): array
    {
        return [
            new Middleware('can:product-page', only: ['index']),
            new Middleware('can:product-create', only: ['create', 'store']),
            new Middleware('can:product-edit', only: ['edit', 'update', 'toggleStatus', 'bulkToggleStatus', 'bulkUpdateProducts', 'bulkSetUniform', 'bulkEditPage', 'deleteProductImage', 'addProductImage', 'previewCodeChange']),
            new Middleware('can:product-delete', only: ['destroy', 'bulkDestroy']),
        ];
    }

    public function index(Request $request)
    {
        $search  = $request->input('search', null);
        $perPage = (int) $request->input('per_page', 10);

        $products   = $this->service->getProducts(
            $search,
            $perPage,
            $request->input('category_id', null),
            $request->input('brand_id', null),
            $request->input('status', null),
        );
        $brands     = $this->brandService->getAllBrands()->map(fn ($b) => ['id' => $b->id, 'name' => $b->name]);
        $categories = $this->categoryService->getFirstLevelChildren()->map(fn ($c) => ['id' => $c->id, 'name' => $c->name]);

        return Inertia::render('master/product/Index', [
            'products'   => $products,
            'brands'     => $brands,
            'categories' => $categories,
            'filters'    => $request->only(['search', 'category_id', 'brand_id', 'status']),
        ]);
    }

    public function create()
    {
        $categories = $this->categoryService->getParents();
        $brands     = $this->brandService->getAllBrands();
        $tags       = $this->getExistingTags();

        return Inertia::render('master/product/Form', [
            'categories' => $categories,
            'brands'     => $brands,
            'existingTags' => $tags,
        ]);
    }

    public function getSkusForBulkEdit(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse
    {
        $ids  = $request->validate(['ids' => ['required', 'array'], 'ids.*' => ['string']])['ids'];
        $skus = \App\Models\ProductSku::with('product:id,name,product_code')
            ->whereIn('product_id', $ids)
            ->get()
            ->map(fn ($s) => [
                'id'           => $s->id,
                'product_id'   => $s->product_id,
                'product_name' => $s->product->name ?? '-',
                'product_code' => $s->product->product_code ?? null,
                'sku_code'     => $s->sku_code,
                'warehouse_sku'=> $s->warehouse_sku,
                'price'        => (float) $s->price,
                'stock'        => (int) $s->stock,
                'weight'       => (float) $s->weight,
                'length'       => $s->length ? (float) $s->length : null,
                'width'        => $s->width  ? (float) $s->width  : null,
                'height'       => $s->height ? (float) $s->height : null,
            ]);

        return response()->json(['skus' => $skus]);
    }

    public function bulkUpdateSkus(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse
    {
        $data = $request->validate([
            'skus'                 => ['required', 'array'],
            'skus.*.id'            => ['required', 'string', 'exists:product_skus,id'],
            'skus.*.price'         => ['required', 'numeric', 'min:0'],
            'skus.*.stock'         => ['required', 'integer', 'min:0'],
            'skus.*.weight'        => ['required', 'numeric', 'min:1'],
            'skus.*.length'        => ['nullable', 'numeric', 'min:0'],
            'skus.*.width'         => ['nullable', 'numeric', 'min:0'],
            'skus.*.height'        => ['nullable', 'numeric', 'min:0'],
            'skus.*.warehouse_sku' => ['nullable', 'string', 'max:100'],
        ]);

        // Cek duplikat warehouse_sku dalam request yang sama
        $submitted = array_filter(array_column($data['skus'], 'warehouse_sku'));
        if (count($submitted) !== count(array_unique($submitted))) {
            return response()->json([
                'message' => 'SKU gudang (warehouse SKU) tidak boleh duplikat.',
            ], 422);
        }

        // Cek uniqueness ke DB per SKU, ignore ID SKU itu sendiri
        foreach ($data['skus'] as $index => $skuData) {
            $wh = $skuData['warehouse_sku'] ?? null;
            if (! $wh) continue;

            $conflict = \App\Models\ProductSku::where('warehouse_sku', $wh)
                ->where('id', '!=', $skuData['id'])
                ->exists();

            if ($conflict) {
                return response()->json([
                    'message' => "SKU gudang \"{$wh}\" sudah digunakan oleh SKU lain.",
                ], 422);
            }
        }

        foreach ($data['skus'] as $skuData) {
            \App\Models\ProductSku::where('id', $skuData['id'])->update([
                'price'         => $skuData['price'],
                'stock'         => $skuData['stock'],
                'weight'        => $skuData['weight'],
                'length'        => $skuData['length'] ?? null,
                'width'         => $skuData['width'] ?? null,
                'height'        => $skuData['height'] ?? null,
                'warehouse_sku' => $skuData['warehouse_sku'] ?? null ?: null,
            ]);
        }

        ActivityLog::record('product', 'bulk_update', "Bulk update harga/stok " . count($data['skus']) . " SKU produk");

        return response()->json(['success' => true, 'updated' => count($data['skus'])]);
    }

    public function store(StoreProductRequest $request)
    {
        try {
            $product = $this->service->storeProduct($request->toDto());
            ActivityLog::record('product', 'create', "Membuat produk: {$request->name}", Product::class, $product->id, $request->name);
            return redirect()->route('master.products.index')->with('success', 'Produk berhasil ditambahkan');
        } catch (\Throwable $th) {
            Log::error('Error when create product: ' . $th->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat menambahkan produk');
        }
    }

    public function show(string $id)
    {
        try {
            $product = $this->service->findById($id);

            return Inertia::render('master/product/Show', [
                'product' => $product,
            ]);
        } catch (\Throwable $th) {
            Log::error('Error when show product: ' . $th->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat menampilkan produk');
        }
    }

    public function edit(string $id)
    {
        try {
            $product    = $this->service->editProduct($id);
            $categories = $this->categoryService->getParents();
            $brands     = $this->brandService->getAllBrands();
            $tags       = $this->getExistingTags();

            return Inertia::render('master/product/Form', [
                'categories'   => $categories,
                'brands'       => $brands,
                'product'      => $product,
                'existingTags' => $tags,
            ]);
        } catch (\Throwable $th) {
            Log::error('Error when edit product: ' . $th->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat menampilkan produk');
        }
    }

    private function getExistingTags(): array
    {
        return Product::whereNotNull('tags')
            ->get()
            ->pluck('tags')
            ->flatten()
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->toArray();
    }

    public function bulkEditPage(Request $request)
    {
        $ids = $request->validate(['ids' => 'required|array', 'ids.*' => 'string'])['ids'];
        $fields = $request->input('fields', []);

        $products = Product::whereIn('id', $ids)
            ->with([
                'images'                              => fn ($q) => $q->orderBy('order'),
                'skus.attributeValues.attribute',
            ])
            ->get()
            ->map(function ($p) {
                $attrs = $p->skus->flatMap->attributeValues
                    ->groupBy('attribute.name')
                    ->map(fn ($vals, $name) => [
                        'name'   => $name,
                        'values' => $vals->pluck('value')->unique()->values()->toArray(),
                    ])->values()->toArray();

                if (empty($attrs) && ! empty($p->attribute_names)) {
                    $attrs = array_map(fn ($n) => ['name' => $n, 'values' => []], $p->attribute_names);
                }

                return [
                    'id'                => $p->id,
                    'product_code'      => $p->product_code,
                    'online_code'       => $p->online_code,
                    'name'              => $p->name,
                    'category_id'       => (string) $p->category_id,
                    'brand_id'          => $p->brand_id ? (string) $p->brand_id : null,
                    'short_description' => $p->short_description ?? '',
                    'description'       => $p->description ?? '',
                    'warranty'          => $p->warranty ?? '',
                    'tags'              => $p->tags ?? [],
                    'is_active'         => (bool) $p->is_active,
                    'specifications'    => $p->specifications ?? [],
                    'performance_data'  => $p->performance_data ?? ['gaming' => [], 'office' => [], 'editing' => []],
                    'attributes'        => $attrs,
                    'images'            => $p->images->map(fn ($img) => [
                        'id'         => $img->id,
                        'image_path' => $img->image_path,
                        'url'        => $img->image_path ? asset('storage/' . $img->image_path) : null,
                        'order'      => $img->order,
                    ]),
                ];
            });

        return Inertia::render('master/product/BulkEdit', [
            'products'     => $products,
            'categories'   => $this->categoryService->getParents()->map(fn ($c) => ['id' => (string) $c->id, 'name' => $c->name]),
            'brands'       => $this->brandService->getAllBrands()->map(fn ($b) => ['id' => (string) $b->id, 'name' => $b->name]),
            'existingTags' => $this->getExistingTags(),
            'fields'       => $fields,
            'uniform'      => $request->boolean('uniform'),
        ]);
    }

    public function deleteProductImage(Request $request, string $image)
    {
        $img = ProductImage::findOrFail($image);
        ImageHandler::delete($img->image_path);
        $img->delete();
        return response()->json(['success' => true]);
    }

    public function addProductImage(Request $request, Product $product)
    {
        $request->validate(['image' => 'required|file|mimes:jpg,jpeg,png,gif,webp|max:10240']);
        $path  = ImageHandler::upload($request->file('image'), 'products');
        $order = ($product->images()->max('order') ?? -1) + 1;
        $img   = $product->images()->create(['image_path' => $path, 'order' => $order]);
        return response()->json([
            'id'         => $img->id,
            'image_path' => $path,
            'url'        => asset('storage/' . $path),
            'order'      => $order,
        ]);
    }

    public function previewCodeChange(Request $request, string $id)
    {
        $data = $request->validate([
            'brand_id'    => ['nullable', 'exists:brands,id'],
            'category_id' => ['required', 'exists:categories,id'],
        ]);

        return response()->json(
            $this->service->previewCodeChange($id, $data['brand_id'] ?? null, $data['category_id'])
        );
    }

    public function update(StoreProductRequest $request, string $id)
    {
        try {
            $this->service->updateProduct($request->toDto(), $id);
            ActivityLog::record('product', 'update', "Mengubah produk: {$request->name}", Product::class, $id, $request->name);
            return redirect()->route('master.products.index')->with('success', 'Produk berhasil diperbarui');
        } catch (\Throwable $th) {
            Log::error('Error when update product: ' . $th->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat memperbarui produk');
        }
    }

    public function bulkDestroy(Request $request)
    {
        $ids = $request->validate(['ids' => ['required', 'array'], 'ids.*' => ['string', 'exists:products,id']])['ids'];

        foreach ($ids as $id) {
            $this->service->deleteProduct($id);
        }

        ActivityLog::record('product', 'bulk_delete', 'Menghapus ' . count($ids) . ' produk sekaligus');
        return response()->json(['success' => true]);
    }

    public function toggleStatus(string $id)
    {
        $product = Product::findOrFail($id);
        $product->update(['is_active' => ! $product->is_active]);
        return back()->with('success', $product->is_active ? 'Produk diaktifkan.' : 'Produk dinonaktifkan.');
    }

    private const BULK_FIELD_LABELS = [
        'product_code'      => 'Kode toko',
        'name'              => 'Nama produk',
        'brand_id'          => 'Brand',
        'category_id'       => 'Kategori',
        'warranty'          => 'Garansi',
        'tags'              => 'Tag',
        'short_description' => 'Deskripsi singkat',
        'description'       => 'Deskripsi',
        'is_active'         => 'Status aktif',
        'specifications'    => 'Spesifikasi',
        'performance_data'  => 'Data performa',
        'performance'       => 'Data performa',
        'attribute_names'   => 'Nama atribut',
    ];

    /**
     * Ubah "products.495.attribute_names.1" jadi pesan yang menyebut produknya.
     * Tanpa ini admin cuma dapat nomor indeks dan tidak tahu baris mana yang salah.
     */
    private function bulkErrorMessage(array $errors, array $rows): string
    {
        $key = (string) array_key_first($errors);
        $msg = $errors[$key][0] ?? 'Data tidak valid.';

        if (preg_match('/^products\.(\d+)\.([a-z_]+)/', $key, $m)) {
            $name  = $rows[$m[1]]['name'] ?? 'produk #' . ($m[1] + 1);
            $label = self::BULK_FIELD_LABELS[$m[2]] ?? $m[2];
            $msg   = str_replace($key, $label, $msg);

            return "\"{$name}\" — {$msg}";
        }

        return $msg;
    }

    public function bulkUpdateProducts(Request $request)
    {
        $rows      = $request->input('products', []);
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'products'                                     => ['required', 'array'],
            'products.*.id'                                => ['required', 'string', 'exists:products,id'],
            'products.*.product_code'                      => ['nullable', 'string', 'max:30'],
            'products.*.name'                              => ['required', 'string', 'max:255'],
            'products.*.brand_id'                          => ['nullable', 'string', 'exists:brands,id'],
            'products.*.category_id'                       => ['nullable', 'string', 'exists:categories,id'],
            'products.*.warranty'                          => ['nullable', 'string', 'max:100'],
            'products.*.tags'                              => ['nullable', 'string'],
            'products.*.short_description'                 => ['nullable', 'string'],
            'products.*.description'                       => ['nullable', 'string'],
            'products.*.is_active'                         => ['nullable', 'boolean'],
            'products.*.specifications'                    => ['nullable', 'array'],
            'products.*.specifications.*.section'          => ['nullable', 'string', 'max:255'],
            'products.*.specifications.*.rows'             => ['nullable', 'array'],
            'products.*.specifications.*.rows.*.label'     => ['nullable', 'string', 'max:255'],
            'products.*.specifications.*.rows.*.value'     => ['nullable', 'string', 'max:1000'],
            'products.*.performance_data'                  => ['nullable', 'array'],
            'products.*.attribute_names'                   => ['nullable', 'array'],
            // Ikut lebar kolom product_attributes.name (varchar 255). Batas 100 di sini
            // pernah menolak seluruh batch gara-gara nama atribut lama hasil import.
            'products.*.attribute_names.*'                 => ['nullable', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => $this->bulkErrorMessage($validator->errors()->toArray(), $rows),
                'errors'  => $validator->errors()->toArray(),
            ], 422);
        }

        $data = $validator->validated();

        // Cek duplikat product_code dalam satu request
        $codes = array_filter(array_column($data['products'], 'product_code'));
        if (count($codes) !== count(array_unique($codes))) {
            return response()->json(['message' => 'Kode toko tidak boleh duplikat dalam satu batch.'], 422);
        }

        // Cek uniqueness ke DB (ignore ID produk itu sendiri)
        $ids = array_column($data['products'], 'id');
        foreach ($data['products'] as $row) {
            $code = $row['product_code'] ?? null;
            if (! $code) continue;
            if (Product::where('product_code', $code)->whereNotIn('id', [$row['id']])->exists()) {
                return response()->json(['message' => "Kode toko '{$code}' sudah digunakan produk lain."], 422);
            }
        }

        foreach ($data['products'] as $row) {
            $product = Product::findOrFail($row['id']);

            $slug = $row['name'] !== $product->name
                ? $this->service->makePublicSlug($row['name'], $product->id)
                : $product->slug;

            $tags = ! empty($row['tags'])
                ? array_values(array_filter(array_map('trim', explode(',', $row['tags']))))
                : null;

            $attrNames = ! empty($row['attribute_names'])
                ? array_values(array_filter(array_map('trim', $row['attribute_names'])))
                : null;

            $updates = [
                'product_code'      => $row['product_code'] ?: null,
                'name'              => $row['name'],
                'slug'              => $slug,
                'brand_id'          => $row['brand_id'] ?: null,
                'warranty'          => $row['warranty'] ?: null,
                'tags'              => $tags,
                'short_description' => $row['short_description'] ?: null,
                'description'       => $row['description'] ?: null,
                'is_active'         => $row['is_active'] ?? $product->is_active,
                'specifications'    => ! empty($row['specifications']) ? $row['specifications'] : null,
                'performance_data'  => ! empty($row['performance_data']) ? $row['performance_data'] : null,
                'attribute_names'   => $attrNames,
            ];
            if (! empty($row['category_id'])) {
                $updates['category_id'] = $row['category_id'];
            }

            $product->update($updates);
        }

        return response()->json(['success' => true]);
    }

    /**
     * Kolom yang boleh disamakan ke semua produk sekaligus, dipetakan dari key
     * field di UI ke kolom tabel. Nama & kode toko tidak masuk (harus unik),
     * begitu juga gambar & varian (isinya per-produk).
     */
    private const UNIFORM_COLUMNS = [
        'category_id'       => 'category_id',
        'brand_id'          => 'brand_id',
        'warranty'          => 'warranty',
        'tags'              => 'tags',
        'is_active'         => 'is_active',
        'short_description' => 'short_description',
        'description'       => 'description',
        'specifications'    => 'specifications',
        'performance'       => 'performance_data',
    ];

    public function bulkSetUniform(Request $request)
    {
        $fields = array_intersect(
            (array) $request->input('fields', []),
            array_keys(self::UNIFORM_COLUMNS),
        );

        if (empty($fields)) {
            return response()->json(['message' => 'Tidak ada kolom yang bisa disamakan.'], 422);
        }

        $required = fn (string $f) => Rule::requiredIf(in_array($f, $fields, true));

        $data = $request->validate([
            'ids'                                    => ['required', 'array'],
            'ids.*'                                  => ['string', 'exists:products,id'],
            'values'                                 => ['required', 'array'],
            // Kategori wajib terisi kalau dipilih — kolomnya not-null di DB.
            'values.category_id'                     => [$required('category_id'), 'nullable', 'string', 'exists:categories,id'],
            'values.brand_id'                        => ['nullable', 'string', 'exists:brands,id'],
            'values.warranty'                        => ['nullable', 'string', 'max:100'],
            'values.tags'                            => ['nullable', 'array'],
            'values.tags.*'                          => ['string', 'max:100'],
            'values.is_active'                       => ['nullable', 'boolean'],
            'values.short_description'               => ['nullable', 'string'],
            'values.description'                     => ['nullable', 'string'],
            'values.specifications'                  => ['nullable', 'array'],
            'values.specifications.*.section'        => ['nullable', 'string', 'max:255'],
            'values.specifications.*.rows'           => ['nullable', 'array'],
            'values.specifications.*.rows.*.label'   => ['nullable', 'string', 'max:255'],
            'values.specifications.*.rows.*.value'   => ['nullable', 'string', 'max:1000'],
            'values.performance_data'                => ['nullable', 'array'],
        ]);

        $updates = [];
        foreach ($fields as $field) {
            $column = self::UNIFORM_COLUMNS[$field];
            $value  = $data['values'][$field === 'performance' ? 'performance_data' : $field] ?? null;

            $updates[$column] = match ($column) {
                'is_active' => (bool) $value,
                'tags', 'specifications', 'performance_data' => ! empty($value) ? $value : null,
                'brand_id'  => $value ?: null,
                default     => $value !== '' ? $value : null,
            };
        }

        $this->service->bulkSetUniform($data['ids'], $updates);

        $labels = implode(', ', array_map(fn ($f) => self::BULK_FIELD_LABELS[$f] ?? $f, $fields));
        ActivityLog::record('product', 'bulk_update', "Samakan {$labels} untuk " . count($data['ids']) . ' produk');

        return response()->json(['success' => true]);
    }

    public function bulkToggleStatus(Request $request)
    {
        $ids = $request->validate(['ids' => ['required', 'array'], 'ids.*' => ['string', 'exists:products,id']])['ids'];
        Product::whereIn('id', $ids)->update(['is_active' => DB::raw('NOT is_active')]);
        return response()->json(['success' => true]);
    }

    public function destroy(string $id)
    {
        try {
            $product = $this->service->findById($id);
            $name    = $product?->name ?? $id;
            $this->service->deleteProduct($id);
            ActivityLog::record('product', 'delete', "Menghapus produk: {$name}", Product::class, $id, $name);
            return redirect()->route('master.products.index')->with('success', 'Produk berhasil dihapus');
        } catch (\Throwable $th) {
            Log::error('Error when delete product: ' . $th->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat menghapus produk.');
        }
    }
}
