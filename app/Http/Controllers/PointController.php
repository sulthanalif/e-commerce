<?php

namespace App\Http\Controllers;

use App\Models\StoreSetting;
use App\Models\UserPoint;
use App\Services\PointService;
use Inertia\Inertia;
use Inertia\Response;

class PointController extends Controller
{
    public function index(): Response
    {
        $userId = auth()->id();

        $history = UserPoint::where('user_id', $userId)
            ->with('order:id,order_number')
            ->latest()
            ->paginate(15)
            ->through(fn ($p) => [
                'id'           => $p->id,
                'points'       => $p->points,
                'type'         => $p->type,
                'note'         => $p->note,
                'order_number' => $p->order?->order_number,
                'created_at'   => $p->created_at->translatedFormat('d M Y, H:i'),
            ]);

        $balance     = (int) UserPoint::where('user_id', $userId)->sum('points');
        $totalEarned = (int) UserPoint::where('user_id', $userId)->where('points', '>', 0)->sum('points');

        return Inertia::render('frontend/Points', [
            'balance'      => $balance,
            'totalEarned'  => $totalEarned,
            'history'      => $history,
            'rules'        => [
                'rupiah_per_point' => (int) StoreSetting::get('point_rupiah_per_point', PointService::DEFAULT_RUPIAH_PER_POINT),
                'multiplier'       => (int) StoreSetting::get('point_promo_multiplier', PointService::DEFAULT_PROMO_MULTIPLIER),
                'twin_date'        => filter_var(StoreSetting::get('point_promo_twin_date', '1'), FILTER_VALIDATE_BOOLEAN),
                'payday'           => filter_var(StoreSetting::get('point_promo_payday', '1'), FILTER_VALIDATE_BOOLEAN),
                'payday_from'      => (int) StoreSetting::get('point_promo_payday_from', PointService::DEFAULT_PAYDAY_FROM),
            ],
        ]);
    }
}
