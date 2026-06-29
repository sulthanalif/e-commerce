<?php

namespace App\Services;

use App\Dto\Category\SearchingCategoryDto;
use App\Models\SearchingCategory;

class SearchingCategoryService
{
    public function index()
    {
        return SearchingCategory::firstOrCreate([]);
    }

    public function update(SearchingCategoryDto $dto): SearchingCategory
    {
        $data   = $dto->toArray();
        $record = SearchingCategory::firstOrCreate([]);

        if ($record) {
            $record->update($data);
            return $record->fresh();
        }

        return SearchingCategory::create($data);
    }
}
