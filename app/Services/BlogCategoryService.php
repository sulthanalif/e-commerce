<?php

namespace App\Services;

use App\Interfaces\BlogCategoryRepositoryInterface;
use App\Models\BlogCategory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class BlogCategoryService
{
    public function __construct(
        private BlogCategoryRepositoryInterface $repository
    ) {}

    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        return $this->repository->paginate($perPage);
    }

    public function all(): Collection
    {
        return $this->repository->all();
    }

    public function findById(string $id): ?BlogCategory
    {
        return $this->repository->findById($id);
    }

    public function store(array $data): BlogCategory
    {
        return $this->repository->store($data);
    }

    public function update(BlogCategory $category, array $data): BlogCategory
    {
        return $this->repository->update($category, $data);
    }

    public function delete(BlogCategory $category): void
    {
        $this->repository->delete($category);
    }
}
