<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_skus', function (Blueprint $table) {
            // Drop old FK before altering column
            $table->dropForeign(['image_id']);

            // Change from VARCHAR(255) to CHAR(26) to match ULID format of product_images.id
            $table->char('image_id', 26)->nullable()->change();

            // Recreate FK
            $table->foreign('image_id')
                ->references('id')
                ->on('product_images')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('product_skus', function (Blueprint $table) {
            $table->dropForeign(['image_id']);
            $table->string('image_id')->nullable()->change();
            $table->foreign('image_id')
                ->references('id')
                ->on('product_images')
                ->nullOnDelete();
        });
    }
};
