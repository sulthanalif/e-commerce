<?php

namespace App\Services;

use App\Helpers\ImageHandler;
use App\Models\PcPackage;
use App\Models\PcPackageItem;
use App\Models\Product;
use Illuminate\Validation\ValidationException;

class PcPackageService
{
    public function getAll(string $search = '', int $perPage = 10)
    {
        return PcPackage::withCount('items')
            ->whereNull('user_id')
            ->when($search, fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->orderBy('type')
            ->orderBy('budget_tier')
            ->orderBy('order')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function getMyBuilds(string $userId)
    {
        return PcPackage::where('user_id', $userId)
            ->withCount('items')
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
            ->latest()
            ->get();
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
            'user_id'                => $data['user_id'] ?? null,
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
            ->whereNull('user_id')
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

    /**
     * Paket terpilih untuk halaman Portfolio, urut sesuai pilihan admin.
     *
     * @param  array<int,string>  $ids
     */
    public function formatByIds(array $ids): array
    {
        if (empty($ids)) {
            return [];
        }

        $byId = collect($this->formatForBuilder($this->getAllForBuilder()))
            // Paket tanpa komponen tidak bisa ditampilkan maupun dikustomisasi.
            ->filter(fn ($p) => ! empty($p['components']))
            ->keyBy('id');

        return collect($ids)->map(fn ($id) => $byId->get($id))->filter()->values()->toArray();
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

    public function validateRequiredSlots(array $items): void
    {
        $required = ['cpu', 'gpu', 'ram', 'ssd'];
        $submitted = array_column($items, 'component_slot');
        $missing   = array_diff($required, $submitted);

        if (!empty($missing)) {
            $labels = ['cpu' => 'CPU', 'gpu' => 'GPU', 'ram' => 'RAM', 'ssd' => 'Storage'];
            $names  = implode(', ', array_map(fn ($s) => $labels[$s], $missing));
            throw ValidationException::withMessages([
                'items' => "Komponen wajib belum dipilih: {$names}.",
            ]);
        }
    }

    public function classifyBudget(float $total): string
    {
        if ($total < 3_000_000) return '0-3jt';
        if ($total < 5_000_000) return '3-5jt';
        if ($total < 10_000_000) return '5-10jt';
        if ($total < 20_000_000) return '10-20jt';
        return '20jt+';
    }

    /**
     * @param  array<int,string>|null  $slots  Batasi ke slot tertentu (null = semua slot).
     */
    public function productOptions(?array $slots = null): array
    {
        $map = $slots
            ? array_intersect_key(PcPackage::SLOT_CATEGORIES, array_flip($slots))
            : PcPackage::SLOT_CATEGORIES;

        if (empty($map)) {
            return [];
        }

        $categories = array_merge(...array_values($map));

        // Pre-fetch compatibilities to avoid N+1 and model instantiation overhead (47k+ rows)
        $compatMap = \Illuminate\Support\Facades\DB::table('product_compatibilities')
            ->select('product_id', 'compatible_product_id')
            ->get()
            ->groupBy('product_id')
            ->map(fn($rows) => $rows->pluck('compatible_product_id')->values()->toArray())
            ->toArray();

        return Product::where('is_active', true)
            ->whereHas('category', fn ($q) => $q->whereIn('name', $categories))
            ->with(['brand', 'category', 'skus.attributeValues', 'skus.image', 'images'])
            ->get()
            ->flatMap(fn ($p) => $p->skus->map(fn ($sku) => [
                'id'         => $sku->id,
                'product_id' => $p->id,
                'name'       => $p->name,
                'brand'      => $p->brand?->name ?? '',
                'category'   => $p->category?->name ?? '',
                'price'      => (float) $sku->price,
                'variant'    => $sku->attributeValues->map(fn ($av) => $av->value)->implode(', '),
                'image_url'  => $sku->image
                    ? '/storage/' . $sku->image->image_path
                    : ($p->images->first() ? '/storage/' . $p->images->first()->image_path : null),
                'specs'      => collect($p->specifications ?? [])
                    ->flatMap(fn ($section) => collect($section['rows'] ?? []))
                    ->map(fn ($row) => ['label' => $row['label'] ?? '', 'value' => $row['value'] ?? ''])
                    ->values()
                    ->toArray(),
                'compatible_product_ids' => $compatMap[$p->id] ?? [],
            ]))
            ->values()
            ->toArray();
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
