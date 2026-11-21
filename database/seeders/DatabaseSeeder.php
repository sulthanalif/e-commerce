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
            // Sebelum PcPackageSeeder: paket memvalidasi budget_tier & type ke master ini.
            PcOptionSeeder::class,
            PcPackageSeeder::class,
            DiscountSeeder::class,
            LandingpageSeeder::class,
            PartnerBrandSectionSeeder::class,
            EventSeeder::class,
            PortfolioSeeder::class,
            LegalPolicySeeder::class,
            BlogSeeder::class,
            VoucherSeeder::class,
            JobCategorySeeder::class,
            JobPostingSeeder::class,
            AffiliateSectionSeeder::class,
            AffiliatePermissionSeeder::class,
            PcCompatibilitySeeder::class,
        ]);

        $superadmin = \App\Models\User::where('email', 'superadmin@gmail.com')->first();

        Appearance::create([
            'edited_by' => $superadmin->id,
            'name_app'  => 'E-Commerce',
        ]);
    }
}
