<?php

namespace App\Services;

use App\Dto\JobApplication\StoreJobApplicationDto;
use App\Dto\JobApplication\UpdateJobApplicationDto;
use App\Interfaces\JobApplicationRepositoryInterface;
use App\Mail\JobApplicationReceivedMail;
use App\Mail\JobApplicationStatusUpdatedMail;
use App\Models\JobApplication;
use App\Models\StoreSetting;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class JobApplicationService
{
    public function __construct(
        private JobApplicationRepositoryInterface $repository
    ) {}

    public function paginate(int $perPage = 15, ?string $postingId = null, ?string $status = null, ?string $search = null): LengthAwarePaginator
    {
        return $this->repository->paginate($perPage, $postingId, $status, $search);
    }

    public function findById(string $id): ?JobApplication
    {
        return $this->repository->findById($id);
    }

    public function store(StoreJobApplicationDto $dto): JobApplication
    {
        $cvPath = $dto->cv->store('careers/cvs', 'public');

        $application = $this->repository->store([
            'job_posting_id' => $dto->job_posting_id,
            'name'           => $dto->name,
            'email'          => $dto->email,
            'phone'          => $dto->phone,
            'cv_path'        => $cvPath,
            'portfolio_url'  => $dto->portfolio_url,
            'cover_letter'   => $dto->cover_letter,
        ]);

        $hrdEmail = StoreSetting::get('career_hrd_email');
        if ($hrdEmail) {
            Mail::to($hrdEmail)->queue(new JobApplicationReceivedMail($application->load('posting')));
        }

        return $application;
    }

    public function update(JobApplication $application, UpdateJobApplicationDto $dto): JobApplication
    {
        $oldStatus = $application->status;
        $newStatus = $dto->status;

        $updated = $this->repository->update($application, $dto->toArray());

        if ($newStatus !== $oldStatus) {
            $this->repository->update($updated, [
                'status_updated_by' => auth()->id(),
                'status_updated_at' => now(),
            ]);
            $updated->refresh();
        }

        $isFinalDecision = in_array($newStatus, ['accepted', 'rejected']);

        if ($isFinalDecision && $newStatus !== $oldStatus) {
            Mail::to($updated->email)->queue(
                new JobApplicationStatusUpdatedMail($updated->load('posting'))
            );
        }

        return $updated;
    }

    public function bulkUpdateStatus(array $ids, string $status, array $extraData = []): void
    {
        \Illuminate\Support\Facades\DB::transaction(function () use ($ids, $status, $extraData) {
            $applications = JobApplication::whereIn('id', $ids)->get();

            foreach ($applications as $application) {
                $this->update($application, new UpdateJobApplicationDto([
                    'status'             => $status,
                    'interview_at'       => $extraData['interview_at'] ?? $application->interview_at?->toDateTimeString(),
                    'interview_location' => $extraData['interview_location'] ?? $application->interview_location,
                    'interview_notes'    => $extraData['interview_notes'] ?? $application->interview_notes,
                ]));
            }
        });
    }

    public function delete(JobApplication $application): void
    {
        Storage::disk('public')->delete($application->cv_path);
        $this->repository->delete($application);
    }
}
