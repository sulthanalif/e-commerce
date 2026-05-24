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
        Schema::create('brands', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name')->unique();
            $table->string('slug')->unique(); // Untuk URL ramah SEO: jaya-pc.com/brand/gigabyte
            $table->string('logo')->nullable(); // Path gambar logo (WebP via ImageHandler)

            $table->text('description')->nullable(); // Penjelasan singkat tentang brand
            $table->boolean('is_active')->default(true); // Kontrol cepat untuk tampil/sembunyi
            $table->integer('order')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('brands');
    }
};
