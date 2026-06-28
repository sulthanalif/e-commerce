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

            // Kolom price kosong = skip (baris tidak diisi user)
            if ($row['price'] === '' || $row['price'] === null) {
                $this->skipped++;
                continue;
            }

            $validator = Validator::make($row, [
                'price' => 'numeric|min:0',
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

            $sku->update(['price' => (float) $row['price']]);
            $this->updated++;
        }
    }
}
