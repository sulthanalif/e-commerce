<?php

namespace Tests\Feature;

use App\Imports\ProductCombinedImport;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductSku;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ProductExtraTaxonomyTest extends TestCase
{
    use RefreshDatabase;

    private function product(Category $cat, ?Brand $brand, string $name): Product
    {
        $p = Product::create([
            'name' => $name, 'slug' => str($name)->slug(), 'description' => 'Uji.',
            'category_id' => $cat->id, 'brand_id' => $brand?->id, 'is_active' => true,
        ]);
        ProductSku::create(['product_id' => $p->id, 'sku_code' => strtoupper(str($name)->slug()), 'price' => 1000, 'stock' => 3, 'weight' => 100]);

        return $p;
    }

    public function test_extra_category_and_brand_show_in_shop_filter_counts_and_search(): void
    {
        $parent  = Category::create(['name' => 'Komputer', 'slug' => 'komputer', 'is_active' => true]);
        $monitor = Category::create(['name' => 'Monitor', 'slug' => 'monitor', 'parent_id' => $parent->id, 'is_active' => true]);
        $gaming  = Category::create(['name' => 'Gaming Gear', 'slug' => 'gaming-gear', 'parent_id' => $parent->id, 'is_active' => true]);
        $asus    = Brand::create(['name' => 'ASUS', 'slug' => 'asus', 'is_active' => true]);
        $rog     = Brand::create(['name' => 'ROG', 'slug' => 'rog', 'is_active' => true]);

        $both  = $this->product($monitor, $asus, 'Monitor ROG 27');
        $other = $this->product($monitor, $asus, 'Monitor Biasa');
        $both->syncExtras([(string) $gaming->id, (string) $monitor->id], [(string) $rog->id]);

        // Kategori utama yang ikut dikirim sebagai tambahan dibuang.
        $this->assertSame([(string) $gaming->id], $both->extraCategories()->pluck('categories.id')->map(fn ($i) => (string) $i)->all());

        $this->get('/shop?cat=gaming-gear')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('products.data', fn ($rows) => collect($rows)->pluck('id')->all() === [$both->id])
            ->where('categories.0.children', fn ($kids) => collect($kids)->firstWhere('slug', 'gaming-gear')['count'] === 1
                && collect($kids)->firstWhere('slug', 'monitor')['count'] === 2)
            ->where('brands', fn ($b) => collect($b)->firstWhere('slug', 'rog')['count'] === 1
                && collect($b)->firstWhere('slug', 'asus')['count'] === 2));

        $this->get('/shop?brand=rog')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('products.data', fn ($rows) => collect($rows)->pluck('id')->all() === [$both->id]));

        $this->get('/shop?q=gaming')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('products.data', fn ($rows) => collect($rows)->pluck('id')->all() === [$both->id]));

        $this->assertNotNull($other);
    }

    public function test_bulk_uniform_replaces_extras_only_when_field_selected(): void
    {
        $a = Category::create(['name' => 'A', 'slug' => 'a', 'is_active' => true]);
        $b = Category::create(['name' => 'B', 'slug' => 'b', 'is_active' => true]);
        $c = Category::create(['name' => 'C', 'slug' => 'c', 'is_active' => true]);
        $p = $this->product($a, null, 'Produk Bulk');
        $p->syncExtras([(string) $b->id], null);

        $user = User::factory()->create();
        $user->givePermissionTo(Permission::firstOrCreate(['name' => 'product-edit', 'guard_name' => 'web']));

        // Kolom garansi saja: tambahan tidak tersentuh.
        $this->actingAs($user)->patchJson(route('master.products.bulk-set-uniform'), [
            'ids' => [$p->id], 'fields' => ['warranty'], 'values' => ['warranty' => '1 Tahun'],
        ])->assertOk();
        $this->assertSame(1, $p->extraCategories()->count());

        // Kolom kategori: tambahan diganti, dan utama baru (B) dibuang dari tambahan.
        $this->actingAs($user)->patchJson(route('master.products.bulk-set-uniform'), [
            'ids' => [$p->id], 'fields' => ['category_id'],
            'values' => ['category_id' => (string) $b->id, 'extra_category_ids' => [(string) $b->id, (string) $c->id]],
        ])->assertOk();
        $this->assertSame([(string) $c->id], $p->extraCategories()->pluck('categories.id')->map(fn ($i) => (string) $i)->all());
    }

    public function test_combined_import_fills_extras_and_skips_unknown_names(): void
    {
        Category::create(['name' => 'Monitor', 'slug' => 'monitor', 'is_active' => true]);
        Category::create(['name' => 'Gaming Gear', 'slug' => 'gaming-gear', 'is_active' => true]);
        Brand::create(['name' => 'ROG', 'slug' => 'rog', 'is_active' => true]);

        $import = new ProductCombinedImport();
        // Semua kolom template ada, seperti hasil parse file asli.
        $cols = ['product_code', 'name', 'category', 'brand', 'short_description', 'description', 'warranty', 'tags', 'is_active',
            'image_url_1', 'image_url_2', 'image_url_3', 'image_url_4', 'image_url_5', 'warehouse_sku', 'price', 'stock', 'weight',
            'length', 'width', 'height', 'attribute_1_name', 'attribute_1_value', 'attribute_2_name', 'attribute_2_value',
            'attribute_3_name', 'attribute_3_value', 'attribute_4_name', 'attribute_4_value', 'extra_categories', 'extra_brands'];
        $import->import([array_merge(array_fill_keys($cols, ''), [
            'name' => 'Monitor Impor', 'category' => 'Monitor', 'description' => 'Uji.', 'is_active' => '1',
            'extra_categories' => 'gaming gear, Salah Ketik', 'extra_brands' => 'ROG',
            'price' => '1000', 'stock' => '1', 'weight' => '100',
        ])]);

        $p = Product::where('name', 'Monitor Impor')->firstOrFail();
        $this->assertSame(['Gaming Gear'], $p->extraCategories->pluck('name')->all());
        $this->assertSame(['ROG'], $p->extraBrands->pluck('name')->all());
        $this->assertFalse(Category::where('name', 'Salah Ketik')->exists());
        $this->assertStringContainsString('salah ketik', implode(' ', $import->errors));
    }

    public function test_product_form_saves_extras_and_clears_them_when_omitted(): void
    {
        $main  = Category::create(['name' => 'Utama', 'slug' => 'utama', 'is_active' => true]);
        $extra = Category::create(['name' => 'Ekstra', 'slug' => 'ekstra', 'is_active' => true]);
        $brand = Brand::create(['name' => 'Merek', 'slug' => 'merek', 'is_active' => true]);

        $user = User::factory()->create();
        foreach (['product-create', 'product-edit'] as $perm) {
            $user->givePermissionTo(Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']));
        }

        $payload = [
            'name' => 'Produk Form', 'category_id' => (string) $main->id, 'description' => 'Uji.',
            'product_code' => 'FORM-1', 'is_active' => true, 'attributes' => [],
            'extra_category_ids' => [(string) $extra->id], 'extra_brand_ids' => [(string) $brand->id],
            'skus' => [['name' => '', 'variant_values' => [], 'price' => 1000, 'stock' => 1, 'weight' => 100]],
        ];
        $this->actingAs($user)->post(route('master.products.store'), $payload)->assertSessionHasNoErrors();

        $p = Product::where('name', 'Produk Form')->firstOrFail();
        $this->assertSame(['Ekstra'], $p->extraCategories->pluck('name')->all());
        $this->assertSame(['Merek'], $p->extraBrands->pluck('name')->all());

        // FormData membuang array kosong: field yang hilang berarti dikosongkan.
        unset($payload['extra_category_ids'], $payload['extra_brand_ids']);
        $payload['_method'] = 'PUT';
        $this->actingAs($user)->post(route('master.products.update', $p->id), $payload)->assertSessionHasNoErrors();
        $this->assertSame(0, $p->extraCategories()->count() + $p->extraBrands()->count());
    }
}
