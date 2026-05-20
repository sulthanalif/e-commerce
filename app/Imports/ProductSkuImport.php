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
                'product_code' => 'required|string',
                'price'        => 'required|numeric|min:0',
                'stock'        => 'required|integer|min:0',
                'weight'       => 'required|numeric|min:1',
            ]);

            if ($validator->fails()) {
                $this->errors[] = "Baris {$line}: " . implode(', ', $validator->errors()->all());
                $this->skipped++;
                continue;
            }

            $product = Product::with(['brand', 'category'])
                ->where('product_code', strtoupper(trim($row['product_code'])))
                ->first();

            if (!$product) {
                $this->errors[] = "Baris {$line}: Produk dengan kode '{$row['product_code']}' tidak ditemukan.";
                $this->skipped++;
                continue;
            }

            if (!empty($row['warehouse_sku']) && ProductSku::where('warehouse_sku', $row['warehouse_sku'])->exists()) {
                $this->errors[] = "Baris {$line}: SKU gudang '{$row['warehouse_sku']}' sudah digunakan.";
                $this->skipped++;
                continue;
            }

            // Kumpulkan variant values dari kolom attribute
            $variantValues = [];
            $attributeMap  = [];

            $i = 1;
            while (array_key_exists("attribute_{$i}_name", $row)) {
                $nameKey  = "attribute_{$i}_name";
                $valueKey = "attribute_{$i}_value";

                if (!empty($row[$nameKey]) && !empty($row[$valueKey])) {
                    $attr = ProductAttribute::firstOrCreate(['name' => $row[$nameKey]]);
                    $variantValues[]              = $row[$valueKey];
                    $attributeMap[$row[$nameKey]] = [
                        'attribute_id' => $attr->id,
                        'value'        => $row[$valueKey],
                    ];
                }
                $i++;
            }

            $skuCode = $this->generateUniqueSkuCode(
                $product->name,
                $product->brand?->name,
                $product->category?->name ?? '',
                $variantValues
            );

            $sku = $product->skus()->create([
                'sku_code'      => $skuCode,
                'warehouse_sku' => $row['warehouse_sku'] ?? null ?: null,
                'price'         => (float) $row['price'],
                'cost_price'    => is_numeric($row['cost_price'] ?? null) ? (float) $row['cost_price'] : null,
                'stock'         => (int) $row['stock'],
                'weight'        => (float) $row['weight'],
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
