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
        Schema::create('affiliate_commission_rule_affiliates', function (Blueprint $table) {
            $table->ulid('rule_id');
            $table->ulid('affiliate_id');
            $table->foreign('rule_id')->references('id')->on('affiliate_commission_rules')->cascadeOnDelete();
            $table->foreign('affiliate_id')->references('id')->on('affiliates')->cascadeOnDelete();
            $table->primary(['rule_id', 'affiliate_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('affiliate_commission_rule_affiliates');
    }
};
