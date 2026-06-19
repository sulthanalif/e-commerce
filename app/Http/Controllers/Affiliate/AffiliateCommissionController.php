<?php

namespace App\Http\Controllers\Affiliate;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;

class AffiliateCommissionController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:affiliate-commission'),
        ];
    }

    public function index(Request $request): Response
    {
        $affiliate = auth()->user()->affiliate;
        abort_if(! $affiliate, 404);
        abort_if($affiliate->status !== 'active', 403);

        $commissions = $affiliate->commissions()
            ->with('order')
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString()
            ->through(fn($c) => [
                'id'                => $c->id,
                'order_number'      => $c->order?->order_number,
                'order_total'       => (float) $c->order_total,
                'commission_rate'   => (float) $c->commission_rate,
                'commission_amount' => (float) $c->commission_amount,
                'status'            => $c->status,
                'created_at'        => $c->created_at->translatedFormat('d M Y'),
            ]);

        return Inertia::render('affiliate-dashboard/Commissions', [
            'commissions' => $commissions,
            'filters'     => $request->only(['status']),
        ]);
    }
}
