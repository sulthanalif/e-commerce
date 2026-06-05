<?php

namespace Database\Seeders;

use App\Models\JobCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class JobCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'Teknologi & Engineering',
            'Pemasaran & Sales',
            'Desain & Kreatif',
            'Operasional & Logistik',
            'Human Resources',
        ];

        foreach ($categories as $name) {
            JobCategory::firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'is_active' => true],
            );
        }

        $this->command->info('JobCategorySeeder: ' . count($categories) . ' kategori seeded.');
    }
}
