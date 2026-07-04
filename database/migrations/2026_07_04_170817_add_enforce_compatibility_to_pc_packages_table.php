<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pc_packages', function (Blueprint $table) {
            $table->boolean('enforce_compatibility')->default(true)->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('pc_packages', function (Blueprint $table) {
            $table->dropColumn('enforce_compatibility');
        });
    }
};
