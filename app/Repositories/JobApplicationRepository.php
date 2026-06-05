<?php

namespace App\Repositories;

use App\Interfaces\JobApplicationRepositoryInterface;
use App\Models\JobApplication;
use Illuminate\Pagination\LengthAwarePaginator;

class JobApplicationRepository implements JobApplicationRepositoryInterface
{
    public function paginate(int $perPage = 15, ?string $postingId = null, ?string $status = null, ?string $search = null): LengthAwarePaginator
    {
        return JobApplication::with('posting')
            ->when($postingId, fn ($q) => $q->where('job_posting_id', $postingId))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($search, fn ($q) => $q->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            }))
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    public function findById(string $id): ?JobApplication
    {
        return JobApplication::with('posting', 'statusUpdatedBy')->find($id);
    }

    public function store(array $data): JobApplication
    {
        return JobApplication::create($data);
    }

    public function update(JobApplication $application, array $data): JobApplication
    {
        $application->update($data);
        return $application->fresh();
    }

    public function delete(JobApplication $application): void
    {
        $application->delete();
    }
}
