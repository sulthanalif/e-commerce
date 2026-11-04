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
        return Http::withoutVerifying()->connectTimeout(3)->timeout(8);
    }

    /**
     * Ambil list dari wilayah.id dan cache sehari, tapi hanya kalau berhasil.
     * Hasil gagal/kosong tidak di-cache, supaya satu kali timeout tidak bikin
     * dropdown kosong selama 24 jam.
     */
    private function fetch(string $key, string $path): ?array
    {
        if (is_array($cached = Cache::get($key)) && $cached) return $cached;

        try {
            $response = $this->http()->get("{$this->baseUrl}/{$path}.json");
            if ($response->successful()) {
                $data = collect($response->json('data', []))
                    ->map(fn ($r) => ['code' => $r['code'], 'name' => $r['name']])
                    ->values()->toArray();
                if ($data) {
                    Cache::put($key, $data, now()->addDay());
                    return $data;
                }
            }
            Log::warning("Region API {$path} failed", ['status' => $response->status()]);
        } catch (\Exception $e) {
            Log::warning("Region API {$path} failed", ['error' => $e->getMessage()]);
        }

        return null;
    }

    public function getProvinces(): array
    {
        return $this->fetch('region.provinces', 'provinces') ?? $this->fallbackProvinces();
    }

    public function getRegencies(string $provinceCode): array
    {
        return $this->fetch("region.regencies.{$provinceCode}", "regencies/{$provinceCode}") ?? [];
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
        return $this->fetch("region.districts.{$regencyCode}", "districts/{$regencyCode}") ?? [];
    }

    public function getVillages(string $districtCode): array
    {
        return $this->fetch("region.villages.{$districtCode}", "villages/{$districtCode}") ?? [];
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
