<?php

namespace Database\Seeders;

use App\Models\Brand;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BrandSeeder extends Seeder
{
    /**
     * Menyemai barisan brand partner elit ke dalam istana digital.
     */
    public function run(): void
    {

        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        Brand::truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        $brands = [
            [
                'name' => 'ASUS',
                'description' => 'In Search of Incredible. Pemimpin pasar motherboard dan kartu grafis global.',
                'order' => 1
            ],
            [
                'name' => 'MSI',
                'description' => 'True Gaming. Brand terkemuka untuk perangkat gaming dan workstation.',
                'order' => 2
            ],
            [
                'name' => 'GIGABYTE',
                'description' => 'Upgrade Your Life. Inovasi teknologi untuk komponen PC berkualitas tinggi.',
                'order' => 3
            ],
            [
                'name' => 'CORSAIR',
                'description' => 'Perangkat gaming berperforma tinggi dan komponen PC enthusiast.',
                'order' => 4
            ],
            [
                'name' => 'SAMSUNG',
                'description' => 'Teknologi penyimpanan SSD dan memori tercepat di dunia.',
                'order' => 5
            ],
            [
                'name' => 'NVIDIA',
                'description' => 'World leader in AI computing and GeForce gaming GPUs.',
                'order' => 6
            ],
            [
                'name' => 'INTEL',
                'description' => 'Prosesor generasi terbaru untuk performa komputasi tanpa batas.',
                'order' => 7
            ],
            [
                'name' => 'AMD',
                'description' => 'Ryzen & Radeon — Solusi prosesor dan kartu grafis yang kompetitif.',
                'order' => 8
            ],
            [
                'name' => 'KINGSTON',
                'description' => 'Solusi memori dan penyimpanan data terpercaya selama puluhan tahun.',
                'order' => 9
            ],
            [
                'name' => 'TP-LINK',
                'description' => 'Penyedia perangkat networking nomor satu di dunia.',
                'order' => 10
            ],
            [
                'name' => 'LG',
                'description' => 'Monitor gaming UltraGear dan panel display berkualitas premium.',
                'order' => 11
            ],
            [
                'name' => 'LOGITECH',
                'description' => 'Periferal gaming dan kantor dengan presisi serta kenyamanan tinggi.',
                'order' => 12
            ],
        ];

        foreach ($brands as $brand) {
            Brand::updateOrCreate(
                ['name' => $brand['name']], // Unik berdasarkan nama
                [
                    'slug'        => Str::slug($brand['name']),
                    'description' => $brand['description'],
                    'order'       => $brand['order'],
                    'is_active'   => true,
                    'logo'        => 'brands/default-' . Str::slug($brand['name']) . '.webp',
                ]
            );
        }
    }
}
