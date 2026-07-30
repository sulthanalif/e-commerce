<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Budget tier & kebutuhan dulunya hardcode di lima file sekaligus — validasi
     * controller, ambang `classifyBudget()`, kartu di /pc-builder, dropdown form paket,
     * dan label tabel admin. Sekarang jadi data.
     *
     * `key` adalah nilai yang tersimpan di `pc_packages.budget_tier` dan `pc_packages.type`,
     * jadi ia terkunci setelah dibuat — lihat PcOptionController::updateTier().
     */
    public function up(): void
    {
        Schema::create('pc_budget_tiers', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('key')->unique();
            $table->string('title');
            $table->string('label')->nullable();
            $table->text('description')->nullable();
            $table->string('tag')->nullable();
            $table->string('icon')->nullable();
            $table->unsignedBigInteger('min_price')->default(0);
            // null = tanpa batas atas, dipakai tier teratas ("Rp 20 Juta+").
            $table->unsignedBigInteger('max_price')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('pc_package_types', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('key')->unique();
            $table->string('title');
            $table->string('label')->nullable();
            $table->text('description')->nullable();
            $table->json('chips')->nullable();
            $table->string('icon')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pc_package_types');
        Schema::dropIfExists('pc_budget_tiers');
    }
};
