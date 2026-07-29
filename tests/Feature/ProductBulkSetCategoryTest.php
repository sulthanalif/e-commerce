<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductSku;
use App\Services\ProductService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductBulkSetCategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_bulk_set_category_moves_products_and_regenerates_codes(): void
    {
        $from = Category::create(['name' => 'Kategori Asal', 'slug' => 'kategori-asal', 'is_active' => true]);
        $to   = Category::create(['name' => 'Kategori Tujuan', 'slug' => 'kategori-tujuan', 'is_active' => true]);
        $brand = Brand::create(['name' => 'TestBrand', 'slug' => 'testbrand', 'is_active' => true]);

        $products = collect(['A', 'B'])->map(function ($n) use ($from, $brand) {
            $product = Product::create([
                'name'        => "Produk {$n}",
                'slug'        => 'produk-' . strtolower($n),
                'description' => 'Produk uji.',
                'category_id' => $from->id,
                'brand_id'    => $brand->id,
                'online_code' => "PRD-TESTBRAND-KATEGORIASAL-000{$n}",
                'is_active'   => true,
            ]);

            ProductSku::create([
                'product_id' => $product->id,
                'sku_code'   => "PRD-TESTBRAND-KATEGORIASAL-000{$n}-BLACK",
                'price'      => 100000,
                'stock'      => 5,
                'weight'     => 1000,
            ]);

            return $product;
        });

        app(ProductService::class)->bulkSetCategoryBrand(
            $products->pluck('id')->all(),
            (string) $to->id,
            null,
        );

        foreach ($products as $before) {
            $after = Product::with('skus')->find($before->id);

            $this->assertSame((string) $to->id, (string) $after->category_id);
            $this->assertSame((string) $brand->id, (string) $after->brand_id);
            $this->assertNotSame($before->online_code, $after->online_code);
            // Suffix varian ikut pindah ke kode baru, tidak tertinggal di kode lama.
            $this->assertSame($after->online_code . '-BLACK', $after->skus->first()->sku_code);
        }
    }

    public function test_bulk_set_brand_only_leaves_category_untouched(): void
    {
        $category = Category::create(['name' => 'Kategori Tetap', 'slug' => 'kategori-tetap', 'is_active' => true]);
        $oldBrand = Brand::create(['name' => 'BrandLama', 'slug' => 'brandlama', 'is_active' => true]);
        $newBrand = Brand::create(['name' => 'BrandBaru', 'slug' => 'brandbaru', 'is_active' => true]);

        $product = Product::create([
            'name'        => 'Produk C',
            'slug'        => 'produk-c',
            'description' => 'Produk uji.',
            'category_id' => $category->id,
            'brand_id'    => $oldBrand->id,
            'online_code' => 'PRD-BRANDLAMA-KATEGORITETAP-0001',
            'is_active'   => true,
        ]);

        ProductSku::create([
            'product_id' => $product->id,
            'sku_code'   => 'PRD-BRANDLAMA-KATEGORITETAP-0001-BLACK',
            'price'      => 100000,
            'stock'      => 5,
            'weight'     => 1000,
        ]);

        app(ProductService::class)->bulkSetCategoryBrand([$product->id], null, (string) $newBrand->id);

        $after = Product::with('skus')->find($product->id);

        $this->assertSame((string) $category->id, (string) $after->category_id);
        $this->assertSame((string) $newBrand->id, (string) $after->brand_id);
        $this->assertStringContainsString('BRANDBARU', $after->online_code);
        $this->assertSame($after->online_code . '-BLACK', $after->skus->first()->sku_code);
    }
}
