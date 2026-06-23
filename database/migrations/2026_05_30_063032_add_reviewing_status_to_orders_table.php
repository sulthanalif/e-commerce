<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::connection()->getDriverName() === 'sqlite') {
            return; // SQLite tidak support ENUM, kolom string sudah cukup
        }
        DB::statement("ALTER TABLE orders MODIFY COLUMN status ENUM('pending','reviewing','paid','processing','shipping','completed','cancelled') NOT NULL DEFAULT 'pending'");
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'sqlite') {
            return;
        }
        DB::table('orders')->where('status', 'reviewing')->update(['status' => 'pending']);
        DB::statement("ALTER TABLE orders MODIFY COLUMN status ENUM('pending','paid','processing','shipping','completed','cancelled') NOT NULL DEFAULT 'pending'");
    }
};
