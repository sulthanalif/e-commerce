<?php

namespace App\Interfaces;

use App\Dto\Category\StoreCategoryDto;
use App\Dto\Category\UpdateCategoryDto;

interface CategoryRepositoryInterface
{
    public function getCategories(?string $search, int $perPage);
    public function getParents();
    public function findById(string $id);
    public function storeCategory(StoreCategoryDto $dto, string $slug, ?string $imagePath);
    public function updateCategory(UpdateCategoryDto $dto, string $id, string $slug, ?string $imagePath);
    public function deleteCategory(string $id);

    public function getAllCategories();
    public function getCategoriesWhereNullParent();
    public function getCategoriesWithFeaturedProducts();

}
