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
    public int   $updated = 0;
    public int   $skipped = 0;

    // ponytail: preloaded once in preload(), read/written in place during the loop
    // so hundreds of rows don't each fire their own attribute/product/SKU queries.
    private array $attributeCache      = [];
    private array $productByOnlineCode = [];
    private array $skuBySkuCode        = [];
    private array $variantFingerprints = []; // product_id => [fingerprint => true]
    private array $warehouseSkuSet     = []; // warehouse_sku => true

    public function import(array $rows): void
    {
        $this->preload($rows);

        $seenInFile = []; // [product_id|fingerprint => line] for within-file dedup

        foreach ($rows as $index => $row) {
            $line = $index + 2;

            $row = array_map('trim', $row);

            // Skip rows where the user left SKU input columns blank
            if (empty($row['price']) && empty($row['stock']) && empty($row['weight'])) {
                $this->skipped++;
                continue;
            }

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

            // ── UPDATE existing SKU ───────────────────────────────────
            $skuCode = $row['sku_code'] ?? '';
            if ($skuCode !== '') {
                $sku = $this->skuBySkuCode[$skuCode] ?? null;
                if (! $sku) {
                    $this->errors[] = "Baris {$line}: SKU dengan kode '{$skuCode}' tidak ditemukan.";
                    $this->skipped++;
                    continue;
                }

                $sku->update([
                    'warehouse_sku' => $row['warehouse_sku'] ?: null,
                    'price'         => (float) $row['price'],
                    'stock'         => (int) $row['stock'],
                    'weight'        => (float) $row['weight'],
                    'length'        => is_numeric($row['length'] ?? '') ? (float) $row['length'] : null,
                    'width'         => is_numeric($row['width']  ?? '') ? (float) $row['width']  : null,
                    'height'        => is_numeric($row['height'] ?? '') ? (float) $row['height'] : null,
                ]);

                $this->updated++;
                continue;
            }

            // ── CREATE new SKU ────────────────────────────────────────
            // online_code col may store "CODE | Name" (old template format) — extract code part
            $onlineCode = trim(explode('|', $row['online_code'])[0]);

            $product = $this->productByOnlineCode[$onlineCode] ?? null;

            if (! $product) {
                $this->errors[] = "Baris {$line}: Produk dengan kode online '{$onlineCode}' tidak ditemukan.";
                $this->skipped++;
                continue;
            }

            if (! empty($row['warehouse_sku']) && isset($this->warehouseSkuSet[$row['warehouse_sku']])) {
                $this->errors[] = "Baris {$line}: SKU Gudang '{$row['warehouse_sku']}' sudah digunakan.";
                $this->skipped++;
                continue;
            }

            $variantValues = [];
            $attributeMap  = [];

            for ($i = 1; array_key_exists("attribute_{$i}_name", $row); $i++) {
                $name  = $row["attribute_{$i}_name"]  ?? '';
                $value = $row["attribute_{$i}_value"] ?? '';
                if ($name !== '' && $value !== '') {
                    if (! isset($this->attributeCache[$name])) {
                        $this->attributeCache[$name] = ProductAttribute::firstOrCreate(['name' => $name]);
                    }
                    $attr                   = $this->attributeCache[$name];
                    $variantValues[]        = $value;
                    $attributeMap[$name]    = ['attribute_id' => $attr->id, 'value' => $value];
                }
            }

            // ── Duplicate variant check ───────────────────────────────
            $fingerprint = $this->variantFingerprint($attributeMap);
            $fileKey     = $product->id . '|' . $fingerprint;

            if (isset($seenInFile[$fileKey])) {
                $label = $variantValues ? implode(', ', $variantValues) : '(tanpa varian)';
                $this->errors[] = "Baris {$line}: Varian '{$label}' duplikat dalam file (sama dengan baris {$seenInFile[$fileKey]}).";
                $this->skipped++;
                continue;
            }
            $seenInFile[$fileKey] = $line;

            if (isset($this->variantFingerprints[$product->id][$fingerprint])) {
                $label = $variantValues ? implode(', ', $variantValues) : '(tanpa varian)';
                $this->errors[] = "Baris {$line}: Varian '{$label}' sudah ada untuk produk '{$product->name}'.";
                $this->skipped++;
                continue;
            }
            $this->variantFingerprints[$product->id][$fingerprint] = true;

            $generatedCode = $this->generateUniqueSkuCode(
                $product->name,
                $product->brand?->name,
                $product->category?->name ?? '',
                $variantValues,
                $product->online_code,
            );

            $sku = $product->skus()->create([
                'sku_code'      => $generatedCode,
                'warehouse_sku' => $row['warehouse_sku'] ?: null,
                'price'         => (float) $row['price'],
                'stock'         => (int) $row['stock'],
                'weight'        => (float) $row['weight'],
                'length'        => is_numeric($row['length'] ?? '') ? (float) $row['length']  : null,
                'width'         => is_numeric($row['width']  ?? '') ? (float) $row['width']   : null,
                'height'        => is_numeric($row['height'] ?? '') ? (float) $row['height']  : null,
            ]);

            foreach ($attributeMap as $entry) {
                $sku->attributeValues()->create([
                    'attribute_id' => $entry['attribute_id'],
                    'value'        => $entry['value'],
                ]);
            }

            if (! empty($row['warehouse_sku'])) {
                $this->warehouseSkuSet[$row['warehouse_sku']] = true;
            }

            $this->created++;
        }
    }

    // ── Preload lookups once per import instead of once per row ───────

    private function preload(array $rows): void
    {
        $this->attributeCache = ProductAttribute::all()->keyBy('name')->all();

        $onlineCodes   = [];
        $skuCodes      = [];
        $warehouseSkus = [];

        foreach ($rows as $row) {
            $row = array_map('trim', $row);

            if (($row['sku_code'] ?? '') !== '') {
                $skuCodes[] = $row['sku_code'];
            } elseif (! empty($row['online_code'])) {
                $onlineCodes[] = trim(explode('|', $row['online_code'])[0]);
            }

            if (! empty($row['warehouse_sku'])) $warehouseSkus[] = $row['warehouse_sku'];
        }

        if ($onlineCodes) {
            $this->productByOnlineCode = Product::with(['brand', 'category', 'skus.attributeValues'])
                ->whereIn('online_code', array_unique($onlineCodes))
                ->get()
                ->keyBy('online_code')
                ->all();

            foreach ($this->productByOnlineCode as $product) {
                $this->variantFingerprints[$product->id] = $this->fingerprintSet($product->skus);
            }
        }

        if ($skuCodes) {
            $this->skuBySkuCode = ProductSku::whereIn('sku_code', array_unique($skuCodes))->get()->keyBy('sku_code')->all();
        }

        if ($warehouseSkus) {
            $this->warehouseSkuSet = array_fill_keys(
                ProductSku::whereIn('warehouse_sku', array_unique($warehouseSkus))->pluck('warehouse_sku')->all(),
                true
            );
        }
    }

    private function fingerprintSet(iterable $skus): array
    {
        $set = [];
        foreach ($skus as $sku) {
            $parts = [];
            foreach ($sku->attributeValues as $av) {
                $parts[] = $av->attribute_id . ':' . strtolower($av->value);
            }
            sort($parts);
            $set[implode('|', $parts)] = true;
        }
        return $set;
    }

    private function variantFingerprint(array $attributeMap): string
    {
        $parts = [];
        foreach ($attributeMap as $entry) {
            $parts[] = $entry['attribute_id'] . ':' . strtolower($entry['value']);
        }
        sort($parts);
        return implode('|', $parts);
    }
}
