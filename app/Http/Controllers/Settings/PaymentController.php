<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\StoreSetting;
use App\Services\FaspayService;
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

    public function __construct(private MidtransService $midtrans, private FaspayService $faspay) {}

    /** Pilihan gateway aktif. `none` = hanya transfer bank manual. */
    public const GATEWAYS = ['midtrans', 'faspay', 'none'];

    /** Pilihan gateway dan pengaturan Faspay hanya untuk superadmin. */
    private const SUPERADMIN_KEYS = [
        'payment_gateway', 'faspay_merchant_id', 'faspay_merchant_name',
        'faspay_user_id', 'faspay_password', 'faspay_xpress_url', 'faspay_debit_url', 'faspay_enabled_channels',
    ];

    public function index(): Response
    {
        $raw = StoreSetting::allAsArray();

        $settings = [
            'bank_accounts'  => json_decode($raw['bank_accounts'] ?? '[]', true) ?? [],
            'tax_enabled'    => filter_var($raw['tax_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'tax_percentage' => (float) ($raw['tax_percentage'] ?? 11),
            'service_fee'    => (float) ($raw['service_fee'] ?? 0),
            'midtrans_server_key'       => $raw['midtrans_server_key'] ?? '',
            'midtrans_client_key'       => $raw['midtrans_client_key'] ?? '',
            'midtrans_environment'      => $raw['midtrans_environment'] ?? 'sandbox',
            'midtrans_enabled_payments' => json_decode($raw['midtrans_enabled_payments'] ?? '[]', true) ?? [],
            'midtrans_merchant_id'      => $raw['midtrans_merchant_id'] ?? '',
            // Dikirim ke semua role supaya bagian setting gateway yang tidak aktif bisa disembunyikan.
            'payment_gateway'           => $raw['payment_gateway'] ?? 'midtrans',
        ];

        $isSuperadmin = auth()->user()->hasRole('superadmin');
        $registered   = $isSuperadmin ? $this->faspay->registeredChannels() : null;
        if ($isSuperadmin) {
            $settings += [
                'faspay_merchant_id'      => $raw['faspay_merchant_id'] ?? '',
                'faspay_merchant_name'    => $raw['faspay_merchant_name'] ?? '',
                'faspay_user_id'          => $raw['faspay_user_id'] ?? '',
                'faspay_password_set'     => ! empty($raw['faspay_password']),
                'faspay_xpress_url'       => $raw['faspay_xpress_url'] ?? FaspayService::SANDBOX_XPRESS_URL,
                'faspay_debit_url'        => $raw['faspay_debit_url'] ?? FaspayService::SANDBOX_DEBIT_URL,
                // Channel tersimpan yang sudah tidak terdaftar di merchant dibuang saat simpan berikutnya.
                'faspay_enabled_channels' => $registered !== null
                    ? array_values(array_intersect($this->faspay->enabledChannels(), array_map('strval', array_keys($registered))))
                    : $this->faspay->enabledChannels(),
            ];
        }

        return Inertia::render('settings/Payment', [
            'settings'       => $settings,
            'isSuperadmin'   => $isSuperadmin,
            // Daftar dari Faspay kalau bisa diambil; kalau tidak, semua kode yang dikenal.
            'faspayChannels'           => $isSuperadmin ? ($registered ?? FaspayService::CHANNELS) : [],
            'faspayChannelsRegistered' => $registered !== null,
            'faspayUrls'     => $isSuperadmin ? [
                'notification' => route('webhooks.faspay'),
                'return'       => route('faspay.return'),
            ] : null,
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
            'midtrans_server_key'            => ['nullable', 'string', 'max:200'],
            'midtrans_client_key'            => ['nullable', 'string', 'max:200'],
            'midtrans_environment'           => ['nullable', 'string', 'in:sandbox,production'],
            'midtrans_enabled_payments'      => ['nullable', 'array'],
            'midtrans_enabled_payments.*'    => ['string'],
            'midtrans_merchant_id'           => ['nullable', 'string', 'max:50'],
            'payment_gateway'                => ['sometimes', 'string', \Illuminate\Validation\Rule::in(self::GATEWAYS)],
            'faspay_merchant_id'             => ['nullable', 'string', 'max:20'],
            'faspay_merchant_name'           => ['nullable', 'string', 'max:64'],
            'faspay_user_id'                 => ['nullable', 'string', 'max:100'],
            'faspay_password'                => ['nullable', 'string', 'max:200'],
            'faspay_xpress_url'              => ['nullable', 'url', 'max:255'],
            'faspay_debit_url'               => ['nullable', 'url', 'max:255'],
            'faspay_enabled_channels'        => ['nullable', 'array'],
            'faspay_enabled_channels.*'      => ['string', \Illuminate\Validation\Rule::in(array_merge(array_keys(FaspayService::CHANNELS), array_keys($this->faspay->registeredChannels() ?? [])))],
        ]);

        if (! $request->user()->hasRole('superadmin')) {
            $validated = array_diff_key($validated, array_flip(self::SUPERADMIN_KEYS));
        }
        // Password tidak pernah dikirim ke halaman; kosong berarti tidak diubah.
        if (($validated['faspay_password'] ?? '') === '') {
            unset($validated['faspay_password']);
        }
        // Faspay tanpa kredensial membuat setiap checkout gagal membuat transaksi.
        if (($validated['payment_gateway'] ?? null) === 'faspay'
            && (empty($validated['faspay_merchant_id']) || empty($validated['faspay_user_id'])
                || (empty($validated['faspay_password']) && ! StoreSetting::get('faspay_password')))) {
            return back()->withErrors(['payment_gateway' => 'Lengkapi Merchant ID, User ID, dan Password Faspay sebelum mengaktifkannya.']);
        }

        foreach ($validated as $key => $value) {
            if (in_array($key, ['bank_accounts', 'midtrans_enabled_payments', 'faspay_enabled_channels'])) {
                StoreSetting::set($key, json_encode($value ?? []));
            } elseif ($key === 'tax_enabled') {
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

    public function testFaspay(): JsonResponse
    {
        return response()->json($this->faspay->testConnection());
    }
}
