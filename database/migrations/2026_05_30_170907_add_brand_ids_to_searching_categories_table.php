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
        Schema::table('searching_categories', function (Blueprint $table) {
            $table->json('brand_ids')->nullable()->after('child_category_ids');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('searching_categories', function (Blueprint $table) {
            $table->dropColumn('brand_ids');
        });
    }
};
