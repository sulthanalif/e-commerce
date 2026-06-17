<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            // Data produk sudah di-snapshot (product_name, sku_code, product_image, price_at_purchase)
            // sehingga FK ini bisa null saat produk dihapus tanpa merusak riwayat pesanan
            $table->dropForeign(['product_sku_id']);
            $table->char('product_sku_id', 26)->nullable()->change();
            $table->foreign('product_sku_id')
                ->references('id')
                ->on('product_skus')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropForeign(['product_sku_id']);
            $table->char('product_sku_id', 26)->nullable(false)->change();
            $table->foreign('product_sku_id')
                ->references('id')
                ->on('product_skus')
                ->onDelete('restrict');
        });
    }
};
