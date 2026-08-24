<?php

namespace App\Http\Controllers;

use App\Services\BlogCategoryService;
use App\Services\BlogPostService;
use App\Services\BlogTagService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class BlogController extends Controller
{
    public function __construct(
        private BlogPostService $postService,
        private BlogCategoryService $categoryService,
        private BlogTagService $tagService,
    ) {}

    public function index(Request $request)
    {
        $filters = $request->only(['search', 'category', 'tag']);
        $posts = $this->postService->paginatePublished(9, $filters);
        $categories = $this->categoryService->all();
        $tags = $this->tagService->all();

        return Inertia::render('frontend/Blog', [
            'posts'      => $posts,
            'categories' => $categories,
            'tags'       => $tags,
            'filters'    => $filters,
        ]);
    }

    public function show(Request $request, string $slug)
    {
        $post = $this->postService->findPublishedBySlug($slug);

        if (! $post) {
            abort(404);
        }

        $this->postService->recordView($post, $request->ip(), $request->userAgent(), auth()->id());

        $relatedPosts = $this->postService->paginatePublished(3, [
            'category' => $post->categories->first()?->slug,
        ]);

        return Inertia::render('frontend/BlogDetail', [
            'post'         => $post,
            'relatedPosts' => $relatedPosts->items(),
        ]);
    }
}
