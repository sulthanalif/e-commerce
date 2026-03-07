<?php

namespace App\Services;

use App\Interfaces\CategoryRepositoryInterface;
use App\Interfaces\ProductRepositoryInterface;

class LandingPageService
{
    public function __construct(
        private CategoryRepositoryInterface $categoryRepository,
        private ProductRepositoryInterface $productRepository,
    ){}

    public function getAllCategories()
    {
        return $this->categoryRepository->getAllCategories();
    }

    public function getLatestProducts(int $limit = 10)
    {
        return $this->productRepository->getLatestActiveProducts($limit);
    }

    public function getFeaturedProducts(int $limit = 5)
    {
        return $this->productRepository->getLatestActiveProducts($limit);
    }
}