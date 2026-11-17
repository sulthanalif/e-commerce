<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Discount;
use App\Models\DiscountItem;
use App\Models\Product;
use App\Models\ProductSku;
use App\Jobs\WarmCatalogThumbs;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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

    private function admin(): User
    {
        Permission::firstOrCreate(['name' => 'product-page', 'guard_name' => 'web']);
        $admin = User::factory()->create();
        $admin->givePermissionTo('product-page');

        return $admin;
    }

    public function test_catalog_can_be_limited_to_one_or_more_discounts(): void
    {
        $category = Category::create(['name' => 'CPU', 'slug' => 'cpu', 'is_active' => true]);
        $brand    = Brand::create(['name' => 'Merek', 'slug' => 'merek', 'is_active' => true]);
        $a = $this->product('Produk A', 5, $category, $brand);
        $b = $this->product('Produk B', 5, $category, $brand);
        $this->product('Produk C', 5, $category, $brand);

        // Diskon kedua belum mulai: tetap bisa dipilih untuk menyiapkan katalog promo.
        $d1 = Discount::create(['title' => 'Promo 1', 'start_date' => today()->subDay(), 'end_date' => today()->addDay(), 'is_active' => true]);
        $d2 = Discount::create(['title' => 'Promo 2', 'start_date' => today()->addWeek(), 'end_date' => today()->addWeeks(2), 'is_active' => true]);
        DiscountItem::create(['discount_id' => $d1->id, 'product_sku_id' => $a->skus()->first()->id, 'type' => 'percentage', 'value' => 10]);
        DiscountItem::create(['discount_id' => $d2->id, 'product_sku_id' => $b->skus()->first()->id, 'type' => 'percentage', 'value' => 20]);

        $admin = $this->admin();
        $total = fn (array $q) => $this->actingAs($admin)->get(route('master.products.catalog.preview', $q))->headers->get('X-Catalog-Total');

        $this->assertSame('3', $total([]));
        $this->assertSame('1', $total(['discount_ids' => [$d1->id]]));
        $this->assertSame('2', $total(['discount_ids' => [$d1->id, $d2->id], 'show_discount' => 0]));
    }

    public function test_download_refuses_catalogs_above_the_per_file_limit(): void
    {
        $category = Category::create(['name' => 'RAM', 'slug' => 'ram', 'is_active' => true]);
        $now = now();
        $products = $skus = [];
        for ($i = 0; $i < 401; $i++) {
            $id = (string) Str::ulid();
            $products[] = ['id' => $id, 'name' => "RAM $i", 'slug' => "ram-$i", 'description' => 'x', 'category_id' => $category->id, 'online_code' => "RAM-$i", 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now];
            $skus[]     = ['id' => (string) Str::ulid(), 'product_id' => $id, 'sku_code' => "RAM-SKU-$i", 'price' => 100000, 'stock' => 1, 'weight' => 1, 'created_at' => $now, 'updated_at' => $now];
        }
        DB::table('products')->insert($products);
        DB::table('product_skus')->insert($skus);

        $this->actingAs($this->admin())
            ->getJson(route('master.products.catalog.download', ['layout' => 'grid3']))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Katalog berisi 401 produk, maksimal 400 per file. Persempit dengan filter kategori, brand, diskon, atau pilih produk tertentu.');
    }

    public function test_qr_code_png_is_generated_for_product_url(): void
    {
        $path = \App\Http\Controllers\ProductCatalogController::qr('https://example.test/product/abc');

        $this->assertFileExists($path);
        $this->assertSame(IMAGETYPE_PNG, getimagesize($path)[2]);
    }

    public function test_opening_catalog_page_warms_thumbnails_once(): void
    {
        Bus::fake();
        Permission::firstOrCreate(['name' => 'product-page', 'guard_name' => 'web']);
        $admin = User::factory()->create();
        $admin->givePermissionTo('product-page');

        $this->actingAs($admin)->get(route('master.products.catalog'))->assertOk();
        $this->actingAs($admin)->get(route('master.products.catalog'))->assertOk();

        Bus::assertDispatchedAfterResponse(WarmCatalogThumbs::class, 1);
    }

    public function test_contact_can_be_overridden_per_catalog(): void
    {
        \App\Models\StoreSetting::set('whatsapp_number', '081100000000');
        \App\Models\StoreSetting::set('store_email', 'toko@contoh.id');
        $store = null;
        \Illuminate\Support\Facades\View::composer('product-catalog', function ($view) use (&$store) {
            $store = $view->getData()['store'];
        });
        $admin = $this->admin();

        // Tidak dikirim: kontak toko.
        $this->actingAs($admin)->get(route('master.products.catalog.preview'))->assertOk();
        $this->assertSame(['081100000000', 'toko@contoh.id'], [$store['wa'], $store['email']]);

        // Diganti & dikosongkan: kontak sales, email tidak dicetak.
        $this->actingAs($admin)->get(route('master.products.catalog.preview', [
            'contact_wa' => '082299999999', 'contact_email' => '',
        ]))->assertOk();
        $this->assertSame(['082299999999', ''], [$store['wa'], $store['email']]);

        $this->actingAs($admin)
            ->getJson(route('master.products.catalog.preview', ['contact_email' => 'bukan-email']))
            ->assertUnprocessable()->assertJsonValidationErrors('contact_email');
    }
}
