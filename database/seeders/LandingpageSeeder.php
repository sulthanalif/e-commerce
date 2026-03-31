<?php

namespace Database\Seeders;

use App\Models\Header;
use Illuminate\Database\Seeder;

class LandingpageSeeder extends Seeder
{
    public function run(): void
    {
        // Bersihkan data lama agar selalu fresh
        Header::truncate();

        $header = [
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
                    'image' => 'images/hero.webp' // Hamba tambahkan path contoh
                ],
            ],
            'footer' => [
                [
                    'title' => 'Garansi Resmi',
                    'sub_title' => 'Distributor Terpercaya',
                    'icon' => 'ShieldCheck',
                ],
                [
                    'title' => 'Pengiriman Cepat',
                    'sub_title' => 'Same-day Tersedia',
                    'icon' => 'Truck',
                ],
                [
                    'title' => 'Konsultasi Gratis',
                    'sub_title' => 'Expert via WA',
                    'icon' => 'MessageSquare',
                ],
                [
                    'title' => 'Cicilan 0%',
                    'sub_title' => 'Via Kartu Kredit',
                    'icon' => 'CreditCard',
                ]
            ],
        ];

        Header::create($header);
    }
}
