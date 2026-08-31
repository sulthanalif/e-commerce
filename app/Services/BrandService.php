<?php

namespace App\Services;

use App\Dto\Brand\BrandDto;
use App\Helpers\ImageHandler;
use App\Models\Brand;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BrandService
{
    public function getBrands(?string $search, int $perPage = 10)
    {
        return Brand::query()
            ->when($search, function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            })
            ->orderBy('name', 'asc')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function storeBrand(BrandDto $dto)
    {
        $slug     = Str::slug($dto->name);
        $logoPath = null;

        if ($dto->logo) {
            $logoPath = ImageHandler::upload($dto->logo, 'brands', null, 400);
        }

        return DB::transaction(function () use ($dto, $slug, $logoPath) {
            return Brand::create([
                'name'        => $dto->name,
                'slug'        => $slug,
                'logo'        => $logoPath,
                'description' => $dto->description,
                'is_active'   => $dto->is_active,
                'order'       => $dto->order,
            ]);
        });
    }

    public function updateBrand(BrandDto $dto, string $id)
    {
        $brand    = Brand::findOrFail($id);
        $slug     = Str::slug($dto->name);
        $logoPath = $brand->logo;

        if ($dto->logo) {
            $logoPath = ImageHandler::upload($dto->logo, 'brands', $brand->logo, 400);
        }

        return DB::transaction(function () use ($dto, $brand, $slug, $logoPath) {
            $brand->update([
                'name'        => $dto->name,
                'slug'        => $slug,
                'logo'        => $logoPath,
                'description' => $dto->description,
                'is_active'   => $dto->is_active,
                'order'       => $dto->order,
            ]);

            return $brand;
        });
    }

    public function deleteBrand(string $id)
    {
        $brand = Brand::findOrFail($id);

        if ($brand->logo) {
            ImageHandler::delete($brand->logo);
        }

        return $brand->delete();
    }

    public function getAllBrands()
    {
        return Brand::where('is_active', true)->orderBy('name', 'asc')->get();
    }
}
