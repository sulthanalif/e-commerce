<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Brand; // <-- Import Model Brand
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductSku;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        // Bersihkan gudang lama
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        Product::truncate();
        ProductSku::truncate();
        DB::table('product_attribute_values')->truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        // 1. Ambil Atribut Master
        $attrBrand = ProductAttribute::firstOrCreate(['name' => 'Brand']);
        $attrKapasitas = ProductAttribute::firstOrCreate(['name' => 'Kapasitas']);
        $attrWarna = ProductAttribute::firstOrCreate(['name' => 'Warna']);

        // 2. Definisi Data Produk
        $productsData = [
            [
                'category' => 'GPU',
                'brand_name' => 'NVIDIA', // Kita gunakan brand_name untuk mencari ID-nya nanti
                'name' => 'GeForce RTX 4090 Founders Edition',
                'desc' => 'Kartu grafis tercepat di dunia dengan arsitektur Ada Lovelace.',
                'variants' => [
                    ['val' => '24GB VRAM', 'price' => 32500000, 'sku' => 'NV-RTX4090-24G']
                ],
                'attr_id' => $attrKapasitas->id
            ],
            [
                'category' => 'CPU',
                'brand_name' => 'Intel',
                'name' => 'Core i9-14900K Processor',
                'desc' => 'Prosesor desktop generasi ke-14 tercepat untuk gaming dan konten kreator.',
                'variants' => [
                    ['val' => 'Box Version', 'price' => 10500000, 'sku' => 'INTEL-I9-14900K']
                ],
                'attr_id' => $attrBrand->id
            ],
            [
                'category' => 'RAM',
                'brand_name' => 'Corsair',
                'name' => 'Vengeance RGB DDR5 32GB Kit',
                'desc' => 'Memori berperforma tinggi dengan pencahayaan RGB yang memukau.',
                'variants' => [
                    ['val' => 'Black', 'price' => 2450000, 'sku' => 'COR-VEN-32-BK'],
                    ['val' => 'White', 'price' => 2550000, 'sku' => 'COR-VEN-32-WH']
                ],
                'attr_id' => $attrWarna->id
            ],
            [
                'category' => 'STORAGE',
                'brand_name' => 'Samsung',
                'name' => '990 PRO NVMe M.2 SSD',
                'desc' => 'SSD tercepat dengan teknologi PCIe 4.0 untuk loading game instan.',
                'variants' => [
                    ['val' => '1TB', 'price' => 1850000, 'sku' => 'SAM-990P-1T'],
                    ['val' => '2TB', 'price' => 3100000, 'sku' => 'SAM-990P-2T']
                ],
                'attr_id' => $attrKapasitas->id
            ],
            [
                'category' => 'MONITOR',
                'brand_name' => 'LG',
                'name' => 'UltraGear 27GP850-B',
                'desc' => 'Monitor gaming Nano IPS 1ms dengan refresh rate 165Hz (OC 180Hz).',
                'variants' => [
                    ['val' => '27 Inch', 'price' => 6200000, 'sku' => 'LG-UG-27GP850']
                ],
                'attr_id' => $attrBrand->id
            ],
            [
                'category' => 'MOBO',
                'brand_name' => 'ASUS',
                'name' => 'ROG STRIX Z790-E GAMING WIFI',
                'desc' => 'Motherboard high-end untuk overclocking maksimal prosesor Intel Gen 14.',
                'variants' => [
                    ['val' => 'LGA 1700', 'price' => 8450000, 'sku' => 'ASUS-ROG-Z790E']
                ],
                'attr_id' => $attrBrand->id
            ],
            // ... (Tambahkan produk lainnya dengan format brand_name yang sesuai)
        ];

        // 3. Eksekusi Seeding
        foreach ($productsData as $data) {
            // Temukan ID Kategori berdasarkan nama
            $category = Category::where('name', $data['category'])->first();

            // 🛡️ LOGIKA SAKTI: Temukan ID Brand berdasarkan brand_name
            // Jika brand tidak ditemukan, hamba buatkan record baru agar seeder tidak error
            $brand = Brand::firstOrCreate(
                ['name' => $data['brand_name']],
                ['slug' => Str::slug($data['brand_name']), 'is_active' => true]
            );

            $product = Product::create([
                'category_id' => $category ? $category->id : null,
                'brand_id'    => $brand->id, // <-- Sekarang menggunakan ID, bukan string!
                'name'        => $data['name'],
                'slug'        => Str::slug($data['name']) . '-' . Str::random(5),
                'description' => $data['desc'],
                'is_active'   => true
            ]);

            foreach ($data['variants'] as $v) {
                $sku = $product->skus()->create([
                    'sku_code' => $v['sku'],
                    'price'    => $v['price'],
                    'stock'    => rand(5, 20),
                    'weight'   => rand(500, 5000),
                ]);

                $sku->attributeValues()->create([
                    'attribute_id' => $data['attr_id'],
                    'value'        => $v['val']
                ]);
            }
        }

    }
}
