<?php

namespace App\Services;

use App\Dto\Category\StoreCategoryDto;
use App\Dto\Category\UpdateCategoryDto;
use App\Helpers\Formatter;
use App\Helpers\ImageHandler;
use App\Interfaces\CategoryRepositoryInterface;
use Illuminate\Http\Request;

class CategoryService
{
    public function __construct(
        private CategoryRepositoryInterface $repository,
        private Formatter $formatter,
        private ImageHandler $imageHandler,
    ){}

    public function getAllCategories()
    {
        return $this->repository->getAllCategories();
    }

    public function getCategoriesWhereNullParent()
    {
        return $this->repository->getCategoriesWhereNullParent();
    }

    public function getCategoriesWithFeaturedProducts()
    {
        return $this->repository->getCategoriesWithFeaturedProducts();
    }


    public function getCategories(Request $request)
    {
        $search  = $request->input('search', null);
        $perPage = (int) $request->input('per_page', 10);

        return $this->repository->getCategories($search, $perPage);
    }

    public function getParents()
    {
        return $this->repository->getParents();
    }

    public function storeCategory(StoreCategoryDto $dto)
    {
        // Generate Slug
        $slug = $this->formatter->formatSlug($dto->name);

        // Proses Upload Image
        $imagePath = null;
        if ($dto->image instanceof \Illuminate\Http\UploadedFile) {
            $imagePath = $this->imageHandler->upload(
                file: $dto->image,
                directory: 'categories'
            );
        }

        $this->repository->storeCategory($dto, $slug, $imagePath);
    }

    public function updateCategory(UpdateCategoryDto $dto, string $id)
    {
        //find category
        $category = $this->repository->findById($id);

        //generate slug
        $slug = $this->formatter->formatSlug($dto->name);

        //update image
        $imagePath = $category->image;

        if ($dto->image instanceof \Illuminate\Http\UploadedFile) {
            $imagePath = $this->imageHandler->upload(
                file: $dto->image,
                directory: 'categories',
                oldPath: $category->image
            );
        }

        return $this->repository->updateCategory($dto, $id, $slug, $imagePath);
    }

    public function deleteCategory(string $id)
    {
        //find category
        $category = $this->repository->findById($id);

        //delete image
        if ($category->image) {
            $this->imageHandler->delete($category->image);
        }

        $this->repository->deleteCategory($id);
    }
}
