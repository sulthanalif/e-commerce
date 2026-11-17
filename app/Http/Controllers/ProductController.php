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
        $search   = $request->input('search', null);
        $perPage  = (int) $request->input('per_page', 10);
        $priceMin = $request->filled('price_min') ? (float) $request->input('price_min') : null;
        $priceMax = $request->filled('price_max') ? (float) $request->input('price_max') : null;

        $products   = $this->service->getProducts(
            $search,
            $perPage,
            $request->input('category_id', null),
            $request->input('brand_id', null),
            $request->input('status', null),
            $priceMin,
            $priceMax,
        );
        $brands     = $this->brandService->getAllBrands()->map(fn ($b) => ['id' => $b->id, 'name' => $b->name]);
        $categories = $this->categoryService->getFirstLevelChildren()->map(fn ($c) => ['id' => $c->id, 'name' => $c->name]);

        return Inertia::render('master/product/Index', [
            'products'   => $products,
            'brands'     => $brands,
            'categories' => $categories,
            'filters'    => $request->only(['search', 'category_id', 'brand_id', 'status', 'price_min', 'price_max']),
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

        $before = \App\Models\ProductSku::with('product:id,name,product_code')
            ->whereIn('id', array_column($data['skus'], 'id'))
            ->get()
            ->keyBy('id');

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

        $items = [];
        foreach (\App\Models\ProductSku::with('product:id,name,product_code')->whereIn('id', $before->keys())->get() as $sku) {
            $old        = $before[$sku->id];
            $oldFields  = $this->skuFields($old);
            $newFields  = $this->skuFields($sku);
            $skuChanges = [];

            foreach ($newFields as $label => $value) {
                if (($oldFields[$label] ?? null) !== $value) {
                    $skuChanges[] = $this->change($label, $oldFields[$label] ?? null, $value);
                }
            }

            if ($skuChanges) {
                $items[] = [
                    'label'   => trim(($sku->product->name ?? '-') . ' · ' . ($sku->sku_code ?: 'SKU')),
                    'changes' => $skuChanges,
                ];
            }
        }

        ActivityLog::record(
            'product', 'bulk_update',
            'Bulk update SKU: ' . count($items) . ' dari ' . count($data['skus']) . ' SKU berubah',
            null, null, null, 'auto',
            ['items' => $items],
        );

        return response()->json(['success' => true, 'updated' => count($data['skus'])]);
    }

    public function store(StoreProductRequest $request)
    {
        try {
            $product = $this->service->storeProduct($request->toDto());
            ActivityLog::record(
                'product', 'create', "Membuat produk: {$request->name}",
                Product::class, $product->id, $request->name, 'auto',
                [
                    'changes' => $this->fieldsAsChanges($this->productFields($product), true),
                    'items'   => $product->load('skus')->skus
                        ->map(fn ($s) => ['label' => $s->sku_code ?: 'SKU', 'changes' => $this->fieldsAsChanges($this->skuFields($s), true)])
                        ->all(),
                ],
            );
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
                'extraCategories:categories.id',
                'extraBrands:brands.id',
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
                    'extra_category_ids' => $p->extraCategories->map(fn ($c) => (string) $c->id)->all(),
                    'extra_brand_ids'    => $p->extraBrands->map(fn ($b) => (string) $b->id)->all(),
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

    public function uploadDescriptionImage(Request $request)
    {
        abort_unless($request->user()->canAny(['product-create', 'product-edit']), 403);
        $request->validate(['image' => 'required|file|mimes:jpg,jpeg,png,webp,gif|max:4096']);
        $path = ImageHandler::upload($request->file('image'), 'products/content', null, 1200, 85);
        return response()->json(['url' => '/storage/' . $path]);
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
            $before = $this->productSnapshot(Product::with(['category:id,name', 'brand:id,name', 'skus'])->findOrFail($id));

            $this->service->updateProduct($request->toDto(), $id);

            $after = Product::with(['category:id,name', 'brand:id,name', 'skus'])->findOrFail($id);
            ActivityLog::record(
                'product', 'update', "Mengubah produk: {$request->name}",
                Product::class, $id, $request->name, 'auto',
                $this->diffProduct($before, $after),
            );
            return redirect()->route('master.products.index')->with('success', 'Produk berhasil diperbarui');
        } catch (\Throwable $th) {
            Log::error('Error when update product: ' . $th->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat memperbarui produk');
        }
    }

    public function bulkDestroy(Request $request)
    {
        $ids = $request->validate(['ids' => ['required', 'array'], 'ids.*' => ['string', 'exists:products,id']])['ids'];

        $items = Product::with(['category:id,name', 'brand:id,name', 'skus'])
            ->whereIn('id', $ids)
            ->get()
            ->map(fn ($p) => [
                'label'   => trim(($p->product_code ? "[{$p->product_code}] " : '') . $p->name),
                'changes' => [
                    $this->change('Kategori', $p->category?->name, null),
                    $this->change('Brand', $p->brand?->name, null),
                    $this->change('Varian', $p->skus->count() . ' SKU', 'dihapus'),
                ],
            ])
            ->all();

        foreach ($ids as $id) {
            $this->service->deleteProduct($id);
        }

        ActivityLog::record(
            'product', 'bulk_delete', 'Menghapus ' . count($ids) . ' produk sekaligus',
            null, null, null, 'auto',
            ['items' => $items],
        );
        return response()->json(['success' => true]);
    }

    public function toggleStatus(string $id)
    {
        $product = Product::findOrFail($id);
        $wasActive = $product->is_active;
        $product->update(['is_active' => ! $wasActive]);

        ActivityLog::record(
            'product', 'update',
            ($wasActive ? 'Menonaktifkan' : 'Mengaktifkan') . " produk: {$product->name}",
            Product::class, $product->id, $product->name, 'auto',
            ['changes' => [$this->change('Status', $wasActive ? 'Aktif' : 'Nonaktif', $wasActive ? 'Nonaktif' : 'Aktif')]],
        );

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
            'products.*.extra_category_ids'                => ['nullable', 'array', 'max:20'],
            'products.*.extra_category_ids.*'              => ['string', 'exists:categories,id'],
            'products.*.extra_brand_ids'                   => ['nullable', 'array', 'max:20'],
            'products.*.extra_brand_ids.*'                 => ['string', 'exists:brands,id'],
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

        $before = $this->snapshotMany(array_column($data['products'], 'id'));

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

            // Brand/kategori ganti -> online_code & sku_code ikut di-regenerate, sama seperti edit satuan.
            $this->service->applyCodeChange(
                $product,
                $updates['brand_id'],
                (string) ($updates['category_id'] ?? $product->category_id),
                null,
            );

            $product->update($updates);
            // Key tidak terkirim = kolomnya tidak sedang diedit, daftar tambahan dibiarkan.
            $product->syncExtras($row['extra_category_ids'] ?? null, $row['extra_brand_ids'] ?? null);
        }

        $items = $this->diffMany($before);
        ActivityLog::record(
            'product', 'bulk_update',
            'Bulk edit produk: ' . count($items) . ' dari ' . count($data['products']) . ' produk berubah',
            null, null, null, 'auto',
            ['items' => $items],
        );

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
            'values.extra_category_ids'              => ['nullable', 'array', 'max:20'],
            'values.extra_category_ids.*'            => ['string', 'exists:categories,id'],
            'values.extra_brand_ids'                 => ['nullable', 'array', 'max:20'],
            'values.extra_brand_ids.*'               => ['string', 'exists:brands,id'],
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

        $before = $this->snapshotMany($data['ids']);

        $this->service->bulkSetUniform($data['ids'], $updates);

        // Tambahan ikut kolom utamanya: menyamakan Kategori berarti menyamakan kategori tambahan juga.
        $extraCats   = in_array('category_id', $fields, true) ? ($data['values']['extra_category_ids'] ?? []) : null;
        $extraBrands = in_array('brand_id', $fields, true) ? ($data['values']['extra_brand_ids'] ?? []) : null;
        foreach (Product::whereIn('id', $data['ids'])->get() as $product) {
            $product->syncExtras($extraCats, $extraBrands);
        }

        $items  = $this->diffMany($before);
        $labels = implode(', ', array_map(fn ($f) => self::BULK_FIELD_LABELS[$f] ?? $f, $fields));
        ActivityLog::record(
            'product', 'bulk_update', "Samakan {$labels} untuk " . count($data['ids']) . ' produk',
            null, null, null, 'auto',
            ['items' => $items],
        );

        return response()->json(['success' => true]);
    }

    public function bulkToggleStatus(Request $request)
    {
        $ids   = $request->validate(['ids' => ['required', 'array'], 'ids.*' => ['string', 'exists:products,id']])['ids'];
        $items = Product::whereIn('id', $ids)->get(['id', 'name', 'product_code', 'is_active'])
            ->map(fn ($p) => [
                'label'   => trim(($p->product_code ? "[{$p->product_code}] " : '') . $p->name),
                'changes' => [$this->change('Status', $p->is_active ? 'Aktif' : 'Nonaktif', $p->is_active ? 'Nonaktif' : 'Aktif')],
            ])
            ->all();

        Product::whereIn('id', $ids)->update(['is_active' => DB::raw('NOT is_active')]);

        ActivityLog::record(
            'product', 'bulk_update', 'Membalik status aktif ' . count($ids) . ' produk',
            null, null, null, 'auto',
            ['items' => $items],
        );

        return response()->json(['success' => true]);
    }

    public function destroy(string $id)
    {
        try {
            $product = $this->service->findById($id);
            $name    = $product?->name ?? $id;

            $detail = $product ? [
                'changes' => $this->fieldsAsChanges($this->productFields($product), false),
                'items'   => $product->loadMissing('skus')->skus
                    ->map(fn ($s) => ['label' => $s->sku_code ?: 'SKU', 'changes' => $this->fieldsAsChanges($this->skuFields($s), false)])
                    ->all(),
            ] : null;

            $this->service->deleteProduct($id);
            ActivityLog::record('product', 'delete', "Menghapus produk: {$name}", Product::class, $id, $name, 'auto', $detail);
            return redirect()->route('master.products.index')->with('success', 'Produk berhasil dihapus');
        } catch (\Throwable $th) {
            Log::error('Error when delete product: ' . $th->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat menghapus produk.');
        }
    }

    /* ── Detail untuk log aktivitas ─────────────────────────────────────────
       Diff dihitung di controller, bukan di service: ini urusan pencatatan,
       bukan urusan domain produk. */

    /** Field teks panjang: yang dicatat cuma ringkasannya, isinya tidak masuk log. */
    private const LOG_LONG_FIELDS = ['Deskripsi', 'Spesifikasi', 'Data performa'];

    /** Nilai field produk siap tampil, label => nilai. */
    private function productFields(Product $product): array
    {
        $product->loadMissing(['category:id,name', 'brand:id,name']);

        return [
            'Kode toko'         => $product->product_code,
            'Nama produk'       => $product->name,
            'Kategori'          => $product->category?->name,
            'Brand'             => $product->brand?->name,
            'Garansi'           => $product->warranty,
            'Catatan cicilan'   => $product->installment_note,
            'Tag'               => $product->tags ? implode(', ', $product->tags) : null,
            'Status'            => $product->is_active ? 'Aktif' : 'Nonaktif',
            'Deskripsi singkat' => $product->short_description,
            'Deskripsi'         => $this->textSummary($product->description),
            'Spesifikasi'       => $this->textSummary($product->specifications),
            'Data performa'     => $this->textSummary($product->performance_data),
        ];
    }

    /**
     * Hash isi asli field panjang. Perlu terpisah dari productFields() karena
     * dua teks berbeda bisa punya ringkasan yang sama persis (panjang sama).
     */
    private function productRaw(Product $product): array
    {
        return [
            'Deskripsi'     => md5((string) $product->description),
            'Spesifikasi'   => md5((string) json_encode($product->specifications)),
            'Data performa' => md5((string) json_encode($product->performance_data)),
        ];
    }

    private function textSummary(mixed $value): ?string
    {
        if (blank($value)) return null;
        if (is_array($value)) return count($value) . ' bagian';

        return 'terisi ' . number_format(mb_strlen((string) $value), 0, ',', '.') . ' karakter';
    }

    /** Snapshot lengkap sebuah produk (field + hash + SKU), dipakai sebagai "sebelum". */
    private function productSnapshot(Product $product): array
    {
        $product->loadMissing('skus');

        return [
            'fields' => $this->productFields($product),
            'raw'    => $this->productRaw($product),
            'skus'   => $product->skus->mapWithKeys(fn ($s) => [$s->id => [
                'label'  => $s->sku_code ?: 'SKU',
                'fields' => $this->skuFields($s),
            ]])->all(),
        ];
    }

    private function skuFields(\App\Models\ProductSku $sku): array
    {
        return [
            'Harga'      => $this->rupiah($sku->price),
            'Stok'       => (string) $sku->stock,
            'Berat'      => (float) $sku->weight . ' gr',
            'SKU gudang' => $sku->warehouse_sku,
        ];
    }

    private function rupiah(mixed $value): string
    {
        return 'Rp ' . number_format((float) $value, 0, ',', '.');
    }

    private function change(string $label, ?string $before, ?string $after): array
    {
        return ['label' => $label, 'before' => $before ?? '—', 'after' => $after ?? '—'];
    }

    /** Bandingkan snapshot lama dengan kondisi produk sekarang. */
    private function diffProduct(array $before, Product $after): array
    {
        $fields  = $this->productFields($after);
        $raw     = $this->productRaw($after);
        $changes = [];

        foreach ($fields as $label => $new) {
            $old     = $before['fields'][$label] ?? null;
            $changed = in_array($label, self::LOG_LONG_FIELDS, true)
                ? ($before['raw'][$label] ?? null) !== $raw[$label]
                : $old !== $new;

            if ($changed) {
                $changes[] = $this->change($label, $old, $new);
            }
        }

        $items = [];
        foreach ($after->loadMissing('skus')->skus as $sku) {
            $old = $before['skus'][$sku->id] ?? null;
            $new = $this->skuFields($sku);

            if (! $old) {
                $items[] = ['label' => $sku->sku_code ?: 'SKU baru', 'changes' => [$this->change('Varian', null, 'ditambahkan')]];
                continue;
            }

            $skuChanges = [];
            foreach ($new as $label => $value) {
                if (($old['fields'][$label] ?? null) !== $value) {
                    $skuChanges[] = $this->change($label, $old['fields'][$label] ?? null, $value);
                }
            }
            if ($skuChanges) {
                $items[] = ['label' => $sku->sku_code ?: 'SKU', 'changes' => $skuChanges];
            }
        }

        $remaining = $after->skus->pluck('id')->all();
        foreach ($before['skus'] as $id => $old) {
            if (! in_array($id, $remaining, true)) {
                $items[] = ['label' => $old['label'], 'changes' => [$this->change('Varian', 'ada', 'dihapus')]];
            }
        }

        return array_filter(['changes' => $changes, 'items' => $items]);
    }

    /**
     * Diff satu produk dalam bentuk item untuk log bulk. Perubahan SKU cukup
     * diringkas jumlahnya — detail per SKU ada di log bulk update harga/stok.
     */
    private function diffAsItem(array $before, Product $after): ?array
    {
        $diff    = $this->diffProduct($before, $after);
        $changes = $diff['changes'] ?? [];

        if (! empty($diff['items'])) {
            $changes[] = $this->change('Varian', null, count($diff['items']) . ' SKU berubah');
        }

        if (! $changes) return null;

        return [
            'label'   => trim(($after->product_code ? "[{$after->product_code}] " : '') . $after->name),
            'changes' => $changes,
        ];
    }

    /** Snapshot sekumpulan produk, dikunci per id. */
    private function snapshotMany(array $ids): array
    {
        return Product::with(['category:id,name', 'brand:id,name', 'skus'])
            ->whereIn('id', $ids)
            ->get()
            ->mapWithKeys(fn ($p) => [$p->id => $this->productSnapshot($p)])
            ->all();
    }

    /** Bandingkan snapshot kumpulan produk dengan kondisi terkini. */
    private function diffMany(array $before): array
    {
        $items = [];
        foreach (Product::with(['category:id,name', 'brand:id,name', 'skus'])->whereIn('id', array_keys($before))->get() as $product) {
            $item = $this->diffAsItem($before[$product->id], $product);
            if ($item) $items[] = $item;
        }

        return $items;
    }

    /** Semua field jadi daftar perubahan satu arah (produk baru / produk dihapus). */
    private function fieldsAsChanges(array $fields, bool $created): array
    {
        $changes = [];
        foreach ($fields as $label => $value) {
            if (blank($value)) continue;
            $changes[] = $created
                ? $this->change($label, null, $value)
                : $this->change($label, $value, null);
        }

        return $changes;
    }
}
