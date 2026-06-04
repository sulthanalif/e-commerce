<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pc_package_items', function (Blueprint $table) {
            $table->dropForeign(['product_id']);
            $table->dropColumn('product_id');
            $table->foreignUlid('product_sku_id')->after('package_id')->constrained('product_skus')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pc_package_items', function (Blueprint $table) {
            $table->dropForeign(['product_sku_id']);
            $table->dropColumn('product_sku_id');
            $table->foreignUlid('product_id')->after('package_id')->constrained('products')->cascadeOnDelete();
        });
    }
};
