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
        Schema::table('affiliate_commission_rule_categories', function (Blueprint $table) {
            $table->decimal('commission_rate', 5, 2)->nullable()->after('category_id');
        });
        Schema::table('affiliate_commission_rule_brands', function (Blueprint $table) {
            $table->decimal('commission_rate', 5, 2)->nullable()->after('brand_id');
        });
        Schema::table('affiliate_commission_rule_skus', function (Blueprint $table) {
            $table->decimal('commission_rate', 5, 2)->nullable()->after('sku_code');
        });
        Schema::table('affiliate_commission_rules', function (Blueprint $table) {
            $table->dropColumn('extra_sku_rate');
        });
    }

    public function down(): void
    {
        Schema::table('affiliate_commission_rule_categories', fn($t) => $t->dropColumn('commission_rate'));
        Schema::table('affiliate_commission_rule_brands', fn($t) => $t->dropColumn('commission_rate'));
        Schema::table('affiliate_commission_rule_skus', fn($t) => $t->dropColumn('commission_rate'));
        Schema::table('affiliate_commission_rules', function (Blueprint $table) {
            $table->decimal('extra_sku_rate', 5, 2)->nullable()->after('commission_rate');
        });
    }
};
