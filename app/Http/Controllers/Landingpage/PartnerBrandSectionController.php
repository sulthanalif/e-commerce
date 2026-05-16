<?php

namespace App\Http\Controllers\Landingpage;

use App\Http\Controllers\Controller;
use App\Http\Requests\Section\PartnerBrandSectionRequest;
use App\Models\Brand;
use App\Models\Product;
use App\Services\PartnerBrandSectionService;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class PartnerBrandSectionController extends Controller
{
    public function __construct(
        private PartnerBrandSectionService $service,
    ) {}

    public function index()
    {
        $setting = $this->service->getLatest();

        return Inertia::render('landingpage/PartnerBrand', [
            'partnerBrand' => $setting ? [
                'id'              => $setting->id,
                'brand_id'        => $setting->brand_id,
                'product_ids'     => $setting->product_ids ?? [],
                'start_date'      => $setting->start_date?->toDateString(),
                'end_date'        => $setting->end_date?->toDateString(),
                'is_active'       => $setting->is_active,
                'banner_badge'    => $setting->banner_badge,
                'banner_title'    => $setting->banner_title,
                'banner_subtitle' => $setting->banner_subtitle,
                'banner_cta_text' => $setting->banner_cta_text,
                'banner_cta_link' => $setting->banner_cta_link,
                'banner_image'    => $setting->banner_image ? '/storage/' . $setting->banner_image : null,
                'banner_bg_from'  => $setting->banner_bg_from ?? '#0a0a14',
                'banner_bg_to'    => $setting->banner_bg_to   ?? '#0d1b3e',
            ] : null,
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
                                'image'     => $p->images->first()
                                                ? '/storage/' . $p->images->first()->image_path
                                                : '/images/default.jpg',
                                'min_price' => (float) $p->skus->min('price'),
                            ]),
        ]);
    }

    public function update(PartnerBrandSectionRequest $request)
    {
        try {
            $this->service->update($request->toDto());

            return redirect()->back()->with('success', 'Pengaturan Partner Brand berhasil diperbarui.');
        } catch (\Throwable $e) {
            Log::error('PartnerBrandSection update error: ' . $e->getMessage());

            return redirect()->back()->with('error', 'Gagal memperbarui: ' . $e->getMessage());
        }
    }
}
