<?php

namespace App\Services;

use App\Dto\Discount\StoreDiscountDto;
use App\Models\Discount;
use App\Models\DiscountItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DiscountService
{
    public function getAll(Request $request)
    {
        return Discount::withCount('items')
            ->when($request->input('search'), fn ($q) => $q->where('title', 'like', '%' . $request->input('search') . '%'))
            ->latest()
            ->paginate($request->input('per_page', 10))
            ->withQueryString();
    }

    public function findById(string $id)
    {
        return Discount::with([
            'items.productSku.product.images',
            'items.productSku.product.category',
            'items.productSku.product.brand',
            'items.productSku.attributeValues.attribute'
        ])->findOrFail($id);
    }

    public function store(StoreDiscountDto $dto): int
    {
        return DB::transaction(function () use ($dto) {
            $discount = Discount::create([
                'title'       => $dto->title,
                'description' => $dto->description,
                'start_date'  => $dto->start_date,
                'end_date'    => $dto->end_date,
                'is_active'   => $dto->is_active,
            ]);

            foreach ($dto->items as $item) {
                DiscountItem::create([
                    'discount_id'    => $discount->id,
                    'product_sku_id' => $item['product_sku_id'],
                    'type'           => $item['type'],
                    'value'          => $item['value'],
                    'max_qty'        => $item['max_qty'] ?? null,
                ]);
            }

            return $discount->id;
        });
    }

    public function update(string $id, StoreDiscountDto $dto): void
    {
        DB::transaction(function () use ($id, $dto) {
            $discount = Discount::findOrFail($id);
            $discount->update([
                'title'       => $dto->title,
                'description' => $dto->description,
                'start_date'  => $dto->start_date,
                'end_date'    => $dto->end_date,
                'is_active'   => $dto->is_active,
            ]);

            $discount->items()->delete();
            foreach ($dto->items as $item) {
                DiscountItem::create([
                    'discount_id'    => $discount->id,
                    'product_sku_id' => $item['product_sku_id'],
                    'type'           => $item['type'],
                    'value'          => $item['value'],
                    'max_qty'        => $item['max_qty'] ?? null,
                ]);
            }
        });
    }

    public function delete(string $id): void
    {
        Discount::findOrFail($id)->delete();
    }

    public function getActiveDiscountForSku(string $skuId): ?array
    {
        $today = now()->toDateString();

        $item = DiscountItem::whereHas('discount', fn ($q) =>
                $q->where('is_active', true)
                  ->where('start_date', '<=', $today)
                  ->where('end_date', '>=', $today)
            )
            ->where('product_sku_id', $skuId)
            ->latest()
            ->first();

        if (! $item) return null;

        return [
            'type'  => $item->type,
            'value' => (float) $item->value,
        ];
    }

    public function computeDiscountedPrice(float $originalPrice, array $discount): array
    {
        if ($discount['type'] === 'percentage') {
            $discountedPrice = $originalPrice * (1 - $discount['value'] / 100);
        } else {
            $discountedPrice = max(0, $originalPrice - $discount['value']);
        }

        return [
            'original_price'   => $originalPrice,
            'discounted_price' => round($discountedPrice),
            'type'             => $discount['type'],
            'value'            => $discount['value'],
        ];
    }
}
