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
        Schema::create('why_choose_us', function (Blueprint $table) {
            $table->ulid('id')->primary();
            // Konten Utama (Kiri)
            $table->string('subtitle')->default('KEUNGGULAN KAMI');
            $table->string('title')->default('KENAPA PILIH JAYA PC?');
            $table->text('description')->nullable();

            /** * Fitur (List Keunggulan)
             * Disimpan dalam format JSON: [{icon: '', title: '', description: ''}]
             */
            $table->json('features')->nullable();

            // Media & Konsultasi (Kanan)
            $table->string('image')->nullable();
            $table->string('consultation_title')->default('KONSULTASI GRATIS VIA WHATSAPP');
            $table->string('consultation_description')->nullable();
            $table->string('consultation_button_text')->default('CHAT');
            $table->string('consultation_button_link')->default('#');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('why_choose_us');
    }
};
