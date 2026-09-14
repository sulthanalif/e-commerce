<?php

use App\Services\ShipperService;

// Angka diambil dari hasil UAT sandbox 14 Sep 2026 (SiCepat REG, rate_id 58).
// Di atas threshold: final_price 11000 = ongkir 8000 + asuransi 3000 (must_use_insurance true).
// Di bawah threshold: final_price 8000, asuransi 250 baru muncul setelah order dibuat.

it('menambahkan biaya asuransi saat pembeli yang menanggung', function () {
    expect(ShipperService::buyerPrice(11000, 3000, true, true))->toBe(11000.0)  // sudah termasuk
        ->and(ShipperService::buyerPrice(8000, 250, false, true))->toBe(8250.0); // harus ditambah
});

it('mengeluarkan biaya asuransi saat toko yang menanggung', function () {
    expect(ShipperService::buyerPrice(11000, 3000, true, false))->toBe(8000.0)
        ->and(ShipperService::buyerPrice(8000, 250, false, false))->toBe(8000.0);
});

// Kode dari daftar resmi Shipper Status (external_status pada webhook).
it('memetakan kode status Shipper ke status order', function () {
    expect(ShipperService::mapShipperStatusCode(1000))->toBeNull()          // dipersiapkan
        ->and(ShipperService::mapShipperStatusCode(1001))->toBeNull()       // penjemputan diajukan
        ->and(ShipperService::mapShipperStatusCode(1020))->toBe('shipping') // sedang dijemput
        ->and(ShipperService::mapShipperStatusCode(1180))->toBe('shipping') // dalam perjalanan
        ->and(ShipperService::mapShipperStatusCode(1420))->toBe('shipping') // retur
        ->and(ShipperService::mapShipperStatusCode(2000))->toBe('completed')
        ->and(ShipperService::mapShipperStatusCode(2010))->toBe('completed')
        ->and(ShipperService::mapShipperStatusCode(3000))->toBe('completed')
        ->and(ShipperService::mapShipperStatusCode(999))->toBe('cancelled');
});

it('tidak menutup order yang gagal kirim atau hilang', function () {
    expect(ShipperService::mapShipperStatusCode(1370))->toBe('shipping')
        ->and(ShipperService::mapShipperStatusCode(1380))->toBe('shipping');
});
