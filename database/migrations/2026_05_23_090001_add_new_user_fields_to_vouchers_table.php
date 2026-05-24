<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vouchers', function (Blueprint $table) {
            $table->boolean('never_ordered')->default(false)->after('is_active');
            $table->unsignedSmallInteger('max_registration_days')->nullable()->after('never_ordered');
        });
    }

    public function down(): void
    {
        Schema::table('vouchers', function (Blueprint $table) {
            $table->dropColumn(['never_ordered', 'max_registration_days']);
        });
    }
};
