<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Hapus semua data transaksi (order & turunannya) tanpa menyentuh master data
 * seperti produk, user, voucher, atau affiliate.
 *
 * Jalankan: php artisan db:seed --class=ResetTransactionSeeder
 */
class ResetTransactionSeeder extends Seeder
{
    /** Urutan dari anak ke induk (walau FK dimatikan, biar jelas dibaca). */
    private const TABLES = [
        'affiliate_commission_items',
        'affiliate_commissions',
        'affiliate_withdrawals',
        'user_points',
        'voucher_usages',
        'order_status_histories',
        'order_items',
        'orders',
    ];

    public function run(): void
    {
        if (app()->isProduction() && ! $this->command->confirm('Database PRODUCTION — hapus semua data transaksi?', false)) {
            $this->command->warn('Dibatalkan.');

            return;
        }

        // Review yang lahir dari order ikut dihapus; review manual/seeder tetap aman.
        $deletedReviews = DB::table('product_reviews')->whereNotNull('order_item_id')->delete();

        Schema::withoutForeignKeyConstraints(function () {
            foreach (self::TABLES as $table) {
                DB::table($table)->truncate();
            }
        });

        DB::table('vouchers')->update(['used_count' => 0]);

        $this->command->info('Data transaksi direset: '.implode(', ', self::TABLES).", product_reviews ({$deletedReviews})");
        $this->command->info('Voucher used_count dikembalikan ke 0.');
    }
}
