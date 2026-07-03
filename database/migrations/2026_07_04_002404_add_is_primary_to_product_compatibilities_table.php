<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_compatibilities', function (Blueprint $table) {
            $table->boolean('is_primary')->default(true)->after('compatible_product_id');
        });
    }

    public function down(): void
    {
        Schema::table('product_compatibilities', function (Blueprint $table) {
            $table->dropColumn('is_primary');
        });
    }
};
