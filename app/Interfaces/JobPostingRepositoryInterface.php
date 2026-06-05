<?php

namespace App\Interfaces;

use App\Models\JobPosting;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface JobPostingRepositoryInterface
{
    public function paginate(int $perPage = 15, ?string $search = null): LengthAwarePaginator;
    public function paginateActive(int $perPage = 12, ?string $categorySlug = null, ?string $employmentType = null): LengthAwarePaginator;
    public function findById(string $id): ?JobPosting;
    public function findBySlug(string $slug): ?JobPosting;
    public function store(array $data): JobPosting;
    public function update(JobPosting $posting, array $data): JobPosting;
    public function delete(JobPosting $posting): void;
}
