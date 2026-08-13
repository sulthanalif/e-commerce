<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Catatan cicilan di bawah harga (detail produk) dulunya ditulis mati dengan
 * angka contoh. Per produk karena nominal & tenornya beda-beda; kosong = baris
 * itu tidak ditampilkan sama sekali.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('installment_note', 255)->nullable()->after('warranty');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('installment_note');
        });
    }
};
