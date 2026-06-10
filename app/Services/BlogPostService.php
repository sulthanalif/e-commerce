<?php

namespace App\Services;

use App\Interfaces\BlogPostRepositoryInterface;
use App\Models\BlogPost;
use Illuminate\Pagination\LengthAwarePaginator;

class BlogPostService
{
    public function __construct(
        private BlogPostRepositoryInterface $repository
    ) {}

    public function paginate(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        return $this->repository->paginate($perPage, $filters);
    }

    public function findById(string $id): ?BlogPost
    {
        return $this->repository->findById($id);
    }

    public function findBySlug(string $slug): ?BlogPost
    {
        return $this->repository->findBySlug($slug);
    }

    public function findPublishedBySlug(string $slug): ?BlogPost
    {
        return $this->repository->findPublishedBySlug($slug);
    }

    public function store(array $data): BlogPost
    {
        return $this->repository->store($data);
    }

    public function update(BlogPost $post, array $data): BlogPost
    {
        return $this->repository->update($post, $data);
    }

    public function delete(BlogPost $post): void
    {
        $this->repository->delete($post);
    }

    public function paginatePublished(int $perPage = 10, array $filters = []): LengthAwarePaginator
    {
        return $this->repository->paginatePublished($perPage, $filters);
    }

    public function latestPublished(int $limit = 3): \Illuminate\Database\Eloquent\Collection
    {
        return $this->repository->latestPublished($limit);
    }
}
