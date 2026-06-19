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
        Schema::table('affiliate_commission_rules', function (Blueprint $table) {
            $table->decimal('commission_rate', 5, 2)->nullable()->change();
            $table->date('start_date')->nullable()->after('is_active');
            $table->date('end_date')->nullable()->after('start_date');
        });
    }

    public function down(): void
    {
        Schema::table('affiliate_commission_rules', function (Blueprint $table) {
            $table->dropColumn(['start_date', 'end_date']);
            $table->decimal('commission_rate', 5, 2)->nullable(false)->change();
        });
    }
};
