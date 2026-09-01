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
            $table->json('brand_ids')->nullable()->after('id');
        });

        // Migrate existing brand_id to brand_ids array
        \Illuminate\Support\Facades\DB::table('partner_brand_sections')
            ->whereNotNull('brand_id')
            ->get()
            ->each(function ($row) {
                \Illuminate\Support\Facades\DB::table('partner_brand_sections')
                    ->where('id', $row->id)
                    ->update(['brand_ids' => json_encode([$row->brand_id])]);
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('partner_brand_sections', function (Blueprint $table) {
            $table->dropColumn('brand_ids');
        });
    }
};
