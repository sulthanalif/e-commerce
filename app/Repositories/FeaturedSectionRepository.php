<?php

namespace App\Repositories;

use App\Interfaces\FeaturedSectionRepositoryInterface;
use App\Models\FeaturedSection;

class FeaturedSectionRepository implements FeaturedSectionRepositoryInterface
{
    public function getLatest(): ?FeaturedSection
    {
        return FeaturedSection::first();
    }

    public function update(array $data): FeaturedSection
    {
        $record = $this->getLatest();

        if ($record) {
            $record->update($data);
            return $record->fresh();
        }

        return FeaturedSection::create($data);
    }
}
