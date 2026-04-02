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
        // Selalu update baris ID 1 agar data tetap tunggal
        return FeaturedSection::updateOrCreate(
            ['id' => 1],
            $data
        );
    }
}
