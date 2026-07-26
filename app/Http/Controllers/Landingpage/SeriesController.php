<?php

namespace App\Http\Controllers\Landingpage;

use App\Helpers\ImageHandler;
use App\Http\Controllers\Controller;
use App\Http\Requests\SeriesRequest;
use App\Models\Product;
use App\Models\Series;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;

class SeriesController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:landingpage-series-page',   only: ['index']),
            new Middleware('can:landingpage-series-create', only: ['create', 'store']),
            new Middleware('can:landingpage-series-edit',   only: ['edit', 'update']),
            new Middleware('can:landingpage-series-delete', only: ['destroy']),
        ];
    }

    public function index()
    {
        $series = Series::orderBy('sort_order')->orderByDesc('created_at')->get()->map(fn ($s) => [
            'id'          => $s->id,
            'name'        => $s->name,
            'slug'        => $s->slug,
            'is_active'   => $s->is_active,
            'theme_color' => $s->theme_color,
            'hero_image'  => $s->hero_image ? '/storage/' . $s->hero_image : null,
            'products'    => count($s->product_ids ?? []),
        ]);

        return Inertia::render('landingpage/Series/Index', ['series' => $series]);
    }

    public function create()
    {
        return Inertia::render('landingpage/Series/Form', [
            'series'   => null,
            'products' => $this->productOptions(),
        ]);
    }

    public function store(SeriesRequest $request)
    {
        Series::create($this->buildData($request, null));

        return redirect()->route('landingpage.series.index')
            ->with('success', 'Series berhasil dibuat.');
    }

    public function edit(string $id)
    {
        $series = Series::findOrFail($id);

        return Inertia::render('landingpage/Series/Form', [
            'series' => [
                'id'              => $series->id,
                'name'            => $series->name,
                'slug'            => $series->slug,
                'is_active'       => $series->is_active,
                'sort_order'      => $series->sort_order,
                'tagline'         => $series->tagline,
                'hero_description' => $series->hero_description,
                'story'           => $series->story,
                'theme_color'     => $series->theme_color,
                'hero_image'      => $series->hero_image ? '/storage/' . $series->hero_image : null,
                'config'          => $series->config ?? [],
                // feature_blocks/gallery keep RAW storage paths (round-tripped on submit).
                'feature_blocks'  => $series->feature_blocks ?? [],
                'gallery'         => $series->gallery ?? [],
                'specs'           => $series->specs ?? [],
                'product_ids'     => $series->product_ids ?? [],
            ],
            'products' => $this->productOptions(),
        ]);
    }

    public function update(SeriesRequest $request, string $id)
    {
        $series = Series::findOrFail($id);
        $old    = $series->only(['feature_blocks', 'gallery']);

        $series->update($this->buildData($request, $series));

        $this->cleanupOrphans($old, $series);

        return redirect()->route('landingpage.series.index')
            ->with('success', 'Series berhasil diperbarui.');
    }

    public function destroy(string $id)
    {
        $series = Series::findOrFail($id);

        foreach ($this->collectImagePaths($series) as $path) {
            ImageHandler::delete($path);
        }
        $series->delete();

        return redirect()->route('landingpage.series.index')
            ->with('success', 'Series berhasil dihapus.');
    }

    // ─── Helpers ──────────────────────────────────────────────────────

    private function productOptions(): \Illuminate\Support\Collection
    {
        return Product::where('is_active', true)
            ->with(['images', 'skus', 'brand'])
            ->get()
            ->map(fn ($p) => [
                'id'        => $p->id,
                'name'      => $p->name,
                'brand'     => $p->brand?->name ?? '',
                'image'     => ($img = ImageHandler::firstImagePath($p->images)) ? '/storage/'.$img : '/images/default.jpg',
                'min_price' => (float) $p->skus->min('price'),
            ]);
    }

    private function buildData(SeriesRequest $request, ?Series $existing): array
    {
        // Hero image (wider cap for a crisp large hero)
        $heroPath = $existing?->getRawOriginal('hero_image');
        if ($request->hasFile('hero_image')) {
            $heroPath = ImageHandler::upload($request->file('hero_image'), 'series', $heroPath, 1600);
        } elseif ($request->boolean('remove_hero_image') && $heroPath) {
            ImageHandler::delete($heroPath);
            $heroPath = null;
        }

        // Feature blocks — each may carry a new image file at the same index.
        $blocks     = $request->input('feature_blocks', []) ?? [];
        $blockFiles = $request->file('feature_block_files', []) ?? [];
        $featureBlocks = collect($blocks)->map(function ($block, $i) use ($blockFiles) {
            $image = $block['image'] ?? null;
            if (! empty($blockFiles[$i])) {
                $image = ImageHandler::upload($blockFiles[$i], 'series', null, 1200);
            }
            return [
                'title'       => $block['title'] ?? '',
                'description' => $block['description'] ?? '',
                'layout'      => in_array($block['layout'] ?? 'left', ['left', 'right'], true) ? $block['layout'] : 'left',
                'image'       => $image,
            ];
        })->values()->toArray();

        // Gallery — kept paths + newly uploaded files.
        $gallery = array_values(array_filter($request->input('gallery', []) ?? []));
        foreach (($request->file('gallery_files', []) ?? []) as $file) {
            if ($file) $gallery[] = ImageHandler::upload($file, 'series', null, 1200);
        }

        // Specs — drop empty rows.
        $specs = collect($request->input('specs', []) ?? [])
            ->filter(fn ($s) => ! empty($s['label']) || ! empty($s['value']))
            ->map(fn ($s) => ['label' => $s['label'] ?? '', 'value' => $s['value'] ?? ''])
            ->values()->toArray();

        return [
            'name'            => $request->input('name'),
            'slug'            => $request->input('slug'),
            'is_active'       => $request->boolean('is_active'),
            'sort_order'      => (int) ($request->input('sort_order') ?? 0),
            'tagline'         => $request->input('tagline'),
            'hero_description' => $request->input('hero_description'),
            'story'           => $request->input('story'),
            'theme_color'     => $request->input('theme_color') ?: '#2563eb',
            'hero_image'      => $heroPath,
            'config'          => $request->input('config', []) ?? [],
            'feature_blocks'  => $featureBlocks,
            'gallery'         => $gallery,
            'specs'           => $specs,
            'product_ids'     => array_values($request->input('product_ids', []) ?? []),
        ];
    }

    /** Delete image files that existed before the update but are no longer referenced. */
    private function cleanupOrphans(array $old, Series $series): void
    {
        $oldPaths = collect($old['gallery'] ?? [])
            ->merge(collect($old['feature_blocks'] ?? [])->pluck('image'))
            ->filter()->all();

        $newPaths = collect($series->gallery ?? [])
            ->merge(collect($series->feature_blocks ?? [])->pluck('image'))
            ->filter()->all();

        foreach (array_diff($oldPaths, $newPaths) as $orphan) {
            ImageHandler::delete($orphan);
        }
    }

    private function collectImagePaths(Series $series): array
    {
        return collect([$series->getRawOriginal('hero_image')])
            ->merge($series->gallery ?? [])
            ->merge(collect($series->feature_blocks ?? [])->pluck('image'))
            ->filter()->all();
    }
}
