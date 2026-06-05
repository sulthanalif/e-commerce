<?php

namespace App\Services;

use App\Dto\JobCategory\StoreJobCategoryDto;
use App\Dto\JobCategory\UpdateJobCategoryDto;
use App\Interfaces\JobCategoryRepositoryInterface;
use App\Models\JobCategory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class JobCategoryService
{
    public function __construct(
        private JobCategoryRepositoryInterface $repository
    ) {}

    public function paginate(int $perPage = 15, ?string $search = null): LengthAwarePaginator
    {
        return $this->repository->paginate($perPage, $search);
    }

    public function all(): Collection
    {
        return $this->repository->all();
    }

    public function store(StoreJobCategoryDto $dto): JobCategory
    {
        return $this->repository->store($dto->toArray());
    }

    public function update(JobCategory $category, UpdateJobCategoryDto $dto): JobCategory
    {
        return $this->repository->update($category, $dto->toArray());
    }

    public function delete(JobCategory $category): void
    {
        $this->repository->delete($category);
    }
}
