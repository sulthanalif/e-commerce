<?php

namespace App\Http\Controllers;

use App\Helpers\ImageHandler;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Event;
use App\Models\GamingPc;
use App\Models\PartnerBrandSection;
use App\Models\Product;
use App\Models\SearchingCategory;
use App\Services\FeaturedSectionService;
use App\Services\FooterService;
use App\Services\HeaderService;
use App\Services\LandingPageService;
use App\Services\TestimonialService;
use App\Services\WhyChooseUsService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class LandingPageController extends Controller
{
    public function __construct(
        protected HeaderService $headerService,
        protected FeaturedSectionService $featuredService,
        protected WhyChooseUsService $whyChooseService,
        protected TestimonialService $testimonialService,
        protected FooterService $footerService
    ) {}

    private function resolvePartnerBrands(): ?array
    {
        $setting = PartnerBrandSection::with('brand')->first();

        if (! $setting || ! $setting->is_active || ! $setting->brand_id || empty($setting->product_ids)) {
            return null;
        }

        $today = today()->toDateString();
        if ($setting->start_date && $setting->start_date->toDateString() > $today) return null;
        if ($setting->end_date   && $setting->end_date->toDateString()   < $today) return null;

        $products = Product::whereIn('id', $setting->product_ids)
            ->where('is_active', true)
            ->with([
                'images', 'skus.attributeValues.attribute',
                'discountItems' => fn ($q) => $q
                    ->whereHas('discount', fn ($dq) => $dq
                        ->where('is_active', true)
                        ->whereDate('start_date', '<=', today())
                        ->whereDate('end_date', '>=', today())
                    )->with('discount'),
            ])
            ->get()
            ->map(function ($p) {
                $minPrice = (float) $p->skus->min('price');
                $discItem = $p->discountItems->first();
                $discounted = null;
                if ($discItem) {
                    $discounted = $discItem->type === 'percentage'
                        ? round($minPrice * (1 - $discItem->value / 100))
                        : max(0, $minPrice - (float) $discItem->value);
                }
                return [
                    'id'               => $p->id,
                    'sku_id'           => $p->skus->first()?->id,
                    'name'             => $p->name,
                    'image'            => ($img = ImageHandler::firstImagePath($p->images)) ? '/storage/'.$img : '/images/default.jpg',
                    'min_price'        => $minPrice,
                    'discount_type'    => $discItem?->type,
                    'discount_value'   => $discItem ? (float) $discItem->value : null,
                    'discounted_price' => $discounted,
                    'skus'             => $p->skus->map(function ($sku) use ($discItem) {
                        $raw  = (float) $sku->price;
                        $disc = null;
                        if ($discItem) {
                            $disc = $discItem->type === 'percentage'
                                ? round($raw * (1 - $discItem->value / 100))
                                : max(0, $raw - (float) $discItem->value);
                        }
                        return [
                            'id'             => $sku->id,
                            'sku_code'       => $sku->sku_code,
                            'price'          => $disc ?? $raw,
                            'original_price' => $disc ? $raw : null,
                            'stock'          => (int) $sku->stock,
                            'attributes'     => $sku->attributeValues->map(fn ($av) => [
                                'name'  => $av->attribute?->name ?? '',
                                'value' => $av->value,
                            ])->values()->toArray(),
                        ];
                    })->values()->toArray(),
                ];
            })
            ->values()
            ->toArray();

        if (empty($products)) return null;

        return [
            'brand_name'      => $setting->brand?->name ?? '',
            'brand_slug'      => $setting->brand?->slug ?? '',
            'products'        => $products,
            'banner_badge'    => $setting->banner_badge,
            'banner_title'    => $setting->banner_title,
            'banner_subtitle' => $setting->banner_subtitle,
            'banner_cta_text' => $setting->banner_cta_text,
            'banner_cta_link' => $setting->banner_cta_link,
            'banner_image'    => $setting->banner_image ? '/storage/' . $setting->banner_image : null,
            'banner_bg_from'  => $setting->banner_bg_from ?? '#0a0a14',
            'banner_bg_to'    => $setting->banner_bg_to   ?? '#0d1b3e',
        ];
    }

    private function buildCategoryGroups(?SearchingCategory $sc): \Illuminate\Support\Collection
    {
        $parents = Category::whereNull('parent_id')
            ->where('is_active', true)
            ->when($sc?->category_ids, fn ($q) => $q->whereIn('id', $sc->category_ids))
            ->with(['children' => fn ($q) => $q
                ->where('is_active', true)
                ->when($sc?->child_category_ids, fn ($q2) => $q2->whereIn('id', $sc->child_category_ids))
                ->orderBy('id')
            ])
            ->get();

        // Collect all child IDs for a single brand-lookup query
        $childIds = $parents->flatMap(fn ($p) => $p->children->pluck('id'))->toArray();

        // One query: distinct brand name per category_id
        $brandsByCategory = Product::whereIn('products.category_id', $childIds)
            ->whereNotNull('products.brand_id')
            ->where('products.is_active', true)
            ->join('brands', 'products.brand_id', '=', 'brands.id')
            ->select('products.category_id', 'brands.name as brand_name')
            ->distinct()
            ->get()
            ->groupBy('category_id')
            ->map(fn ($rows) => $rows->pluck('brand_name')->sort()->values()->join(' · '));

        return $parents->map(fn ($parent) => [
            'id'       => $parent->id,
            'name'     => $parent->name,
            'slug'     => $parent->slug,
            'icon'     => $parent->icon,
            'children' => $parent->children->map(fn ($child) => [
                'id'          => $child->id,
                'name'        => $child->name,
                'slug'        => $child->slug,
                'icon'        => $child->icon,
                'description' => $child->description,
                'brand_names' => $brandsByCategory[$child->id] ?? null,
            ])->values(),
        ]);
    }

    public function index()
    {
        $activeEvent = Event::active()->where('is_homepage', true)->first();
        if ($activeEvent) {
            return redirect()->route('event.show', $activeEvent->slug);
        }

        $searchingCategory = SearchingCategory::first();

        return Inertia::render('frontend/Home', [
            'header'      => $this->headerService->dataHeader(),
            'footer'      => $this->footerService->getLatest(),
            'brands'      => Brand::where('is_active', true)
                                ->when($searchingCategory?->brand_ids, fn ($q) => $q->whereIn('id', $searchingCategory->brand_ids))
                                ->get(),

            // 1. Seksi Searching Category (Grid)
            'searchingCategory' => $searchingCategory,
            'categories'        => $this->buildCategoryGroups($searchingCategory),

            // 2. Seksi Featured Products
            'featured'          => $this->featuredService->getLatest(), // Pengaturan seksi (title/subtitle)
            'featured_products' => Product::where('is_featured', true)
                                    ->with([
                                        'images', 'category', 'skus.attributeValues.attribute',
                                        'discountItems' => fn ($q) => $q
                                            ->whereHas('discount', fn ($dq) => $dq
                                                ->where('is_active', true)
                                                ->whereDate('start_date', '<=', today())
                                                ->whereDate('end_date', '>=', today())
                                            )->with('discount'),
                                    ])
                                    ->get()
                                    ->map(function ($p) {
                                        $minPrice   = (float) $p->skus->min('price');
                                        $discItem   = $p->discountItems->first();
                                        $discounted = null;
                                        if ($discItem) {
                                            $discounted = $discItem->type === 'percentage'
                                                ? round($minPrice * (1 - $discItem->value / 100))
                                                : max(0, $minPrice - (float) $discItem->value);
                                        }

                                        return [
                                            'id'               => $p->id,
                                            'sku_id'           => $p->skus->first()?->id,
                                            'name'             => $p->name,
                                            'slug'             => $p->slug,
                                            'category'         => $p->category->name ?? 'Uncategorized',
                                            'category_id'      => $p->category?->id,
                                            'image'            => ($img2 = ImageHandler::firstImagePath($p->images)) ? '/storage/'.$img2 : '/images/default.jpg',
                                            'min_price'        => $minPrice,
                                            'discount_type'    => $discItem?->type,
                                            'discount_value'   => $discItem ? (float) $discItem->value : null,
                                            'discounted_price' => $discounted,
                                            'skus'             => $p->skus->map(function ($sku) use ($discItem) {
                                                $raw  = (float) $sku->price;
                                                $disc = null;
                                                if ($discItem) {
                                                    $disc = $discItem->type === 'percentage'
                                                        ? round($raw * (1 - $discItem->value / 100))
                                                        : max(0, $raw - (float) $discItem->value);
                                                }
                                                return [
                                                    'id'             => $sku->id,
                                                    'sku_code'       => $sku->sku_code,
                                                    'price'          => $disc ?? $raw,
                                                    'original_price' => $disc ? $raw : null,
                                                    'stock'          => (int) $sku->stock,
                                                    'attributes'     => $sku->attributeValues->map(fn ($av) => [
                                                        'name'  => $av->attribute?->name ?? '',
                                                        'value' => $av->value,
                                                    ])->values()->toArray(),
                                                ];
                                            })->values()->toArray(),
                                        ];
                                    }),

            // 3. Kategori untuk Tab Filter di Featured Section (dari pilihan admin)
            'tab_categories'    => function () {
                $featured = $this->featuredService->getLatest();
                if ($featured && ! empty($featured->category_ids)) {
                    return Category::whereIn('id', $featured->category_ids)
                        ->where('is_active', true)
                        ->get(['id', 'name']);
                }
                return collect();
            },

            // 4. Seksi Gaming PC (Configurator Teaser)
            'gamingPC'          => GamingPc::first(), // SANGAT PENTING: Jangan sampai terlewat!

            // 5. Seksi Kredibilitas
            'whyChoose'         => $this->whyChooseService->getLatest(),
            'testimonial'       => $this->testimonialService->getLatest(),

            // 6. Partner Brand Marquee
            'partnerBrand'      => $this->resolvePartnerBrands(),
        ]);
    }
}
