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
        return [
            new Middleware('can:affiliate-withdrawal'),
        ];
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
            'withdrawals'    => $withdrawals,
            'filters'        => $request->only(['status']),
            'min_withdrawal' => $minWithdrawal,
            'available_balance' => $affiliate->available_balance,
            'bank' => [
                'bank_name'           => $affiliate->bank_name,
                'bank_account_number' => $affiliate->bank_account_number,
                'bank_account_name'   => $affiliate->bank_account_name,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $affiliate = auth()->user()->affiliate;
        abort_if(! $affiliate || $affiliate->status !== 'active', 403);

        $minWithdrawal = (int) StoreSetting::get('affiliate_min_withdrawal', 100000);

        $request->validate([
            'amount'              => "required|numeric|min:{$minWithdrawal}",
            'bank_name'           => 'required|string|max:100',
            'bank_account_number' => 'required|string|max:50',
            'bank_account_name'   => 'required|string|max:100',
        ]);

        try {
            DB::transaction(function () use ($request, $affiliate) {
                $locked = $affiliate->withdrawals()->lockForUpdate()->where('status', 'pending')->exists();
                if ($locked) {
                    throw new \RuntimeException('pending');
                }

                if ($request->amount > $affiliate->available_balance) {
                    throw new \RuntimeException('balance');
                }

                $affiliate->withdrawals()->create($request->only([
                    'amount', 'bank_name', 'bank_account_number', 'bank_account_name',
                ]));
            });
        } catch (\RuntimeException $e) {
            return match ($e->getMessage()) {
                'pending'  => back()->withErrors(['amount' => 'Masih ada permintaan penarikan yang menunggu persetujuan.']),
                'balance'  => back()->withErrors(['amount' => 'Jumlah melebihi saldo tersedia.']),
                default    => back()->withErrors(['amount' => 'Terjadi kesalahan, silakan coba lagi.']),
            };
        }

        return back()->with('success', 'Permintaan penarikan berhasil dikirim.');
    }
}
