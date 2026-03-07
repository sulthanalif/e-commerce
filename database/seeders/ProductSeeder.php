<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductImage;
use App\Models\ProductSku;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Buat Kategori (Jika belum ada)
        $elektronik = Category::firstOrCreate(['name' => 'Elektronik'], ['slug' => 'elektronik']);
        $fashion = Category::firstOrCreate(['name' => 'Fashion'], ['slug' => 'fashion']);
        
        $smartphone = Category::firstOrCreate(
            ['name' => 'Smartphone', 'parent_id' => $elektronik->id],
            ['slug' => 'smartphone']
        );
        $pakaianPria = Category::firstOrCreate(
            ['name' => 'Pakaian Pria', 'parent_id' => $fashion->id],
            ['slug' => 'pakaian-pria']
        );

        // 2. Buat Atribut Master
        $warna = ProductAttribute::firstOrCreate(['name' => 'Warna']);
        $ukuran = ProductAttribute::firstOrCreate(['name' => 'Ukuran']);

        // 3. SEEDING PRODUK 1: Smartphone (Varian Warna saja)
        $this->createSmartphone($smartphone, $warna);

        // 4. SEEDING PRODUK 2: Kaos (Varian Warna & Ukuran)
        $this->createTShirt($pakaianPria, $warna, $ukuran);
    }

    private function createSmartphone($category, $attrWarna)
    {
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'iPhone 15 Pro Max',
            'slug' => 'iphone-15-pro-max-' . Str::random(5),
            'brand' => 'Apple',
            'description' => 'Smartphone tercanggih dengan chip A17 Pro dan kamera titanium.',
            'is_active' => true
        ]);

        $variants = [
            ['val' => 'Natural Titanium', 'price' => 24000000, 'sku' => 'IP15-NAT-TIT'],
            ['val' => 'Blue Titanium', 'price' => 23500000, 'sku' => 'IP15-BLU-TIT'],
        ];

        foreach ($variants as $v) {
            $sku = $product->skus()->create([
                'sku_code' => $v['sku'],
                'price' => $v['price'],
                'stock' => rand(10, 50),
                'weight' => 500,
            ]);

            $sku->attributeValues()->create([
                'attribute_id' => $attrWarna->id,
                'value' => $v['val']
            ]);
        }
    }

    private function createTShirt($category, $attrWarna, $attrUkuran)
    {
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Kaos Polos Cotton Combed 30s',
            'slug' => 'kaos-polos-cotton-' . Str::random(5),
            'brand' => 'Lokal Pride',
            'description' => 'Bahan adem, menyerap keringat, dan cocok untuk harian.',
            'is_active' => true
        ]);

        $colors = ['Hitam', 'Putih'];
        $sizes = ['M', 'L', 'XL'];

        foreach ($colors as $c) {
            foreach ($sizes as $s) {
                $sku = $product->skus()->create([
                    'sku_code' => "KAOS-" . strtoupper(substr($c, 0, 1)) . "-$s-" . rand(100, 999),
                    'price' => 75000,
                    'stock' => rand(20, 100),
                    'weight' => 200,
                ]);

                // Hubungkan ke Warna
                $sku->attributeValues()->create([
                    'attribute_id' => $attrWarna->id,
                    'value' => $c
                ]);

                // Hubungkan ke Ukuran
                $sku->attributeValues()->create([
                    'attribute_id' => $attrUkuran->id,
                    'value' => $s
                ]);
            }
        }
    }
}