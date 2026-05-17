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
        // Handle FK checks based on DB driver
        $driver = DB::getDriverName();
        if ($driver === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = OFF;');
            Product::truncate();
            ProductSku::truncate();
            DB::table('product_attribute_values')->truncate();
            DB::table('discount_items')->truncate();
            DB::statement('PRAGMA foreign_keys = ON;');
        } else {
            DB::statement('SET FOREIGN_KEY_CHECKS=0;');
            Product::truncate();
            ProductSku::truncate();
            DB::table('product_attribute_values')->truncate();
            DB::table('discount_items')->truncate();
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        }

        // Spec attribute
        $attrVarian = ProductAttribute::firstOrCreate(['name' => 'Varian']);

        // Helper: get or create brand
        $getBrand = function (string $name): Brand {
            return Brand::firstOrCreate(
                ['name' => $name],
                ['slug' => Str::slug($name), 'is_active' => true, 'order' => 0]
            );
        };

        // Helper: get category by name
        $getCat = function (string $name): ?Category {
            return Category::where('name', $name)->first();
        };

        // ─── Products data ────────────────────────────────────────
        // is_featured: true  → muncul di section Produk Unggulan di halaman depan
        $productsData = [
            // ── GPU ──────────────────────────────────────────────
            [
                'category'    => 'GPU',
                'brand'       => 'NVIDIA',
                'name'        => 'RTX 4090 24GB GDDR6X',
                'desc'        => 'Kartu grafis flagship generasi Ada Lovelace dengan 16384 CUDA Cores dan 24GB GDDR6X.',
                'is_featured' => true,
                'variants'    => [
                    ['val' => '24GB GDDR6X', 'price' => 22500000, 'sku' => 'NV-RTX4090-24G'],
                ],
            ],
            [
                'category'    => 'GPU',
                'brand'       => 'NVIDIA',
                'name'        => 'RTX 4070 Ti Super 16GB',
                'desc'        => 'GPU gaming performa tinggi dengan 16GB GDDR6X dan dukungan DLSS 3.',
                'is_featured' => true,
                'variants'    => [
                    ['val' => '16GB GDDR6X', 'price' => 11500000, 'sku' => 'NV-RTX4070TIS-16G'],
                ],
            ],
            [
                'category'    => 'GPU',
                'brand'       => 'NVIDIA',
                'name'        => 'RTX 4060 Ti 16GB GDDR6',
                'desc'        => 'GPU mid-range terbaik dengan 16GB GDDR6 untuk gaming 1080p dan 1440p.',
                'is_featured' => false,
                'variants'    => [
                    ['val' => '16GB GDDR6', 'price' => 6800000, 'sku' => 'NV-RTX4060TI-16G'],
                ],
            ],
            [
                'category'    => 'GPU',
                'brand'       => 'AMD',
                'name'        => 'Radeon RX 7900 XTX 24GB',
                'desc'        => 'GPU flagship AMD dengan 24GB GDDR6 dan performa 4K gaming kelas atas.',
                'is_featured' => true,
                'variants'    => [
                    ['val' => '24GB GDDR6', 'price' => 14200000, 'sku' => 'AMD-RX7900XTX-24G'],
                ],
            ],
            [
                'category'    => 'GPU',
                'brand'       => 'ASUS',
                'name'        => 'ROG STRIX RTX 4080 Super 16GB OC',
                'desc'        => 'Kartu grafis RTX 4080 Super versi OC dari ASUS ROG STRIX dengan sistem pendingin triple fan.',
                'is_featured' => false,
                'variants'    => [
                    ['val' => '16GB GDDR6X', 'price' => 14500000, 'sku' => 'ASUS-ROG-RTX4080S'],
                ],
            ],

            // ── CPU ──────────────────────────────────────────────
            [
                'category'    => 'CPU',
                'brand'       => 'AMD',
                'name'        => 'Ryzen 9 9950X',
                'desc'        => 'Prosesor AMD Zen 5 dengan 16 core dan boost clock hingga 5.7GHz untuk performa ekstrem.',
                'is_featured' => true,
                'variants'    => [
                    ['val' => '16 Core / 5.7GHz', 'price' => 12500000, 'sku' => 'AMD-R9-9950X'],
                ],
            ],
            [
                'category'    => 'CPU',
                'brand'       => 'AMD',
                'name'        => 'Ryzen 7 7800X3D',
                'desc'        => 'CPU gaming terbaik AMD dengan teknologi 3D V-Cache untuk frame rate tertinggi.',
                'is_featured' => true,
                'variants'    => [
                    ['val' => '8 Core / 5.0GHz', 'price' => 5900000, 'sku' => 'AMD-R7-7800X3D'],
                ],
            ],
            [
                'category'    => 'CPU',
                'brand'       => 'Intel',
                'name'        => 'Core i9-14900K',
                'desc'        => 'Prosesor Intel generasi ke-14 dengan 24 core dan boost clock 6.0GHz.',
                'is_featured' => true,
                'variants'    => [
                    ['val' => '24 Core / 6.0GHz', 'price' => 8200000, 'sku' => 'INTEL-I9-14900K'],
                ],
            ],
            [
                'category'    => 'CPU',
                'brand'       => 'Intel',
                'name'        => 'Core i7-14700K',
                'desc'        => 'Prosesor Intel 14th Gen dengan 20 core dan boost clock 5.6GHz untuk gaming dan productivity.',
                'is_featured' => false,
                'variants'    => [
                    ['val' => '20 Core / 5.6GHz', 'price' => 5200000, 'sku' => 'INTEL-I7-14700K'],
                ],
            ],

            // ── RAM ──────────────────────────────────────────────
            [
                'category'    => 'RAM',
                'brand'       => 'G.Skill',
                'name'        => 'G.Skill Trident Z5 RGB DDR5-6000 32GB',
                'desc'        => 'RAM DDR5 overclock 6000MHz CL30 dengan heatspreader RGB premium.',
                'is_featured' => true,
                'variants'    => [
                    ['val' => '32GB DDR5-6000', 'price' => 1850000, 'sku' => 'GS-TRIDENTZ5-32GB'],
                ],
            ],
            [
                'category'    => 'RAM',
                'brand'       => 'Corsair',
                'name'        => 'Corsair Dominator Titanium DDR5-6400 64GB',
                'desc'        => 'RAM DDR5 premium 64GB 6400MHz untuk workstation dan enthusiast.',
                'is_featured' => true,
                'variants'    => [
                    ['val' => '64GB DDR5-6400', 'price' => 4200000, 'sku' => 'COR-DOM-TI-64GB'],
                ],
            ],
            [
                'category'    => 'RAM',
                'brand'       => 'Kingston',
                'name'        => 'Kingston FURY Beast DDR4-3200 16GB',
                'desc'        => 'RAM DDR4 gaming dengan kecepatan 3200MHz, kompatibel luas untuk platform Intel dan AMD.',
                'is_featured' => false,
                'variants'    => [
                    ['val' => '16GB DDR4-3200', 'price' => 580000, 'sku' => 'KIN-FURY-16GB-D4'],
                ],
            ],
            [
                'category'    => 'RAM',
                'brand'       => 'G.Skill',
                'name'        => 'G.Skill Ripjaws S5 DDR5-5600 16GB',
                'desc'        => 'RAM DDR5 budget-friendly dengan kecepatan 5600MHz untuk platform Intel dan AMD.',
                'is_featured' => false,
                'variants'    => [
                    ['val' => '16GB DDR5-5600', 'price' => 780000, 'sku' => 'GS-RIPJAWS-16GB'],
                ],
            ],

            // ── STORAGE ──────────────────────────────────────────
            [
                'category'    => 'STORAGE',
                'brand'       => 'Samsung',
                'name'        => 'Samsung 990 Pro 2TB NVMe PCIe 4.0',
                'desc'        => 'SSD NVMe PCIe 4.0 dengan kecepatan baca 7.4 GB/s, ideal untuk gaming dan konten kreator.',
                'is_featured' => true,
                'variants'    => [
                    ['val' => '2TB PCIe 4.0', 'price' => 2100000, 'sku' => 'SAM-990P-2TB'],
                ],
            ],
            [
                'category'    => 'STORAGE',
                'brand'       => 'Kingston',
                'name'        => 'Kingston NV3 1TB NVMe M.2',
                'desc'        => 'SSD NVMe M.2 PCIe 4.0 terjangkau dengan performa solid untuk kebutuhan sehari-hari.',
                'is_featured' => true,
                'variants'    => [
                    ['val' => '1TB PCIe 4.0', 'price' => 620000, 'sku' => 'KIN-NV3-1TB'],
                ],
            ],

            // ── MOBO ──────────────────────────────────────────────
            [
                'category'    => 'MOBO',
                'brand'       => 'ASUS',
                'name'        => 'ROG STRIX X670E-E Gaming WiFi',
                'desc'        => 'Motherboard AMD X670E premium dengan WiFi 6E dan fitur overclocking lengkap untuk AM5.',
                'is_featured' => true,
                'variants'    => [
                    ['val' => 'Socket AM5', 'price' => 5800000, 'sku' => 'ASUS-ROG-X670E-E'],
                ],
            ],
            [
                'category'    => 'MOBO',
                'brand'       => 'ASUS',
                'name'        => 'ROG Crosshair X670E Hero WiFi',
                'desc'        => 'Motherboard flagship AM5 dari ASUS ROG dengan power delivery terbaik untuk Ryzen 7000.',
                'is_featured' => false,
                'variants'    => [
                    ['val' => 'Socket AM5', 'price' => 7200000, 'sku' => 'ASUS-ROG-X670E-H'],
                ],
            ],

            // ── CPU (budget) ──────────────────────────────────────
            [
                'category'    => 'CPU',
                'brand'       => 'Intel',
                'name'        => 'Core i5-13400F',
                'desc'        => 'Prosesor Intel Raptor Lake 10 core 65W tanpa IGP, pilihan gaming hemat untuk platform LGA1700.',
                'is_featured' => false,
                'variants'    => [
                    ['val' => '10 Core / 4.6GHz', 'price' => 1950000, 'sku' => 'INTEL-I5-13400F'],
                ],
            ],

            // ── GPU (budget) ──────────────────────────────────────
            [
                'category'    => 'GPU',
                'brand'       => 'AMD',
                'name'        => 'Radeon RX 6600 8GB GDDR6',
                'desc'        => 'GPU gaming 1080p terjangkau dari AMD dengan 8GB GDDR6 dan arsitektur RDNA 2.',
                'is_featured' => false,
                'variants'    => [
                    ['val' => '8GB GDDR6', 'price' => 2200000, 'sku' => 'AMD-RX6600-8G'],
                ],
            ],

            // ── MOBO (Intel LGA1700) ──────────────────────────────
            [
                'category'    => 'MOBO',
                'brand'       => 'ASUS',
                'name'        => 'ASUS Prime B760M-K D4',
                'desc'        => 'Motherboard mATX Intel B760 LGA1700 DDR4 dengan fitur lengkap untuk build hemat.',
                'is_featured' => false,
                'variants'    => [
                    ['val' => 'LGA1700 mATX DDR4', 'price' => 1150000, 'sku' => 'ASUS-B760M-K-D4'],
                ],
            ],

            // ── PSU ───────────────────────────────────────────────
            [
                'category'    => 'PSU',
                'brand'       => 'Corsair',
                'name'        => 'Corsair RM850x 850W 80+ Gold',
                'desc'        => 'PSU fully-modular 850W sertifikasi 80+ Gold dengan zero RPM fan mode dan kabel flat.',
                'is_featured' => false,
                'variants'    => [
                    ['val' => '850W Gold Modular', 'price' => 1450000, 'sku' => 'COR-RM850X'],
                ],
            ],
            [
                'category'    => 'PSU',
                'brand'       => 'Seasonic',
                'name'        => 'Seasonic Focus GX-650 650W 80+ Gold',
                'desc'        => 'PSU fully-modular 650W kelas premium dari Seasonic dengan garansi 10 tahun.',
                'is_featured' => false,
                'variants'    => [
                    ['val' => '650W Gold Modular', 'price' => 990000, 'sku' => 'SEA-FOCUS-GX650'],
                ],
            ],

            // ── PC CASE ───────────────────────────────────────────
            [
                'category'    => 'PC CASE',
                'brand'       => 'Lian Li',
                'name'        => 'Lian Li O11 Dynamic EVO Mid Tower',
                'desc'        => 'Casing mid tower ikonik dengan dukungan radiator 360mm di tiga sisi dan panel kaca tempered.',
                'is_featured' => false,
                'variants'    => [
                    ['val' => 'Mid Tower', 'price' => 1650000, 'sku' => 'LL-O11D-EVO'],
                ],
            ],
            [
                'category'    => 'PC CASE',
                'brand'       => 'NZXT',
                'name'        => 'NZXT H7 Flow Mid Tower',
                'desc'        => 'Casing airflow tinggi dengan mesh panel depan dan belakang untuk suhu sistem optimal.',
                'is_featured' => false,
                'variants'    => [
                    ['val' => 'Mid Tower', 'price' => 1150000, 'sku' => 'NZXT-H7-FLOW'],
                ],
            ],

            // ── COOLING ───────────────────────────────────────────
            [
                'category'    => 'COOLING',
                'brand'       => 'ASUS',
                'name'        => 'ROG Ryujin III 360 ARGB AIO',
                'desc'        => 'AIO liquid cooler 360mm dengan pompa built-in, display OLED, dan tiga fan 120mm ARGB.',
                'is_featured' => false,
                'variants'    => [
                    ['val' => '360mm AIO', 'price' => 2850000, 'sku' => 'ASUS-RYUJIN-360'],
                ],
            ],
            [
                'category'    => 'COOLING',
                'brand'       => 'Noctua',
                'name'        => 'Noctua NH-D15',
                'desc'        => 'CPU cooler dual tower legendaris dengan dua fan NF-A15 untuk performa senyap kelas atas.',
                'is_featured' => false,
                'variants'    => [
                    ['val' => 'Dual Tower Air Cooler', 'price' => 920000, 'sku' => 'NOC-NH-D15'],
                ],
            ],
            [
                'category'    => 'COOLING',
                'brand'       => 'Corsair',
                'name'        => 'Corsair iCUE H150i Elite 360mm AIO',
                'desc'        => 'AIO cooler 360mm premium dengan tiga fan XT 120mm dan display layar LCD berwarna.',
                'is_featured' => false,
                'variants'    => [
                    ['val' => '360mm AIO', 'price' => 1750000, 'sku' => 'COR-H150I-ELITE'],
                ],
            ],

            // ── PRE-BUILT ─────────────────────────────────────────
            [
                'category'    => 'PRE-BUILT',
                'brand'       => 'ASUS',
                'name'        => 'Gaming Point Ultra — RTX 4090 Build',
                'desc'        => 'PC gaming pre-built ultimate dengan RTX 4090 + Ryzen 9 9950X, siap gaming 4K.',
                'is_featured' => true,
                'variants'    => [
                    ['val' => 'RTX 4090 + Ryzen 9', 'price' => 65000000, 'sku' => 'JP-GAMING-ULTRA'],
                ],
            ],
            [
                'category'    => 'PRE-BUILT',
                'brand'       => 'ASUS',
                'name'        => 'Gaming Point Pro — RTX 4070 Ti',
                'desc'        => 'PC gaming pre-built performa tinggi dengan RTX 4070 Ti Super + Ryzen 7 7800X3D.',
                'is_featured' => true,
                'variants'    => [
                    ['val' => 'RTX 4070 Ti Super + Ryzen 7', 'price' => 28500000, 'sku' => 'JP-GAMING-PRO'],
                ],
            ],
            [
                'category'    => 'PRE-BUILT',
                'brand'       => 'Intel',
                'name'        => 'PC Office Starter — Full Set',
                'desc'        => 'Paket PC office lengkap dengan Intel i5-12400 dan 16GB DDR4, siap kerja.',
                'is_featured' => false,
                'variants'    => [
                    ['val' => 'i5-12400 + 16GB DDR4', 'price' => 5800000, 'sku' => 'JP-OFFICE-START'],
                ],
            ],

            // ── PC AIO ───────────────────────────────────────────
            [
                'category'    => 'PC AIO',
                'brand'       => 'AMD',
                'name'        => 'All-in-One PC Ryzen 5 — 24 Inch',
                'desc'        => 'PC All-in-One layar 24 inch dengan Ryzen 5 5600G dan 16GB RAM, sempurna untuk kantor.',
                'is_featured' => true,
                'variants'    => [
                    ['val' => 'Ryzen 5 5600G + 16GB', 'price' => 9200000, 'sku' => 'JP-AIO-RYZEN5'],
                ],
            ],
        ];

        // ─── Execute seeding ──────────────────────────────────────
        foreach ($productsData as $data) {
            $category = $getCat($data['category']);
            $brand = $getBrand($data['brand']);

            $product = Product::create([
                'category_id' => $category?->id,
                'brand_id'    => $brand->id,
                'name'        => $data['name'],
                'slug'        => Str::slug($data['name']).'-'.Str::random(5),
                'description' => $data['desc'],
                'is_active'   => true,
                'is_featured' => $data['is_featured'] ?? false,
            ]);

            foreach ($data['variants'] as $v) {
                $sku = $product->skus()->create([
                    'sku_code' => $v['sku'],
                    'price'    => $v['price'],
                    'stock'    => rand(5, 50),
                    'weight'   => rand(200, 5000),
                ]);

                $sku->attributeValues()->create([
                    'attribute_id' => $attrVarian->id,
                    'value'        => $v['val'],
                ]);
            }
        }
    }
}
