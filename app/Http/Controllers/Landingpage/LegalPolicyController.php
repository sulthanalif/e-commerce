<?php

namespace App\Http\Controllers\Landingpage;

use App\Http\Controllers\Controller;
use App\Http\Requests\Landingpage\UpdateLegalPolicyRequest;
use App\Models\ActivityLog;
use App\Models\LegalPolicy;
use App\Services\LegalPolicyService;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;

class LegalPolicyController extends Controller implements HasMiddleware
{
    public function __construct(private LegalPolicyService $service) {}

    public static function middleware(): array
    {
        return [
            new Middleware('can:landingpage-legal-page', only: ['index']),
            new Middleware('can:landingpage-legal-edit', only: ['update']),
        ];
    }

    public function index()
    {
        return Inertia::render('landingpage/Legal', [
            'policies' => $this->service->getAll(),
        ]);
    }

    public function update(UpdateLegalPolicyRequest $request, LegalPolicy $legal)
    {
        $updated = $this->service->update($legal, $request->validated());

        ActivityLog::record(
            'landingpage',
            'update',
            "Mengubah kebijakan legal: {$updated->title}",
            LegalPolicy::class,
            $updated->id,
            $updated->title
        );

        return back()->with('success', 'Kebijakan berhasil diperbarui.');
    }
}
