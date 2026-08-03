<?php

namespace App\Services;

use App\Helpers\ImageHandler;
use App\Models\PcPackage;
use App\Models\PcPackageItem;
use App\Models\Product;
use Illuminate\Support\Facades\Cache;

class PcPackageService
{
    public function getAll(string $search = '', int $perPage = 10)
    {
        return PcPackage::withCount('items')
            ->with('builderCategory:id,name')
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
            'builder_category_id'    => $data['builder_category_id'] ?? null,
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
            'builder_category_id'    => $data['builder_category_id'] ?? $package->builder_category_id,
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

    /**
     * `components` dikelompokkan per slot sebagai LIST, bukan satu komponen.
     * Slot RAM & Storage bisa berisi beberapa item berbeda (SSD + HDD, dua
     * keping RAM), dan tiap item punya `qty` sendiri.
     */
    public function formatForBuilder($packages): array
    {
        return $packages->map(function ($pkg) {
            $components = $pkg->items
                // SKU bisa terhapus setelah paket dibuat — jangan sampai halaman ikut mati.
                ->filter(fn ($item) => $item->sku && $item->sku->product)
                ->map(function ($item) {
                    $sku  = $item->sku;
                    $p    = $sku->product;
                    $raw  = (float) $sku->price;

                    $di         = $sku->discountItems->first();
                    $finalPrice = $di
                        ? ($di->type === 'percentage' ? round($raw * (1 - $di->value / 100)) : max(0, $raw - (float) $di->value))
                        : $raw;

                    return [
                        'item_id'    => $item->id,
                        'slot'       => $item->component_slot,
                        'product_id' => $p->id,
                        'sku_id'     => $sku->id,
                        'name'       => $p->name,
                        'brand'      => $p->brand?->name ?? '',
                        'price'      => $finalPrice,
                        'orig_price' => $di ? $raw : null,
                        'qty'        => max(1, (int) $item->quantity),
                        'stock'      => (int) $sku->stock,
                        'image'      => ($pci = ImageHandler::firstImagePath($p->images)) ? '/storage/' . $pci : '/images/default.jpg',
                    ];
                })
                ->groupBy('slot')
                ->map(fn ($group) => $group->values()->toArray())
                ->toArray();

            return [
                'id'          => $pkg->id,
                'name'        => $pkg->name,
                'code'        => $pkg->code,
                'type'        => $pkg->type,
                // Halaman publik menyaring rekomendasi per bentuk rakitan sebelum budget.
                'builder_category_id' => $pkg->builder_category_id,
                'budget_tier' => $pkg->budget_tier,
                'badge'       => $pkg->badge,
                'description' => $pkg->description,
                'components'  => $components,
                'total_price' => collect($components)->flatten(1)->sum(fn ($c) => $c['price'] * $c['qty']),
            ];
        })->toArray();
    }

    /** Status order yang dianggap benar-benar terjual. */
    private const SOLD_STATUSES = ['paid', 'processing', 'shipping', 'completed'];

    /**
     * Jumlah komponen terjual per budget tier, dipakai frontend untuk menandai
     * tier "Paling Laku".
     *
     * Order tidak menyimpan referensi ke PC Package, jadi ini heuristik: unit
     * SKU terjual yang kebetulan jadi bagian paket di tier tersebut. Cukup untuk
     * mengurutkan popularitas, bukan angka penjualan paket yang akurat.
     *
     * ponytail: kalau nanti butuh angka beneran, simpan package_id di order_items
     * saat checkout dan hitung langsung dari situ.
     *
     * @return array<string,int>  budget_tier => unit terjual
     */
    public function soldByBudgetTier(): array
    {
        return \Illuminate\Support\Facades\DB::table('order_items as oi')
            ->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->join('pc_package_items as pi', 'pi.product_sku_id', '=', 'oi.product_sku_id')
            ->join('pc_packages as p', 'p.id', '=', 'pi.package_id')
            ->whereIn('o.status', self::SOLD_STATUSES)
            ->whereNull('p.user_id')
            ->where('p.is_active', true)
            ->groupBy('p.budget_tier')
            ->pluck(\Illuminate\Support\Facades\DB::raw('SUM(oi.quantity)'), 'p.budget_tier')
            ->map(fn ($n) => (int) $n)
            ->toArray();
    }

    /**
     * Ambangnya sekarang data (master Budget Tier), bukan angka hardcode.
     *
     * Kalau tidak ada tier yang cocok — mis. batasnya berlubang, atau totalnya di atas
     * semua batas — jatuh ke tier tertinggi. Build pelanggan menyimpan hasilnya langsung
     * ke kolom `budget_tier` yang NOT NULL, jadi fungsi ini tidak boleh mengembalikan null.
     */
    public function classifyBudget(float $total): string
    {
        return \App\Models\PcBudgetTier::classify($total)
            ?? (string) \App\Models\PcBudgetTier::active()->get()->last()?->key;
    }

    /**
     * @param  array<int,string>|null  $slots  Batasi ke slot tertentu (null = semua slot).
     */
    /**
     * Menyusun daftar komponen itu mahal: ~2.500 SKU dengan varian, gambar, dan
     * spesifikasi — sekitar 7 detik dan 2 MB JSON. Tanpa cache, tiap pindah tab
     * di halaman PC Builder pengunjung menunggu selama itu lagi.
     *
     * Versinya di-bump lewat flushProductOptionsCache() saat aturan kompatibilitas
     * berubah. Perubahan produk sendiri menyusul paling lama 10 menit.
     */
    public function productOptions(?array $slots = null, ?string $builderCategoryId = null): array
    {
        $version = Cache::get(self::OPTIONS_VERSION_KEY, 1);
        $key     = 'pc-builder-options:v' . $version . ':'
            . md5(json_encode($slots)) . ':' . ($builderCategoryId ?? 'all');

        return Cache::remember($key, now()->addMinutes(10), fn () => $this->buildProductOptions($slots, $builderCategoryId));
    }

    private const OPTIONS_VERSION_KEY = 'pc-builder-options-version';

    /** Dipanggil saat aturan kompatibilitas atau kategori builder berubah. */
    public static function flushProductOptionsCache(): void
    {
        Cache::put(
            self::OPTIONS_VERSION_KEY,
            Cache::get(self::OPTIONS_VERSION_KEY, 1) + 1,
            now()->addYear(),
        );
    }

    private function buildProductOptions(?array $slots, ?string $builderCategoryId): array
    {
        // Slot komponen ikut kategori builder yang diminta. Tanpa kategori builder
        // (mis. halaman Portfolio) tetap pakai gabungan slot lama.
        $defs = $builderCategoryId
            ? (\App\Models\PcBuilderCategory::find($builderCategoryId)?->slotDefs()
                ?? \App\Models\PcBuilderCategory::legacySlotDefs())
            : \App\Models\PcBuilderCategory::legacySlotDefs();

        $map = collect($defs)->pluck('categories', 'key')->all();

        if ($slots) {
            $map = array_intersect_key($map, array_flip($slots));
        }

        if (empty($map)) {
            return [];
        }

        $categories = array_values(array_unique(array_merge(...array_values($map))));

        // Pre-fetch compatibilities to avoid N+1 and model instantiation overhead (47k+ rows).
        // $builderCategoryId null = gabungan semua kategori builder; dipakai halaman
        // pelanggan yang memang tidak memilih bentuk rakitan.
        $compatMap = \Illuminate\Support\Facades\DB::table('product_compatibilities')
            ->select('product_id', 'compatible_product_id')
            ->when($builderCategoryId, fn ($q) => $q->where('builder_category_id', $builderCategoryId))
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
                'stock'      => (int) $sku->stock,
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
                'quantity'       => max(1, (int) ($item['quantity'] ?? 1)),
            ]);
        }
    }
}
