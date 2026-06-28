<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clipper_jobs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('video_url')->nullable();
            $table->date('deadline');
            $table->decimal('rate_per_thousand', 10, 2)->nullable(); // null = pakai StoreSetting
            $table->enum('status', ['draft', 'active', 'closed'])->default('draft');
            $table->foreignUlid('created_by')->constrained('users');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clipper_jobs');
    }
};
