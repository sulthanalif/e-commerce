<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kategori/brand tambahan, khusus filter dan pencarian di toko. products.category_id
 * dan brand_id tetap yang utama: laporan, komisi, diskon, PC builder, dan SEO hanya
 * membaca yang utama, jadi produk tidak pernah terhitung dua kali di sana.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('category_product', function (Blueprint $table) {
            $table->foreignUlid('product_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('category_id')->constrained()->cascadeOnDelete();
            $table->primary(['product_id', 'category_id']);
            $table->index('category_id');
        });

        Schema::create('brand_product', function (Blueprint $table) {
            $table->foreignUlid('product_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('brand_id')->constrained()->cascadeOnDelete();
            $table->primary(['product_id', 'brand_id']);
            $table->index('brand_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('brand_product');
        Schema::dropIfExists('category_product');
    }
};
