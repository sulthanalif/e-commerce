<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('partner_brand_sections', function (Blueprint $table) {
            $table->json('pinned_product_ids')->nullable()->after('product_ids');
        });
    }

    public function down(): void
    {
        Schema::table('partner_brand_sections', function (Blueprint $table) {
            $table->dropColumn('pinned_product_ids');
        });
    }
};
