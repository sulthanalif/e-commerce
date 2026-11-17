<?php

namespace App\Imports;

use App\Jobs\ProcessProductImages;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductSku;
use App\Traits\GeneratesSkuCode;
use Illuminate\Support\Str;

class ProductCombinedImport
{
    use Concerns\SyncsExtraTaxonomy;
    use GeneratesSkuCode;

    public array $errors       = [];
    public int   $products     = 0;
    public int   $skus         = 0;
    public int   $skipped      = 0;

    // ponytail: in-memory caches so hundreds of rows don't fire a query each —
    // preloaded once in preload(), then read/written in place during the loop.
    private array $categoryCache        = [];
    private array $brandCache           = [];
    private array $attributeCache       = [];
    private array $existingProductsByCode = [];
    private array $existingProductsByName = [];
    private array $variantFingerprints  = []; // product_id => [fingerprint => true]
    private array $warehouseSkuSet      = []; // warehouse_sku => true

    public function import(array $rows): void
    {
        // ── Group rows by product_code (if filled) else by name ───────
        $groups = [];
        foreach ($rows as $index => $rawRow) {
            $row = array_map('trim', $rawRow);
            $row['_line'] = $index + 2;

            if (empty($row['name'])) {
                $this->skipped++;
                continue;
            }

            $key = ! empty($row['product_code'])
                ? 'code:' . strtolower($row['product_code'])
                : 'name:' . strtolower($row['name']);

            $groups[$key][] = $row;
        }

        $this->preload($groups);

        // ── Process each product group ────────────────────────────────
        foreach ($groups as $groupRows) {
            $first = $groupRows[0];

            $product = $this->findOrCreateProduct($first, $groupRows);
            if ($product === null) continue; // error already recorded

            $seenInFile = []; // fingerprint → line, for within-file dedup

            // Each row in the group → one SKU
            foreach ($groupRows as $row) {
                $hasSku = ($row['price'] ?? '') !== '' || ($row['stock'] ?? '') !== '' || ($row['weight'] ?? '') !== '';
                if (! $hasSku) continue;

                $this->createSku($product, $row, $seenInFile);
            }
        }
    }

    // ── Preload lookups once per import instead of once per row ───────

