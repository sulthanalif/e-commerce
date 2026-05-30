<?php

namespace App\Services;

use App\Models\Order;
use App\Models\UserPoint;

class PointService
{
    /** Konversi: setiap Rp 10.000 dibayar = 1 poin. */
    public const RUPIAH_PER_POINT = 10000;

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

        $points = (int) floor(((float) $order->grand_total) / self::RUPIAH_PER_POINT);
        if ($points <= 0) {
            return null;
        }

        return UserPoint::create([
            'user_id'  => $order->user_id,
            'order_id' => $order->id,
            'points'   => $points,
            'type'     => 'earn',
            'note'     => "Poin dari pesanan {$order->order_number}",
        ]);
    }
}
