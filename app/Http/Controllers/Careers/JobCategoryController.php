<?php

namespace App\Http\Controllers\Careers;

use App\Http\Controllers\Controller;
use App\Http\Requests\JobCategory\StoreJobCategoryRequest;
use App\Http\Requests\JobCategory\UpdateJobCategoryRequest;
use App\Models\ActivityLog;
use App\Services\JobCategoryService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class JobCategoryController extends Controller implements HasMiddleware
{
    public function __construct(
        private JobCategoryService $service
    ) {}

    public static function middleware(): array
    {
        return [
            new Middleware('can:job-category-page', only: ['index']),
            new Middleware('can:job-category-create', only: ['store']),
            new Middleware('can:job-category-edit', only: ['update']),
            new Middleware('can:job-category-delete', only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        $perPage    = (int) $request->input('per_page', 15);
        $search     = $request->input('search');
        $categories = $this->service->paginate($perPage, $search);

        return Inertia::render('careers/JobCategory', [
            'categories' => $categories,
            'filters'    => $request->only(['search', 'per_page']),
        ]);
    }

    public function store(StoreJobCategoryRequest $request)
    {
        try {
            $this->service->store($request->toDto());
            ActivityLog::record('career', 'create', "Membuat kategori lowongan: {$request->name}", null, null, $request->name);
            return redirect()->back()->with('success', 'Kategori lowongan berhasil dibuat.');
        } catch (\Throwable $e) {
            Log::error('JobCategory store error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat menyimpan kategori.');
        }
    }

    public function update(UpdateJobCategoryRequest $request, string $jobCategory)
    {
        $category = $this->service->findById($jobCategory) ?? abort(404);

        try {
            $this->service->update($category, $request->toDto());
            ActivityLog::record('career', 'update', "Mengubah kategori lowongan: {$category->name}", null, $category->id, $category->name);
            return redirect()->back()->with('success', 'Kategori lowongan berhasil diperbarui.');
        } catch (\Throwable $e) {
            Log::error('JobCategory update error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat memperbarui kategori.');
        }
    }

    public function destroy(string $jobCategory)
    {
        $category = $this->service->findById($jobCategory) ?? abort(404);

        try {
            $this->service->delete($category);
            ActivityLog::record('career', 'delete', "Menghapus kategori lowongan: {$category->name}", null, $category->id, $category->name);
            return redirect()->back()->with('success', 'Kategori lowongan berhasil dihapus.');
        } catch (\Throwable $e) {
            Log::error('JobCategory destroy error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat menghapus kategori.');
        }
    }
}
