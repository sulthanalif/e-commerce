<?php

namespace App\Interfaces;

use App\Models\BlogPost;
use Illuminate\Pagination\LengthAwarePaginator;

interface BlogPostRepositoryInterface
{
    public function paginate(int $perPage = 15, array $filters = []): LengthAwarePaginator;
    public function findById(string $id): ?BlogPost;
    public function findBySlug(string $slug): ?BlogPost;
    public function findPublishedBySlug(string $slug): ?BlogPost;
    public function store(array $data): BlogPost;
    public function update(BlogPost $post, array $data): BlogPost;
    public function delete(BlogPost $post): void;
    public function paginatePublished(int $perPage = 10, array $filters = []): LengthAwarePaginator;
    public function latestPublished(int $limit = 3): \Illuminate\Database\Eloquent\Collection;
}
