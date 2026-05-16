<?php

namespace App\Services;

use App\Dto\Section\PartnerBrandSectionDto;
use App\Helpers\ImageHandler;
use App\Interfaces\PartnerBrandSectionRepositoryInterface;
use App\Models\PartnerBrandSection;
use Illuminate\Http\UploadedFile;

class PartnerBrandSectionService
{
    public function __construct(
        private PartnerBrandSectionRepositoryInterface $repository,
    ) {}

    public function getLatest(): ?PartnerBrandSection
    {
        return $this->repository->getLatest();
    }

    public function update(PartnerBrandSectionDto $dto): PartnerBrandSection
    {
        $old  = $this->repository->getLatest();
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

        return $this->repository->update($data);
    }
}
