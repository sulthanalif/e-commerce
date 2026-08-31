<?php

namespace App\Http\Controllers\Blog;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBlogCategoryRequest;
use App\Models\ActivityLog;
use App\Services\BlogCategoryService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class BlogCategoryController extends Controller implements HasMiddleware
{
    public function __construct(
        private BlogCategoryService $service
    ) {}

    public static function middleware(): array
    {
        return [
            new Middleware('can:blog-page', only: ['index']),
            new Middleware('can:blog-category-create', only: ['store']),
            new Middleware('can:blog-category-edit', only: ['update']),
            new Middleware('can:blog-category-delete', only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        $perPage    = (int) $request->input('per_page', 15);
        $search     = $request->input('search');
        $categories = $this->service->paginate($perPage, $search);

        return Inertia::render('blog/categories/Index', [
            'categories' => $categories,
            'filters'    => $request->only(['search', 'per_page']),
        ]);
    }

    public function store(StoreBlogCategoryRequest $request)
    {
        try {
            $this->service->store($request->validated());
            ActivityLog::record('blog', 'create', "Membuat kategori blog: {$request->name}", null, null, $request->name);
            return redirect()->back()->with('success', 'Kategori blog berhasil dibuat.');
        } catch (\Throwable $e) {
            Log::error('BlogCategory store error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat menyimpan kategori.');
        }
    }

    public function update(StoreBlogCategoryRequest $request, string $category)
    {
        $cat = $this->service->findById($category);
        if (! $cat) {
            return redirect()->back()->with('error', 'Kategori tidak ditemukan.');
        }

        try {
            $this->service->update($cat, $request->validated());
            ActivityLog::record('blog', 'update', "Mengubah kategori blog: {$cat->name}", null, $cat->id, $cat->name);
            return redirect()->back()->with('success', 'Kategori blog berhasil diperbarui.');
        } catch (\Throwable $e) {
            Log::error('BlogCategory update error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat memperbarui kategori.');
        }
    }

    public function destroy(string $category)
    {
        $cat = $this->service->findById($category);
        if (! $cat) {
            return redirect()->back()->with('error', 'Kategori tidak ditemukan.');
        }

        try {
            $this->service->delete($cat);
            ActivityLog::record('blog', 'delete', "Menghapus kategori blog: {$cat->name}", null, $cat->id, $cat->name);
            return redirect()->back()->with('success', 'Kategori blog berhasil dihapus.');
        } catch (\Throwable $e) {
            Log::error('BlogCategory destroy error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat menghapus kategori.');
        }
    }
}
