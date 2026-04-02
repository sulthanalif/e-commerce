<?php

namespace App\Services;

use App\Dto\Section\FeaturedSectionDto;
use App\Interfaces\FeaturedSectionRepositoryInterface;
use App\Models\FeaturedSection;

class FeaturedSectionService
{
    public function __construct(
        private FeaturedSectionRepositoryInterface $repository
    ){}

    public function getLatest(): ?FeaturedSection
    {
        return $this->repository->getLatest();
    }

    /**
     * Memproses titah pembaruan dari DTO.
     */
    public function update(FeaturedSectionDto $dto): FeaturedSection
    {
        return $this->repository->update($dto->toArray());
    }
}
