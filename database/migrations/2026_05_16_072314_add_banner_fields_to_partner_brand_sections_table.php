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
        Schema::table('partner_brand_sections', function (Blueprint $table) {
            $table->string('banner_badge')->nullable()->after('is_active');
            $table->string('banner_title')->nullable()->after('banner_badge');
            $table->string('banner_subtitle')->nullable()->after('banner_title');
            $table->string('banner_cta_text')->nullable()->after('banner_subtitle');
            $table->string('banner_cta_link')->nullable()->after('banner_cta_text');
            $table->string('banner_image')->nullable()->after('banner_cta_link');
            $table->string('banner_bg_from')->nullable()->default('#0a0a14')->after('banner_image');
            $table->string('banner_bg_to')->nullable()->default('#0d1b3e')->after('banner_bg_from');
        });
    }

    public function down(): void
    {
        Schema::table('partner_brand_sections', function (Blueprint $table) {
            $table->dropColumn([
                'banner_badge', 'banner_title', 'banner_subtitle',
                'banner_cta_text', 'banner_cta_link', 'banner_image',
                'banner_bg_from', 'banner_bg_to',
            ]);
        });
    }
};
