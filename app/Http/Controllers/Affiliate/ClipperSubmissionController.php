<?php

namespace App\Http\Controllers\Affiliate;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreClipperRequest;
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

        $submissions = $affiliate->clipperSubmissions()
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString()
            ->through(fn($s) => $this->formatSubmission($s));

        return Inertia::render('affiliate-dashboard/Clipper', [
            'submissions' => $submissions,
            'filters'     => $request->only(['status']),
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

        $videoId = $this->clipper->extractVideoId($url, $platform);

        $affiliate->clipperSubmissions()->create([
            'title'         => $request->title,
            'description'   => $request->description,
            'video_url'     => $url,
            'platform'      => $platform,
            'video_id'      => $videoId,
            'safety_status' => $safety['status'],
            'status'        => 'pending',
        ]);

        return back()->with('success', 'Submission berhasil dikirim, sedang ditinjau admin.');
    }

    private function formatSubmission(ClipperSubmission $s): array
    {
        return [
            'id'             => $s->id,
            'title'          => $s->title,
            'description'    => $s->description,
            'video_url'      => $s->video_url,
            'platform'       => $s->platform,
            'status'         => $s->status,
            'safety_status'  => $s->safety_status,
            'view_count'     => $s->view_count,
            'payment_amount' => $s->payment_amount ? (float) $s->payment_amount : null,
            'payment_status' => $s->payment_status,
            'admin_notes'    => $s->admin_notes,
            'created_at'     => $s->created_at->translatedFormat('d M Y'),
        ];
    }
}
