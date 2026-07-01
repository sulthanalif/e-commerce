<?php

use App\Imports\ProductCombinedImport;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAttribute;
use Illuminate\Support\Facades\DB;

// ponytail: regression guard for the N+1 fix — import must not re-query the
// database per row (attribute/category/brand lookups, or re-scanning a
// product's existing SKUs to check for variant duplicates).
function makeCombinedRow(int $i, string $productCode, string $category, string $brand, string $color): array
{
    return [
        'product_code' => $productCode,
        'name' => "Produk Import Test {$productCode}",
        'category' => $category,
        'brand' => $brand,
        'description' => 'Deskripsi produk test', 'short_description' => '', 'warranty' => '', 'tags' => '',
        'is_active' => '1',
        'attribute_1_name' => 'Warna', 'attribute_1_value' => $color,
        'attribute_2_name' => '', 'attribute_2_value' => '',
        'attribute_3_name' => '', 'attribute_3_value' => '',
        'attribute_4_name' => '', 'attribute_4_value' => '',
        'price' => '10000', 'stock' => '5', 'weight' => '100',
        'length' => '', 'width' => '', 'height' => '',
        'warehouse_sku' => "WH-{$productCode}-{$i}",
        'image_url_1' => '', 'image_url_2' => '', 'image_url_3' => '', 'image_url_4' => '', 'image_url_5' => '',
    ];
}

it('imports many product rows correctly', function () {
    $category = Category::create(['name' => 'Test Kategori Import', 'slug' => 'test-kategori-import', 'is_active' => true]);
    $brand    = Brand::create(['name' => 'Test Brand Import', 'slug' => 'test-brand-import', 'is_active' => true]);

    $rows = array_map(
        fn ($i) => makeCombinedRow($i, "IMPTEST{$i}", $category->name, $brand->name, 'Merah'),
        range(1, 40)
    );

    $import = new ProductCombinedImport();
    $import->import($rows);

    expect($import->errors)->toBe([]);
    expect($import->products)->toBe(40);
    expect($import->skus)->toBe(40);
});

it('does not re-scan a product\'s existing SKUs once per imported row', function () {
    $category = Category::create(['name' => 'Test Kategori Big', 'slug' => 'test-kategori-big', 'is_active' => true]);
    $brand    = Brand::create(['name' => 'Test Brand Big', 'slug' => 'test-brand-big', 'is_active' => true]);

    $product = Product::create([
        'product_code' => 'IMPTEST-BIG',
        'online_code'  => 'PRD-TESTBRANDBIG-TESTKATEGORIBIG-0001',
        'name'         => 'Produk Besar',
        'slug'         => 'produk-besar',
        'category_id'  => $category->id,
        'brand_id'     => $brand->id,
        'description'  => 'Deskripsi',
        'is_active'    => true,
    ]);

    $colorAttr = ProductAttribute::create(['name' => 'Warna']);

    // Seed 50 pre-existing SKUs/variants — this is the size that used to get
    // re-fetched from the DB on every single new row before the fix.
    for ($i = 1; $i <= 50; $i++) {
        $sku = $product->skus()->create([
            'sku_code' => "BIG-EXISTING-{$i}", 'price' => 1000, 'stock' => 1, 'weight' => 100,
        ]);
        $sku->attributeValues()->create(['attribute_id' => $colorAttr->id, 'value' => "WarnaLama{$i}"]);
    }

    // Import 10 NEW variant rows for that same product.
    $rows = array_map(
        fn ($i) => makeCombinedRow($i, 'IMPTEST-BIG', $category->name, $brand->name, "WarnaBaru{$i}"),
        range(1, 10)
    );

    DB::enableQueryLog();
    $import = new ProductCombinedImport();
    $import->import($rows);
    $queryCount = count(DB::getQueryLog());
    DB::flushQueryLog();
    DB::disableQueryLog();

    expect($import->errors)->toBe([]);
    expect($import->skus)->toBe(10);
    // Before the fix, each row re-fetched all 50 existing SKUs + attribute values
    // to check for duplicates, so this would scale with the 50 pre-existing SKUs
    // (100+ extra queries). Now the fingerprint set is preloaded once, so the
    // query count only reflects the 10 new rows, not the existing catalog size.
    expect($queryCount)->toBeLessThan(70);
});

it('flags duplicate variants within the file and against existing SKUs', function () {
    $category = Category::create(['name' => 'Test Kategori Dup', 'slug' => 'test-kategori-dup', 'is_active' => true]);
    $brand    = Brand::create(['name' => 'Test Brand Dup', 'slug' => 'test-brand-dup', 'is_active' => true]);

    $row = makeCombinedRow(1, 'IMPTEST-DUP', $category->name, $brand->name, 'Merah');

    // First import creates the product + its one variant.
    (new ProductCombinedImport())->import([$row]);
    expect(Product::where('product_code', 'IMPTEST-DUP')->first()->skus)->toHaveCount(1);

    // Same product_code, same variant, submitted twice in one file: neither
    // occurrence should create a new SKU.
    $import = new ProductCombinedImport();
    $import->import([$row, $row]);

    expect($import->skus)->toBe(0);
    expect($import->errors)->not->toBeEmpty();
    expect(Product::where('product_code', 'IMPTEST-DUP')->first()->skus)->toHaveCount(1);
});
