<?php

namespace App\Support;

use App\Helpers\ImageHandler;
use App\Models\Event;
use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * Maps catalog products (by id) into the product-card shape consumed by the
 * frontend showcase grid + AddToCartModal (ModalProduct).
 *
 * Encapsulates the discount-resolution logic that also lives in
 * LandingPageController (featured_products / resolvePartnerBrands).
 */
class SeriesProductMapper
{
    /** @param array<int,string> $productIds  Ordered list of product ids to show. */
    public static function map(array $productIds): array
    {
        if (empty($productIds)) {
            return [];
        }

        $eventLabels = Event::whereNotNull('discount_id')->pluck('name', 'discount_id')->toArray();

        $activeDiscount = fn ($q) => $q->whereHas('discount', fn ($dq) => $dq
            ->where('is_active', true)
            ->whereDate('start_date', '<=', today())
            ->whereDate('end_date', '>=', today()));

        $products = Product::whereIn('id', $productIds)
            ->where('is_active', true)
            ->with([
                'images',
                'brand',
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
            ->keyBy('id');

        // Preserve the admin-defined order from $productIds.
        return (new Collection($productIds))
            ->map(fn ($id) => $products->get($id))
            ->filter()
            ->map(fn ($p) => self::mapProduct($p, $eventLabels))
            ->values()
            ->toArray();
    }

    private static function mapProduct(Product $p, array $eventLabels): array
    {
        $minPrice      = (float) $p->skus->min('price');
        $discItem      = null;
        $discounted    = null;
        $bestOriginal  = null;
        $bestSkuId     = null;
        $discountLabel = null;

        foreach ($p->skus as $sku) {
            $di = $sku->discountItems->first();
            if (! $di) continue;
            $raw = (float) $sku->price;
            $fp  = $di->type === 'percentage' ? round($raw * (1 - $di->value / 100)) : max(0, $raw - (float) $di->value);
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
            'brand'               => $p->brand?->name ?? '',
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
            'skus'                => $p->skus->map(fn ($sku) => [
                'id'             => $sku->id,
                'sku_code'       => $sku->sku_code,
                'price'          => self::skuPrice($sku),
                'original_price' => self::skuOriginal($sku),
                'stock'          => (int) $sku->stock,
                'discount_label' => ($di = $sku->discountItems->first()) ? ($eventLabels[$di->discount_id] ?? null) : null,
                'image'          => $sku->image ? '/storage/' . $sku->image->image_path : null,
                'attributes'     => $sku->attributeValues->map(fn ($av) => [
                    'name'  => $av->attribute?->name ?? '',
                    'value' => $av->value,
                ])->values()->toArray(),
            ])->values()->toArray(),
        ];
    }

    private static function skuPrice($sku): float
    {
        $raw = (float) $sku->price;
        $di  = $sku->discountItems->first();
        if (! $di) return $raw;
        return $di->type === 'percentage' ? round($raw * (1 - $di->value / 100)) : max(0, $raw - (float) $di->value);
    }

    private static function skuOriginal($sku): ?float
    {
        $di = $sku->discountItems->first();
        return $di ? (float) $sku->price : null;
    }
}
