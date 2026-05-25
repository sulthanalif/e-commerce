<?php

namespace App\Repositories;

use App\Interfaces\VoucherRepositoryInterface;
use App\Models\Voucher;
use App\Models\VoucherUsage;
use Illuminate\Pagination\LengthAwarePaginator;

class VoucherRepository implements VoucherRepositoryInterface
{
    public function paginate(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        $query = Voucher::latest();

        if (! empty($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('code', 'like', '%' . $filters['search'] . '%')
                  ->orWhere('name', 'like', '%' . $filters['search'] . '%');
            });
        }

        return $query->paginate($perPage)->withQueryString();
    }

    public function findById(string $id): ?Voucher
    {
        return Voucher::find($id);
    }

    public function findByCode(string $code, bool $lock = false): ?Voucher
    {
        $query = Voucher::where('code', $code);

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->first();
    }

    public function store(array $data): Voucher
    {
        $productIds = $data['product_ids'] ?? [];
        unset($data['product_ids']);
        $data['code'] = strtoupper($data['code']);
        $voucher = Voucher::create($data);
        $voucher->products()->sync($productIds);
        return $voucher;
    }

    public function update(Voucher $voucher, array $data): Voucher
    {
        $productIds = $data['product_ids'] ?? [];
        unset($data['product_ids']);
        $data['code'] = strtoupper($data['code']);
        $voucher->update($data);
        $voucher->products()->sync($productIds);
        return $voucher->fresh();
    }

    public function delete(Voucher $voucher): void
    {
        $voucher->delete();
    }

    public function bulkCreate(array $rows, array $productIds = []): int
    {
        $created = 0;
        foreach ($rows as $data) {
            $data['code'] = strtoupper($data['code']);
            $voucher = Voucher::create($data);
            if ($productIds) {
                $voucher->products()->sync($productIds);
            }
            $created++;
        }
        return $created;
    }

    public function countUserUsage(string $voucherId, string $userId): int
    {
        return VoucherUsage::where('voucher_id', $voucherId)
            ->where('user_id', $userId)
            ->count();
    }
}
