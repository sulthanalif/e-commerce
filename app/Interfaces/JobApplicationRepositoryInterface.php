<?php

namespace App\Interfaces;

use App\Models\JobApplication;
use Illuminate\Pagination\LengthAwarePaginator;

interface JobApplicationRepositoryInterface
{
    public function paginate(int $perPage = 15, ?string $postingId = null, ?string $status = null, ?string $search = null): LengthAwarePaginator;
    public function findById(string $id): ?JobApplication;
    public function store(array $data): JobApplication;
    public function update(JobApplication $application, array $data): JobApplication;
    public function delete(JobApplication $application): void;
}
