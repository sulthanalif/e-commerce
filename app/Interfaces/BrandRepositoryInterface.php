<?php

namespace App\Interfaces;

use App\Dto\Brand\BrandDto;
use App\Models\Brand;
use Illuminate\Support\Collection;

interface BrandRepositoryInterface
{
    public function getBrands(?string $search, int $perPage);

    public function findById(int $id);

    public function storeBrand(BrandDto $dto, string $slug, ?string $logoPath);

    public function updateBrand(BrandDto $dto, int $id, string $slug, ?string $logoPath);

    public function deleteBrand(int $id);

    public function getAllBrands();
}
