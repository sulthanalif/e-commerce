<?php

namespace App\Http\Controllers;

use App\Http\Requests\Product\StoreProductRequest;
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
            new Middleware('can:product-create', only: ['store']),
            new Middleware('can:product-create', only: ['create']),
            new Middleware('can:product-edit', only: ['update']),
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

    public function store(StoreProductRequest $request)
    {
        try {
            $this->service->storeProduct($request->toDto());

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

            return redirect()->route('master.products.index')->with('success', 'Produk berhasil diperbarui');
        } catch (\Throwable $th) {
            Log::error('Error when update product: ' . $th->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat memperbarui produk');
        }
    }

    public function destroy(string $id)
    {
        try {
            $this->service->deleteProduct($id);

            return redirect()->route('master.products.index')->with('success', 'Produk berhasil dihapus');
        } catch (\Throwable $th) {
            Log::error('Error when delete product: ' . $th->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat menghapus produk');
        }
    }
}
