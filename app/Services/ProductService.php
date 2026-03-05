<?php

namespace App\Services;

use App\Dto\Product\StoreProductDto;
use App\Helpers\Formatter;
use App\Helpers\ImageHandler;
use App\Interfaces\ProductRepositoryInterface;
use Illuminate\Support\Facades\DB;

class ProductService
{
    public function __construct(
        private ProductRepositoryInterface $repository,
        private Formatter $formatter,
        private ImageHandler $imageHandler,
    ){}

    public function getProducts(?string $search, int $perPage)
    {
        return $this->repository->getProducts($search, $perPage);
    }

    public function findById(int $id)
    {
        return $this->repository->findById($id);
    }

    public function editProduct(int $id)
    {
        return $this->repository->findByIdForEdit($id);
    }

    public function storeProduct(StoreProductDto $dto)
    {
        // 1. Generate Slug
        $slug = $this->formatter->formatSlug($dto->name);

        // 2. Handle Images (Gunakan variabel baru agar tidak bentrok dengan array input)
        $uploadedImages = [];
        if (!empty($dto->images)) {
            foreach ($dto->images as $image) {
                $uploadedImages[] = $this->imageHandler->upload(
                    file: $image,
                    directory: 'products'
                );
            }
        }

        return DB::transaction(function () use ($dto, $slug, $uploadedImages) {
            return $this->repository->storeProduct($dto, $slug, $uploadedImages);
        });
    }

    public function updateProduct(StoreProductDto $dto, int $id)
    {
        $product = $this->repository->findById($id);

        $slug = $this->formatter->formatSlug($dto->name);

        $uploadedImages = [];
        if (!empty($dto->images)) {
            foreach ($product->images as $oldImage) {
                $this->imageHandler->delete($oldImage->image_path);
            }
            foreach ($dto->images as $image) {
                $uploadedImages[] = $this->imageHandler->upload(
                    file: $image,
                    directory: 'products'
                );
            }
        }

        return DB::transaction(function () use ($id, $dto, $slug, $uploadedImages) {
            return $this->repository->updateProduct($id, $dto, $slug, $uploadedImages);
        });
    }

    public function deleteProduct(int $id)
    {
        $product = $this->repository->findById($id);

        foreach ($product->images as $image) {
            $this->imageHandler->delete($image->image_path);
        }

        return DB::transaction(function () use ($id) {
            return $this->repository->deleteProduct($id);
        });
    }
}