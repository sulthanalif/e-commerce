<?php

namespace App\Http\Controllers\Landingpage;

use App\Helpers\ImageHandler;
use App\Http\Controllers\Controller;
use App\Http\Requests\PortfolioRequest;
use App\Models\PcPackage;
use App\Models\Portfolio;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;

class PortfolioController extends Controller implements HasMiddleware
{
    /** Folder storage warisan nama fitur lama — path gambar lama sudah tersimpan di DB. */
    private const IMAGE_DIR = 'series';

    public static function middleware(): array
    {
        return [
            new Middleware('can:landingpage-portfolio-page', only: ['index']),
            new Middleware('can:landingpage-portfolio-edit', only: ['update']),
        ];
    }

    public function index()
    {
        $portfolio = Portfolio::singleton();

        return Inertia::render('landingpage/Portfolio', [
            'portfolio' => [
                'name'             => $portfolio->name,
                'is_active'        => $portfolio->is_active,
                'tagline'          => $portfolio->tagline,
                'hero_description' => $portfolio->hero_description,
                'story'            => $portfolio->story,
                'hero_image'       => $portfolio->hero_image ? '/storage/' . $portfolio->hero_image : null,
                'config'           => $portfolio->config ?? [],
                // feature_blocks/gallery keep RAW storage paths (round-tripped on submit).
                'feature_blocks'   => $portfolio->feature_blocks ?? [],
                'gallery'          => $portfolio->gallery ?? [],
                'specs'            => $portfolio->specs ?? [],
                'pc_package_ids'   => $portfolio->pc_package_ids ?? [],
            ],
            'packages' => $this->packageOptions(),
        ]);
    }

    public function update(PortfolioRequest $request)
    {
        $portfolio = Portfolio::singleton();
        $old       = $portfolio->only(['feature_blocks', 'gallery']);

        $portfolio->update($this->buildData($request, $portfolio));

        $this->cleanupOrphans($old, $portfolio);

        return back()->with('success', 'Portfolio berhasil diperbarui.');
    }

    // ─── Helpers ──────────────────────────────────────────────────────

    private function packageOptions(): \Illuminate\Support\Collection
    {
        return PcPackage::where('is_active', true)
            ->whereNull('user_id')
            ->with(['items.sku'])
            ->orderBy('type')->orderBy('order')
            ->get()
            ->map(fn ($p) => [
                'id'          => $p->id,
                'name'        => $p->name,
                'code'        => $p->code,
                'type'        => $p->type,
                'badge'       => $p->badge,
                'budget_tier' => $p->budget_tier,
                'items_count' => $p->items->count(),
                'total_price' => (float) $p->items->sum(fn ($i) => (float) ($i->sku?->price ?? 0)),
            ]);
    }

    private function buildData(PortfolioRequest $request, Portfolio $existing): array
    {
        // Hero image (wider cap for a crisp large hero)
        $heroPath = $existing->getRawOriginal('hero_image');
        if ($request->hasFile('hero_image')) {
            $heroPath = ImageHandler::upload($request->file('hero_image'), self::IMAGE_DIR, $heroPath, 1600);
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
                $image = ImageHandler::upload($blockFiles[$i], self::IMAGE_DIR, null, 1200);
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
            if ($file) $gallery[] = ImageHandler::upload($file, self::IMAGE_DIR, null, 1200);
        }

        // Specs — drop empty rows.
        $specs = collect($request->input('specs', []) ?? [])
            ->filter(fn ($s) => ! empty($s['label']) || ! empty($s['value']))
            ->map(fn ($s) => ['label' => $s['label'] ?? '', 'value' => $s['value'] ?? ''])
            ->values()->toArray();

        return [
            'name'             => $request->input('name'),
            'is_active'        => $request->boolean('is_active'),
            'tagline'          => $request->input('tagline'),
            'hero_description' => $request->input('hero_description'),
            'story'            => $request->input('story'),
            'hero_image'       => $heroPath,
            'config'           => $request->input('config', []) ?? [],
            'feature_blocks'   => $featureBlocks,
            'gallery'          => $gallery,
            'specs'            => $specs,
            'pc_package_ids'   => array_values($request->input('pc_package_ids', []) ?? []),
        ];
    }

    /** Delete image files that existed before the update but are no longer referenced. */
    private function cleanupOrphans(array $old, Portfolio $portfolio): void
    {
        $oldPaths = collect($old['gallery'] ?? [])
            ->merge(collect($old['feature_blocks'] ?? [])->pluck('image'))
            ->filter()->all();

        $newPaths = collect($portfolio->gallery ?? [])
            ->merge(collect($portfolio->feature_blocks ?? [])->pluck('image'))
            ->filter()->all();

        foreach (array_diff($oldPaths, $newPaths) as $orphan) {
            ImageHandler::delete($orphan);
        }
    }
}
