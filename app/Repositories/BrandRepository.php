<?php

namespace App\Repositories;

use App\Dto\Brand\BrandDto;
use App\Interfaces\BrandRepositoryInterface;
use App\Models\Brand;
use Illuminate\Support\Facades\DB;

class BrandRepository implements BrandRepositoryInterface
{
    public function getBrands(?string $search, int $perPage)
    {
        $query = Brand::query()
            ->when($search, function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            })
            ->orderBy('order', 'asc');

        return $query->paginate($perPage);
    }

    public function findById(string $id)
    {
        return Brand::findOrFail($id);
    }

    public function storeBrand(BrandDto $dto, string $slug, ?string $logoPath)
    {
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

    public function updateBrand(BrandDto $dto, string $id, string $slug, ?string $logoPath)
    {
        return DB::transaction(function () use ($dto, $id, $slug, $logoPath) {
            $brand = $this->findById($id);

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
        $brand = $this->findById($id);
        return $brand->delete();
    }

    public function getAllBrands()
    {
        return Brand::where('is_active', true)->orderBy('order', 'asc')->get();
    }
}
