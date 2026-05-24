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
        Schema::create('featured_sections', function (Blueprint $table) {
            $table->ulid('id')->primary();

            // Pengaturan Teks
            $table->string('subtitle')->default('PENAWARAN TERBAIK');
            $table->string('title')->default('PRODUK UNGGULAN');

            // Pengaturan Navigasi
            $table->string('button_text')->default('LIHAT SEMUA PRODUK');
            $table->string('button_link')->default('/products');

            // Logika Konten
            $table->json('category_ids')->nullable(); // Menyimpan ID Kategori untuk Filter Tab
            $table->integer('max_display')->default(8);
            $table->boolean('is_active')->default(true);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('featured_sections');
    }
};
