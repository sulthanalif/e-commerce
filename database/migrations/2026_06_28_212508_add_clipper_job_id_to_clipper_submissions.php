<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clipper_submissions', function (Blueprint $table) {
            $table->foreignUlid('clipper_job_id')->nullable()->constrained('clipper_jobs')->nullOnDelete()->after('affiliate_id');
        });
    }

    public function down(): void
    {
        Schema::table('clipper_submissions', function (Blueprint $table) {
            $table->dropForeign(['clipper_job_id']);
            $table->dropColumn('clipper_job_id');
        });
    }
};
