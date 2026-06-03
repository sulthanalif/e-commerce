<?php

namespace App\Http\Controllers;

use App\Helpers\ImageHandler;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductReview;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ShopController extends Controller
{
    public function index(Request $request)
    {
        $products = Product::where('is_active', true)
            ->with(['images', 'category', 'brand', 'skus.attributeValues.attribute',
                'discountItems' => fn ($q) => $q->whereHas('discount', fn ($dq) => $dq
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
                $specs = $p->skus->first()?->attributeValues->map(fn ($av) => $av->value)->toArray() ?? [];

                return [
                    'id'               => $p->id,
                    'sku_id'           => $p->skus->first()?->id,
                    'name'             => $p->name,
                    'brand'            => $p->brand?->name ?? '',
                    'brand_slug'       => $p->brand?->slug ?? '',
                    'category'         => $p->category?->slug ?? '',
                    'image'            => ($img = ImageHandler::firstImagePath($p->images)) ? '/storage/'.$img : '/images/default.jpg',
                    'min_price'        => $minPrice,
                    'discount_type'    => $discItem?->type,
                    'discount_value'   => $discItem ? (float) $discItem->value : null,
                    'discounted_price' => $discounted,
                    'specs'            => $specs,
                    'skus'             => $p->skus->map(function ($sku) use ($discItem) {
                        $raw = (float) $sku->price;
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
            });

        $categories = Category::whereNull('parent_id')->where('is_active', true)->with('children')->get();
        $brands = Brand::where('is_active', true)->orderBy('order')->get(['id', 'name', 'slug']);

        $filters = [
            'brand' => $request->query('brand'),
            'cat'   => $request->query('cat'),
            'q'     => $request->query('q'),
        ];

        return Inertia::render('frontend/Shop', compact('products', 'categories', 'brands', 'filters'));
    }

    public function show(string $id)
    {
        $p = Product::where('is_active', true)
            ->with([
                'images',
                'category',
                'brand',
                'skus.attributeValues.attribute',
                'reviews',
                'discountItems' => fn ($q) => $q->whereHas('discount', fn ($dq) => $dq
                    ->where('is_active', true)
                    ->whereDate('start_date', '<=', today())
                    ->whereDate('end_date', '>=', today())
                )->with('discount'),
            ])
            ->findOrFail($id);

        $minPrice = (float) $p->skus->min('price');
        $discItem = $p->discountItems->first();
        $discounted = null;
        if ($discItem) {
            $discounted = $discItem->type === 'percentage'
                ? round($minPrice * (1 - $discItem->value / 100))
                : max(0, $minPrice - (float) $discItem->value);
        }

        // Badge logic
        $badge = null;
        $badgeType = null;
        if ($discItem && $discItem->type === 'percentage') {
            $badgeType = 'sale';
            $badge = 'DISKON '.(int) $discItem->value.'%';
        } elseif ($p->is_featured) {
            $badgeType = 'flagship';
            $badge = 'Unggulan';
        }

        // Images & videos
        $videoExts = ['mp4', 'mov', 'webm', 'avi'];
        $media = $p->images->map(function ($img) use ($videoExts, $p) {
            $ext     = strtolower(pathinfo($img->image_path, PATHINFO_EXTENSION));
            $isVideo = in_array($ext, $videoExts);
            $src     = '/storage/'.$img->image_path;
            return ['src' => $src, 'alt' => $p->name, 'isVideo' => $isVideo];
        });

        if ($media->isEmpty()) {
            $media = collect([['src' => '/images/default.jpg', 'alt' => $p->name, 'isVideo' => false]]);
        }

        $imageUrls = $media->pluck('src')->toArray();
        $thumbs    = $media->toArray();

        // Key specs from first SKU attribute values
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

        // Specs from DB JSON or empty
        $specs = $p->specifications ?? [];

        // Performance data
        $performanceData = $p->performance_data ?? null;

        // Price logic
        $price = $discounted ?? $minPrice;
        $originalPrice = $discounted ? $minPrice : null;

        // Reviews
        $reviews = $p->reviews;
        $reviewCount = $reviews->count();
        $avgRating = $reviewCount > 0 ? round($reviews->avg('rating'), 1) : 0;

        $starCounts = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        foreach ($reviews as $r) {
            $starCounts[(int) $r->rating] = ($starCounts[(int) $r->rating] ?? 0) + 1;
        }
        $ratingBars = array_map(function ($star) use ($starCounts, $reviewCount) {
            $count = $starCounts[$star] ?? 0;
            return [
                'star'  => $star . '★',
                'width' => $reviewCount > 0 ? round(($count / $reviewCount) * 100) : 0,
                'count' => $count,
            ];
        }, [5, 4, 3, 2, 1]);

        $reviewList = $reviews->map(fn ($r) => [
            'id'       => $r->id,
            'initials' => mb_strtoupper(mb_substr($r->name, 0, 1)) . (str_contains($r->name, ' ') ? mb_strtoupper(mb_substr(explode(' ', $r->name)[1], 0, 1)) : ''),
            'name'     => $r->name,
            'date'     => $r->created_at->translatedFormat('d F Y'),
            'rating'   => $r->rating,
            'text'     => $r->body,
        ])->values()->toArray();

        $product = [
            'id'            => $p->id,
            'sku_id'        => $firstSku?->id,
            'name'          => $p->name,
            'brand'         => $p->brand?->name ?? '',
            'category'      => $p->category?->name ?? '',
            'categorySlug'  => $p->category?->slug ?? '',
            'sku'           => $firstSku?->sku_code ?? '',
            'price'         => $price,
            'originalPrice' => $originalPrice,
            'images'        => $media->toArray(),
            'thumbs'        => $thumbs,
            'badge'         => $badge,
            'badgeType'     => $badgeType,
            'description'   => $p->description,
            'keySpecs'        => $keySpecs,
            'specs'           => $specs,
            'performanceData' => $performanceData,
            'reviewList'      => $reviewList,
            'ratingBars'    => $ratingBars,
            'rating'        => $avgRating,
            'reviews'       => $reviewCount,
            'sold'          => 0,
            'skus'          => $p->skus->map(function ($sku) use ($discItem) {
                $rawPrice = (float) $sku->price;
                $discountedPrice = null;
                if ($discItem) {
                    $discountedPrice = $discItem->type === 'percentage'
                        ? round($rawPrice * (1 - $discItem->value / 100))
                        : max(0, $rawPrice - (float) $discItem->value);
                }
                return [
                    'id'             => $sku->id,
                    'sku_code'       => $sku->sku_code,
                    'price'          => $discountedPrice ?? $rawPrice,
                    'original_price' => $discountedPrice ? $rawPrice : null,
                    'stock'          => (int) $sku->stock,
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
                'images',
                'brand',
                'skus.attributeValues',
                'discountItems' => fn ($q) => $q->whereHas('discount', fn ($dq) => $dq
                    ->where('is_active', true)
                    ->whereDate('start_date', '<=', today())
                    ->whereDate('end_date', '>=', today())
                ),
            ])
            ->limit(4)
            ->get()
            ->map(function ($rp) {
                $rpMinPrice = (float) $rp->skus->min('price');
                $rpDiscItem = $rp->discountItems->first();
                $rpDiscounted = null;
                if ($rpDiscItem) {
                    $rpDiscounted = $rpDiscItem->type === 'percentage'
                        ? round($rpMinPrice * (1 - $rpDiscItem->value / 100))
                        : max(0, $rpMinPrice - (float) $rpDiscItem->value);
                }
                $rpBadge = null;
                $rpBadgeType = null;
                if ($rpDiscItem && $rpDiscItem->type === 'percentage') {
                    $rpBadgeType = 'sale';
                    $rpBadge = 'DISKON '.(int) $rpDiscItem->value.'%';
                } elseif ($rp->is_featured) {
                    $rpBadgeType = 'flagship';
                    $rpBadge = 'Unggulan';
                }
                $rpSpecs = $rp->skus->first()?->attributeValues->map(fn ($av) => $av->value)->toArray() ?? [];
                $rpImage = ($rpImg = ImageHandler::firstImagePath($rp->images)) ? '/storage/'.$rpImg : '/images/default.jpg';

                return [
                    'id'            => $rp->id,
                    'name'          => $rp->name,
                    'brand'         => $rp->brand?->name ?? '',
                    'price'         => $rpDiscounted ?? $rpMinPrice,
                    'originalPrice' => $rpDiscounted ? $rpMinPrice : null,
                    'image'         => $rpImage,
                    'specs'         => $rpSpecs,
                    'rating'        => 0,
                    'reviews'       => 0,
                    'badge'         => $rpBadge,
                    'badgeType'     => $rpBadgeType,
                ];
            });

        return Inertia::render('frontend/ProductDetail', compact('product', 'relatedProducts'));
    }
}
