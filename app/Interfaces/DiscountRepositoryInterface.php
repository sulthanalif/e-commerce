<?php

namespace App\Interfaces;

use App\Dto\Discount\StoreDiscountDto;

interface DiscountRepositoryInterface
{
    public function getAll(?string $search, int $perPage);
    public function findById(int $id);
    public function store(StoreDiscountDto $dto): int;
    public function update(int $id, StoreDiscountDto $dto): void;
    public function delete(int $id): void;
    public function getActiveDiscountForProduct(int $productId): ?array;
}
