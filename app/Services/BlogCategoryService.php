<?php

namespace App\Services;

use App\Models\BlogCategory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

class BlogCategoryService
{
    public function paginate(int $perPage = 15, ?string $search = null): LengthAwarePaginator
    {
        return BlogCategory::when($search, function ($q, $search) {
                $q->where(function ($sq) use ($search) {
                    $sq->where('name', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->orderBy('order')
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function all(): Collection
    {
        return BlogCategory::orderBy('order')->orderBy('name')->get();
    }

    public function findById(string $id): ?BlogCategory
    {
        return BlogCategory::find($id);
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
        $i    = 1;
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
