<?php

namespace App\Interfaces;

use App\Models\JobCategory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface JobCategoryRepositoryInterface
{
    public function paginate(int $perPage = 15, ?string $search = null): LengthAwarePaginator;
    public function all(): Collection;
    public function findById(string $id): ?JobCategory;
    public function store(array $data): JobCategory;
    public function update(JobCategory $category, array $data): JobCategory;
    public function delete(JobCategory $category): void;
}
