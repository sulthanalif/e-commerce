<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_postings', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('job_category_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->enum('employment_type', ['full-time', 'part-time', 'internship', 'freelance', 'contract']);
            $table->enum('location_type', ['on-site', 'remote', 'hybrid']);
            $table->string('location')->nullable();
            $table->longText('description');
            $table->longText('requirements');
            $table->longText('benefits')->nullable();
            $table->string('salary_range')->nullable();
            $table->unsignedInteger('quota')->default(1);
            $table->timestamp('published_at')->nullable();
            $table->timestamp('expired_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_postings');
    }
};
