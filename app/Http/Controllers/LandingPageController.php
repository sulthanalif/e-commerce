<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\GamingPc;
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

    public function index()
    {
        return Inertia::render('frontend/Home', [
            'header'      => $this->headerService->dataHeader(),
            'footer'      => $this->footerService->getLatest(),
            'brands'      => Brand::all(),

            // 1. Seksi Searching Category (Grid)
            'searchingCategory' => ($sc = SearchingCategory::first()),
            'categories'        => Category::whereNull('parent_id')
                                    ->where('is_active', true)
                                    ->when($sc?->category_ids, fn ($q) => $q->whereIn('id', $sc->category_ids))
                                    ->with(['children' => fn ($q) => $q
                                        ->where('is_active', true)
                                        ->when($sc?->child_category_ids, fn ($q2) => $q2->whereIn('id', $sc->child_category_ids))
                                        ->orderBy('id')
                                    ])
                                    ->get(),

            // 2. Seksi Featured Products
            'featured'          => $this->featuredService->getLatest(), // Pengaturan seksi (title/subtitle)
            'featured_products' => Product::where('is_featured', true)
                                    ->with([
                                        'images', 'category', 'skus',
                                        'discountItems' => fn ($q) => $q
                                            ->whereHas('discount', fn ($dq) => $dq
                                                ->where('is_active', true)
                                                ->whereDate('start_date', '<=', today())
                                                ->whereDate('end_date', '>=', today())
                                            )->with('discount'),
                                    ])
                                    ->limit(8)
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
                                            'name'             => $p->name,
                                            'slug'             => $p->slug,
                                            'category'         => $p->category->name ?? 'Uncategorized',
                                            'image'            => $p->images->first()
                                                                    ? '/storage/' . $p->images->first()->image_path
                                                                    : '/images/default.jpg',
                                            'min_price'        => $minPrice,
                                            'discount_type'    => $discItem?->type,
                                            'discount_value'   => $discItem ? (float) $discItem->value : null,
                                            'discounted_price' => $discounted,
                                        ];
                                    }),

            // 3. Kategori untuk Tab Filter di Featured Section
            'tab_categories'    => Category::whereNull('parent_id')
                                    ->where('is_active', true)
                                    ->limit(5)
                                    ->get(['id', 'name']),

            // 4. Seksi Gaming PC (Configurator Teaser)
            'gamingPC'          => GamingPc::first(), // SANGAT PENTING: Jangan sampai terlewat!

            // 5. Seksi Kredibilitas
            'whyChoose'         => $this->whyChooseService->getLatest(),
            'testimonial'       => $this->testimonialService->getLatest(),
        ]);
    }
}
