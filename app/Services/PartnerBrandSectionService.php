<?php

namespace App\Services;

use App\Dto\Section\PartnerBrandSectionDto;
use App\Helpers\ImageHandler;
use App\Models\PartnerBrandSection;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class PartnerBrandSectionService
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

    public function store(PartnerBrandSectionDto $dto): PartnerBrandSection
    {
        if ($dto->is_active && $this->hasOverlap($dto->start_date, $dto->end_date)) {
            throw ValidationException::withMessages([
                'start_date' => 'Jadwal bentrok dengan brand aktif lain pada rentang tanggal tersebut.',
            ]);
        }

        $data = $dto->toArray();

        if ($dto->banner_image instanceof UploadedFile) {
            $data['banner_image'] = ImageHandler::upload(
                file: $dto->banner_image,
                directory: 'landing/partner-brand',
                width: 1200,
            );
        }

        return PartnerBrandSection::create($data);
    }

    public function update(string $id, PartnerBrandSectionDto $dto): PartnerBrandSection
    {
        if ($dto->is_active && $this->hasOverlap($dto->start_date, $dto->end_date, $id)) {
            throw ValidationException::withMessages([
                'start_date' => 'Jadwal bentrok dengan brand aktif lain pada rentang tanggal tersebut.',
            ]);
        }

        $old  = $this->findById($id);
        $data = $dto->toArray();

        if ($dto->banner_image instanceof UploadedFile) {
            $data['banner_image'] = ImageHandler::upload(
                file: $dto->banner_image,
                directory: 'landing/partner-brand',
                oldPath: $old?->banner_image,
                width: 1200,
            );
        } else {
            unset($data['banner_image']);
        }

        $model = PartnerBrandSection::findOrFail($id);
        $model->update($data);
        return $model;
    }

    public function delete(string $id): bool
    {
        $old = $this->findById($id);
        if ($old && $old->banner_image) {
            ImageHandler::delete($old->banner_image);
        }
        return PartnerBrandSection::destroy($id) > 0;
    }

    private function hasOverlap(string $startDate, string $endDate, ?string $excludeId = null): bool
    {
        return PartnerBrandSection::where('is_active', true)
            ->where(function ($q) use ($startDate, $endDate) {
                $q->where('start_date', '<=', $endDate)
                  ->where('end_date', '>=', $startDate);
            })
            ->when($excludeId, fn ($q) => $q->where('id', '!=', $excludeId))
            ->exists();
    }
}
