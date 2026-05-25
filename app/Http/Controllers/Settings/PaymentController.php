<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\StoreSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PaymentController extends Controller
{
    public function index(): Response
    {
        $raw = StoreSetting::allAsArray();

        $settings = [
            'bank_accounts'  => json_decode($raw['bank_accounts'] ?? '[]', true) ?? [],
            'tax_enabled'    => filter_var($raw['tax_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'tax_percentage' => (float) ($raw['tax_percentage'] ?? 11),
        ];

        return Inertia::render('settings/Payment', [
            'settings' => $settings,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'bank_accounts'                  => ['nullable', 'array'],
            'bank_accounts.*.bank'           => ['required', 'string', 'max:50'],
            'bank_accounts.*.account_number' => ['required', 'string', 'max:50'],
            'bank_accounts.*.account_name'   => ['required', 'string', 'max:100'],
            'tax_enabled'                    => ['boolean'],
            'tax_percentage'                 => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        foreach ($validated as $key => $value) {
            if ($key === 'bank_accounts') {
                StoreSetting::set($key, json_encode($value ?? []));
            } elseif ($key === 'tax_enabled') {
                StoreSetting::set($key, $value ? '1' : '0');
            } else {
                StoreSetting::set($key, $value ?? '');
            }
        }

        return back()->with('success', 'Pengaturan pembayaran & pajak berhasil disimpan.');
    }
}
