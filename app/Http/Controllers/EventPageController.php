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
            ->firstOrFail();

        $products = $event->products()
            ->where('is_active', true)
            ->with([
                'images',
                'skus' => fn ($q) => $q->with([
                    'attributeValues.attribute',
                    'discountItems' => fn ($dq) => $dq->whereHas('discount', fn ($ddq) => $ddq
                        ->where('is_active', true)
                        ->whereDate('start_date', '<=', today())
                        ->whereDate('end_date', '>=', today())
                    ),
                ]),
            ])
            ->get()
            ->map(function ($p) {
                $minPrice   = (float) $p->skus->min('price');
                $discItem   = null;
                $discounted = null;
                foreach ($p->skus as $sku) {
                    $di = $sku->discountItems->first();
                    if (! $di) continue;
                    $raw = (float) $sku->price;
                    $fp  = $di->type === 'percentage' ? round($raw * (1 - $di->value / 100)) : max(0, $raw - (float) $di->value);
                    if ($discounted === null || $fp < $discounted) { $discounted = $fp; $discItem = $di; }
                }

                return [
                    'id'               => $p->id,
                    'sku_id'           => $p->skus->first()?->id,
                    'name'             => $p->name,
                    'slug'             => $p->slug,
                    'image'            => ($img = ImageHandler::firstImagePath($p->images))
                        ? '/storage/' . $img
                        : '/images/default.jpg',
                    'min_price'        => $minPrice,
                    'discount_type'    => $discItem?->type,
                    'discount_value'   => $discItem ? (float) $discItem->value : null,
                    'discounted_price' => $discounted,
                    'skus'             => $p->skus->map(function ($sku) {
                        $raw  = (float) $sku->price;
                        $di   = $sku->discountItems->first();
                        $disc = $di ? ($di->type === 'percentage' ? round($raw * (1 - $di->value / 100)) : max(0, $raw - (float) $di->value)) : null;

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
