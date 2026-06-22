<?php

namespace App\Http\Controllers\Affiliate;

use App\Http\Controllers\Controller;
use App\Models\StoreSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AffiliateWithdrawalController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [new Middleware('can:affiliate-withdrawal')];
    }

    public function index(Request $request): Response
    {
        $affiliate = auth()->user()->affiliate;
        abort_if(! $affiliate, 404);
        abort_if($affiliate->status !== 'active', 403);

        $withdrawals = $affiliate->withdrawals()
            ->when($request->status, fn($q) => $q->where('status', $request->status))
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
            ]);

        $minWithdrawal = (int) StoreSetting::get('affiliate_min_withdrawal', 100000);

        return Inertia::render('affiliate-dashboard/Withdrawals', [
            'withdrawals'       => $withdrawals,
            'filters'           => $request->only(['status']),
            'min_withdrawal'    => $minWithdrawal,
            'available_balance' => $affiliate->available_balance,
            'bank_accounts'     => $affiliate->bankAccounts()->orderByDesc('is_default')->orderBy('created_at')->get()->map(fn($a) => [
                'id'                  => $a->id,
                'display_name'        => $a->display_name,
                'bank_account_number' => $a->bank_account_number,
                'bank_account_name'   => $a->bank_account_name,
                'is_default'          => $a->is_default,
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $affiliate = auth()->user()->affiliate;
        abort_if(! $affiliate || $affiliate->status !== 'active', 403);

        $minWithdrawal = (int) StoreSetting::get('affiliate_min_withdrawal', 100000);

        $validated = $request->validate([
            'amount'          => "required|numeric|min:{$minWithdrawal}",
            'bank_account_id' => 'required|string',
        ]);

        $account = $affiliate->bankAccounts()->findOrFail($validated['bank_account_id']);

        try {
            DB::transaction(function () use ($request, $affiliate, $account) {
                // C2: lock baris affiliate untuk serialize concurrent withdrawal requests
                $affiliate = \App\Models\Affiliate::lockForUpdate()->findOrFail($affiliate->id);

                if ($affiliate->withdrawals()->where('status', 'pending')->exists()) {
                    throw new \RuntimeException('pending');
                }

                // Re-calculate balance setelah lock agar angkanya segar
                if ($request->amount > $affiliate->available_balance) {
                    throw new \RuntimeException('balance');
                }

                $bankName = $account->bank_name === 'Lainnya' ? $account->bank_custom_name : $account->bank_name;

                $affiliate->withdrawals()->create([
                    'amount'              => $request->amount,
                    'bank_name'           => $bankName,
                    'bank_account_number' => $account->bank_account_number,
                    'bank_account_name'   => $account->bank_account_name,
                ]);
            });
        } catch (\RuntimeException $e) {
            return match ($e->getMessage()) {
                'pending' => back()->withErrors(['amount' => 'Masih ada permintaan penarikan yang menunggu persetujuan.']),
                'balance' => back()->withErrors(['amount' => 'Jumlah melebihi saldo tersedia.']),
                default   => back()->withErrors(['amount' => 'Terjadi kesalahan, silakan coba lagi.']),
            };
        }

        return back()->with('success', 'Permintaan penarikan berhasil dikirim.');
    }
}
