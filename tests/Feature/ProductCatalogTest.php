<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductSku;
use App\Jobs\WarmCatalogThumbs;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ProductCatalogTest extends TestCase
{
    use RefreshDatabase;

    private function product(string $name, int $stock, Category $category, Brand $brand): Product
    {
        $product = Product::create([
            'name'        => $name,
            'slug'        => str($name)->slug(),
            'description' => 'Produk uji.',
            'category_id' => $category->id,
            'brand_id'    => $brand->id,
            'online_code' => 'PRD-' . str($name)->slug(),
            'is_active'   => true,
        ]);
        ProductSku::create([
            'product_id' => $product->id,
            'sku_code'   => 'SKU-' . str($name)->slug(),
            'price'      => 100000,
            'stock'      => $stock,
            'weight'     => 1000,
        ]);

        return $product;
    }

    public function test_preview_respects_empty_stock_option_and_permission(): void
    {
        $category = Category::create(['name' => 'GPU', 'slug' => 'gpu', 'is_active' => true]);
        $brand    = Brand::create(['name' => 'Merek', 'slug' => 'merek', 'is_active' => true]);
        $this->product('Ada Stok', 3, $category, $brand);
        $this->product('Stok Habis', 0, $category, $brand);

        $this->actingAs(User::factory()->create())
            ->get(route('master.products.catalog.preview'))
            ->assertForbidden();

        Permission::firstOrCreate(['name' => 'product-page', 'guard_name' => 'web']);
        $admin = User::factory()->create();
        $admin->givePermissionTo('product-page');

        $hidden = $this->actingAs($admin)->get(route('master.products.catalog.preview', ['stock' => 'hide']));
        $hidden->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertSame('1', $hidden->headers->get('X-Catalog-Total'));

        $labeled = $this->actingAs($admin)->get(route('master.products.catalog.preview', ['stock' => 'label']));
        $this->assertSame('2', $labeled->headers->get('X-Catalog-Total'));

        $this->actingAs($admin)
            ->get(route('master.products.catalog.download', ['paper' => 'folio', 'layout' => 'table']))
            ->assertOk()
            ->assertDownload();

        foreach (['klasik', 'promo', 'minimal'] as $theme) {
            $this->actingAs($admin)
                ->get(route('master.products.catalog.preview', ['theme' => $theme]))
                ->assertOk();
        }
        $this->actingAs($admin)
            ->getJson(route('master.products.catalog.preview', ['theme' => 'neon']))
            ->assertUnprocessable();
    }

    public function test_opening_catalog_page_warms_thumbnails_once(): void
    {
        Queue::fake();
        Permission::firstOrCreate(['name' => 'product-page', 'guard_name' => 'web']);
        $admin = User::factory()->create();
        $admin->givePermissionTo('product-page');

        $this->actingAs($admin)->get(route('master.products.catalog'))->assertOk();
        $this->actingAs($admin)->get(route('master.products.catalog'))->assertOk();

        Queue::assertPushed(WarmCatalogThumbs::class, 1);
    }
}
