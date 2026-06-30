<?php

namespace App\Traits;

use App\Models\Product;
use App\Models\ProductSku;

trait GeneratesSkuCode
{
    private function skuSlug(string $s): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $s));
    }

    /**
     * Generate the base code for a product: PRD-{BRAND}-{CATEGORY}-{NNNN}
     * All SKUs of the same product share this base code.
     */
    private function generateProductBaseCode(?string $brandName, string $categoryName): string
    {
        $brand    = $brandName ? $this->skuSlug($brandName) : 'NOBRAND';
        $category = $this->skuSlug($categoryName);
        $prefix   = "PRD-{$brand}-{$category}-";

        // ponytail: query products.online_code, not product_skus.sku_code —
        // parent products have no SKUs yet when first imported, so SKU table
        // always returns null and the sequence resets to 0001 every time.
        $last = Product::where('online_code', 'like', $prefix . '%')
            ->orderBy('online_code', 'desc')
            ->value('online_code');

        $nextNum = 1;
        if ($last) {
            $remainder = substr($last, strlen($prefix)); // e.g. "0003"
            $nextNum   = (int) substr($remainder, 0, 4) + 1;
        }

        return $prefix . str_pad($nextNum, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Generate a unique SKU code: {baseCode}-{VARIANTSLUG}
     * If no variant, the SKU code equals the base code.
     *
     * @param string      $productName   Not used in code (kept for backwards compat)
     * @param string|null $brandName
     * @param string      $categoryName
     * @param array       $variantValues e.g. ['Hitam', '8GB']
     * @param string|null $baseCode      Pre-generated base code (reuse across SKUs of same product)
     */
    private function generateUniqueSkuCode(
        string $productName,
        ?string $brandName,
        string $categoryName,
        array $variantValues = [],
        ?string $baseCode = null,
    ): string {
        if ($baseCode === null) {
            $baseCode = $this->generateProductBaseCode($brandName, $categoryName);
        }

        $variantSlug = implode('-', array_filter(array_map([$this, 'skuSlug'], $variantValues)));
        $code        = $variantSlug ? "{$baseCode}-{$variantSlug}" : $baseCode;

        // Safety net for duplicates (e.g. two variants with same slugified name)
        $suffix   = 2;
        $original = $code;
        while (ProductSku::where('sku_code', $code)->exists()) {
            $code = "{$original}-{$suffix}";
            $suffix++;
        }

        return $code;
    }
}
