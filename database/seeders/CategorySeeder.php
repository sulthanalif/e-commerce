<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        // Bersihkan data lama agar id auto-increment kembali ke 1
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        Category::truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        $categories = [
            [
                'name' => 'GAMING & PC COMPONENTS',
                'icon' => 'Cpu', // Contoh Icon Lucide
                'children' => [
                    ['name' => 'GPU', 'description' => 'NVIDIA & AMD', 'icon' => 'Gpu'],
                    ['name' => 'CPU', 'description' => 'Intel & AMD', 'icon' => 'Cpu'],
                    ['name' => 'RAM', 'description' => 'DDR4 & DDR5', 'icon' => 'CircuitBoard'],
                    ['name' => 'STORAGE', 'description' => 'SSD & HDD', 'icon' => 'HardDrive'],
                    ['name' => 'MOBO', 'description' => 'AM5 & LGA', 'icon' => 'Microchip'],
                    ['name' => 'PSU', 'description' => 'Gold/Plat', 'icon' => 'Zap'],
                    ['name' => 'PC CASE', 'description' => 'ATX & ITX', 'icon' => 'Box'],
                    ['name' => 'COOLING', 'description' => 'CPU Cooler & AIO', 'icon' => 'Wind'],
                    ['name' => 'PRE-BUILT', 'description' => 'Siap pakai', 'icon' => 'PcCase'],
                ]
            ],
            [
                'name' => 'OFFICE & PRODUKTIVITAS',
                'icon' => 'Briefcase',
                'children' => [
                    ['name' => 'PC AIO', 'description' => 'All-in-One', 'icon' => 'Monitor'],
                    ['name' => 'MINI PC', 'description' => 'Compact', 'icon' => 'BoxSelect'],
                    ['name' => 'MONITOR', 'description' => 'IPS & VA', 'icon' => 'Tv'],
                    ['name' => 'KEYBOARD', 'description' => 'Office', 'icon' => 'Keyboard'],
                    ['name' => 'NETWORKING', 'description' => 'Router', 'icon' => 'Wifi'],
                    ['name' => 'CCTV', 'description' => 'Indoor & Out', 'icon' => 'Camera'],
                    ['name' => 'SOFTWARE', 'description' => 'Lisensi', 'icon' => 'FileCode'],
                    ['name' => 'ENCLOSURE', 'description' => 'HDD & SSD', 'icon' => 'Database'],
                ]
            ],
        ];

        foreach ($categories as $cat) {
            // 1. Buat Kategori Utama (Parent)
            $parent = Category::create([
                'name'        => $cat['name'],
                'slug'        => Str::slug($cat['name']),
                'icon'        => $cat['icon'],
                'parent_id'   => null,
                'is_active'   => true,
            ]);

            // 2. Buat Sub-Kategori (Children) sesuai gambar
            if (isset($cat['children'])) {
                foreach ($cat['children'] as $child) {
                    Category::create([
                        'name'        => $child['name'],
                        'slug'        => Str::slug($child['name']),
                        'description' => $child['description'],
                        'icon'        => $child['icon'],
                        'parent_id'   => $parent->id,
                        'is_active'   => true,
                    ]);
                }
            }
        }

    }
}
