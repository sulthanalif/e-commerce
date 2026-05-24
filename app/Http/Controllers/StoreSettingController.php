<?php

namespace App\Http\Controllers;

use App\Models\StoreSetting;
use App\Services\ShipperService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StoreSettingController extends Controller
{
    public function __construct(private ShipperService $shipper) {}
    public function index(): Response
    {
        $raw = StoreSetting::allAsArray();

        $settings = [
            'store_name'             => $raw['store_name'] ?? '',
            'store_address'          => $raw['store_address'] ?? '',
            'store_phone'            => $raw['store_phone'] ?? '',
            'store_email'            => $raw['store_email'] ?? '',
            'whatsapp_number'        => $raw['whatsapp_number'] ?? '',
            'shipper_api_key'        => $raw['shipper_api_key'] ?? '',
            'shipper_origin_area_id' => $raw['shipper_origin_area_id'] ?? '',
            'bank_accounts'          => json_decode($raw['bank_accounts'] ?? '[]', true) ?? [],
            'tax_enabled'            => filter_var($raw['tax_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'tax_percentage'         => (float) ($raw['tax_percentage'] ?? 11),
        ];

        $shipperBaseUrl = config('services.shipper.base_url', 'https://merchant-api.shipper.id/v3');
        $isShipperSandbox = str_contains($shipperBaseUrl, 'sandbox');

        return Inertia::render('settings/Store', [
            'settings'          => $settings,
            'isShipperSandbox'  => $isShipperSandbox,
            'shipperBaseUrl'    => $shipperBaseUrl,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'store_name'             => ['required', 'string', 'max:100'],
            'store_phone'            => ['nullable', 'string', 'max:20'],
            'store_email'            => ['nullable', 'email', 'max:100'],
            'store_address'          => ['nullable', 'string', 'max:500'],
            'whatsapp_number'        => ['nullable', 'string', 'max:20'],
            'shipper_api_key'        => ['nullable', 'string', 'max:200'],
            'shipper_origin_area_id' => ['nullable', 'string', 'max:50'],
            'bank_accounts'          => ['nullable', 'array'],
            'bank_accounts.*.bank'           => ['required', 'string', 'max:50'],
            'bank_accounts.*.account_number' => ['required', 'string', 'max:50'],
            'bank_accounts.*.account_name'   => ['required', 'string', 'max:100'],
            'tax_enabled'            => ['boolean'],
            'tax_percentage'         => ['nullable', 'numeric', 'min:0', 'max:100'],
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

        return back()->with('success', 'Pengaturan toko berhasil disimpan.');
    }

    public function searchShipperArea(Request $request): JsonResponse
    {
        $request->validate(['q' => ['required', 'string', 'min:3', 'max:100']]);
        $raw = $this->shipper->searchArea($request->q);

        $results = array_map(fn ($item) => [
            'id'       => (string) ($item['adm_level_cur']['id'] ?? ''),
            'name'     => $item['adm_level_cur']['name'] ?? '',
            'suburb'   => $item['adm_level_4']['name'] ?? '',
            'city'     => $item['adm_level_3']['name'] ?? '',
            'province' => $item['adm_level_2']['name'] ?? '',
            'postcode' => $item['adm_level_5']['postcode'] ?? ($item['postcodes'][0] ?? ''),
        ], $raw);

        return response()->json(array_values(array_filter($results, fn ($r) => $r['id'] !== '')));
    }
}
