<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('blog_posts', function (Blueprint $table) {
            $table->unsignedBigInteger('views_count')->default(0)->after('is_featured');
        });

        Schema::create('blog_post_views', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('blog_post_id')->constrained('blog_posts')->cascadeOnDelete();
            $table->foreignUlid('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->date('viewed_date');
            $table->timestamps();

            $table->index(['blog_post_id', 'viewed_date']);
            $table->index(['blog_post_id', 'ip_address', 'viewed_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blog_post_views');

        Schema::table('blog_posts', function (Blueprint $table) {
            $table->dropColumn('views_count');
        });
    }
};
