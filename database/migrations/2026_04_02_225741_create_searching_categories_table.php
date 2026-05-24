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
        Schema::create('searching_categories', function (Blueprint $table) {
            $table->ulid('id')->primary();

            // Pengaturan Teks (Sesuai gambar referensi)
            $table->string('subtitle')->default('JELAJAHI PRODUK');
            $table->string('title')->default('KATEGORI UTAMA');

            // Pengaturan Link "Semua Produk"
            $table->string('button_text')->default('SEMUA PRODUK');
            $table->string('button_link')->default('/products');

            // Pengaturan Fungsional
            $table->boolean('is_active')->default(true);
            $table->integer('max_display')->default(16); // Maksimal kategori yang tampil

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('searching_categories');
    }
};
