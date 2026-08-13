<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Isi halaman /contact dulu ditulis mati di Contact.vue — nomor telepon, email,
 * alamat, dan jam operasional tidak bisa diubah admin sama sekali, dan nilainya
 * berbeda dari yang tersimpan di Header maupun Help & Support.
 *
 * Singleton, sama seperti Footer dan Help & Support.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contact_sections', function (Blueprint $table) {
            $table->ulid('id')->primary();

            $table->string('hero_title')->nullable();
            $table->string('hero_subtitle', 500)->nullable();

            // Kartu "Hubungi Kami"
            $table->string('info_title')->nullable();
            $table->string('info_desc', 500)->nullable();
            $table->string('whatsapp_label')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('address', 500)->nullable();
            $table->string('maps_link', 500)->nullable();

            // [{ day, time }] — baris bebas, boleh diisi "Tutup"
            $table->json('hours')->nullable();

            // Form pesan
            $table->string('form_title')->nullable();
            $table->string('form_desc', 500)->nullable();
            // [{ icon, label }]
            $table->json('topics')->nullable();

            $table->timestamps();
        });

        // Isi awal disamakan dengan yang selama ini tampil, supaya halaman tidak
        // berubah tampilannya begitu migrasi jalan.
        DB::table('contact_sections')->insert([
            'id'             => (string) \Illuminate\Support\Str::ulid(),
            'hero_title'     => 'Kontak & Help Support',
            'hero_subtitle'  => 'Tim kami siap membantu — konsultasi produk, rakit PC, garansi, sampai lacak pesanan.',
            'info_title'     => 'Hubungi Kami',
            'info_desc'      => 'Pilih cara yang paling nyaman buatmu. Tim kami siap membalas dalam waktu kurang dari 1 jam pada jam kerja.',
            'whatsapp_label' => 'Balasan tercepat',
            'phone'          => '0812-8009-7479',
            'email'          => 'info@jayapc.com',
            'address'        => 'Jakarta, Indonesia',
            'maps_link'      => null,
            'hours'          => json_encode([
                ['day' => 'Senin – Jumat', 'time' => '09.00 – 18.00 WIB'],
                ['day' => 'Sabtu', 'time' => '09.00 – 16.00 WIB'],
                ['day' => 'Minggu', 'time' => 'Tutup'],
            ]),
            'form_title'     => 'Kirim Pesan',
            'form_desc'      => 'Isi formulir di bawah, kami balas secepatnya.',
            'topics'         => json_encode([
                ['icon' => 'fa-solid fa-microchip', 'label' => 'Konsultasi Produk'],
                ['icon' => 'fa-solid fa-screwdriver-wrench', 'label' => 'Rakit PC'],
                ['icon' => 'fa-solid fa-shield-halved', 'label' => 'Garansi & Retur'],
                ['icon' => 'fa-solid fa-truck', 'label' => 'Lacak Pesanan'],
                ['icon' => 'fa-solid fa-ellipsis', 'label' => 'Lainnya'],
            ]),
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_sections');
    }
};
