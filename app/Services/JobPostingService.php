<?php

namespace App\Services;

use App\Dto\JobPosting\StoreJobPostingDto;
use App\Dto\JobPosting\UpdateJobPostingDto;
use App\Interfaces\JobPostingRepositoryInterface;
use App\Models\JobPosting;
use Illuminate\Pagination\LengthAwarePaginator;

class JobPostingService
{
    public function __construct(
        private JobPostingRepositoryInterface $repository
    ) {}

    public function paginate(int $perPage = 15, ?string $search = null): LengthAwarePaginator
    {
        return $this->repository->paginate($perPage, $search);
    }

    public function paginateActive(int $perPage = 12, ?string $categorySlug = null, ?string $employmentType = null): LengthAwarePaginator
    {
        return $this->repository->paginateActive($perPage, $categorySlug, $employmentType);
    }

    public function findById(string $id): ?JobPosting
    {
        return $this->repository->findById($id);
    }

    public function findBySlug(string $slug): ?JobPosting
    {
        return $this->repository->findBySlug($slug);
    }

    public function store(StoreJobPostingDto $dto): JobPosting
    {
        return $this->repository->store($dto->toArray());
    }

    public function update(JobPosting $posting, UpdateJobPostingDto $dto): JobPosting
    {
        return $this->repository->update($posting, $dto->toArray());
    }

    public function delete(JobPosting $posting): void
    {
        $this->repository->delete($posting);
    }
}
