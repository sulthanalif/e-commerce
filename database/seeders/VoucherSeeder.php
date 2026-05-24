<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Voucher;
use Illuminate\Database\Seeder;

class VoucherSeeder extends Seeder
{
    public function run(): void
    {
        // Ambil 2 produk pertama untuk kasus voucher produk spesifik
        $specificProducts = Product::limit(2)->pluck('id');

        $vouchers = [

            // ── 1. Diskon produk — persentase dengan cap maksimal ────────────
            [
                'code'                 => 'PERSEN-CAP',
                'name'                 => 'Diskon 20% (Maks. Rp 50.000)',
                'description'          => 'Diskon 20% dari subtotal, potongan maksimal Rp 50.000.',
                'type'                 => 'product_discount',
                'discount_type'        => 'percentage',
                'discount_value'       => 20,
                'max_discount'         => 50000,
                'min_order'            => null,
                'quota'                => null,
                'per_user_limit'       => 0,
                'start_date'           => null,
                'end_date'             => null,
                'is_active'            => true,
                'never_ordered'        => false,
                'max_registration_days'=> null,
                'products'             => [],
            ],

            // ── 2. Diskon produk — persentase tanpa cap ──────────────────────
            [
                'code'                 => 'PERSEN-BEBAS',
                'name'                 => 'Diskon 10% Tanpa Batas',
                'description'          => 'Diskon 10% dari subtotal tanpa batas maksimal potongan.',
                'type'                 => 'product_discount',
                'discount_type'        => 'percentage',
                'discount_value'       => 10,
                'max_discount'         => null,
                'min_order'            => null,
                'quota'                => null,
                'per_user_limit'       => 0,
                'start_date'           => null,
                'end_date'             => null,
                'is_active'            => true,
                'never_ordered'        => false,
                'max_registration_days'=> null,
                'products'             => [],
            ],

            // ── 3. Diskon produk — nominal fixed ─────────────────────────────
            [
                'code'                 => 'POTONGAN50RB',
                'name'                 => 'Potongan Rp 50.000',
                'description'          => 'Potongan langsung Rp 50.000 dari total belanja.',
                'type'                 => 'product_discount',
                'discount_type'        => 'fixed',
                'discount_value'       => 50000,
                'max_discount'         => null,
                'min_order'            => null,
                'quota'                => null,
                'per_user_limit'       => 0,
                'start_date'           => null,
                'end_date'             => null,
                'is_active'            => true,
                'never_ordered'        => false,
                'max_registration_days'=> null,
                'products'             => [],
            ],

            // ── 4. Diskon produk — dengan minimum order ───────────────────────
            [
                'code'                 => 'MIN500RB',
                'name'                 => 'Diskon Rp 75.000 (Min. Rp 500.000)',
                'description'          => 'Potongan Rp 75.000 untuk belanja minimum Rp 500.000.',
                'type'                 => 'product_discount',
                'discount_type'        => 'fixed',
                'discount_value'       => 75000,
                'max_discount'         => null,
                'min_order'            => 500000,
                'quota'                => null,
                'per_user_limit'       => 0,
                'start_date'           => null,
                'end_date'             => null,
                'is_active'            => true,
                'never_ordered'        => false,
                'max_registration_days'=> null,
                'products'             => [],
            ],

            // ── 5. Diskon produk — kuota terbatas ────────────────────────────
            [
                'code'                 => 'KUOTA10',
                'name'                 => 'Flash Sale 15% (10 Kode)',
                'description'          => 'Diskon 15% untuk 10 pembeli pertama. Kuota terbatas!',
                'type'                 => 'product_discount',
                'discount_type'        => 'percentage',
                'discount_value'       => 15,
                'max_discount'         => 100000,
                'min_order'            => null,
                'quota'                => 10,
                'per_user_limit'       => 0,
                'start_date'           => null,
                'end_date'             => null,
                'is_active'            => true,
                'never_ordered'        => false,
                'max_registration_days'=> null,
                'products'             => [],
            ],

            // ── 6. Diskon produk — batas sekali pakai per user ────────────────
            [
                'code'                 => 'SEKALI-PAKAI',
                'name'                 => 'Diskon 25% (1x Per Akun)',
                'description'          => 'Diskon 25% maksimal Rp 100.000. Hanya bisa digunakan 1 kali per akun.',
                'type'                 => 'product_discount',
                'discount_type'        => 'percentage',
                'discount_value'       => 25,
                'max_discount'         => 100000,
                'min_order'            => null,
                'quota'                => null,
                'per_user_limit'       => 1,
                'start_date'           => null,
                'end_date'             => null,
                'is_active'            => true,
                'never_ordered'        => false,
                'max_registration_days'=> null,
                'products'             => [],
            ],

            // ── 7. Diskon produk — khusus user yang belum pernah order ────────
            [
                'code'                 => 'FIRSTORDER',
                'name'                 => 'Diskon Order Pertama 30%',
                'description'          => 'Khusus untuk kamu yang baru pertama kali berbelanja. Diskon 30% maks. Rp 150.000!',
                'type'                 => 'product_discount',
                'discount_type'        => 'percentage',
                'discount_value'       => 30,
                'max_discount'         => 150000,
                'min_order'            => null,
                'quota'                => null,
                'per_user_limit'       => 1,
                'start_date'           => null,
                'end_date'             => null,
                'is_active'            => true,
                'never_ordered'        => true,
                'max_registration_days'=> null,
                'products'             => [],
            ],

            // ── 8. Diskon produk — khusus user baru (daftar maks 30 hari) ────
            [
                'code'                 => 'NEWMEMBER',
                'name'                 => 'Welcome! Diskon Member Baru',
                'description'          => 'Selamat datang! Potongan Rp 30.000 khusus untuk member yang baru bergabung dalam 30 hari terakhir.',
                'type'                 => 'product_discount',
                'discount_type'        => 'fixed',
                'discount_value'       => 30000,
                'max_discount'         => null,
                'min_order'            => 100000,
                'quota'                => null,
                'per_user_limit'       => 1,
                'start_date'           => null,
                'end_date'             => null,
                'is_active'            => true,
                'never_ordered'        => false,
                'max_registration_days'=> 30,
                'products'             => [],
            ],

            // ── 9. Diskon produk — produk spesifik ───────────────────────────
            [
                'code'                 => 'PRODUK-SPESIFIK',
                'name'                 => 'Diskon Produk Pilihan 20%',
                'description'          => 'Diskon 20% hanya berlaku untuk produk-produk tertentu yang sudah dipilih.',
                'type'                 => 'product_discount',
                'discount_type'        => 'percentage',
                'discount_value'       => 20,
                'max_discount'         => 200000,
                'min_order'            => null,
                'quota'                => null,
                'per_user_limit'       => 0,
                'start_date'           => null,
                'end_date'             => null,
                'is_active'            => true,
                'never_ordered'        => false,
                'max_registration_days'=> null,
                'products'             => $specificProducts->toArray(),
            ],

            // ── 10. Gratis ongkir — tanpa syarat ─────────────────────────────
            [
                'code'                 => 'GRATISONGKIR',
                'name'                 => 'Gratis Ongkos Kirim',
                'description'          => 'Gratis ongkir ke seluruh wilayah Indonesia tanpa minimum pembelian.',
                'type'                 => 'shipping_discount',
                'discount_type'        => 'fixed',
                'discount_value'       => 0,
                'max_discount'         => null,
                'min_order'            => null,
                'quota'                => null,
                'per_user_limit'       => 0,
                'start_date'           => null,
                'end_date'             => null,
                'is_active'            => true,
                'never_ordered'        => false,
                'max_registration_days'=> null,
                'products'             => [],
            ],

            // ── 11. Gratis ongkir — dengan minimum order ──────────────────────
            [
                'code'                 => 'ONGKIRMIN300',
                'name'                 => 'Gratis Ongkir Min. Rp 300.000',
                'description'          => 'Bebas ongkir untuk pembelian minimal Rp 300.000.',
                'type'                 => 'shipping_discount',
                'discount_type'        => 'fixed',
                'discount_value'       => 0,
                'max_discount'         => null,
                'min_order'            => 300000,
                'quota'                => null,
                'per_user_limit'       => 0,
                'start_date'           => null,
                'end_date'             => null,
                'is_active'            => true,
                'never_ordered'        => false,
                'max_registration_days'=> null,
                'products'             => [],
            ],

            // ── 12. Voucher time-limited (ada start & end date) ───────────────
            [
                'code'                 => 'HARBOLNAS',
                'name'                 => 'Harbolnas 12.12 — Diskon 35%',
                'description'          => 'Promo hari belanja online nasional! Diskon 35% maks. Rp 200.000. Berlaku 12–13 Desember.',
                'type'                 => 'product_discount',
                'discount_type'        => 'percentage',
                'discount_value'       => 35,
                'max_discount'         => 200000,
                'min_order'            => 200000,
                'quota'                => 500,
                'per_user_limit'       => 1,
                'start_date'           => now()->setMonth(12)->setDay(12)->startOfDay(),
                'end_date'             => now()->setMonth(12)->setDay(13)->endOfDay(),
                'is_active'            => true,
                'never_ordered'        => false,
                'max_registration_days'=> null,
                'products'             => [],
            ],

            // ── 13. Voucher non-aktif ─────────────────────────────────────────
            [
                'code'                 => 'NONAKTIF',
                'name'                 => 'Voucher Tidak Aktif (Contoh)',
                'description'          => 'Voucher ini sengaja dinonaktifkan sebagai contoh status is_active = false.',
                'type'                 => 'product_discount',
                'discount_type'        => 'fixed',
                'discount_value'       => 50000,
                'max_discount'         => null,
                'min_order'            => null,
                'quota'                => null,
                'per_user_limit'       => 0,
                'start_date'           => null,
                'end_date'             => null,
                'is_active'            => false,
                'never_ordered'        => false,
                'max_registration_days'=> null,
                'products'             => [],
            ],

        ];

        foreach ($vouchers as $data) {
            $productIds = $data['products'];
            unset($data['products']);

            $voucher = Voucher::firstOrCreate(['code' => $data['code']], $data);

            if (! empty($productIds)) {
                $voucher->products()->sync($productIds);
            }
        }

        $this->command->info('VoucherSeeder: 13 voucher seeded — semua kasus konfigurasi tercakup.');
    }
}
