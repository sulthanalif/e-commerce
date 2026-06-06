<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->ulid('id')->primary();

            $table->foreignUlid('user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->string('actor_label');           // "Budi (superadmin)", "sistem", "guest (127.0.0.1)"

            $table->string('module');                // 'auth', 'user', 'order', 'product', dll
            $table->string('action');                // 'login', 'create', 'update', 'delete', dll
            $table->text('description');

            $table->string('subject_type')->nullable();   // 'App\Models\Product'
            $table->string('subject_id')->nullable();     // ULID record
            $table->string('subject_label')->nullable();  // Snapshot nama (tetap ada meski record dihapus)

            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent')->nullable();

            $table->timestamps();

            $table->index('user_id');
            $table->index('module');
            $table->index('action');
            $table->index(['subject_type', 'subject_id']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
