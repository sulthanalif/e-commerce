<?php

namespace App\Services;

use App\Helpers\ImageHandler;
use App\Models\PcPackage;
use App\Models\PcPackageItem;

class PcPackageService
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
            'name'                   => $data['name'],
            'code'                   => $data['code'] ?: null,
            'type'                   => $data['type'],
            'budget_tier'            => $data['budget_tier'],
            'badge'                  => $data['badge'] ?? null,
            'description'            => $data['description'] ?? null,
            'is_active'              => $data['is_active'],
            'enforce_compatibility'  => $data['enforce_compatibility'],
            'order'                  => $data['order'],
        ]);

        $this->syncItems($package, $data['items'] ?? []);

        return $package;
    }

    public function update(PcPackage $package, array $data): PcPackage
    {
        $package->update([
            'name'                   => $data['name'],
            'code'                   => $data['code'] ?: null,
            'type'                   => $data['type'],
            'budget_tier'            => $data['budget_tier'],
            'badge'                  => $data['badge'] ?? null,
            'description'            => $data['description'] ?? null,
            'is_active'              => $data['is_active'],
            'enforce_compatibility'  => $data['enforce_compatibility'],
            'order'                  => $data['order'],
        ]);

        $this->syncItems($package, $data['items'] ?? []);

        return $package->fresh();
    }

    public function delete(PcPackage $package): void
    {
        $package->delete();
    }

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

    public function formatForBuilder($packages): array
    {
        return $packages->map(function ($pkg) {
            $components = $pkg->items->map(function ($item) {
                $sku  = $item->sku;
                $p    = $sku->product;
                $raw  = (float) $sku->price;

                $di         = $sku->discountItems->first();
                $finalPrice = $di
                    ? ($di->type === 'percentage' ? round($raw * (1 - $di->value / 100)) : max(0, $raw - (float) $di->value))
                    : $raw;

                return [
                    'slot'       => $item->component_slot,
                    'product_id' => $p->id,
                    'sku_id'     => $sku->id,
                    'name'       => $p->name,
                    'brand'      => $p->brand?->name ?? '',
                    'price'      => $finalPrice,
                    'orig_price' => $di ? $raw : null,
                    'image'      => ($pci = ImageHandler::firstImagePath($p->images)) ? '/storage/' . $pci : '/images/default.jpg',
                ];
            })->keyBy('slot')->toArray();

            return [
                'id'          => $pkg->id,
                'name'        => $pkg->name,
                'code'        => $pkg->code,
                'type'        => $pkg->type,
                'budget_tier' => $pkg->budget_tier,
                'badge'       => $pkg->badge,
                'description' => $pkg->description,
                'components'  => $components,
                'total_price' => collect($components)->sum('price'),
            ];
        })->toArray();
    }

    private function syncItems(PcPackage $package, array $items): void
    {
        $package->items()->delete();

        foreach ($items as $item) {
            if (empty($item['product_sku_id'])) continue;

            PcPackageItem::create([
                'package_id'     => $package->id,
                'product_sku_id' => $item['product_sku_id'],
                'component_slot' => $item['component_slot'],
            ]);
        }
    }
}
