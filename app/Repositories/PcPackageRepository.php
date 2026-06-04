<?php

namespace App\Repositories;

use App\Interfaces\PcPackageRepositoryInterface;
use App\Models\PcPackage;
use App\Models\PcPackageItem;

class PcPackageRepository implements PcPackageRepositoryInterface
{
    public function getAll(string $search = '', int $perPage = 10)
    {
        return PcPackage::withCount('items')
            ->when($search, fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->orderBy('type')
            ->orderBy('budget_tier')
            ->orderBy('order')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findById(string $id): PcPackage
    {
        return PcPackage::with([
            'items.sku.product.images',
            'items.sku.product.brand',
            'items.sku.attributeValues',
        ])->findOrFail($id);
    }

    public function create(array $data): PcPackage
    {
        $package = PcPackage::create([
            'name'        => $data['name'],
            'type'        => $data['type'],
            'budget_tier' => $data['budget_tier'],
            'badge'       => $data['badge'] ?? null,
            'description' => $data['description'] ?? null,
            'is_active'   => $data['is_active'],
            'order'       => $data['order'],
        ]);

        $this->syncItems($package, $data['items'] ?? []);

        return $package;
    }

    public function update(PcPackage $package, array $data): PcPackage
    {
        $package->update([
            'name'        => $data['name'],
            'type'        => $data['type'],
            'budget_tier' => $data['budget_tier'],
            'badge'       => $data['badge'] ?? null,
            'description' => $data['description'] ?? null,
            'is_active'   => $data['is_active'],
            'order'       => $data['order'],
        ]);

        $this->syncItems($package, $data['items'] ?? []);

        return $package->fresh();
    }

    public function delete(PcPackage $package): void
    {
        $package->delete();
    }

    // Used by the frontend PC Builder — loads all active packages with full product data
    public function getAllForBuilder()
    {
        return PcPackage::where('is_active', true)
            ->with([
                'items.sku' => fn ($q) => $q->with([
                    'product.images',
                    'product.brand',
                    'discountItems' => fn ($dq) => $dq->whereHas('discount', fn ($ddq) => $ddq
                        ->where('is_active', true)
                        ->whereDate('start_date', '<=', today())
                        ->whereDate('end_date', '>=', today())
                    ),
                ]),
            ])
            ->orderBy('type')
            ->orderBy('order')
            ->get();
    }

    private function syncItems(PcPackage $package, array $items): void
    {
        $package->items()->delete();

        foreach ($items as $item) {
            if (empty($item['product_sku_id'])) continue;

            PcPackageItem::create([
                'package_id'      => $package->id,
                'product_sku_id'  => $item['product_sku_id'],
                'component_slot'  => $item['component_slot'],
            ]);
        }
    }
}
