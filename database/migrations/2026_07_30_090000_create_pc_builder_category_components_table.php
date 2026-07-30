<?php

use App\Models\PcPackage;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Slot komponen dulunya konstanta yang sama untuk semua bentuk rakitan, jadi PC AIO
     * tetap diminta memilih casing dan PSU. Sekarang tiap kategori builder punya
     * kumpulan komponennya sendiri, diambil dari kategori produk.
     *
     * `slot_key` sengaja disimpan terpisah dari `category_id`: nilainya dipakai
     * `pc_package_items.component_slot` yang sudah terisi di paket admin maupun build
     * tersimpan milik pelanggan. Delapan slot lama mempertahankan kuncinya persis supaya
     * data hidup itu tidak perlu dimigrasi.
     */
    public function up(): void
    {
        Schema::create('pc_builder_category_components', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('builder_category_id')->constrained('pc_builder_categories')->cascadeOnDelete();
            $table->foreignUlid('category_id')->constrained('categories')->cascadeOnDelete();
            $table->string('slot_key');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_multi')->default(false);
            $table->timestamps();

            // Nama eksplisit & pendek: nama auto-generate Laravel lewat batas 64 karakter MySQL.
            $table->unique(['builder_category_id', 'category_id'], 'pcbcc_category_unique');
            $table->unique(['builder_category_id', 'slot_key'], 'pcbcc_slot_key_unique');
        });

        $this->backfill();
    }

    /**
     * Isi tiap kategori builder yang sudah ada dengan 8 slot lama, supaya tidak ada
     * perubahan perilaku sampai admin benar-benar mengeditnya.
     */
    private function backfill(): void
    {
        // Urutan array ini = urutan tampil slot yang berlaku sekarang di usePcSlots.ts.
        $legacy = [
            'cpu'     => 'CPU',
            'mobo'    => 'MOTHERBOARD',
            'ram'     => 'RAM',
            'ssd'     => 'STORAGE',
            'gpu'     => 'GPU',
            'psu'     => 'PSU & UPS',
            'case'    => 'PC CASE',
            'cooling' => 'KIPAS & HEATSINK',
        ];

        $categoryIds = DB::table('categories')
            ->whereIn('name', array_values($legacy))
            ->pluck('id', 'name');

        $builderCategoryIds = DB::table('pc_builder_categories')->pluck('id');

        $now  = now();
        $rows = [];

        foreach ($builderCategoryIds as $builderCategoryId) {
            $order = 0;

            foreach ($legacy as $slotKey => $categoryName) {
                // Kategori produknya bisa saja belum ada di instalasi baru — lewati saja,
                // admin tinggal menambahkannya sendiri lewat master.
                if (! isset($categoryIds[$categoryName])) {
                    continue;
                }

                $rows[] = [
                    'id'                  => (string) Str::ulid(),
                    'builder_category_id' => $builderCategoryId,
                    'category_id'         => $categoryIds[$categoryName],
                    'slot_key'            => $slotKey,
                    'sort_order'          => $order++,
                    'is_multi'            => in_array($slotKey, PcPackage::MULTI_SLOTS, true),
                    'created_at'          => $now,
                    'updated_at'          => $now,
                ];
            }
        }

        if ($rows) {
            DB::table('pc_builder_category_components')->insert($rows);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pc_builder_category_components');
    }
};
