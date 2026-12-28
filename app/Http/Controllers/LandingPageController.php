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
use App\Services\BlogPostService;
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
    /** Partner Brand tampil 4 kolom × 2 baris. */
    private const PARTNER_BRAND_LIMIT = 8;

    public function __construct(
        protected HeaderService $headerService,
        protected FeaturedSectionService $featuredService,
        protected WhyChooseUsService $whyChooseService,
        protected TestimonialService $testimonialService,
        protected FooterService $footerService,
        protected BlogPostService $blogPostService,
    ) {}

    private function eventLabelMap(): array
    {
        return Event::whereNotNull('discount_id')
            ->pluck('name', 'discount_id')
            ->toArray();
    }

    private function resolvePartnerBrands(): ?array
    {
        $today = today()->toDateString();
        $setting = PartnerBrandSection::with('brand')
            ->where('is_active', true)
            ->where('start_date', '<=', $today)
            ->where('end_date', '>=', $today)
            ->first();

        if (! $setting) {
            return null;
        }

        $brandIds = $setting->resolved_brand_ids;
        if (empty($brandIds) || empty($setting->product_ids)) {
            return null;
        }

        $brands = Brand::whereIn('id', $brandIds)->get();
        if ($brands->isEmpty()) {
            return null;
        }

        $brandNames = $brands->pluck('name')->join(' × ');
        $primaryBrand = $brands->first();

        $activeDiscount = fn ($q) => $q->whereHas('discount', fn ($dq) => $dq
            ->where('is_active', true)
            ->whereDate('start_date', '<=', today())
            ->whereDate('end_date', '>=', today())
        );

        $eventLabels = $this->eventLabelMap();

        $pinnedIds = $setting->pinned_product_ids ?? [];

        $products = Product::whereIn('id', $setting->product_ids)
            ->where('is_active', true)
            // Produk yang semua SKU-nya habis tidak ditampilkan sama sekali.
            ->whereHas('skus', fn ($q) => $q->where('stock', '>', 0))
            ->with([
                'brand',
                'images',
                'skus' => fn ($q) => $q->with([
                    'attributeValues.attribute',
                    'image',
                    'discountItems' => $activeDiscount,
                ]),
            ])
            ->withCount('reviews')
            ->withAvg('reviews', 'rating')
            ->withSum([
                'orderItems as sold_count' => fn ($q) => $q->whereHas('order', fn ($oq) => $oq->whereNotIn('status', ['cancelled'])),
            ], 'quantity')
            ->get()
            // Section ini tampil 4 kolom × 2 baris. Yang di-pin selalu dapat slot
            // dan urut paling depan; sisa slotnya diisi acak tiap kali halaman
            // dimuat, biar produk lain kebagian tampil juga.
            ->pipe(function ($all) use ($pinnedIds) {
                [$pinned, $rest] = $all->partition(fn ($p) => in_array($p->id, $pinnedIds));

                return $pinned->values()
                    ->concat($rest->shuffle())
                    ->take(self::PARTNER_BRAND_LIMIT);
            })
            ->map(function ($p) use ($eventLabels, $pinnedIds, $brandNames) {
                $minPrice      = (float) $p->skus->min('price');
                $discItem      = null;
                $discounted    = null;
                $bestOriginal  = null;
                $bestSkuId     = null;
                $discountLabel = null;
                foreach ($p->skus as $sku) {
                    $di = $sku->appliedDiscount();
                    if (! $di) continue;
                    $raw = (float) $sku->price;
                    $fp  = $di->applyTo($raw);
                    if ($discounted === null || $fp < $discounted) {
                        $discounted    = $fp;
                        $bestOriginal  = $raw;
                        $discItem      = $di;
                        $bestSkuId     = $sku->id;
                        $discountLabel = $eventLabels[$di->discount_id] ?? null;
                    }
                }
                return [
                    'id'                  => $p->id,
                    'sku_id'              => $bestSkuId ?? $p->skus->first()?->id,
                    'name'                => $p->name,
                    'brand_name'          => $p->brand?->name ?? $brandNames,
                    'brand_slug'          => $p->brand?->slug ?? '',
                    'is_pinned'           => in_array($p->id, $pinnedIds),
                    'image'               => ($img = ImageHandler::firstImagePath($p->images)) ? '/storage/'.$img : '/images/default.jpg',
                    'min_price'           => $minPrice,
                    'best_original_price' => $bestOriginal,
                    'discount_type'       => $discItem?->type,
                    'discount_value'      => $discItem ? (float) $discItem->value : null,
                    'discounted_price'    => $discounted,
                    'discount_label'      => $discountLabel,
                    'rating'              => round((float) ($p->reviews_avg_rating ?? 0), 1),
                    'reviews'             => $p->reviews_count ?? 0,
                    'sold'                => (int) ($p->sold_count ?? 0),
                    'skus'             => $p->skus->map(function ($sku) use ($eventLabels) {
                        $raw  = (float) $sku->price;
                        $di   = $sku->appliedDiscount();
                        $disc = $di?->applyTo($raw);
                        return [
                            'id'             => $sku->id,
                            'sku_code'       => $sku->sku_code,
                            'price'          => $disc ?? $raw,
                            'original_price' => $disc ? $raw : null,
                            'stock'          => (int) $sku->stock,
                            'discount_label' => $di ? ($eventLabels[$di->discount_id] ?? null) : null,
                            'image'          => $sku->image ? '/storage/' . $sku->image->image_path : null,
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
            'brand_name'      => $brandNames,
            'brand_names'     => $brands->pluck('name')->all(),
            'brand_slug'      => $primaryBrand?->slug ?? '',
            'is_collab'       => $brands->count() > 1,
            'products'        => $products,
            'section_title'   => $setting->section_title,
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
            ->orderBy('name')
            ->with(['children' => fn ($q) => $q
                ->where('is_active', true)
                ->when($sc?->child_category_ids, fn ($q2) => $q2->whereIn('id', $sc->child_category_ids))
                ->orderBy('name')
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
        $searchingCategory = SearchingCategory::first();
        $eventLabels       = $this->eventLabelMap();

        return Inertia::render('frontend/Home', [
            'header'      => $this->headerService->dataHeader(),
            'footer'      => $this->footerService->getLatest(),
            'brands'      => Brand::where('is_active', true)
                                ->when($searchingCategory?->brand_ids, fn ($q) => $q->whereIn('id', $searchingCategory->brand_ids))
                                ->orderBy('name')
                                ->get(),

            // 1. Section Searching Category (Grid)
            'searchingCategory' => $searchingCategory,
            'categories'        => $this->buildCategoryGroups($searchingCategory),

            // 2. Section Featured Products
            'featured'          => $this->featuredService->getLatest(), // Pengaturan section (title/subtitle)
            'featured_products' => function () {
                $featured = $this->featuredService->getLatest();

                // Section dinonaktifkan — jangan tampilkan produk apapun
                if (! $featured || ! $featured->is_active) {
                    return collect();
                }

                // [id => posisi], urutannya diatur admin
                $pinOrder = array_flip($featured->pinned_product_ids ?? []);

                $query = Product::query();
                if (! empty($featured->product_ids)) {
                    $query->whereIn('id', $featured->product_ids);
                } else {
                    $query->where('is_featured', true);
                }

                return $query->where('is_active', true)
                            ->with([
                                'images', 'category',
                                'skus' => fn ($q) => $q->with([
                                    'attributeValues.attribute',
                                    'image',
                                    'discountItems' => fn ($dq) => $dq->whereHas('discount', fn ($ddq) => $ddq
                                        ->where('is_active', true)
                                        ->whereDate('start_date', '<=', today())
                                        ->whereDate('end_date', '>=', today())
                                    ),
                                ]),
                            ])
                            ->withCount('reviews')
                            ->withAvg('reviews', 'rating')
                            ->withSum([
                                'orderItems as sold_count' => fn ($q) => $q->whereHas('order', fn ($oq) => $oq->whereNotIn('status', ['cancelled'])),
                            ], 'quantity')
                            ->get()
                            ->sortBy(fn ($p) => $pinOrder[$p->id] ?? PHP_INT_MAX)
                            ->values()
                            ->map(function ($p) use ($pinOrder) {
                                $eventLabels = $this->eventLabelMap();
                                $minPrice      = (float) $p->skus->min('price');
                                $discItem      = null;
                                $discounted    = null;
                                $bestOriginal  = null;
                                $bestSkuId     = null;
                                $discountLabel = null;
                                foreach ($p->skus as $sku) {
                                    $di = $sku->appliedDiscount();
                                    if (! $di) continue;
                                    $raw = (float) $sku->price;
                                    $fp  = $di->applyTo($raw);
                                    if ($discounted === null || $fp < $discounted) {
                                        $discounted    = $fp;
                                        $bestOriginal  = $raw;
                                        $discItem      = $di;
                                        $bestSkuId     = $sku->id;
                                        $discountLabel = $eventLabels[$di->discount_id] ?? null;
                                    }
                                }

                                return [
                                    'id'                  => $p->id,
                                    'sku_id'              => $bestSkuId ?? $p->skus->first()?->id,
                                    'name'                => $p->name,
                                    'slug'                => $p->slug,
                                    'category'            => $p->category->name ?? 'Uncategorized',
                                    'category_id'         => $p->category?->id,
                                    'is_pinned'           => isset($pinOrder[$p->id]),
                                    'image'               => ($img2 = ImageHandler::firstImagePath($p->images)) ? '/storage/'.$img2 : '/images/default.jpg',
                                    'min_price'           => $minPrice,
                                    'best_original_price' => $bestOriginal,
                                    'discount_type'       => $discItem?->type,
                                    'discount_value'      => $discItem ? (float) $discItem->value : null,
                                    'discounted_price'    => $discounted,
                                    'discount_label'      => $discountLabel,
                                    'rating'              => round((float) ($p->reviews_avg_rating ?? 0), 1),
                                    'reviews'             => $p->reviews_count ?? 0,
                                    'sold'                => (int) ($p->sold_count ?? 0),
                                    'skus'             => $p->skus->map(function ($sku) use ($eventLabels) {
                                        $raw  = (float) $sku->price;
                                        $di   = $sku->appliedDiscount();
                                        $disc = $di?->applyTo($raw);
                                        return [
                                            'id'             => $sku->id,
                                            'sku_code'       => $sku->sku_code,
                                            'price'          => $disc ?? $raw,
                                            'original_price' => $disc ? $raw : null,
                                            'stock'          => (int) $sku->stock,
                                            'discount_label' => $di ? ($eventLabels[$di->discount_id] ?? null) : null,
                                            'image'          => $sku->image ? '/storage/' . $sku->image->image_path : null,
                                            'attributes'     => $sku->attributeValues->map(fn ($av) => [
                                                'name'  => $av->attribute?->name ?? '',
                                                'value' => $av->value,
                                            ])->values()->toArray(),
                                        ];
                                    })->values()->toArray(),
                                ];
                            });
            },

            // 3. Kategori untuk Tab Filter di Featured Section (dari pilihan admin)
            'tab_categories'    => function () {
                $featured = $this->featuredService->getLatest();
                if ($featured && ! empty($featured->category_ids)) {
                    return Category::whereIn('id', $featured->category_ids)
                        ->where('is_active', true)
                        ->orderBy('name')
                        ->get(['id', 'name']);
                }
                return collect();
            },

            // 4. Section Gaming PC (Configurator Teaser)
            'gamingPC'          => GamingPc::first(), // SANGAT PENTING: Jangan sampai terlewat!
            // Tombol budget & kebutuhan widget itu satu master dengan /pc-builder,
            // supaya ID-nya tidak bisa lagi berbeda dan tautannya diabaikan.
            'budgetTiers'       => fn () => \App\Models\PcBudgetTier::active()->get(['key', 'title', 'icon']),
            'packageTypes'      => fn () => \App\Models\PcPackageType::active()->get(['key', 'title', 'icon']),

            // 5. Section Kredibilitas
            'whyChoose'         => $this->whyChooseService->getLatest(),
            'testimonial'       => $this->testimonialService->getLatest(),

            // 6. Partner Brand Marquee
            'partnerBrand'      => $this->resolvePartnerBrands(),

            // 7. Artikel Terbaru
            'latestPosts' => fn () => $this->blogPostService->latestPublished(3)->map(fn ($p) => [
                'slug'           => $p->slug,
                'title'          => $p->title,
                'excerpt'        => $p->excerpt,
                'featured_image' => $p->featured_image ? '/storage/' . $p->featured_image : null,
                'published_at'   => $p->published_at?->translatedFormat('d M Y'),
                'reading_time'   => $p->reading_time,
                'category'       => $p->categories->first()?->name,
                'category_slug'  => $p->categories->first()?->slug,
            ]),

            // 8. Banner event aktif — bisa lebih dari satu, tampil sebagai slider.
            // Urut sesuai sort_order dari admin; kalau sama, yang paling cepat berakhir
            // di depan, event tanpa end_date di belakang.
            'activeEvents' => fn () => Event::active()
                ->get()
                ->sortBy([
                    ['sort_order', 'asc'],
                    fn ($a, $b) => ($a->end_date?->timestamp ?? PHP_INT_MAX) <=> ($b->end_date?->timestamp ?? PHP_INT_MAX),
                ])
                ->values()
                ->map(fn ($e) => [
                    'id'           => $e->id,
                    'name'         => $e->name,
                    'slug'         => $e->slug,
                    'type'         => $e->type,
                    'headline'     => $e->headline,
                    'subheadline'  => $e->subheadline,
                    'theme_color'  => $e->theme_color,
                    'banner_image' => $e->banner_image ? '/storage/' . $e->banner_image : null,
                    'end_date'     => $e->end_date?->format('Y-m-d\TH:i:s'),
                ]),
        ]);
    }
}
