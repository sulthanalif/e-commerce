<?php

namespace App\Services;

use App\Dto\Product\StoreProductDto;
use App\Helpers\Formatter;
use App\Helpers\ImageHandler;
use App\Interfaces\ProductRepositoryInterface;
use App\Jobs\ProcessProductImages;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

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

    public function findById(string $id)
    {
        return $this->repository->findById($id);
    }

    public function editProduct(string $id)
    {
        return $this->repository->findByIdForEdit($id);
    }

    private function makeUniqueSlug(string $name, ?string $excludeId = null): string
    {
        $base = $this->formatter->formatSlug($name);
        $slug = $base;
        $i    = 2;
        while (Product::where('slug', $slug)
            ->when($excludeId, fn ($q) => $q->where('id', '!=', $excludeId))
            ->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }
        return $slug;
    }

    public function storeProduct(StoreProductDto $dto)
    {
        $slug = $this->makeUniqueSlug($dto->name);

        $product = DB::transaction(
            fn () => $this->repository->storeProduct($dto, $slug, array_fill(0, count($dto->images), ''))
        );

        if (! empty($dto->images)) {
            $imageIds     = $product->images->pluck('id')->values()->toArray();
            $pendingPaths = $this->stagePendingFiles($dto->images);
            ProcessProductImages::dispatch($imageIds, $pendingPaths);
        }

        return $product;
    }

    public function updateProduct(StoreProductDto $dto, string $id)
    {
        $product = $this->repository->findById($id);
        $slug    = $this->makeUniqueSlug($dto->name, $id);

        $keepIds       = $dto->existing_image_order;
        $imagesToDelete = $product->images->filter(fn ($img) => ! in_array($img->id, $keepIds));

        $product = DB::transaction(function () use ($id, $dto, $slug, $imagesToDelete) {
            // Delete DB records inside transaction so it rolls back on failure
            foreach ($imagesToDelete as $img) {
                $img->delete();
            }
            return $this->repository->updateProduct($id, $dto, $slug, array_fill(0, count($dto->images), ''));
        });

        // Delete actual files only after a successful commit
        foreach ($imagesToDelete as $img) {
            $this->imageHandler->delete($img->image_path);
        }

        if (! empty($dto->images)) {
            $newImageIds  = $product->images
                ->filter(fn ($img) => $img->image_path === '')
                ->pluck('id')
                ->values()
                ->toArray();
            $pendingPaths = $this->stagePendingFiles($dto->images);
            ProcessProductImages::dispatch($newImageIds, $pendingPaths);
        }

        return $product;
    }

    /**
     * Move uploaded files to a staging dir so the queue worker can access them
     * after the HTTP request ends. Uses move_uploaded_file (O(1) rename on same FS).
     *
     * @param  UploadedFile[]  $files
     * @return string[]
     */
    private function stagePendingFiles(array $files): array
    {
        $dir = storage_path('app/pending');
        if (! is_dir($dir)) mkdir($dir, 0755, true);

        $paths = [];
        foreach ($files as $file) {
            $ext    = $file->getClientOriginalExtension() ?: 'tmp';
            $moved  = $file->move($dir, Str::random(20) . '.' . $ext);
            $paths[] = $moved->getPathname();
        }

        return $paths;
    }

    public function deleteProduct(string $id)
    {
        $product = $this->repository->findById($id);

        foreach ($product->images as $image) {
            $this->imageHandler->delete($image->image_path);
        }

        return DB::transaction(fn () => $this->repository->deleteProduct($id));
    }


}
