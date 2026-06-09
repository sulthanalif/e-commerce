<?php

namespace App\Repositories;

use App\Interfaces\PartnerBrandSectionRepositoryInterface;
use App\Models\PartnerBrandSection;

class PartnerBrandSectionRepository implements PartnerBrandSectionRepositoryInterface
{
    public function getAll()
    {
        return PartnerBrandSection::with('brand')
            ->orderBy('start_date', 'desc')
            ->get();
    }

    public function findById(string $id): ?PartnerBrandSection
    {
        return PartnerBrandSection::find($id);
    }

    public function store(array $data): PartnerBrandSection
    {
        return PartnerBrandSection::create($data);
    }

    public function update(string $id, array $data): PartnerBrandSection
    {
        $model = PartnerBrandSection::findOrFail($id);
        $model->update($data);
        return $model;
    }

    public function delete(string $id): bool
    {
        return PartnerBrandSection::destroy($id) > 0;
    }

    public function hasOverlap(string $startDate, string $endDate, ?string $excludeId = null): bool
    {
        $query = PartnerBrandSection::where('is_active', true)
            ->where(function ($q) use ($startDate, $endDate) {
                $q->where('start_date', '<=', $endDate)
                  ->where('end_date', '>=', $startDate);
            });

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->exists();
    }
}
