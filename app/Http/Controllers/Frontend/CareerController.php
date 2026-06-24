<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\JobApplication\StoreJobApplicationRequest;
use App\Services\JobApplicationService;
use App\Services\JobCategoryService;
use App\Services\JobPostingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class CareerController extends Controller
{
    public function __construct(
        private JobPostingService $postingService,
        private JobCategoryService $categoryService,
        private JobApplicationService $applicationService,
    ) {}

    public function index(Request $request)
    {
        $postings = $this->postingService->paginateActive(
            perPage: 12,
            categorySlug: $request->input('category'),
            employmentType: $request->input('type'),
        );

        return Inertia::render('frontend/Career', [
            'postings'   => $postings,
            'categories' => $this->categoryService->all(),
            'filters'    => $request->only(['category', 'type']),
        ]);
    }

    public function show(string $slug)
    {
        $posting = $this->postingService->findBySlug($slug);

        if (! $posting || ! $this->isVisible($posting)) {
            abort(404);
        }

        return Inertia::render('frontend/CareerDetail', [
            'posting' => $posting,
        ]);
    }

    public function apply(StoreJobApplicationRequest $request, string $id)
    {
        // ponytail: honeypot — bots fill hidden fields, humans skip them
        if ($request->filled('_hp')) {
            return redirect()->back()->with('success', 'Lamaran Anda berhasil dikirim. Kami akan menghubungi Anda segera.');
        }

        $posting = $this->postingService->findById($id);

        if (! $posting || ! $this->isVisible($posting)) {
            abort(404);
        }

        if ($posting->quota > 0) {
            $filled = $posting->applications()->whereNotIn('status', ['rejected'])->count();
            if ($filled >= $posting->quota) {
                return redirect()->back()->with('error', 'Maaf, posisi ini sudah penuh.');
            }
        }

        try {
            $this->applicationService->store($request->toDto($id));
            return redirect()->back()->with('success', 'Lamaran Anda berhasil dikirim. Kami akan menghubungi Anda segera.');
        } catch (\Throwable $e) {
            Log::error('Career apply error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat mengirim lamaran. Silakan coba lagi.');
        }
    }

    private function isVisible($posting): bool
    {
        if (! $posting->is_active) {
            return false;
        }
        if ($posting->published_at && $posting->published_at->isFuture()) {
            return false;
        }
        if ($posting->expired_at && $posting->expired_at->isPast()) {
            return false;
        }
        return true;
    }
}
