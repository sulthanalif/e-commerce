<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('pc_compatibility_rules');
    }

    public function down(): void
    {
        Schema::create('pc_compatibility_rules', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name');
            $table->string('slot_a');
            $table->string('attribute_a');
            $table->string('slot_b');
            $table->string('attribute_b');
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }
};
