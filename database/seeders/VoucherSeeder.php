<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Voucher;
use App\Models\VoucherUsage;
use Illuminate\Database\Seeder;

class VoucherSeeder extends Seeder
{
    public function run(): void
    {
        // Bersihkan data lama
        VoucherUsage::query()->delete();
        Voucher::query()->delete();

        $specificProducts = Product::limit(2)->pluck('id');

        $vouchers = [

            // ══════════════════════════════════════════════════════════════
            //  DISKON PRODUK — berbagai jenis nilai
            // ══════════════════════════════════════════════════════════════

            // 1. Persentase dengan cap maksimal
            [
                'code'                  => 'PERSEN-CAP',
                'name'                  => 'Diskon 20% (Maks. Rp 50.000)',
                'description'           => 'Diskon 20% dari subtotal, potongan maksimal Rp 50.000.',
                'type'                  => 'product_discount',
                'discount_type'         => 'percentage',
                'discount_value'        => 20,
                'max_discount'          => 50000,
                'min_order'             => null,
                'quota'                 => null,
                'per_user_limit'        => 0,
                'start_date'            => null,
                'end_date'              => null,
                'is_active'             => true,
                'never_ordered'         => false,
                'max_registration_days' => null,
                'products'              => [],
            ],

            // 2. Persentase tanpa cap
            [
                'code'                  => 'PERSEN-BEBAS',
                'name'                  => 'Diskon 10% Tanpa Batas',
                'description'           => 'Diskon 10% dari subtotal tanpa batas maksimal potongan.',
                'type'                  => 'product_discount',
                'discount_type'         => 'percentage',
                'discount_value'        => 10,
                'max_discount'          => null,
                'min_order'             => null,
                'quota'                 => null,
                'per_user_limit'        => 0,
                'start_date'            => null,
                'end_date'              => null,
                'is_active'             => true,
                'never_ordered'         => false,
                'max_registration_days' => null,
                'products'              => [],
            ],

            // 3. Nominal fixed
            [
                'code'                  => 'POTONGAN50RB',
                'name'                  => 'Potongan Rp 50.000',
                'description'           => 'Potongan langsung Rp 50.000 dari total belanja.',
                'type'                  => 'product_discount',
                'discount_type'         => 'fixed',
                'discount_value'        => 50000,
                'max_discount'          => null,
                'min_order'             => null,
                'quota'                 => null,
                'per_user_limit'        => 0,
                'start_date'            => null,
                'end_date'              => null,
                'is_active'             => true,
                'never_ordered'         => false,
                'max_registration_days' => null,
                'products'              => [],
            ],

            // 4. Dengan minimum order
            [
                'code'                  => 'MIN500RB',
                'name'                  => 'Diskon Rp 75.000 (Min. Rp 500.000)',
                'description'           => 'Potongan Rp 75.000 untuk belanja minimum Rp 500.000.',
                'type'                  => 'product_discount',
                'discount_type'         => 'fixed',
                'discount_value'        => 75000,
                'max_discount'          => null,
                'min_order'             => 500000,
                'quota'                 => null,
                'per_user_limit'        => 0,
                'start_date'            => null,
                'end_date'              => null,
                'is_active'             => true,
                'never_ordered'         => false,
                'max_registration_days' => null,
                'products'              => [],
            ],

            // ══════════════════════════════════════════════════════════════
            //  DISKON PRODUK — batasan kuota & per-user
            // ══════════════════════════════════════════════════════════════

            // 5. Flash sale — kuota terbatas
            [
                'code'                  => 'KUOTA10',
                'name'                  => 'Flash Sale 15% (10 Kode)',
                'description'           => 'Diskon 15% maks. Rp 100.000 untuk 10 pembeli pertama. Kuota terbatas!',
                'type'                  => 'product_discount',
                'discount_type'         => 'percentage',
                'discount_value'        => 15,
                'max_discount'          => 100000,
                'min_order'             => null,
                'quota'                 => 10,
                'per_user_limit'        => 1,
                'start_date'            => null,
                'end_date'              => null,
                'is_active'             => true,
                'never_ordered'         => false,
                'max_registration_days' => null,
                'products'              => [],
            ],

            // 6. 1x per akun
            [
                'code'                  => 'SEKALI-PAKAI',
                'name'                  => 'Diskon 25% (1x Per Akun)',
                'description'           => 'Diskon 25% maks. Rp 100.000. Hanya bisa digunakan 1 kali per akun.',
                'type'                  => 'product_discount',
                'discount_type'         => 'percentage',
                'discount_value'        => 25,
                'max_discount'          => 100000,
                'min_order'             => null,
                'quota'                 => null,
                'per_user_limit'        => 1,
                'start_date'            => null,
                'end_date'              => null,
                'is_active'             => true,
                'never_ordered'         => false,
                'max_registration_days' => null,
                'products'              => [],
            ],

            // ══════════════════════════════════════════════════════════════
            //  DISKON PRODUK — khusus pengguna baru
            // ══════════════════════════════════════════════════════════════

            // 7. never_ordered saja (belum pernah order terkonfirmasi)
            [
                'code'                  => 'FIRSTORDER',
                'name'                  => 'Diskon Order Pertama 30%',
                'description'           => 'Khusus untuk kamu yang baru pertama kali berbelanja. Diskon 30% maks. Rp 150.000!',
                'type'                  => 'product_discount',
                'discount_type'         => 'percentage',
                'discount_value'        => 30,
                'max_discount'          => 150000,
                'min_order'             => null,
                'quota'                 => null,
                'per_user_limit'        => 1,
                'start_date'            => null,
                'end_date'              => null,
                'is_active'             => true,
                'never_ordered'         => true,
                'max_registration_days' => null,
                'products'              => [],
            ],

            // 8. max_registration_days saja (daftar dalam 30 hari)
            [
                'code'                  => 'NEWMEMBER',
                'name'                  => 'Welcome! Diskon Member Baru',
                'description'           => 'Selamat datang! Potongan Rp 30.000 khusus member yang bergabung dalam 30 hari terakhir. Min. belanja Rp 100.000.',
                'type'                  => 'product_discount',
                'discount_type'         => 'fixed',
                'discount_value'        => 30000,
                'max_discount'          => null,
                'min_order'             => 100000,
                'quota'                 => null,
                'per_user_limit'        => 1,
                'start_date'            => null,
                'end_date'              => null,
                'is_active'             => true,
                'never_ordered'         => false,
                'max_registration_days' => 30,
                'products'              => [],
            ],

            // 9. Kombinasi: never_ordered + max_registration_days (7 hari)
            [
                'code'                  => 'WELCOME7',
                'name'                  => 'Spesial Pendaftar Baru 7 Hari',
                'description'           => 'Diskon 20% khusus member baru (daftar ≤7 hari) yang belum pernah bertransaksi.',
                'type'                  => 'product_discount',
                'discount_type'         => 'percentage',
                'discount_value'        => 20,
                'max_discount'          => 50000,
                'min_order'             => null,
                'quota'                 => null,
                'per_user_limit'        => 1,
                'start_date'            => null,
                'end_date'              => null,
                'is_active'             => true,
                'never_ordered'         => true,
                'max_registration_days' => 7,
                'products'              => [],
            ],

            // ══════════════════════════════════════════════════════════════
            //  DISKON PRODUK — produk tertentu
            // ══════════════════════════════════════════════════════════════

            // 10. Produk spesifik
            [
                'code'                  => 'PRODUK-SPESIFIK',
                'name'                  => 'Diskon Produk Pilihan 20%',
                'description'           => 'Diskon 20% hanya berlaku untuk produk-produk tertentu yang sudah dipilih.',
                'type'                  => 'product_discount',
                'discount_type'         => 'percentage',
                'discount_value'        => 20,
                'max_discount'          => 200000,
                'min_order'             => null,
                'quota'                 => null,
                'per_user_limit'        => 0,
                'start_date'            => null,
                'end_date'              => null,
                'is_active'             => true,
                'never_ordered'         => false,
                'max_registration_days' => null,
                'products'              => $specificProducts->toArray(),
            ],

            // ══════════════════════════════════════════════════════════════
            //  DISKON ONGKIR — gratis ongkir (fixed = 0)
            // ══════════════════════════════════════════════════════════════

            // 11. Gratis ongkir tanpa syarat
            [
                'code'                  => 'GRATISONGKIR',
                'name'                  => 'Gratis Ongkos Kirim',
                'description'           => 'Gratis ongkir ke seluruh wilayah Indonesia tanpa minimum pembelian.',
                'type'                  => 'shipping_discount',
                'discount_type'         => 'fixed',
                'discount_value'        => 0,
                'max_discount'          => null,
                'min_order'             => null,
                'quota'                 => null,
                'per_user_limit'        => 0,
                'start_date'            => null,
                'end_date'              => null,
                'is_active'             => true,
                'never_ordered'         => false,
                'max_registration_days' => null,
                'products'              => [],
            ],

            // 12. Gratis ongkir dengan minimum order
            [
                'code'                  => 'ONGKIRMIN300',
                'name'                  => 'Gratis Ongkir Min. Rp 300.000',
                'description'           => 'Bebas ongkir untuk pembelian minimal Rp 300.000.',
                'type'                  => 'shipping_discount',
                'discount_type'         => 'fixed',
                'discount_value'        => 0,
                'max_discount'          => null,
                'min_order'             => 300000,
                'quota'                 => null,
                'per_user_limit'        => 0,
                'start_date'            => null,
                'end_date'              => null,
                'is_active'             => true,
                'never_ordered'         => false,
                'max_registration_days' => null,
                'products'              => [],
            ],

            // ══════════════════════════════════════════════════════════════
            //  DISKON ONGKIR — potongan persentase (BARU)
            // ══════════════════════════════════════════════════════════════

            // 13. Potongan ongkir 50% (persentase tanpa cap)
            [
                'code'                  => 'ONGKIR50PCT',
                'name'                  => 'Diskon Ongkir 50%',
                'description'           => 'Hemat 50% biaya pengiriman untuk semua pesanan tanpa minimum.',
                'type'                  => 'shipping_discount',
                'discount_type'         => 'percentage',
                'discount_value'        => 50,
                'max_discount'          => null,
                'min_order'             => null,
                'quota'                 => null,
                'per_user_limit'        => 0,
                'start_date'            => null,
                'end_date'              => null,
                'is_active'             => true,
                'never_ordered'         => false,
                'max_registration_days' => null,
                'products'              => [],
            ],

            // 14. Potongan ongkir persentase dengan cap & min order
            [
                'code'                  => 'ONGKIRPCT-CAP',
                'name'                  => 'Diskon Ongkir 30% (Maks. Rp 20.000)',
                'description'           => 'Potongan ongkir 30% maks. Rp 20.000. Min. belanja Rp 200.000.',
                'type'                  => 'shipping_discount',
                'discount_type'         => 'percentage',
                'discount_value'        => 30,
                'max_discount'          => 20000,
                'min_order'             => 200000,
                'quota'                 => null,
                'per_user_limit'        => 0,
                'start_date'            => null,
                'end_date'              => null,
                'is_active'             => true,
                'never_ordered'         => false,
                'max_registration_days' => null,
                'products'              => [],
            ],

            // ══════════════════════════════════════════════════════════════
            //  DISKON ONGKIR — potongan nominal fixed (BARU)
            // ══════════════════════════════════════════════════════════════

            // 15. Potongan ongkir nominal Rp 15.000
            [
                'code'                  => 'POTONGONGKIR',
                'name'                  => 'Potongan Ongkir Rp 15.000',
                'description'           => 'Hemat Rp 15.000 dari biaya pengiriman untuk semua pesanan.',
                'type'                  => 'shipping_discount',
                'discount_type'         => 'fixed',
                'discount_value'        => 15000,
                'max_discount'          => null,
                'min_order'             => null,
                'quota'                 => null,
                'per_user_limit'        => 0,
                'start_date'            => null,
                'end_date'              => null,
                'is_active'             => true,
                'never_ordered'         => false,
                'max_registration_days' => null,
                'products'              => [],
            ],

            // 16. Potongan ongkir nominal + per-user limit
            [
                'code'                  => 'ONGKIR1X',
                'name'                  => 'Gratis Ongkir 1x Per Akun',
                'description'           => 'Dapatkan gratis ongkir sekali seumur hidup akun. Tidak ada minimum pembelian.',
                'type'                  => 'shipping_discount',
                'discount_type'         => 'fixed',
                'discount_value'        => 0,
                'max_discount'          => null,
                'min_order'             => null,
                'quota'                 => null,
                'per_user_limit'        => 1,
                'start_date'            => null,
                'end_date'              => null,
                'is_active'             => true,
                'never_ordered'         => false,
                'max_registration_days' => null,
                'products'              => [],
            ],

            // ══════════════════════════════════════════════════════════════
            //  VOUCHER TERBATAS WAKTU
            // ══════════════════════════════════════════════════════════════

            // 17. Harbolnas (start & end date di masa depan)
            [
                'code'                  => 'HARBOLNAS',
                'name'                  => 'Harbolnas 12.12 — Diskon 35%',
                'description'           => 'Promo hari belanja online nasional! Diskon 35% maks. Rp 200.000. Berlaku 12–13 Desember.',
                'type'                  => 'product_discount',
                'discount_type'         => 'percentage',
                'discount_value'        => 35,
                'max_discount'          => 200000,
                'min_order'             => 200000,
                'quota'                 => 500,
                'per_user_limit'        => 1,
                'start_date'            => now()->setMonth(12)->setDay(12)->startOfDay(),
                'end_date'              => now()->setMonth(12)->setDay(13)->endOfDay(),
                'is_active'             => true,
                'never_ordered'         => false,
                'max_registration_days' => null,
                'products'              => [],
            ],

            // 18. Voucher expired (sudah lewat end_date)
            [
                'code'                  => 'EXPIRED',
                'name'                  => 'Promo Lebaran (Sudah Berakhir)',
                'description'           => 'Promo hari raya yang sudah berakhir. Tidak bisa digunakan.',
                'type'                  => 'product_discount',
                'discount_type'         => 'fixed',
                'discount_value'        => 100000,
                'max_discount'          => null,
                'min_order'             => null,
                'quota'                 => null,
                'per_user_limit'        => 0,
                'start_date'            => now()->subDays(30),
                'end_date'              => now()->subDays(1),
                'is_active'             => true,
                'never_ordered'         => false,
                'max_registration_days' => null,
                'products'              => [],
            ],

            // ══════════════════════════════════════════════════════════════
            //  VOUCHER TIDAK AKTIF
            // ══════════════════════════════════════════════════════════════

            // 19. Voucher non-aktif (is_active = false)
            [
                'code'                  => 'NONAKTIF',
                'name'                  => 'Voucher Tidak Aktif (Contoh)',
                'description'           => 'Voucher ini sengaja dinonaktifkan sebagai contoh status is_active = false.',
                'type'                  => 'product_discount',
                'discount_type'         => 'fixed',
                'discount_value'        => 50000,
                'max_discount'          => null,
                'min_order'             => null,
                'quota'                 => null,
                'per_user_limit'        => 0,
                'start_date'            => null,
                'end_date'              => null,
                'is_active'             => false,
                'never_ordered'         => false,
                'max_registration_days' => null,
                'products'              => [],
            ],

        ];

        $count = 0;
        foreach ($vouchers as $data) {
            $productIds = $data['products'];
            unset($data['products']);

            $voucher = Voucher::create($data);

            if (! empty($productIds)) {
                $voucher->products()->sync($productIds);
            }
            $count++;
        }

        $this->command->info("VoucherSeeder: {$count} voucher berhasil di-seed.");
        $this->command->table(
            ['Kode', 'Tipe', 'Diskon', 'Syarat'],
            collect($vouchers)->map(fn ($v) => [
                $v['code'],
                $v['type'] === 'product_discount' ? 'Produk' : 'Ongkir',
                $v['discount_type'] === 'percentage' ? $v['discount_value'] . '%' : 'Rp ' . number_format((float)$v['discount_value'], 0, ',', '.'),
                collect([
                    $v['never_ordered'] ? 'never_ordered' : null,
                    $v['max_registration_days'] ? "reg≤{$v['max_registration_days']}hr" : null,
                    $v['min_order'] ? 'min'.number_format((float)$v['min_order']/1000,0).'rb' : null,
                    $v['quota'] ? "kuota={$v['quota']}" : null,
                    $v['per_user_limit'] > 0 ? "{$v['per_user_limit']}x/user" : null,
                    ! $v['is_active'] ? 'NONAKTIF' : null,
                ])->filter()->implode(' | ') ?: '-',
            ])->toArray()
        );
    }
}
