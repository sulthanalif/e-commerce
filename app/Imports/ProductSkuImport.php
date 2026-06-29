<?php

namespace App\Imports;

use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductSku;
use App\Traits\GeneratesSkuCode;
use Illuminate\Support\Facades\Validator;

class ProductSkuImport
{
    use GeneratesSkuCode;

    public array $errors  = [];
    public int   $created = 0;
    public int   $skipped = 0;

    public function import(array $rows): void
    {
        foreach ($rows as $index => $row) {
            $line = $index + 2;

            $row = array_map('trim', $row);

            $validator = Validator::make($row, [
                'online_code' => 'required|string',
                'price'       => 'required|numeric|min:0',
                'stock'       => 'required|integer|min:0',
                'weight'      => 'required|numeric|min:1',
            ]);

            if ($validator->fails()) {
                $this->errors[] = "Baris {$line}: " . implode(', ', $validator->errors()->all());
                $this->skipped++;
                continue;
            }

            // Col A stores "CODE | Name" — extract just the code part
            $onlineCode = trim(explode('|', $row['online_code'])[0]);

            $product = Product::with(['brand', 'category'])
                ->where('online_code', $onlineCode)
                ->first();

            if (! $product) {
                $this->errors[] = "Baris {$line}: Produk dengan kode online '{$onlineCode}' tidak ditemukan.";
                $this->skipped++;
                continue;
            }

            if (! empty($row['warehouse_sku']) && ProductSku::where('warehouse_sku', $row['warehouse_sku'])->exists()) {
                $this->errors[] = "Baris {$line}: SKU Gudang '{$row['warehouse_sku']}' sudah digunakan.";
                $this->skipped++;
                continue;
            }

            // Kumpulkan variant values dari kolom attribute_N_name / attribute_N_value
            $variantValues = [];
            $attributeMap  = [];

            for ($i = 1; array_key_exists("attribute_{$i}_name", $row); $i++) {
                $name  = $row["attribute_{$i}_name"]  ?? '';
                $value = $row["attribute_{$i}_value"] ?? '';
                if ($name !== '' && $value !== '') {
                    $attr = ProductAttribute::firstOrCreate(['name' => $name]);
                    $variantValues[]        = $value;
                    $attributeMap[$name] = ['attribute_id' => $attr->id, 'value' => $value];
                }
            }

            $skuCode = $this->generateUniqueSkuCode(
                $product->name,
                $product->brand?->name,
                $product->category?->name ?? '',
                $variantValues,
                $product->online_code,
            );

            $sku = $product->skus()->create([
                'sku_code'      => $skuCode,
                'warehouse_sku' => $row['warehouse_sku'] ?? null ?: null,
                'price'         => (float) $row['price'],
                'stock'         => (int) $row['stock'],
                'weight'        => (float) $row['weight'],
                'length'        => is_numeric($row['length'] ?? '')  ? (float) $row['length']  : null,
                'width'         => is_numeric($row['width']  ?? '')  ? (float) $row['width']   : null,
                'height'        => is_numeric($row['height'] ?? '')  ? (float) $row['height']  : null,
            ]);

            foreach ($attributeMap as $entry) {
                $sku->attributeValues()->create([
                    'attribute_id' => $entry['attribute_id'],
                    'value'        => $entry['value'],
                ]);
            }

            $this->created++;
        }
    }
}
