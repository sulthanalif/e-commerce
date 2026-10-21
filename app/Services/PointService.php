<?php

namespace App\Services;

use App\Models\Order;
use App\Models\StoreSetting;
use App\Models\UserPoint;
use Carbon\CarbonInterface;

/**
 * Aturan poin diatur admin di Setelan → Promo & Poin (Settings/PromoController).
 */
class PointService
{
    public const DEFAULT_RUPIAH_PER_POINT = 1000;
    public const DEFAULT_PROMO_MULTIPLIER = 10;
    public const DEFAULT_PAYDAY_FROM      = 25;

    /**
     * Berikan poin saat order selesai. Hanya untuk member (punya user_id).
     * Idempoten: jika poin untuk order ini sudah pernah diberikan, lewati.
     */
    public function awardForCompletedOrder(Order $order): ?UserPoint
    {
        if (! $order->user_id) {
            return null; // guest tidak dapat poin
        }

        // Cegah double-award
        $already = UserPoint::where('order_id', $order->id)
            ->where('type', 'earn')
            ->exists();
        if ($already) {
            return null;
        }

        $rate = max(1, (int) StoreSetting::get('point_rupiah_per_point', self::DEFAULT_RUPIAH_PER_POINT));

        // Default subtotal setelah diskon voucher: ongkir & biaya layanan tidak menghasilkan poin.
        $base = StoreSetting::get('point_base', 'subtotal') === 'grand_total'
            ? (float) $order->grand_total
            : max(0, (float) $order->total_product_price - (float) $order->voucher_discount);

        // Tanggal promo mengikuti tanggal order dibuat, bukan tanggal selesai.
        $promo      = $this->promoLabel($order->created_at ?? now());
        $multiplier = $promo
            ? max(1, (int) StoreSetting::get('point_promo_multiplier', self::DEFAULT_PROMO_MULTIPLIER))
            : 1;

        $points = (int) floor($base / $rate) * $multiplier;
        if ($points <= 0) {
            return null;
        }

        return UserPoint::create([
            'user_id'  => $order->user_id,
            'order_id' => $order->id,
            'points'   => $points,
            'type'     => 'earn',
            'note'     => "Poin dari pesanan {$order->order_number}"
                . ($promo ? " (promo {$multiplier}x {$promo})" : ''),
        ]);
    }

    /** Nama promo yang berlaku di tanggal ini, atau null. Tanggal kembar & gajian tidak ditumpuk. */
    public function promoLabel(CarbonInterface $date): ?string
    {
        if ($this->enabled('point_promo_twin_date') && $date->day === $date->month) {
            return 'tanggal kembar';
        }

        $paydayFrom = (int) StoreSetting::get('point_promo_payday_from', self::DEFAULT_PAYDAY_FROM);
        if ($this->enabled('point_promo_payday') && $date->day >= $paydayFrom) {
            return 'gajian';
        }

        return null;
    }

    private function enabled(string $key): bool
    {
        return filter_var(StoreSetting::get($key, '1'), FILTER_VALIDATE_BOOLEAN);
    }
}
