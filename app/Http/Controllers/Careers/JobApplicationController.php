<?php

namespace App\Http\Controllers\Careers;

use App\Http\Controllers\Controller;
use App\Http\Requests\JobApplication\UpdateJobApplicationRequest;
use App\Models\ActivityLog;
use App\Services\JobApplicationService;
use App\Services\JobPostingService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Validation\Rule;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class JobApplicationController extends Controller implements HasMiddleware
{
    public function __construct(
        private JobApplicationService $service,
        private JobPostingService $postingService,
    ) {}

    public static function middleware(): array
    {
        return [
            new Middleware('can:job-application-page', only: ['index', 'show']),
            new Middleware('can:job-application-edit', only: ['update', 'bulkStatus']),
            new Middleware('can:job-application-delete', only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        $perPage     = (int) $request->input('per_page', 15);
        $postingId   = $request->input('posting_id');
        $status      = $request->input('status');
        $search      = $request->input('search');

        $applications = $this->service->paginate($perPage, $postingId, $status, $search);
        $postings     = $this->postingService->paginate(100)->items();

        return Inertia::render('careers/JobApplication', [
            'applications' => $applications,
            'postings'     => $postings,
            'filters'      => $request->only(['posting_id', 'status', 'search', 'per_page']),
        ]);
    }

    public function show(string $jobApplication)
    {
        $application = $this->service->findById($jobApplication) ?? abort(404);

        return Inertia::render('careers/JobApplicationDetail', [
            'application' => $application,
            'cv_url'      => '/storage/' . $application->cv_path,
        ]);
    }

    public function update(UpdateJobApplicationRequest $request, string $jobApplication)
    {
        $application = $this->service->findById($jobApplication) ?? abort(404);

        try {
            $this->service->update($application, $request->toDto());
            $applicantName = $application->name ?? $application->id;
            ActivityLog::record('career', 'update', "Mengubah status lamaran: {$applicantName}", null, $application->id, $applicantName);
            return redirect()->back()->with('success', 'Status lamaran berhasil diperbarui.');
        } catch (\Throwable $e) {
            Log::error('JobApplication update error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat memperbarui status.');
        }
    }

    public function bulkStatus(Request $request)
    {
        $isAccepted = $request->input('status') === 'accepted';

        $data = $request->validate([
            'ids'                => 'required|array|min:1',
            'ids.*'              => 'required|string',
            'status'             => ['required', Rule::in(['pending', 'reviewing', 'accepted', 'rejected'])],
            'interview_at'       => [$isAccepted ? 'required' : 'nullable', 'date'],
            'interview_location' => [$isAccepted ? 'required' : 'nullable', 'string', 'max:500'],
            'interview_notes'    => 'nullable|string|max:3000',
        ], [
            'interview_at.required'       => 'Tanggal wawancara wajib diisi jika status diterima.',
            'interview_location.required' => 'Tempat wawancara wajib diisi jika status diterima.',
        ]);

        try {
            $this->service->bulkUpdateStatus($data['ids'], $data['status'], $data);
            $count = count($data['ids']);
            ActivityLog::record('career', 'bulk_update', "Bulk update {$count} lamaran ke status '{$data['status']}'");
            return redirect()->back()->with('success', "{$count} lamaran berhasil diperbarui statusnya.");
        } catch (\Throwable $e) {
            Log::error('JobApplication bulkStatus error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat memperbarui status.');
        }
    }

    public function destroy(string $jobApplication)
    {
        $application = $this->service->findById($jobApplication) ?? abort(404);

        try {
            $applicantName = $application->name ?? $application->id;
            $this->service->delete($application);
            ActivityLog::record('career', 'delete', "Menghapus lamaran: {$applicantName}", null, $application->id, $applicantName);
            return redirect()->back()->with('success', 'Lamaran berhasil dihapus.');
        } catch (\Throwable $e) {
            Log::error('JobApplication destroy error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat menghapus lamaran.');
        }
    }
}
