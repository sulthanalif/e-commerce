<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('shipper_destination_area_id')->nullable()->after('shipper_awb');
            $table->string('shipper_rate_id')->nullable()->after('shipper_destination_area_id');
        });

        Schema::table('addresses', function (Blueprint $table) {
            $table->string('shipper_area_id')->nullable()->after('is_default');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['shipper_destination_area_id', 'shipper_rate_id']);
        });

        Schema::table('addresses', function (Blueprint $table) {
            $table->dropColumn('shipper_area_id');
        });
    }
};
