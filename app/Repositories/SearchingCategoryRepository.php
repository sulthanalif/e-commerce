<?php

namespace App\Repositories;

use App\Interfaces\SearchingCategoryRepositoryInterface;
use App\Models\SearchingCategory;

class SearchingCategoryRepository implements SearchingCategoryRepositoryInterface
{
    public function getLatest(): ?SearchingCategory
    {
        return SearchingCategory::first();
    }

    public function update(array $data): SearchingCategory
    {
        // Selalu mengincar baris ID 1 agar pengaturan tetap tunggal
        return SearchingCategory::updateOrCreate(
            ['id' => 1],
            $data
        );
    }
}
