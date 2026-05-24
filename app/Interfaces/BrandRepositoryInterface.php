<?php

namespace App\Interfaces;

use App\Dto\Brand\BrandDto;
use App\Models\Brand;
use Illuminate\Support\Collection;

interface BrandRepositoryInterface
{
    public function getBrands(?string $search, int $perPage);

    public function findById(string $id);

    public function storeBrand(BrandDto $dto, string $slug, ?string $logoPath);

    public function updateBrand(BrandDto $dto, string $id, string $slug, ?string $logoPath);

    public function deleteBrand(string $id);

    public function getAllBrands();
}
