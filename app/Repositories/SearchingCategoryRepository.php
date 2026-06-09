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
        $record = $this->getLatest();

        if ($record) {
            $record->update($data);
            return $record->fresh();
        }

        return SearchingCategory::create($data);
    }
}
