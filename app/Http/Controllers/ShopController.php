<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ShopController extends Controller
{
    public function index(Request $request)
    {
        $products = Product::where('is_active', true)
            ->with(['images', 'category', 'brand', 'skus',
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
                    'name'             => $p->name,
                    'brand'            => $p->brand?->name ?? '',
                    'brand_slug'       => $p->brand?->slug ?? '',
                    'category'         => $p->category?->slug ?? '',
                    'image'            => $p->images->first() ? '/storage/'.$p->images->first()->image_path : '/images/default.jpg',
                    'min_price'        => $minPrice,
                    'discount_type'    => $discItem?->type,
                    'discount_value'   => $discItem ? (float) $discItem->value : null,
                    'discounted_price' => $discounted,
                    'specs'            => $specs,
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

    public function show(int $id)
    {
        $p = Product::where('is_active', true)
            ->with([
                'images',
                'category',
                'brand',
                'skus.attributeValues.attribute',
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

        // Images
        $imageUrls = $p->images->map(fn ($img) => '/storage/'.$img->image_path)->toArray();
        if (empty($imageUrls)) {
            $imageUrls = ['/images/default.jpg'];
        }
        $thumbs = array_map(fn ($url) => ['src' => $url, 'alt' => $p->name], $imageUrls);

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

        // Specs sections — use description as one section
        $specs = [
            [
                'section' => 'Deskripsi',
                'rows'    => [['Deskripsi', $p->description]],
            ],
        ];

        // Price logic
        $price = $discounted ?? $minPrice;
        $originalPrice = $discounted ? $minPrice : null;

        $product = [
            'id'            => $p->id,
            'name'          => $p->name,
            'brand'         => $p->brand?->name ?? '',
            'sku'           => $firstSku?->sku_code ?? '',
            'price'         => $price,
            'originalPrice' => $originalPrice,
            'images'        => $imageUrls,
            'thumbs'        => $thumbs,
            'badge'         => $badge,
            'badgeType'     => $badgeType,
            'keySpecs'      => $keySpecs,
            'specs'         => $specs,
            'reviewList'    => [],
            'ratingBars'    => [],
            'rating'        => 0,
            'reviews'       => 0,
            'sold'          => 0,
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
                $rpImage = $rp->images->first() ? '/storage/'.$rp->images->first()->image_path : '/images/default.jpg';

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
