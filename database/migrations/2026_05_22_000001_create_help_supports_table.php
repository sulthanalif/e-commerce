<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('help_supports', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('hero_title')->default('Ada yang bisa kami bantu?');
            $table->string('hero_subtitle')->default('Tim Jaya PC siap membantu Senin–Sabtu, 09.00–18.00 WIB');
            $table->boolean('is_team_online')->default(true);
            $table->string('online_label')->default('Tim online sekarang');
            $table->string('whatsapp_number')->default('6281288977479');
            $table->string('whatsapp_message')->default('Halo Jaya PC, saya ingin bertanya.');
            $table->string('whatsapp_cta_label')->default('Chat via WhatsApp');
            $table->string('whatsapp_cta_desc')->default('Respon cepat dalam hitungan menit');
            $table->string('phone_number')->default('0812-8897-7479');
            $table->string('email_address')->default('info@jayapc.com');
            $table->json('faq')->nullable();
            $table->string('footer_text')->default('Jaya PC — Garansi resmi semua produk.');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('help_supports');
    }
};
