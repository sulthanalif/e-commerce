<?php

namespace App\Imports;

use App\Models\ProductSku;
use Illuminate\Support\Facades\Validator;

class ProductPriceUpdateImport
{
    public array $errors  = [];
    public int   $updated = 0;
    public int   $skipped = 0;

    public function import(array $rows): void
    {
        foreach ($rows as $index => $row) {
            $line = $index + 2;

            $row = array_map('trim', $row);

            // Minimal butuh salah satu identifier + price
            $skuCode      = $row['sku_code']      ?? '';
            $warehouseSku = $row['warehouse_sku'] ?? '';

            if (empty($skuCode) && empty($warehouseSku)) {
                $this->errors[] = "Baris {$line}: Harus mengisi sku_code atau warehouse_sku.";
                $this->skipped++;
                continue;
            }

            $validator = Validator::make($row, [
                'price' => 'required|numeric|min:0',
            ]);

            if ($validator->fails()) {
                $this->errors[] = "Baris {$line}: " . implode(', ', $validator->errors()->all());
                $this->skipped++;
                continue;
            }

            // Cari SKU: utamakan sku_code, fallback ke warehouse_sku
            $sku = null;
            if ($skuCode !== '') {
                $sku = ProductSku::where('sku_code', $skuCode)->first();
            }
            if (! $sku && $warehouseSku !== '') {
                $sku = ProductSku::where('warehouse_sku', $warehouseSku)->first();
            }

            if (! $sku) {
                $identifier = $skuCode ?: $warehouseSku;
                $this->errors[] = "Baris {$line}: SKU '{$identifier}' tidak ditemukan.";
                $this->skipped++;
                continue;
            }

            $update = ['price' => (float) $row['price']];

            if (isset($row['cost_price']) && $row['cost_price'] !== '') {
                if (is_numeric($row['cost_price'])) {
                    $update['cost_price'] = (float) $row['cost_price'];
                } else {
                    $this->errors[] = "Baris {$line}: cost_price '{$row['cost_price']}' bukan angka, dilewati.";
                }
            }

            $sku->update($update);
            $this->updated++;
        }
    }
}
