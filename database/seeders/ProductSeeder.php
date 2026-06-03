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
            DB::table('product_reviews')->truncate();
            DB::table('product_attribute_values')->truncate();
            DB::table('discount_items')->truncate();
            DB::table('product_images')->truncate();
            ProductSku::truncate();
            Product::truncate();
            DB::statement('PRAGMA foreign_keys = ON;');
        } else {
            DB::statement('SET FOREIGN_KEY_CHECKS=0;');
            DB::table('product_reviews')->truncate();
            DB::table('product_attribute_values')->truncate();
            DB::table('discount_items')->truncate();
            DB::table('product_images')->truncate();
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


        // Format: PRD-{BRAND}-{CATEGORY}-{NNNN}           ← baseCode (also used as online_code)
        //         PRD-{BRAND}-{CATEGORY}-{NNNN}-{VARIANT}  ← sku_code (baseCode + variant slug)
        $makeSlug     = fn(string $s): string => strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $s));
        $buildBaseCode = function (string $brand, string $category) use ($makeSlug): string {
            $prefix  = 'PRD-' . $makeSlug($brand) . '-' . $makeSlug($category) . '-';
            $last    = ProductSku::where('sku_code', 'like', $prefix . '%')->orderBy('sku_code', 'desc')->value('sku_code');
            $nextNum = 1;
            if ($last) {
                $remainder = substr($last, strlen($prefix));
                $nextNum   = (int) substr($remainder, 0, 4) + 1;
            }
            return $prefix . str_pad($nextNum, 4, '0', STR_PAD_LEFT);
        };
        $buildSkuCode = function (string $baseCode, string $variantVal) use ($makeSlug): string {
            $variantSlug = $makeSlug($variantVal);
            $code        = $variantSlug ? "{$baseCode}-{$variantSlug}" : $baseCode;
            $suffix = 2;
            $orig   = $code;
            while (ProductSku::where('sku_code', $code)->exists()) {
                $code = "{$orig}-{$suffix}";
                $suffix++;
            }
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
                'description'       => '<p><strong>GeForce RTX 4090</strong> hadir dengan <strong>16384 CUDA Cores</strong>, 24GB GDDR6X 384-bit, dan TDP 450W.</p><h2>Fitur Utama</h2><ul><li>DLSS 3 Frame Generation untuk framerate 2× lebih tinggi</li><li>Ray Tracing generasi ke-3 yang lebih cepat dan realistis</li><li>AV1 encode/decode untuk streaming performa tinggi</li><li>DisplayPort 1.4a &amp; HDMI 2.1 untuk resolusi hingga 8K</li></ul><h2>Ideal Untuk</h2><p>Gaming 4K ultra settings, rendering 3D profesional, AI inference, dan kreasi konten resolusi tinggi.</p>',
                'specifications'    => [
                    ['section' => '🔥 GPU Core', 'rows' => [
                        ['label' => 'Arsitektur', 'value' => 'NVIDIA Ada Lovelace'],
                        ['label' => 'CUDA Cores', 'value' => '16.384'],
                        ['label' => 'Tensor Cores (Gen 4)', 'value' => '512'],
                        ['label' => 'RT Cores (Gen 3)', 'value' => '128'],
                        ['label' => 'Base Clock', 'value' => '2.235 MHz'],
                        ['label' => 'Boost Clock', 'value' => '2.520 MHz'],
                    ]],
                    ['section' => '💾 Memory', 'rows' => [
                        ['label' => 'VRAM', 'value' => '24GB GDDR6X'],
                        ['label' => 'Memory Bus', 'value' => '384-bit'],
                        ['label' => 'Memory Speed', 'value' => '21 Gbps'],
                        ['label' => 'Memory Bandwidth', 'value' => '1.008 GB/s'],
                    ]],
                    ['section' => '⚡ Power & Thermal', 'rows' => [
                        ['label' => 'TDP', 'value' => '450W'],
                        ['label' => 'Recommended PSU', 'value' => '850W minimum, 1000W+ disarankan'],
                        ['label' => 'Konektor Daya', 'value' => '1× 16-pin (600W)'],
                    ]],
                    ['section' => '✨ Teknologi', 'rows' => [
                        ['label' => 'DLSS', 'value' => 'DLSS 3 (Frame Generation + Super Resolution)'],
                        ['label' => 'Ray Tracing', 'value' => 'Ya, hardware accelerated (Gen 3)'],
                        ['label' => 'DirectX', 'value' => 'DirectX 12 Ultimate'],
                        ['label' => 'Output', 'value' => '3× DisplayPort 1.4a, 1× HDMI 2.1'],
                    ]],
                ],
                'warranty'     => '3 Tahun Garansi Resmi NVIDIA',
                'tags'         => ['gpu', 'nvidia', '4k', 'flagship', 'gaming'],
                'is_featured'  => true,
                'performance_data' => [
                    'gaming' => [
                        ['game' => 'Cyberpunk 2077', 'image' => '', 'fps' => ['1080p' => 290, '1440p' => 210, '4k' => 97]],
                        ['game' => 'Hogwarts Legacy', 'image' => '', 'fps' => ['1080p' => 340, '1440p' => 250, '4k' => 112]],
                        ['game' => 'GTA V', 'image' => '', 'fps' => ['1080p' => 380, '1440p' => 290, '4k' => 185]],
                        ['game' => 'CS2', 'image' => '', 'fps' => ['1080p' => 680, '1440p' => 520, '4k' => 295]],
                        ['game' => 'Elden Ring', 'image' => '', 'fps' => ['1080p' => 320, '1440p' => 240, '4k' => 120]],
                    ],
                    'office'  => [],
                    'editing' => [
                        ['app' => 'Adobe Premiere Pro', 'image' => '', 'level' => 'Sangat Lancar'],
                        ['app' => 'DaVinci Resolve', 'image' => '', 'level' => 'Sangat Lancar'],
                        ['app' => 'Blender (GPU Render)', 'image' => '', 'level' => 'Sangat Lancar'],
                    ],
                ],
                'skus'         => [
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
                'description'       => '<p><strong>GeForce RTX 4070 Ti Super</strong> menghadirkan <strong>8448 CUDA Cores</strong> dan 16GB GDDR6X 256-bit — performa 4K yang luar biasa dengan efisiensi daya tinggi.</p><h2>Keunggulan</h2><ul><li>DLSS 3 &amp; Frame Generation untuk pengalaman gaming ultra-smooth</li><li>Ada Lovelace architecture dengan efisiensi per-watt terbaik di kelasnya</li><li>NVIDIA Reflex untuk latensi input terendah di game kompetitif</li></ul><h2>Target Pengguna</h2><p>Gamer 1440p dan 4K yang menginginkan performa premium tanpa harus memilih GPU tertinggi.</p>',
                'specifications'    => [
                    ['section' => '🔥 GPU Core', 'rows' => [
                        ['label' => 'Arsitektur', 'value' => 'NVIDIA Ada Lovelace'],
                        ['label' => 'CUDA Cores', 'value' => '8.448'],
                        ['label' => 'Base Clock', 'value' => '2.340 MHz'],
                        ['label' => 'Boost Clock', 'value' => '2.610 MHz'],
                    ]],
                    ['section' => '💾 Memory', 'rows' => [
                        ['label' => 'VRAM', 'value' => '16GB GDDR6X'],
                        ['label' => 'Memory Bus', 'value' => '256-bit'],
                        ['label' => 'Memory Bandwidth', 'value' => '672 GB/s'],
                    ]],
                    ['section' => '⚡ Power & Thermal', 'rows' => [
                        ['label' => 'TDP', 'value' => '285W'],
                        ['label' => 'Recommended PSU', 'value' => '700W'],
                    ]],
                    ['section' => '✨ Teknologi', 'rows' => [
                        ['label' => 'DLSS', 'value' => 'DLSS 3 (Frame Generation)'],
                        ['label' => 'Ray Tracing', 'value' => 'Ya, hardware accelerated'],
                        ['label' => 'DirectX', 'value' => 'DirectX 12 Ultimate'],
                    ]],
                ],
                'warranty'     => '3 Tahun Garansi Resmi NVIDIA',
                'tags'         => ['gpu', 'nvidia', 'gaming', '1440p'],
                'is_featured'  => true,
                'performance_data' => [
                    'gaming' => [
                        ['game' => 'Cyberpunk 2077', 'image' => '', 'fps' => ['1080p' => 235, '1440p' => 158, '4k' => 70]],
                        ['game' => 'Hogwarts Legacy', 'image' => '', 'fps' => ['1080p' => 275, '1440p' => 185, '4k' => 82]],
                        ['game' => 'GTA V', 'image' => '', 'fps' => ['1080p' => 310, '1440p' => 225, '4k' => 132]],
                        ['game' => 'CS2', 'image' => '', 'fps' => ['1080p' => 530, '1440p' => 380, '4k' => 200]],
                        ['game' => 'Elden Ring', 'image' => '', 'fps' => ['1080p' => 265, '1440p' => 188, '4k' => 90]],
                    ],
                    'office'  => [],
                    'editing' => [
                        ['app' => 'Adobe Premiere Pro', 'image' => '', 'level' => 'Sangat Lancar'],
                        ['app' => 'DaVinci Resolve', 'image' => '', 'level' => 'Sangat Lancar'],
                    ],
                ],
                'skus'         => [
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
                'description'       => '<p><strong>Radeon RX 7900 XTX</strong> hadir dengan <strong>6144 Stream Processors</strong>, 24GB GDDR6 384-bit, dan TDP 355W — performa 4K native yang impresif dari AMD.</p><h2>Teknologi Unggulan</h2><ul><li>DisplayPort 2.1 untuk gaming 4K 165Hz atau 8K tanpa kompromi</li><li>AMD Radeon Super Resolution (RSR) dan FidelityFX Super Resolution (FSR)</li><li>Infinity Cache generasi ke-2 untuk bandwidth efisien</li></ul><p>Pilihan tepat untuk gamer yang menginginkan performa 4K tinggi dengan VRAM melimpah.</p>',
                'specifications'    => [
                    ['section' => '🔥 GPU Core', 'rows' => [
                        ['label' => 'Arsitektur', 'value' => 'AMD RDNA 3'],
                        ['label' => 'Stream Processors', 'value' => '6.144'],
                        ['label' => 'Compute Units', 'value' => '96 CU'],
                        ['label' => 'Game Clock', 'value' => '2.300 MHz'],
                        ['label' => 'Boost Clock', 'value' => '2.498 MHz'],
                    ]],
                    ['section' => '💾 Memory', 'rows' => [
                        ['label' => 'VRAM', 'value' => '24GB GDDR6'],
                        ['label' => 'Memory Bus', 'value' => '384-bit'],
                        ['label' => 'Infinity Cache', 'value' => '96MB'],
                        ['label' => 'Memory Bandwidth', 'value' => '960 GB/s'],
                    ]],
                    ['section' => '⚡ Power & Thermal', 'rows' => [
                        ['label' => 'TDP', 'value' => '355W'],
                        ['label' => 'Recommended PSU', 'value' => '800W'],
                    ]],
                    ['section' => '✨ Output & Konektivitas', 'rows' => [
                        ['label' => 'Display Output', 'value' => '2× DisplayPort 2.1, 1× HDMI 2.1, 1× USB-C'],
                        ['label' => 'Max Resolution', 'value' => '8K (7680×4320)'],
                    ]],
                ],
                'warranty'     => '3 Tahun Garansi Resmi AMD',
                'tags'         => ['gpu', 'amd', '4k', 'flagship', 'rdna3'],
                'is_featured'  => true,
                'performance_data' => [
                    'gaming' => [
                        ['game' => 'Cyberpunk 2077', 'image' => '', 'fps' => ['1080p' => 220, '1440p' => 150, '4k' => 65]],
                        ['game' => 'Hogwarts Legacy', 'image' => '', 'fps' => ['1080p' => 260, '1440p' => 175, '4k' => 78]],
                        ['game' => 'GTA V', 'image' => '', 'fps' => ['1080p' => 295, '1440p' => 215, '4k' => 125]],
                        ['game' => 'CS2', 'image' => '', 'fps' => ['1080p' => 500, '1440p' => 355, '4k' => 185]],
                        ['game' => 'Elden Ring', 'image' => '', 'fps' => ['1080p' => 250, '1440p' => 175, '4k' => 82]],
                    ],
                    'office'  => [],
                    'editing' => [
                        ['app' => 'Adobe Premiere Pro', 'image' => '', 'level' => 'Sangat Lancar'],
                        ['app' => 'DaVinci Resolve', 'image' => '', 'level' => 'Sangat Lancar'],
                    ],
                ],
                'skus'         => [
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
                'description'       => '<p><strong>ASUS ROG STRIX GeForce RTX 4080 Super OC Edition</strong> menggabungkan GPU AD103 dengan sistem pendingin ROG Triple Fan 2.9 slot untuk performa dan suhu optimal.</p><h2>Fitur ROG STRIX</h2><ul><li>Triple-fan cooling dengan 2,9-slot PCB untuk termal terbaik</li><li>Dual BIOS: Performance &amp; Quiet mode</li><li>RGB Aura Sync untuk sinkronisasi pencahayaan sistem</li><li>Factory overclocked: Boost clock 2610 MHz</li></ul><p>Pilihan para enthusiast yang menginginkan performa RTX 4080 Super dengan build quality premium.</p>',
                'specifications'    => [
                    ['section' => '🔥 GPU Core', 'rows' => [
                        ['label' => 'GPU Chip', 'value' => 'NVIDIA AD103'],
                        ['label' => 'CUDA Cores', 'value' => '10.240'],
                        ['label' => 'Boost Clock (OC Mode)', 'value' => '2.610 MHz'],
                        ['label' => 'Boost Clock (Default)', 'value' => '2.595 MHz'],
                    ]],
                    ['section' => '💾 Memory', 'rows' => [
                        ['label' => 'VRAM', 'value' => '16GB GDDR6X'],
                        ['label' => 'Memory Bus', 'value' => '256-bit'],
                        ['label' => 'Memory Bandwidth', 'value' => '736 GB/s'],
                    ]],
                    ['section' => '⚡ Power & Thermal', 'rows' => [
                        ['label' => 'TDP', 'value' => '320W'],
                        ['label' => 'Recommended PSU', 'value' => '750W'],
                        ['label' => 'Slot', 'value' => '2.9 Slot'],
                    ]],
                    ['section' => '✨ Fitur ROG', 'rows' => [
                        ['label' => 'Dual BIOS', 'value' => 'Performance / Quiet Mode'],
                        ['label' => 'RGB', 'value' => 'Aura Sync RGB'],
                        ['label' => 'Konektor Daya', 'value' => '2× 8-pin PCIe'],
                    ]],
                ],
                'warranty'     => '3 Tahun Garansi Resmi ASUS',
                'tags'         => ['gpu', 'nvidia', 'asus', 'rog', 'oc'],
                'is_featured'  => false,
                'performance_data' => [
                    'gaming' => [
                        ['game' => 'Cyberpunk 2077', 'image' => '', 'fps' => ['1080p' => 245, '1440p' => 168, '4k' => 74]],
                        ['game' => 'Hogwarts Legacy', 'image' => '', 'fps' => ['1080p' => 285, '1440p' => 195, '4k' => 87]],
                        ['game' => 'GTA V', 'image' => '', 'fps' => ['1080p' => 325, '1440p' => 240, '4k' => 140]],
                        ['game' => 'CS2', 'image' => '', 'fps' => ['1080p' => 555, '1440p' => 400, '4k' => 210]],
                        ['game' => 'Elden Ring', 'image' => '', 'fps' => ['1080p' => 275, '1440p' => 196, '4k' => 94]],
                    ],
                    'office'  => [],
                    'editing' => [
                        ['app' => 'Adobe Premiere Pro', 'image' => '', 'level' => 'Sangat Lancar'],
                        ['app' => 'DaVinci Resolve', 'image' => '', 'level' => 'Sangat Lancar'],
                    ],
                ],
                'skus'         => [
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
                'description'       => '<p><strong>Radeon RX 6600</strong> adalah pilihan budget terbaik untuk gaming <strong>1080p</strong> dengan teknologi AMD RDNA 2 yang efisien.</p><h2>Keunggulan</h2><ul><li>AMD Smart Access Memory (SAM) untuk performa optimal bersama CPU AMD</li><li>FidelityFX Super Resolution (FSR) untuk framerate lebih tinggi</li><li>TDP hanya 132W — hemat daya dan tidak butuh PSU besar</li></ul><p>Solusi GPU paling value untuk gaming 1080p di semua judul game populer.</p>',
                'specifications'    => [
                    ['section' => '🔥 GPU Core', 'rows' => [
                        ['label' => 'Arsitektur', 'value' => 'AMD RDNA 2'],
                        ['label' => 'Stream Processors', 'value' => '1.792'],
                        ['label' => 'Game Clock', 'value' => '2.044 MHz'],
                        ['label' => 'Boost Clock', 'value' => '2.491 MHz'],
                    ]],
                    ['section' => '💾 Memory', 'rows' => [
                        ['label' => 'VRAM', 'value' => '8GB GDDR6'],
                        ['label' => 'Memory Bus', 'value' => '128-bit'],
                        ['label' => 'Infinity Cache', 'value' => '32MB'],
                    ]],
                    ['section' => '⚡ Power & Thermal', 'rows' => [
                        ['label' => 'TDP', 'value' => '132W'],
                        ['label' => 'Recommended PSU', 'value' => '500W'],
                    ]],
                ],
                'warranty'     => '2 Tahun Garansi Resmi AMD',
                'tags'         => ['gpu', 'amd', 'budget', '1080p'],
                'is_featured'  => false,
                'performance_data' => [
                    'gaming' => [
                        ['game' => 'Cyberpunk 2077', 'image' => '', 'fps' => ['1080p' => 72, '1440p' => 48, '4k' => null]],
                        ['game' => 'GTA V', 'image' => '', 'fps' => ['1080p' => 165, '1440p' => 110, '4k' => null]],
                        ['game' => 'Valorant', 'image' => '', 'fps' => ['1080p' => 250, '1440p' => 180, '4k' => null]],
                        ['game' => 'CS2', 'image' => '', 'fps' => ['1080p' => 195, '1440p' => 135, '4k' => null]],
                        ['game' => 'Elden Ring', 'image' => '', 'fps' => ['1080p' => 95, '1440p' => 62, '4k' => null]],
                    ],
                    'office'  => [],
                    'editing' => [],
                ],
                'skus'         => [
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
                'description'       => '<p><strong>AMD Ryzen 9 9950X</strong> membawa arsitektur <strong>Zen 5</strong> dengan 16 core / 32 thread dan boost clock hingga <strong>5.7GHz</strong> — prosesor desktop AMD paling kencang untuk workstation dan kreator.</p><h2>Keunggulan Zen 5</h2><ul><li>IPC (Instructions per Clock) tertinggi dalam sejarah AMD</li><li>L2 + L3 cache total 80MB untuk data throughput masif</li><li>Dukungan DDR5 dan PCIe 5.0 untuk bandwidth generasi terbaru</li><li>Platform AM5 yang kompatibel dengan Ryzen 7000 series</li></ul><p>Ideal untuk rendering 3D, encoding video, komputasi AI, dan workstation kreatif.</p>',
                'specifications'    => [
                    ['section' => '🔥 Prosesor', 'rows' => [
                        ['label' => 'Arsitektur', 'value' => 'AMD Zen 5'],
                        ['label' => 'Core / Thread', 'value' => '16C / 32T'],
                        ['label' => 'Base Clock', 'value' => '4.3 GHz'],
                        ['label' => 'Boost Clock', 'value' => '5.7 GHz'],
                        ['label' => 'TDP', 'value' => '170W'],
                    ]],
                    ['section' => '💾 Cache & Memory', 'rows' => [
                        ['label' => 'L2 Cache', 'value' => '16MB (1MB per core)'],
                        ['label' => 'L3 Cache', 'value' => '64MB'],
                        ['label' => 'Dukungan RAM', 'value' => 'DDR5-5600 (native)'],
                        ['label' => 'Channel RAM', 'value' => 'Dual Channel'],
                    ]],
                    ['section' => '📌 Platform', 'rows' => [
                        ['label' => 'Soket', 'value' => 'AM5 (LGA 1718)'],
                        ['label' => 'PCIe', 'value' => 'PCIe 5.0 x16 + PCIe 4.0'],
                        ['label' => 'Integrated GPU', 'value' => 'Tidak (discrete GPU required)'],
                        ['label' => 'Proses', 'value' => 'TSMC 4nm FinFET'],
                    ]],
                ],
                'warranty'     => '3 Tahun Garansi Resmi AMD',
                'tags'         => ['cpu', 'amd', 'zen5', 'workstation', 'flagship'],
                'is_featured'  => true,
                'performance_data' => [
                    'gaming' => [
                        ['game' => 'Cyberpunk 2077', 'image' => '', 'fps' => ['1080p' => 220, '1440p' => 200, '4k' => 130]],
                        ['game' => 'CS2', 'image' => '', 'fps' => ['1080p' => 580, '1440p' => 520, '4k' => 320]],
                        ['game' => 'GTA V', 'image' => '', 'fps' => ['1080p' => 310, '1440p' => 280, '4k' => 190]],
                    ],
                    'office' => [
                        ['app' => 'Microsoft Excel (pivot besar)', 'image' => '', 'level' => 'Sangat Lancar'],
                        ['app' => 'Microsoft Word', 'image' => '', 'level' => 'Sangat Lancar'],
                        ['app' => 'Google Chrome (50+ tab)', 'image' => '', 'level' => 'Sangat Lancar'],
                        ['app' => 'Zoom / Teams', 'image' => '', 'level' => 'Sangat Lancar'],
                    ],
                    'editing' => [
                        ['app' => 'Adobe Premiere Pro', 'image' => '', 'level' => 'Sangat Lancar'],
                        ['app' => 'Adobe Photoshop', 'image' => '', 'level' => 'Sangat Lancar'],
                        ['app' => 'DaVinci Resolve', 'image' => '', 'level' => 'Sangat Lancar'],
                        ['app' => 'Blender (CPU Render)', 'image' => '', 'level' => 'Sangat Lancar'],
                    ],
                ],
                'skus'         => [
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
                'description'       => '<p><strong>AMD Ryzen 7 7800X3D</strong> menggabungkan 8 core Zen 4 dengan <strong>96MB 3D V-Cache</strong> — menjadikannya raja performa gaming di semua pengujian benchmark.</p><h2>Apa itu 3D V-Cache?</h2><p>Teknologi AMD 3D V-Cache menumpuk SRAM langsung di atas die prosesor, menghasilkan cache L3 yang sangat besar (96MB total). Hasilnya: latensi cache turun drastis dan framerate gaming naik hingga 30% dibanding prosesor biasa.</p><h2>Ideal Untuk</h2><ul><li>Gaming kompetitif: CS2, Valorant, CoD MW</li><li>Gaming AAA: Cyberpunk 2077, Hogwarts Legacy, Starfield</li><li>Live streaming sambil gaming tanpa penurunan performa</li></ul>',
                'specifications'    => [
                    ['section' => '🔥 Prosesor', 'rows' => [
                        ['label' => 'Arsitektur', 'value' => 'AMD Zen 4 + 3D V-Cache'],
                        ['label' => 'Core / Thread', 'value' => '8C / 16T'],
                        ['label' => 'Base Clock', 'value' => '4.2 GHz'],
                        ['label' => 'Boost Clock', 'value' => '5.0 GHz'],
                        ['label' => 'TDP', 'value' => '120W'],
                    ]],
                    ['section' => '💾 Cache & Memory', 'rows' => [
                        ['label' => 'L2 Cache', 'value' => '8MB'],
                        ['label' => 'L3 Cache', 'value' => '96MB (3D V-Cache)'],
                        ['label' => 'Dukungan RAM', 'value' => 'DDR5-5200 (native)'],
                    ]],
                    ['section' => '📌 Platform', 'rows' => [
                        ['label' => 'Soket', 'value' => 'AM5 (LGA 1718)'],
                        ['label' => 'PCIe', 'value' => 'PCIe 5.0'],
                        ['label' => 'Proses', 'value' => 'TSMC 5nm + 6nm (cache)'],
                    ]],
                ],
                'warranty'     => '3 Tahun Garansi Resmi AMD',
                'tags'         => ['cpu', 'amd', '3d-vcache', 'gaming', 'kompetitif'],
                'is_featured'  => true,
                'performance_data' => [
                    'gaming' => [
                        ['game' => 'Cyberpunk 2077', 'image' => '', 'fps' => ['1080p' => 205, '1440p' => 188, '4k' => 120]],
                        ['game' => 'CS2', 'image' => '', 'fps' => ['1080p' => 620, '1440p' => 555, '4k' => 340]],
                        ['game' => 'GTA V', 'image' => '', 'fps' => ['1080p' => 305, '1440p' => 275, '4k' => 185]],
                        ['game' => 'Elden Ring', 'image' => '', 'fps' => ['1080p' => 265, '1440p' => 240, '4k' => 155]],
                        ['game' => 'Hogwarts Legacy', 'image' => '', 'fps' => ['1080p' => 278, '1440p' => 252, '4k' => 162]],
                    ],
                    'office' => [
                        ['app' => 'Microsoft Excel', 'image' => '', 'level' => 'Sangat Lancar'],
                        ['app' => 'Google Chrome (multi-tab)', 'image' => '', 'level' => 'Sangat Lancar'],
                        ['app' => 'Zoom / Teams', 'image' => '', 'level' => 'Sangat Lancar'],
                    ],
                    'editing' => [
                        ['app' => 'Adobe Premiere Pro', 'image' => '', 'level' => 'Sangat Lancar'],
                        ['app' => 'Adobe Photoshop', 'image' => '', 'level' => 'Sangat Lancar'],
                    ],
                ],
                'skus'         => [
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
                'description'       => '<p><strong>Intel Core i9-14900K</strong> menghadirkan arsitektur hybrid dengan <strong>8 P-Core + 16 E-Core</strong> (total 24 core / 32 thread) dan boost clock tertinggi <strong>6.0GHz</strong> tanpa membutuhkan overclock tambahan.</p><h2>Arsitektur Hybrid Intel</h2><ul><li>P-Core (Performance): untuk beban berat — gaming, rendering, enkripsi</li><li>E-Core (Efficient): untuk tugas ringan dan multitasking paralel</li><li>Intel Thread Director mengatur distribusi beban secara cerdas</li></ul><h2>Kompatibilitas</h2><p>Platform LGA1700 dengan dukungan DDR4 dan DDR5 dual channel, serta PCIe 5.0 untuk storage dan GPU terbaru.</p>',
                'specifications'    => [
                    ['section' => '🔥 Prosesor', 'rows' => [
                        ['label' => 'Arsitektur', 'value' => 'Intel Raptor Lake Refresh'],
                        ['label' => 'Core / Thread', 'value' => '24C (8P+16E) / 32T'],
                        ['label' => 'P-Core Base / Boost', 'value' => '3.2 GHz / 6.0 GHz'],
                        ['label' => 'E-Core Base / Boost', 'value' => '2.4 GHz / 4.4 GHz'],
                        ['label' => 'TDP (Base)', 'value' => '125W'],
                        ['label' => 'TDP (Turbo/PL2)', 'value' => '253W'],
                    ]],
                    ['section' => '💾 Cache & Memory', 'rows' => [
                        ['label' => 'L3 Cache', 'value' => '36MB'],
                        ['label' => 'Dukungan RAM', 'value' => 'DDR4-3200 atau DDR5-5600'],
                        ['label' => 'Channel RAM', 'value' => 'Dual Channel'],
                    ]],
                    ['section' => '📌 Platform', 'rows' => [
                        ['label' => 'Soket', 'value' => 'LGA1700'],
                        ['label' => 'PCIe', 'value' => 'PCIe 5.0 x16 + PCIe 4.0'],
                        ['label' => 'Proses', 'value' => 'Intel 7 (10nm ESF)'],
                    ]],
                ],
                'warranty'     => '3 Tahun Garansi Resmi Intel',
                'tags'         => ['cpu', 'intel', 'gaming', 'workstation'],
                'is_featured'  => true,
                'performance_data' => [
                    'gaming' => [
                        ['game' => 'Cyberpunk 2077', 'image' => '', 'fps' => ['1080p' => 195, '1440p' => 178, '4k' => 115]],
                        ['game' => 'CS2', 'image' => '', 'fps' => ['1080p' => 590, '1440p' => 530, '4k' => 325]],
                        ['game' => 'GTA V', 'image' => '', 'fps' => ['1080p' => 298, '1440p' => 268, '4k' => 178]],
                        ['game' => 'Elden Ring', 'image' => '', 'fps' => ['1080p' => 255, '1440p' => 230, '4k' => 148]],
                    ],
                    'office' => [
                        ['app' => 'Microsoft Excel (pivot besar)', 'image' => '', 'level' => 'Sangat Lancar'],
                        ['app' => 'Microsoft Word', 'image' => '', 'level' => 'Sangat Lancar'],
                        ['app' => 'Google Chrome (50+ tab)', 'image' => '', 'level' => 'Sangat Lancar'],
                        ['app' => 'Zoom / Teams', 'image' => '', 'level' => 'Sangat Lancar'],
                    ],
                    'editing' => [
                        ['app' => 'Adobe Premiere Pro', 'image' => '', 'level' => 'Sangat Lancar'],
                        ['app' => 'Adobe Photoshop', 'image' => '', 'level' => 'Sangat Lancar'],
                        ['app' => 'DaVinci Resolve', 'image' => '', 'level' => 'Sangat Lancar'],
                    ],
                ],
                'skus'         => [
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
                'description'       => '<p><strong>Intel Core i5-13400F</strong> adalah prosesor <strong>Raptor Lake</strong> 10 core (6P + 4E) / 16 thread dengan boost clock 4.6GHz — pilihan paling value untuk gaming 1080p.</p><h2>Mengapa i5-13400F?</h2><ul><li>Tanpa integrated graphics sehingga harga lebih terjangkau</li><li>TDP hanya 65W — cocok untuk casing compact dengan airflow minimal</li><li>Performa gaming yang kompetitif di semua game 1080p</li><li>Kompatibel dengan motherboard B660/B760 yang terjangkau</li></ul><p>Pasangkan dengan GPU dedicated seperti RTX 4060 atau RX 7600 untuk build gaming 1080p terbaik.</p>',
                'specifications'    => [
                    ['section' => '🔥 Prosesor', 'rows' => [
                        ['label' => 'Arsitektur', 'value' => 'Intel Raptor Lake'],
                        ['label' => 'Core / Thread', 'value' => '10C (6P+4E) / 16T'],
                        ['label' => 'P-Core Boost', 'value' => '4.6 GHz'],
                        ['label' => 'E-Core Boost', 'value' => '3.3 GHz'],
                        ['label' => 'TDP', 'value' => '65W'],
                    ]],
                    ['section' => '💾 Cache & Memory', 'rows' => [
                        ['label' => 'L3 Cache', 'value' => '20MB'],
                        ['label' => 'Dukungan RAM', 'value' => 'DDR4-3200 atau DDR5-4800'],
                    ]],
                    ['section' => '📌 Platform', 'rows' => [
                        ['label' => 'Soket', 'value' => 'LGA1700'],
                        ['label' => 'Integrated GPU', 'value' => 'Tidak ada (F series)'],
                        ['label' => 'Proses', 'value' => 'Intel 7 (10nm)'],
                    ]],
                ],
                'warranty'     => '3 Tahun Garansi Resmi Intel',
                'tags'         => ['cpu', 'intel', 'budget', 'gaming'],
                'is_featured'  => false,
                'performance_data' => [
                    'gaming' => [
                        ['game' => 'Cyberpunk 2077', 'image' => '', 'fps' => ['1080p' => 155, '1440p' => 140, '4k' => 88]],
                        ['game' => 'CS2', 'image' => '', 'fps' => ['1080p' => 420, '1440p' => 375, '4k' => 230]],
                        ['game' => 'GTA V', 'image' => '', 'fps' => ['1080p' => 245, '1440p' => 215, '4k' => 135]],
                        ['game' => 'Valorant', 'image' => '', 'fps' => ['1080p' => 350, '1440p' => 295, '4k' => 175]],
                    ],
                    'office' => [
                        ['app' => 'Microsoft Excel', 'image' => '', 'level' => 'Sangat Lancar'],
                        ['app' => 'Microsoft Word', 'image' => '', 'level' => 'Sangat Lancar'],
                        ['app' => 'Google Chrome', 'image' => '', 'level' => 'Sangat Lancar'],
                        ['app' => 'Zoom / Teams', 'image' => '', 'level' => 'Sangat Lancar'],
                    ],
                    'editing' => [
                        ['app' => 'Adobe Premiere Pro', 'image' => '', 'level' => 'Lancar'],
                        ['app' => 'Adobe Photoshop', 'image' => '', 'level' => 'Sangat Lancar'],
                    ],
                ],
                'skus'         => [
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
                'description'       => '<p><strong>G.Skill Trident Z5 RGB</strong> hadir dengan desain heatspreader aluminium CNC premium dan pencahayaan RGB yang dapat dikustomisasi via iCUE, ASUS Aura, dan MSI Mystic Light.</p><h2>Keunggulan DDR5</h2><ul><li>Bandwidth 2× DDR4 untuk transfer data masif</li><li>Error correction on-die (ECC opsional) untuk stabilitas</li><li>Overclocking XMP 3.0 / EXPO profile siap pakai</li></ul><p>Tersedia dalam kit 32GB (2×16GB) dan 64GB (2×32GB) dengan speed DDR5-6000.</p>',
                'specifications'    => [
                    ['section' => '💾 Spesifikasi RAM', 'rows' => [
                        ['label' => 'Tipe', 'value' => 'DDR5 SDRAM'],
                        ['label' => 'Kapasitas Kit', 'value' => '32GB / 64GB (tersedia)'],
                        ['label' => 'Speed', 'value' => 'DDR5-6000 (PC5-48000)'],
                        ['label' => 'Latency', 'value' => 'CL30-40-40-96'],
                        ['label' => 'Tegangan', 'value' => '1.35V'],
                    ]],
                    ['section' => '📌 Kompatibilitas', 'rows' => [
                        ['label' => 'Platform', 'value' => 'Intel LGA1700 (DDR5), AMD AM5'],
                        ['label' => 'XMP / EXPO', 'value' => 'XMP 3.0 & AMD EXPO'],
                        ['label' => 'Form Factor', 'value' => 'DIMM (Desktop)'],
                        ['label' => 'Tinggi Modul', 'value' => '44mm (dengan heatspreader)'],
                    ]],
                ],
                'warranty'     => '2 Tahun Garansi Resmi G.Skill',
                'tags'         => ['ram', 'ddr5', 'rgb', 'overclocking'],
                'is_featured'  => true,
                'skus'         => [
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
                'description'       => '<p><strong>Kingston FURY Beast DDR4</strong> menawarkan performa gaming solid dengan heatspreader low-profile untuk kompatibilitas CPU cooler terbaik — termasuk cooler besar seperti Noctua NH-D15.</p><h2>Kenapa FURY Beast?</h2><ul><li>Intel XMP 2.0 untuk overclocking mudah tanpa masuk BIOS manual</li><li>Desain tanpa RGB untuk tampilan clean dan fokus performa</li><li>Heatspreader low-profile: tinggi hanya 31.25mm</li></ul><p>Tersedia dalam pilihan 8GB dan 16GB per modul.</p>',
                'specifications'    => [
                    ['section' => '💾 Spesifikasi RAM', 'rows' => [
                        ['label' => 'Tipe', 'value' => 'DDR4 SDRAM'],
                        ['label' => 'Speed', 'value' => 'DDR4-3200 (PC4-25600)'],
                        ['label' => 'Latency', 'value' => 'CL16'],
                        ['label' => 'Tegangan', 'value' => '1.35V'],
                    ]],
                    ['section' => '📌 Kompatibilitas', 'rows' => [
                        ['label' => 'Platform', 'value' => 'Intel LGA1200/1700 (DDR4), AMD AM4'],
                        ['label' => 'XMP', 'value' => 'Intel XMP 2.0'],
                        ['label' => 'Form Factor', 'value' => 'DIMM (Desktop)'],
                        ['label' => 'Tinggi Modul', 'value' => '31.25mm (low-profile)'],
                    ]],
                ],
                'warranty'     => '2 Tahun Garansi Resmi Kingston',
                'tags'         => ['ram', 'ddr4', 'budget', 'gaming'],
                'is_featured'  => false,
                'skus'         => [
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
                'description'       => '<p><strong>Samsung 990 Pro</strong> hadir dengan controller Samsung Elpis generasi terbaru dan NAND V7 (176-layer). Kecepatan sequential read <strong>7450 MB/s</strong> dan write <strong>6900 MB/s</strong> — salah satu SSD PCIe 4.0 tercepat di dunia.</p><h2>Fitur Unggulan</h2><ul><li>Samsung Magician: monitoring suhu, health, dan optimasi performa</li><li>Enkripsi AES 256-bit hardware untuk keamanan data</li><li>Thermal throttling cerdas untuk performa konsisten dalam jangka panjang</li></ul><p>Tersedia dalam 1TB dan 2TB dengan garansi Samsung 5 tahun.</p>',
                'specifications'    => [
                    ['section' => '⚡ Performa', 'rows' => [
                        ['label' => 'Sequential Read', 'value' => '7.450 MB/s'],
                        ['label' => 'Sequential Write', 'value' => '6.900 MB/s'],
                        ['label' => 'Random Read (4K)', 'value' => '1.600.000 IOPS'],
                        ['label' => 'Random Write (4K)', 'value' => '1.550.000 IOPS'],
                    ]],
                    ['section' => '📌 Spesifikasi', 'rows' => [
                        ['label' => 'Interface', 'value' => 'PCIe 4.0 x4, NVMe 2.0'],
                        ['label' => 'Form Factor', 'value' => 'M.2 2280'],
                        ['label' => 'Controller', 'value' => 'Samsung Elpis'],
                        ['label' => 'NAND', 'value' => 'Samsung V-NAND 7 (176L)'],
                        ['label' => 'TBW (1TB)', 'value' => '600 TBW'],
                        ['label' => 'TBW (2TB)', 'value' => '1.200 TBW'],
                    ]],
                ],
                'warranty'     => '5 Tahun Garansi Resmi Samsung',
                'tags'         => ['ssd', 'samsung', 'nvme', 'pcie4', 'storage'],
                'is_featured'  => true,
                'skus'         => [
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
                'description'       => '<p><strong>Kingston NV3</strong> adalah SSD NVMe PCIe 4.0 yang menawarkan kecepatan baca hingga <strong>6.000 MB/s</strong> dengan harga yang sangat kompetitif. Pilihan upgrade terbaik untuk laptop atau PC desktop.</p><h2>Ideal Untuk</h2><ul><li>Upgrade dari HDD ke SSD untuk performa lebih responsif</li><li>Storage sekunder untuk game dan media</li><li>Laptop upgrade dengan slot M.2 2280</li></ul><p>Tersedia dalam pilihan 512GB dan 1TB.</p>',
                'specifications'    => [
                    ['section' => '⚡ Performa', 'rows' => [
                        ['label' => 'Sequential Read', 'value' => '6.000 MB/s'],
                        ['label' => 'Sequential Write (1TB)', 'value' => '5.000 MB/s'],
                    ]],
                    ['section' => '📌 Spesifikasi', 'rows' => [
                        ['label' => 'Interface', 'value' => 'PCIe 4.0 x4, NVMe'],
                        ['label' => 'Form Factor', 'value' => 'M.2 2280'],
                        ['label' => 'NAND', 'value' => '3D TLC NAND'],
                        ['label' => 'TBW (512GB)', 'value' => '200 TBW'],
                        ['label' => 'TBW (1TB)', 'value' => '400 TBW'],
                    ]],
                ],
                'warranty'     => '3 Tahun Garansi Resmi Kingston',
                'tags'         => ['ssd', 'kingston', 'budget', 'nvme', 'storage'],
                'is_featured'  => false,
                'skus'         => [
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
                'description'       => '<p><strong>ASUS ROG STRIX X670E-E Gaming WiFi</strong> adalah motherboard AM5 ATX kelas tertinggi dengan chipset AMD X670E — pilihan para enthusiast untuk memaksimalkan Ryzen 7000 series.</p><h2>Fitur Unggulan</h2><ul><li>20+2 power stages untuk overclocking CPU yang stabil</li><li>4× M.2 PCIe 5.0 untuk storage kecepatan tertinggi</li><li>WiFi 6E (2.4/5/6GHz) + Bluetooth 5.3</li><li>2.5G LAN untuk jaringan kabel ultra-cepat</li><li>DDR5 hingga 6400MHz+ OC</li></ul><p>Kompatibel dengan semua prosesor socket AM5 (Ryzen 7000, 8000, 9000 series).</p>',
                'specifications'    => [
                    ['section' => '📌 Spesifikasi Utama', 'rows' => [
                        ['label' => 'Soket', 'value' => 'AMD AM5 (LGA 1718)'],
                        ['label' => 'Chipset', 'value' => 'AMD X670E'],
                        ['label' => 'Form Factor', 'value' => 'ATX (30.5 × 24.4 cm)'],
                        ['label' => 'Dukungan RAM', 'value' => 'DDR5 4× DIMM, maks 192GB'],
                        ['label' => 'RAM Speed (OC)', 'value' => 'Hingga DDR5-6400+'],
                        ['label' => 'VRM', 'value' => '20+2 Power Stages'],
                    ]],
                    ['section' => '🔌 Konektivitas', 'rows' => [
                        ['label' => 'M.2 Slot', 'value' => '4× M.2 (PCIe 5.0 + PCIe 4.0)'],
                        ['label' => 'PCIe x16', 'value' => '2× PCIe 5.0 x16'],
                        ['label' => 'USB Rear', 'value' => 'USB 3.2 Gen2×2 (20Gbps), USB-C'],
                        ['label' => 'LAN', 'value' => '2.5G Intel LAN'],
                        ['label' => 'WiFi', 'value' => 'WiFi 6E (802.11ax) + BT 5.3'],
                        ['label' => 'Audio', 'value' => 'ROG SupremeFX 7.1 HD Audio'],
                    ]],
                ],
                'warranty'     => '3 Tahun Garansi Resmi ASUS',
                'tags'         => ['mobo', 'asus', 'rog', 'am5', 'x670'],
                'is_featured'  => true,
                'skus'         => [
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
                'description'       => '<p><strong>ASUS Prime B760M-K D4</strong> adalah motherboard mATX LGA1700 dengan chipset Intel B760 yang mendukung DDR4 — solusi terjangkau untuk build gaming atau kantor compact.</p><h2>Kenapa B760M-K?</h2><ul><li>Mendukung Intel Core Gen 12 dan Gen 13 (Alder Lake + Raptor Lake)</li><li>2× M.2 slot untuk storage NVMe kecepatan tinggi</li><li>Pre-mounted I/O shield untuk kemudahan perakitan</li><li>USB 3.2 Gen 1 untuk transfer data cepat</li></ul><p>Pilihan paling cost-effective untuk build berbasis Core i5-13400F atau i3-13100F.</p>',
                'specifications'    => [
                    ['section' => '📌 Spesifikasi Utama', 'rows' => [
                        ['label' => 'Soket', 'value' => 'Intel LGA1700'],
                        ['label' => 'Chipset', 'value' => 'Intel B760'],
                        ['label' => 'Form Factor', 'value' => 'mATX (24.4 × 24.4 cm)'],
                        ['label' => 'Dukungan RAM', 'value' => 'DDR4, 2× DIMM, maks 64GB'],
                        ['label' => 'RAM Speed', 'value' => 'DDR4-3200 (native), OC hingga 4800'],
                    ]],
                    ['section' => '🔌 Konektivitas', 'rows' => [
                        ['label' => 'M.2 Slot', 'value' => '2× M.2 (PCIe 4.0 + PCIe 3.0)'],
                        ['label' => 'SATA', 'value' => '4× SATA 6Gbps'],
                        ['label' => 'USB Rear', 'value' => 'USB 3.2 Gen 1, USB 2.0'],
                        ['label' => 'LAN', 'value' => '1G Realtek LAN'],
                        ['label' => 'Audio', 'value' => 'Realtek ALC897 HD Audio'],
                    ]],
                ],
                'warranty'     => '3 Tahun Garansi Resmi ASUS',
                'tags'         => ['mobo', 'asus', 'lga1700', 'budget', 'matx'],
                'is_featured'  => false,
                'skus'         => [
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
                'description'       => '<p><strong>Corsair RM850x</strong> menggunakan komponen premium grade 105°C dengan sertifikasi <strong>80 PLUS Gold</strong>. Fully modular dengan kabel flat untuk manajemen kabel yang rapi dan airflow lebih baik.</p><h2>Fitur Unggulan</h2><ul><li>Zero RPM fan mode: fanless saat beban &lt; 40% untuk operasi yang senyap</li><li>Single +12V rail untuk kompatibilitas maksimal dengan GPU high-end</li><li>Fully modular: pasang hanya kabel yang dibutuhkan</li><li>Garansi 10 tahun — salah satu terlama di industri</li></ul><p>Tersedia dalam 650W dan 850W untuk berbagai konfigurasi build.</p>',
                'specifications'    => [
                    ['section' => '⚡ Daya & Efisiensi', 'rows' => [
                        ['label' => 'Sertifikasi', 'value' => '80 PLUS Gold'],
                        ['label' => 'Efisiensi Tipikal', 'value' => '90% pada beban 50%'],
                        ['label' => 'Modularity', 'value' => 'Fully Modular'],
                        ['label' => 'Rail +12V', 'value' => 'Single Rail'],
                    ]],
                    ['section' => '📌 Spesifikasi', 'rows' => [
                        ['label' => 'Form Factor', 'value' => 'ATX (150 × 160 × 86mm)'],
                        ['label' => 'Fan', 'value' => '135mm rifle bearing (Zero RPM mode)'],
                        ['label' => 'Konektor PCIe', 'value' => '4× PCIe 8-pin (2× per kabel)'],
                        ['label' => 'Proteksi', 'value' => 'OVP, OCP, SCP, OTP, OPP'],
                        ['label' => 'Garansi', 'value' => '10 Tahun'],
                    ]],
                ],
                'warranty'     => '10 Tahun Garansi Resmi Corsair',
                'tags'         => ['psu', 'corsair', '80plus-gold', 'modular'],
                'is_featured'  => false,
                'skus'         => [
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
                'description'       => '<p><strong>Seasonic Focus GX-650</strong> menghadirkan kualitas premium khas Seasonic dengan sertifikasi <strong>80 PLUS Gold</strong> dan garansi 10 tahun yang luar biasa.</p><h2>Mengapa Seasonic?</h2><ul><li>Seasonic adalah OEM (pembuat asli) PSU untuk banyak brand lain — kualitas sudah teruji</li><li>Fanless mode hingga 30% beban untuk operasi senyap sempurna</li><li>Komponen kelas industri dengan toleransi suhu tinggi</li><li>Fully modular dengan kabel ribbon untuk kemudahan routing</li></ul>',
                'specifications'    => [
                    ['section' => '⚡ Daya & Efisiensi', 'rows' => [
                        ['label' => 'Kapasitas', 'value' => '650W'],
                        ['label' => 'Sertifikasi', 'value' => '80 PLUS Gold'],
                        ['label' => 'Modularity', 'value' => 'Fully Modular'],
                        ['label' => 'Fanless Mode', 'value' => 'Ya, hingga 30% beban'],
                    ]],
                    ['section' => '📌 Spesifikasi', 'rows' => [
                        ['label' => 'Form Factor', 'value' => 'ATX (150 × 150 × 86mm)'],
                        ['label' => 'Fan', 'value' => '120mm Fluid Dynamic Bearing'],
                        ['label' => 'Proteksi', 'value' => 'OVP, OCP, SCP, OTP, UVP'],
                        ['label' => 'Garansi', 'value' => '10 Tahun'],
                    ]],
                ],
                'warranty'     => '10 Tahun Garansi Resmi Seasonic',
                'tags'         => ['psu', 'seasonic', '80plus-gold', 'modular'],
                'is_featured'  => false,
                'skus'         => [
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
                'description'       => '<p><strong>Lian Li O11 Dynamic EVO</strong> adalah evolusi dari casing legendaris O11D dengan panel kaca tempered dual-side dan fleksibilitas konfigurasi pendinginan terluas di kelasnya.</p><h2>Konfigurasi Pendinginan</h2><ul><li>Radiator 360mm di sisi top, bottom, dan side — maksimum 3× 360mm AIO</li><li>Mendukung hingga 7 fan 120mm atau 3 fan 140mm</li><li>Duct udara bawaan untuk aliran udara terarah</li></ul><h2>Build Quality</h2><p>Konstruksi aluminium + kaca tempered 4mm dengan kaki rubber anti-slip. Tersedia warna Hitam dan Putih.</p>',
                'specifications'    => [
                    ['section' => '📦 Dimensi & Kompatibilitas', 'rows' => [
                        ['label' => 'Form Factor', 'value' => 'Mid Tower'],
                        ['label' => 'Kompatibilitas Mobo', 'value' => 'E-ATX, ATX, mATX, Mini-ITX'],
                        ['label' => 'Max GPU Length', 'value' => '420mm'],
                        ['label' => 'Max CPU Cooler Height', 'value' => '167mm'],
                        ['label' => 'Max PSU Length', 'value' => '220mm'],
                    ]],
                    ['section' => '❄️ Pendinginan', 'rows' => [
                        ['label' => 'Max Radiator', 'value' => '360mm top, 360mm side, 360mm bottom'],
                        ['label' => 'Fan Slot', 'value' => '7× 120mm / 3× 140mm'],
                        ['label' => 'Panel', 'value' => 'Tempered Glass (side + front)'],
                    ]],
                    ['section' => '📌 Material & Lainnya', 'rows' => [
                        ['label' => 'Material', 'value' => 'Aluminium + Tempered Glass 4mm'],
                        ['label' => 'Drive Bay', 'value' => '2× 3.5" HDD, 4× 2.5" SSD'],
                        ['label' => 'Front I/O', 'value' => 'USB 3.0 ×2, USB-C 3.1, Audio'],
                    ]],
                ],
                'warranty'     => '2 Tahun Garansi Resmi Lian Li',
                'tags'         => ['case', 'lian-li', 'mid-tower', 'tempered-glass'],
                'is_featured'  => false,
                'skus'         => [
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
                'description'       => '<p><strong>NZXT H7 Flow</strong> mengutamakan aliran udara dengan panel depan dan atas <strong>full-mesh</strong> untuk intake udara dingin yang maksimal — suhu komponen lebih rendah, performa lebih konsisten.</p><h2>Desain &amp; Build</h2><ul><li>Panel mesh depan: resistansi udara minimum untuk airflow optimal</li><li>PSU shroud bawaan untuk manajemen kabel yang bersih</li><li>Bracket GPU vertikal opsional (terjual terpisah)</li><li>Finishing matte elegan dengan trim putih atau hitam</li></ul>',
                'specifications'    => [
                    ['section' => '📦 Dimensi & Kompatibilitas', 'rows' => [
                        ['label' => 'Form Factor', 'value' => 'Mid Tower'],
                        ['label' => 'Kompatibilitas Mobo', 'value' => 'ATX, mATX, Mini-ITX'],
                        ['label' => 'Max GPU Length', 'value' => '400mm'],
                        ['label' => 'Max CPU Cooler Height', 'value' => '185mm'],
                    ]],
                    ['section' => '❄️ Pendinginan', 'rows' => [
                        ['label' => 'Max Radiator', 'value' => '360mm top, 280mm front, 120mm rear'],
                        ['label' => 'Fan Slot', 'value' => '7× fan (berbagai ukuran)'],
                        ['label' => 'Panel', 'value' => 'Tempered Glass (side) + Mesh (front/top)'],
                    ]],
                    ['section' => '📌 Lainnya', 'rows' => [
                        ['label' => 'Drive Bay', 'value' => '2× 3.5" HDD, 3× 2.5" SSD'],
                        ['label' => 'Front I/O', 'value' => 'USB 3.2 Gen 2 ×2, USB-C, Audio'],
                    ]],
                ],
                'warranty'     => '2 Tahun Garansi Resmi NZXT',
                'tags'         => ['case', 'nzxt', 'airflow', 'mid-tower'],
                'is_featured'  => false,
                'skus'         => [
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
                'description'       => '<p><strong>ASUS ROG Ryujin III 360 ARGB</strong> adalah AIO liquid cooler premium dengan radiator 360mm, tiga fan ROG 120mm ARGB, dan pompa dengan <strong>display OLED</strong> yang dapat dikustomisasi.</p><h2>Fitur Unggulan</h2><ul><li>Display OLED 1.77" pada pump head — tampilkan suhu, animasi, atau GIF</li><li>Tiga fan ROG ARGB 120mm dengan static pressure tinggi</li><li>Kompatibel AM5, LGA1700, AM4 tanpa bracket tambahan</li><li>Software ROG Armoury Crate untuk kontrol lengkap</li></ul>',
                'specifications'    => [
                    ['section' => '❄️ Spesifikasi AIO', 'rows' => [
                        ['label' => 'Radiator', 'value' => '360mm (400 × 120 × 27mm)'],
                        ['label' => 'Fan', 'value' => '3× ROG 120mm ARGB PWM'],
                        ['label' => 'Fan Speed', 'value' => '300–2400 RPM'],
                        ['label' => 'Pump Speed', 'value' => '800–3600 RPM'],
                        ['label' => 'Display', 'value' => 'OLED 1.77" pada pump head'],
                    ]],
                    ['section' => '📌 Kompatibilitas', 'rows' => [
                        ['label' => 'Soket Intel', 'value' => 'LGA1700, LGA1200, LGA115x'],
                        ['label' => 'Soket AMD', 'value' => 'AM5, AM4'],
                        ['label' => 'Koneksi', 'value' => 'USB 2.0 (pump), 3-pin ARGB, 4-pin PWM'],
                    ]],
                ],
                'warranty'     => '3 Tahun Garansi Resmi ASUS',
                'tags'         => ['cooling', 'aio', 'asus', 'rog', 'argb'],
                'is_featured'  => false,
                'skus'         => [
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
                'description'       => '<p><strong>Noctua NH-D15</strong> adalah air cooler dual-tower paling legendaris yang pernah ada — mendinginkan CPU high-TDP hingga 250W+ dengan suara operasi yang sangat senyap.</p><h2>Mengapa NH-D15?</h2><ul><li>Dua fan NF-A15 140mm PWM: airflow tinggi, noise rendah (24.6 dBA)</li><li>Enam heatpipe tembaga langsung menyentuh heat spreader CPU</li><li>SecuFirm2+ bracket untuk pemasangan aman di semua soket modern</li><li>Tersedia bracket AM5 dan LGA1700 dalam paket</li></ul><p>Performa setara atau mengalahkan banyak AIO 240mm dengan keandalan air cooler yang terbukti.</p>',
                'specifications'    => [
                    ['section' => '❄️ Spesifikasi Cooler', 'rows' => [
                        ['label' => 'Tipe', 'value' => 'Dual Tower Air Cooler'],
                        ['label' => 'Fan', 'value' => '2× NF-A15 140mm PWM'],
                        ['label' => 'Fan Speed', 'value' => '300–1500 RPM (PWM)'],
                        ['label' => 'Noise Level', 'value' => '24.6 dBA (maks)'],
                        ['label' => 'Heatpipe', 'value' => '6× tembaga 6mm'],
                        ['label' => 'TDP Rating', 'value' => '250W+ (tergantung sistem)'],
                    ]],
                    ['section' => '📌 Kompatibilitas', 'rows' => [
                        ['label' => 'Soket Intel', 'value' => 'LGA1700, LGA1200, LGA115x, LGA2011/66'],
                        ['label' => 'Soket AMD', 'value' => 'AM5, AM4'],
                        ['label' => 'Tinggi', 'value' => '165mm'],
                        ['label' => 'Berat (dengan fan)', 'value' => '1320g'],
                    ]],
                ],
                'warranty'     => '6 Tahun Garansi Resmi Noctua',
                'tags'         => ['cooling', 'air-cooler', 'noctua', 'senyap'],
                'is_featured'  => false,
                'skus'         => [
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
                'description'       => '<p><strong>Gaming Point Ultra</strong> adalah puncak performa PC gaming siap pakai dari Jaya PC — ditenagai <strong>RTX 4090 24GB</strong> dan <strong>Ryzen 9 9950X</strong> untuk pengalaman gaming 4K yang tak tertandingi.</p><h2>Spesifikasi Lengkap</h2><ul><li>GPU: NVIDIA GeForce RTX 4090 24GB GDDR6X</li><li>CPU: AMD Ryzen 9 9950X (16C/32T, 5.7GHz)</li><li>RAM: 64GB G.Skill Trident Z5 DDR5-6000</li><li>Storage: 2TB Samsung 990 Pro NVMe PCIe 4.0</li><li>PSU: 1000W 80+ Platinum</li><li>Casing: Lian Li O11 Dynamic EVO</li></ul><h2>Layanan Jaya PC</h2><p>Semua unit dirakit, dites burn-in 24 jam, dan dilengkapi garansi komponen penuh sebelum dikirim ke tangan kamu.</p>',
                'specifications'    => [
                    ['section' => '🖥️ Komponen Utama', 'rows' => [
                        ['label' => 'GPU', 'value' => 'NVIDIA GeForce RTX 4090 24GB GDDR6X'],
                        ['label' => 'CPU', 'value' => 'AMD Ryzen 9 9950X (16C/32T, 5.7GHz)'],
                        ['label' => 'Motherboard', 'value' => 'ASUS ROG STRIX X670E-E WiFi'],
                        ['label' => 'RAM', 'value' => '64GB G.Skill Trident Z5 DDR5-6000'],
                        ['label' => 'Storage', 'value' => '2TB Samsung 990 Pro NVMe PCIe 4.0'],
                        ['label' => 'Cooling', 'value' => 'ASUS ROG Ryujin III 360mm AIO'],
                        ['label' => 'PSU', 'value' => '1000W 80+ Platinum Fully Modular'],
                        ['label' => 'Casing', 'value' => 'Lian Li O11 Dynamic EVO'],
                    ]],
                    ['section' => '📌 Target Penggunaan', 'rows' => [
                        ['label' => 'Gaming', 'value' => '4K Ultra + Ray Tracing di semua game AAA'],
                        ['label' => 'Rendering', 'value' => '3D rendering & VFX workstation-class'],
                        ['label' => 'Streaming', 'value' => '4K60 live streaming tanpa penurunan FPS'],
                        ['label' => 'AI', 'value' => 'AI inference & local LLM (24GB VRAM)'],
                    ]],
                    ['section' => '🛡️ Garansi', 'rows' => [
                        ['label' => 'Garansi Unit', 'value' => '1 Tahun oleh Jaya PC'],
                        ['label' => 'Garansi Komponen', 'value' => 'Sesuai garansi masing-masing brand'],
                        ['label' => 'Burn-in Test', 'value' => '24 jam sebelum pengiriman'],
                    ]],
                ],
                'warranty'     => '1 Tahun Garansi Unit + 3 Tahun Komponen',
                'tags'         => ['pre-built', 'gaming', 'flagship', '4k', 'siap-pakai'],
                'is_featured'  => true,
                'performance_data' => [
                    'gaming' => [
                        ['game' => 'Cyberpunk 2077', 'image' => '', 'fps' => ['1080p' => 295, '1440p' => 215, '4k' => 100]],
                        ['game' => 'Hogwarts Legacy', 'image' => '', 'fps' => ['1080p' => 345, '1440p' => 255, '4k' => 115]],
                        ['game' => 'GTA V', 'image' => '', 'fps' => ['1080p' => 385, '1440p' => 295, '4k' => 190]],
                        ['game' => 'CS2', 'image' => '', 'fps' => ['1080p' => 690, '1440p' => 530, '4k' => 300]],
                        ['game' => 'Elden Ring', 'image' => '', 'fps' => ['1080p' => 325, '1440p' => 245, '4k' => 125]],
                    ],
                    'office' => [
                        ['app' => 'Microsoft Excel (pivot besar)', 'image' => '', 'level' => 'Sangat Lancar'],
                        ['app' => 'Google Chrome (50+ tab)', 'image' => '', 'level' => 'Sangat Lancar'],
                        ['app' => 'Zoom / Teams', 'image' => '', 'level' => 'Sangat Lancar'],
                    ],
                    'editing' => [
                        ['app' => 'Adobe Premiere Pro (4K)', 'image' => '', 'level' => 'Sangat Lancar'],
                        ['app' => 'DaVinci Resolve', 'image' => '', 'level' => 'Sangat Lancar'],
                        ['app' => 'Blender (GPU Render)', 'image' => '', 'level' => 'Sangat Lancar'],
                        ['app' => 'Adobe Photoshop', 'image' => '', 'level' => 'Sangat Lancar'],
                    ],
                ],
                'skus'         => [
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
                'description'       => '<p><strong>Gaming Point Pro</strong> adalah pilihan PC gaming high-performance yang menyeimbangkan harga dan performa — ditenagai <strong>RTX 4070 Ti Super</strong> dan <strong>Ryzen 7 7800X3D</strong>.</p><h2>Spesifikasi</h2><ul><li>GPU: NVIDIA GeForce RTX 4070 Ti Super 16GB GDDR6X</li><li>CPU: AMD Ryzen 7 7800X3D (8C/16T, 5.0GHz, 3D V-Cache)</li><li>RAM: 32GB DDR5-5600</li><li>Storage: 1TB NVMe SSD PCIe 4.0</li><li>PSU: 850W 80+ Gold</li></ul><h2>Performa</h2><p>Mampu menjalankan semua game AAA di 1440p Ultra atau 4K High dengan framerate konsisten di atas 60fps.</p>',
                'specifications'    => [
                    ['section' => '🖥️ Komponen Utama', 'rows' => [
                        ['label' => 'GPU', 'value' => 'NVIDIA RTX 4070 Ti Super 16GB GDDR6X'],
                        ['label' => 'CPU', 'value' => 'AMD Ryzen 7 7800X3D (8C/16T, 5.0GHz)'],
                        ['label' => 'RAM', 'value' => '32GB DDR5-5600 (2×16GB)'],
                        ['label' => 'Storage', 'value' => '1TB NVMe SSD PCIe 4.0'],
                        ['label' => 'PSU', 'value' => '850W 80+ Gold Modular'],
                    ]],
                    ['section' => '🎮 Target Gaming', 'rows' => [
                        ['label' => '1440p Ultra', 'value' => '100+ FPS rata-rata di game AAA'],
                        ['label' => '4K High', 'value' => '60+ FPS dengan DLSS 3 aktif'],
                        ['label' => 'Kompetitif', 'value' => '240+ FPS di game esports (1080p)'],
                    ]],
                ],
                'warranty'     => '1 Tahun Garansi Unit + 3 Tahun Komponen',
                'tags'         => ['pre-built', 'gaming', '1440p', 'siap-pakai'],
                'is_featured'  => true,
                'performance_data' => [
                    'gaming' => [
                        ['game' => 'Cyberpunk 2077', 'image' => '', 'fps' => ['1080p' => 238, '1440p' => 162, '4k' => 72]],
                        ['game' => 'Hogwarts Legacy', 'image' => '', 'fps' => ['1080p' => 278, '1440p' => 188, '4k' => 84]],
                        ['game' => 'GTA V', 'image' => '', 'fps' => ['1080p' => 315, '1440p' => 228, '4k' => 135]],
                        ['game' => 'CS2', 'image' => '', 'fps' => ['1080p' => 540, '1440p' => 385, '4k' => 205]],
                        ['game' => 'Elden Ring', 'image' => '', 'fps' => ['1080p' => 270, '1440p' => 192, '4k' => 93]],
                    ],
                    'office' => [
                        ['app' => 'Microsoft Excel', 'image' => '', 'level' => 'Sangat Lancar'],
                        ['app' => 'Zoom / Teams', 'image' => '', 'level' => 'Sangat Lancar'],
                    ],
                    'editing' => [
                        ['app' => 'Adobe Premiere Pro', 'image' => '', 'level' => 'Sangat Lancar'],
                        ['app' => 'Adobe Photoshop', 'image' => '', 'level' => 'Sangat Lancar'],
                        ['app' => 'DaVinci Resolve', 'image' => '', 'level' => 'Sangat Lancar'],
                    ],
                ],
                'skus'         => [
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
                'description'       => '<p><strong>PC Office Starter</strong> adalah solusi PC kantor lengkap yang siap digunakan — cocok untuk administrasi, laporan, browsing, dan video call.</p><h2>Spesifikasi</h2><ul><li>CPU: Intel Core i5-12400 (6 core, 4.4GHz boost)</li><li>RAM: 16GB DDR4-3200</li><li>Storage: 512GB NVMe SSD</li><li>Casing: mATX compact dengan PSU 550W</li></ul><h2>Siap Kerja</h2><p>Unit sudah terinstal Windows 11 Pro, diuji, dan siap digunakan di hari yang sama setelah diterima.</p>',
                'specifications'    => [
                    ['section' => '🖥️ Komponen', 'rows' => [
                        ['label' => 'CPU', 'value' => 'Intel Core i5-12400 (6C/12T, 4.4GHz)'],
                        ['label' => 'RAM', 'value' => '16GB DDR4-3200'],
                        ['label' => 'Storage', 'value' => '512GB NVMe SSD'],
                        ['label' => 'PSU', 'value' => '550W 80+ Bronze'],
                        ['label' => 'OS', 'value' => 'Windows 11 Pro (terinstal)'],
                    ]],
                    ['section' => '📌 Kapabilitas', 'rows' => [
                        ['label' => 'Office', 'value' => 'Microsoft Office, Google Workspace'],
                        ['label' => 'Browser', 'value' => 'Chrome, Edge — multitab lancar'],
                        ['label' => 'Video Call', 'value' => 'Zoom, Teams, Meet tanpa lag'],
                        ['label' => 'Desain Ringan', 'value' => 'Canva, CorelDRAW basic'],
                    ]],
                ],
                'warranty'     => '1 Tahun Garansi Unit',
                'tags'         => ['pre-built', 'office', 'budget', 'siap-pakai'],
                'is_featured'  => false,
                'performance_data' => [
                    'gaming' => [],
                    'office' => [
                        ['app' => 'Microsoft Word', 'image' => '', 'level' => 'Sangat Lancar'],
                        ['app' => 'Microsoft Excel', 'image' => '', 'level' => 'Sangat Lancar'],
                        ['app' => 'Google Chrome', 'image' => '', 'level' => 'Sangat Lancar'],
                        ['app' => 'Zoom / Teams', 'image' => '', 'level' => 'Sangat Lancar'],
                    ],
                    'editing' => [
                        ['app' => 'Adobe Photoshop', 'image' => '', 'level' => 'Lancar'],
                        ['app' => 'Canva Desktop', 'image' => '', 'level' => 'Sangat Lancar'],
                    ],
                ],
                'skus'         => [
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
                'description'       => '<p><strong>PC All-in-One 24 Inch</strong> hadir dengan layar IPS 24 inci FHD (1920×1080) dan <strong>Ryzen 5 5600G</strong> ber-GPU terintegrasi Radeon Vega 7 — solusi workspace modern tanpa kabel berantakan.</p><h2>Spesifikasi</h2><ul><li>Layar: 24" IPS FHD, 60Hz, 178° viewing angle</li><li>CPU/GPU: AMD Ryzen 5 5600G + Radeon Vega 7</li><li>RAM: 16GB DDR4-3200</li><li>Storage: 512GB SSD</li><li>Input: Keyboard &amp; Mouse wireless sudah termasuk</li></ul><h2>Ideal Untuk</h2><p>Kantor modern, resepsionis, ruang kerja rumah, dan kebutuhan komputasi ringan hingga menengah.</p>',
                'specifications'    => [
                    ['section' => '🖥️ Layar', 'rows' => [
                        ['label' => 'Ukuran', 'value' => '24 inch IPS'],
                        ['label' => 'Resolusi', 'value' => '1920 × 1080 (Full HD)'],
                        ['label' => 'Refresh Rate', 'value' => '60Hz'],
                        ['label' => 'Viewing Angle', 'value' => '178°/178°'],
                    ]],
                    ['section' => '⚙️ Performa', 'rows' => [
                        ['label' => 'CPU', 'value' => 'AMD Ryzen 5 5600G (6C/12T, 4.4GHz)'],
                        ['label' => 'GPU', 'value' => 'AMD Radeon Vega 7 (terintegrasi)'],
                        ['label' => 'RAM', 'value' => '16GB DDR4-3200'],
                        ['label' => 'Storage', 'value' => '512GB SSD NVMe'],
                    ]],
                    ['section' => '📌 Konektivitas', 'rows' => [
                        ['label' => 'USB', 'value' => 'USB 3.0 ×3, USB 2.0 ×2, USB-C'],
                        ['label' => 'LAN', 'value' => 'Gigabit Ethernet'],
                        ['label' => 'WiFi', 'value' => 'WiFi 5 (802.11ac)'],
                        ['label' => 'Aksesori', 'value' => 'Keyboard + Mouse wireless (sudah termasuk)'],
                    ]],
                ],
                'warranty'     => '2 Tahun Garansi Unit',
                'tags'         => ['aio', 'all-in-one', 'amd', 'kantor'],
                'is_featured'  => true,
                'performance_data' => [
                    'gaming' => [],
                    'office' => [
                        ['app' => 'Microsoft Word', 'image' => '', 'level' => 'Sangat Lancar'],
                        ['app' => 'Microsoft Excel', 'image' => '', 'level' => 'Sangat Lancar'],
                        ['app' => 'Google Chrome', 'image' => '', 'level' => 'Sangat Lancar'],
                        ['app' => 'Zoom / Teams', 'image' => '', 'level' => 'Sangat Lancar'],
                        ['app' => 'Canva Desktop', 'image' => '', 'level' => 'Lancar'],
                    ],
                    'editing' => [
                        ['app' => 'Adobe Photoshop', 'image' => '', 'level' => 'Cukup'],
                        ['app' => 'Canva Desktop', 'image' => '', 'level' => 'Sangat Lancar'],
                    ],
                ],
                'skus'         => [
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

            $brand    = $getBrand($data['brand']);
            $baseCode = $buildBaseCode($brand->name, $category->name);

            $product = Product::create([
                'category_id'       => $category->id,
                'brand_id'          => $brand->id,
                'product_code'      => $data['code'],
                'online_code'       => $baseCode,
                'name'              => $data['name'],
                'slug'              => Str::slug($data['name']) . '-' . Str::random(4),
                'description'       => $data['description'],
                'specifications'    => $data['specifications'] ?? null,
                'performance_data'  => $data['performance_data'] ?? null,
                'short_description' => $data['short_description'] ?? null,
                'warranty'          => $data['warranty'] ?? null,
                'tags'              => $data['tags'] ?? null,
                'is_active'         => true,
                'is_featured'       => $data['is_featured'] ?? false,
            ]);

            foreach ($data['skus'] as $skuData) {
                $attr = $getAttr($skuData['attr']);

                $skuCode = $buildSkuCode($baseCode, $skuData['val']);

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
