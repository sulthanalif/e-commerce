<?php

namespace App\Services;

use App\Interfaces\VoucherRepositoryInterface;
use App\Models\Voucher;
use Illuminate\Pagination\LengthAwarePaginator;

class VoucherService
{
    public function __construct(
        private VoucherRepositoryInterface $repository
    ) {}

    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        return $this->repository->paginate($perPage);
    }

    public function findById(int $id): ?Voucher
    {
        return $this->repository->findById($id);
    }

    public function store(array $data): Voucher
    {
        return $this->repository->store($data);
    }

    public function update(Voucher $voucher, array $data): Voucher
    {
        return $this->repository->update($voucher, $data);
    }

    public function delete(Voucher $voucher): void
    {
        $this->repository->delete($voucher);
    }

    public function bulkCreate(array $sharedData, string $prefix, int $quantity): int
    {
        $rows = [];
        $attempts = 0;
        $existingCodes = [];

        while (count($rows) < $quantity && $attempts < $quantity * 10) {
            $attempts++;
            $suffix = strtoupper(substr(str_shuffle('ABCDEFGHJKLMNPQRSTUVWXYZ23456789'), 0, 5));
            $code = $prefix ? strtoupper($prefix) . '-' . $suffix : $suffix;

            if (in_array($code, $existingCodes)) {
                continue;
            }

            if (\App\Models\Voucher::where('code', $code)->exists()) {
                continue;
            }

            $existingCodes[] = $code;
            $rows[] = array_merge($sharedData, ['code' => $code]);
        }

        return $this->repository->bulkCreate($rows);
    }

    public function validate(string $code, float $subtotal, ?int $userId = null): array
    {
        $voucher = $this->repository->findByCode($code);

        if (! $voucher) {
            return ['valid' => false, 'message' => 'Kode voucher tidak ditemukan.'];
        }

        if (! $voucher->isValid()) {
            return ['valid' => false, 'message' => 'Voucher tidak aktif atau sudah kadaluarsa.'];
        }

        if ($voucher->min_order && $subtotal < $voucher->min_order) {
            return [
                'valid'   => false,
                'message' => 'Minimum pembelian Rp ' . number_format($voucher->min_order, 0, ',', '.') . ' untuk menggunakan voucher ini.',
            ];
        }

        if ($userId && $voucher->per_user_limit > 0) {
            $used = $this->repository->countUserUsage($voucher->id, $userId);
            if ($used >= $voucher->per_user_limit) {
                return ['valid' => false, 'message' => 'Kamu sudah menggunakan voucher ini.'];
            }
        }

        return [
            'valid'   => true,
            'voucher' => $voucher,
            'message' => 'Voucher berhasil diterapkan: ' . $voucher->name,
        ];
    }
}
