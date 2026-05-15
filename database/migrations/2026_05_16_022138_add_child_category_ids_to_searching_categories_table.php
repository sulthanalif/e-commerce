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
            $table->json('child_category_ids')->nullable()->after('category_ids');
        });
    }

    public function down(): void
    {
        Schema::table('searching_categories', function (Blueprint $table) {
            $table->dropColumn('child_category_ids');
        });
    }
};
