<?php

namespace Database\Seeders;

use App\Models\Appearance;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            UserSeeder::class,
            CategorySeeder::class,
            BrandSeeder::class,
            ProductSeeder::class,
            PcPackageSeeder::class,
            DiscountSeeder::class,
            LandingpageSeeder::class,
            PartnerBrandSectionSeeder::class,
        ]);

        $options = [
            'edited_by' => 1,
            'name_app' => "E-Commerce",
        ];

        Appearance::create($options);
    }
}
