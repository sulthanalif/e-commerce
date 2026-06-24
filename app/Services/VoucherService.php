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

    public function paginate(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        return $this->repository->paginate($perPage, $filters);
    }

    public function findById(string $id): ?Voucher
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
        $productIds = $sharedData['product_ids'] ?? [];
        unset($sharedData['product_ids']);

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

        return $this->repository->bulkCreate($rows, $productIds);
    }

    /**
     * @param  array<int, array{product_id: int, price: float, qty: int}>  $cartItems
     */
    public function validate(string $code, float $subtotal, ?string $userId = null, array $cartItems = [], bool $lock = false, bool $adminBypass = false): array
    {
        $voucher = $this->repository->findByCode($code, $lock);

        if (! $voucher) {
            return ['valid' => false, 'message' => 'Kode voucher tidak ditemukan.'];
        }

        if (! $voucher->isValid()) {
            return ['valid' => false, 'message' => 'Voucher tidak aktif atau sudah kadaluarsa.'];
        }

        // Admin/superadmin bypass — lewati semua syarat eligibility pengguna
        if ($adminBypass) {
            $eligibleProductIds = $voucher->products()->pluck('products.id')->toArray();
            $discount = $voucher->calculateDiscount($subtotal);
            return [
                'valid'                => true,
                'voucher'              => $voucher,
                'message'              => 'Voucher diterapkan (akses admin): ' . $voucher->name,
                'discount'             => $discount,
                'eligible_product_ids' => $eligibleProductIds,
                'product_discounts'    => [],
            ];
        }

        // ── New-user eligibility ───────────────────────────────────────────────
        if (($voucher->never_ordered || $voucher->max_registration_days) && ! $userId) {
            return ['valid' => false, 'message' => 'Voucher ini hanya tersedia untuk pengguna yang sudah login.'];
        }

        if ($userId && $voucher->never_ordered) {
            $hasPaidOrder = \App\Models\Order::where('user_id', $userId)
                ->whereIn('status', ['paid', 'processing', 'shipping', 'completed'])
                ->exists();
            if ($hasPaidOrder) {
                return ['valid' => false, 'message' => 'Voucher ini hanya untuk pengguna baru yang belum pernah bertransaksi.'];
            }
        }

        if ($userId && $voucher->max_registration_days) {
            $user = \App\Models\User::find($userId);
            if ($user && $user->created_at->diffInDays(now()) > $voucher->max_registration_days) {
                return ['valid' => false, 'message' => "Voucher ini hanya untuk pengguna baru (daftar dalam {$voucher->max_registration_days} hari terakhir)."];
            }
        }

        // ── Product-specific eligibility ──────────────────────────────────────
        $eligibleProductIds = [];
        $productDiscounts   = [];
        $effectiveSubtotal  = $subtotal;

        $productCount = $voucher->products()->count();
        if ($productCount > 0) {
            $eligibleProductIds = $voucher->products()->pluck('products.id')->toArray();

            if (empty($cartItems)) {
                return ['valid' => false, 'message' => 'Voucher ini hanya berlaku untuk produk tertentu yang tidak ada di keranjangmu.'];
            }

            $eligibleSubtotal = 0.0;
            foreach ($cartItems as $item) {
                if (in_array($item['product_id'], $eligibleProductIds)) {
                    $eligibleSubtotal += (float) $item['price'] * (int) $item['qty'];
                }
            }

            if ($eligibleSubtotal <= 0) {
                return ['valid' => false, 'message' => 'Voucher ini hanya berlaku untuk produk tertentu yang tidak ada di keranjangmu.'];
            }

            $effectiveSubtotal = $eligibleSubtotal;

            // Calculate per-product discount share
            $totalDiscount = $voucher->calculateDiscount($eligibleSubtotal);
            foreach ($cartItems as $item) {
                if (in_array($item['product_id'], $eligibleProductIds)) {
                    $itemSubtotal = (float) $item['price'] * (int) $item['qty'];
                    $productDiscounts[(string) $item['product_id']] = round(
                        $itemSubtotal / $eligibleSubtotal * $totalDiscount, 2
                    );
                }
            }
        }

        // ── Min order check ────────────────────────────────────────────────────
        if ($voucher->min_order && $effectiveSubtotal < $voucher->min_order) {
            $label = $productCount > 0 ? 'produk yang berlaku' : 'pembelian';
            return [
                'valid'   => false,
                'message' => 'Minimum ' . $label . ' Rp ' . number_format($voucher->min_order, 0, ',', '.') . ' untuk menggunakan voucher ini.',
            ];
        }

        // ── Per-user limit ─────────────────────────────────────────────────────
        if ($voucher->per_user_limit > 0) {
            if (! $userId) {
                return ['valid' => false, 'message' => 'Voucher ini hanya dapat digunakan oleh pengguna yang login.'];
            }
            $used = $this->repository->countUserUsage($voucher->id, $userId);
            if ($used >= $voucher->per_user_limit) {
                return ['valid' => false, 'message' => 'Kamu sudah menggunakan voucher ini.'];
            }
        }

        $discount = $voucher->calculateDiscount($effectiveSubtotal);

        return [
            'valid'               => true,
            'voucher'             => $voucher,
            'message'             => 'Voucher berhasil diterapkan: ' . $voucher->name,
            'discount'            => $discount,
            'eligible_product_ids'=> $eligibleProductIds,
            'product_discounts'   => $productDiscounts,
        ];
    }
}
