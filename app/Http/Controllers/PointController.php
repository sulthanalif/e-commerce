<?php

namespace App\Http\Controllers;

use App\Models\UserPoint;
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
        ]);
    }
}
