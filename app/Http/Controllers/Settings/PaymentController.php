<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\StoreSetting;
use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;

class PaymentController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:setting-payment'),
        ];
    }

    public function __construct(private MidtransService $midtrans) {}

    public function index(): Response
    {
        $raw = StoreSetting::allAsArray();

        $settings = [
            'bank_accounts'  => json_decode($raw['bank_accounts'] ?? '[]', true) ?? [],
            'tax_enabled'    => filter_var($raw['tax_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'tax_percentage' => (float) ($raw['tax_percentage'] ?? 11),
            'service_fee'    => (float) ($raw['service_fee'] ?? 0),
            'service_fee_gateway_only' => filter_var($raw['service_fee_gateway_only'] ?? '1', FILTER_VALIDATE_BOOLEAN),
            'midtrans_server_key'       => $raw['midtrans_server_key'] ?? '',
            'midtrans_client_key'       => $raw['midtrans_client_key'] ?? '',
            'midtrans_environment'      => $raw['midtrans_environment'] ?? 'sandbox',
            'midtrans_enabled_payments' => json_decode($raw['midtrans_enabled_payments'] ?? '[]', true) ?? [],
            'midtrans_merchant_id'      => $raw['midtrans_merchant_id'] ?? '',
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
            'service_fee'                    => ['nullable', 'numeric', 'min:0'],
            'service_fee_gateway_only'       => ['boolean'],
            'midtrans_server_key'            => ['nullable', 'string', 'max:200'],
            'midtrans_client_key'            => ['nullable', 'string', 'max:200'],
            'midtrans_environment'           => ['nullable', 'string', 'in:sandbox,production'],
            'midtrans_enabled_payments'      => ['nullable', 'array'],
            'midtrans_enabled_payments.*'    => ['string'],
            'midtrans_merchant_id'           => ['nullable', 'string', 'max:50'],
        ]);

        foreach ($validated as $key => $value) {
            if (in_array($key, ['bank_accounts', 'midtrans_enabled_payments'])) {
                StoreSetting::set($key, json_encode($value ?? []));
            } elseif (in_array($key, ['tax_enabled', 'service_fee_gateway_only'])) {
                StoreSetting::set($key, $value ? '1' : '0');
            } else {
                StoreSetting::set($key, $value ?? '');
            }
        }

        return back()->with('success', 'Pengaturan pembayaran berhasil disimpan.');
    }

    public function testMidtrans(): JsonResponse
    {
        return response()->json($this->midtrans->testConnection());
    }
}
