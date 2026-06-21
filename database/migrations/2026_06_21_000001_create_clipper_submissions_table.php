<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clipper_submissions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('affiliate_id')->constrained('affiliates')->cascadeOnDelete();
            $table->string('title', 255);
            $table->text('description')->nullable();
            $table->string('video_url', 500);
            $table->enum('platform', ['youtube', 'tiktok', 'instagram', 'facebook', 'vimeo', 'other']);
            $table->string('video_id', 100)->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected', 'flagged'])->default('pending');
            $table->enum('safety_status', ['unknown', 'safe', 'unsafe'])->default('unknown');
            $table->unsignedBigInteger('view_count')->default(0);
            $table->timestamp('last_fetched_at')->nullable();
            $table->decimal('rate_per_thousand', 10, 2)->nullable();
            $table->decimal('payment_amount', 15, 2)->nullable();
            $table->enum('payment_status', ['unpaid', 'paid'])->default('unpaid');
            $table->text('admin_notes')->nullable();
            $table->timestamps();

            $table->index('affiliate_id');
            $table->index('status');
            $table->index('platform');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clipper_submissions');
    }
};
