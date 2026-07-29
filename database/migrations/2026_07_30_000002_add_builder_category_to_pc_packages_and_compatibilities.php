<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $pcId = DB::table('pc_builder_categories')->where('name', 'PC')->value('id');

        // Paket: nullable karena build milik pelanggan (`user_id` terisi) tidak
        // memilih kategori builder — yang wajib cuma paket bikinan admin.
        Schema::table('pc_packages', function (Blueprint $table) {
            $table->foreignUlid('builder_category_id')->nullable()->after('id')
                ->constrained('pc_builder_categories')->nullOnDelete();
        });

        DB::table('pc_packages')->whereNull('user_id')->update(['builder_category_id' => $pcId]);

        // Kompatibilitas: aturan selalu milik satu kategori builder. Data lama
        // (47rb+ baris) dipindah ke "PC" supaya perilaku sekarang tidak berubah.
        Schema::table('product_compatibilities', function (Blueprint $table) {
            $table->foreignUlid('builder_category_id')->nullable()->after('id')
                ->constrained('pc_builder_categories')->cascadeOnDelete();
        });

        DB::table('product_compatibilities')->update(['builder_category_id' => $pcId]);

        Schema::table('product_compatibilities', function (Blueprint $table) {
            // Unique lama dipakai FK product_id sebagai index-nya, jadi harus
            // ada index pengganti dulu sebelum unique-nya boleh dibuang.
            $table->index('product_id', 'pc_compat_product_idx');
            $table->dropUnique(['product_id', 'compatible_product_id']);
            $table->unique(['builder_category_id', 'product_id', 'compatible_product_id'], 'pc_compat_unique');
        });
    }

    public function down(): void
    {
        Schema::table('product_compatibilities', function (Blueprint $table) {
            $table->unique(['product_id', 'compatible_product_id']);
            $table->dropUnique('pc_compat_unique');
            $table->dropIndex('pc_compat_product_idx');
            $table->dropConstrainedForeignId('builder_category_id');
        });

        Schema::table('pc_packages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('builder_category_id');
        });
    }
};
