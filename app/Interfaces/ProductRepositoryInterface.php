<?php

namespace App\Interfaces;

use App\Dto\Product\StoreProductDto;

interface ProductRepositoryInterface
{
    public function getProducts(?string $search, int $perPage);
    public function findById(string $id);
    public function findByIdForEdit(string $id);
    public function storeProduct(StoreProductDto $dto, string $slug, array $uploadedImages);
    public function updateProduct(string $id, StoreProductDto $dto, string $slug, array $uploadedImages);
    public function deleteProduct(string $id);

    public function getLatestActiveProducts(int $limit);
}