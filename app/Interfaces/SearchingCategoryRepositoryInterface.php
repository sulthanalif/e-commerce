<?php

namespace App\Interfaces;

use App\Models\SearchingCategory;

interface SearchingCategoryRepositoryInterface
{
    public function getLatest(): ?SearchingCategory;

    public function update(array $data): SearchingCategory;
}
