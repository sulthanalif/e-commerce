<?php

namespace App\Interfaces;

use App\Models\BlogTag;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface BlogTagRepositoryInterface
{
    public function paginate(int $perPage = 15): LengthAwarePaginator;
    public function all(): Collection;
    public function findById(string $id): ?BlogTag;
    public function findBySlug(string $slug): ?BlogTag;
    public function store(array $data): BlogTag;
    public function update(BlogTag $tag, array $data): BlogTag;
    public function delete(BlogTag $tag): void;
}
