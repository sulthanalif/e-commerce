<?php

namespace App\Http\Controllers\Affiliate;

use App\Http\Controllers\Controller;
use App\Mail\ClipperStatusMail;
use App\Models\ActivityLog;
use App\Models\ClipperJob;
use App\Models\ClipperSubmission;
use App\Models\StoreSetting;
use App\Services\ClipperService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;

class AdminClipperController extends Controller
{
    public function __construct(private ClipperService $clipper) {}

    public function index(Request $request): Response
    {
        $submissions = ClipperSubmission::with('affiliate.user')
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->platform, fn($q) => $q->where('platform', $request->platform))
            ->when($request->search, fn($q) => $q->where('title', 'like', "%{$request->search}%")
                ->orWhereHas('affiliate.user', fn($u) => $u->where('name', 'like', "%{$request->search}%")))
            ->orderByDesc('created_at')
            ->paginate(25)
            ->withQueryString()
            ->through(fn($s) => [
                'id'            => $s->id,
                'title'         => $s->title,
                'platform'      => $s->platform,
                'status'        => $s->status,
                'safety_status' => $s->safety_status,
                'view_count'    => $s->view_count,
                'payment_amount'=> $s->payment_amount ? (float) $s->payment_amount : null,
                'payment_status'=> $s->payment_status,
                'created_at'    => $s->created_at->translatedFormat('d M Y'),
                'affiliate'     => ['name' => $s->affiliate->user->name, 'code' => $s->affiliate->referral_code],
            ]);

