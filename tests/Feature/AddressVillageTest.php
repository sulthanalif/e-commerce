<?php

use App\Models\Address;
use App\Models\User;
use App\Services\ShipperService;
use Illuminate\Support\Facades\Http;

$addressPayload = [
    'label' => 'Rumah', 'receiver_name' => 'Budi', 'phone_number' => '081234567890',
    'province' => 'DKI Jakarta', 'city' => 'Kota Administrasi Jakarta Selatan',
    'district' => 'Kebayoran Baru', 'village' => 'Melawai', 'postal_code' => '12160',
    'full_address' => 'Jl. Test No. 1', 'shipper_area_id' => '4765',
];

it('menyimpan kelurahan saat menambah dan mengubah alamat', function () use ($addressPayload) {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('account.addresses.store'), $addressPayload)->assertSessionHasNoErrors()->assertRedirect();
    $address = Address::where('user_id', $user->id)->first();
    expect($address->village)->toBe('Melawai');

    $this->actingAs($user)->put(route('account.addresses.update', $address), [...$addressPayload, 'village' => 'Gunung']);
    expect($address->fresh()->village)->toBe('Gunung');
});

// Bentuk hasil /v3/location Shipper (dipersingkat).
$area = fn (int $id, string $village, string $district, string $city) => [
    'adm_level_3' => ['name' => $city], 'adm_level_4' => ['name' => $district],
    'adm_level_5' => ['id' => $id, 'name' => $village], 'adm_level_cur' => ['id' => $id],
];

it('memilih kelurahan yang cocok, bukan hasil pertama', function () use ($area) {
    Http::fake(['*/location*' => Http::response(['data' => [
        $area(12971, 'Cibinong', 'Gunung Sindur', 'Bogor, Kab.'),
        $area(12558, 'Nanggewer Mekar', 'Cibinong', 'Bogor, Kab.'),
        $area(12559, 'Nanggewer', 'Cibinong', 'Bogor, Kab.'),
        $area(12560, 'Cibinong', 'Cibinong', 'Bogor, Kab.'),
    ]])]);
    $s = app(ShipperService::class);

    expect($s->resolveAreaId('Nanggewer', 'Cibinong', 'Kabupaten Bogor'))->toBe('12559')
        ->and($s->resolveAreaId('Cibinong', 'Cibinong', 'Kabupaten Bogor'))->toBe('12560')
        ->and($s->resolveAreaId('Cibinong', 'Gunung Sindur', 'Kabupaten Bogor'))->toBe('12971');
});

it('mengabaikan beda spasi antara API wilayah dan Shipper', function () use ($area) {
    Http::fake(['*/location*' => Http::response(['data' => [
        $area(12260, 'Geger Kalong', 'Sukasari', 'Bandung, Kota'),
    ]])]);

    expect(app(ShipperService::class)->resolveAreaId('Gegerkalong', 'Sukasari', 'Kota Bandung'))->toBe('12260');
});

it('tidak menebak kalau tidak ada yang cocok', function () use ($area) {
    Http::fake(['*/location*' => Http::response(['data' => [
        $area(80654, 'Pasar Gambir', 'Tebing Tinggi Kota', 'Tebing Tinggi'),
    ]])]);

    expect(app(ShipperService::class)->resolveAreaId('Gambir', 'Gambir', 'Kota Administrasi Jakarta Pusat'))->toBeNull();
});
