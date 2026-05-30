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
        // Tambahkan 'reviewing' ke ENUM status (setelah 'pending')
        DB::statement("ALTER TABLE orders MODIFY COLUMN status ENUM('pending','reviewing','paid','processing','shipping','completed','cancelled') NOT NULL DEFAULT 'pending'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Kembalikan order 'reviewing' ke 'pending' agar tidak ada nilai invalid
        DB::table('orders')->where('status', 'reviewing')->update(['status' => 'pending']);
        DB::statement("ALTER TABLE orders MODIFY COLUMN status ENUM('pending','paid','processing','shipping','completed','cancelled') NOT NULL DEFAULT 'pending'");
    }
};
