<?php

namespace App\Http\Controllers;

use App\Models\Portfolio;
use App\Services\PcPackageService;
use Inertia\Inertia;

class PortfolioController extends Controller
{
    public function __construct(private PcPackageService $packages) {}

    public function index()
    {
        $portfolio = Portfolio::singleton();

        abort_unless($portfolio->is_active, 404);

        return Inertia::render('frontend/Portfolio', [
            'portfolio' => [
                'name'             => $portfolio->name,
                'tagline'          => $portfolio->tagline,
                'hero_description' => $portfolio->hero_description,
                'story'            => $portfolio->story,
                'hero_image'       => $portfolio->hero_image ? '/storage/' . $portfolio->hero_image : null,
                'config'           => $portfolio->config ?? [],
                'feature_blocks'   => collect($portfolio->feature_blocks ?? [])->map(fn ($b) => [
                    'title'       => $b['title'] ?? '',
                    'description' => $b['description'] ?? '',
                    'layout'      => $b['layout'] ?? 'left',
                    'image'       => ! empty($b['image']) ? '/storage/' . $b['image'] : null,
                ])->values(),
                'gallery'          => collect($portfolio->gallery ?? [])->map(fn ($p) => '/storage/' . $p)->values(),
                'specs'            => $portfolio->specs ?? [],
            ],
            'builds' => $this->packages->formatByIds($portfolio->pc_package_ids ?? []),
        ]);
    }

    /** Halaman kustomisasi satu build. */
    public function show(string $package)
    {
        $portfolio = Portfolio::singleton();

        abort_unless($portfolio->is_active, 404);

        $build = collect($this->packages->formatByIds($portfolio->pc_package_ids ?? []))
            ->firstWhere('id', $package);

        abort_if(! $build, 404);

        return Inertia::render('frontend/PortfolioBuild', [
            'build'   => $build,
            // Hanya slot yang dipakai build ini — payload jauh lebih kecil daripada
            // mengirim seluruh katalog seperti halaman /pc-builder.
            'options' => $this->packages->productOptions(array_keys($build['components'])),
        ]);
    }
}
