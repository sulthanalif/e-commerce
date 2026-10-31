<?php

namespace App\Http\Controllers;

use App\Models\PointRedemption;
use App\Models\PointReward;
use App\Models\StoreSetting;
use App\Models\UserPoint;
use App\Services\PointService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Inertia\Inertia;
use Inertia\Response;

class PointController extends Controller implements HasMiddleware
{
    // Semua halaman & aksi poin hanya untuk role yang dipilih admin (point_roles).
    public static function middleware(): array
    {
        return [
            fn ($request, $next) => app(PointService::class)->eligible($request->user()) ? $next($request) : abort(404),
        ];
    }

    public function index(PointService $points): Response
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
                'created_at'   => $p->created_at->locale('id')->translatedFormat('d M Y, H:i'),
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
                'custom'           => $this->customPromoRange(),
            ],
            'nextReset' => $this->nextReset(),
            'checkin'   => $points->checkinStatus($userId),
        ]);
    }

    public function checkin(PointService $points): RedirectResponse
    {
        $checkin = $points->checkIn(auth()->user());

        return back()->with('success', "Check-in hari ke-{$checkin->streak} berhasil. +{$checkin->points} poin.");
    }

    public function rewards(PointService $points): Response
    {
        $userId = auth()->id();

        return Inertia::render('frontend/PointRewards', [
            'balance' => $points->balance($userId),
            'rewards' => PointReward::where('is_active', true)
                ->with('product:id,is_active', 'product.primaryImage')
                ->orderBy('order')->orderBy('points_cost')
                ->get()
                ->map(fn (PointReward $r) => [
                    'id'          => $r->id,
                    'name'        => $r->name,
                    'description' => $r->description,
                    'image'       => $r->imagePath(),
                    'points_cost' => $r->points_cost,
                    'stock'       => $r->stock,
                    // Tautan ke halaman produk hanya kalau produknya masih dijual.
                    'product_id'  => $r->product?->is_active ? $r->product_id : null,
                ]),
            'redemptions' => PointRedemption::where('user_id', $userId)
                ->latest()->limit(20)->get()
                ->map(fn (PointRedemption $r) => [
                    'id'           => $r->id,
                    'reward_name'  => $r->reward_name,
                    'points'       => $r->points,
                    'status'       => $r->status,
                    'status_label' => PointRedemption::STATUS_LABELS[$r->status] ?? $r->status,
                    'admin_note'   => $r->admin_note,
                    'created_at'   => $r->created_at->locale('id')->translatedFormat('d M Y'),
                ]),
            'nextReset' => $this->nextReset(),
        ]);
    }

    public function redeem(PointReward $reward, PointService $points): RedirectResponse
    {
        $points->redeem(auth()->user(), $reward);

        return back()->with('success', "Penukaran {$reward->name} terkirim. Kami kabari lewat halaman ini setelah diproses.");
    }

    /** Periode promo khusus yang belum lewat, sudah diformat untuk member, atau null. */
    private function customPromoRange(): ?string
    {
        $from = StoreSetting::get('point_promo_custom_from');
        $to   = StoreSetting::get('point_promo_custom_to');

        if (! filter_var(StoreSetting::get('point_promo_custom', '0'), FILTER_VALIDATE_BOOLEAN) || ! $from || ! $to || $to < today()->toDateString()) {
            return null;
        }

        $fmt = fn (string $d) => \Carbon\Carbon::parse($d)->locale('id')->translatedFormat('d F Y');

        return $from === $to ? $fmt($from) : $fmt($from) . ' sampai ' . $fmt($to);
    }

    /** Tanggal reset berikutnya untuk ditampilkan ke member, atau null kalau reset tidak aktif. */
    private function nextReset(): ?string
    {
        $date = StoreSetting::get('point_reset_date');

        return filter_var(StoreSetting::get('point_reset_enabled', '0'), FILTER_VALIDATE_BOOLEAN) && $date
            ? \Carbon\Carbon::parse($date)->locale('id')->translatedFormat('d F Y')
            : null;
    }
}
