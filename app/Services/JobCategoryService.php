<?php

namespace App\Services;

use App\Dto\JobCategory\StoreJobCategoryDto;
use App\Dto\JobCategory\UpdateJobCategoryDto;
use App\Models\JobCategory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

class JobCategoryService
{
    public function paginate(int $perPage = 15, ?string $search = null): LengthAwarePaginator
    {
        return JobCategory::when($search, fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->orderBy('name')
            ->paginate($perPage);
    }

    public function all(): Collection
    {
        return JobCategory::where('is_active', true)->orderBy('name')->get();
    }

    public function store(StoreJobCategoryDto $dto): JobCategory
    {
        $data         = $dto->toArray();
        $data['slug'] = $this->uniqueSlug($data['name']);
        return JobCategory::create($data);
    }

    public function update(JobCategory $category, UpdateJobCategoryDto $dto): JobCategory
    {
        $data         = $dto->toArray();
        $data['slug'] = $this->uniqueSlug($data['name'], $category->id);
        $category->update($data);
        return $category->fresh();
    }

    public function delete(JobCategory $category): void
    {
        $category->delete();
    }

    private function uniqueSlug(string $value, ?string $exceptId = null): string
    {
        $base = Str::slug($value);
        $slug = $base;
        $i    = 1;
        while (
            JobCategory::where('slug', $slug)
                ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))
                ->exists()
        ) {
            $slug = "{$base}-{$i}";
            $i++;
        }
        return $slug;
    }
}
