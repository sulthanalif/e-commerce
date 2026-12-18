<?php

namespace App\Http\Controllers;

use App\Helpers\ImageHandler;
use App\Models\Event;
use Inertia\Inertia;

class EventPageController extends Controller
{

    public function show(string $slug)
    {
        $event = Event::active()
            ->where('slug', $slug)
            ->with([
                // Rating & terjual untuk sort "Rating Tertinggi" / "Terlaris", sama seperti di Shop.
                'discount.items.productSku.product' => fn ($q) => $q
                    ->withAvg('reviews', 'rating')
                    ->withCount(['orderItems as sold_count' => fn ($q) => $q->whereHas('order', fn ($oq) => $oq->whereNotIn('status', ['cancelled']))]),
                'discount.items.productSku.product.images',
                'discount.items.productSku.attributeValues.attribute',
                'discount.items.productSku.image',
            ])
            ->firstOrFail();

        $products = [];
        $showOutOfStock = filter_var($event->config['show_out_of_stock'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if ($event->discount) {
            $products = $event->discount->items
                ->groupBy(fn ($item) => $item->productSku?->product?->id)
                ->filter(fn ($items, $productId) => $productId !== null)
                ->map(function ($skuItems) {
                    $product  = $skuItems->first()->productSku->product;
                    $mappedSkus = $skuItems->map(function ($item) {
                        $sku  = $item->productSku;
                        $raw  = (float) $sku->price;
                        $disc = $item->applyTo($raw);

                        return [
                            'id'             => $sku->id,
                            'sku_code'       => $sku->sku_code,
                            'price'          => $disc,
                            'original_price' => $raw,
                            'stock'          => (int) $sku->stock,
                            'image'          => $sku->image ? '/storage/' . $sku->image->image_path : null,
                            'attributes'     => $sku->attributeValues->map(fn ($av) => [
                                'name'  => $av->attribute?->name ?? '',
                                'value' => $av->value,
                            ])->values()->toArray(),
                        ];
                    })->values();

                    $minOriginal  = $mappedSkus->min('original_price');
                    $firstSku     = $mappedSkus->first();
                    $discItem     = $skuItems->first();

                    $fallbackImage = ($img = ImageHandler::firstImagePath($product->images))
                        ? '/storage/' . $img
                        : '/images/default.jpg';

                    return [
                        'id'               => $product->id,
                        'sku_id'           => $firstSku['id'],
                        'name'             => $product->name,
                        'slug'             => $product->slug,
                        'image'            => $firstSku['image'] ?? $fallbackImage,
                        'min_price'        => (float) $minOriginal,
                        'discount_type'    => $discItem->type,
                        'discount_value'   => (float) $discItem->value,
                        'discounted_price' => $mappedSkus->min('price'),
                        'skus'             => $mappedSkus->toArray(),
                        'created_at'       => $product->created_at?->timestamp ?? 0,
                        'rating'           => round((float) ($product->reviews_avg_rating ?? 0), 1),
                        'sold'             => (int) ($product->sold_count ?? 0),
                    ];
                })
                ->filter(function ($product) use ($showOutOfStock) {
                    if ($showOutOfStock) {
                        return true;
                    }
                    $skus = $product['skus'] ?? [];
                    if (empty($skus)) {
                        return false;
                    }
                    return collect($skus)->sum('stock') > 0;
                })
                ->values()
                ->toArray();
        }

        $page = match ($event->type) {
            'flash_sale'  => 'frontend/events/FlashSalePage',
            'harbolnas'   => 'frontend/events/HarbolnasPage',
            'on_sale'     => 'frontend/events/OnSalePage',
            'new_arrival' => 'frontend/events/NewArrivalPage',
        };

        return Inertia::render($page, [
            'event' => [
                'id'          => $event->id,
                'name'        => $event->name,
                'slug'        => $event->slug,
                'type'        => $event->type,
                'headline'    => $event->headline,
                'subheadline' => $event->subheadline,
                'theme_color' => $event->theme_color,
                'banner_image' => $event->banner_image ? '/storage/' . $event->banner_image : null,
                'start_date'  => $event->start_date?->toDateString(),
                'end_date'    => $event->end_date?->toDateString(),
                'config'      => $event->config ?? [],
            ],
            'products' => $products,
        ]);
    }
}
