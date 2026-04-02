<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\FeaturedSection;
use App\Models\GamingPc;
use App\Models\Header;
use App\Models\Product;
use App\Models\SearchingCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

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

    }
}
