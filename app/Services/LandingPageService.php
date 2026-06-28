<?php

namespace App\Services;

use App\Helpers\ImageHandler;
use App\Models\Category;
use App\Models\Product;

class LandingPageService
{
    public function getAllCategories()
    {
        return Category::with('parent')->where('is_active', true)->get();
    }

    public function getLatestProducts(int $limit = 10)
    {
        return $this->latestActiveProducts($limit);
    }

    public function getFeaturedProducts(int $limit = 5)
    {
        return $this->latestActiveProducts($limit);
    }

    private function latestActiveProducts(int $limit)
    {
        return Product::where('is_active', true)
            ->with(['images', 'skus'])
            ->latest()
            ->limit($limit)
            ->get()
            ->map(fn ($product) => [
                'id'          => $product->id,
                'name'        => $product->name,
                'slug'        => $product->slug,
                'brand_id'    => $product->brand_id,
                'image'       => ImageHandler::getUrl(ImageHandler::firstImagePath($product->images))
                              ?? '/images/default.jpg',
                'min_price'   => $product->skus->min('price'),
                'total_stock' => $product->skus->sum('stock'),
                'category'    => $product->category->name ?? 'Umum',
            ]);
    }
}
