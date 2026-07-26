<?php

namespace App\Http\Controllers;

use App\Models\Series;
use App\Support\SeriesProductMapper;
use Inertia\Inertia;

class SeriesPageController extends Controller
{
    public function index()
    {
        $series = Series::active()
            ->orderBy('sort_order')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn ($s) => [
                'name'       => $s->name,
                'slug'       => $s->slug,
                'tagline'    => $s->tagline,
                'theme_color' => $s->theme_color,
                'hero_image' => $s->hero_image ? '/storage/' . $s->hero_image : null,
                'products'   => count($s->product_ids ?? []),
            ]);

        return Inertia::render('frontend/SeriesIndex', ['series' => $series]);
    }

    public function show(string $slug)
    {
        $series = Series::active()->where('slug', $slug)->firstOrFail();

        return Inertia::render('frontend/SeriesPage', [
            'series'   => [
                'name'            => $series->name,
                'slug'            => $series->slug,
                'tagline'         => $series->tagline,
                'hero_description' => $series->hero_description,
                'story'           => $series->story,
                'theme_color'     => $series->theme_color,
                'hero_image'      => $series->hero_image ? '/storage/' . $series->hero_image : null,
                'config'          => $series->config ?? [],
                'feature_blocks'  => collect($series->feature_blocks ?? [])->map(fn ($b) => [
                    'title'       => $b['title'] ?? '',
                    'description' => $b['description'] ?? '',
                    'layout'      => $b['layout'] ?? 'left',
                    'image'       => ! empty($b['image']) ? '/storage/' . $b['image'] : null,
                ])->values(),
                'gallery'         => collect($series->gallery ?? [])->map(fn ($p) => '/storage/' . $p)->values(),
                'specs'           => $series->specs ?? [],
            ],
            'products' => SeriesProductMapper::map($series->product_ids ?? []),
        ]);
    }
}
