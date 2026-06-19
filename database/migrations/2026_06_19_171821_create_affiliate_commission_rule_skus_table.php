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
        Schema::create('affiliate_commission_rule_skus', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->ulid('rule_id');
            $table->string('sku_code', 100);
            $table->foreign('rule_id')->references('id')->on('affiliate_commission_rules')->cascadeOnDelete();
            $table->unique(['rule_id', 'sku_code']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('affiliate_commission_rule_skus');
    }
};
