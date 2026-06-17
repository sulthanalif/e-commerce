<?php

namespace App\Imports;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAttribute;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class ProductParentImport
{
    public array $errors  = [];
    public int   $created = 0;
    public int   $skipped = 0;

    public function import(array $rows): void
    {
        foreach ($rows as $index => $row) {
            $line = $index + 2;

            $row = array_map('trim', $row);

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

            $category = Category::whereRaw('LOWER(name) = ?', [strtolower($row['category'])])->first();
            if (! $category) {
                $this->errors[] = "Baris {$line}: Kategori '{$row['category']}' tidak ditemukan.";
                $this->skipped++;
                continue;
            }

            $brand = null;
            if (! empty($row['brand'])) {
                $brand = Brand::whereRaw('LOWER(name) = ?', [strtolower($row['brand'])])->first();
                if (! $brand) {
                    $this->errors[] = "Baris {$line}: Brand '{$row['brand']}' tidak ditemukan, produk tetap dibuat tanpa brand.";
                }
            }

            $tags = null;
            if (! empty($row['tags'])) {
                $tags = array_map('trim', explode(',', $row['tags']));
            }

            if (! empty($row['attribute_names'])) {
                foreach (array_filter(array_map('trim', explode(',', $row['attribute_names']))) as $attrName) {
                    ProductAttribute::firstOrCreate(['name' => $attrName]);
                }
            }

            $productCode = ! empty($row['product_code'])
                ? strtoupper($row['product_code'])
                : $this->generateProductCode();

            if (! empty($row['product_code']) && Product::where('product_code', $productCode)->exists()) {
                $this->errors[] = "Baris {$line}: Kode produk '{$productCode}' sudah digunakan.";
                $this->skipped++;
                continue;
            }

            Product::create([
                'product_code'      => $productCode,
                'online_code'       => $this->generateOnlineCode(),
                'name'              => $row['name'],
                'slug'              => $this->makeUniqueSlug($row['name']),
                'category_id'       => $category->id,
                'brand_id'          => $brand?->id,
                'description'       => $row['description'],
                'short_description' => $row['short_description'] ?? null ?: null,
                'warranty'          => $row['warranty'] ?? null ?: null,
                'tags'              => $tags,
                'is_active'         => isset($row['is_active']) ? (bool) $row['is_active'] : true,
            ]);

            $this->created++;
        }
    }

    private function makeUniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $i    = 2;
        while (Product::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }
        return $slug;
    }

    private function generateProductCode(): string
    {
        do {
            $code = 'PRD-' . strtoupper(Str::random(6));
        } while (Product::where('product_code', $code)->exists());

        return $code;
    }

    private function generateOnlineCode(): string
    {
        do {
            $code = 'OL-' . strtoupper(Str::random(8));
        } while (Product::where('online_code', $code)->exists());

        return $code;
    }
}
