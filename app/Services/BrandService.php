<?php

namespace App\Services;

use App\Dto\Brand\BrandDto;
use App\Helpers\ImageHandler;
use App\Interfaces\BrandRepositoryInterface;
use Illuminate\Support\Str;

class BrandService
{
    public function __construct(
        private BrandRepositoryInterface $repository
    ){}

    public function getBrands(?string $search, int $perPage = 10)
    {
        return $this->repository->getBrands($search, $perPage);
    }

    public function storeBrand(BrandDto $dto)
    {
        $slug = Str::slug($dto->name);
        $logoPath = null;

        if ($dto->logo) {
            $logoPath = ImageHandler::upload($dto->logo, 'brands', null, 400);
        }

        return $this->repository->storeBrand($dto, $slug, $logoPath);
    }

    public function updateBrand(BrandDto $dto, string $id)
    {
        $brand = $this->repository->findById($id);
        $slug = Str::slug($dto->name);
        $logoPath = $brand->logo;

        if ($dto->logo) {
            $logoPath = ImageHandler::upload($dto->logo, 'brands', $brand->logo, 400);
        }

        return $this->repository->updateBrand($dto, $id, $slug, $logoPath);
    }

    public function deleteBrand(string $id)
    {
        $brand = $this->repository->findById($id);

        if ($brand->logo) {
            ImageHandler::delete($brand->logo);
        }

        return $this->repository->deleteBrand($id);
    }

    public function getAllBrands()
    {
        return $this->repository->getAllBrands();
    }
}
