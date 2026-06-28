<?php

namespace App\Http\Controllers\Affiliate;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreClipperJobRequest;
use App\Models\ActivityLog;
use App\Models\ClipperJob;
use App\Models\StoreSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminClipperJobController extends Controller
{
    public function index(Request $request): Response
    {
        $jobs = ClipperJob::withCount('submissions')
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->orderByDesc('created_at')
            ->paginate(25)
            ->withQueryString()
            ->through(fn($j) => [
                'id'                 => $j->id,
                'title'              => $j->title,
                'deadline'           => $j->deadline->translatedFormat('d M Y'),
                'rate_per_thousand'  => $j->rate_per_thousand ? (float) $j->rate_per_thousand : null,
                'status'             => $j->status,
                'submissions_count'  => $j->submissions_count,
                'created_at'         => $j->created_at->translatedFormat('d M Y'),
            ]);

        return Inertia::render('affiliates/ClipperJobs', [
            'jobs'          => $jobs,
            'filters'       => $request->only(['status']),
            'default_rate'  => (float) StoreSetting::get('clipper_rate_per_thousand', 5000),
        ]);
    }

    public function store(StoreClipperJobRequest $request): RedirectResponse
    {
        $job = ClipperJob::create([
            ...$request->validated(),
            'created_by' => auth()->id(),
        ]);

        ActivityLog::record('clipper', 'job_create', "Buat job clipper: {$job->title}", ClipperJob::class, $job->id);

        return back()->with('success', 'Job clipper berhasil dibuat.');
    }

    public function update(StoreClipperJobRequest $request, string $id): RedirectResponse
    {
        $job = ClipperJob::findOrFail($id);
        $job->update($request->validated());

        ActivityLog::record('clipper', 'job_update', "Update job clipper: {$job->title}", ClipperJob::class, $job->id);

        return back()->with('success', 'Job clipper diperbarui.');
    }

    public function destroy(string $id): RedirectResponse
    {
        $job = ClipperJob::withCount('submissions')->findOrFail($id);
        abort_if($job->submissions_count > 0, 422, 'Job ini sudah ada submission, tidak bisa dihapus.');

        $title = $job->title;
        $job->delete();

        ActivityLog::record('clipper', 'job_delete', "Hapus job clipper: {$title}", ClipperJob::class, $id);

        return back()->with('success', 'Job clipper dihapus.');
    }
}
