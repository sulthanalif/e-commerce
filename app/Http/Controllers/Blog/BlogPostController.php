<?php

namespace App\Http\Controllers\Blog;

use App\Helpers\ImageHandler;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBlogPostRequest;
use App\Models\ActivityLog;
use App\Services\BlogCategoryService;
use App\Services\BlogPostService;
use App\Services\BlogTagService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class BlogPostController extends Controller implements HasMiddleware
{
    public function __construct(
        private BlogPostService $service,
        private BlogCategoryService $categoryService,
        private BlogTagService $tagService,
    ) {}

    public static function middleware(): array
    {
        return [
            new Middleware('can:blog-page', only: ['index', 'show']),
            new Middleware('can:blog-post-create', only: ['create', 'store']),
            new Middleware('can:blog-post-edit', only: ['edit', 'update']),
            new Middleware('can:blog-post-delete', only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        $filters = $request->only(['search', 'status']);
        $perPage = (int) $request->input('per_page', 15);
        $posts = $this->service->paginate($perPage, $filters);
        $analytics = $this->service->getAnalyticsSummary();

        return Inertia::render('blog/posts/Index', [
            'posts'     => $posts,
            'analytics' => $analytics,
            'filters'   => $filters,
        ]);
    }

    public function show(string $id)
    {
        $post = $this->service->findById($id);

        if (! $post) {
            abort(404);
        }

        $analytics = $this->service->getPostAnalytics($post);

        return Inertia::render('blog/posts/Show', [
            'post'      => $post,
            'analytics' => $analytics,
        ]);
    }

    public function create()
    {
        return Inertia::render('blog/posts/Form', [
            'categories' => $this->categoryService->all(),
            'tags'       => $this->tagService->all(),
        ]);
    }

    public function store(StoreBlogPostRequest $request)
    {
        try {
            $this->service->store($request->validated());
            ActivityLog::record('blog', 'create', "Membuat post blog: {$request->title}", null, null, $request->title);
            return redirect()->route('blogs.posts.index')->with('success', 'Post blog berhasil dipublikasikan.');
        } catch (\Throwable $e) {
            Log::error('BlogPost store error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat menyimpan post.')->withInput();
        }
    }

    public function edit(string $post)
    {
        $blogPost = $this->service->findById($post);
        if (! $blogPost) {
            return redirect()->route('blogs.posts.index')->with('error', 'Post tidak ditemukan.');
        }

        return Inertia::render('blog/posts/Form', [
            'post'       => $blogPost,
            'categories' => $this->categoryService->all(),
            'tags'       => $this->tagService->all(),
        ]);
    }

    public function update(StoreBlogPostRequest $request, string $post)
    {
        $blogPost = $this->service->findById($post);
        if (! $blogPost) {
            return redirect()->route('blogs.posts.index')->with('error', 'Post tidak ditemukan.');
        }

        try {
            $this->service->update($blogPost, $request->validated());
            ActivityLog::record('blog', 'update', "Mengubah post blog: {$blogPost->title}", null, $blogPost->id, $blogPost->title);
            return redirect()->route('blogs.posts.index')->with('success', 'Post blog berhasil diperbarui.');
        } catch (\Throwable $e) {
            Log::error('BlogPost update error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat memperbarui post.')->withInput();
        }
    }

    public function destroy(string $post)
    {
        $blogPost = $this->service->findById($post);
        if (! $blogPost) {
            return redirect()->back()->with('error', 'Post tidak ditemukan.');
        }

        try {
            $this->service->delete($blogPost);
            ActivityLog::record('blog', 'delete', "Menghapus post blog: {$blogPost->title}", null, $blogPost->id, $blogPost->title);
            return redirect()->back()->with('success', 'Post blog berhasil dihapus.');
        } catch (\Throwable $e) {
            Log::error('BlogPost destroy error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat menghapus post.');
        }
    }

    public function uploadImage(Request $request)
    {
        $request->validate(['image' => 'required|image|max:4096']);

        try {
            $path = ImageHandler::upload($request->file('image'), 'blog/content', null, 1200, 85);
            return response()->json(['url' => asset('storage/' . $path)]);
        } catch (\Throwable $e) {
            Log::error('Blog image upload error: ' . $e->getMessage());
            return response()->json(['error' => 'Upload gagal.'], 422);
        }
    }
}
