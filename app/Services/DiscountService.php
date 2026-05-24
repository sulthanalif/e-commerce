<?php

namespace App\Services;

use App\Dto\Discount\StoreDiscountDto;
use App\Interfaces\DiscountRepositoryInterface;
use Illuminate\Http\Request;

class DiscountService
{
    public function __construct(
        private DiscountRepositoryInterface $repository
    ) {}

    public function getAll(Request $request)
    {
        return $this->repository->getAll(
            $request->input('search'),
            $request->input('per_page', 10)
        );
    }

    public function findById(string $id)
    {
        return $this->repository->findById($id);
    }

    public function store(StoreDiscountDto $dto): int
    {
        return $this->repository->store($dto);
    }

    public function update(string $id, StoreDiscountDto $dto): void
    {
        $this->repository->update($id, $dto);
    }

    public function delete(string $id): void
    {
        $this->repository->delete($id);
    }

    public function getActiveDiscountForProduct(string $productId): ?array
    {
        return $this->repository->getActiveDiscountForProduct($productId);
    }

    public function computeDiscountedPrice(float $originalPrice, array $discount): array
    {
        if ($discount['type'] === 'percentage') {
            $discountedPrice = $originalPrice * (1 - $discount['value'] / 100);
        } else {
            $discountedPrice = max(0, $originalPrice - $discount['value']);
        }

        return [
            'original_price'  => $originalPrice,
            'discounted_price' => round($discountedPrice),
            'type'             => $discount['type'],
            'value'            => $discount['value'],
        ];
    }
}
