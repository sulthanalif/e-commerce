<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response|RedirectResponse
    {
        $user = Auth::user();
        $role = $user->roles->first()?->name;

        return match ($role) {
            'superadmin' => $this->superadminDashboard(),
            'sales'      => redirect()->route('sales-dashboard.index'),
            'finance'    => redirect()->route('finance.dashboard'),
            'affiliate'  => redirect()->route('affiliate-dashboard.index'),
            'user'       => redirect()->route('home'),
            default      => $this->adminDashboard($role),
        };
    }

    // ── SuperAdmin ─────────────────────────────────────────────────────

    private function superadminDashboard(): Response
    {
        return Inertia::render('Dashboard', [
            'role'           => 'superadmin',
            'revenue'        => $this->revenueStats(),
            'orderCounts'    => $this->orderCounts(),
            'reviewingOrders'   => $this->reviewingOrders(),
            'processingOrders'  => $this->processingOrders(),
            'shippingOrders'    => $this->shippingOrders(),
            'expiringOrders'    => $this->expiringOrders(),
            'monthlyRevenue' => $this->monthlyRevenue(),
            'salesPerformance'  => $this->salesPerformance(),
            'recentOrders'   => $this->recentOrders(),
        ]);
    }

    // ── Admin ──────────────────────────────────────────────────────────

    private function adminDashboard(?string $role = null): Response
    {
        return Inertia::render('Dashboard', [
            'role'              => $role ?? 'admin',
            'revenue'           => $this->revenueStats(),
            'orderCounts'       => $this->orderCounts(),
            'reviewingOrders'   => $this->reviewingOrders(),
            'processingOrders'  => $this->processingOrders(),
            'expiringOrders'    => $this->expiringOrders(),
            'recentOrders'      => $this->recentOrders(),
        ]);
    }

    // ── Sales ──────────────────────────────────────────────────────────

    private function salesDashboard(string $salesId): Response
    {
        $base = Order::where('sales_id', $salesId);

        $thisMonth     = (clone $base)->whereMonth('created_at', now())->whereYear('created_at', now());
        $lastMonth     = (clone $base)->whereMonth('created_at', now()->subMonth())->whereYear('created_at', now()->subMonth());

        $myOrderCounts = (clone $base)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $myRecentOrders = (clone $base)
            ->with('user:id,name,email')
            ->latest()
            ->take(10)
            ->get()
            ->map(fn ($o) => $this->formatOrder($o));

        $myReviewingOrders = (clone $base)
            ->where('status', 'reviewing')
            ->with('user:id,name,email')
            ->latest()
            ->take(10)
            ->get()
            ->map(fn ($o) => $this->formatOrder($o));

        return Inertia::render('Dashboard', [
            'role' => 'sales',
            'myStats' => [
                'totalOrders'     => (clone $base)->count(),
                'monthOrders'     => (clone $thisMonth)->count(),
                'monthRevenue'    => (float) (clone $thisMonth)->where('status', 'completed')->sum('grand_total'),
                'lastMonthRevenue'=> (float) (clone $lastMonth)->where('status', 'completed')->sum('grand_total'),
                'pendingOrders'   => (clone $base)->where('status', 'pending')->count(),
            ],
            'myOrderCounts'      => $myOrderCounts,
            'myRecentOrders'     => $myRecentOrders,
            'myReviewingOrders'  => $myReviewingOrders,
        ]);
    }

    // ── Shared Query Methods ───────────────────────────────────────────

    private function revenueStats(): array
    {
        $completed = Order::where('status', 'completed');

        return [
            'today'     => (float) (clone $completed)->whereDate('completed_at', today())->sum('grand_total'),
            'thisMonth' => (float) (clone $completed)->whereMonth('completed_at', now())->whereYear('completed_at', now())->sum('grand_total'),
            'thisYear'  => (float) (clone $completed)->whereYear('completed_at', now()->year)->sum('grand_total'),
            'activeOrders' => Order::whereNotIn('status', ['completed', 'cancelled'])->count(),
        ];
    }

    private function orderCounts(): array
    {
        return Order::selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();
    }

    private function reviewingOrders(): \Illuminate\Support\Collection
    {
        return Order::where('status', 'reviewing')
            ->with('user:id,name,email')
            ->latest()
            ->take(10)
            ->get()
            ->map(fn ($o) => $this->formatOrder($o));
    }

    private function processingOrders(): \Illuminate\Support\Collection
    {
        return Order::where('status', 'processing')
            ->with('user:id,name,email')
            ->latest()
            ->take(10)
            ->get()
            ->map(fn ($o) => array_merge($this->formatOrder($o), [
                'shipper_order_id' => $o->shipper_order_id,
                'shipper_awb'      => $o->shipper_awb,
                'courier'          => $o->courier,
                'courier_service'  => $o->courier_service,
                'has_shipper'      => ! empty($o->shipper_order_id),
            ]));
    }

    private function shippingOrders(): \Illuminate\Support\Collection
    {
        return Order::where('status', 'shipping')
            ->with('user:id,name,email')
            ->latest()
            ->take(10)
            ->get()
            ->map(function ($o) {
                $events  = $o->shipper_tracking_events ?? [];
                $lastEvent = ! empty($events) ? end($events) : null;

                return array_merge($this->formatOrder($o), [
                    'courier'         => $o->courier,
                    'courier_service' => $o->courier_service,
                    'shipper_awb'     => $o->shipper_awb,
                    'tracking_number' => $o->tracking_number,
                    'last_event'      => $lastEvent ? [
                        'description' => $lastEvent['description'] ?? ($lastEvent['logistic_status']['name'] ?? '-'),
                        'timestamp'   => $lastEvent['created_date'] ?? ($lastEvent['updated_date'] ?? null),
                    ] : null,
                ]);
            });
    }

    private function expiringOrders(): \Illuminate\Support\Collection
    {
        return Order::where('status', 'pending')
            ->where('created_at', '<', now()->subHours(20))
            ->where('created_at', '>', now()->subHours(24))
            ->with('user:id,name,email')
            ->latest()
            ->take(10)
            ->get()
            ->map(fn ($o) => array_merge($this->formatOrder($o), [
                'deadline' => $o->created_at->addHours(24)->toIso8601String(),
                'payment_method' => $o->payment_method,
            ]));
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
            $months[] = [
                'month' => $m,
                'total' => (float) ($rows[$m] ?? 0),
            ];
        }

        return $months;
    }

    private function salesPerformance(): \Illuminate\Support\Collection
    {
        return User::role('sales')
            ->withCount(['salesOrders as order_count' => fn ($q) =>
                $q->whereMonth('created_at', now())->whereYear('created_at', now())
            ])
            ->withSum(['salesOrders as month_revenue' => fn ($q) =>
                $q->where('status', 'completed')
                  ->whereMonth('completed_at', now())
                  ->whereYear('completed_at', now())
            ], 'grand_total')
            ->orderByDesc('month_revenue')
            ->take(5)
            ->get()
            ->map(fn ($u) => [
                'id'           => $u->id,
                'name'         => $u->name,
                'email'        => $u->email,
                'order_count'  => $u->order_count,
                'month_revenue'=> (float) ($u->month_revenue ?? 0),
            ]);
    }

    private function recentOrders(): \Illuminate\Support\Collection
    {
        return Order::with('user:id,name,email')
            ->latest()
            ->take(10)
            ->get()
            ->map(fn ($o) => $this->formatOrder($o));
    }

    private function formatOrder(Order $o): array
    {
        return [
            'id'           => $o->id,
            'order_number' => $o->order_number,
            'status'       => $o->status,
            'status_label' => $o->status_label,
            'grand_total'  => (float) $o->grand_total,
            'payment_method' => $o->payment_method,
            'receiver_name'  => $o->receiver_name,
            'user'           => $o->user ? ['name' => $o->user->name, 'email' => $o->user->email] : null,
            'guest_email'    => $o->guest_email,
            'created_at'     => $o->created_at->translatedFormat('d M Y, H:i'),
        ];
    }
}
