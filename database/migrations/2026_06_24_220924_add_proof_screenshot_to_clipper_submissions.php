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
        Schema::table('clipper_submissions', function (Blueprint $table) {
            $table->string('proof_screenshot')->nullable()->after('last_fetched_at');
        });
    }

    public function down(): void
    {
        Schema::table('clipper_submissions', function (Blueprint $table) {
            $table->dropColumn('proof_screenshot');
        });
    }
};
