<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Services\LegalPolicyService;
use Inertia\Inertia;

class LegalController extends Controller
{
    public function __construct(private LegalPolicyService $service) {}

    public function show(?string $slug = null)
    {
        $policies = $this->service->getAll()->where('is_active', true)->values();

        abort_if($policies->isEmpty(), 404);

        if ($slug) {
            $activePolicy = $policies->firstWhere('slug', $slug)
                ?? $policies->firstWhere('key', $slug);

            abort_unless($activePolicy, 404);
        } else {
            // Default ke kebijakan pertama (garansi)
            $activePolicy = $policies->first();
        }

        $formatDate = fn ($p) => $p->last_updated_at?->translatedFormat('d F Y') ?? $p->updated_at->translatedFormat('d F Y');

        return Inertia::render('frontend/Legal', [
            'activePolicy' => [
                'id'              => $activePolicy->id,
                'key'             => $activePolicy->key,
                'title'           => $activePolicy->title,
                'slug'            => $activePolicy->slug,
                'summary'         => $activePolicy->summary,
                'content'         => $activePolicy->content,
                'meta_title'      => $activePolicy->meta_title,
                'meta_description'=> $activePolicy->meta_description,
                'is_active'       => $activePolicy->is_active,
                'last_updated_at' => $formatDate($activePolicy),
            ],
            'policies'     => $policies->map(fn ($p) => [
                'id'              => $p->id,
                'key'             => $p->key,
                'title'           => $p->title,
                'slug'            => $p->slug,
                'summary'         => $p->summary,
                'last_updated_at' => $formatDate($p),
            ]),
        ]);
    }
}
