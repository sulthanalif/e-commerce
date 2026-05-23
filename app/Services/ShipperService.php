<?php

namespace App\Services;

use App\Models\StoreSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ShipperService
{
    private string $baseUrl = 'https://merchant-api.shipper.id/v3';

    private function apiKey(): string
    {
        $fromEnv = config('services.shipper.api_key', '');
        if ($fromEnv) return $fromEnv;

        return StoreSetting::get('shipper_api_key', '');
    }

    public function getRates(array $params): array
    {
        // $params: origin_area_id, destination_area_id, weight, height, length, width, item_value
        try {
            $response = Http::withHeaders([
                'X-API-Key' => $this->apiKey(),
                'Content-Type' => 'application/json',
            ])->post("{$this->baseUrl}/pricing/domestic/regular", [
                'origin'      => ['area_id' => (int) $params['origin_area_id']],
                'destination' => ['area_id' => (int) $params['destination_area_id']],
                'weight'      => (float) ($params['weight'] ?? 1),
                'height'      => (float) ($params['height'] ?? 10),
                'length'      => (float) ($params['length'] ?? 10),
                'width'       => (float) ($params['width'] ?? 10),
                'item_value'  => (int) ($params['item_value'] ?? 0),
                'cod'         => false,
                'for_order'   => true,
                'sort_by'     => ['final_price'],
            ]);

            if ($response->successful()) {
                return $this->formatRates($response->json());
            }

            Log::warning('Shipper getRates failed', ['status' => $response->status(), 'body' => $response->body()]);
            return $this->fallbackRates();
        } catch (\Exception $e) {
            Log::error('Shipper getRates exception', ['error' => $e->getMessage()]);
            return $this->fallbackRates();
        }
    }

    public function searchArea(string $query): array
    {
        try {
            $response = Http::withHeaders(['X-API-Key' => $this->apiKey()])
                ->get("{$this->baseUrl}/location", ['keyword' => $query]);

            if ($response->successful()) {
                return $response->json('data', []);
            }

            return [];
        } catch (\Exception $e) {
            Log::error('Shipper searchArea exception', ['error' => $e->getMessage()]);
            return [];
        }
    }

    public function createOrder(array $data): array
    {
        try {
            $response = Http::withHeaders([
                'X-API-Key' => $this->apiKey(),
                'Content-Type' => 'application/json',
            ])->post("{$this->baseUrl}/order", $data);

            if ($response->successful()) {
                return ['success' => true, 'data' => $response->json()];
            }

            return ['success' => false, 'message' => $response->json('message', 'Gagal membuat order Shipper.')];
        } catch (\Exception $e) {
            Log::error('Shipper createOrder exception', ['error' => $e->getMessage()]);
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    private function formatRates(array $response): array
    {
        $rates = [];
        $pricings = $response['data']['pricings'] ?? [];

        foreach ($pricings as $pricing) {
            $rates[] = [
                'courier'      => $pricing['logistic']['name'] ?? '',
                'courier_code' => strtolower($pricing['logistic']['code'] ?? ''),
                'service'      => $pricing['rate']['name'] ?? '',
                'service_code' => $pricing['rate']['id'] ?? '',
                'price'        => $pricing['final_price'] ?? 0,
                'etd'          => ($pricing['min_day'] ?? 0) . '-' . ($pricing['max_day'] ?? 0) . ' hari',
            ];
        }

        return $rates;
    }

    public function fallbackRates(): array
    {
        return [
            [
                'courier'      => 'JNE',
                'courier_code' => 'jne',
                'service'      => 'Reguler',
                'service_code' => 'jne_reg',
                'price'        => 25000,
                'etd'          => '2-3 hari',
            ],
            [
                'courier'      => 'JNE',
                'courier_code' => 'jne',
                'service'      => 'YES (Yakin Esok Sampai)',
                'service_code' => 'jne_yes',
                'price'        => 45000,
                'etd'          => '1 hari',
            ],
            [
                'courier'      => 'J&T Express',
                'courier_code' => 'jnt',
                'service'      => 'Reguler',
                'service_code' => 'jnt_reg',
                'price'        => 20000,
                'etd'          => '2-4 hari',
            ],
            [
                'courier'      => 'SiCepat',
                'courier_code' => 'sicepat',
                'service'      => 'BEST',
                'service_code' => 'sicepat_best',
                'price'        => 18000,
                'etd'          => '2-3 hari',
            ],
        ];
    }

    public function getOriginAreaId(): ?string
    {
        return StoreSetting::get('shipper_origin_area_id');
    }
}
