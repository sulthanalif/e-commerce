<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductImage;
use App\Models\ProductSku;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        // ── Truncate ──────────────────────────────────────────────────────────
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

        // ── Baca data produk dari JSON ────────────────────────────────────────
        $jsonPath = database_path('seeders/data/products.json');
        if (! file_exists($jsonPath)) {
            $this->command->warn('products.json tidak ditemukan. Jalankan scraper terlebih dahulu:');
            $this->command->warn('  cd scraper && node shopee-store-scraper.js');
            return;
        }

        $products = json_decode(file_get_contents($jsonPath), true) ?? [];
        if (empty($products)) {
            $this->command->warn('products.json kosong.');
            return;
        }

        // ── Copy gambar ke public/storage ─────────────────────────────────────
        $this->copySeederImages($products);

        // ── Helpers ───────────────────────────────────────────────────────────
        $getAttr = fn(string $name) => ProductAttribute::firstOrCreate(['name' => $name]);

        $getBrand = function (string $name): Brand {
            return Brand::firstOrCreate(
                ['name' => $name],
                ['slug' => Str::slug($name), 'is_active' => true, 'order' => 99]
            );
        };

        $getCat = fn(string $name) => Category::where('name', $name)->first();

        $makeSlug      = fn(string $s): string => strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $s));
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

        // ── Seed produk ───────────────────────────────────────────────────────
        $seeded = 0;
        $skipped = 0;

        foreach ($products as $data) {
            if (empty($data['category'])) { $skipped++; continue; }

            $category = $getCat($data['category']);
            if (! $category) { $skipped++; continue; }

            $brandName = $data['brand'] ?? 'Generic';
            $brand     = $getBrand($brandName);
            $baseCode  = $buildBaseCode($brand->name, $category->name);

            $product = Product::create([
                'category_id'       => $category->id,
                'brand_id'          => $brand->id,
                'product_code'      => $data['code'],
                'online_code'       => $baseCode,
                'name'              => $data['name'],
                'slug'              => Str::slug($data['name']) . '-' . Str::random(4),
                'description'       => $data['description'] ?? '',
                'specifications'    => $data['specifications']   ?? null,
                'performance_data'  => $data['performance_data'] ?? null,
                'short_description' => $data['short_description'] ?? null,
                'warranty'          => $data['warranty']          ?? null,
                'tags'              => $data['tags']              ?? null,
                'is_active'         => true,
                'is_featured'       => $data['is_featured']       ?? false,
            ]);

            // Gambar utama produk
            $imgOrder = 0;
            foreach ($data['images'] ?? [] as $imgPath) {
                ProductImage::create([
                    'product_id' => $product->id,
                    'image_path' => $imgPath,
                    'order'      => $imgOrder++,
                ]);
            }

            // SKU + gambar per varian
            foreach ($data['skus'] ?? [] as $skuData) {
                $attr    = $getAttr($skuData['attr'] ?? 'Varian');
                $skuCode = $buildSkuCode($baseCode, $skuData['val'] ?? '');

                // Gambar per varian → buat ProductImage, simpan ID-nya
                $skuImageId = null;
                if (! empty($skuData['image'])) {
                    $varImg = ProductImage::create([
                        'product_id' => $product->id,
                        'image_path' => $skuData['image'],
                        'order'      => $imgOrder++,
                    ]);
                    $skuImageId = $varImg->id;
                }

                $sku = $product->skus()->create([
                    'image_id'      => $skuImageId,
                    'sku_code'      => $skuCode,
                    'warehouse_sku' => $skuData['warehouse_sku'] ?? null,
                    'price'         => $skuData['price']          ?? 0,
                    'stock'         => $skuData['stock']          ?? 0,
                    'weight'        => $skuData['weight']         ?? 0,
                    'length'        => $skuData['length']         ?? null,
                    'width'         => $skuData['width']          ?? null,
                    'height'        => $skuData['height']         ?? null,
                ]);

                $sku->attributeValues()->create([
                    'attribute_id' => $attr->id,
                    'value'        => $skuData['val'] ?? '',
                ]);
            }

            $seeded++;
        }

        $this->command->info("Selesai: {$seeded} produk berhasil, {$skipped} dilewati.");
    }

    // ── Copy gambar dari database/seeders/images/ ke public/storage/ ──────────
    private function copySeederImages(array $products): void
    {
        $srcBase  = database_path('seeders' . DIRECTORY_SEPARATOR . 'images');
        $destBase = public_path('storage' . DIRECTORY_SEPARATOR . 'products' . DIRECTORY_SEPARATOR . 'seeder');

        foreach ($products as $data) {
            $code   = $data['code'] ?? null;
            if (! $code) continue;

            $srcDir = $srcBase . DIRECTORY_SEPARATOR . $code;
            if (! is_dir($srcDir)) continue;

            $destDir = $destBase . DIRECTORY_SEPARATOR . $code;
            if (! is_dir($destDir)) mkdir($destDir, 0755, true);

            foreach (glob($srcDir . DIRECTORY_SEPARATOR . '*') as $srcFile) {
                $dest = $destDir . DIRECTORY_SEPARATOR . basename($srcFile);
                if (! file_exists($dest)) copy($srcFile, $dest);
            }
        }
    }
}
