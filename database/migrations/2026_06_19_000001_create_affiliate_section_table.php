<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('affiliate_section', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('hero_title')->default('Program Affiliate');
            $table->text('hero_subtitle')->nullable();
            $table->json('benefits')->nullable();
            $table->json('how_to_register')->nullable();
            $table->json('how_commission_works')->nullable();
            $table->json('how_to_withdraw')->nullable();
            $table->json('faq')->nullable();
            $table->string('cta_text')->default('Daftar Sekarang');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('affiliate_section');
    }
};
