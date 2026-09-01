<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\PartnerBrandSection;
use App\Models\Product;
use Illuminate\Database\Seeder;

class PartnerBrandSectionSeeder extends Seeder
{
    public function run(): void
    {
        $brand = Brand::where('slug', 'asus')->first();

        if (! $brand) {
            $this->command->warn('Brand ASUS tidak ditemukan, skip PartnerBrandSectionSeeder.');
            return;
        }

        $productIds = Product::where('brand_id', $brand->id)
            ->where('is_active', true)
            ->limit(4)
            ->pluck('id')
            ->toArray();

        PartnerBrandSection::updateOrCreate(
            ['brand_id' => $brand->id],
            [
                'brand_ids'       => [$brand->id],
                'product_ids'     => $productIds,
                'start_date'      => now()->subMonth()->toDateString(),
                'end_date'        => now()->addYear()->toDateString(),
                'is_active'       => true,

                'banner_badge'    => 'Koleksi Terbaru 2025',
                'banner_title'    => "ASUS ROG STRIX\nSeries Gaming",
                'banner_subtitle' => 'Republic of Gamers — For Those Who Dare',
                'banner_cta_text' => 'Eksplorasi Koleksi',
                'banner_cta_link' => '/shop?brand=asus',
                'banner_image'    => null,
                'banner_bg_from'  => '#0a0a14',
                'banner_bg_to'    => '#0d1b3e',
            ]
        );

        $this->command->info("PartnerBrandSection seeded: ASUS, " . count($productIds) . " produk.");
    }
}
