<?php

namespace App\Http\Controllers\Affiliate;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\AffiliateCommission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;

class AdminCommissionController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:affiliate-commission-page', only: ['index']),
            new Middleware('can:affiliate-commission-approve', only: ['approve', 'markPaid']),
        ];
    }

    public function index(Request $request): Response
    {
        $commissions = AffiliateCommission::with(['affiliate.user', 'order'])
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->search, fn($q) => $q->whereHas('affiliate.user', fn($u) => $u->where('name', 'like', "%{$request->search}%")))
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
                'affiliate'         => ['name' => $c->affiliate->user->name, 'code' => $c->affiliate->referral_code],
            ]);

        return Inertia::render('affiliates/Commissions', [
            'commissions' => $commissions,
            'filters'     => $request->only(['search', 'status']),
        ]);
    }

    public function approve(string $id): RedirectResponse
    {
        $commission = AffiliateCommission::findOrFail($id);
        $commission->update(['status' => 'approved']);

        ActivityLog::record('affiliate', 'commission_approve', "Menyetujui komisi ID: {$id}", AffiliateCommission::class, $id);

        return back()->with('success', 'Komisi berhasil disetujui.');
    }

    public function markPaid(string $id): RedirectResponse
    {
        $commission = AffiliateCommission::findOrFail($id);
        $commission->update(['status' => 'paid']);

        return back()->with('success', 'Komisi ditandai sudah dibayar.');
    }

    public function cancel(string $id): RedirectResponse
    {
        $commission = AffiliateCommission::findOrFail($id);
        $commission->update(['status' => 'cancelled']);

        return back()->with('success', 'Komisi dibatalkan.');
    }
}
