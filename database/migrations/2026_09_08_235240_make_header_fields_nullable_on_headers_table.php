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
        Schema::table('headers', function (Blueprint $table) {
            $table->string('number')->nullable()->change();
            $table->string('email')->nullable()->change();
            $table->string('day_open')->nullable()->change();
            $table->text('hot_sale')->nullable()->change();
            $table->json('navbar')->nullable()->change();
            $table->json('jumbotron')->nullable()->change();
            $table->json('footer')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('headers', function (Blueprint $table) {
            $table->string('number')->nullable(false)->change();
            $table->string('email')->nullable(false)->change();
            $table->string('day_open')->nullable(false)->change();
            $table->text('hot_sale')->nullable(false)->change();
            $table->json('navbar')->nullable(false)->change();
            $table->json('jumbotron')->nullable(false)->change();
            $table->json('footer')->nullable(false)->change();
        });
    }
};
