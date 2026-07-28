<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Portfolio jadi halaman tunggal: tidak ada lagi slug/urutan antar-entry,
     * dan yang dipamerkan adalah PC Package (build) — bukan produk satuan.
     */
    public function up(): void
    {
        // Sisakan satu baris — sisanya tidak lagi bisa dijangkau setelah singleton.
        $keep = DB::table('series')->orderBy('created_at')->value('id');
        if ($keep) {
            DB::table('series')->where('id', '!=', $keep)->delete();
        }

        Schema::table('series', function (Blueprint $table) {
            $table->json('pc_package_ids')->nullable()->after('specs');
            $table->dropUnique(['slug']);
            $table->dropColumn(['slug', 'sort_order', 'product_ids']);
        });
    }

    public function down(): void
    {
        Schema::table('series', function (Blueprint $table) {
            $table->string('slug')->nullable()->unique();
            $table->integer('sort_order')->default(0);
            $table->json('product_ids')->nullable();
            $table->dropColumn('pc_package_ids');
        });
    }
};