        return Inertia::render('affiliates/Clipper', [
            'submissions' => $submissions,
            'filters'     => $request->only(['status', 'platform', 'search']),
        ]);
    }

    public function show(string $id): Response
    {
        $s = ClipperSubmission::with('affiliate.user', 'clipperJob')->findOrFail($id);

        return Inertia::render('affiliates/ClipperShow', [
            'submission' => [
                'id'                   => $s->id,
                'title'                => $s->title,
                'description'          => $s->description,
                'video_url'            => $s->video_url,
                'platform'             => $s->platform,
                'video_id'             => $s->video_id,
                'embed_url'            => $s->embed_url,
                'status'               => $s->status,
                'safety_status'        => $s->safety_status,
                'view_count'           => $s->view_count,
                'likes_count'          => $s->likes_count,
                'proof_screenshot_url' => $s->proof_screenshot ? asset('storage/' . $s->proof_screenshot) : null,
                'last_fetched_at'      => $s->last_fetched_at?->translatedFormat('d M Y, H:i'),
                'rate_per_thousand'    => $s->rate_per_thousand ? (float) $s->rate_per_thousand : null,
                'payment_amount'       => $s->payment_amount ? (float) $s->payment_amount : null,
                'payment_status'       => $s->payment_status,
                'admin_notes'          => $s->admin_notes,
                'created_at'           => $s->created_at->translatedFormat('d F Y, H:i'),
                'affiliate' => [
                    'id'   => $s->affiliate->id,
                    'name' => $s->affiliate->user->name,
                    'code' => $s->affiliate->referral_code,
                ],
                'job' => $s->clipperJob ? [
                    'id'                => $s->clipperJob->id,
                    'title'             => $s->clipperJob->title,
                    'rate_per_thousand' => $s->clipperJob->rate_per_thousand ? (float) $s->clipperJob->rate_per_thousand : null,
                ] : null,
            ],
            'clipper_rate' => (float) StoreSetting::get('clipper_rate_per_thousand', 5000),
        ]);
    }

    public function recheckSafety(string $id): RedirectResponse
    {
        $s      = ClipperSubmission::findOrFail($id);
        $result = $this->clipper->validateUrl($s->video_url);
        $s->update(['safety_status' => $result['status']]);

        ActivityLog::record('clipper', 'recheck_safety', "Recheck safety ID: {$id}, result: {$result['status']} — {$result['reason']}", ClipperSubmission::class, $id);

        return back()->with('success', "Hasil cek keamanan: {$result['reason']}");
    }

    public function updateViews(Request $request, string $id): RedirectResponse
    {
        $request->validate(['view_count' => 'required|integer|min:0|max:999999999']);

        $s = ClipperSubmission::findOrFail($id);
        $s->update(['view_count' => $request->view_count, 'last_fetched_at' => now()]);

        ActivityLog::record('clipper', 'update_views', "Manual update views ID: {$id}, count: {$request->view_count}", ClipperSubmission::class, $id);

        return back()->with('success', 'View count diperbarui: ' . number_format($request->view_count));
    }

    public function fetchViews(string $id): RedirectResponse
    {
        $s     = ClipperSubmission::findOrFail($id);
        $stats = $this->clipper->fetchStats($s);

        $s->update([
            'view_count'      => $stats['views'],
            'likes_count'     => $stats['likes'],
            'last_fetched_at' => now(),
        ]);

        ActivityLog::record('clipper', 'fetch_views', "Fetch views ID: {$id}, views: {$stats['views']}, likes: {$stats['likes']}", ClipperSubmission::class, $id);

        return back()->with('success', "Diperbarui — Views: " . number_format($stats['views']) . ", Likes: " . number_format($stats['likes']));
    }

    public function approve(Request $request, string $id): RedirectResponse
    {
        $request->validate(['admin_notes' => 'nullable|string|max:500']);

        $s    = ClipperSubmission::findOrFail($id);
        abort_if(! in_array($s->status, ['pending', 'flagged']), 422, 'Hanya submission pending/flagged yang bisa disetujui.');

        // Re-fetch YouTube views sebelum approve — deteksi bot yang sudah dipurge platform
        if ($s->platform === 'youtube') {
            $prev  = $s->view_count;
            $stats = $this->clipper->fetchStats($s);
            $s->update(['view_count' => $stats['views'], 'likes_count' => $stats['likes'], 'last_fetched_at' => now()]);
            $s->refresh();

            if ($this->clipper->isViewDropSuspicious($prev, $stats['views'])) {
                return back()->withErrors(['admin_notes' =>
                    "Views turun signifikan saat approve: {$prev} → {$stats['views']}. " .
                    "Kemungkinan bot views telah dipurge platform. Periksa kembali sebelum menyetujui."
                ]);
            }
        }

        // Pakai rate dari job jika ada, fallback ke StoreSetting
        $jobRate  = $s->clipperJob?->rate_per_thousand;
        $rate     = $jobRate ? (float) $jobRate : (float) StoreSetting::get('clipper_rate_per_thousand', 5000);
        $minViews = (int) StoreSetting::get('clipper_min_views', 1000);

        if ($s->view_count < $minViews) {
            return back()->withErrors(['admin_notes' => "View count ({$s->view_count}) belum mencapai minimum ({$minViews})."]);
        }

        $payment = round($s->view_count / 1000 * $rate, 2);

        $s->update([
            'status'           => 'approved',
            'rate_per_thousand'=> $rate,
            'payment_amount'   => $payment,
            'admin_notes'      => $request->admin_notes,
        ]);

        ActivityLog::record('clipper', 'approve', "Approve submission ID: {$id}, payment: {$payment}", ClipperSubmission::class, $id);

        Mail::to($s->affiliate->user->email)->queue(new ClipperStatusMail($s, $s->affiliate->user, 'approved'));

        return back()->with('success', 'Submission disetujui. Payment: Rp ' . number_format($payment));
    }

    public function reject(Request $request, string $id): RedirectResponse
    {
        $request->validate(['admin_notes' => 'required|string|max:500']);

        $s = ClipperSubmission::with('affiliate.user')->findOrFail($id);
        abort_if($s->status === 'rejected' || $s->payment_status === 'paid', 422, 'Submission ini sudah final dan tidak bisa ditolak.');

        $s->update(['status' => 'rejected', 'admin_notes' => $request->admin_notes]);

        ActivityLog::record('clipper', 'reject', "Reject submission ID: {$id}", ClipperSubmission::class, $id);

        Mail::to($s->affiliate->user->email)->queue(new ClipperStatusMail($s, $s->affiliate->user, 'rejected'));

        return back()->with('success', 'Submission ditolak.');
    }

    public function markPaid(string $id): RedirectResponse
    {
        $s = ClipperSubmission::with('affiliate.user')->findOrFail($id);
        abort_if($s->status !== 'approved', 422);

        $s->update(['payment_status' => 'paid']);

        ActivityLog::record('clipper', 'mark_paid', "Mark paid submission ID: {$id}", ClipperSubmission::class, $id);

        Mail::to($s->affiliate->user->email)->queue(new ClipperStatusMail($s, $s->affiliate->user, 'paid'));

        return back()->with('success', 'Ditandai sudah dibayar.');
    }

    public function flag(Request $request, string $id): RedirectResponse
    {
        $request->validate(['admin_notes' => 'required|string|max:500']);

        $s = ClipperSubmission::with('affiliate.user')->findOrFail($id);
        abort_if(! in_array($s->status, ['pending', 'approved']), 422);

        $s->update(['status' => 'flagged', 'admin_notes' => $request->admin_notes]);

        ActivityLog::record('clipper', 'flag', "Flag submission ID: {$id}", ClipperSubmission::class, $id);

        Mail::to($s->affiliate->user->email)->queue(new ClipperStatusMail($s, $s->affiliate->user, 'flagged'));

        return back()->with('success', 'Submission ditandai untuk ditinjau ulang.');
    }
}
