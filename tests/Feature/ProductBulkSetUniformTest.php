<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductSku;
use App\Models\User;
use App\Services\ProductService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ProductBulkSetUniformTest extends TestCase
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

        app(ProductService::class)->bulkSetUniform(
            $products->pluck('id')->all(),
            ['category_id' => (string) $to->id],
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

        app(ProductService::class)->bulkSetUniform([$product->id], [
            'brand_id' => (string) $newBrand->id,
            'warranty' => '2 Tahun',
        ]);

        $after = Product::with('skus')->find($product->id);

        $this->assertSame((string) $category->id, (string) $after->category_id);
        $this->assertSame((string) $newBrand->id, (string) $after->brand_id);
        $this->assertSame('2 Tahun', $after->warranty);
        $this->assertStringContainsString('BRANDBARU', $after->online_code);
        $this->assertSame($after->online_code . '-BLACK', $after->skus->first()->sku_code);
    }

    /** Mapping key field UI -> kolom tabel hidup di controller, jadi diuji lewat HTTP. */
    public function test_endpoint_maps_selected_fields_to_columns_and_ignores_the_rest(): void
    {
        $category = Category::create(['name' => 'Kategori Http', 'slug' => 'kategori-http', 'is_active' => true]);
        $brand    = Brand::create(['name' => 'BrandHttp', 'slug' => 'brandhttp', 'is_active' => true]);

        $product = Product::create([
            'name'        => 'Produk E',
            'slug'        => 'produk-e',
            'description' => 'Deskripsi asli.',
            'category_id' => $category->id,
            'brand_id'    => $brand->id,
            'warranty'    => '1 Tahun',
            'is_active'   => true,
        ]);

        $user = User::factory()->create();
        $user->givePermissionTo(Permission::firstOrCreate(['name' => 'product-edit', 'guard_name' => 'web']));

        $response = $this->actingAs($user)->patchJson(route('master.products.bulk-set-uniform'), [
            'ids'    => [$product->id],
            'fields' => ['tags', 'is_active', 'performance', 'name'],
            'values' => [
                'tags'             => ['promo', 'diskon'],
                'is_active'        => false,
                'performance_data' => ['gaming' => [], 'office' => [], 'editing' => []],
                // Ikut dikirim tapi tidak ada di `fields` -> harus diabaikan.
                'warranty'         => '5 Tahun',
            ],
        ]);

        $response->assertOk();

        $after = Product::find($product->id);

        $this->assertSame(['promo', 'diskon'], $after->tags);
        $this->assertFalse((bool) $after->is_active);
        $this->assertSame('1 Tahun', $after->warranty, 'Kolom di luar `fields` tidak boleh ikut berubah.');
        $this->assertSame('Produk E', $after->name, 'Nama tidak boleh bisa disamakan.');
    }

    public function test_uniform_update_without_category_or_brand_leaves_codes_alone(): void
    {
        $category = Category::create(['name' => 'Kategori Aman', 'slug' => 'kategori-aman', 'is_active' => true]);
        $brand    = Brand::create(['name' => 'BrandAman', 'slug' => 'brandaman', 'is_active' => true]);

        $product = Product::create([
            'name'        => 'Produk D',
            'slug'        => 'produk-d',
            'description' => 'Produk uji.',
            'category_id' => $category->id,
            'brand_id'    => $brand->id,
            'online_code' => 'PRD-BRANDAMAN-KATEGORIAMAN-0001',
            'is_active'   => true,
        ]);

        app(ProductService::class)->bulkSetUniform([$product->id], [
            'warranty' => '1 Tahun',
            'tags'     => ['promo', 'baru'],
        ]);

        $after = Product::find($product->id);

        $this->assertSame('PRD-BRANDAMAN-KATEGORIAMAN-0001', $after->online_code);
        $this->assertSame('1 Tahun', $after->warranty);
        $this->assertSame(['promo', 'baru'], $after->tags);
    }
}
