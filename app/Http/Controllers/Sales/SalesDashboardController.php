<?php

namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class SalesDashboardController extends Controller
{
    public function index(): Response
    {
        $salesId = Auth::id();
        $base    = Order::where('sales_id', $salesId);

        $thisMonth = (clone $base)->whereMonth('created_at', now())->whereYear('created_at', now());
        $lastMonth = (clone $base)->whereMonth('created_at', now()->subMonth())->whereYear('created_at', now()->subMonth());

        return Inertia::render('sales-dashboard/Index', [
            'myStats' => [
                'totalOrders'      => (clone $base)->count(),
                'monthOrders'      => (clone $thisMonth)->count(),
                'monthRevenue'     => (float) (clone $thisMonth)->where('status', 'completed')->sum('grand_total'),
                'lastMonthRevenue' => (float) (clone $lastMonth)->where('status', 'completed')->sum('grand_total'),
                'pendingOrders'    => (clone $base)->where('status', 'pending')->count(),
            ],
            'myOrderCounts' => (clone $base)
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status'),
            'myRecentOrders' => (clone $base)
                ->with('user:id,name,email')
                ->latest()->take(10)->get()
                ->map(fn ($o) => $this->fmt($o)),
            'myReviewingOrders' => (clone $base)
                ->where('status', 'reviewing')
                ->with('user:id,name,email')
                ->latest()->take(10)->get()
                ->map(fn ($o) => $this->fmt($o)),
        ]);
    }

    private function fmt(Order $o): array
    {
        return [
            'id'             => $o->id,
            'order_number'   => $o->order_number,
            'status'         => $o->status,
            'status_label'   => $o->status_label,
            'grand_total'    => (float) $o->grand_total,
            'payment_method' => $o->payment_method,
            'receiver_name'  => $o->receiver_name,
            'user'           => $o->user ? ['name' => $o->user->name, 'email' => $o->user->email] : null,
            'guest_email'    => $o->guest_email,
            'created_at'     => $o->created_at->translatedFormat('d M Y, H:i'),
        ];
    }
}
