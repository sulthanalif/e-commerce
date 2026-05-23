<?php

namespace App\Http\Controllers;

use App\Services\RegionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RegionController extends Controller
{
    public function __construct(private RegionService $service) {}

    public function provinces(): JsonResponse
    {
        return response()->json($this->service->getProvinces());
    }

    public function regencies(string $provinceCode): JsonResponse
    {
        return response()->json($this->service->getRegencies($provinceCode));
    }

    public function districts(string $regencyCode): JsonResponse
    {
        return response()->json($this->service->getDistricts($regencyCode));
    }

    public function villages(string $districtCode): JsonResponse
    {
        return response()->json($this->service->getVillages($districtCode));
    }
}
