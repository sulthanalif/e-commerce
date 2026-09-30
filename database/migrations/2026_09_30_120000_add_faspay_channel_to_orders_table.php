<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Kode channel yang dipilih pembeli di website (mis. 402). Null = Xpress, pembeli memilih di halaman Faspay.
            $table->string('faspay_channel', 8)->nullable()->after('faspay_payment_channel');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('faspay_channel');
        });
    }
};
