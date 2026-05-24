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
        Schema::create('orders', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('order_number')->unique();
            $table->foreignUlid('user_id')->nullable()->constrained('users')->onDelete('cascade');
            $table->foreignUlid('address_id')->nullable()->constrained('addresses')->onDelete('restrict');
            $table->decimal('total_product_price', 15, 2);
            $table->decimal('shipping_cost', 15, 2);
            $table->decimal('grand_total', 15, 2);

            $table->enum('status', [
                'pending',
                'paid',
                'processing',
                'shipping',
                'completed',
                'cancelled'
            ])->default('pending');

            $table->string('payment_method');
            $table->string('tracking_number')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
