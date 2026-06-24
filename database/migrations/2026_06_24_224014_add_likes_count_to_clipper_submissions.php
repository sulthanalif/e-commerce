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
            $table->unsignedBigInteger('likes_count')->default(0)->after('view_count');
        });
    }

    public function down(): void
    {
        Schema::table('clipper_submissions', function (Blueprint $table) {
            $table->dropColumn('likes_count');
        });
    }
};
