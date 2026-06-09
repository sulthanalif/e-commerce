<?php

namespace App\Services;

use App\Dto\Section\PartnerBrandSectionDto;
use App\Helpers\ImageHandler;
use App\Interfaces\PartnerBrandSectionRepositoryInterface;
use App\Models\PartnerBrandSection;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class PartnerBrandSectionService
{
    public function __construct(
        private PartnerBrandSectionRepositoryInterface $repository,
    ) {}

    public function getAll()
    {
        return $this->repository->getAll();
    }

    public function findById(string $id): ?PartnerBrandSection
    {
        return $this->repository->findById($id);
    }

    public function store(PartnerBrandSectionDto $dto): PartnerBrandSection
    {
        if ($dto->is_active && $this->repository->hasOverlap($dto->start_date, $dto->end_date)) {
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

        return $this->repository->store($data);
    }

    public function update(string $id, PartnerBrandSectionDto $dto): PartnerBrandSection
    {
        if ($dto->is_active && $this->repository->hasOverlap($dto->start_date, $dto->end_date, $id)) {
            throw ValidationException::withMessages([
                'start_date' => 'Jadwal bentrok dengan brand aktif lain pada rentang tanggal tersebut.',
            ]);
        }

        $old  = $this->repository->findById($id);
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

        return $this->repository->update($id, $data);
    }

    public function delete(string $id): bool
    {
        $old = $this->repository->findById($id);
        if ($old && $old->banner_image) {
            ImageHandler::delete($old->banner_image);
        }
        return $this->repository->delete($id);
    }
}
