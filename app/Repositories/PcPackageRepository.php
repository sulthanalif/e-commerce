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
            'items.product.images',
            'items.product.brand',
            'items.product.skus',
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
                'items.product' => fn ($q) => $q->with([
                    'images',
                    'brand',
                    'skus' => fn ($sq) => $sq->with([
                        'discountItems' => fn ($dq) => $dq->whereHas('discount', fn ($ddq) => $ddq
                            ->where('is_active', true)
                            ->whereDate('start_date', '<=', today())
                            ->whereDate('end_date', '>=', today())
                        ),
                    ]),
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
            if (empty($item['product_id'])) continue;

            PcPackageItem::create([
                'package_id'     => $package->id,
                'product_id'     => $item['product_id'],
                'component_slot' => $item['component_slot'],
            ]);
        }
    }
}
