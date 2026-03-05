<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Elektronik',
                'children' => [
                    ['name' => 'Smartphone'],
                    ['name' => 'Laptop & PC'],
                    ['name' => 'Audio & Speaker'],
                ]
            ],
            [
                'name' => 'Fashion',
                'children' => [
                    ['name' => 'Pakaian Pria'],
                    ['name' => 'Pakaian Wanita'],
                    ['name' => 'Sepatu & Sandal'],
                ]
            ],
            [
                'name' => 'Rumah Tangga',
                'children' => [
                    ['name' => 'Furniture'],
                    ['name' => 'Dapur'],
                    ['name' => 'Dekorasi'],
                ]
            ],
            [
                'name' => 'Kesehatan & Kecantikan',
                'children' => [
                    ['name' => 'Perawatan Wajah'],
                    ['name' => 'Suplemen'],
                ]
            ],
        ];

        foreach ($categories as $cat) {
            // 1. Buat Kategori Utama (Parent)
            $parent = Category::create([
                'name'      => $cat['name'],
                'slug'      => Str::slug($cat['name']),
                'parent_id' => null, // Kategori Utama
            ]);

            // 2. Buat Sub-Kategori (Children) jika ada
            if (isset($cat['children'])) {
                foreach ($cat['children'] as $child) {
                    Category::create([
                        'name'      => $child['name'],
                        'slug'      => Str::slug($child['name']),
                        'parent_id' => $parent->id, // Hubungkan ke ID parent di atas
                    ]);
                }
            }
        }
    }
}