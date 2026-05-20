<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('short_description', 500)->nullable()->after('description');
            $table->string('warranty', 100)->nullable()->after('short_description');
            $table->json('tags')->nullable()->after('warranty');
            $table->decimal('length', 8, 2)->nullable()->after('tags');
            $table->decimal('width', 8, 2)->nullable()->after('length');
            $table->decimal('height', 8, 2)->nullable()->after('width');
        });

        Schema::table('product_skus', function (Blueprint $table) {
            $table->decimal('cost_price', 15, 2)->nullable()->after('price');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['short_description', 'warranty', 'tags', 'length', 'width', 'height']);
        });

        Schema::table('product_skus', function (Blueprint $table) {
            $table->dropColumn('cost_price');
        });
    }
};
