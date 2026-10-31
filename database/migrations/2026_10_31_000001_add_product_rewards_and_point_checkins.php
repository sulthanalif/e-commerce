<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Hadiah boleh diambil dari produk toko. Kalau produknya dihapus, hadiah tetap ada sebagai hadiah biasa.
        Schema::table('point_rewards', function (Blueprint $table) {
            $table->foreignUlid('product_id')->nullable()->after('id')->constrained('products')->nullOnDelete();
        });

        Schema::create('point_checkins', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('checked_on');
            $table->unsignedSmallInteger('streak'); // hari ke berapa berturut-turut
            $table->unsignedInteger('points');
            $table->timestamps();

            // Pengaman terakhir: satu check-in per member per hari, walau dua request datang bersamaan.
            $table->unique(['user_id', 'checked_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('point_checkins');
        Schema::table('point_rewards', function (Blueprint $table) {
            $table->dropConstrainedForeignId('product_id');
        });
    }
};