    private function preload(array $groups): void
    {
        $this->categoryCache  = Category::all()->keyBy(fn ($c) => strtolower($c->name))->all();
        $this->brandCache     = Brand::all()->keyBy(fn ($b) => strtolower($b->name))->all();
        $this->attributeCache = ProductAttribute::all()->keyBy('name')->all();

        $codes         = [];
        $names         = [];
        $warehouseSkus = [];

        foreach ($groups as $groupRows) {
            $first = $groupRows[0];
            if (! empty($first['product_code'])) $codes[] = strtoupper($first['product_code']);
            $names[] = strtolower($first['name']);

            foreach ($groupRows as $row) {
                if (! empty($row['warehouse_sku'])) $warehouseSkus[] = $row['warehouse_sku'];
            }
        }

        $products = ($codes || $names)
            ? Product::with(['brand', 'category', 'skus.attributeValues'])
                ->where(function ($q) use ($codes, $names) {
                    if ($codes) $q->whereIn('product_code', array_unique($codes));
                    if ($names) $q->orWhereRaw('LOWER(name) IN (' . implode(',', array_fill(0, count(array_unique($names)), '?')) . ')', array_values(array_unique($names)));
                })
                ->get()
            : collect();

        foreach ($products as $product) {
            if ($product->product_code) $this->existingProductsByCode[$product->product_code] = $product;
            $this->existingProductsByName[strtolower($product->name)] = $product;
            $this->variantFingerprints[$product->id] = $this->fingerprintSet($product->skus);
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

    // ── Find existing product (by product_code or name) or create new ─

    private function findOrCreateProduct(array $row, array $groupRows = []): ?Product
    {
        $line = $row['_line'];

        // Check existing by product_code first, then by name
        $existing = null;
        if (! empty($row['product_code'])) {
            $existing = $this->existingProductsByCode[strtoupper($row['product_code'])] ?? null;
        }
        if (! $existing) {
            $existing = $this->existingProductsByName[strtolower($row['name'])] ?? null;
        }

        if ($existing) return $existing;

        // ── Create parent ─────────────────────────────────────────────
        $categoryKey = strtolower($row['category'] ?? '');
        $category    = $this->categoryCache[$categoryKey] ?? null;
        if (! $category && ! empty($row['category'])) {
            $category = Category::create(['name' => $row['category'], 'slug' => $this->uniqueSlug($row['category'], Category::class), 'is_active' => true]);
            $this->categoryCache[$categoryKey] = $category;
        }

        if (! $category) {
            $this->errors[] = "Baris {$line}: Kolom 'category' wajib diisi.";
            $this->skipped++;
            return null;
        }

        $brand = null;
        if (! empty($row['brand'])) {
            $brandKey = strtolower($row['brand']);
            $brand    = $this->brandCache[$brandKey] ?? null;
            if (! $brand) {
                $brand = Brand::create(['name' => $row['brand'], 'slug' => $this->uniqueSlug($row['brand'], Brand::class), 'is_active' => true]);
                $this->brandCache[$brandKey] = $brand;
            }
        }

        $tags = ! empty($row['tags'])
            ? array_values(array_filter(array_map('trim', explode(',', $row['tags']))))
            : null;

        // Collect unique attribute names from all SKU rows in this group
        $attrNames = [];
        foreach ($groupRows as $r) {
            for ($i = 1; $i <= 4; $i++) {
                $n = self::cleanCell($r["attribute_{$i}_name"] ?? '');
                if ($n !== '') $attrNames[] = $n;
            }
        }
        $attrNames = array_values(array_unique($attrNames));
        foreach ($attrNames as $n) {
            if (! isset($this->attributeCache[$n])) {
                $this->attributeCache[$n] = ProductAttribute::firstOrCreate(['name' => $n]);
            }
        }

        $productCode = ! empty($row['product_code']) ? strtoupper($row['product_code']) : null;
        if ($productCode && Product::where('product_code', $productCode)->exists()) {
            // Already caught by existing check above; shouldn't reach here
            $this->errors[] = "Baris {$line}: Kode toko '{$productCode}' sudah digunakan.";
            $this->skipped++;
            return null;
        }

        $onlineCode = $this->generateProductBaseCode($brand?->name, $category->name);

        $product = Product::create([
            'product_code'      => $productCode,
            'online_code'       => $onlineCode,
            'name'              => $row['name'],
            'slug'              => $this->uniqueSlug($row['name'], Product::class),
            'category_id'       => $category->id,
            'brand_id'          => $brand?->id,
            'description'       => ! empty($row['description']) ? $this->toHtml($row['description']) : null,
            'short_description' => $row['short_description'] ?: null,
            'warranty'          => $row['warranty'] ?: null,
            'tags'              => $tags,
            'attribute_names'   => $attrNames ?: null,
            'is_active'         => isset($row['is_active']) ? (bool) $row['is_active'] : true,
        ]);
        // Avoid a lazy-load query per SKU row later (createSku reads brand/category name).
        $product->setRelation('category', $category);
        $product->setRelation('brand', $brand);
        $this->syncExtrasFromRow($product, $row, $line);

        // Queue image downloads if URLs provided
        $urls = array_values(array_filter(array_map('trim', [
            $row['image_url_1'] ?? '',
            $row['image_url_2'] ?? '',
            $row['image_url_3'] ?? '',
            $row['image_url_4'] ?? '',
            $row['image_url_5'] ?? '',
        ])));
        if ($urls) {
            $imgIds = [];
            foreach ($urls as $order => $url) {
                $imgIds[] = $product->images()->create(['image_path' => '', 'order' => $order])->id;
            }
            ProcessProductImages::dispatch($imgIds, $urls);
        }

        $this->products++;
        return $product;
    }

    // ── Create one SKU for the given product ──────────────────────────

    private function createSku(Product $product, array $row, array &$seenInFile = []): void
    {
        $line = $row['_line'];

        if (($row['price'] ?? '') === '' || ($row['stock'] ?? '') === '' || ($row['weight'] ?? '') === '') {
            $this->errors[] = "Baris {$line}: price, stock, dan weight wajib diisi untuk membuat SKU.";
            $this->skipped++;
            return;
        }

        if (! empty($row['warehouse_sku']) && isset($this->warehouseSkuSet[$row['warehouse_sku']])) {
            $this->errors[] = "Baris {$line}: SKU Gudang '{$row['warehouse_sku']}' sudah digunakan.";
            $this->skipped++;
            return;
        }

        $variantValues = [];
        $attributeMap  = [];

        for ($i = 1; array_key_exists("attribute_{$i}_name", $row); $i++) {
            $name  = self::cleanCell($row["attribute_{$i}_name"]  ?? '');
            $value = self::cleanCell($row["attribute_{$i}_value"] ?? '');
            if ($name !== '' && $value !== '') {
                if (! isset($this->attributeCache[$name])) {
                    $this->attributeCache[$name] = ProductAttribute::firstOrCreate(['name' => $name]);
                }
                $attr                = $this->attributeCache[$name];
                $variantValues[]     = $value;
                $attributeMap[$name] = ['attribute_id' => $attr->id, 'value' => $value];
            }
        }

        // ── Duplicate variant check ───────────────────────────────────
        $fingerprint = $this->variantFingerprint($attributeMap);

        if (isset($seenInFile[$fingerprint])) {
            $label = $variantValues ? implode(', ', $variantValues) : '(tanpa varian)';
            $this->errors[] = "Baris {$line}: Varian '{$label}' duplikat dalam file (sama dengan baris {$seenInFile[$fingerprint]}).";
            $this->skipped++;
            return;
        }
        $seenInFile[$fingerprint] = $line;

        if (isset($this->variantFingerprints[$product->id][$fingerprint])) {
            $label = $variantValues ? implode(', ', $variantValues) : '(tanpa varian)';
            $this->errors[] = "Baris {$line}: Varian '{$label}' sudah ada untuk produk '{$product->name}'.";
            $this->skipped++;
            return;
        }
        $this->variantFingerprints[$product->id][$fingerprint] = true;

        $skuCode = $this->generateUniqueSkuCode(
            $product->name,
            $product->brand?->name,
            $product->category?->name ?? '',
            $variantValues,
            $product->online_code,
        );

        $sku = $product->skus()->create([
            'sku_code'      => $skuCode,
            'warehouse_sku' => $row['warehouse_sku'] ?: null,
            'price'         => (float) $row['price'],
            'stock'         => (int)   $row['stock'],
            'weight'        => (float) $row['weight'],
            'length'        => is_numeric($row['length'] ?? '') ? (float) $row['length'] : null,
            'width'         => is_numeric($row['width']  ?? '') ? (float) $row['width']  : null,
            'height'        => is_numeric($row['height'] ?? '') ? (float) $row['height'] : null,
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

        $this->skus++;
    }

    /**
     * Sel yang isinya RUMUS, bukan hasilnya, dianggap kosong.
     *
     * Import pernah menelan 445 nama atribut berbentuk `=_xlfn.IFS(...)` (rumus
     * tanpa cached value di file XLSX-nya). Nama sepanjang itu lolos ke DB dan
     * bikin bulk edit produk menolak seluruh batch.
     */
    private static function cleanCell(mixed $cell): string
    {
        $value = trim((string) $cell);

        return str_starts_with($value, '=') ? '' : $value;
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

    private function toHtml(string $text): string
    {
        // If content already contains HTML tags, use as-is (don't double-encode)
        if (strip_tags($text) !== $text) {
            return $text;
        }

        // Plain text — wrap each non-empty line in <p>
        return implode('', array_map(
            fn ($p) => '<p>' . htmlspecialchars(trim($p), ENT_QUOTES, 'UTF-8') . '</p>',
            array_filter(explode("\n", $text)),
        ));
    }

    private function uniqueSlug(string $name, string $model): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $i    = 2;
        while ($model::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }
        return $slug;
    }
}
