<?php

use App\Models\User;

it('can store a product without variants', function () {
    $user = User::first();

    $response = $this->actingAs($user)->post(route('master.products.store'), [
        'product_code'         => 'VERIFY-STORE-' . rand(100,999),
        'name'                 => 'Verifikasi Create Test',
        'category_id'          => 1,
        'description'          => 'Test deskripsi verifikasi create product',
        'short_description'    => null,
        'warranty'             => null,
        'tags'                 => [],
        'images'               => [],
        'existing_image_order' => [],
        'attributes'           => [],
        'skus' => [[
            'name'           => '',
            'variant_values' => [],
            'warehouse_sku'  => null,
            'price'          => 150000,
            'cost_price'     => null,
            'stock'          => 10,
            'weight'         => 500,
            'length'         => null,
            'width'          => null,
            'height'         => null,
        ]],
    ]);

    dump([
        'status'   => $response->status(),
        'location' => $response->headers->get('Location'),
        'errors'   => $response->status() === 422 ? $response->json('errors') : null,
        'session'  => $response->status() === 302 ? session()->all() : null,
    ]);
});
