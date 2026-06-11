<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class RegionService
{
    private string $baseUrl = 'https://wilayah.id/api';

    private function http(): \Illuminate\Http\Client\PendingRequest
    {
        return Http::withoutVerifying()->timeout(10);
    }

    public function getProvinces(): array
    {
        return Cache::remember('region.provinces', now()->addDay(), function () {
            try {
                $response = $this->http()->get("{$this->baseUrl}/provinces.json");
                if ($response->successful()) {
                    return collect($response->json('data', []))->map(fn ($p) => [
                        'code' => $p['code'],
                        'name' => $p['name'],
                    ])->values()->toArray();
                }
            } catch (\Exception $e) {
                Log::warning('Region API provinces failed', ['error' => $e->getMessage()]);
            }
            return $this->fallbackProvinces();
        });
    }

    public function getRegencies(string $provinceCode): array
    {
        return Cache::remember("region.regencies.{$provinceCode}", now()->addDay(), function () use ($provinceCode) {
            try {
                $response = $this->http()->get("{$this->baseUrl}/regencies/{$provinceCode}.json");
                if ($response->successful()) {
                    return collect($response->json('data', []))->map(fn ($r) => [
                        'code' => $r['code'],
                        'name' => $r['name'],
                    ])->values()->toArray();
                }
            } catch (\Exception $e) {
                Log::warning("Region API regencies failed for {$provinceCode}", ['error' => $e->getMessage()]);
            }
            return [];
        });
    }

    public function getAllRegencies(): array
    {
        return Cache::remember('region.all_regencies', now()->addDay(), function () {
            $provinces = $this->getProvinces();

            $responses = Http::pool(fn ($pool) => array_map(
                fn ($p) => $pool->withoutVerifying()->timeout(10)
                    ->get("{$this->baseUrl}/regencies/{$p['code']}.json"),
                $provinces
            ));

            $all = [];
            foreach ($provinces as $i => $province) {
                $response = $responses[$i] ?? null;
                if ($response && $response->successful()) {
                    foreach ($response->json('data', []) as $r) {
                        $all[] = [
                            'code'     => $r['code'],
                            'name'     => $r['name'],
                            'province' => $province['name'],
                        ];
                    }
                }
            }

            return $all;
        });
    }

    public function searchRegencies(string $query): array
    {
        $all = $this->getAllRegencies();
        $q   = strtolower($query);
        return array_values(
            array_filter($all, fn ($r) => str_contains(strtolower($r['name']), $q))
        );
    }

    public function getDistricts(string $regencyCode): array
    {
        return Cache::remember("region.districts.{$regencyCode}", now()->addDay(), function () use ($regencyCode) {
            try {
                $response = $this->http()->get("{$this->baseUrl}/districts/{$regencyCode}.json");
                if ($response->successful()) {
                    return collect($response->json('data', []))->map(fn ($d) => [
                        'code' => $d['code'],
                        'name' => $d['name'],
                    ])->values()->toArray();
                }
            } catch (\Exception $e) {
                Log::warning("Region API districts failed for {$regencyCode}", ['error' => $e->getMessage()]);
            }
            return [];
        });
    }

    public function getVillages(string $districtCode): array
    {
        return Cache::remember("region.villages.{$districtCode}", now()->addDay(), function () use ($districtCode) {
            try {
                $response = $this->http()->get("{$this->baseUrl}/villages/{$districtCode}.json");
                if ($response->successful()) {
                    return collect($response->json('data', []))->map(fn ($v) => [
                        'code' => $v['code'],
                        'name' => $v['name'],
                    ])->values()->toArray();
                }
            } catch (\Exception $e) {
                Log::warning("Region API villages failed for {$districtCode}", ['error' => $e->getMessage()]);
            }
            return [];
        });
    }

    private function fallbackProvinces(): array
    {
        return [
            ['code' => '11', 'name' => 'Aceh'],
            ['code' => '12', 'name' => 'Sumatera Utara'],
            ['code' => '13', 'name' => 'Sumatera Barat'],
            ['code' => '14', 'name' => 'Riau'],
            ['code' => '15', 'name' => 'Jambi'],
            ['code' => '16', 'name' => 'Sumatera Selatan'],
            ['code' => '17', 'name' => 'Bengkulu'],
            ['code' => '18', 'name' => 'Lampung'],
            ['code' => '19', 'name' => 'Kepulauan Bangka Belitung'],
            ['code' => '21', 'name' => 'Kepulauan Riau'],
            ['code' => '31', 'name' => 'DKI Jakarta'],
            ['code' => '32', 'name' => 'Jawa Barat'],
            ['code' => '33', 'name' => 'Jawa Tengah'],
            ['code' => '34', 'name' => 'DI Yogyakarta'],
            ['code' => '35', 'name' => 'Jawa Timur'],
            ['code' => '36', 'name' => 'Banten'],
            ['code' => '51', 'name' => 'Bali'],
            ['code' => '52', 'name' => 'Nusa Tenggara Barat'],
            ['code' => '53', 'name' => 'Nusa Tenggara Timur'],
            ['code' => '61', 'name' => 'Kalimantan Barat'],
            ['code' => '62', 'name' => 'Kalimantan Tengah'],
            ['code' => '63', 'name' => 'Kalimantan Selatan'],
            ['code' => '64', 'name' => 'Kalimantan Timur'],
            ['code' => '65', 'name' => 'Kalimantan Utara'],
            ['code' => '71', 'name' => 'Sulawesi Utara'],
            ['code' => '72', 'name' => 'Sulawesi Tengah'],
            ['code' => '73', 'name' => 'Sulawesi Selatan'],
            ['code' => '74', 'name' => 'Sulawesi Tenggara'],
            ['code' => '75', 'name' => 'Gorontalo'],
            ['code' => '76', 'name' => 'Sulawesi Barat'],
            ['code' => '81', 'name' => 'Maluku'],
            ['code' => '82', 'name' => 'Maluku Utara'],
            ['code' => '91', 'name' => 'Papua Barat'],
            ['code' => '94', 'name' => 'Papua'],
        ];
    }
}
