<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Satu proses "pindahkan spek dari deskripsi" yang dimulai dari chat AI
        Schema::create('ai_spec_batches', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('user_id')->nullable()->constrained('users')->nullOnDelete();
            // draft → running → ready → applied → reverted, atau cancelled
            $table->string('status', 20)->default('draft');
            // untuk produk yang sudah punya spek: skip, add (tambah yang kurang), replace (nilai dari deskripsi menang)
            $table->string('existing_mode', 10)->nullable();
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();
        });

        Schema::create('ai_spec_batch_items', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('batch_id')->constrained('ai_spec_batches')->cascadeOnDelete();
            $table->foreignUlid('product_id')->constrained('products')->cascadeOnDelete();
            $table->boolean('had_specs')->default(false);
            // pending, done, empty (AI tidak menemukan spek), skipped, failed, applied
            $table->string('status', 10)->default('pending');
            $table->json('specs')->nullable();      // hasil baca AI
            $table->json('old_specs')->nullable();  // cadangan sebelum disimpan, untuk tombol kembalikan
            $table->string('note')->nullable();
            $table->timestamps();

            $table->index(['batch_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_spec_batch_items');
        Schema::dropIfExists('ai_spec_batches');
    }
};
