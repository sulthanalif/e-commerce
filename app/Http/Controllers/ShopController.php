<?php

namespace App\Http\Controllers;

use App\Helpers\ImageHandler;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Event;
use App\Models\Product;
use App\Models\ProductSku;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ShopController extends Controller
{
    /** Kata pencarian yang diproses; sisanya diabaikan agar query tetap murah. */
    private const MAX_SEARCH_TERMS = 6;

    /** discount_id → event name, loaded once per request */
    private array $eventNameByDiscountId = [];

    private function initEventLabels(): void
    {
        $this->eventNameByDiscountId = Event::whereNotNull('discount_id')
            ->pluck('name', 'discount_id')
            ->toArray();
    }

    private function activeDiscountConstraint(): \Closure
    {
        return fn ($q) => $q->whereHas('discount', fn ($dq) => $dq
            ->where('is_active', true)
            ->whereDate('start_date', '<=', today())
            ->whereDate('end_date', '>=', today())
        );
    }

    private function skuFinalPrice($sku): array
    {
        $raw = (float) $sku->price;
        $di  = $sku->discountItems->first();
        if (! $di) return ['price' => $raw, 'original' => null, 'discItem' => null, 'label' => null];

        $final = $di->type === 'percentage'
            ? round($raw * (1 - $di->value / 100))
            : max(0, $raw - (float) $di->value);

        $label = $this->eventNameByDiscountId[$di->discount_id] ?? null;

        return ['price' => $final, 'original' => $raw, 'discItem' => $di, 'label' => $label];
    }

    /** Return [discItem|null, discounted|null, bestSkuId|null, label|null, bestOriginal|null] */
    private function bestProductDiscount($skus): array
    {
        $best         = null;
        $bestOriginal = null;
        $bestDiscItem = null;
        $bestSkuId    = null;
        $bestLabel    = null;
        foreach ($skus as $sku) {
            $info = $this->skuFinalPrice($sku);
            if ($info['original'] !== null && ($best === null || $info['price'] < $best)) {
                $best         = $info['price'];
                $bestOriginal = $info['original'];
                $bestDiscItem = $info['discItem'];
                $bestSkuId    = $sku->id;
                $bestLabel    = $info['label'];
            }
        }
        return [$bestDiscItem, $best, $bestSkuId, $bestLabel, $bestOriginal];
    }

    /**
     * Effective price per product, as a raw SQL expression: the lowest
     * discounted price among actively-discounted SKUs if any exist,
     * else the lowest raw SKU price. Mirrors bestProductDiscount()/
     * skuFinalPrice() so backend filter/sort matches what's displayed.
     */
    /**
     * Pencarian per kata, bukan per frasa.
     *
     * Sebelumnya `LIKE %{seluruh input}%` menuntut kata-katanya berdampingan
     * persis, sehingga "monitor 27" tidak menemukan
     * "Monitor MSI LED IPS MAG 272QPF E20 - WQHD 27\" Inch" — padahal jelas
     * relevan. Sekarang input dipecah jadi kata: **setiap** kata wajib cocok
     * (AND), tapi boleh cocok di kolom mana pun (OR), jadi urutan dan jarak
     * antar kata tidak lagi jadi masalah.
     */
    private function applySearch($query, string $search): void
    {
        // Batasi jumlah kata: tiap kata menambah satu grup WHERE berisi
        // beberapa subquery EXISTS, jadi input panjang bisa jadi mahal.
        $terms = array_slice(
            array_filter(preg_split('/\s+/', $search) ?: []),
            0,
            self::MAX_SEARCH_TERMS
        );

        $scoreSql      = [];
        $scoreBindings = [];

        foreach ($terms as $term) {
            // % dan _ adalah wildcard LIKE. Tanpa di-escape, mengetik "50%"
            // berubah jadi pola tangkap-semua.
            $like = '%' . addcslashes($term, '%_\\') . '%';

            // Nama yang DIAWALI kata kunci dapat bobot lebih besar. Nama produk di
            // katalog ini diawali jenis barangnya ("Monitor ...", "Memory ..."),
            // jadi cari "monitor" seharusnya menaruh monitor di atas barang lain
            // yang kebetulan menyebut monitor ("Packing Kayu 32 Inch Monitor").
            $scoreSql[]      = '(CASE WHEN products.name LIKE ? THEN 3 ELSE 0 END)';
            $scoreBindings[] = addcslashes($term, '%_\\') . '%';

            $scoreSql[]      = '(CASE WHEN products.name LIKE ? THEN 1 ELSE 0 END)';
            $scoreBindings[] = $like;

            $query->where(function ($q) use ($like) {
                // sku_code sengaja TIDAK dicari. Kode SKU itu identifier internal
                // berbentuk gabungan, dan substring di dalamnya bikin hasil ngawur:
                // "PRD-MSI-MINIPC-0002-NONMONITOR-BAREBONETANPASSDRAM" ikut cocok
                // untuk kata "monitor" maupun "ram".
                $q->where('products.name', 'like', $like)
                    ->orWhere('products.product_code', 'like', $like)
                    ->orWhereHas('brand', fn ($bq) => $bq->where('name', 'like', $like))
                    ->orWhereHas('category', fn ($cq) => $cq->where('name', 'like', $like));
            });
        }

        // Yang namanya memuat lebih banyak kata pencarian naik ke atas. Tanpa ini
        // urutan default "terbaru" menaruh produk yang cuma cocok lewat kategori
        // atau brand di atas produk yang namanya persis dicari.
        if ($scoreSql) {
            $query->selectRaw(
                '(' . implode(' + ', $scoreSql) . ') as search_score',
                $scoreBindings
            );
        }
    }

    private function effectivePriceSql(): string
    {
        return "
            COALESCE(
                (SELECT MIN(
                    CASE di.type
                        WHEN 'percentage' THEN ROUND(ps.price * (1 - di.value / 100))
                        ELSE GREATEST(0, ps.price - di.value)
                    END
                )
                FROM product_skus ps
                JOIN discount_items di ON di.product_sku_id = ps.id
                JOIN discounts d ON d.id = di.discount_id
                    AND d.is_active = 1
                    AND CURDATE() BETWEEN d.start_date AND d.end_date
                WHERE ps.product_id = products.id),
                (SELECT MIN(ps2.price) FROM product_skus ps2 WHERE ps2.product_id = products.id)
            )
        ";
    }

    private function onSaleExistsSql(): string
    {
        return "EXISTS (
            SELECT 1 FROM product_skus ps
            JOIN discount_items di ON di.product_sku_id = ps.id
            JOIN discounts d ON d.id = di.discount_id
                AND d.is_active = 1
                AND CURDATE() BETWEEN d.start_date AND d.end_date
            WHERE ps.product_id = products.id
        )";
    }

    public function index(Request $request)
    {
        $this->initEventLabels();
        $activeDiscount = $this->activeDiscountConstraint();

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

        $query = Product::where('products.is_active', true)
            ->selectRaw('products.*, (' . $this->effectivePriceSql() . ') as effective_price')
            ->with(['images', 'category', 'brand',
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
            ], 'quantity');

        if ($onSale) {
            $query->whereRaw($this->onSaleExistsSql());
        } elseif (! empty($categories)) {
            $query->whereHas('category', fn ($q) => $q->whereIn('slug', $categories));
        }

        if (! empty($brands)) {
            $query->whereHas('brand', fn ($q) => $q->whereIn('slug', $brands));
        }

        if ($search !== '') {
            $this->applySearch($query, $search);
        }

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
            'rating'     => $query->orderByDesc('reviews_avg_rating'),
            'populer'    => $query->orderByDesc('sold_count'),
            default      => $query->latest('products.created_at'),
        };

        $products = $query->paginate(16)->withQueryString()->through(function ($p) {
            $minPrice = (float) $p->skus->min('price');
            [$discItem, $discounted, $bestSkuId, $discountLabel, $bestOriginal] = $this->bestProductDiscount($p->skus);
            $specs = $p->skus->first()?->attributeValues->map(fn ($av) => $av->value)->toArray() ?? [];

            return [
                'id'                  => $p->id,
                'sku_id'              => $bestSkuId ?? $p->skus->first()?->id,
                'name'                => $p->name,
                'brand'               => $p->brand?->name ?? '',
                'brand_slug'          => $p->brand?->slug ?? '',
                'category'            => $p->category?->slug ?? '',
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
                'specs'               => $specs,
                'skus'                => $p->skus->map(function ($sku) {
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
        });

        $categoryCounts = Product::where('is_active', true)
            ->selectRaw('category_id, count(*) as cnt')
            ->groupBy('category_id')
            ->pluck('cnt', 'category_id');
        $brandCounts = Product::where('is_active', true)
            ->selectRaw('brand_id, count(*) as cnt')
            ->groupBy('brand_id')
            ->pluck('cnt', 'brand_id');

        $categoryTree = Category::whereNull('parent_id')->where('is_active', true)->with('children')->get()
            ->map(function ($cat) use ($categoryCounts) {
                $cat->children->each(fn ($child) => $child->count = $categoryCounts[$child->id] ?? 0);
                return $cat;
            });
        $brandList = Brand::where('is_active', true)->orderBy('order')->get(['id', 'name', 'slug'])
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
        $this->initEventLabels();
        $activeDiscount = $this->activeDiscountConstraint();

        $p = Product::where('is_active', true)
            ->with([
                'images',
                'category',
                'brand',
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

        $minPrice = (float) $p->skus->min('price');
        [$discItem, $discounted, $bestSkuId, $discountLabel, $bestOriginal] = $this->bestProductDiscount($p->skus);

        // Badge logic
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
            'sku'             => $firstSku?->sku_code ?? '',
            'price'           => $discounted ?? $minPrice,
            'originalPrice'   => $discounted ? $bestOriginal : null,
            'images'          => $media->toArray(),
            'thumbs'          => $thumbs,
            'badge'           => $badge,
            'badgeType'       => $badgeType,
            'description'     => $p->description,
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
                if ($rpDiscItem && $rpLabel) {
                    $rpBadgeType = 'sale';
                    $rpBadge     = $rpLabel;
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
        $this->initEventLabels();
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
                if ($discItem && $discountLabel) {
                    $badgeType = 'sale';
                    $badge     = $discountLabel;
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
