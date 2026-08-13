<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Stat bar tampil di dalam hero (section Header), tapi pengaturannya dulu ada di
 * halaman Gaming PC — admin harus membuka menu yang berbeda dari tempat elemennya
 * muncul. Kolomnya dipindah ke `headers` supaya form dan tampilannya sejalan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('headers', function (Blueprint $table) {
            $table->json('stats')->nullable()->after('jumbotron');
        });

        // Bawa serta isi lama supaya tidak ada yang hilang saat deploy.
        $lama = DB::table('gaming_pcs')->orderBy('id')->first();
        if ($lama && ! empty($lama->stats)) {
            DB::table('headers')->update(['stats' => $lama->stats]);
        }

        Schema::table('gaming_pcs', function (Blueprint $table) {
            $table->dropColumn('stats');
        });
    }

    public function down(): void
    {
        Schema::table('gaming_pcs', function (Blueprint $table) {
            $table->json('stats')->nullable()->after('hero_description');
        });

        $header = DB::table('headers')->orderBy('id')->first();
        if ($header && ! empty($header->stats)) {
            DB::table('gaming_pcs')->update(['stats' => $header->stats]);
        }

        Schema::table('headers', function (Blueprint $table) {
            $table->dropColumn('stats');
        });
    }
};
