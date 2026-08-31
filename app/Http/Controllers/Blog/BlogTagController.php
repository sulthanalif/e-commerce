<?php

namespace App\Http\Controllers\Blog;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBlogTagRequest;
use App\Models\ActivityLog;
use App\Services\BlogTagService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class BlogTagController extends Controller implements HasMiddleware
{
    public function __construct(
        private BlogTagService $service
    ) {}

    public static function middleware(): array
    {
        return [
            new Middleware('can:blog-page', only: ['index']),
            new Middleware('can:blog-tag-create', only: ['store']),
            new Middleware('can:blog-tag-edit', only: ['update']),
            new Middleware('can:blog-tag-delete', only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        $perPage = (int) $request->input('per_page', 15);
        $search  = $request->input('search');
        $tags    = $this->service->paginate($perPage, $search);

        return Inertia::render('blog/tags/Index', [
            'tags'    => $tags,
            'filters' => $request->only(['search', 'per_page']),
        ]);
    }

    public function store(StoreBlogTagRequest $request)
    {
        try {
            $this->service->store($request->validated());
            ActivityLog::record('blog', 'create', "Membuat tag blog: {$request->name}", null, null, $request->name);
            return redirect()->back()->with('success', 'Tag blog berhasil dibuat.');
        } catch (\Throwable $e) {
            Log::error('BlogTag store error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat menyimpan tag.');
        }
    }

    public function update(StoreBlogTagRequest $request, string $tag)
    {
        $blogTag = $this->service->findById($tag);
        if (! $blogTag) {
            return redirect()->back()->with('error', 'Tag tidak ditemukan.');
        }

        try {
            $this->service->update($blogTag, $request->validated());
            ActivityLog::record('blog', 'update', "Mengubah tag blog: {$blogTag->name}", null, $blogTag->id, $blogTag->name);
            return redirect()->back()->with('success', 'Tag blog berhasil diperbarui.');
        } catch (\Throwable $e) {
            Log::error('BlogTag update error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat memperbarui tag.');
        }
    }

    public function destroy(string $tag)
    {
        $blogTag = $this->service->findById($tag);
        if (! $blogTag) {
            return redirect()->back()->with('error', 'Tag tidak ditemukan.');
        }

        try {
            $this->service->delete($blogTag);
            ActivityLog::record('blog', 'delete', "Menghapus tag blog: {$blogTag->name}", null, $blogTag->id, $blogTag->name);
            return redirect()->back()->with('success', 'Tag blog berhasil dihapus.');
        } catch (\Throwable $e) {
            Log::error('BlogTag destroy error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat menghapus tag.');
        }
    }
}
