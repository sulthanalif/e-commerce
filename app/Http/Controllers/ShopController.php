<?php

namespace App\Http\Controllers;

use App\Helpers\ImageHandler;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductSku;
use App\Services\ProductCardService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class ShopController extends Controller
{
    public function __construct(private ProductCardService $cards) {}

    private function activeDiscountConstraint(): \Closure
    {
        return fn ($q) => $q->active();
    }

    private function skuFinalPrice($sku): array
    {
        return $this->cards->skuFinalPrice($sku);
    }

    private function bestProductDiscount($skus): array
    {
        return $this->cards->bestProductDiscount($skus);
    }

    /** Jumlah produk aktif per kategori/brand, utama + tambahan. UNION membuang pasangan dobel. */
    private function activeCountsBy(string $column, string $pivot)
    {
        $primary = DB::table('products')->where('is_active', true)->whereNotNull($column)
            ->select('id as product_id', "{$column} as ref_id");
        $extra = DB::table($pivot)->join('products', 'products.id', '=', "{$pivot}.product_id")
            ->where('products.is_active', true)
            ->select("{$pivot}.product_id", "{$pivot}.{$column} as ref_id");

        return DB::query()->fromSub($primary->union($extra), 't')
            ->selectRaw('ref_id, count(*) as cnt')
            ->groupBy('ref_id')
            ->pluck('cnt', 'ref_id');
    }

    public function index(Request $request)
    {
        $categories = array_unique(array_filter([
            ...(array) $request->input('categories', []),
            $request->input('cat'),
        ]));
        $brands = array_unique(array_filter([
            ...(array) $request->input('brands', []),
            $request->input('brand'),
        ]));
        $priceMin = $request->filled('price_min') ? (float) $request->input('price_min') : null;
        $priceMax = $request->filled('price_max') ? (float) $request->input('price_max') : null;
        $rating   = $request->filled('rating') ? (float) $request->input('rating') : null;
        $search   = trim((string) $request->input('q', ''));
        $sort     = $request->input('sort', 'terbaru');
        $onSale   = $request->input('filter') === 'sale' || $request->boolean('on_sale');

        $query = $this->cards->query();

        if ($onSale) {
            $query->whereRaw(ProductCardService::onSaleExistsSql());
        } elseif (! empty($categories)) {
            $query->inCategories(fn ($q) => $q->whereIn('slug', $categories));
        }

        if (! empty($brands)) {
            $query->inBrands(fn ($q) => $q->whereIn('slug', $brands));
        }

        // Logika pencarian dipegang scope di model Product supaya katalog publik
        // dan katalog admin tidak pernah berbeda perilaku.
        $query->searchTerms($search);

        if ($priceMin !== null) {
            $query->havingRaw('effective_price >= ?', [$priceMin]);
        }
        if ($priceMax !== null) {
            $query->havingRaw('effective_price <= ?', [$priceMax]);
        }
        if ($rating !== null) {
            $query->havingRaw('COALESCE(reviews_avg_rating, 0) >= ?', [$rating]);
        }

        // Relevansi mendahului sort apa pun saat ada kata pencarian.
        if ($search !== '') {
            $query->orderByDesc('search_score');
        }

        match ($sort) {
            'harga-asc'  => $query->orderBy('effective_price', 'asc'),
            'harga-desc' => $query->orderBy('effective_price', 'desc'),
            'diskon'     => $query->orderByRaw(ProductCardService::maxDiscountPercentSql() . ' DESC')->orderBy('effective_price'),
            'rating'     => $query->orderByDesc('reviews_avg_rating'),
            'populer'    => $query->orderByDesc('sold_count'),
            default      => $query->latest('products.created_at'),
        };

        $products = $query->paginate(16)->withQueryString()->through(fn ($p) => $this->cards->card($p));

        $categoryCounts = $this->activeCountsBy('category_id', 'category_product');
        $brandCounts    = $this->activeCountsBy('brand_id', 'brand_product');

        $categoryTree = Category::whereNull('parent_id')
            ->where('is_active', true)
            ->orderBy('name')
            ->with(['children' => fn ($q) => $q->where('is_active', true)->orderBy('name')])
            ->get()
            ->map(function ($cat) use ($categoryCounts) {
                $cat->children->each(fn ($child) => $child->count = $categoryCounts[$child->id] ?? 0);
                return $cat;
            });
        $brandList = Brand::where('is_active', true)->orderBy('name')->get(['id', 'name', 'slug'])
            ->each(fn ($b) => $b->count = $brandCounts[$b->id] ?? 0);

        $filters = [
            'categories' => array_values($categories),
            'brands'     => array_values($brands),
            'price_min'  => $priceMin,
            'price_max'  => $priceMax,
            'rating'     => $rating,
            'q'          => $search ?: null,
            'sort'       => $sort,
            'on_sale'    => $onSale,
        ];

        return Inertia::render('frontend/Shop', [
            'products'   => $products,
            'categories' => $categoryTree,
            'brands'     => $brandList,
            'filters'    => $filters,
        ]);
    }

    public function show(string $id)
    {
        $activeDiscount = $this->activeDiscountConstraint();

        $p = Product::where('is_active', true)
            ->with([
                'images',
                'category',
                'brand',
                'extraCategories' => fn ($q) => $q->where('is_active', true)->select('categories.id', 'name', 'slug'),
                'extraBrands'     => fn ($q) => $q->where('is_active', true)->select('brands.id', 'name', 'slug'),
                'reviews.orderItem.productSku.attributeValues.attribute',
                'skus' => fn ($q) => $q->with([
                    'attributeValues.attribute',
                    'image',
                    'discountItems' => $activeDiscount,
                ]),
            ])
            ->withSum([
                'orderItems as sold_count' => fn ($q) => $q->whereHas('order', fn ($oq) => $oq->whereNotIn('status', ['cancelled'])),
            ], 'quantity')
            ->findOrFail($id);

        app(\App\Services\ProductAnalyticsService::class)->recordEvent($p->id, 'view', request());

        $minPrice = (float) $p->skus->min('price');
        [$discItem, $discounted, $bestSkuId, $discountLabel, $bestOriginal] = $this->bestProductDiscount($p->skus);

        // Badge logic. Persen potongan sudah tampil sebagai "Hemat X%" di samping harga, jadi di sini hanya nama event.
        $badge = null;
        $badgeType = null;
        if ($discItem && $discountLabel) {
            $badgeType = 'sale';
            $badge = $discountLabel;
        } elseif ($p->is_featured) {
            $badgeType = 'flagship';
            $badge = 'Unggulan';
        }

        // Images & videos
        $videoExts = ['mp4', 'mov', 'webm', 'avi'];
        $media = $p->images->map(function ($img) use ($videoExts, $p) {
            $ext     = strtolower(pathinfo($img->image_path, PATHINFO_EXTENSION));
            $isVideo = in_array($ext, $videoExts);
            return ['src' => '/storage/'.$img->image_path, 'alt' => $p->name, 'isVideo' => $isVideo];
        });

        if ($media->isEmpty()) {
            $media = collect([['src' => '/images/default.jpg', 'alt' => $p->name, 'isVideo' => false]]);
        }

        // Selalu tambahkan gambar ketentuan sebagai image terakhir
        $media->push(['src' => '/images/ketentuan.jpeg', 'alt' => 'Ketentuan', 'isVideo' => false]);

        $thumbs   = $media->toArray();
        $firstSku = $p->skus->first();
        $keySpecs = [];
        if ($firstSku) {
            foreach ($firstSku->attributeValues as $av) {
                $attrName = $av->attribute?->name ?? '';
                if (str_contains($attrName, 'Kapasitas') || str_contains($attrName, 'Varian')) {
                    $icon = 'fa-solid fa-memory';
                } elseif (str_contains($attrName, 'Warna')) {
                    $icon = 'fa-solid fa-palette';
                } else {
                    $icon = 'fa-solid fa-tag';
                }
                $keySpecs[] = ['icon' => $icon, 'label' => $av->value];
            }
        }

        // Reviews
        $reviews     = $p->reviews;
        $reviewCount = $reviews->count();
        $avgRating   = $reviewCount > 0 ? round($reviews->avg('rating'), 1) : 0;

        $starCounts = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        foreach ($reviews as $r) {
            $starCounts[(int) $r->rating] = ($starCounts[(int) $r->rating] ?? 0) + 1;
        }
        $ratingBars = array_map(function ($star) use ($starCounts, $reviewCount) {
            $count = $starCounts[$star] ?? 0;
            return [
                'star'  => $star.'★',
                'width' => $reviewCount > 0 ? round(($count / $reviewCount) * 100) : 0,
                'count' => $count,
            ];
        }, [5, 4, 3, 2, 1]);

        $reviewList = $reviews->map(fn ($r) => [
            'id'       => $r->id,
            'is_guest' => $r->user_id === null,
            'initials' => $r->user_id !== null
                ? mb_strtoupper(mb_substr($r->name, 0, 1)) . (str_contains($r->name, ' ') ? mb_strtoupper(mb_substr(explode(' ', $r->name)[1], 0, 1)) : '')
                : mb_strtoupper(mb_substr($r->email ?? 'G', 0, 1)),
            'name'     => $r->user_id !== null ? $r->name : $this->censorEmail($r->email ?? ''),
            'date'     => $r->created_at->translatedFormat('d F Y'),
            'rating'   => $r->rating,
            'text'     => $r->body,
            'media'    => $r->media ?? [],
            'sku_label'=> $r->orderItem?->productSku?->attributeValues
                ->map(fn ($v) => ($v->attribute?->name ?? '') . ': ' . $v->value)
                ->filter()
                ->join(' / ') ?: ($r->orderItem?->sku_code ?? null),
        ])->values()->toArray();

        $product = [
            'id'              => $p->id,
            'sku_id'          => $bestSkuId ?? $firstSku?->id,
            'name'            => $p->name,
            'brand'           => $p->brand?->name ?? '',
            'category'        => $p->category?->name ?? '',
            'categorySlug'    => $p->category?->slug ?? '',
            'alsoIn'          => [
                ...$p->extraCategories->map(fn ($c) => ['label' => $c->name, 'href' => '/shop?cat=' . $c->slug]),
                ...$p->extraBrands->map(fn ($b) => ['label' => $b->name, 'href' => '/shop?brand=' . $b->slug]),
            ],
            'sku'             => $firstSku?->sku_code ?? '',
            'price'           => $discounted ?? $minPrice,
            'originalPrice'   => $discounted ? $bestOriginal : null,
            'images'          => $media->toArray(),
            'thumbs'          => $thumbs,
            'badge'           => $badge,
            'badgeType'       => $badgeType,
            'description'     => $p->description,
            'warranty'        => $p->warranty,
            'installmentNote' => $p->installment_note,
            'keySpecs'        => $keySpecs,
            'specs'           => $p->specifications ?? [],
            'performanceData' => $p->performance_data ?? null,
            'reviewList'      => $reviewList,
            'ratingBars'      => $ratingBars,
            'rating'          => $avgRating,
            'reviews'         => $reviewCount,
            'sold'            => (int) ($p->sold_count ?? 0),
            'skus'            => $p->skus->map(function ($sku) {
                $info = $this->skuFinalPrice($sku);
                return [
                    'id'             => $sku->id,
                    'sku_code'       => $sku->sku_code,
                    'price'          => $info['price'],
                    'original_price' => $info['original'],
                    'stock'          => (int) $sku->stock,
                    'discount_label' => $info['label'],
                    'image'          => $sku->image ? '/storage/' . $sku->image->image_path : null,
                    'attributes'     => $sku->attributeValues->map(fn ($av) => [
                        'name'  => $av->attribute?->name ?? '',
                        'value' => $av->value,
                    ])->values()->toArray(),
                ];
            })->values()->toArray(),
        ];

        // Related products — same category, exclude current, limit 4
        $relatedProducts = Product::where('is_active', true)
            ->where('category_id', $p->category_id)
            ->where('id', '!=', $p->id)
            ->with([
                'images', 'brand',
                'skus' => fn ($q) => $q->with([
                    'attributeValues',
                    'discountItems' => $activeDiscount,
                ]),
            ])
            ->limit(4)
            ->get()
            ->map(function ($rp) {
                $rpMinPrice                                          = (float) $rp->skus->min('price');
                [$rpDiscItem, $rpDiscounted, , $rpLabel, $rpOriginal] = $this->bestProductDiscount($rp->skus);
                $rpBadge     = null;
                $rpBadgeType = null;
                if ($sale = ProductCardService::saleBadge($rpOriginal, $rpDiscounted, $rpLabel)) {
                    $rpBadgeType = 'sale';
                    $rpBadge     = $sale;
                } elseif ($rp->is_featured) {
                    $rpBadgeType = 'flagship';
                    $rpBadge     = 'Unggulan';
                }
                $rpSpecs = $rp->skus->first()?->attributeValues->map(fn ($av) => $av->value)->toArray() ?? [];
                $rpImage = ($rpImg = ImageHandler::firstImagePath($rp->images)) ? '/storage/'.$rpImg : '/images/default.jpg';

                return [
                    'id'            => $rp->id,
                    'name'          => $rp->name,
                    'brand'         => $rp->brand?->name ?? '',
                    'price'         => $rpDiscounted ?? $rpMinPrice,
                    'originalPrice' => $rpDiscounted ? $rpOriginal : null,
                    'image'         => $rpImage,
                    'specs'         => $rpSpecs,
                    'rating'        => 0,
                    'reviews'       => 0,
                    'badge'         => $rpBadge,
                    'badgeType'     => $rpBadgeType,
                    'inStock'       => $rp->skus->sum('stock') > 0,
                ];
            });

        return Inertia::render('frontend/ProductDetail', compact('product', 'relatedProducts'));
    }

    // Frontend: cart page, with a random sample of featured products as recommendations
    public function cart()
    {
        $activeDiscount = $this->activeDiscountConstraint();

        $recommendedProducts = Product::where('is_active', true)
            ->where('is_featured', true)
            ->with([
                'images', 'brand',
                'skus' => fn ($q) => $q->with(['attributeValues', 'discountItems' => $activeDiscount]),
            ])
            ->inRandomOrder()
            ->limit(4)
            ->get()
            ->map(function ($p) {
                $minPrice = (float) $p->skus->min('price');
                [$discItem, $discounted, , $discountLabel, $bestOriginal] = $this->bestProductDiscount($p->skus);
                $badge = null;
                $badgeType = null;
                if ($sale = ProductCardService::saleBadge($bestOriginal, $discounted, $discountLabel)) {
                    $badgeType = 'sale';
                    $badge     = $sale;
                } else {
                    $badgeType = 'flagship';
                    $badge     = 'Unggulan';
                }
                $specs = $p->skus->first()?->attributeValues->map(fn ($av) => $av->value)->toArray() ?? [];

                return [
                    'id'            => $p->id,
                    'name'          => $p->name,
                    'brand'         => $p->brand?->name ?? '',
                    'price'         => $discounted ?? $minPrice,
                    'originalPrice' => $discounted ? $bestOriginal : null,
                    'image'         => ($img = ImageHandler::firstImagePath($p->images)) ? '/storage/'.$img : '/images/default.jpg',
                    'specs'         => $specs,
                    'rating'        => 0,
                    'reviews'       => 0,
                    'badge'         => $badge,
                    'badgeType'     => $badgeType,
                    'inStock'       => $p->skus->sum('stock') > 0,
                ];
            });

        return Inertia::render('frontend/Cart', compact('recommendedProducts'));
    }

    // Product IDs from a set that still have stock in any SKU — used by client-side lists (e.g. wishlist) that only cache product data locally.
    public function stockStatus(Request $request)
    {
        $request->validate(['product_ids' => 'required|array|max:100', 'product_ids.*' => 'string']);

        $inStock = ProductSku::whereIn('product_id', $request->product_ids)
            ->where('stock', '>', 0)
            ->distinct()
            ->pluck('product_id');

        return response()->json(['in_stock' => $inStock]);
    }

    private function censorEmail(string $email): string
    {
        if (! str_contains($email, '@')) return '***';
        [$local, $domain] = explode('@', $email, 2);
        $len = mb_strlen($local);
        $censored = mb_substr($local, 0, 1) . str_repeat('*', max(3, $len - 1));
        return $censored . '@' . $domain;
    }
}
