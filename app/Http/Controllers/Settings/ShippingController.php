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
            'shipper_api_key'             => $raw['shipper_api_key'] ?? '',
            'shipper_base_url'            => $raw['shipper_base_url'] ?? '',
            'shipper_origin_area_id'      => $raw['shipper_origin_area_id'] ?? '',
            'active_couriers'             => json_decode($raw['active_couriers'] ?? '[]', true) ?? [],
            'shipping_insurance'          => filter_var($raw['shipping_insurance'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'internal_delivery_enabled'   => filter_var($raw['internal_delivery_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'internal_delivery_name'      => $raw['internal_delivery_name'] ?? 'Antar Toko',
            'internal_delivery_cost'      => (float) ($raw['internal_delivery_cost'] ?? 0),
            'internal_delivery_etd'       => $raw['internal_delivery_etd'] ?? '',
            'internal_delivery_description' => $raw['internal_delivery_description'] ?? '',
            'internal_delivery_area'      => $raw['internal_delivery_area'] ?? 'all',
            'internal_delivery_cities'    => json_decode($raw['internal_delivery_cities'] ?? '[]', true) ?? [],
            'internal_delivery_min_order' => (float) ($raw['internal_delivery_min_order'] ?? 0),
            'internal_delivery_free_min_order' => (float) ($raw['internal_delivery_free_min_order'] ?? 0),
            'handling_fee'                => (float) ($raw['handling_fee'] ?? 0),
        ];

        $shipperBaseUrl = $raw['shipper_base_url'] ?? config('services.shipper.base_url', 'https://merchant-api.shipper.id/v3');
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
            'shipper_api_key'               => ['nullable', 'string', 'max:200'],
            'shipper_base_url'              => ['nullable', 'string', 'max:200'],
            'shipper_origin_area_id'        => ['nullable', 'string', 'max:50'],
            'active_couriers'               => ['nullable', 'array'],
            'shipping_insurance'            => ['nullable', 'boolean'],
            'internal_delivery_enabled'     => ['nullable', 'boolean'],
            'internal_delivery_name'        => ['nullable', 'string', 'max:100'],
            'internal_delivery_cost'        => ['nullable', 'numeric', 'min:0'],
            'internal_delivery_etd'         => ['nullable', 'string', 'max:50'],
            'internal_delivery_description' => ['nullable', 'string', 'max:255'],
            'internal_delivery_area'        => ['nullable', 'string', 'in:all,jabodetabek,manual'],
            'internal_delivery_cities'      => ['nullable', 'array'],
            'internal_delivery_cities.*'    => ['string', 'max:100'],
            'internal_delivery_min_order'   => ['nullable', 'numeric', 'min:0'],
            'internal_delivery_free_min_order' => ['nullable', 'numeric', 'min:0'],
            'handling_fee'                  => ['nullable', 'numeric', 'min:0'],
        ]);

        $booleanKeys = ['shipping_insurance', 'internal_delivery_enabled'];
        $jsonKeys    = ['active_couriers', 'internal_delivery_cities'];

        foreach ($validated as $key => $value) {
            if (in_array($key, $jsonKeys)) {
                StoreSetting::set($key, json_encode($value ?? []));
            } elseif (in_array($key, $booleanKeys)) {
                StoreSetting::set($key, $value ? '1' : '0');
            } else {
                StoreSetting::set($key, $value ?? '');
            }
        }

        return back()->with('success', 'Pengaturan pengiriman berhasil disimpan.');
    }

    public function testConnection(Request $request): JsonResponse
    {
        $result = $this->shipper->testConnection($request->query('api_key'));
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
