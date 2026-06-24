<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('affiliate_section', function (Blueprint $table) {
            $table->json('clipper_section')->nullable()->after('faq');
        });
    }

    public function down(): void
    {
        Schema::table('affiliate_section', function (Blueprint $table) {
            $table->dropColumn('clipper_section');
        });
    }
};
