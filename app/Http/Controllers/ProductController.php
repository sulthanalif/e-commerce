<?php

namespace App\Http\Controllers;

use App\Http\Requests\Product\StoreProductRequest;
use App\Models\ActivityLog;
use App\Models\Product;
use App\Services\BrandService;
use App\Services\CategoryService;
use App\Services\ProductService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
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
            new Middleware('can:product-edit', only: ['edit', 'update']),
            new Middleware('can:product-delete', only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        $search  = $request->input('search', null);
        $perPage = (int) $request->input('per_page', 10);

        $products = $this->service->getProducts($search, $perPage);

        return Inertia::render('master/product/Index', [
            'products' => $products,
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
        $skus = \App\Models\ProductSku::with('product:id,name')
            ->whereIn('product_id', $ids)
            ->get()
            ->map(fn ($s) => [
                'id'           => $s->id,
                'product_id'   => $s->product_id,
                'product_name' => $s->product->name ?? '-',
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
