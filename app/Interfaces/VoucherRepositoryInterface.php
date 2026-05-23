<?php

namespace App\Interfaces;

use App\Models\Voucher;
use Illuminate\Pagination\LengthAwarePaginator;

interface VoucherRepositoryInterface
{
    public function paginate(int $perPage = 15): LengthAwarePaginator;
    public function findById(int $id): ?Voucher;
    public function findByCode(string $code): ?Voucher;
    public function store(array $data): Voucher;
    public function update(Voucher $voucher, array $data): Voucher;
    public function delete(Voucher $voucher): void;
    public function bulkCreate(array $rows): int;
    public function countUserUsage(int $voucherId, int $userId): int;
}
