<?php

use App\Models\Address;
use App\Models\Order;
use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

// Kurir toko hanya disaring di daftar tarif; request checkout bisa dibuat manual.
// Server harus menolak "internal" yang tidak memenuhi area, status aktif, dan minimal belanja.

beforeEach(function () {
    Mail::fake();
    foreach ([
        'checkout_enabled' => '1', 'internal_delivery_enabled' => '1', 'internal_delivery_area' => 'manual',
        'internal_delivery_cities' => json_encode(['Jakarta']), 'internal_delivery_cost' => '25000',
        'internal_delivery_free_min_order' => '5000000', 'internal_delivery_min_order' => '0',
    ] as $k => $v) {
        StoreSetting::set($k, $v);
    }

    $categoryId = (string) Str::ulid();
    DB::table('categories')->insert(['id' => $categoryId, 'slug' => 'uji-' . $categoryId, 'name' => 'Uji']);
    $productId = (string) Str::ulid();
    DB::table('products')->insert(['id' => $productId, 'category_id' => $categoryId, 'slug' => 'uji-' . $productId, 'name' => 'GPU Uji', 'description' => '-', 'is_active' => true]);
    $this->skuId = (string) Str::ulid();
    DB::table('product_skus')->insert(['id' => $this->skuId, 'product_id' => $productId, 'sku_code' => 'UJI-' . $productId, 'price' => 6000000, 'stock' => 10, 'weight' => 1]);

    $this->user = User::factory()->create();
    $addr = fn (string $city) => Address::create([
        'user_id' => $this->user->id, 'label' => $city, 'receiver_name' => 'Uji', 'phone_number' => '081234567890',
        'province' => '-', 'city' => $city, 'district' => '-', 'postal_code' => '10000', 'full_address' => 'Jl. Jakarta Raya 1',
    ]);
    $this->bandung = $addr('Kota Bandung'); // jalannya "Jl. Jakarta Raya": kota yang dicek, bukan teks alamat
    $this->jakarta = $addr('Kota Jakarta Selatan');
});

$order = fn (array $extra) => array_merge([
    'payment_method' => 'Transfer BCA', 'courier' => 'INTERNAL', 'courier_service' => 'Antar Toko',
    'shipping_cost' => 0, 'shipper_rate_id' => 'internal',
], $extra);

it('menolak kurir toko untuk alamat di luar area', function () use ($order) {
    $this->actingAs($this->user)->postJson(route('checkout.store'), $order([
        'cart_items' => [['sku_id' => $this->skuId, 'qty' => 1]], 'address_id' => $this->bandung->id,
    ]))->assertStatus(422)->assertJsonFragment(['success' => false]);

    expect(Order::where('user_id', $this->user->id)->count())->toBe(0);
});

it('menerima kurir toko di area dan menggratiskan ongkir mulai batas belanja', function () use ($order) {
    $this->actingAs($this->user)->postJson(route('checkout.store'), $order([
        'cart_items' => [['sku_id' => $this->skuId, 'qty' => 1]], 'address_id' => $this->jakarta->id,
    ]))->assertOk();

    expect((float) Order::where('user_id', $this->user->id)->value('shipping_cost'))->toBe(0.0);
});

it('mengecek kota tujuan tamu', function () use ($order) {
    $guest = fn (string $city) => $order([
        'cart_items' => [['sku_id' => $this->skuId, 'qty' => 1]], 'guest_email' => 'tamu@example.com',
        'receiver_name' => 'Tamu', 'receiver_phone' => '081234567890',
        'shipping_address' => "Jl. Jakarta Raya 1, $city", 'destination_city' => $city,
    ]);

    $this->postJson(route('checkout.store'), $guest('Kota Bandung'))->assertStatus(422);
    $this->postJson(route('checkout.store'), $guest('Kota Jakarta Selatan'))->assertOk();
});

it('menolak kurir toko yang nonaktif atau di bawah minimal belanja', function () use ($order) {
    $payload = $order(['cart_items' => [['sku_id' => $this->skuId, 'qty' => 1]], 'address_id' => $this->jakarta->id]);

    StoreSetting::set('internal_delivery_enabled', '0');
    $this->actingAs($this->user)->postJson(route('checkout.store'), $payload)->assertStatus(422);

    StoreSetting::set('internal_delivery_enabled', '1');
    StoreSetting::set('internal_delivery_min_order', '10000000');
    $this->actingAs($this->user)->postJson(route('checkout.store'), $payload)->assertStatus(422);

    expect(Order::where('user_id', $this->user->id)->count())->toBe(0);
});
