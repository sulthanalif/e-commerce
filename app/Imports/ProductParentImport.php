<?php

namespace App\Imports;

use App\Jobs\ProcessProductImages;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Traits\GeneratesSkuCode;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class ProductParentImport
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

            if (empty($row['name']) && empty($row['category']) && empty($row['description'])) {
                continue;
            }

            $validator = Validator::make($row, [
                'name'        => 'required|string|max:255',
                'category'    => 'required|string',
                'description' => 'required|string',
            ]);

            if ($validator->fails()) {
                $this->errors[] = "Baris {$line}: " . implode(', ', $validator->errors()->all());
                $this->skipped++;
                continue;
            }

            if (Product::where('name', $row['name'])->exists()) {
                $this->errors[] = "Baris {$line}: Produk '{$row['name']}' sudah ada, dilewati.";
                $this->skipped++;
                continue;
            }

            $category = Category::whereRaw('LOWER(name) = ?', [strtolower($row['category'])])->first()
                ?? Category::create([
                    'name'      => $row['category'],
                    'slug'      => $this->makeUniqueSlug($row['category'], Category::class),
                    'is_active' => true,
                ]);

            $brand = null;
            if (! empty($row['brand'])) {
                $brand = Brand::whereRaw('LOWER(name) = ?', [strtolower($row['brand'])])->first()
                    ?? Brand::create([
                        'name'      => $row['brand'],
                        'slug'      => $this->makeUniqueSlug($row['brand'], Brand::class),
                        'is_active' => true,
                    ]);
            }

            $tags = null;
            if (! empty($row['tags'])) {
                $tags = array_map('trim', explode(',', $row['tags']));
            }

            $parsedAttrNames = [];
            if (! empty($row['attribute_names'])) {
                $parsedAttrNames = array_values(array_filter(array_map('trim', explode(',', $row['attribute_names']))));
                foreach ($parsedAttrNames as $attrName) {
                    ProductAttribute::firstOrCreate(['name' => $attrName]);
                }
            }

            $productCode = ! empty($row['product_code']) ? strtoupper($row['product_code']) : null;

            if ($productCode && Product::where('product_code', $productCode)->exists()) {
                $this->errors[] = "Baris {$line}: Kode produk '{$productCode}' sudah digunakan.";
                $this->skipped++;
                continue;
            }

            $onlineCode = $this->generateProductBaseCode($brand?->name, $category->name);

            $imageUrls = [];
            if (! empty($row['image_urls'])) {
                $imageUrls = array_values(array_filter(array_map('trim', explode(',', $row['image_urls']))));
            }

            $product = Product::create([
                'product_code'      => $productCode,
                'online_code'       => $onlineCode,
                'name'              => $row['name'],
                'slug'              => $this->makeUniqueSlug($row['name']),
                'category_id'       => $category->id,
                'brand_id'          => $brand?->id,
                'description'       => $this->toHtml($row['description']),
                'short_description' => $row['short_description'] ?? null ?: null,
                'warranty'          => $row['warranty'] ?? null ?: null,
                'tags'              => $tags,
                'attribute_names'   => $parsedAttrNames ?: null,
                'is_active'         => isset($row['is_active']) ? (bool) $row['is_active'] : true,
            ]);

            if ($imageUrls) {
                $imageIds = [];
                foreach ($imageUrls as $order => $url) {
                    $imageIds[] = $product->images()->create(['image_path' => '', 'order' => $order])->id;
                }
                ProcessProductImages::dispatch($imageIds, $imageUrls);
            }

            $this->created++;
        }
    }

    private function toHtml(string $text): string
    {
        return implode('', array_map(
            fn ($p) => '<p>' . htmlspecialchars(trim($p), ENT_QUOTES, 'UTF-8') . '</p>',
            array_filter(explode("\n", $text)),
        ));
    }

    private function makeUniqueSlug(string $name, string $model = Product::class): string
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
