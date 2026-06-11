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

    public function searchRegencies(Request $request): JsonResponse
    {
        $request->validate(['q' => ['required', 'string', 'min:2', 'max:100']]);
        $results = $this->service->searchRegencies($request->q);
        return response()->json(array_slice($results, 0, 30));
    }
}
