<?php

namespace App\Interfaces;

use App\Dto\Discount\StoreDiscountDto;

interface DiscountRepositoryInterface
{
    public function getAll(?string $search, int $perPage);
    public function findById(string $id);
    public function store(StoreDiscountDto $dto): int;
    public function update(string $id, StoreDiscountDto $dto): void;
    public function delete(string $id): void;
    public function getActiveDiscountForProduct(string $productId): ?array;
}
