<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Slot RAM & Storage boleh berisi lebih dari satu komponen (mis. SSD + HDD,
     * atau 2 keping RAM). Baris ganda per slot sudah sah sejak awal — tabel ini
     * tidak pernah punya unique (package_id, component_slot) — yang kurang cuma
     * jumlah per baris.
     */
    public function up(): void
    {
        Schema::table('pc_package_items', function (Blueprint $table) {
            $table->unsignedInteger('quantity')->default(1)->after('component_slot');
        });
    }

    public function down(): void
    {
        Schema::table('pc_package_items', fn (Blueprint $table) => $table->dropColumn('quantity'));
    }
};
