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
        Schema::table('partner_brand_sections', function (Blueprint $table) {
            $table->dropColumn('brand_ids');
            $table->foreignUlid('brand_id')->nullable()->constrained('brands')->nullOnDelete()->after('id');
            $table->json('product_ids')->nullable()->after('brand_id');
        });
    }

    public function down(): void
    {
        Schema::table('partner_brand_sections', function (Blueprint $table) {
            $table->dropForeign(['brand_id']);
            $table->dropColumn(['brand_id', 'product_ids']);
            $table->json('brand_ids')->nullable();
        });
    }
};
