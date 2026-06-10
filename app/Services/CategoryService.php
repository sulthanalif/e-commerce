<?php

namespace App\Services;

use App\Dto\Category\StoreCategoryDto;
use App\Dto\Category\UpdateCategoryDto;
use App\Helpers\Formatter;
use App\Interfaces\CategoryRepositoryInterface;
use Illuminate\Http\Request;

class CategoryService
{
    public function __construct(
        private CategoryRepositoryInterface $repository,
        private Formatter $formatter,
    ){}

    public function getAllCategories()
    {
        return $this->repository->getAllCategories();
    }

    public function getCategoriesWhereNullParent()
    {
        return $this->repository->getCategoriesWhereNullParent();
    }

    public function getCategoriesWithActiveProducts()
    {
        return $this->repository->getCategoriesWithActiveProducts();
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
        $slug = $this->formatter->formatSlug($dto->name);
        $this->repository->storeCategory($dto, $slug);
    }

    public function updateCategory(UpdateCategoryDto $dto, string $id)
    {
        $slug = $this->formatter->formatSlug($dto->name);
        return $this->repository->updateCategory($dto, $id, $slug);
    }

    public function deleteCategory(string $id)
    {
        $this->repository->deleteCategory($id);
    }
}
