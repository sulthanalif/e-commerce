<?php

namespace App\Http\Controllers\Affiliate;

use App\Http\Controllers\Controller;
use App\Models\AffiliateBankAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;

class AffiliateBankAccountController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [new Middleware('role:affiliate|superadmin|admin|sales')];
    }

    private function affiliate()
    {
        return auth()->user()->affiliate;
    }

    public function index(): Response
    {
        $affiliate = $this->affiliate();
        abort_if(! $affiliate || $affiliate->status !== 'active', 403);

        return Inertia::render('affiliate-dashboard/BankAccounts', [
            'accounts' => $affiliate->bankAccounts()->orderByDesc('is_default')->orderBy('created_at')->get()->map(fn($a) => [
                'id'                  => $a->id,
                'bank_name'           => $a->bank_name,
                'bank_custom_name'    => $a->bank_custom_name,
                'display_name'        => $a->display_name,
                'bank_account_number' => $a->bank_account_number,
                'bank_account_name'   => $a->bank_account_name,
                'is_default'          => $a->is_default,
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $affiliate = $this->affiliate();
        abort_if(! $affiliate || $affiliate->status !== 'active', 403);

        $data = $request->validate([
            'bank_name'           => 'required|string|in:BCA,Mandiri,BNI,Dana,OVO,Lainnya',
            'bank_custom_name'    => 'required_if:bank_name,Lainnya|nullable|string|max:100',
            'bank_account_number' => 'required|string|max:50',
            'bank_account_name'   => 'required|string|max:100',
        ]);

        $isFirst = $affiliate->bankAccounts()->doesntExist();
        $affiliate->bankAccounts()->create(array_merge($data, ['is_default' => $isFirst]));

        return back()->with('success', 'Rekening berhasil ditambahkan.');
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $account = $this->affiliate()?->bankAccounts()->findOrFail($id);

        $data = $request->validate([
            'bank_name'           => 'required|string|in:BCA,Mandiri,BNI,Dana,OVO,Lainnya',
            'bank_custom_name'    => 'required_if:bank_name,Lainnya|nullable|string|max:100',
            'bank_account_number' => 'required|string|max:50',
            'bank_account_name'   => 'required|string|max:100',
        ]);

        $account->update($data);

        return back()->with('success', 'Rekening berhasil diperbarui.');
    }

    public function destroy(string $id): RedirectResponse
    {
        $affiliate = $this->affiliate();
        $account   = $affiliate?->bankAccounts()->findOrFail($id);
        $wasDefault = $account->is_default;
        $account->delete();

        if ($wasDefault) {
            $affiliate->bankAccounts()->oldest()->first()?->update(['is_default' => true]);
        }

        return back()->with('success', 'Rekening berhasil dihapus.');
    }

    public function setDefault(string $id): RedirectResponse
    {
        $affiliate = $this->affiliate();
        $account   = $affiliate?->bankAccounts()->findOrFail($id);

        $affiliate->bankAccounts()->update(['is_default' => false]);
        $account->update(['is_default' => true]);

        return back()->with('success', 'Rekening utama berhasil diubah.');
    }
}
