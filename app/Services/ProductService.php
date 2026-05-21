<?php

namespace App\Services;

use App\Dto\Product\StoreProductDto;
use App\Helpers\Formatter;
use App\Helpers\ImageHandler;
use App\Interfaces\ProductRepositoryInterface;
use App\Models\ProductImage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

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
        $slug = $this->formatter->formatSlug($dto->name);

        // 1. Simpan file raw ke storage (cepat — hanya copy file, tanpa processing)
        $rawPaths = [];
        foreach ($dto->images as $image) {
            $rawPaths[] = ImageHandler::saveRaw($image, 'products');
        }

        // 2. Buat product + image records di DB (dengan path raw)
        $product = DB::transaction(fn () => $this->repository->storeProduct($dto, $slug, $rawPaths));

        // 3. Proses image/video SETELAH response dikirim ke browser
        $this->scheduleMediaProcessing($product->images
            ->filter(fn ($img) => str_contains($img->image_path, '_pending.'))
            ->map(fn ($img) => ['id' => $img->id, 'rawPath' => $img->image_path])
            ->values()
            ->toArray()
        );

        return $product;
    }

    public function updateProduct(StoreProductDto $dto, int $id)
    {
        $product = $this->repository->findById($id);
        $slug    = $this->formatter->formatSlug($dto->name);

        // 1. Hapus file untuk gambar yang dihapus user (tidak ada di existing_image_order)
        $keepIds = $dto->existing_image_order;
        foreach ($product->images as $img) {
            if (! in_array($img->id, $keepIds)) {
                $this->imageHandler->delete($img->image_path);
                $img->delete();
            }
        }

        // 2. Simpan file baru sebagai raw (tanpa processing)
        $rawPaths = [];
        foreach ($dto->images as $image) {
            $rawPaths[] = ImageHandler::saveRaw($image, 'products');
        }

        // 3. Update product + tambah image records baru
        $product = DB::transaction(fn () => $this->repository->updateProduct($id, $dto, $slug, $rawPaths));

        // 4. Proses image/video baru SETELAH response
        $this->scheduleMediaProcessing($product->images
            ->filter(fn ($img) => str_contains($img->image_path, '_pending.'))
            ->map(fn ($img) => ['id' => $img->id, 'rawPath' => $img->image_path])
            ->values()
            ->toArray()
        );

        return $product;
    }

    public function deleteProduct(int $id)
    {
        $product = $this->repository->findById($id);

        foreach ($product->images as $image) {
            $this->imageHandler->delete($image->image_path);
        }

        return DB::transaction(fn () => $this->repository->deleteProduct($id));
    }

    private function scheduleMediaProcessing(array $pairs): void
    {
        if (empty($pairs)) return;

        app()->terminating(function () use ($pairs) {
            @set_time_limit(3600);
            foreach ($pairs as $pair) {
                try {
                    $processed = ImageHandler::processRaw($pair['rawPath']);
                    if ($processed !== $pair['rawPath']) {
                        ProductImage::where('id', $pair['id'])->update(['image_path' => $processed]);
                    }
                } catch (\Throwable $e) {
                    Log::error('Media processing failed after response', [
                        'id'    => $pair['id'],
                        'path'  => $pair['rawPath'],
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        });
    }
}
