<?php

namespace App\Http\Controllers\Affiliate;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreClipperRequest;
use App\Models\ClipperJob;
use App\Models\ClipperSubmission;
use App\Models\StoreSetting;
use App\Services\ClipperService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ClipperSubmissionController extends Controller
{
    public function __construct(private ClipperService $clipper) {}

    public function index(Request $request): Response
    {
        $affiliate = auth()->user()->affiliate;
        abort_if(! $affiliate || $affiliate->status !== 'active', 403);

        $jobs = ClipperJob::where('status', 'active')
            ->orderBy('deadline')
            ->get()
            ->map(fn($j) => [
                'id'                => $j->id,
                'title'             => $j->title,
                'description'       => $j->description,
                'video_url'         => $j->video_url,
                'deadline'          => $j->deadline->translatedFormat('d M Y'),
                'deadline_raw'      => $j->deadline->toDateString(),
                'rate_per_thousand' => $j->rate_per_thousand
                    ? (float) $j->rate_per_thousand
                    : (float) StoreSetting::get('clipper_rate_per_thousand', 5000),
                'rate_is_custom'    => $j->rate_per_thousand !== null,
            ]);

        $submissions = $affiliate->clipperSubmissions()
            ->with('clipperJob:id,title')
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString()
            ->through(fn($s) => $this->formatSubmission($s));

        return Inertia::render('affiliate-dashboard/Clipper', [
            'jobs'        => $jobs,
            'submissions' => $submissions,
            'filters'     => $request->only(['status']),
            'default_rate'=> (float) StoreSetting::get('clipper_rate_per_thousand', 5000),
        ]);
    }

    public function store(StoreClipperRequest $request): RedirectResponse
    {
        $affiliate = auth()->user()->affiliate;
        abort_if(! $affiliate || $affiliate->status !== 'active', 403);

        $url      = $request->video_url;
        $platform = $this->clipper->detectPlatform($url);
        $safety   = $this->clipper->validateUrl($url);

        if ($safety['status'] === 'unsafe') {
            return back()->withErrors(['video_url' => 'Link video tidak aman: ' . $safety['reason']]);
        }

        $videoId    = $this->clipper->extractVideoId($url, $platform);
        $screenshot = $request->hasFile('proof_screenshot')
            ? $request->file('proof_screenshot')->store('clipper-proofs', 'public')
            : null;

        // Validasi job masih active dan belum lewat deadline
        $job = ClipperJob::findOrFail($request->clipper_job_id);
        abort_if($job->status !== 'active', 422, 'Job ini sudah tidak aktif.');
        abort_if($job->deadline->isPast(), 422, 'Deadline job ini sudah lewat.');

        $submission = $affiliate->clipperSubmissions()->create([
            'clipper_job_id'   => $job->id,
            'title'            => $request->title,
            'description'      => $request->description,
            'video_url'        => $url,
            'platform'         => $platform,
            'video_id'         => $videoId,
            'safety_status'    => $safety['status'],
            'status'           => 'pending',
            'proof_screenshot' => $screenshot,
            'view_count'       => in_array($platform, ['youtube', 'vimeo']) ? 0 : (int) ($request->submitted_view_count ?? 0),
        ]);

        if ($platform === 'youtube' && $videoId) {
            $stats = $this->clipper->fetchStats($submission);

            // Tolak jika video terlalu baru — bot views sering dipompa di hari pertama
            if ($stats['age_days'] !== null && $stats['age_days'] < 7) {
                $submission->delete();
                return back()->withErrors(['video_url' => "Video harus berumur minimal 7 hari (video ini {$stats['age_days']} hari)."]);
            }

            $updates = [
                'view_count'      => $stats['views'],
                'likes_count'     => $stats['likes'],
                'last_fetched_at' => now(),
            ];

            // Auto-flag jika engagement mencurigakan
            if (! empty($stats['risks'])) {
                $updates['status']      = 'flagged';
                $updates['admin_notes'] = implode(' | ', $stats['risks']);
            }

            $submission->update($updates);
        }

        return back()->with('success', 'Submission berhasil dikirim, sedang ditinjau admin.');
    }

    private function formatSubmission(ClipperSubmission $s): array
    {
        return [
            'id'                   => $s->id,
            'title'                => $s->title,
            'description'          => $s->description,
            'video_url'            => $s->video_url,
            'platform'             => $s->platform,
            'status'               => $s->status,
            'safety_status'        => $s->safety_status,
            'view_count'           => $s->view_count,
            'proof_screenshot_url' => $s->proof_screenshot ? asset('storage/' . $s->proof_screenshot) : null,
            'payment_amount'       => $s->payment_amount ? (float) $s->payment_amount : null,
            'payment_status'       => $s->payment_status,
            'admin_notes'          => $s->admin_notes,
            'created_at'           => $s->created_at->translatedFormat('d M Y'),
            'job_title'            => $s->clipperJob?->title,
        ];
    }
}
