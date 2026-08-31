<?php

namespace App\Services;

use App\Models\BlogTag;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

class BlogTagService
{
    public function paginate(int $perPage = 15, ?string $search = null): LengthAwarePaginator
    {
        return BlogTag::when($search, function ($q, $search) {
                $q->where(function ($sq) use ($search) {
                    $sq->where('name', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%");
                });
            })
            ->orderBy('order')
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function all(): Collection
    {
        return BlogTag::orderBy('order')->orderBy('name')->get();
    }

    public function findById(string $id): ?BlogTag
    {
        return BlogTag::find($id);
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
        $i    = 1;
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
