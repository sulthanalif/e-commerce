<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ip_blacklists', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('ip_address', 45);
            $table->string('reason')->nullable();
            $table->enum('type', ['permanent', 'temporary'])->default('temporary');
            $table->timestamp('blocked_until')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignUlid('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();

            $table->index('ip_address');
            $table->index('is_active');
            $table->index('blocked_until');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ip_blacklists');
    }
};
