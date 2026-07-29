<?php

namespace App\Services;

use App\Dto\JobPosting\StoreJobPostingDto;
use App\Dto\JobPosting\UpdateJobPostingDto;
use App\Models\JobPosting;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

class JobPostingService
{
    public function paginate(int $perPage = 15, ?string $search = null): LengthAwarePaginator
    {
        return JobPosting::with('category')
            ->when($search, fn ($q) => $q->where('title', 'like', "%{$search}%"))
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    /** Daftar publik: yang kedaluwarsa tetap ikut, tapi diurutkan paling bawah. */
    public function paginateListed(int $perPage = 12, ?string $categorySlug = null, ?string $employmentType = null): LengthAwarePaginator
    {
        return JobPosting::with('category')
            ->listed()
            ->when($categorySlug, fn ($q) => $q->whereHas('category', fn ($c) => $c->where('slug', $categorySlug)))
            ->when($employmentType, fn ($q) => $q->where('employment_type', $employmentType))
            ->orderByRaw('CASE WHEN expired_at IS NOT NULL AND expired_at < ? THEN 1 ELSE 0 END', [now()])
            ->orderByDesc('published_at')
            ->paginate($perPage);
    }

    public function findById(string $id): ?JobPosting
    {
        return JobPosting::with('category')->find($id);
    }

    public function findBySlug(string $slug): ?JobPosting
    {
        return JobPosting::with('category')->where('slug', $slug)->first();
    }

    public function store(StoreJobPostingDto $dto): JobPosting
    {
        $data         = $dto->toArray();
        $data['slug'] = $this->uniqueSlug($data['title']);
        return JobPosting::create($data);
    }

    public function update(JobPosting $posting, UpdateJobPostingDto $dto): JobPosting
    {
        $data         = $dto->toArray();
        $data['slug'] = $this->uniqueSlug($data['title'], $posting->id);
        $posting->update($data);
        return $posting->fresh(['category']);
    }

    public function delete(JobPosting $posting): void
    {
        $posting->delete();
    }

    private function uniqueSlug(string $value, ?string $exceptId = null): string
    {
        $base = Str::slug($value);
        $slug = $base;
        $i    = 1;
        while (
            JobPosting::where('slug', $slug)
                ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))
                ->exists()
        ) {
            $slug = "{$base}-{$i}";
            $i++;
        }
        return $slug;
    }
}
