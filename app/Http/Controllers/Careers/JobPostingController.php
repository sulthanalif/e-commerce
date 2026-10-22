<?php

namespace App\Http\Controllers\Careers;

use App\Helpers\ImageHandler;
use App\Http\Controllers\Controller;
use App\Http\Requests\JobPosting\StoreJobPostingRequest;
use App\Http\Requests\JobPosting\UpdateJobPostingRequest;
use App\Models\ActivityLog;
use App\Services\JobCategoryService;
use App\Services\JobPostingService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class JobPostingController extends Controller implements HasMiddleware
{
    public function __construct(
        private JobPostingService $service,
        private JobCategoryService $categoryService,
    ) {}

    public static function middleware(): array
    {
        return [
            new Middleware('can:job-posting-page', only: ['index']),
            new Middleware('can:job-posting-create', only: ['create', 'store']),
            new Middleware('can:job-posting-edit', only: ['edit', 'update']),
            new Middleware('can:job-posting-delete', only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        $perPage  = (int) $request->input('per_page', 15);
        $search   = $request->input('search');
        $postings = $this->service->paginate($perPage, $search);

        return Inertia::render('careers/job-posting/Index', [
            'postings' => $postings,
            'filters'  => $request->only(['search', 'per_page']),
        ]);
    }

    public function create()
    {
        return Inertia::render('careers/job-posting/Form', [
            'categories' => $this->categoryService->all(),
        ]);
    }

    public function store(StoreJobPostingRequest $request)
    {
        try {
            $this->service->store($request->toDto());
            ActivityLog::record('career', 'create', "Membuat lowongan kerja: {$request->title}", null, null, $request->title);
            return redirect()->route('careers.job-postings.index')->with('success', 'Lowongan kerja berhasil dibuat.');
        } catch (\Throwable $e) {
            Log::error('JobPosting store error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat menyimpan lowongan.')->withInput();
        }
    }

    public function edit(string $jobPosting)
    {
        $posting = $this->service->findById($jobPosting) ?? abort(404);

        return Inertia::render('careers/job-posting/Form', [
            'posting'    => $posting,
            'categories' => $this->categoryService->all(),
        ]);
    }

    public function update(UpdateJobPostingRequest $request, string $jobPosting)
    {
        $posting = $this->service->findById($jobPosting) ?? abort(404);

        try {
            $this->service->update($posting, $request->toDto());
            ActivityLog::record('career', 'update', "Mengubah lowongan kerja: {$posting->title}", null, $posting->id, $posting->title);
            return redirect()->route('careers.job-postings.index')->with('success', 'Lowongan kerja berhasil diperbarui.');
        } catch (\Throwable $e) {
            Log::error('JobPosting update error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat memperbarui lowongan.')->withInput();
        }
    }

    public function destroy(string $jobPosting)
    {
        $posting = $this->service->findById($jobPosting) ?? abort(404);

        try {
            $this->service->delete($posting);
            ActivityLog::record('career', 'delete', "Menghapus lowongan kerja: {$posting->title}", null, $posting->id, $posting->title);
            return redirect()->back()->with('success', 'Lowongan kerja berhasil dihapus.');
        } catch (\Throwable $e) {
            Log::error('JobPosting destroy error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat menghapus lowongan.');
        }
    }

    public function uploadImage(Request $request)
    {
        abort_unless($request->user()->canAny(['job-posting-create', 'job-posting-edit']), 403);
        $request->validate(['image' => 'required|file|mimes:jpg,jpeg,png,webp,gif|max:4096']);
        $path = ImageHandler::upload($request->file('image'), 'careers/content', null, 1200, 85);
        return response()->json(['url' => '/storage/' . $path]);
    }
}
