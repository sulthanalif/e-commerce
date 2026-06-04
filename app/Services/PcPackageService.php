<?php

namespace App\Services;

use App\Helpers\ImageHandler;
use App\Interfaces\PcPackageRepositoryInterface;
use App\Models\PcPackage;

class PcPackageService
{
    public function __construct(
        private PcPackageRepositoryInterface $repository
    ) {}

    public function getAll(string $search = '', int $perPage = 10)
    {
        return $this->repository->getAll($search, $perPage);
    }

    public function findById(string $id): PcPackage
    {
        return $this->repository->findById($id);
    }

    public function create(array $data): PcPackage
    {
        return $this->repository->create($data);
    }

    public function update(PcPackage $package, array $data): PcPackage
    {
        return $this->repository->update($package, $data);
    }

    public function delete(PcPackage $package): void
    {
        $this->repository->delete($package);
    }

    public function getAllForBuilder()
    {
        return $this->repository->getAllForBuilder();
    }

    // Format packages for the frontend PC Builder
    public function formatForBuilder($packages): array
    {
        return $packages->map(function ($pkg) {
            $components = $pkg->items->map(function ($item) {
                $p        = $item->product;
                $minPrice = (float) $p->skus->min('price');
                $finalPrice = $minPrice;
                $discItem = null;
                foreach ($p->skus as $sku) {
                    $di = $sku->discountItems->first();
                    if (! $di) continue;
                    $raw = (float) $sku->price;
                    $fp  = $di->type === 'percentage' ? round($raw * (1 - $di->value / 100)) : max(0, $raw - (float) $di->value);
                    if ($fp < $finalPrice) { $finalPrice = $fp; $discItem = $di; }
                }

                return [
                    'slot'       => $item->component_slot,
                    'product_id' => $p->id,
                    'name'       => $p->name,
                    'brand'      => $p->brand?->name ?? '',
                    'price'      => $finalPrice,
                    'orig_price' => $discItem ? $minPrice : null,
                    'image'      => ($pci = ImageHandler::firstImagePath($p->images)) ? '/storage/'.$pci : '/images/default.jpg',
                ];
            })->keyBy('slot')->toArray();

            return [
                'id'          => $pkg->id,
                'name'        => $pkg->name,
                'type'        => $pkg->type,
                'budget_tier' => $pkg->budget_tier,
                'badge'       => $pkg->badge,
                'description' => $pkg->description,
                'components'  => $components,
                'total_price' => collect($components)->sum('price'),
            ];
        })->toArray();
    }
}
