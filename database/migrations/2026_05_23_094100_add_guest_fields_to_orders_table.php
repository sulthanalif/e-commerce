<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Allow guest orders (no account)
            $table->char('user_id', 26)->nullable()->change();

            // Guest contact email for order notifications
            $table->string('guest_email')->nullable()->after('user_id');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->char('user_id', 26)->nullable(false)->change();
            $table->dropColumn('guest_email');
        });
    }
};
