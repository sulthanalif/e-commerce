<?php

namespace App\Http\Controllers;

use App\Http\Requests\Category\StoreCategoryRequest;
use App\Http\Requests\Category\UpdateCategoryRequest;
use App\Services\CategoryService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class CategoryController extends Controller implements HasMiddleware
{
    public function __construct(
        private CategoryService $service
    ) {}

    public static function middleware(): array
    {
        return [
            // Syntax: new Middleware('nama-middleware', only: ['method1', 'method2'])
            new Middleware('can:category-page', only: ['index']),
            new Middleware('can:category-create', only: ['store']),
            new Middleware('can:category-edit', only: ['update']),
            new Middleware('can:category-delete', only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        $categories = $this->service->getCategories($request);
        $parents = $this->service->getParents()
            ->map(fn ($cat) => ['value' => $cat->id, 'label' => $cat->name])
            ->values();

        return Inertia::render('master/Category', [
            'categories' => $categories,
            'parents' => $parents,
        ]);
    }
    
    public function store(StoreCategoryRequest $request)
    {
        try {
            $this->service->storeCategory($request->toDto());

            return redirect()->back()->with('success', 'Kategori berhasil ditambahkan');
        } catch (\Throwable $th) {
            Log::error('Error when create category: '.$th->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat menambahkan kategori');
        }
    }

    public function update(UpdateCategoryRequest $request, string $id)
    {
        try {
            $this->service->updateCategory($request->toDto(), $id);

            return redirect()->back()->with('success', 'Kategori berhasil diupdate');
        } catch (\Throwable $th) {
            Log::error('Error when update category: '.$th->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat mengupdate kategori');
        }
    }

    public function destroy(string $id)
    {
        try {
            $this->service->deleteCategory($id);

            return redirect()->back()->with('success', 'Kategori berhasil dihapus');
        } catch (\Throwable $th) {
            Log::error('Error when delete category: '.$th->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat menghapus kategori');
        }
    }
}
