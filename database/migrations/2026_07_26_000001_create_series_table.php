<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('series', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name');
            $table->string('slug')->unique();
            $table->boolean('is_active')->default(false);
            $table->integer('sort_order')->default(0);
            $table->string('tagline')->nullable();
            $table->text('hero_description')->nullable();
            $table->text('story')->nullable();
            $table->string('theme_color')->default('#2563eb');
            $table->string('hero_image')->nullable();
            $table->json('config')->nullable();          // bg_color, text_color, btn_color, btn_text_color, cta_text, cta_link
            $table->json('feature_blocks')->nullable();   // [{title, description, image, layout}]
            $table->json('gallery')->nullable();          // [image_path, ...]
            $table->json('specs')->nullable();            // [{label, value}]
            $table->json('product_ids')->nullable();      // [product_id, ...]
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('series');
    }
};
