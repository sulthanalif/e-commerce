<?php

use App\Models\Order;
use App\Models\StoreSetting;
use App\Models\User;
use App\Services\OrderService;
use App\Services\PointService;
use Spatie\Permission\Models\Permission;

$order = function (string $createdAt, float $products = 1_000_000, float $voucher = 0, float $grand = 1_020_000) {
    $o = Order::create([
        'order_number' => 'T-PROMO-' . uniqid(), 'user_id' => User::factory()->create()->id,
        'total_product_price' => $products, 'voucher_discount' => $voucher, 'shipping_cost' => 20000,
        'grand_total' => $grand, 'status' => 'completed', 'payment_method' => 'bank_transfer',
    ]);
    $o->forceFill(['created_at' => $createdAt])->save();

    return $o;
};

it('memberi poin per Rp1.000 dari harga produk setelah voucher di hari biasa', function () use ($order) {
    $points = app(PointService::class)->awardForCompletedOrder($order('2026-10-20 10:00', 1_000_000, 100_000));

    expect($points->points)->toBe(900);
});

it('mengalikan poin di tanggal kembar dan tanggal gajian', function () use ($order) {
    $svc = app(PointService::class);

    expect($svc->awardForCompletedOrder($order('2026-10-10 10:00'))->points)->toBe(10_000)
        ->and($svc->awardForCompletedOrder($order('2026-10-25 10:00'))->points)->toBe(10_000)
        ->and($svc->awardForCompletedOrder($order('2026-12-12 10:00'))->note)->toContain('tanggal kembar');
});

it('mengalikan poin di periode khusus, termasuk tanggal akhirnya', function () use ($order) {
    StoreSetting::set('point_promo_payday', '0');
    StoreSetting::set('point_promo_custom', '1');
    StoreSetting::set('point_promo_custom_from', '2026-11-05');
    StoreSetting::set('point_promo_custom_to', '2026-11-07');
    $svc = app(PointService::class);

    expect($svc->awardForCompletedOrder($order('2026-11-04 23:59'))->points)->toBe(1_000)
        ->and($svc->awardForCompletedOrder($order('2026-11-07 23:59'))->note)->toContain('periode khusus')
        ->and($svc->awardForCompletedOrder($order('2026-11-08 00:00'))->points)->toBe(1_000);
});

it('menolak periode khusus yang tanggal akhirnya sebelum tanggal mulai', function () {
    Permission::firstOrCreate(['name' => 'setting-payment', 'guard_name' => 'web']);
    $admin = User::factory()->create();
    $admin->givePermissionTo('setting-payment');

    $this->actingAs($admin)->put(route('admin-settings.promo.update'), [
        'point_rupiah_per_point' => 1000, 'point_base' => 'subtotal', 'point_promo_multiplier' => 10,
        'point_promo_payday_from' => 25, 'point_promo_custom' => true,
        'point_promo_custom_from' => '2026-11-07', 'point_promo_custom_to' => '2026-11-05',
    ])->assertSessionHasErrors('point_promo_custom_to');
});

it('mengikuti setelan admin: promo mati, dasar total bayar, rate lain', function () use ($order) {
    StoreSetting::set('point_promo_twin_date', '0');
    StoreSetting::set('point_promo_payday', '0');
    StoreSetting::set('point_base', 'grand_total');
    StoreSetting::set('point_rupiah_per_point', '10000');

    expect(app(PointService::class)->awardForCompletedOrder($order('2026-10-10 10:00'))->points)->toBe(102);
});

it('mengenakan biaya layanan hanya untuk Midtrans kalau diatur begitu', function () {
    StoreSetting::set('service_fee', '5000');
    $svc = app(OrderService::class);

    expect($svc->serviceFeeFor('midtrans'))->toBe(5000.0)
        ->and($svc->serviceFeeFor('bank_transfer'))->toBe(0.0);

    StoreSetting::set('service_fee_gateway_only', '0');
    expect($svc->serviceFeeFor('bank_transfer'))->toBe(5000.0);
});

it('menggratiskan ongkir kurir toko mulai batas belanja', function () {
    StoreSetting::set('internal_delivery_cost', '25000');
    StoreSetting::set('internal_delivery_free_min_order', '5000000');
    $svc = app(OrderService::class);

    expect($svc->internalDeliveryCost(4_999_999))->toBe(25000.0)
        ->and($svc->internalDeliveryCost(5_000_000))->toBe(0.0);
});

