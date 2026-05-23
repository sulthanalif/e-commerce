<?php

namespace App\Repositories;

use App\Interfaces\VoucherRepositoryInterface;
use App\Models\Voucher;
use App\Models\VoucherUsage;
use Illuminate\Pagination\LengthAwarePaginator;

class VoucherRepository implements VoucherRepositoryInterface
{
    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        return Voucher::latest()->paginate($perPage);
    }

    public function findById(int $id): ?Voucher
    {
        return Voucher::find($id);
    }

    public function findByCode(string $code): ?Voucher
    {
        return Voucher::where('code', strtoupper($code))->first();
    }

    public function store(array $data): Voucher
    {
        $data['code'] = strtoupper($data['code']);
        return Voucher::create($data);
    }

    public function update(Voucher $voucher, array $data): Voucher
    {
        $data['code'] = strtoupper($data['code']);
        $voucher->update($data);
        return $voucher->fresh();
    }

    public function delete(Voucher $voucher): void
    {
        $voucher->delete();
    }

    public function bulkCreate(array $rows): int
    {
        $created = 0;
        foreach ($rows as $data) {
            $data['code'] = strtoupper($data['code']);
            Voucher::create($data);
            $created++;
        }
        return $created;
    }

    public function countUserUsage(int $voucherId, int $userId): int
    {
        return VoucherUsage::where('voucher_id', $voucherId)
            ->where('user_id', $userId)
            ->count();
    }
}
