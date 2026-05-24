<?php

namespace App\Repositories;

use App\Interfaces\BlogCategoryRepositoryInterface;
use App\Models\BlogCategory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

class BlogCategoryRepository implements BlogCategoryRepositoryInterface
{
    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        return BlogCategory::orderBy('order')->orderBy('name')->paginate($perPage);
    }

    public function all(): Collection
    {
        return BlogCategory::orderBy('order')->orderBy('name')->get();
    }

    public function findById(string $id): ?BlogCategory
    {
        return BlogCategory::find($id);
    }

    public function findBySlug(string $slug): ?BlogCategory
    {
        return BlogCategory::where('slug', $slug)->first();
    }

    public function store(array $data): BlogCategory
    {
        $data['slug'] = $this->uniqueSlug($data['slug'] ?? $data['name']);
        return BlogCategory::create($data);
    }

    public function update(BlogCategory $category, array $data): BlogCategory
    {
        $data['slug'] = $this->uniqueSlug($data['slug'] ?? $data['name'], $category->id);
        $category->update($data);
        return $category->fresh();
    }

    public function delete(BlogCategory $category): void
    {
        $category->delete();
    }

    private function uniqueSlug(string $value, ?string $exceptId = null): string
    {
        $base = Str::slug($value);
        $slug = $base;
        $i = 1;
        while (
            BlogCategory::where('slug', $slug)
                ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))
                ->exists()
        ) {
            $slug = "{$base}-{$i}";
            $i++;
        }
        return $slug;
    }
}
