<?php

namespace App\Interfaces;

use App\Models\Voucher;
use Illuminate\Pagination\LengthAwarePaginator;

interface VoucherRepositoryInterface
{
    public function paginate(int $perPage = 15, array $filters = []): LengthAwarePaginator;
    public function findById(string $id): ?Voucher;
    public function findByCode(string $code, bool $lock = false): ?Voucher;
    public function store(array $data): Voucher;
    public function update(Voucher $voucher, array $data): Voucher;
    public function delete(Voucher $voucher): void;
    public function bulkCreate(array $rows, array $productIds = []): int;
    public function countUserUsage(string $voucherId, string $userId): int;
}
