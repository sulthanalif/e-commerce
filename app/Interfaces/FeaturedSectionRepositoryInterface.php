<?php

namespace App\Interfaces;

use App\Models\FeaturedSection;

interface FeaturedSectionRepositoryInterface
{
    public function getLatest(): ?FeaturedSection;
    public function update(array $data): FeaturedSection;
}
