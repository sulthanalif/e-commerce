<?php

namespace App\Traits;

use App\Models\ProductSku;

trait GeneratesSkuCode
{
    private function generateSkuCode(string $productName, ?string $brandName, string $categoryName, array $variantValues = []): string
    {
        $slug = fn(string $s): string => rtrim(ltrim(
            strtoupper(preg_replace('/[^A-Za-z0-9]+/', '-', $s)),
            '-'
        ), '-');

        $parts = ['PRD'];
        if ($brandName) $parts[] = $slug($brandName);
        $parts[] = $slug($categoryName);
        $parts[] = $slug($productName);
        foreach ($variantValues as $value) {
            if ($value) $parts[] = $slug((string) $value);
        }

        return implode('-', array_filter($parts));
    }

    private function generateUniqueSkuCode(string $productName, ?string $brandName, string $categoryName, array $variantValues = []): string
    {
        $base    = $this->generateSkuCode($productName, $brandName, $categoryName, $variantValues);
        $code    = $base;
        $counter = 2;

        while (ProductSku::where('sku_code', $code)->exists()) {
            $code = $base . '-' . $counter;
            $counter++;
        }

        return $code;
    }
}
