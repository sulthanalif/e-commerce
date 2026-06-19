<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('affiliate_custom_sku_rates', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('affiliate_id')->constrained('affiliates')->cascadeOnDelete();
            $table->string('sku_code');
            $table->decimal('commission_rate', 5, 2);
            $table->timestamps();

            $table->unique(['affiliate_id', 'sku_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('affiliate_custom_sku_rates');
    }
};
