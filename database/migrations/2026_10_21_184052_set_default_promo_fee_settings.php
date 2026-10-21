<?php

use App\Models\StoreSetting;
use Illuminate\Database\Migrations\Migration;

/**
 * Nominal awal sesuai aturan bisnis (biaya layanan, tambahan ongkir Shipper, gratis ongkir kurir
 * toko Jakarta). Hanya mengisi yang belum ada atau masih 0, jadi nilai yang sudah diatur admin aman.
 */
return new class extends Migration
{
    private const DEFAULTS = [
        'service_fee'                      => '5000',
        'handling_fee'                     => '2000',
        'internal_delivery_free_min_order' => '5000000',
    ];

    public function up(): void
    {
        foreach (self::DEFAULTS as $key => $value) {
            if ((float) StoreSetting::get($key, 0) == 0) {
                StoreSetting::set($key, $value);
            }
        }

        // Kurir toko untuk Jakarta, tapi jangan ubah area kalau kurir toko sudah dipakai.
        $enabled = filter_var(StoreSetting::get('internal_delivery_enabled', '0'), FILTER_VALIDATE_BOOLEAN);
        $cities  = json_decode(StoreSetting::get('internal_delivery_cities', '[]'), true) ?: [];
        if (! $enabled && StoreSetting::get('internal_delivery_area', 'all') === 'all' && ! $cities) {
            StoreSetting::set('internal_delivery_area', 'manual');
            StoreSetting::set('internal_delivery_cities', json_encode(['Jakarta']));
        }
    }

    public function down(): void
    {
        // Data setelan; tidak dibalik supaya nilai yang sudah diubah admin tidak hilang.
    }
};
