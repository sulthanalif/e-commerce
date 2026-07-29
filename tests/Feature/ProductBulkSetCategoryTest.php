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

        app(ProductService::class)->bulkSetCategory(
            $products->pluck('id')->all(),
            (string) $to->id,
        );

        foreach ($products as $before) {
            $after = Product::with('skus')->find($before->id);

            $this->assertSame((string) $to->id, (string) $after->category_id);
            $this->assertNotSame($before->online_code, $after->online_code);
            // Suffix varian ikut pindah ke kode baru, tidak tertinggal di kode lama.
            $this->assertSame($after->online_code . '-BLACK', $after->skus->first()->sku_code);
        }
    }
}
