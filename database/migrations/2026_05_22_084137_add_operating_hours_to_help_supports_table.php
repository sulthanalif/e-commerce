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
        Schema::table('help_supports', function (Blueprint $table) {
            $table->string('open_time', 5)->default('09:00')->after('is_team_online');
            $table->string('close_time', 5)->default('18:00')->after('open_time');
        });
    }

    public function down(): void
    {
        Schema::table('help_supports', function (Blueprint $table) {
            $table->dropColumn(['open_time', 'close_time']);
        });
    }
};
