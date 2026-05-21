<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('online_code', 30)->nullable()->unique()->after('product_code');
        });

        Schema::table('product_skus', function (Blueprint $table) {
            $table->decimal('length', 8, 2)->nullable()->after('weight');
            $table->decimal('width', 8, 2)->nullable()->after('length');
            $table->decimal('height', 8, 2)->nullable()->after('width');
        });

        // Backfill product_code for products that don't have one
        DB::table('products')->whereNull('product_code')->orderBy('id')->each(function ($product) {
            do {
                $code = 'PRD-' . strtoupper(Str::random(6));
            } while (DB::table('products')->where('product_code', $code)->exists());

            DB::table('products')->where('id', $product->id)->update(['product_code' => $code]);
        });

        // Generate online_code for all existing products
        DB::table('products')->orderBy('id')->each(function ($product) {
            do {
                $code = 'OL-' . strtoupper(Str::random(8));
            } while (DB::table('products')->where('online_code', $code)->exists());

            DB::table('products')->where('id', $product->id)->update(['online_code' => $code]);
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('online_code');
        });

        Schema::table('product_skus', function (Blueprint $table) {
            $table->dropColumn(['length', 'width', 'height']);
        });
    }
};
