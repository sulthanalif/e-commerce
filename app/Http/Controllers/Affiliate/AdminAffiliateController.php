<?php

namespace App\Http\Controllers\Affiliate;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Affiliate;
use App\Models\AffiliateCommission;
use App\Notifications\AffiliateStatusNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;

class AdminAffiliateController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:affiliate-page', only: ['index', 'show']),
            new Middleware('can:affiliate-approve', only: ['approve', 'suspend']),
        ];
    }

    public function index(Request $request): Response
    {
        $affiliates = Affiliate::with(['user', 'commissionRules:id,name'])
            ->when($request->search, fn($q) => $q->whereHas('user', fn($u) => $u->where('name', 'like', "%{$request->search}%")->orWhere('email', 'like', "%{$request->search}%")))
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString()
            ->through(fn($a) => [
                'id'            => $a->id,
                'referral_code' => $a->referral_code,
                'status'        => $a->status,
                'approved_at'   => $a->approved_at?->translatedFormat('d M Y'),
                'created_at'    => $a->created_at->translatedFormat('d M Y'),
                'rule_names'    => $a->commissionRules->pluck('name'),
                'user'          => ['name' => $a->user->name, 'email' => $a->user->email, 'avatar' => $a->user->avatar],
            ]);

        return Inertia::render('affiliates/Index', [
            'affiliates' => $affiliates,
            'filters'    => $request->only(['search', 'status']),
        ]);
    }

    public function show(string $id): Response
    {
        $affiliate = Affiliate::with([
            'user',
            'commissions' => fn($q) => $q->with('order')->latest()->limit(10),
            'withdrawals'  => fn($q) => $q->latest()->limit(10),
        ])->findOrFail($id);

        return Inertia::render('affiliates/Show', [
            'affiliate' => [
                'id'                   => $affiliate->id,
                'referral_code'        => $affiliate->referral_code,
                'status'               => $affiliate->status,
                'bio'                  => $affiliate->bio,
                'bank_name'            => $affiliate->bank_name,
                'bank_account_number'  => $affiliate->bank_account_number,
                'bank_account_name'    => $affiliate->bank_account_name,
                'approved_at'          => $affiliate->approved_at?->translatedFormat('d M Y'),
                'created_at'           => $affiliate->created_at->translatedFormat('d M Y'),
                'commission_rate'       => $affiliate->commission_rate !== null ? (float) $affiliate->commission_rate : null,
                'approved_earnings'    => $affiliate->approved_earnings,
                'paid_earnings'        => $affiliate->paid_earnings,
                'available_balance'    => $affiliate->available_balance,
                'user'                 => ['name' => $affiliate->user->name, 'email' => $affiliate->user->email],
                'commissions'          => $affiliate->commissions->map(fn($c) => [
                    'id'                => $c->id,
                    'order_number'      => $c->order?->order_number,
                    'order_total'       => (float) $c->order_total,
                    'commission_rate'   => (float) $c->commission_rate,
                    'commission_amount' => (float) $c->commission_amount,
                    'status'            => $c->status,
                    'created_at'        => $c->created_at->translatedFormat('d M Y'),
                ]),
                'withdrawals'          => $affiliate->withdrawals->map(fn($w) => [
                    'id'          => $w->id,
                    'amount'      => (float) $w->amount,
                    'status'      => $w->status,
                    'created_at'  => $w->created_at->translatedFormat('d M Y'),
                ]),
            ],
        ]);
    }

    public function approve(string $id): RedirectResponse
    {
        $affiliate = Affiliate::findOrFail($id);

        $affiliate->update(['status' => 'active', 'approved_at' => now()]);
        $affiliate->user->syncRoles(['affiliate']);
        $affiliate->user->notify(new AffiliateStatusNotification('active'));

        ActivityLog::record('affiliate', 'approve', "Menyetujui affiliate: {$affiliate->user->name}", Affiliate::class, $id);

        return back()->with('success', 'Affiliate berhasil disetujui.');
    }

    public function suspend(string $id): RedirectResponse
    {
        $affiliate = Affiliate::findOrFail($id);

        $affiliate->update(['status' => 'suspended']);
        $affiliate->user->syncRoles(['user']);

        AffiliateCommission::where('affiliate_id', $affiliate->id)
            ->whereIn('status', ['pending', 'approved'])
            ->update(['status' => 'cancelled']);

        $affiliate->user->notify(new AffiliateStatusNotification('suspended'));

        ActivityLog::record('affiliate', 'suspend', "Menangguhkan affiliate: {$affiliate->user->name}", Affiliate::class, $id);

        return back()->with('success', 'Affiliate berhasil ditangguhkan.');
    }
}
