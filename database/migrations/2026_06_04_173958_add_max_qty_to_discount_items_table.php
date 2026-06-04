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
        Schema::table('discount_items', function (Blueprint $table) {
            $table->unsignedInteger('max_qty')->nullable()->after('value');
        });
    }

    public function down(): void
    {
        Schema::table('discount_items', function (Blueprint $table) {
            $table->dropColumn('max_qty');
        });
    }
};
