<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\AffiliateWithdrawal;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class FinanceDashboardController extends Controller
{
    public function index(): Response
    {
        $completed = fn () => Order::where('status', 'completed');

        $thisMonth = fn ($q) => $q->whereMonth('completed_at', now())->whereYear('completed_at', now());
        $thisYear  = fn ($q) => $q->whereYear('completed_at', now()->year);

        return Inertia::render('finance/Dashboard', [
            'kpis' => [
                'revenue_today'      => (float) $completed()->whereDate('completed_at', today())->sum('grand_total'),
                'revenue_month'      => (float) $thisMonth($completed())->sum('grand_total'),
                'revenue_year'       => (float) $thisYear($completed())->sum('grand_total'),
                'shipping_month'     => (float) $thisMonth($completed())->sum('shipping_cost'),
                'tax_month'          => (float) $thisMonth($completed())->sum('tax_amount'),
                'service_fee_month'  => (float) $thisMonth($completed())->sum('service_fee'),
                'voucher_disc_month' => (float) $thisMonth($completed())->selectRaw('SUM(voucher_discount + COALESCE(shipping_voucher_discount,0)) as total')->value('total'),
                'commission_paid'    => (float) AffiliateWithdrawal::where('status', 'paid')
                    ->whereMonth('paid_at', now())->whereYear('paid_at', now())
                    ->sum('amount'),
            ],
            'monthlyRevenue' => $this->monthlyRevenue(),
        ]);
    }

    private function monthlyRevenue(): array
    {
        $rows = Order::where('status', 'completed')
            ->whereYear('completed_at', now()->year)
            ->selectRaw('MONTH(completed_at) as month, SUM(grand_total) as total')
            ->groupBy('month')
            ->pluck('total', 'month');

        $months = [];
        for ($m = 1; $m <= 12; $m++) {
            $months[] = ['month' => $m, 'total' => (float) ($rows[$m] ?? 0)];
        }

        return $months;
    }
}
