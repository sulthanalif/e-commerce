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

        // Helper: cari sku_id berdasarkan warehouse_sku (deterministik dari ProductSeeder)
        $sid = function (string $warehouseSku): ?string {
            return ProductSku::where('warehouse_sku', $warehouseSku)->value('id');
        };

        $packages = [
            // ─── 1. Gaming Hemat ───────────────────────────────────────
            // Total estimasi: ~9.6 juta
            // CPU: i5-13400F (1.95jt) + GPU: RX 6600 (2.2jt) + MOBO: B760M (1.15jt)
            // RAM: FURY 16GB DDR4 (0.58jt) + SSD: NV3 1TB (0.62jt)
            // PSU: Seasonic GX-650 (0.99jt) + Case: NZXT H7 (1.15jt) + Cooler: NH-D15 (0.92jt)
            [
                'meta' => [
                    'name'        => 'Gaming Hemat — Intel & AMD',
                    'type'        => 'gaming',
                    'budget_tier' => '5-10jt',
                    'badge'       => 'PALING TERJANGKAU',
                    'description' => 'Paket gaming entry-level dengan i5-13400F dan RX 6600, performa 1080p solid tanpa menguras kantong.',
                    'is_active'   => true,
                    'order'       => 1,
                ],
                'slots' => [
                    'cpu'     => 'WH-I5-13400F',
                    'gpu'     => 'WH-RX6600-8G',
                    'mobo'    => 'WH-ASUS-B760M-D4',
                    'ram'     => 'WH-KIN-FURY-16G',
                    'ssd'     => 'WH-KIN-NV3-1TB',
                    'psu'     => 'WH-SEA-GX650',
                    'case'    => 'WH-NZXT-H7-BLK',
                    'cooling' => 'WH-NOC-NHD15',
                ],
            ],

            // ─── 2. Office Produktif ───────────────────────────────────
            // Total estimasi: ~15.8 juta
            // CPU: i9-14900K (8.2jt) + GPU: RX 6600 (2.2jt) + MOBO: B760M (1.15jt)
            // RAM: FURY 16GB DDR4 (0.58jt) + SSD: 990 Pro 1TB (1.1jt)
            // PSU: Seasonic GX-650 (0.99jt) + Case: NZXT H7 (1.15jt) + Cooler: NH-D15 (0.92jt)
            [
                'meta' => [
                    'name'        => 'Office Produktif — Intel Core i9',
                    'type'        => 'office',
                    'budget_tier' => '10-20jt',
                    'badge'       => null,
                    'description' => 'PC kerja performa tinggi dengan Core i9-14900K 24-core, multitasking berat dan meeting video tanpa hambatan.',
                    'is_active'   => true,
                    'order'       => 2,
                ],
                'slots' => [
                    'cpu'     => 'WH-I9-14900K',
                    'gpu'     => 'WH-RX6600-8G',
                    'mobo'    => 'WH-ASUS-B760M-D4',
                    'ram'     => 'WH-KIN-FURY-16G',
                    'ssd'     => 'WH-990PRO-1TB',
                    'psu'     => 'WH-SEA-GX650',
                    'case'    => 'WH-NZXT-H7-BLK',
                    'cooling' => 'WH-NOC-NHD15',
                ],
            ],

            // ─── 3. Gaming Enthusiast AMD ──────────────────────────────
            // Total estimasi: ~32.6 juta
            // CPU: R7 7800X3D (5.9jt) + GPU: RTX 4070 Ti Super (11.5jt) + MOBO: X670E-E (5.8jt)
            // RAM: Trident Z5 32GB DDR5 (1.85jt) + SSD: 990 Pro 2TB (2.1jt)
            // PSU: RM850X (1.45jt) + Case: NZXT H7 (1.15jt) + Cooler: Ryujin 360 (2.85jt)
            [
                'meta' => [
                    'name'        => 'Gaming Enthusiast — Ryzen 7 3D V-Cache',
                    'type'        => 'gaming',
                    'budget_tier' => '20jt+',
                    'badge'       => 'BEST SELLER',
                    'description' => 'Ryzen 7 7800X3D + RTX 4070 Ti Super: raja gaming 1440p dengan 3D V-Cache terkencang di dunia.',
                    'is_active'   => true,
                    'order'       => 3,
                ],
                'slots' => [
                    'cpu'     => 'WH-R7-7800X3D',
                    'gpu'     => 'WH-RTX4070TIS-16G',
                    'mobo'    => 'WH-ASUS-X670E-E',
                    'ram'     => 'WH-TZ5-32G-6000',
                    'ssd'     => 'WH-990PRO-2TB',
                    'psu'     => 'WH-COR-RM850X',
                    'case'    => 'WH-NZXT-H7-BLK',
                    'cooling' => 'WH-ROG-RYUJIN-360',
                ],
            ],

            // ─── 4. Gaming Flagship AMD ────────────────────────────────
            // Total estimasi: ~50 juta
            // CPU: R9 9950X (12.5jt) + GPU: RX 7900 XTX (14.2jt) + MOBO: X670E-E (5.8jt)
            // RAM: Trident Z5 32GB DDR5 (1.85jt) + SSD: 990 Pro 2TB (2.1jt)
            // PSU: RM850X (1.45jt) + Case: O11D (1.65jt) + Cooler: Ryujin 360 (2.85jt)
            [
                'meta' => [
                    'name'        => 'Gaming Flagship — AMD Full Build',
                    'type'        => 'gaming',
                    'budget_tier' => '20jt+',
                    'badge'       => 'PILIHAN ENTHUSIAST',
                    'description' => 'Kombinasi Ryzen 9 9950X dan RX 7900 XTX 24GB untuk gaming 4K tanpa kompromi.',
                    'is_active'   => true,
                    'order'       => 4,
                ],
                'slots' => [
                    'cpu'     => 'WH-R9-9950X',
                    'gpu'     => 'WH-RX7900XTX-24G',
                    'mobo'    => 'WH-ASUS-X670E-E',
                    'ram'     => 'WH-TZ5-32G-6000',
                    'ssd'     => 'WH-990PRO-2TB',
                    'psu'     => 'WH-COR-RM850X',
                    'case'    => 'WH-LL-O11D-BLK',
                    'cooling' => 'WH-ROG-RYUJIN-360',
                ],
            ],

            // ─── 5. Kreator Konten Pro ─────────────────────────────────
            // Total estimasi: ~41 juta
            // CPU: R9 9950X (12.5jt) + GPU: RTX 4070 Ti Super (11.5jt) + MOBO: X670E-E (5.8jt)
            // RAM: Trident Z5 64GB DDR5 (3.5jt) + SSD: 990 Pro 2TB (2.1jt)
            // PSU: RM850X (1.45jt) + Case: O11D (1.65jt) + Cooler: Ryujin 360 (2.85jt)
            [
                'meta' => [
                    'name'        => 'Kreator Konten Pro — RTX & Ryzen 9',
                    'type'        => 'kreator',
                    'budget_tier' => '20jt+',
                    'badge'       => 'KREATOR PILIHAN',
                    'description' => 'Dioptimalkan untuk video editing 4K, 3D rendering, dan streaming: Ryzen 9 9950X + RTX 4070 Ti Super + 64GB DDR5.',
                    'is_active'   => true,
                    'order'       => 5,
                ],
                'slots' => [
                    'cpu'     => 'WH-R9-9950X',
                    'gpu'     => 'WH-RTX4070TIS-16G',
                    'mobo'    => 'WH-ASUS-X670E-E',
                    'ram'     => 'WH-TZ5-64G-6000',
                    'ssd'     => 'WH-990PRO-2TB',
                    'psu'     => 'WH-COR-RM850X',
                    'case'    => 'WH-LL-O11D-BLK',
                    'cooling' => 'WH-ROG-RYUJIN-360',
                ],
            ],
        ];

        foreach ($packages as $pkg) {
            $package = PcPackage::create($pkg['meta']);

            foreach ($pkg['slots'] as $slot => $warehouseSku) {
                $skuId = $sid($warehouseSku);
                if ($skuId) {
                    PcPackageItem::create([
                        'package_id'     => $package->id,
                        'product_sku_id' => $skuId,
                        'component_slot' => $slot,
                    ]);
                }
            }
        }
    }
}
