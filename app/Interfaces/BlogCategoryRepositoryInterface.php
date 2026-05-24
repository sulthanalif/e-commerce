<?php

namespace App\Interfaces;

use App\Models\BlogCategory;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface BlogCategoryRepositoryInterface
{
    public function paginate(int $perPage = 15): LengthAwarePaginator;
    public function all(): Collection;
    public function findById(string $id): ?BlogCategory;
    public function findBySlug(string $slug): ?BlogCategory;
    public function store(array $data): BlogCategory;
    public function update(BlogCategory $category, array $data): BlogCategory;
    public function delete(BlogCategory $category): void;
}
