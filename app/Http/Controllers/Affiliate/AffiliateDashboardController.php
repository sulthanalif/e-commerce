<?php

namespace App\Http\Controllers\Affiliate;

use App\Http\Controllers\Controller;
use App\Models\StoreSetting;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;

class AffiliateDashboardController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [new Middleware('can:affiliate-dashboard')];
    }

    public function index(Request $request): Response
    {
        $affiliate = auth()->user()->affiliate;

        abort_if(! $affiliate, 404);
        abort_if($affiliate->status !== 'active', 403);

        $month = (int) ($request->month ?? now()->month);
        $year  = (int) ($request->year  ?? now()->year);

        $globalRate     = (float) StoreSetting::get('affiliate_commission_rate', 5);
        $commissionRate = $affiliate->commission_rate !== null
            ? (float) $affiliate->commission_rate
            : $globalRate;
        $minWithdrawal = (int) StoreSetting::get('affiliate_min_withdrawal', 100000);

        // Single query for period — derive count/total/pending from collection
        $periodItems = $affiliate->commissions()
            ->with('order')
            ->whereYear('created_at', $year)
            ->whereMonth('created_at', $month)
            ->orderByDesc('created_at')
            ->get();

        $periodTotal   = (float) $periodItems->sum('commission_amount');
        $periodCount   = $periodItems->count();
        $periodPending = $periodItems->where('status', 'pending')->count();

        $periodCommissions = $periodItems->map(fn($c) => [
            'id'                => $c->id,
            'order_number'      => $c->order?->order_number,
            'commission_amount' => (float) $c->commission_amount,
            'status'            => $c->status,
            'created_at'        => $c->created_at->translatedFormat('d M Y'),
        ]);

        $firstCreated = $affiliate->commissions()->min('created_at');
        $firstYear    = $firstCreated ? now()->parse($firstCreated)->year : now()->year;

        $referralUrl = url('/') . '?ref=' . $affiliate->referral_code;

        return Inertia::render('affiliate-dashboard/Index', [
            'affiliate' => [
                'id'                 => $affiliate->id,
                'referral_code'      => $affiliate->referral_code,
                'status'             => $affiliate->status,
                'approved_earnings'  => $affiliate->approved_earnings,
                'paid_earnings'      => $affiliate->paid_earnings,
                'available_balance'  => $affiliate->available_balance,
                'has_bank_accounts'  => $affiliate->bankAccounts()->exists(),
            ],
            'period' => [
                'month'          => $month,
                'year'           => $year,
                'total'          => $periodTotal,
                'count'          => $periodCount,
                'pending_count'  => $periodPending,
                'commissions'    => $periodCommissions,
            ],
            'first_year'       => $firstYear,
            'referral_url'     => $referralUrl,
            'commission_rate'  => $commissionRate,
            'min_withdrawal'   => $minWithdrawal,
        ]);
    }
}
