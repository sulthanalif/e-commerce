<?php

namespace App\Repositories;

use App\Helpers\ImageHandler;
use App\Interfaces\BlogPostRepositoryInterface;
use App\Models\BlogPost;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

class BlogPostRepository implements BlogPostRepositoryInterface
{
    public function paginate(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        $query = BlogPost::with(['author', 'categories', 'tags'])->latest();

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['search'])) {
            $query->where('title', 'like', '%' . $filters['search'] . '%');
        }

        return $query->paginate($perPage);
    }

    public function findById(string $id): ?BlogPost
    {
        return BlogPost::with(['author', 'categories', 'tags'])->find($id);
    }

    public function findBySlug(string $slug): ?BlogPost
    {
        return BlogPost::with(['author', 'categories', 'tags'])->where('slug', $slug)->first();
    }

    public function findPublishedBySlug(string $slug): ?BlogPost
    {
        return BlogPost::with(['author', 'categories', 'tags'])
            ->published()
            ->where('slug', $slug)
            ->first();
    }

    public function store(array $data): BlogPost
    {
        $categoryIds = $data['category_ids'] ?? [];
        $tagIds = $data['tag_ids'] ?? [];
        unset($data['category_ids'], $data['tag_ids']);

        $data['user_id'] = auth()->id();
        $data['slug'] = $this->uniqueSlug($data['slug'] ?? $data['title']);

        if (($data['status'] ?? '') === 'published' && empty($data['published_at'])) {
            $data['published_at'] = now();
        }

        if (isset($data['featured_image']) && $data['featured_image'] instanceof \Illuminate\Http\UploadedFile) {
            $data['featured_image'] = ImageHandler::upload($data['featured_image'], 'blog', null, 1200);
        }

        $post = BlogPost::create($data);
        $post->categories()->sync($categoryIds);
        $post->tags()->sync($tagIds);

        return $post->load(['author', 'categories', 'tags']);
    }

    public function update(BlogPost $post, array $data): BlogPost
    {
        $categoryIds = $data['category_ids'] ?? [];
        $tagIds = $data['tag_ids'] ?? [];
        unset($data['category_ids'], $data['tag_ids']);

        $data['slug'] = $this->uniqueSlug($data['slug'] ?? $data['title'], $post->id);

        if (($data['status'] ?? '') === 'published' && empty($data['published_at']) && ! $post->published_at) {
            $data['published_at'] = now();
        }

        if (isset($data['featured_image']) && $data['featured_image'] instanceof \Illuminate\Http\UploadedFile) {
            $data['featured_image'] = ImageHandler::upload($data['featured_image'], 'blog', $post->featured_image, 1200);
        } else {
            unset($data['featured_image']);
        }

        $post->update($data);
        $post->categories()->sync($categoryIds);
        $post->tags()->sync($tagIds);

        return $post->fresh(['author', 'categories', 'tags']);
    }

    public function delete(BlogPost $post): void
    {
        $post->delete();
    }

    public function paginatePublished(int $perPage = 10, array $filters = []): LengthAwarePaginator
    {
        $query = BlogPost::with(['author', 'categories', 'tags'])->published()->latest('published_at');

        if (! empty($filters['category'])) {
            $query->whereHas('categories', fn ($q) => $q->where('slug', $filters['category']));
        }

        if (! empty($filters['tag'])) {
            $query->whereHas('tags', fn ($q) => $q->where('slug', $filters['tag']));
        }

        if (! empty($filters['search'])) {
            $query->where('title', 'like', '%' . $filters['search'] . '%');
        }

        return $query->paginate($perPage);
    }

    public function latestPublished(int $limit = 3): \Illuminate\Database\Eloquent\Collection
    {
        return BlogPost::with(['categories'])
            ->published()
            ->latest('published_at')
            ->limit($limit)
            ->get();
    }

    private function uniqueSlug(string $value, ?string $exceptId = null): string
    {
        $base = Str::slug($value);
        $slug = $base;
        $i = 1;
        while (
            BlogPost::where('slug', $slug)
                ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))
                ->exists()
        ) {
            $slug = "{$base}-{$i}";
            $i++;
        }
        return $slug;
    }
}
