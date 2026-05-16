<?php

namespace App\Interfaces;

use App\Models\PartnerBrandSection;

interface PartnerBrandSectionRepositoryInterface
{
    public function getLatest(): ?PartnerBrandSection;
    public function update(array $data): PartnerBrandSection;
}
