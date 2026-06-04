<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Clear existing data — structure change is incompatible with old rows
        \DB::table('discount_items')->delete();

        // Must drop both FKs before dropping indexes/column.
        // MySQL blocks dropping a column that still has an active FK constraint.
        \DB::statement('
            ALTER TABLE discount_items
                DROP FOREIGN KEY `discount_items_discount_id_foreign`,
                DROP FOREIGN KEY `discount_items_product_id_foreign`,
                DROP INDEX `discount_items_discount_id_product_id_unique`,
                DROP INDEX `discount_items_product_id_foreign`,
                DROP COLUMN `product_id`
        ');

        \DB::statement('
            ALTER TABLE discount_items
                ADD COLUMN `product_sku_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL AFTER `discount_id`,
                ADD CONSTRAINT `discount_items_discount_id_foreign`
                    FOREIGN KEY (`discount_id`) REFERENCES `discounts` (`id`) ON DELETE CASCADE,
                ADD CONSTRAINT `discount_items_product_sku_id_foreign`
                    FOREIGN KEY (`product_sku_id`) REFERENCES `product_skus` (`id`) ON DELETE CASCADE,
                ADD UNIQUE KEY `discount_items_discount_id_product_sku_id_unique` (`discount_id`, `product_sku_id`)
        ');
    }

    public function down(): void
    {
        \DB::table('discount_items')->delete();

        \DB::statement('
            ALTER TABLE discount_items
                DROP FOREIGN KEY `discount_items_discount_id_foreign`,
                DROP FOREIGN KEY `discount_items_product_sku_id_foreign`,
                DROP INDEX `discount_items_discount_id_product_sku_id_unique`,
                DROP COLUMN `product_sku_id`
        ');

        \DB::statement('
            ALTER TABLE discount_items
                ADD COLUMN `product_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL AFTER `discount_id`,
                ADD CONSTRAINT `discount_items_discount_id_foreign`
                    FOREIGN KEY (`discount_id`) REFERENCES `discounts` (`id`) ON DELETE CASCADE,
                ADD UNIQUE KEY `discount_items_discount_id_product_id_unique` (`discount_id`, `product_id`)
        ');
    }
};
