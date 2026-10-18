<?php

use App\Models\StoreSetting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

$rates = fn ($test, ?string $areaId) => $test->postJson(route('checkout.shipping-rates'), [
    'destination_area_id' => $areaId, 'weight' => 0.5, 'item_value' => 500000,
]);

beforeEach(function () {
    StoreSetting::set('shipper_origin_area_id', '4828');
    StoreSetting::set('active_couriers', json_encode(['58']));
    StoreSetting::set('internal_delivery_enabled', '0');
});

it('tidak memberi tarif cadangan untuk alamat tanpa area Shipper', function () use ($rates) {
    Http::fake();

    $rates($this, null)->assertOk()
        ->assertJsonPath('rates', [])
        ->assertJsonPath('message', fn ($m) => str_contains($m, 'pilih ulang kecamatan serta kelurahan'));

    Http::assertNothingSent();
});

it('tidak memberi tarif cadangan saat Shipper error', function () use ($rates) {
    Http::fake(fn () => throw new ConnectionException('Shipper down'));

    $rates($this, '12260')->assertOk()
        ->assertJsonPath('rates', [])
        ->assertJsonPath('message', 'Belum ada kurir yang tersedia untuk alamat ini.');
});

it('tetap memakai tarif cadangan kalau Shipper belum dikonfigurasi', function () use ($rates) {
    StoreSetting::where('key', 'shipper_origin_area_id')->delete();

    expect($rates($this, '12260')->assertOk()->json('rates'))->not->toBeEmpty();
});
