<?php

namespace App\Repositories;

use App\Interfaces\PartnerBrandSectionRepositoryInterface;
use App\Models\PartnerBrandSection;

class PartnerBrandSectionRepository implements PartnerBrandSectionRepositoryInterface
{
    public function getLatest(): ?PartnerBrandSection
    {
        return PartnerBrandSection::first();
    }

    public function update(array $data): PartnerBrandSection
    {
        return PartnerBrandSection::updateOrCreate(['id' => 1], $data);
    }
}
