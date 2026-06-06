<?php

namespace App\Interfaces;

use App\Models\Order;
use Illuminate\Pagination\LengthAwarePaginator;

interface OrderRepositoryInterface
{
    public function adminPaginate(array $filters, int $perPage = 20): LengthAwarePaginator;
    public function userPaginate(string $userId, int $perPage = 10): LengthAwarePaginator;
    public function findById(string $id): ?Order;
    public function findByOrderNumber(string $orderNumber): ?Order;
    public function create(array $data, array $items): Order;

    public function lockAndValidateItems(array $cartItems): array;

    public function createLocked(array $data, array $items, ?string $creatorId = null): Order;

    public function updateStatus(Order $order, string $status, ?string $note, ?string $adminId): Order;
    public function uploadPaymentProof(Order $order, string $path): Order;
    public function updateShipping(Order $order, array $data): Order;
}
