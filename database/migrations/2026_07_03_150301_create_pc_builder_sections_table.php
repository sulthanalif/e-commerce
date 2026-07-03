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
        Schema::create('pc_builder_sections', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('hero_badge')->default('PC Configurator Gratis');
            $table->string('hero_title')->default('Rakit PC Impianmu');
            $table->text('hero_desc')->nullable();
            $table->json('how_it_works')->nullable();
            $table->json('faq')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pc_builder_sections');
    }
};
