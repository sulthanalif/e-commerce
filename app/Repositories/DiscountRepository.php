<?php

namespace App\Repositories;

use App\Dto\Discount\StoreDiscountDto;
use App\Interfaces\DiscountRepositoryInterface;
use App\Models\Discount;
use App\Models\DiscountItem;
use Illuminate\Support\Facades\DB;

class DiscountRepository implements DiscountRepositoryInterface
{
    public function getAll(?string $search, int $perPage)
    {
        return Discount::withCount('items')
            ->when($search, fn ($q) => $q->where('title', 'like', "%{$search}%"))
            ->latest()
            ->paginate($perPage);
    }

    public function findById(string $id)
    {
        return Discount::with(['items.productSku.product.images', 'items.productSku.attributeValues.attribute'])->findOrFail($id);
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

            // Replace all items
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
}
