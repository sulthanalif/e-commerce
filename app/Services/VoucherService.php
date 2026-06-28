<?php

namespace App\Services;

use App\Models\Order;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherUsage;
use Illuminate\Pagination\LengthAwarePaginator;

class VoucherService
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

    public function bulkCreate(array $sharedData, string $prefix, int $quantity): int
    {
        $productIds = $sharedData['product_ids'] ?? [];
        unset($sharedData['product_ids']);

        $rows          = [];
        $attempts      = 0;
        $existingCodes = [];

        while (count($rows) < $quantity && $attempts < $quantity * 10) {
            $attempts++;
            $suffix = strtoupper(substr(str_shuffle('ABCDEFGHJKLMNPQRSTUVWXYZ23456789'), 0, 5));
            $code   = $prefix ? strtoupper($prefix) . '-' . $suffix : $suffix;

            if (in_array($code, $existingCodes)) continue;
            if (Voucher::where('code', $code)->exists()) continue;

            $existingCodes[] = $code;
            $rows[]          = array_merge($sharedData, ['code' => $code]);
        }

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

    public function validate(string $code, float $subtotal, ?string $userId = null, array $cartItems = [], bool $lock = false, bool $adminBypass = false): array
    {
        $query = Voucher::where('code', $code);
        if ($lock) {
            $query->lockForUpdate();
        }
        $voucher = $query->first();

        if (! $voucher) {
            return ['valid' => false, 'message' => 'Kode voucher tidak ditemukan.'];
        }

        if (! $voucher->isValid()) {
            return ['valid' => false, 'message' => 'Voucher tidak aktif atau sudah kadaluarsa.'];
        }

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

        if (($voucher->never_ordered || $voucher->max_registration_days) && ! $userId) {
            return ['valid' => false, 'message' => 'Voucher ini hanya tersedia untuk pengguna yang sudah login.'];
        }

        if ($userId && $voucher->never_ordered) {
            $hasPaidOrder = Order::where('user_id', $userId)
                ->whereIn('status', ['paid', 'processing', 'shipping', 'completed'])
                ->exists();
            if ($hasPaidOrder) {
                return ['valid' => false, 'message' => 'Voucher ini hanya untuk pengguna baru yang belum pernah bertransaksi.'];
            }
        }

        if ($userId && $voucher->max_registration_days) {
            $user = User::find($userId);
            if ($user && $user->created_at->diffInDays(now()) > $voucher->max_registration_days) {
                return ['valid' => false, 'message' => "Voucher ini hanya untuk pengguna baru (daftar dalam {$voucher->max_registration_days} hari terakhir)."];
            }
        }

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

        if ($voucher->min_order && $effectiveSubtotal < $voucher->min_order) {
            $label = $productCount > 0 ? 'produk yang berlaku' : 'pembelian';
            return [
                'valid'   => false,
                'message' => 'Minimum ' . $label . ' Rp ' . number_format($voucher->min_order, 0, ',', '.') . ' untuk menggunakan voucher ini.',
            ];
        }

        if ($voucher->per_user_limit > 0) {
            if (! $userId) {
                return ['valid' => false, 'message' => 'Voucher ini hanya dapat digunakan oleh pengguna yang login.'];
            }
            $used = VoucherUsage::where('voucher_id', $voucher->id)
                ->where('user_id', $userId)
                ->count();
            if ($used >= $voucher->per_user_limit) {
                return ['valid' => false, 'message' => 'Kamu sudah menggunakan voucher ini.'];
            }
        }

        $discount = $voucher->calculateDiscount($effectiveSubtotal);

        return [
            'valid'                => true,
            'voucher'              => $voucher,
            'message'              => 'Voucher berhasil diterapkan: ' . $voucher->name,
            'discount'             => $discount,
            'eligible_product_ids' => $eligibleProductIds,
            'product_discounts'    => $productDiscounts,
        ];
    }
}
