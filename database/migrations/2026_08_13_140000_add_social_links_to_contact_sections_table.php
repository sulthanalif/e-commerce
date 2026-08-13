<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Ikon "Ikuti Kami" di kartu Hubungi Kami diatur sendiri dari menu Kontak,
 * terpisah dari footer — halaman kontak boleh menonjolkan kanal yang berbeda.
 * Nilai awalnya disalin dari footer supaya tampilannya tidak berubah.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contact_sections', function (Blueprint $table) {
            $table->json('social_links')->nullable()->after('maps_link');
        });

        $footer = DB::table('footers')->value('social_links');
        if ($footer) {
            DB::table('contact_sections')->update(['social_links' => $footer]);
        }
    }

    public function down(): void
    {
        Schema::table('contact_sections', function (Blueprint $table) {
            $table->dropColumn('social_links');
        });
    }
};
