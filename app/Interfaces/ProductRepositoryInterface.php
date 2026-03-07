<?php

namespace App\Interfaces;

use App\Dto\Product\StoreProductDto;

interface ProductRepositoryInterface
{
    public function getProducts(?string $search, int $perPage);
    public function findById(int $id);
    public function findByIdForEdit(int $id);
    public function storeProduct(StoreProductDto $dto, string $slug, array $uploadedImages);
    public function updateProduct(int $id, StoreProductDto $dto, string $slug, array $uploadedImages);
    public function deleteProduct(int $id);

    public function getLatestActiveProducts(int $limit);
}