<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Kategori builder = bentuk rakitan (PC, PC Mini, PC AIO). Sumbu terpisah
     * dari `pc_packages.type` yang menyatakan peruntukan (gaming/office/dst).
     *
     * Ketiga baris awal dibuat di sini, bukan di seeder, karena migration
     * berikutnya butuh id "PC" untuk backfill data kompatibilitas lama.
     */
    public function up(): void
    {
        Schema::create('pc_builder_categories', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $now = now();
        DB::table('pc_builder_categories')->insert(
            collect([
                ['PC', 'Rakitan desktop tower ukuran penuh.'],
                ['PC Mini', 'Rakitan ringkas dengan casing mini-ITX / SFF.'],
                ['PC AIO', 'All-in-one, komponen menyatu di belakang layar.'],
            ])->map(fn ($row) => [
                'id'          => (string) Str::ulid(),
                'name'        => $row[0],
                'description' => $row[1],
                'is_active'   => true,
                'created_at'  => $now,
                'updated_at'  => $now,
            ])->all(),
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('pc_builder_categories');
    }
};
