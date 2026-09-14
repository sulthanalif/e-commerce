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
