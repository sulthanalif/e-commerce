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
        Schema::create('footers', function (Blueprint $table) {
            $table->ulid('id')->primary();
            // 1. Identitas & Deskripsi
            $table->string('logo')->nullable();
            $table->text('description')->nullable();

            // 2. Media Sosial (JSON: [{icon: 'facebook', link: '...'}] )
            $table->json('social_links')->nullable();

            // 3. Informasi Kontak
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('opening_hours')->nullable();
            $table->string('address')->nullable();

            // 4. Navigasi Menu (JSON: [{title: 'GAMING PC', links: [{label: '...', url: '...'}]}] )
            $table->json('menu_columns')->nullable();

            // 5. Brand Partner Selection (Hanya menyimpan ID dari Model Brand)
            $table->json('brand_ids')->nullable();

            // 6. Baris Bawah (Copyright & Policies)
            $table->string('copyright')->default('© 2025 Jaya PC. All rights reserved.');
            $table->json('policy_links')->nullable(); // [{label: 'Kebijakan Privasi', url: '...'}]
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('footers');
    }
};
