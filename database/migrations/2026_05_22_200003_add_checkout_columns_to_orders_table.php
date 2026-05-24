<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignUlid('voucher_id')->nullable()->after('address_id')->constrained('vouchers')->onDelete('set null');
            $table->string('voucher_code')->nullable()->after('voucher_id');
            $table->decimal('voucher_discount', 15, 2)->default(0)->after('voucher_code');

            $table->string('courier')->nullable()->after('payment_method');
            $table->string('courier_service')->nullable()->after('courier');
            $table->string('estimated_days')->nullable()->after('courier_service');
            $table->string('shipper_order_id')->nullable()->after('estimated_days');
            $table->string('shipper_awb')->nullable()->after('shipper_order_id');

            $table->string('payment_proof')->nullable()->after('tracking_number');
            $table->text('notes')->nullable()->after('payment_proof');

            $table->string('receiver_name')->nullable()->after('notes');
            $table->string('receiver_phone')->nullable()->after('receiver_name');
            // $table->text('shipping_address')->nullable()->after('receiver_phone');

            $table->timestamp('paid_at')->nullable()->after('receiver_phone');
            $table->timestamp('processed_at')->nullable()->after('paid_at');
            $table->timestamp('shipped_at')->nullable()->after('processed_at');
            $table->timestamp('completed_at')->nullable()->after('shipped_at');
            $table->timestamp('cancelled_at')->nullable()->after('completed_at');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->string('product_name')->after('quantity');
            $table->string('sku_code')->nullable()->after('product_name');
            $table->string('product_image')->nullable()->after('sku_code');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['voucher_id']);
            $table->dropColumn([
                'voucher_id', 'voucher_code', 'voucher_discount',
                'courier', 'courier_service', 'estimated_days',
                'shipper_order_id', 'shipper_awb',
                'payment_proof', 'notes',
                'receiver_name', 'receiver_phone', 'shipping_address',
                'paid_at', 'processed_at', 'shipped_at', 'completed_at', 'cancelled_at',
            ]);
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn(['product_name', 'sku_code', 'product_image']);
        });
    }
};
