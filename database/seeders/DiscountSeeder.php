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
                    ['sku' => 'PRD-NVIDIA-GPU-0002-16GBGDDR6X',           'type' => 'percentage', 'value' => 8,      'max_qty' => 50],
                    ['sku' => 'PRD-KINGSTON-RAM-0001-16GBDDR43200',        'type' => 'percentage', 'value' => 15,     'max_qty' => 100],
                    ['sku' => 'PRD-INTEL-CPU-0001-24C32T60GHZLGA1700',    'type' => 'fixed',      'value' => 500000, 'max_qty' => null],
                ],
            ],
            [
                'title'       => 'Flash Sale Storage',
                'description' => 'Harga spesial produk storage pilihan, terbatas!',
                'start_date'  => '2026-05-16',
                'end_date'    => '2026-06-15',
                'is_active'   => true,
                'items'       => [
                    ['sku' => 'PRD-SAMSUNG-STORAGE-0001-2TBPCIE40',       'type' => 'percentage', 'value' => 10,    'max_qty' => 30],
                    ['sku' => 'PRD-KINGSTON-STORAGE-0001-1TBPCIE40',      'type' => 'fixed',      'value' => 50000, 'max_qty' => null],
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
                    'discount_id'    => $discount->id,
                    'product_sku_id' => $sku->id,
                    'type'           => $item['type'],
                    'value'          => $item['value'],
                    'max_qty'        => $item['max_qty'] ?? null,
                ]);
            }
        }
    }
}
