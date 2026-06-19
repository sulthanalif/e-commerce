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
        Schema::create('affiliate_commission_items', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('commission_id')->constrained('affiliate_commissions')->cascadeOnDelete();
            $table->string('sku_code');
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 15, 2);
            $table->decimal('commission_rate', 8, 4);
            $table->decimal('commission_amount', 15, 2);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('affiliate_commission_items');
    }
};
