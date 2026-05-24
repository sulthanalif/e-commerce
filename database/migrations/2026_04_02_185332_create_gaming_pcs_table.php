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
        Schema::create('gaming_pcs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            // Hero (Kiri)
            $table->string('hero_title');
            $table->text('hero_description');
            $table->json('stats'); // [ {label: 'Pelanggan', value: '5K+'}, ... ]

            // Configurator (Kanan)
            $table->string('configurator_title')->default('PC CONFIGURATOR');
            $table->json('budgets'); // [ {label: '3-5 JT', min: 3000000, max: 5000000}, ... ]
            $table->json('usages');  // [ {name: 'Gaming', icon: 'Gamepad2'}, ... ]

            // Media
            $table->string('background_image')->nullable();
            $table->string('pc_image')->nullable(); // Gambar PC di kotak biru

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gaming_pcs');
    }
};
