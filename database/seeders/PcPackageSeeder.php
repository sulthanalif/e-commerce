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

        // Helper: cari product_id berdasarkan SKU code
        $pid = function (string $skuCode): ?int {
            $sku = ProductSku::where('sku_code', $skuCode)->first();
            return $sku?->product_id;
        };

        $packages = [
            // ─── 1. Gaming Starter ────────────────────────────────
            [
                'meta' => [
                    'name'        => 'Gaming Starter — Budget',
                    'type'        => 'gaming',
                    'budget_tier' => '3-5jt',
                    'badge'       => 'PALING TERJANGKAU',
                    'description' => 'Paket gaming entry-level untuk memulai perjalanan gaming tanpa menguras kantong.',
                    'is_active'   => true,
                    'order'       => 1,
                ],
                'slots' => [
                    'cpu'     => 'INTEL-I5-13400F',
                    'gpu'     => 'AMD-RX6600-8G',
                    'mobo'    => 'ASUS-B760M-K-D4',
                    'ram'     => 'KIN-FURY-16GB-D4',
                    'ssd'     => 'KIN-NV3-1TB',
                    'psu'     => 'SEA-FOCUS-GX650',
                    'case'    => 'NZXT-H7-FLOW',
                    'cooling' => 'NOC-NH-D15',
                ],
            ],

            // ─── 2. Gaming Mid-Range ──────────────────────────────
            [
                'meta' => [
                    'name'        => 'Gaming Mid-Range — AMD',
                    'type'        => 'gaming',
                    'budget_tier' => '5-10jt',
                    'badge'       => 'BEST SELLER',
                    'description' => 'Paket gaming sweet-spot dengan Ryzen 7 7800X3D, raja gaming di kelasnya.',
                    'is_active'   => true,
                    'order'       => 2,
                ],
                'slots' => [
                    'cpu'     => 'AMD-R7-7800X3D',
                    'gpu'     => 'NV-RTX4060TI-16G',
                    'mobo'    => 'ASUS-ROG-X670E-E',
                    'ram'     => 'GS-RIPJAWS-16GB',
                    'ssd'     => 'KIN-NV3-1TB',
                    'psu'     => 'COR-RM850X',
                    'case'    => 'NZXT-H7-FLOW',
                    'cooling' => 'COR-H150I-ELITE',
                ],
            ],

            // ─── 3. Gaming High-End ───────────────────────────────
            [
                'meta' => [
                    'name'        => 'Gaming High-End — AMD Flagship',
                    'type'        => 'gaming',
                    'budget_tier' => '10-20jt',
                    'badge'       => 'PILIHAN ENTHUSIAST',
                    'description' => 'Kombinasi Ryzen 9 9950X dan RX 7900 XTX untuk gaming 4K tanpa kompromi.',
                    'is_active'   => true,
                    'order'       => 3,
                ],
                'slots' => [
                    'cpu'     => 'AMD-R9-9950X',
                    'gpu'     => 'AMD-RX7900XTX-24G',
                    'mobo'    => 'ASUS-ROG-X670E-H',
                    'ram'     => 'GS-TRIDENTZ5-32GB',
                    'ssd'     => 'SAM-990P-2TB',
                    'psu'     => 'COR-RM850X',
                    'case'    => 'LL-O11D-EVO',
                    'cooling' => 'ASUS-RYUJIN-360',
                ],
            ],

            // ─── 4. Kreator Konten ────────────────────────────────
            [
                'meta' => [
                    'name'        => 'Kreator Konten Pro — RTX & Ryzen',
                    'type'        => 'kreator',
                    'budget_tier' => '10-20jt',
                    'badge'       => 'KREATOR PILIHAN',
                    'description' => 'Dioptimalkan untuk video editing, 3D rendering, dan streaming dengan RAM 64GB DDR5.',
                    'is_active'   => true,
                    'order'       => 4,
                ],
                'slots' => [
                    'cpu'     => 'AMD-R9-9950X',
                    'gpu'     => 'NV-RTX4070TIS-16G',
                    'mobo'    => 'ASUS-ROG-X670E-E',
                    'ram'     => 'COR-DOM-TI-64GB',
                    'ssd'     => 'SAM-990P-2TB',
                    'psu'     => 'COR-RM850X',
                    'case'    => 'LL-O11D-EVO',
                    'cooling' => 'COR-H150I-ELITE',
                ],
            ],

            // ─── 5. Office Produktif ──────────────────────────────
            [
                'meta' => [
                    'name'        => 'Office Produktif — Intel',
                    'type'        => 'office',
                    'budget_tier' => '5-10jt',
                    'badge'       => null,
                    'description' => 'PC kerja serba bisa dengan Core i7-14700K, cukup kuat untuk multitasking office berat.',
                    'is_active'   => true,
                    'order'       => 5,
                ],
                'slots' => [
                    'cpu'     => 'INTEL-I7-14700K',
                    'gpu'     => 'AMD-RX6600-8G',
                    'mobo'    => 'ASUS-B760M-K-D4',
                    'ram'     => 'KIN-FURY-16GB-D4',
                    'ssd'     => 'KIN-NV3-1TB',
                    'psu'     => 'SEA-FOCUS-GX650',
                    'case'    => 'NZXT-H7-FLOW',
                    'cooling' => 'NOC-NH-D15',
                ],
            ],
        ];

        foreach ($packages as $pkg) {
            $package = PcPackage::create($pkg['meta']);

            foreach ($pkg['slots'] as $slot => $skuCode) {
                $productId = $pid($skuCode);
                if ($productId) {
                    PcPackageItem::create([
                        'package_id'     => $package->id,
                        'product_id'     => $productId,
                        'component_slot' => $slot,
                    ]);
                }
            }
        }
    }
}
