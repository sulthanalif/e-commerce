<?php

namespace Database\Seeders;

use App\Models\Discount;
use App\Models\DiscountItem;
use App\Models\ProductSku;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DiscountSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('discount_items')->delete();
        Discount::query()->delete();

        $discounts = [
            [
                'title'       => 'Gajian Sale Mei 2026',
                'description' => 'Diskon spesial akhir bulan untuk komponen gaming pilihan.',
                'start_date'  => '2026-05-16',
                'end_date'    => '2026-05-31',
                'is_active'   => true,
                'items'       => [
                    ['sku' => 'NV-RTX4070TIS-16G', 'type' => 'percentage', 'value' => 8],
                    ['sku' => 'KIN-FURY-16GB-D4',  'type' => 'percentage', 'value' => 15],
                    ['sku' => 'INTEL-I9-14900K',    'type' => 'fixed',      'value' => 500000],
                ],
            ],
            [
                'title'       => 'Flash Sale Storage',
                'description' => 'Harga spesial produk storage pilihan, terbatas!',
                'start_date'  => '2026-05-16',
                'end_date'    => '2026-06-15',
                'is_active'   => true,
                'items'       => [
                    ['sku' => 'SAM-990P-2TB', 'type' => 'percentage', 'value' => 10],
                    ['sku' => 'KIN-NV3-1TB',  'type' => 'fixed',      'value' => 50000],
                ],
            ],
        ];

        foreach ($discounts as $d) {
            $discount = Discount::create([
                'title'       => $d['title'],
                'description' => $d['description'],
                'start_date'  => $d['start_date'],
                'end_date'    => $d['end_date'],
                'is_active'   => $d['is_active'],
            ]);

            foreach ($d['items'] as $item) {
                $sku = ProductSku::where('sku_code', $item['sku'])->first();
                if (! $sku) {
                    continue;
                }
                DiscountItem::create([
                    'discount_id' => $discount->id,
                    'product_id'  => $sku->product_id,
                    'type'        => $item['type'],
                    'value'       => $item['value'],
                ]);
            }
        }
    }
}
