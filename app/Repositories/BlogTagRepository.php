<?php

namespace App\Repositories;

use App\Interfaces\BlogTagRepositoryInterface;
use App\Models\BlogTag;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

class BlogTagRepository implements BlogTagRepositoryInterface
{
    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        return BlogTag::orderBy('order')->orderBy('name')->paginate($perPage);
    }

    public function all(): Collection
    {
        return BlogTag::orderBy('order')->orderBy('name')->get();
    }

    public function findById(string $id): ?BlogTag
    {
        return BlogTag::find($id);
    }

    public function findBySlug(string $slug): ?BlogTag
    {
        return BlogTag::where('slug', $slug)->first();
    }

    public function store(array $data): BlogTag
    {
        $data['slug'] = $this->uniqueSlug($data['slug'] ?? $data['name']);
        return BlogTag::create($data);
    }

    public function update(BlogTag $tag, array $data): BlogTag
    {
        $data['slug'] = $this->uniqueSlug($data['slug'] ?? $data['name'], $tag->id);
        $tag->update($data);
        return $tag->fresh();
    }

    public function delete(BlogTag $tag): void
    {
        $tag->delete();
    }

    private function uniqueSlug(string $value, ?string $exceptId = null): string
    {
        $base = Str::slug($value);
        $slug = $base;
        $i = 1;
        while (
            BlogTag::where('slug', $slug)
                ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))
                ->exists()
        ) {
            $slug = "{$base}-{$i}";
            $i++;
        }
        return $slug;
    }
}
