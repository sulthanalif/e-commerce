<?php

namespace App\Http\Controllers\Affiliate;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\AffiliateCommission;
use App\Notifications\AffiliateCommissionApprovedNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AdminCommissionController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:affiliate-commission-page', only: ['index', 'show']),
            new Middleware('can:affiliate-commission-approve', only: ['approve', 'bulkApprove', 'markPaid']),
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

    public function show(string $id): Response
    {
        $commission = AffiliateCommission::with(['affiliate.user', 'order.items', 'items'])->findOrFail($id);

        return Inertia::render('affiliates/CommissionShow', [
            'commission' => [
                'id'                => $commission->id,
                'status'            => $commission->status,
                'order_total'       => (float) $commission->order_total,
                'commission_rate'   => (float) $commission->commission_rate,
                'commission_amount' => (float) $commission->commission_amount,
                'created_at'        => $commission->created_at->translatedFormat('d F Y, H:i'),
                'affiliate'         => [
                    'id'              => $commission->affiliate->id,
                    'name'            => $commission->affiliate->user->name,
                    'email'           => $commission->affiliate->user->email,
                    'referral_code'   => $commission->affiliate->referral_code,
                    'commission_rate' => $commission->affiliate->commission_rate !== null
                        ? (float) $commission->affiliate->commission_rate
                        : null,
                ],
                'commission_items'   => $commission->items->keyBy('sku_code')->map(fn($ci) => [
                    'commission_rate'   => (float) $ci->commission_rate,
                    'commission_amount' => (float) $ci->commission_amount,
                    'source'            => $ci->source,
                ]),
                'order'             => $commission->order ? [
                    'id'           => $commission->order->id,
                    'order_number' => $commission->order->order_number,
                    'grand_total'  => (float) $commission->order->grand_total,
                    'status'       => $commission->order->status,
                    'items'        => $commission->order->items->map(fn($i) => [
                        'product_name'      => $i->product_name,
                        'sku_code'          => $i->sku_code,
                        'quantity'          => $i->quantity,
                        'price_at_purchase' => (float) $i->price_at_purchase,
                        'subtotal'          => (float) $i->price_at_purchase * $i->quantity,
                    ]),
                ] : null,
            ],
        ]);
    }

    public function bulkApprove(Request $request): RedirectResponse
    {
        $request->validate(['ids' => 'required|array', 'ids.*' => 'string']);

        $commissions = AffiliateCommission::whereIn('id', $request->ids)
            ->where('status', 'pending')
            ->get();

        DB::transaction(function () use ($commissions) {
            foreach ($commissions as $commission) {
                $commission->update(['status' => 'approved']);
            }
        });

        // Send notifications outside transaction so a failed notification doesn't roll back approvals
        foreach ($commissions as $commission) {
            try {
                $commission->affiliate->user->notify(new AffiliateCommissionApprovedNotification($commission));
            } catch (\Throwable) {
                // ponytail: notification failure should not block approval
            }
        }

        $count = $commissions->count();
        ActivityLog::record('affiliate', 'commission_bulk_approve', "Bulk approve {$count} komisi", AffiliateCommission::class);

        return back()->with('success', "{$count} komisi berhasil disetujui.");
    }

    public function approve(string $id): RedirectResponse
    {
        $commission = AffiliateCommission::findOrFail($id);

        if ($commission->status !== 'pending') {
            return back()->withErrors(['general' => 'Hanya komisi dengan status pending yang bisa disetujui.']);
        }

        $commission->update(['status' => 'approved']);
        $commission->affiliate->user->notify(new AffiliateCommissionApprovedNotification($commission));
        ActivityLog::record('affiliate', 'commission_approve', "Menyetujui komisi ID: {$id}", AffiliateCommission::class, $id);

        return back()->with('success', 'Komisi berhasil disetujui.');
    }

    public function markPaid(string $id): RedirectResponse
    {
        $commission = AffiliateCommission::findOrFail($id);

        if ($commission->status !== 'approved') {
            return back()->withErrors(['general' => 'Hanya komisi dengan status approved yang bisa ditandai dibayar.']);
        }

        $commission->update(['status' => 'paid']);
        ActivityLog::record('affiliate', 'commission_paid', "Menandai komisi ID: {$id} sudah dibayar", AffiliateCommission::class, $id);

        return back()->with('success', 'Komisi ditandai sudah dibayar.');
    }

    public function cancel(string $id): RedirectResponse
    {
        $commission = AffiliateCommission::findOrFail($id);

        if (! in_array($commission->status, ['pending', 'approved'])) {
            return back()->withErrors(['general' => 'Komisi yang sudah dibayar atau dibatalkan tidak bisa dibatalkan.']);
        }

        $commission->update(['status' => 'cancelled']);
        ActivityLog::record('affiliate', 'commission_cancel', "Membatalkan komisi ID: {$id}", AffiliateCommission::class, $id);

        return back()->with('success', 'Komisi dibatalkan.');
    }
}
