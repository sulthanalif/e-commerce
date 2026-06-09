<?php

namespace App\Interfaces;

use App\Models\PartnerBrandSection;

interface PartnerBrandSectionRepositoryInterface
{
    public function getAll();
    public function findById(string $id): ?PartnerBrandSection;
    public function store(array $data): PartnerBrandSection;
    public function update(string $id, array $data): PartnerBrandSection;
    public function delete(string $id): bool;
    public function hasOverlap(string $startDate, string $endDate, ?string $excludeId = null): bool;
}
