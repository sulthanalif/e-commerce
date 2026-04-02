<?php

namespace App\Services;

use App\Dto\Category\SearchingCategoryDto;
use App\Interfaces\SearchingCategoryRepositoryInterface;
use App\Models\SearchingCategory;

class SearchingCategoryService
{
    public function __construct(
        private SearchingCategoryRepositoryInterface $repository
    ){}

    public function index()
    {
        return $this->repository->getLatest();
    }

    public function update(SearchingCategoryDto $dto): SearchingCategory
    {
        // Karena tidak ada upload gambar, kita langsung lempar array ke repository
        return $this->repository->update($dto->toArray());
    }
}
