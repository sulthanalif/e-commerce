<?php

namespace Database\Seeders;

use App\Models\PcPackage;
use App\Models\PcPackageItem;
use App\Models\ProductSku;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PcPackageSeeder extends Seeder
{
    public function run(): void
    {
        $driver = DB::getDriverName();
        if ($driver === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = OFF;');
            PcPackageItem::truncate();
            PcPackage::truncate();
            DB::statement('PRAGMA foreign_keys = ON;');
        } else {
            DB::statement('SET FOREIGN_KEY_CHECKS=0;');
            PcPackageItem::truncate();
            PcPackage::truncate();
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        }

        // Helper: cari sku_id berdasarkan sku_code — kode ini deterministik (dibangun dari
        // brand+kategori+urutan di ProductSeeder saat membaca products.json), jadi stabil
        // dipakai lintas seeding walaupun ID (ULID) produknya beda-beda tiap run.
        $sid = function (string $skuCode): ?string {
            return ProductSku::where('sku_code', $skuCode)->value('id');
        };

        // Katalog produksi tidak selalu berisi SKU dari products.json — kalau kode di
        // bawah tidak ketemu, ambil SKU nyata dari kategori slot tsb pada posisi harga
        // yang sepadan dengan budget_tier paket. Tanpa ini paket ter-seed tanpa komponen.
        $skusBySlot = [];
        foreach (PcPackage::SLOT_CATEGORIES as $slot => $categories) {
            $skusBySlot[$slot] = ProductSku::whereHas(
                'product',
                fn ($q) => $q->where('is_active', true)
                    ->whereHas('category', fn ($cq) => $cq->whereIn('name', $categories))
            )->orderBy('price')->pluck('id')->all();
        }

        // `position` unik per paket supaya dua paket di budget_tier sama tidak
        // menghasilkan komponen yang persis kembar.
        $fallbackSid = function (string $slot, float $position) use ($skusBySlot): ?string {
            $pool = $skusBySlot[$slot] ?? [];
            if (empty($pool)) {
                return null;
            }

            return $pool[min(count($pool) - 1, (int) round((count($pool) - 1) * $position))];
        };

        // Catatan: dibangun dari 26 produk / 36 SKU bawaan `database/seeders/data/products.json`
        // (satu-satunya sumber produk yang benar-benar reproducible via ProductSeeder). Katalog
        // ini kecil dan mulai dari harga menengah ke atas, jadi tidak semua kombinasi
        // budget_tier (0-3jt, 3-5jt) & type (office, workstation, bebas) punya komponen yang pas —
        // 5 paket di bawah ini mewakili sebanyak mungkin variasi tier & tipe yang realistis
        // dari SKU yang tersedia. Paket #2 & #2b sengaja Tipe+Budget sama (gaming/10-20jt)
        // buat nge-test tampilan alternatif paket di customer builder.
        $packages = [
            // ─── 1. Gaming Ringkas ──────────────────────────────────────
            // Total estimasi: ~9.81 juta — cuma komponen wajib (CPU/GPU/RAM/SSD).
            [
                'meta' => [
                    'code'                  => 'GMRRINGKAS',
                    'name'                  => 'Gaming Ringkas',
                    'type'                  => 'gaming',
                    'budget_tier'           => '5-10jt',
                    'badge'                 => 'PALING TERJANGKAU',
                    'description'           => 'Komponen wajib saja — CPU, GPU, RAM, dan SSD — untuk gaming 1080p tanpa menguras kantong.',
                    'is_active'             => true,
                    'enforce_compatibility' => true,
                    'order'                 => 1,
                ],
                'position' => 0.15,
                'slots' => [
                    'cpu' => 'PRD-AMD-CPU-0002-TRAY',
                    'gpu' => 'PRD-GIGABYTE-GPU-0001-OC',
                    'ram' => 'PRD-CORSAIR-RAM-0001-32GB2X16GB',
                    'ssd' => 'PRD-SAMSUNG-STORAGE-0002-500GB',
                ],
            ],

            // ─── 2. Gaming Value — Full Build ───────────────────────────
            // Total estimasi: ~17.38 juta
            [
                'meta' => [
                    'code'                  => 'GMRVALUE',
                    'name'                  => 'Gaming Value — Full Build',
                    'type'                  => 'gaming',
                    'budget_tier'           => '10-20jt',
                    'badge'                 => 'BEST SELLER',
                    'description'           => 'Rakitan lengkap dengan case, PSU, dan cooler — siap pakai langsung tanpa tambahan apa pun.',
                    'is_active'             => true,
                    'enforce_compatibility' => true,
                    'order'                 => 2,
                ],
                'position' => 0.45,
                'slots' => [
                    'cpu'     => 'PRD-AMD-CPU-0002-TRAY',
                    'gpu'     => 'PRD-GIGABYTE-GPU-0001-OC',
                    'mobo'    => 'PRD-MSI-MOBO-0001-STANDARD',
                    'ram'     => 'PRD-CORSAIR-RAM-0001-32GB2X16GB',
                    'ssd'     => 'PRD-SAMSUNG-STORAGE-0001-1TB',
                    'psu'     => 'PRD-MSI-PSU-0001-750W',
                    'case'    => 'PRD-CORSAIR-PCCASE-0001-HITAM',
                    'cooling' => 'PRD-NOCTUA-COOLING-0001-STANDARD',
                ],
            ],

            // ─── 2b. Gaming Alternatif — sengaja disamakan Tipe+Budget dengan #2 ────
            // (gaming / 10-20jt) buat nge-test tampilan alternatif paket di customer builder.
            // Total estimasi: ~19.51 juta
            [
                'meta' => [
                    'code'                  => 'GMRALT02',
                    'name'                  => 'Gaming Alternatif',
                    'type'                  => 'gaming',
                    'budget_tier'           => '10-20jt',
                    'badge'                 => null,
                    'description'           => 'Alternatif di rentang harga yang sama dengan prioritas prosesor lebih tinggi.',
                    'is_active'             => true,
                    'enforce_compatibility' => true,
                    'order'                 => 3,
                ],
                'position' => 0.6,
                'slots' => [
                    'cpu'     => 'PRD-AMD-CPU-0001-TRAY',
                    'gpu'     => 'PRD-GIGABYTE-GPU-0001-OC',
                    'mobo'    => 'PRD-MSI-MOBO-0001-STANDARD',
                    'ram'     => 'PRD-CORSAIR-RAM-0001-32GB2X16GB',
                    'ssd'     => 'PRD-SAMSUNG-STORAGE-0002-500GB',
                    'psu'     => 'PRD-MSI-PSU-0001-750W',
                    'case'    => 'PRD-CORSAIR-PCCASE-0001-HITAM',
                    'cooling' => 'PRD-NOCTUA-COOLING-0001-STANDARD',
                ],
            ],

            // ─── 3. Kreator Konten ───────────────────────────────────────
            // Total estimasi: ~22.38 juta
            [
                'meta' => [
                    'code'                  => 'KRTKONTEN',
                    'name'                  => 'Kreator Konten',
                    'type'                  => 'kreator',
                    'budget_tier'           => '20jt+',
                    'badge'                 => 'KREATOR PILIHAN',
                    'description'           => 'Diseimbangkan untuk video editing, rendering, dan streaming — banyak core dan memori lega.',
                    'is_active'             => true,
                    'enforce_compatibility' => true,
                    'order'                 => 4,
                ],
                'position' => 0.85,
                'slots' => [
                    'cpu'     => 'PRD-AMD-CPU-0001-BOX',
                    'gpu'     => 'PRD-MSI-GPU-0001-BLACKEDITION',
                    'mobo'    => 'PRD-MSI-MOBO-0001-STANDARD',
                    'ram'     => 'PRD-CORSAIR-RAM-0001-32GB2X16GB',
                    'ssd'     => 'PRD-SAMSUNG-STORAGE-0001-1TB',
                    'psu'     => 'PRD-MSI-PSU-0001-750W',
                    'case'    => 'PRD-CORSAIR-PCCASE-0001-HITAM',
                    'cooling' => 'PRD-CORSAIR-COOLING-0001-HITAM',
                ],
            ],

            // ─── 4. Workstation Flagship ─────────────────────────────────
            // Total estimasi: ~35.5 juta
            [
                'meta' => [
                    'code'                  => 'WKSFLAGSHIP',
                    'name'                  => 'Workstation Flagship',
                    'type'                  => 'workstation',
                    'budget_tier'           => '20jt+',
                    'badge'                 => 'FLAGSHIP',
                    'description'           => 'Konfigurasi tertinggi untuk CAD, simulasi, dan machine learning.',
                    'is_active'             => true,
                    'enforce_compatibility' => true,
                    'order'                 => 5,
                ],
                'position' => 1.0,
                'slots' => [
                    'cpu'     => 'PRD-INTEL-CPU-0001-BOX',
                    'gpu'     => 'PRD-ASUS-GPU-0001-OCEDITION',
                    'mobo'    => 'PRD-ASUS-MOBO-0001-STANDARD',
                    'ram'     => 'PRD-CORSAIR-RAM-0001-64GB2X32GB',
                    'ssd'     => 'PRD-SAMSUNG-STORAGE-0001-2TB',
                    'psu'     => 'PRD-CORSAIR-PSU-0001-1000W',
                    'case'    => 'PRD-CORSAIR-PCCASE-0001-PUTIH',
                    'cooling' => 'PRD-CORSAIR-COOLING-0001-HITAM',
                ],
            ],
        ];

        $filled = 0;
        foreach ($packages as $pkg) {
            $package = PcPackage::create($pkg['meta']);

            foreach ($pkg['slots'] as $slot => $skuCode) {
                $skuId = $sid($skuCode) ?? $fallbackSid($slot, $pkg['position']);
                if ($skuId) {
                    PcPackageItem::create([
                        'package_id'     => $package->id,
                        'product_sku_id' => $skuId,
                        'component_slot' => $slot,
                    ]);
                    $filled++;
                }
            }
        }

        $this->command->info('PcPackageSeeder: '.count($packages)." paket, {$filled} komponen terisi.");

        foreach (PcPackage::withCount('items')->get() as $p) {
            if ($p->items_count === 0) {
                $this->command->warn("  ! {$p->name} tidak dapat komponen — kategori produknya kosong.");
            }
        }
    }
}