it('menyimpan setelan poin dari halaman Promo & Poin', function () {
    Permission::firstOrCreate(['name' => 'setting-payment', 'guard_name' => 'web']);
    $admin = User::factory()->create();
    $admin->givePermissionTo('setting-payment');

    $this->actingAs($admin)->get(route('admin-settings.promo.index'))->assertOk();

    $this->actingAs($admin)->put(route('admin-settings.promo.update'), [
        'point_rupiah_per_point' => 2000, 'point_base' => 'subtotal', 'point_promo_multiplier' => 5,
        'point_promo_twin_date' => false, 'point_promo_payday' => true, 'point_promo_payday_from' => 28,
    ])->assertSessionHasNoErrors();

    expect(StoreSetting::get('point_promo_twin_date'))->toBe('0')
        ->and(StoreSetting::get('point_promo_payday_from'))->toBe('28');

    $this->actingAs(User::factory()->create())->get(route('admin-settings.promo.index'))->assertForbidden();
});

it('menyimpan biaya layanan di Pembayaran dan setelan ongkir di Pengiriman', function () {
    foreach (['setting-payment', 'setting-shipping'] as $p) {
        Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
    }
    $admin = User::factory()->create();
    $admin->givePermissionTo(['setting-payment', 'setting-shipping']);

    $this->actingAs($admin)->put(route('admin-settings.payment.update'), [
        'service_fee' => 5000, 'service_fee_gateway_only' => false,
    ])->assertSessionHasNoErrors();

    $this->actingAs($admin)->put(route('admin-settings.shipping.update'), [
        'handling_fee' => 2000, 'internal_delivery_free_min_order' => 5000000,
    ])->assertSessionHasNoErrors();

    expect(StoreSetting::get('service_fee'))->toBe('5000')
        ->and(StoreSetting::get('service_fee_gateway_only'))->toBe('0')
        ->and(StoreSetting::get('handling_fee'))->toBe('2000')
        ->and(StoreSetting::get('internal_delivery_free_min_order'))->toBe('5000000');
});

it('menghitung ulang biaya layanan saat pembeli ganti metode bayar', function () {
    StoreSetting::set('service_fee', '5000');
    $user  = User::factory()->create();
    $order = Order::create([
        'order_number' => 'T-CHG-' . uniqid(), 'user_id' => $user->id, 'total_product_price' => 1_000_000,
        'shipping_cost' => 20000, 'service_fee' => 0, 'grand_total' => 1_020_000, 'status' => 'pending',
        'payment_method' => 'Transfer BCA',
    ]);

    $charged = null;
    $midtrans = Mockery::mock(\App\Services\MidtransService::class)->makePartial();
    $midtrans->shouldReceive('configure');
    $midtrans->shouldReceive('createCoreCharge')->andReturnUsing(function ($o) use (&$charged) {
        $charged = (float) $o->grand_total; // nominal yang dikirim ke Midtrans

        return ['type' => 'bca_va', 'va_number' => '123'];
    });
    $this->app->instance(\App\Services\MidtransService::class, $midtrans);

    $this->actingAs($user)->postJson(route('orders.change-payment', $order->order_number), [
        'payment_type' => 'midtrans', 'midtrans_method' => 'bca_va',
    ])->assertOk()->assertJson(['service_fee' => 5000, 'grand_total' => 1_025_000]);

    expect($charged)->toBe(1_025_000.0)
        ->and((float) $order->fresh()->service_fee)->toBe(5000.0);

    // Balik ke transfer: biaya layanan hilang lagi.
    $this->actingAs($user)->postJson(route('orders.change-payment', $order->order_number), [
        'payment_type' => 'bank_transfer', 'bank_name' => 'BCA',
    ])->assertOk();

    expect((float) $order->fresh()->grand_total)->toBe(1_020_000.0)
        ->and((float) $order->fresh()->service_fee)->toBe(0.0);
});

it('tidak mengubah order kalau transaksi Midtrans gagal dibuat', function () {
    StoreSetting::set('service_fee', '5000');
    $user  = User::factory()->create();
    $order = Order::create([
        'order_number' => 'T-CHGF-' . uniqid(), 'user_id' => $user->id, 'total_product_price' => 1_000_000,
        'shipping_cost' => 20000, 'service_fee' => 0, 'grand_total' => 1_020_000, 'status' => 'pending',
        'payment_method' => 'Transfer BCA',
    ]);

    $midtrans = Mockery::mock(\App\Services\MidtransService::class)->makePartial();
    $midtrans->shouldReceive('configure');
    $midtrans->shouldReceive('createCoreCharge')->andReturn(null);
    $this->app->instance(\App\Services\MidtransService::class, $midtrans);

    $this->actingAs($user)->postJson(route('orders.change-payment', $order->order_number), [
        'payment_type' => 'midtrans', 'midtrans_method' => 'bca_va',
    ])->assertStatus(500);

    expect((float) $order->fresh()->grand_total)->toBe(1_020_000.0)
        ->and($order->fresh()->payment_method)->toBe('Transfer BCA');
});
