<?php

namespace App\Http\Controllers\Landingpage;

use App\Helpers\ImageHandler;
use App\Http\Controllers\Controller;
use App\Http\Requests\Section\PartnerBrandSectionRequest;
use App\Models\Brand;
use App\Models\Product;
use App\Services\PartnerBrandSectionService;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class PartnerBrandSectionController extends Controller implements HasMiddleware
{
    public function __construct(
        private PartnerBrandSectionService $service,
    ) {}

    public static function middleware(): array
    {
        return [
            new Middleware('can:landingpage-partner-brand-page', only: ['index']),
            new Middleware('can:landingpage-partner-brand-create', only: ['create', 'store']),
            new Middleware('can:landingpage-partner-brand-edit', only: ['edit', 'update']),
            new Middleware('can:landingpage-partner-brand-delete', only: ['destroy']),
        ];
    }

    public function index()
    {
        return Inertia::render('landingpage/PartnerBrand/Index', [
            'items' => $this->service->getAll()->map(fn ($item) => [
                'id'              => $item->id,
                'brand_name'      => $item->brand?->name,
                'start_date'      => $item->start_date?->toDateString(),
                'end_date'        => $item->end_date?->toDateString(),
                'is_active'       => $item->is_active,
                'banner_title'    => $item->banner_title,
                'banner_image'    => $item->banner_image ? '/storage/' . $item->banner_image : null,
            ]),
        ]);
    }

    public function create()
    {
        return Inertia::render('landingpage/PartnerBrand/Form', [
            'brands'    => Brand::where('is_active', true)
                            ->orderBy('order')
                            ->get(['id', 'name', 'slug']),
            'products'  => Product::where('is_active', true)
                            ->with(['images', 'skus', 'brand'])
                            ->get()
                            ->map(fn ($p) => [
                                'id'        => $p->id,
                                'name'      => $p->name,
                                'brand_id'  => $p->brand_id,
                                'brand'     => $p->brand?->name,
                                'image'     => ($pbi = ImageHandler::firstImagePath($p->images)) ? '/storage/'.$pbi : '/images/default.jpg',
                                'min_price' => (float) $p->skus->min('price'),
                            ]),
        ]);
    }

    public function store(PartnerBrandSectionRequest $request)
    {
        try {
            $this->service->store($request->toDto());
            return redirect()->route('landingpage.partner-brand.index')->with('success', 'Jadwal Partner Brand berhasil dibuat.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function edit(string $id)
    {
        $item = $this->service->findById($id);
        if (!$item) abort(404);

        return Inertia::render('landingpage/PartnerBrand/Form', [
            'item' => [
                'id'              => $item->id,
                'brand_id'        => $item->brand_id,
                'product_ids'     => $item->product_ids ?? [],
                'start_date'      => $item->start_date?->toDateString(),
                'end_date'        => $item->end_date?->toDateString(),
                'is_active'       => $item->is_active,
                'banner_badge'    => $item->banner_badge,
                'banner_title'    => $item->banner_title,
                'banner_subtitle' => $item->banner_subtitle,
                'banner_cta_text' => $item->banner_cta_text,
                'banner_cta_link' => $item->banner_cta_link,
                'banner_image'    => $item->banner_image ? '/storage/' . $item->banner_image : null,
                'banner_bg_from'  => $item->banner_bg_from ?? '#0a0a14',
                'banner_bg_to'    => $item->banner_bg_to   ?? '#0d1b3e',
            ],
            'brands'    => Brand::where('is_active', true)
                            ->orderBy('order')
                            ->get(['id', 'name', 'slug']),
            'products'  => Product::where('is_active', true)
                            ->with(['images', 'skus', 'brand'])
                            ->get()
                            ->map(fn ($p) => [
                                'id'        => $p->id,
                                'name'      => $p->name,
                                'brand_id'  => $p->brand_id,
                                'brand'     => $p->brand?->name,
                                'image'     => ($pbi = ImageHandler::firstImagePath($p->images)) ? '/storage/'.$pbi : '/images/default.jpg',
                                'min_price' => (float) $p->skus->min('price'),
                            ]),
        ]);
    }

    public function update(PartnerBrandSectionRequest $request, string $id)
    {
        try {
            $this->service->update($id, $request->toDto());
            return redirect()->route('landingpage.partner-brand.index')->with('success', 'Jadwal Partner Brand berhasil diperbarui.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function destroy(string $id)
    {
        try {
            $this->service->delete($id);
            return redirect()->back()->with('success', 'Jadwal Partner Brand berhasil dihapus.');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Gagal menghapus: ' . $e->getMessage());
        }
    }
}
