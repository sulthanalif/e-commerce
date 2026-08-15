<?php

use App\Http\Controllers\ProductController;
use App\Models\Product;
use App\Models\ProductSku;

/**
 * Diff untuk detail log aktivitas produk. Tanpa DB: model diisi manual dan
 * relasinya di-set langsung, jadi tes ini murni menguji logika pembanding.
 */

function fakeSku(string $id, float $price, int $stock): ProductSku
{
    $sku     = new ProductSku(['sku_code' => 'SKU-' . $id, 'price' => $price, 'stock' => $stock, 'weight' => 1000]);
    $sku->id = $id;

    return $sku;
}

function fakeProduct(array $attrs, array $skus): Product
{
    $product = new Product($attrs);
    $product->setRelation('category', null);
    $product->setRelation('brand', null);
    $product->setRelation('skus', collect($skus));

    return $product;
}

function productLogDiff(Product $before, Product $after): array
{
    $controller = app(ProductController::class);
    $call       = fn (string $method, ...$args) => Closure::bind(
        fn () => $this->$method(...$args),
        $controller,
        ProductController::class,
    )();

    return $call('diffProduct', $call('productSnapshot', $before), $after);
}

it('mencatat field produk yang berubah saja', function () {
    $diff = productLogDiff(
        fakeProduct(['name' => 'PC A', 'product_code' => 'P1', 'is_active' => true, 'description' => 'lama'], [fakeSku('a', 1000000, 5)]),
        fakeProduct(['name' => 'PC A Rev', 'product_code' => 'P1', 'is_active' => false, 'description' => 'baru'], [fakeSku('a', 1000000, 5)]),
    );

    $changes = array_column($diff['changes'], null, 'label');

    expect($changes)->toHaveKeys(['Nama produk', 'Status', 'Deskripsi'])
        ->and($changes)->not->toHaveKey('Kode toko')
        ->and($changes['Nama produk']['before'])->toBe('PC A')
        ->and($changes['Nama produk']['after'])->toBe('PC A Rev')
        ->and($changes['Status']['after'])->toBe('Nonaktif');
});

it('mencatat harga SKU sebelum dan sesudah, plus SKU yang ditambah/dihapus', function () {
    $diff = productLogDiff(
        fakeProduct(['name' => 'PC A'], [fakeSku('a', 1000000, 5), fakeSku('b', 2000000, 1)]),
        fakeProduct(['name' => 'PC A'], [fakeSku('a', 1200000, 5), fakeSku('c', 500000, 9)]),
    );

    $items = array_column($diff['items'], null, 'label');

    expect($items['SKU-a']['changes'][0]['before'])->toBe('Rp 1.000.000')
        ->and($items['SKU-a']['changes'][0]['after'])->toBe('Rp 1.200.000')
        ->and($items['SKU-c']['changes'][0]['after'])->toBe('ditambahkan')
        ->and($items['SKU-b']['changes'][0]['after'])->toBe('dihapus');
});
