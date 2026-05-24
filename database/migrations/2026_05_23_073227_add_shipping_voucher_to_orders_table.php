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
            $table->foreignUlid('shipping_voucher_id')
                ->nullable()
                ->after('voucher_discount')
                ->constrained('vouchers')
                ->onDelete('set null');
            $table->string('shipping_voucher_code')->nullable()->after('shipping_voucher_id');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['shipping_voucher_id']);
            $table->dropColumn(['shipping_voucher_id', 'shipping_voucher_code']);
        });
    }
};
