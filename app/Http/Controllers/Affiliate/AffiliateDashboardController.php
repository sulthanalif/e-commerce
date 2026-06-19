<?php

namespace App\Http\Controllers\Affiliate;

use App\Http\Controllers\Controller;
use App\Models\StoreSetting;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;

class AffiliateDashboardController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:affiliate-dashboard'),
        ];
    }

    public function index(): Response
    {
        $affiliate = auth()->user()->affiliate;

        abort_if(! $affiliate, 404);
        abort_if($affiliate->status !== 'active', 403);

        $globalRate     = (float) StoreSetting::get('affiliate_commission_rate', 5);
        $commissionRate = $affiliate->commission_rate !== null
            ? (float) $affiliate->commission_rate
            : $globalRate;
        $minWithdrawal  = (int) StoreSetting::get('affiliate_min_withdrawal', 100000);

        $recentCommissions = $affiliate->commissions()
            ->with('order')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get()
            ->map(fn($c) => [
                'id'                => $c->id,
                'order_number'      => $c->order?->order_number,
                'commission_amount' => (float) $c->commission_amount,
                'status'            => $c->status,
                'created_at'        => $c->created_at->translatedFormat('d M Y'),
            ]);

        $referralUrl = url('/') . '?ref=' . $affiliate->referral_code;

        return Inertia::render('affiliate-dashboard/Index', [
            'affiliate'         => [
                'id'                => $affiliate->id,
                'referral_code'     => $affiliate->referral_code,
                'status'            => $affiliate->status,
                'approved_earnings' => $affiliate->approved_earnings,
                'paid_earnings'     => $affiliate->paid_earnings,
                'available_balance' => $affiliate->available_balance,
                'total_commissions' => $affiliate->commissions()->count(),
                'pending_commissions' => $affiliate->commissions()->where('status', 'pending')->count(),
                'bank_name'         => $affiliate->bank_name,
            ],
            'referral_url'      => $referralUrl,
            'recent_commissions' => $recentCommissions,
            'commission_rate'   => $commissionRate,
            'min_withdrawal'    => $minWithdrawal,
        ]);
    }
}
