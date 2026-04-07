<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\FeaturedSection;
use App\Models\GamingPc;
use App\Models\Header;
use App\Models\Product;
use App\Models\SearchingCategory;
use App\Models\Testimonial;
use App\Models\WhyChooseUs;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use PHPUnit\Metadata\Test;

class LandingpageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Gunakan DB::statement untuk menonaktifkan foreign key check sementara agar truncate mulus
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        Header::truncate();
        GamingPc::truncate();
        SearchingCategory::truncate();
        FeaturedSection::truncate();
        WhyChooseUs::truncate();
        Testimonial::truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        // --- 1. SEED DATA HEADER ---
        Header::create([
            'number' => '0812-8897-7479',
            'email' => 'info@jayapc.com',
            'day_open' => 'Senin–Sabtu 09.00–18.00 WIB',
            'hot_sale' => 'Gajian Sale — Diskon s/d 50%',
            'navbar' => [
                [
                    'title' => 'Gaming PC',
                    'link' => 'gaming-pc',
                    'route' => 'gaming-pc',
                ]
            ],
            'jumbotron' => [
                [
                    'title' => 'Rakit PC Impianmu',
                    'sub_title' => 'Custom Build',
                    'description' => 'Sesuaikan budget dan game favoritmu',
                    'image' => 'landing/header/hero.webp',
                    'button' => [
                        'text' => 'Rakit Sekarang',
                        'link' => '/gaming-pc',
                    ],
                ],
            ],
            'footer' => [
                ['title' => 'Garansi Resmi', 'sub_title' => 'Distributor Terpercaya', 'icon' => 'ShieldCheck'],
                ['title' => 'Pengiriman Cepat', 'sub_title' => 'Same-day Tersedia', 'icon' => 'Truck'],
                ['title' => 'Konsultasi Gratis', 'sub_title' => 'Expert via WA', 'icon' => 'MessageSquare'],
                ['title' => 'Cicilan 0%', 'sub_title' => 'Via Kartu Kredit', 'icon' => 'CreditCard'],
            ],
        ]);

        // --- 2. SEED DATA GAMING PC (Sesuai Gambar Referensi) ---
        GamingPc::create([
            'hero_title' => 'BUILD YOUR PERFECT GAMING PC',
            'hero_description' => 'Rakit PC impianmu dengan komponen pilihan. Sesuaikan budget dan game favoritmu — dari entry-level hingga enthusiast rig.',
            'stats' => [
                ['label' => 'Pelanggan', 'value' => '5K+'],
                ['label' => 'Produk', 'value' => '500+'],
                ['label' => 'Rating', 'value' => '4.9★'],
            ],
            'configurator_title' => 'PC CONFIGURATOR',
            'budgets' => [
                ['label' => '3-5 JT', 'min' => 3000000, 'max' => 5000000],
                ['label' => '5-10 JT', 'min' => 5000000, 'max' => 10000000],
                ['label' => '10 JT+', 'min' => 10000000, 'max' => 100000000],
            ],
            'usages' => [
                ['name' => 'GAMING', 'icon' => 'Gamepad2'],
                ['name' => 'CREATOR', 'icon' => 'Palette'],
                ['name' => 'OFFICE', 'icon' => 'Monitor'],
            ],
            'background_image' => 'landing/gaming-pc/default-bg.webp',
            'pc_image' => 'landing/gaming-pc/default-pc.webp',
        ]);

        SearchingCategory::create([
            'subtitle'    => 'JELAJAHI PRODUK',
            'title'       => 'KATEGORI UTAMA',
            'button_text' => 'SEMUA PRODUK',
            'button_link' => '/products',
            'is_active'   => true,
            'max_display' => 16,
        ]);

        // Ambil beberapa ID kategori untuk dijadikan Tab Filter
        $tabCategories = Category::whereNull('parent_id')
                                ->where('is_active', true)
                                 ->pluck('id')
                                 ->toArray();

        FeaturedSection::create([
            'subtitle'     => 'PENAWARAN TERBAIK',
            'title'        => 'PRODUK UNGGULAN',
            'button_text'  => 'LIHAT SEMUA PRODUK',
            'button_link'  => '/products',
            'category_ids' => $tabCategories, // Kategori yang muncul sebagai Tab
            'max_display'  => 8,
            'is_active'    => true,
        ]);

        // Tandai 4 produk pertama sebagai "Unggulan" agar etalase terisi
        Product::limit(4)->update(['is_featured' => true]);

        WhyChooseUs::create([
            'subtitle'    => 'KEUNGGULAN KAMI',
            'title'       => 'KENAPA PILIH JAYA PC?',
            'description' => 'Partner teknologi terpercaya — gaming PC hingga solusi office & networking, hadir end-to-end.',
            'image'       => 'landing/why-choose-us/default.webp', // Folder siap untuk ImageHandler
            'features'    => [
                [
                    'icon'        => 'ShieldCheck',
                    'title'       => '100% ORIGINAL & BERGARANSI RESMI',
                    'description' => 'Garansi resmi distributor Indonesia, bukan grey market.'
                ],
                [
                    'icon'        => 'MonitorSmartphone',
                    'title'       => 'PERAKITAN + STRESS TEST SEBELUM KIRIM',
                    'description' => 'PC rakitan diuji penuh sebelum sampai ke tanganmu.'
                ],
                [
                    'icon'        => 'Store',
                    'title'       => 'GAMING & OFFICE — SATU TOKO LENGKAP',
                    'description' => 'GPU, CPU, RAM, CCTV, networking, software — semua ada.'
                ],
            ],
            'consultation_title'       => 'KONSULTASI GRATIS VIA WHATSAPP',
            'consultation_description' => 'Tim expert siap bantu — respon cepat',
            'consultation_button_text' => 'CHAT',
            'consultation_button_link' => 'https://wa.me/6281288977479',
        ]);

        Testimonial::create([
            'subtitle'          => 'DARI PELANGGAN KAMI',
            'title'             => 'APA KATA MEREKA',
            'rating_score'      => '4.9',
            'rating_count_text' => 'dari 500+ ulasan',
            'list' => [
                [
                    'stars'    => 5,
                    'content'  => 'Rakit PC gaming pertama di Jaya PC — komponen original semua. RTX 4070 Super langsung mulus. Sangat direkomendasikan!',
                    'name'     => 'RIZKY HAMDANI',
                    'role'     => 'Gamer — Jakarta Selatan',
                    'initials' => 'RH',
                    'color'    => 'bg-blue-600'
                ],
                [
                    'stars'    => 5,
                    'content'  => 'Beli PC AIO 10 unit untuk kantor. Pelayanan profesional, harga nego bisa, pengiriman tepat waktu. Sudah 2 tahun langganan.',
                    'name'     => 'ANDI SETIAWAN',
                    'role'     => 'IT Manager — Bekasi',
                    'initials' => 'AS',
                    'color'    => 'bg-blue-600'
                ],
                [
                    'stars'    => 5,
                    'content'  => 'Budget Rp5 juta bisa main game AAA smooth. Konsultasinya sabar, bantu pilih komponen yang paling pas.',
                    'name'     => 'DINA NURLITA',
                    'role'     => 'Content Creator — Depok',
                    'initials' => 'DN',
                    'color'    => 'bg-green-600'
                ],
                [
                    'stars'    => 5,
                    'content'  => 'RAM DDR5 dan SSD NVMe harganya paling murah. Garansi resmi, packaging aman. Sudah order 3x.',
                    'name'     => 'FAJAR PRATAMA',
                    'role'     => 'Programmer — Tangerang',
                    'initials' => 'FP',
                    'color'    => 'bg-purple-600'
                ],
                [
                    'stars'    => 5,
                    'content'  => 'Pasang CCTV 8 kamera — instalasi dibantu teknisi, selesai 1 hari. Gambar jernih, harga terjangkau.',
                    'name'     => 'SINTA TRIYANA',
                    'role'     => 'Pemilik Toko — Bogor',
                    'initials' => 'ST',
                    'color'    => 'bg-green-600'
                ],
                [
                    'stars'    => 5,
                    'content'  => 'Workstation editing 1 tahun — render 4K lancar. Support WhatsApp selalu cepat kalau ada pertanyaan teknis.',
                    'name'     => 'MUHAMMAD WAHYU',
                    'role'     => 'Video Editor — Bandung',
                    'initials' => 'MW',
                    'color'    => 'bg-orange-600'
                ],
            ],
            'stats' => [
                ['label' => 'PC TERJUAL', 'value' => '5K+'],
                ['label' => 'TAHUN', 'value' => '10+'],
                ['label' => 'PRODUK', 'value' => '500+'],
            ]
        ]);

    }
}
