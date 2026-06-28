<?php

namespace App\Services;

use App\Dto\JobApplication\StoreJobApplicationDto;
use App\Dto\JobApplication\UpdateJobApplicationDto;
use App\Mail\JobApplicationReceivedMail;
use App\Mail\JobApplicationStatusUpdatedMail;
use App\Models\JobApplication;
use App\Models\StoreSetting;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class JobApplicationService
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

    public function store(StoreJobApplicationDto $dto): JobApplication
    {
        $cvPath = $dto->cv->store('careers/cvs', 'public');

        $application = JobApplication::create([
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

        $application->update($dto->toArray());
        $updated = $application->fresh();

        if ($newStatus !== $oldStatus) {
            $updated->update([
                'status_updated_by' => auth()->id(),
                'status_updated_at' => now(),
            ]);
            $updated->refresh();
        }

        if (in_array($newStatus, ['accepted', 'rejected']) && $newStatus !== $oldStatus) {
            Mail::to($updated->email)->queue(
                new JobApplicationStatusUpdatedMail($updated->load('posting'))
            );
        }

        return $updated;
    }

    public function bulkUpdateStatus(array $ids, string $status, array $extraData = []): void
    {
        DB::transaction(function () use ($ids, $status, $extraData) {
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
        $application->delete();
    }
}
