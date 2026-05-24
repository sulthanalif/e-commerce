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
        Schema::create('testimonials', function (Blueprint $table) {
            $table->ulid('id')->primary();

            $table->string('subtitle')->default('DARI PELANGGAN KAMI');
            $table->string('title')->default('APA KATA MEREKA');

            /**
             * List Testimoni (JSON Array)
             * Berisi: stars, content, name, role, initials, avatar_color
             */
            $table->json('list')->nullable();

            // Statistik Kepercayaan (Bawah)
            $table->string('rating_score')->default('4.9');
            $table->string('rating_count_text')->default('dari 500+ ulasan');

            /**
             * List Statistik (JSON Array)
             * Berisi: label (PC TERJUAL), value (5K+)
             */
            $table->json('stats')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('testimonials');
    }
};
