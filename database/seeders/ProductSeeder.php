<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductSku;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $driver = DB::getDriverName();
        if ($driver === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = OFF;');
            DB::table('product_attribute_values')->truncate();
            DB::table('discount_items')->truncate();
            ProductSku::truncate();
            Product::truncate();
            DB::statement('PRAGMA foreign_keys = ON;');
        } else {
            DB::statement('SET FOREIGN_KEY_CHECKS=0;');
            DB::table('product_attribute_values')->truncate();
            DB::table('discount_items')->truncate();
            ProductSku::truncate();
            Product::truncate();
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        }

        $getAttr = fn(string $name) => ProductAttribute::firstOrCreate(['name' => $name]);
        $getBrand = function (string $name): Brand {
            return Brand::firstOrCreate(
                ['name' => $name],
                ['slug' => Str::slug($name), 'is_active' => true, 'order' => 0]
            );
        };
        $getCat = fn(string $name) => Category::where('name', $name)->first();

        // Auto-generate unique online_code
        $genOnlineCode = function (): string {
            do { $code = 'OL-' . strtoupper(Str::random(8)); }
            while (Product::where('online_code', $code)->exists());
            return $code;
        };

        // Build SKU code from parts
        $buildSkuCode = function (string $brand, string $category, string $name, string $variant): string {
            $slug = fn($s) => rtrim(ltrim(strtoupper(preg_replace('/[^A-Za-z0-9]+/', '-', $s)), '-'), '-');
            $base = implode('-', array_filter(['PRD', $slug($brand), $slug($category), $slug($name), $slug($variant)]));
            $code = $base; $i = 2;
            while (ProductSku::where('sku_code', $code)->exists()) { $code = $base . '-' . $i++; }
            return $code;
        };

        // ─── Data Produk ─────────────────────────────────────────────
        $products = [

            // ── GPU ──────────────────────────────────────────────────
            [
                'code'              => 'GPU-RTX4090',
                'category'          => 'GPU',
                'brand'             => 'NVIDIA',
                'name'              => 'RTX 4090 24GB GDDR6X',
                'short_description' => 'Kartu grafis flagship GeForce generasi Ada Lovelace untuk gaming 4K dan kreator konten.',
                'description'       => 'GeForce RTX 4090 hadir dengan 16384 CUDA Cores, 24GB GDDR6X 384-bit, dan TDP 450W. Mendukung DLSS 3 Frame Generation, ray tracing generasi terbaru, serta AV1 encode/decode untuk streaming performa tinggi. Cocok untuk gaming 4K, rendering 3D, dan AI inference.',
                'warranty'          => '3 Tahun Garansi Resmi NVIDIA',
                'tags'              => ['gpu', 'nvidia', '4k', 'flagship', 'gaming'],
                'is_featured'       => true,
                'skus'              => [
                    [
                        'attr'          => 'Varian',
                        'val'           => 'Founders Edition',
                        'warehouse_sku' => 'WH-RTX4090-FE',
                        'price'         => 22500000,
                        'cost_price'    => 19000000,
                        'stock'         => 8,
                        'weight'        => 2200,
                        'length'        => 33.6,
                        'width'         => 14.0,
                        'height'        => 5.9,
                    ],
                ],
            ],
            [
                'code'              => 'GPU-RTX4070TIS',
                'category'          => 'GPU',
                'brand'             => 'NVIDIA',
                'name'              => 'RTX 4070 Ti Super 16GB',
                'short_description' => 'GPU gaming performa tinggi dengan 16GB GDDR6X dan DLSS 3.',
                'description'       => 'GeForce RTX 4070 Ti Super menghadirkan 8448 CUDA Cores dan 16GB GDDR6X 256-bit. Performa 4K gaming yang luar biasa dengan efisiensi daya tinggi. Mendukung DLSS 3, Frame Generation, dan Reflex untuk gameplay kompetitif.',
                'warranty'          => '3 Tahun Garansi Resmi NVIDIA',
                'tags'              => ['gpu', 'nvidia', 'gaming', '1440p'],
                'is_featured'       => true,
                'skus'              => [
                    [
                        'attr'          => 'Varian',
                        'val'           => '16GB GDDR6X',
                        'warehouse_sku' => 'WH-RTX4070TIS-16G',
                        'price'         => 11500000,
                        'cost_price'    => 9800000,
                        'stock'         => 12,
                        'weight'        => 1650,
                        'length'        => 30.0,
                        'width'         => 13.5,
                        'height'        => 5.2,
                    ],
                ],
            ],
            [
                'code'              => 'GPU-RX7900XTX',
                'category'          => 'GPU',
                'brand'             => 'AMD',
                'name'              => 'Radeon RX 7900 XTX 24GB',
                'short_description' => 'GPU flagship AMD RDNA 3 dengan 24GB GDDR6 untuk 4K gaming.',
                'description'       => 'Radeon RX 7900 XTX hadir dengan 6144 Stream Processors, 24GB GDDR6 384-bit, dan TDP 355W. Performa 4K native yang impresif dengan dukungan DisplayPort 2.1 untuk refresh rate tinggi di resolusi ultra.',
                'warranty'          => '3 Tahun Garansi Resmi AMD',
                'tags'              => ['gpu', 'amd', '4k', 'flagship', 'rdna3'],
                'is_featured'       => true,
                'skus'              => [
                    [
                        'attr'          => 'Varian',
                        'val'           => '24GB GDDR6',
                        'warehouse_sku' => 'WH-RX7900XTX-24G',
                        'price'         => 14200000,
                        'cost_price'    => 12000000,
                        'stock'         => 6,
                        'weight'        => 2100,
                        'length'        => 28.7,
                        'width'         => 13.0,
                        'height'        => 5.1,
                    ],
                ],
            ],
            [
                'code'              => 'GPU-ROG-RTX4080S',
                'category'          => 'GPU',
                'brand'             => 'ASUS',
                'name'              => 'ROG STRIX RTX 4080 Super OC',
                'short_description' => 'RTX 4080 Super versi OC dengan sistem pendingin triple fan ROG.',
                'description'       => 'ASUS ROG STRIX GeForce RTX 4080 Super OC Edition menggabungkan GPU AD103 dengan sistem pendingin ROG Triple Fan 2.9 slot. Dilengkapi RGB Aura Sync, dual BIOS, dan factory overclocked untuk performa gaming terbaik di kelasnya.',
                'warranty'          => '3 Tahun Garansi Resmi ASUS',
                'tags'              => ['gpu', 'nvidia', 'asus', 'rog', 'oc'],
                'is_featured'       => false,
                'skus'              => [
                    [
                        'attr'          => 'Varian',
                        'val'           => '16GB GDDR6X OC',
                        'warehouse_sku' => 'WH-ASUS-ROG-RTX4080S',
                        'price'         => 14500000,
                        'cost_price'    => 12200000,
                        'stock'         => 5,
                        'weight'        => 1820,
                        'length'        => 34.1,
                        'width'         => 14.6,
                        'height'        => 6.3,
                    ],
                ],
            ],
            [
                'code'              => 'GPU-RX6600',
                'category'          => 'GPU',
                'brand'             => 'AMD',
                'name'              => 'Radeon RX 6600 8GB GDDR6',
                'short_description' => 'GPU gaming 1080p terjangkau dengan RDNA 2 dan 8GB GDDR6.',
                'description'       => 'Radeon RX 6600 adalah pilihan budget terbaik untuk gaming 1080p dengan teknologi AMD RDNA 2, Smart Access Memory, dan FidelityFX Super Resolution untuk performa visual tinggi di harga kompetitif.',
                'warranty'          => '2 Tahun Garansi Resmi AMD',
                'tags'              => ['gpu', 'amd', 'budget', '1080p'],
                'is_featured'       => false,
                'skus'              => [
                    [
                        'attr'          => 'Varian',
                        'val'           => '8GB GDDR6',
                        'warehouse_sku' => 'WH-RX6600-8G',
                        'price'         => 2200000,
                        'cost_price'    => 1850000,
                        'stock'         => 25,
                        'weight'        => 820,
                        'length'        => 24.0,
                        'width'         => 11.5,
                        'height'        => 4.0,
                    ],
                ],
            ],

            // ── CPU ───────────────────────────────────────────────────
            [
                'code'              => 'CPU-R9-9950X',
                'category'          => 'CPU',
                'brand'             => 'AMD',
                'name'              => 'Ryzen 9 9950X',
                'short_description' => 'Prosesor desktop tertinggi AMD Zen 5 dengan 16 core dan boost 5.7GHz.',
                'description'       => 'AMD Ryzen 9 9950X membawa arsitektur Zen 5 dengan 16 core / 32 thread, L2+L3 cache 80MB, dan boost clock hingga 5.7GHz. TDP 170W dengan dukungan DDR5 dan PCIe 5.0 untuk platform AM5. Pilihan terbaik untuk workstation kreatif dan rendering.',
                'warranty'          => '3 Tahun Garansi Resmi AMD',
                'tags'              => ['cpu', 'amd', 'zen5', 'workstation', 'flagship'],
                'is_featured'       => true,
                'skus'              => [
                    [
                        'attr'          => 'Varian',
                        'val'           => '16C/32T 5.7GHz AM5',
                        'warehouse_sku' => 'WH-R9-9950X',
                        'price'         => 12500000,
                        'cost_price'    => 10500000,
                        'stock'         => 10,
                        'weight'        => 95,
                        'length'        => 10.5,
                        'width'         => 7.5,
                        'height'        => 3.0,
                    ],
                ],
            ],
            [
                'code'              => 'CPU-R7-7800X3D',
                'category'          => 'CPU',
                'brand'             => 'AMD',
                'name'              => 'Ryzen 7 7800X3D',
                'short_description' => 'CPU gaming terbaik AMD dengan 3D V-Cache untuk frame rate tertinggi.',
                'description'       => 'AMD Ryzen 7 7800X3D menggabungkan 8 core Zen 4 dengan 96MB 3D V-Cache, menjadikannya raja performa gaming. Clock speed hingga 5.0GHz dengan TDP 120W untuk platform AM5. Pilihan nomor satu gamer kompetitif.',
                'warranty'          => '3 Tahun Garansi Resmi AMD',
                'tags'              => ['cpu', 'amd', '3d-vcache', 'gaming', 'kompetitif'],
                'is_featured'       => true,
                'skus'              => [
                    [
                        'attr'          => 'Varian',
                        'val'           => '8C/16T 5.0GHz AM5',
                        'warehouse_sku' => 'WH-R7-7800X3D',
                        'price'         => 5900000,
                        'cost_price'    => 4900000,
                        'stock'         => 20,
                        'weight'        => 85,
                        'length'        => 10.5,
                        'width'         => 7.5,
                        'height'        => 3.0,
                    ],
                ],
            ],
            [
                'code'              => 'CPU-I9-14900K',
                'category'          => 'CPU',
                'brand'             => 'Intel',
                'name'              => 'Core i9-14900K',
                'short_description' => 'Prosesor Intel generasi ke-14 dengan 24 core dan boost clock 6.0GHz.',
                'description'       => 'Intel Core i9-14900K menghadirkan arsitektur hybrid dengan 8 P-Core + 16 E-Core (total 24 core / 32 thread) dan boost clock 6.0GHz. TDP 125W (PL2 253W), mendukung DDR4 dan DDR5 dual channel untuk platform LGA1700.',
                'warranty'          => '3 Tahun Garansi Resmi Intel',
                'tags'              => ['cpu', 'intel', 'gaming', 'workstation'],
                'is_featured'       => true,
                'skus'              => [
                    [
                        'attr'          => 'Varian',
                        'val'           => '24C/32T 6.0GHz LGA1700',
                        'warehouse_sku' => 'WH-I9-14900K',
                        'price'         => 8200000,
                        'cost_price'    => 6900000,
                        'stock'         => 15,
                        'weight'        => 95,
                        'length'        => 10.5,
                        'width'         => 7.5,
                        'height'        => 3.0,
                    ],
                ],
            ],
            [
                'code'              => 'CPU-I5-13400F',
                'category'          => 'CPU',
                'brand'             => 'Intel',
                'name'              => 'Core i5-13400F',
                'short_description' => 'Prosesor gaming budget Intel 10 core tanpa IGP untuk LGA1700.',
                'description'       => 'Intel Core i5-13400F adalah prosesor Raptor Lake 10 core (6P + 4E) / 16 thread dengan boost clock 4.6GHz dan TDP 65W. Tanpa integrated graphics sehingga harganya lebih terjangkau, ideal dipadukan dengan GPU dedicated untuk gaming 1080p.',
                'warranty'          => '3 Tahun Garansi Resmi Intel',
                'tags'              => ['cpu', 'intel', 'budget', 'gaming'],
                'is_featured'       => false,
                'skus'              => [
                    [
                        'attr'          => 'Varian',
                        'val'           => '10C/16T 4.6GHz LGA1700',
                        'warehouse_sku' => 'WH-I5-13400F',
                        'price'         => 1950000,
                        'cost_price'    => 1620000,
                        'stock'         => 35,
                        'weight'        => 85,
                        'length'        => 10.5,
                        'width'         => 7.5,
                        'height'        => 3.0,
                    ],
                ],
            ],

            // ── RAM ───────────────────────────────────────────────────
            [
                'code'              => 'RAM-GS-TZ5-32GB',
                'category'          => 'RAM',
                'brand'             => 'G.Skill',
                'name'              => 'G.Skill Trident Z5 RGB DDR5',
                'short_description' => 'RAM DDR5 overclock dengan RGB premium untuk platform Intel dan AMD.',
                'description'       => 'G.Skill Trident Z5 RGB hadir dengan desain heatspreader aluminium premium dan pencahayaan RGB yang dapat dikustomisasi. Tersedia dalam dua kapasitas untuk memenuhi kebutuhan gaming dan workstation.',
                'warranty'          => '2 Tahun Garansi Resmi G.Skill',
                'tags'              => ['ram', 'ddr5', 'rgb', 'overclocking'],
                'is_featured'       => true,
                'skus'              => [
                    [
                        'attr'          => 'Kapasitas',
                        'val'           => '32GB DDR5-6000',
                        'warehouse_sku' => 'WH-TZ5-32G-6000',
                        'price'         => 1850000,
                        'cost_price'    => 1550000,
                        'stock'         => 30,
                        'weight'        => 120,
                        'length'        => 13.5,
                        'width'         => 3.5,
                        'height'        => 4.5,
                    ],
                    [
                        'attr'          => 'Kapasitas',
                        'val'           => '64GB DDR5-6000',
                        'warehouse_sku' => 'WH-TZ5-64G-6000',
                        'price'         => 3500000,
                        'cost_price'    => 2950000,
                        'stock'         => 12,
                        'weight'        => 240,
                        'length'        => 13.5,
                        'width'         => 3.5,
                        'height'        => 4.5,
                    ],
                ],
            ],
            [
                'code'              => 'RAM-KIN-FURY-DDR4',
                'category'          => 'RAM',
                'brand'             => 'Kingston',
                'name'              => 'Kingston FURY Beast DDR4',
                'short_description' => 'RAM DDR4 gaming dengan kecepatan 3200MHz, kompatibel luas.',
                'description'       => 'Kingston FURY Beast DDR4 menawarkan performa gaming solid dengan heatspreader low-profile untuk kompatibilitas cooler CPU terbaik. Tersedia dalam pilihan 8GB dan 16GB untuk kebutuhan yang berbeda.',
                'warranty'          => '2 Tahun Garansi Resmi Kingston',
                'tags'              => ['ram', 'ddr4', 'budget', 'gaming'],
                'is_featured'       => false,
                'skus'              => [
                    [
                        'attr'          => 'Kapasitas',
                        'val'           => '8GB DDR4-3200',
                        'warehouse_sku' => 'WH-KIN-FURY-8G',
                        'price'         => 280000,
                        'cost_price'    => 230000,
                        'stock'         => 60,
                        'weight'        => 60,
                        'length'        => 13.5,
                        'width'         => 3.0,
                        'height'        => 3.5,
                    ],
                    [
                        'attr'          => 'Kapasitas',
                        'val'           => '16GB DDR4-3200',
                        'warehouse_sku' => 'WH-KIN-FURY-16G',
                        'price'         => 580000,
                        'cost_price'    => 480000,
                        'stock'         => 45,
                        'weight'        => 120,
                        'length'        => 13.5,
                        'width'         => 3.0,
                        'height'        => 3.5,
                    ],
                ],
            ],

            // ── STORAGE ───────────────────────────────────────────────
            [
                'code'              => 'SSD-SAM-990PRO',
                'category'          => 'STORAGE',
                'brand'             => 'Samsung',
                'name'              => 'Samsung 990 Pro NVMe PCIe 4.0',
                'short_description' => 'SSD NVMe PCIe 4.0 ultra-cepat 7.4 GB/s untuk gaming dan kreator.',
                'description'       => 'Samsung 990 Pro hadir dengan controller Samsung Elpis dan NAND V7 generasi terbaru. Kecepatan sequential read 7450 MB/s dan write 6900 MB/s. Dilengkapi Samsung Magician untuk monitoring dan optimasi performa. Tersedia dalam dua kapasitas.',
                'warranty'          => '5 Tahun Garansi Resmi Samsung',
                'tags'              => ['ssd', 'samsung', 'nvme', 'pcie4', 'storage'],
                'is_featured'       => true,
                'skus'              => [
                    [
                        'attr'          => 'Kapasitas',
                        'val'           => '1TB PCIe 4.0',
                        'warehouse_sku' => 'WH-990PRO-1TB',
                        'price'         => 1100000,
                        'cost_price'    => 920000,
                        'stock'         => 40,
                        'weight'        => 9,
                        'length'        => 8.0,
                        'width'         => 2.2,
                        'height'        => 0.3,
                    ],
                    [
                        'attr'          => 'Kapasitas',
                        'val'           => '2TB PCIe 4.0',
                        'warehouse_sku' => 'WH-990PRO-2TB',
                        'price'         => 2100000,
                        'cost_price'    => 1750000,
                        'stock'         => 25,
                        'weight'        => 9,
                        'length'        => 8.0,
                        'width'         => 2.2,
                        'height'        => 0.3,
                    ],
                ],
            ],
            [
                'code'              => 'SSD-KIN-NV3',
                'category'          => 'STORAGE',
                'brand'             => 'Kingston',
                'name'              => 'Kingston NV3 NVMe M.2',
                'short_description' => 'SSD NVMe M.2 terjangkau dengan performa solid untuk sehari-hari.',
                'description'       => 'Kingston NV3 adalah SSD NVMe PCIe 4.0 dengan kecepatan baca 6000 MB/s. Pilihan storage hemat untuk upgrade laptop atau PC desktop. Tersedia dalam pilihan 512GB hingga 2TB.',
                'warranty'          => '3 Tahun Garansi Resmi Kingston',
                'tags'              => ['ssd', 'kingston', 'budget', 'nvme', 'storage'],
                'is_featured'       => false,
                'skus'              => [
                    [
                        'attr'          => 'Kapasitas',
                        'val'           => '512GB PCIe 4.0',
                        'warehouse_sku' => 'WH-KIN-NV3-512',
                        'price'         => 350000,
                        'cost_price'    => 290000,
                        'stock'         => 55,
                        'weight'        => 8,
                        'length'        => 8.0,
                        'width'         => 2.2,
                        'height'        => 0.3,
                    ],
                    [
                        'attr'          => 'Kapasitas',
                        'val'           => '1TB PCIe 4.0',
                        'warehouse_sku' => 'WH-KIN-NV3-1TB',
                        'price'         => 620000,
                        'cost_price'    => 510000,
                        'stock'         => 40,
                        'weight'        => 8,
                        'length'        => 8.0,
                        'width'         => 2.2,
                        'height'        => 0.3,
                    ],
                ],
            ],

            // ── MOBO ──────────────────────────────────────────────────
            [
                'code'              => 'MOBO-ASUS-X670E-E',
                'category'          => 'MOBO',
                'brand'             => 'ASUS',
                'name'              => 'ROG STRIX X670E-E Gaming WiFi',
                'short_description' => 'Motherboard AM5 premium dengan WiFi 6E dan overclocking lengkap.',
                'description'       => 'ASUS ROG STRIX X670E-E Gaming WiFi adalah motherboard AM5 ATX dengan chipset AMD X670E. Dilengkapi 20+2 power stages, 4x M.2 slot PCIe 5.0, WiFi 6E, dan 2.5G LAN. Mendukung DDR5 hingga 6400MHz+ untuk performa Ryzen 7000 terbaik.',
                'warranty'          => '3 Tahun Garansi Resmi ASUS',
                'tags'              => ['mobo', 'asus', 'rog', 'am5', 'x670'],
                'is_featured'       => true,
                'skus'              => [
                    [
                        'attr'          => 'Soket',
                        'val'           => 'AM5 ATX DDR5',
                        'warehouse_sku' => 'WH-ASUS-X670E-E',
                        'price'         => 5800000,
                        'cost_price'    => 4900000,
                        'stock'         => 8,
                        'weight'        => 1450,
                        'length'        => 30.5,
                        'width'         => 24.4,
                        'height'        => 5.0,
                    ],
                ],
            ],
            [
                'code'              => 'MOBO-ASUS-B760M',
                'category'          => 'MOBO',
                'brand'             => 'ASUS',
                'name'              => 'ASUS Prime B760M-K D4',
                'short_description' => 'Motherboard mATX Intel B760 LGA1700 DDR4 untuk build hemat.',
                'description'       => 'ASUS Prime B760M-K D4 adalah motherboard mATX LGA1700 dengan chipset Intel B760 yang mendukung DDR4. Dilengkapi 2x M.2 slot, USB 3.2, dan pre-mounted I/O shield. Pilihan terbaik untuk build kompak dan hemat.',
                'warranty'          => '3 Tahun Garansi Resmi ASUS',
                'tags'              => ['mobo', 'asus', 'lga1700', 'budget', 'matx'],
                'is_featured'       => false,
                'skus'              => [
                    [
                        'attr'          => 'Soket',
                        'val'           => 'LGA1700 mATX DDR4',
                        'warehouse_sku' => 'WH-ASUS-B760M-D4',
                        'price'         => 1150000,
                        'cost_price'    => 950000,
                        'stock'         => 20,
                        'weight'        => 680,
                        'length'        => 24.4,
                        'width'         => 24.4,
                        'height'        => 4.5,
                    ],
                ],
            ],

            // ── PSU ───────────────────────────────────────────────────
            [
                'code'              => 'PSU-COR-RM850X',
                'category'          => 'PSU',
                'brand'             => 'Corsair',
                'name'              => 'Corsair RM850x 80+ Gold',
                'short_description' => 'PSU fully-modular 850W sertifikasi 80+ Gold dengan zero RPM mode.',
                'description'       => 'Corsair RM850x menggunakan komponen premium 105°C dengan sertifikasi 80 PLUS Gold. Fully modular dengan kabel flat untuk manajemen kabel rapi. Zero RPM fan mode untuk operasi senyap saat beban rendah. Tersedia 650W dan 850W.',
                'warranty'          => '10 Tahun Garansi Resmi Corsair',
                'tags'              => ['psu', 'corsair', '80plus-gold', 'modular'],
                'is_featured'       => false,
                'skus'              => [
                    [
                        'attr'          => 'Watt',
                        'val'           => '650W Gold Modular',
                        'warehouse_sku' => 'WH-COR-RM650X',
                        'price'         => 1150000,
                        'cost_price'    => 950000,
                        'stock'         => 18,
                        'weight'        => 1650,
                        'length'        => 16.0,
                        'width'         => 15.0,
                        'height'        => 8.6,
                    ],
                    [
                        'attr'          => 'Watt',
                        'val'           => '850W Gold Modular',
                        'warehouse_sku' => 'WH-COR-RM850X',
                        'price'         => 1450000,
                        'cost_price'    => 1200000,
                        'stock'         => 14,
                        'weight'        => 1950,
                        'length'        => 16.0,
                        'width'         => 15.0,
                        'height'        => 8.6,
                    ],
                ],
            ],
            [
                'code'              => 'PSU-SEA-GX650',
                'category'          => 'PSU',
                'brand'             => 'Seasonic',
                'name'              => 'Seasonic Focus GX-650 80+ Gold',
                'short_description' => 'PSU fully-modular 650W premium dari Seasonic dengan garansi 10 tahun.',
                'description'       => 'Seasonic Focus GX-650 menghadirkan kualitas premium khas Seasonic dengan sertifikasi 80 PLUS Gold. Fully modular, fanless mode hingga 30% beban, dan komponen kelas industri. Garansi 10 tahun adalah yang terpanjang di kelasnya.',
                'warranty'          => '10 Tahun Garansi Resmi Seasonic',
                'tags'              => ['psu', 'seasonic', '80plus-gold', 'modular'],
                'is_featured'       => false,
                'skus'              => [
                    [
                        'attr'          => 'Watt',
                        'val'           => '650W Gold Modular',
                        'warehouse_sku' => 'WH-SEA-GX650',
                        'price'         => 990000,
                        'cost_price'    => 820000,
                        'stock'         => 16,
                        'weight'        => 1420,
                        'length'        => 15.0,
                        'width'         => 15.0,
                        'height'        => 8.6,
                    ],
                ],
            ],

            // ── PC CASE ───────────────────────────────────────────────
            [
                'code'              => 'CASE-LL-O11D',
                'category'          => 'PC CASE',
                'brand'             => 'Lian Li',
                'name'              => 'Lian Li O11 Dynamic EVO',
                'short_description' => 'Casing mid tower ikonik dengan dukungan radiator 360mm di tiga sisi.',
                'description'       => 'Lian Li O11 Dynamic EVO adalah evolusi dari casing populer O11D dengan panel kaca tempered dual side. Mendukung radiator 360mm di sisi top, bottom, dan side. Airflow optimal dengan 7 slot fan dan manajemen kabel yang rapi.',
                'warranty'          => '2 Tahun Garansi Resmi Lian Li',
                'tags'              => ['case', 'lian-li', 'mid-tower', 'tempered-glass'],
                'is_featured'       => false,
                'skus'              => [
                    [
                        'attr'          => 'Warna',
                        'val'           => 'Hitam',
                        'warehouse_sku' => 'WH-LL-O11D-BLK',
                        'price'         => 1650000,
                        'cost_price'    => 1380000,
                        'stock'         => 10,
                        'weight'        => 7800,
                        'length'        => 46.5,
                        'width'         => 27.2,
                        'height'        => 47.3,
                    ],
                    [
                        'attr'          => 'Warna',
                        'val'           => 'Putih',
                        'warehouse_sku' => 'WH-LL-O11D-WHT',
                        'price'         => 1700000,
                        'cost_price'    => 1420000,
                        'stock'         => 7,
                        'weight'        => 7800,
                        'length'        => 46.5,
                        'width'         => 27.2,
                        'height'        => 47.3,
                    ],
                ],
            ],
            [
                'code'              => 'CASE-NZXT-H7',
                'category'          => 'PC CASE',
                'brand'             => 'NZXT',
                'name'              => 'NZXT H7 Flow Mid Tower',
                'short_description' => 'Casing airflow tinggi dengan mesh panel untuk suhu optimal.',
                'description'       => 'NZXT H7 Flow mengutamakan aliran udara dengan panel depan dan atas full-mesh. Mendukung radiator 360mm, manajemen kabel PSU shroud, dan bracket GPU vertikal opsional. Desain minimalis dengan penyelesaian material premium.',
                'warranty'          => '2 Tahun Garansi Resmi NZXT',
                'tags'              => ['case', 'nzxt', 'airflow', 'mid-tower'],
                'is_featured'       => false,
                'skus'              => [
                    [
                        'attr'          => 'Warna',
                        'val'           => 'Hitam',
                        'warehouse_sku' => 'WH-NZXT-H7-BLK',
                        'price'         => 1150000,
                        'cost_price'    => 960000,
                        'stock'         => 12,
                        'weight'        => 7200,
                        'length'        => 48.0,
                        'width'         => 23.0,
                        'height'        => 49.5,
                    ],
                    [
                        'attr'          => 'Warna',
                        'val'           => 'Putih',
                        'warehouse_sku' => 'WH-NZXT-H7-WHT',
                        'price'         => 1200000,
                        'cost_price'    => 1000000,
                        'stock'         => 8,
                        'weight'        => 7200,
                        'length'        => 48.0,
                        'width'         => 23.0,
                        'height'        => 49.5,
                    ],
                ],
            ],

            // ── COOLING ───────────────────────────────────────────────
            [
                'code'              => 'AIO-ASUS-RYUJIN360',
                'category'          => 'COOLING',
                'brand'             => 'ASUS',
                'name'              => 'ROG Ryujin III 360 ARGB AIO',
                'short_description' => 'AIO 360mm dengan display OLED dan tiga fan 120mm ARGB.',
                'description'       => 'ASUS ROG Ryujin III 360 ARGB AIO hadir dengan tiga fan ROG 120mm ARGB, pompa dengan head OLED yang dapat dikustomisasi, dan kompatibilitas soket luas termasuk AM5 dan LGA1700. Performa pendinginan kelas atas untuk CPU high TDP.',
                'warranty'          => '3 Tahun Garansi Resmi ASUS',
                'tags'              => ['cooling', 'aio', 'asus', 'rog', 'argb'],
                'is_featured'       => false,
                'skus'              => [
                    [
                        'attr'          => 'Ukuran',
                        'val'           => '360mm AIO',
                        'warehouse_sku' => 'WH-ROG-RYUJIN-360',
                        'price'         => 2850000,
                        'cost_price'    => 2400000,
                        'stock'         => 8,
                        'weight'        => 1280,
                        'length'        => 39.4,
                        'width'         => 12.4,
                        'height'        => 2.7,
                    ],
                ],
            ],
            [
                'code'              => 'AIR-NOC-NHD15',
                'category'          => 'COOLING',
                'brand'             => 'Noctua',
                'name'              => 'Noctua NH-D15',
                'short_description' => 'CPU cooler dual tower legendaris dengan dua fan NF-A15.',
                'description'       => 'Noctua NH-D15 adalah air cooler dual-tower tertinggi yang pernah ada. Menggunakan dua fan NF-A15 PWM 140mm yang senyap dan efisien. Mendukung semua soket modern termasuk AM5 dan LGA1700 dengan bracket SecuFirm2.',
                'warranty'          => '6 Tahun Garansi Resmi Noctua',
                'tags'              => ['cooling', 'air-cooler', 'noctua', 'senyap'],
                'is_featured'       => false,
                'skus'              => [
                    [
                        'attr'          => 'Tipe',
                        'val'           => 'Dual Tower Air Cooler',
                        'warehouse_sku' => 'WH-NOC-NHD15',
                        'price'         => 920000,
                        'cost_price'    => 765000,
                        'stock'         => 14,
                        'weight'        => 1320,
                        'length'        => 16.5,
                        'width'         => 15.0,
                        'height'        => 16.8,
                    ],
                ],
            ],

            // ── PRE-BUILT ─────────────────────────────────────────────
            [
                'code'              => 'PC-ULTRA-RTX4090',
                'category'          => 'PRE-BUILT',
                'brand'             => 'ASUS',
                'name'              => 'Gaming Point Ultra — RTX 4090 Build',
                'short_description' => 'PC gaming pre-built ultimate dengan RTX 4090 + Ryzen 9, siap 4K.',
                'description'       => 'Gaming Point Ultra adalah puncak performa PC gaming yang siap pakai. Ditenagai RTX 4090 24GB dan Ryzen 9 9950X dengan 64GB DDR5-6000, 2TB NVMe Gen 4, dan PSU 1000W 80+ Platinum. Semua dirakit dan diuji oleh teknisi berpengalaman.',
                'warranty'          => '1 Tahun Garansi Unit + 3 Tahun Komponen',
                'tags'              => ['pre-built', 'gaming', 'flagship', '4k', 'siap-pakai'],
                'is_featured'       => true,
                'skus'              => [
                    [
                        'attr'          => 'Spesifikasi',
                        'val'           => 'RTX 4090 + Ryzen 9 9950X',
                        'warehouse_sku' => 'WH-PC-ULTRA-4090',
                        'price'         => 65000000,
                        'cost_price'    => 55000000,
                        'stock'         => 3,
                        'weight'        => 14000,
                        'length'        => 50.0,
                        'width'         => 30.0,
                        'height'        => 52.0,
                    ],
                ],
            ],
            [
                'code'              => 'PC-PRO-RTX4070TIS',
                'category'          => 'PRE-BUILT',
                'brand'             => 'ASUS',
                'name'              => 'Gaming Point Pro — RTX 4070 Ti Super',
                'short_description' => 'PC gaming pre-built performa tinggi RTX 4070 Ti Super + Ryzen 7.',
                'description'       => 'Gaming Point Pro adalah pilihan PC gaming high-performance yang seimbang antara harga dan performa. Ditenagai RTX 4070 Ti Super dan Ryzen 7 7800X3D dengan 32GB DDR5, 1TB NVMe SSD, dan casing premium. Garansi penuh 1 tahun.',
                'warranty'          => '1 Tahun Garansi Unit + 3 Tahun Komponen',
                'tags'              => ['pre-built', 'gaming', '1440p', 'siap-pakai'],
                'is_featured'       => true,
                'skus'              => [
                    [
                        'attr'          => 'Spesifikasi',
                        'val'           => 'RTX 4070 Ti Super + Ryzen 7 7800X3D',
                        'warehouse_sku' => 'WH-PC-PRO-4070TIS',
                        'price'         => 28500000,
                        'cost_price'    => 24000000,
                        'stock'         => 5,
                        'weight'        => 12000,
                        'length'        => 48.0,
                        'width'         => 28.0,
                        'height'        => 50.0,
                    ],
                ],
            ],
            [
                'code'              => 'PC-OFFICE-STARTER',
                'category'          => 'PRE-BUILT',
                'brand'             => 'Intel',
                'name'              => 'PC Office Starter — Full Set',
                'short_description' => 'Paket PC office lengkap dengan i5 dan 16GB DDR4, siap kerja.',
                'description'       => 'PC Office Starter adalah solusi PC kantor lengkap dengan Intel Core i5-12400, 16GB DDR4-3200, dan SSD 512GB NVMe. Sudah termasuk casing mATX compact dan PSU 550W efisien. Ideal untuk kebutuhan administrasi, browsing, dan dokumen.',
                'warranty'          => '1 Tahun Garansi Unit',
                'tags'              => ['pre-built', 'office', 'budget', 'siap-pakai'],
                'is_featured'       => false,
                'skus'              => [
                    [
                        'attr'          => 'Spesifikasi',
                        'val'           => 'i5-12400 + 16GB DDR4',
                        'warehouse_sku' => 'WH-PC-OFFICE-STR',
                        'price'         => 5800000,
                        'cost_price'    => 4900000,
                        'stock'         => 10,
                        'weight'        => 9500,
                        'length'        => 40.0,
                        'width'         => 22.0,
                        'height'        => 43.0,
                    ],
                ],
            ],

            // ── PC AIO ────────────────────────────────────────────────
            [
                'code'              => 'PC-AIO-RYZEN5',
                'category'          => 'PC AIO',
                'brand'             => 'AMD',
                'name'              => 'All-in-One PC Ryzen 5 24 Inch',
                'short_description' => 'PC All-in-One 24 inci Ryzen 5 5600G 16GB untuk kantor modern.',
                'description'       => 'PC All-in-One dengan layar IPS 24 inci FHD, Ryzen 5 5600G dengan Radeon Vega 7 terintegrasi, 16GB DDR4, dan SSD 512GB. Desain slim tanpa kabel berantakan, cocok untuk meja kantor atau rumah. Dilengkapi keyboard dan mouse wireless.',
                'warranty'          => '2 Tahun Garansi Unit',
                'tags'              => ['aio', 'all-in-one', 'amd', 'kantor'],
                'is_featured'       => true,
                'skus'              => [
                    [
                        'attr'          => 'Spesifikasi',
                        'val'           => 'Ryzen 5 5600G 16GB 512GB',
                        'warehouse_sku' => 'WH-AIO-R5-5600G',
                        'price'         => 9200000,
                        'cost_price'    => 7800000,
                        'stock'         => 6,
                        'weight'        => 6500,
                        'length'        => 55.0,
                        'width'         => 18.0,
                        'height'        => 40.0,
                    ],
                ],
            ],
        ];

        // ─── Execute ──────────────────────────────────────────────────
        foreach ($products as $data) {
            $category = $getCat($data['category']);
            if (! $category) continue;

            $brand = $getBrand($data['brand']);

            $product = Product::create([
                'category_id'       => $category->id,
                'brand_id'          => $brand->id,
                'product_code'      => $data['code'],
                'online_code'       => $genOnlineCode(),
                'name'              => $data['name'],
                'slug'              => Str::slug($data['name']) . '-' . Str::random(4),
                'description'       => $data['description'],
                'short_description' => $data['short_description'] ?? null,
                'warranty'          => $data['warranty'] ?? null,
                'tags'              => $data['tags'] ?? null,
                'is_active'         => true,
                'is_featured'       => $data['is_featured'] ?? false,
            ]);

            foreach ($data['skus'] as $skuData) {
                $attr = $getAttr($skuData['attr']);

                $skuCode = $buildSkuCode(
                    $brand->name,
                    $category->name,
                    $data['name'],
                    $skuData['val']
                );

                $sku = $product->skus()->create([
                    'sku_code'      => $skuCode,
                    'warehouse_sku' => $skuData['warehouse_sku'] ?? null,
                    'price'         => $skuData['price'],
                    'cost_price'    => $skuData['cost_price'] ?? null,
                    'stock'         => $skuData['stock'],
                    'weight'        => $skuData['weight'],
                    'length'        => $skuData['length'] ?? null,
                    'width'         => $skuData['width']  ?? null,
                    'height'        => $skuData['height'] ?? null,
                ]);

                $sku->attributeValues()->create([
                    'attribute_id' => $attr->id,
                    'value'        => $skuData['val'],
                ]);
            }
        }
    }
}
