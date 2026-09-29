<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // bill_no yang aktif di Faspay: order_number, atau order_number-<timestamp> setelah transaksi diperbarui.
            $table->string('faspay_bill_no', 32)->nullable()->after('selected_midtrans_method');
            $table->string('faspay_trx_id', 32)->nullable()->after('faspay_bill_no');
            $table->text('faspay_redirect_url')->nullable()->after('faspay_trx_id');
            $table->string('faspay_payment_channel', 64)->nullable()->after('faspay_redirect_url');
            $table->timestamp('faspay_expired_at')->nullable()->after('faspay_payment_channel');
            $table->index('faspay_bill_no');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['faspay_bill_no']);
            $table->dropColumn(['faspay_bill_no', 'faspay_trx_id', 'faspay_redirect_url', 'faspay_payment_channel', 'faspay_expired_at']);
        });
    }
};
