<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\StoreSetting;
use App\Services\ShipperService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;

class ShippingController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:setting-shipping'),
        ];
    }

    public function __construct(private ShipperService $shipper) {}

    public function index(): Response
    {
        $raw = StoreSetting::allAsArray();

        $settings = [
            'shipper_api_key'        => $raw['shipper_api_key'] ?? '',
            'shipper_origin_area_id' => $raw['shipper_origin_area_id'] ?? '',
            'active_couriers'        => json_decode($raw['active_couriers'] ?? '[]', true) ?? [],
            'shipping_insurance'     => filter_var($raw['shipping_insurance'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'handling_fee'           => (float) ($raw['handling_fee'] ?? 0),
        ];

        $shipperBaseUrl = config('services.shipper.base_url', 'https://merchant-api.shipper.id/v3');
        $isShipperSandbox = str_contains($shipperBaseUrl, 'sandbox');
        
        $serviceCatalog = [];
        if ($settings['shipper_api_key'] && $settings['shipper_origin_area_id']) {
            $serviceCatalog = $this->shipper->getServiceCatalog();
        }

        return Inertia::render('settings/Shipping', [
            'settings'          => $settings,
            'isShipperSandbox'  => $isShipperSandbox,
            'shipperBaseUrl'    => $shipperBaseUrl,
            'serviceCatalog'    => $serviceCatalog,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'shipper_api_key'        => ['nullable', 'string', 'max:200'],
            'shipper_origin_area_id' => ['nullable', 'string', 'max:50'],
            'active_couriers'        => ['nullable', 'array'],
            'shipping_insurance'     => ['nullable', 'boolean'],
            'handling_fee'           => ['nullable', 'numeric', 'min:0'],
        ]);

        foreach ($validated as $key => $value) {
            if ($key === 'active_couriers') {
                StoreSetting::set($key, json_encode($value ?? []));
            } elseif ($key === 'shipping_insurance') {
                StoreSetting::set($key, $value ? '1' : '0');
            } else {
                StoreSetting::set($key, $value ?? '');
            }
        }

        return back()->with('success', 'Pengaturan pengiriman berhasil disimpan.');
    }

    public function testConnection(): JsonResponse
    {
        $result = $this->shipper->testConnection();
        return response()->json($result);
    }

    public function searchArea(Request $request): JsonResponse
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
