<?php

use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    foreach (['order-page', 'order-update-status'] as $p) {
        Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
    }
    $this->admin = User::factory()->create();
    $this->admin->givePermissionTo(['order-page', 'order-update-status']);

    $this->order = Order::create([
        'order_number' => 'T-CANCEL-1', 'total_product_price' => 500000, 'shipping_cost' => 10000,
        'grand_total' => 510000, 'status' => 'processing', 'payment_method' => 'bank_transfer',
        'shipper_order_id' => 'SHP123', 'courier' => 'jne',
    ]);
});

$cancel = fn ($test) => $test->actingAs($test->admin)
    ->patch(route('transactions.orders.update-status', $test->order->id), ['status' => 'cancelled']);

it('membatalkan order di Shipper saat admin membatalkan', function () use ($cancel) {
    Http::fake(['*/order/SHP123' => Http::response(['data' => ['cancel_order' => ['cancel' => true]]])]);

    $cancel($this);

    Http::assertSent(fn ($r) => $r->method() === 'DELETE' && str_ends_with($r->url(), '/order/SHP123'));
    expect($this->order->fresh()->status)->toBe('cancelled');
});

it('tidak membatalkan order lokal kalau Shipper menolak', function () use ($cancel) {
    Http::fake([
        '*/order/SHP123' => Http::sequence()
            ->push(['metadata' => ['errors' => [['code' => 25002, 'message' => 'Order Cannot Be Canceled.']]]], 400)
            ->push(['data' => ['trackings' => [['shipper_status' => ['code' => 1190]]]]]),
    ]);

    $cancel($this)->assertSessionHas('error');

    expect($this->order->fresh()->status)->toBe('processing');
});

it('tetap membatalkan kalau order sudah batal di Shipper', function () use ($cancel) {
    Http::fake([
        '*/order/SHP123' => Http::sequence()
            ->push(['metadata' => ['errors' => [['code' => 25002, 'message' => 'Order Cannot Be Canceled.']]]], 400)
            ->push(['data' => ['trackings' => [['shipper_status' => ['code' => 999]]]]]),
    ]);

    $cancel($this);

    expect($this->order->fresh()->status)->toBe('cancelled');
});
