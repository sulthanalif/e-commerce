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
        Schema::table('orders', function (Blueprint $table) {
            $table->json('midtrans_payment_details')->nullable()->after('midtrans_order_id');
            $table->string('selected_midtrans_method', 50)->nullable()->after('midtrans_payment_details');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['midtrans_payment_details', 'selected_midtrans_method']);
        });
    }
};
