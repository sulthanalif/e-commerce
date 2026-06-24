<?php

namespace App\Http\Controllers\Affiliate;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\AffiliateWithdrawal;
use App\Notifications\AffiliateWithdrawalNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;

class AdminWithdrawalController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:affiliate-withdrawal-page', only: ['index', 'show']),
            new Middleware('can:affiliate-withdrawal-approve', only: ['approve', 'reject', 'markPaid']),
        ];
    }

    public function index(Request $request): Response
    {
        $withdrawals = AffiliateWithdrawal::with('affiliate.user')
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->search, fn($q) => $q->whereHas('affiliate.user', fn($u) => $u->where('name', 'like', "%{$request->search}%")))
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString()
            ->through(fn($w) => [
                'id'                  => $w->id,
                'amount'              => (float) $w->amount,
                'bank_name'           => $w->bank_name,
                'bank_account_number' => $w->bank_account_number,
                'bank_account_name'   => $w->bank_account_name,
                'status'              => $w->status,
                'admin_note'          => $w->admin_note,
                'paid_at'             => $w->paid_at?->translatedFormat('d M Y'),
                'created_at'          => $w->created_at->translatedFormat('d M Y'),
                'affiliate'           => ['name' => $w->affiliate->user->name, 'code' => $w->affiliate->referral_code],
            ]);

        return Inertia::render('affiliates/Withdrawals', [
            'withdrawals' => $withdrawals,
            'filters'     => $request->only(['search', 'status']),
        ]);
    }

    public function show(string $id): Response
    {
        $w = AffiliateWithdrawal::with('affiliate.user')->findOrFail($id);

        return Inertia::render('affiliates/WithdrawalShow', [
            'withdrawal' => [
                'id'                  => $w->id,
                'amount'              => (float) $w->amount,
                'bank_name'           => $w->bank_name,
                'bank_account_number' => $w->bank_account_number,
                'bank_account_name'   => $w->bank_account_name,
                'status'              => $w->status,
                'admin_note'          => $w->admin_note,
                'paid_at'             => $w->paid_at?->translatedFormat('d F Y, H:i'),
                'created_at'          => $w->created_at->translatedFormat('d F Y, H:i'),
                'affiliate'           => [
                    'id'            => $w->affiliate->id,
                    'name'          => $w->affiliate->user->name,
                    'email'         => $w->affiliate->user->email,
                    'referral_code' => $w->affiliate->referral_code,
                ],
            ],
        ]);
    }

    public function approve(Request $request, string $id): RedirectResponse
    {
        $withdrawal = AffiliateWithdrawal::findOrFail($id);
        abort_if($withdrawal->status !== 'pending', 422, 'Hanya withdrawal pending yang bisa disetujui.');
        $withdrawal->update(['status' => 'approved', 'admin_note' => $request->admin_note]);
        $withdrawal->affiliate->user->notify(new AffiliateWithdrawalNotification($withdrawal));

        ActivityLog::record('affiliate', 'withdrawal_approve', "Menyetujui penarikan ID: {$id}", AffiliateWithdrawal::class, $id);

        return back()->with('success', 'Penarikan disetujui.');
    }

    public function reject(Request $request, string $id): RedirectResponse
    {
        $request->validate(['admin_note' => 'required|string|max:500']);
        $withdrawal = AffiliateWithdrawal::findOrFail($id);
        abort_if(! in_array($withdrawal->status, ['pending', 'approved']), 422, 'Hanya withdrawal pending/approved yang bisa ditolak.');
        $withdrawal->update(['status' => 'rejected', 'admin_note' => $request->admin_note]);
        $withdrawal->affiliate->user->notify(new AffiliateWithdrawalNotification($withdrawal));

        ActivityLog::record('affiliate', 'withdrawal_reject', "Menolak penarikan ID: {$id}", AffiliateWithdrawal::class, $id);

        return back()->with('success', 'Penarikan ditolak.');
    }

    public function markPaid(string $id): RedirectResponse
    {
        $withdrawal = AffiliateWithdrawal::findOrFail($id);
        abort_if($withdrawal->status !== 'approved', 422, 'Hanya withdrawal approved yang bisa ditandai lunas.');
        $withdrawal->update(['status' => 'paid', 'paid_at' => now()]);
        $withdrawal->affiliate->user->notify(new AffiliateWithdrawalNotification($withdrawal));

        ActivityLog::record('affiliate', 'withdrawal_paid', "Menandai penarikan ID: {$id} sudah dibayar", AffiliateWithdrawal::class, $id);

        return back()->with('success', 'Penarikan ditandai sudah dibayar.');
    }
}
