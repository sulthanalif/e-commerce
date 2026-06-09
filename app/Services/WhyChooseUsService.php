<?php

namespace App\Services;

use App\Dto\Us\WhyChooseUsDto;
use App\Interfaces\WhyChooseUsRepositoryInterface;
use App\Models\WhyChooseUs;

class WhyChooseUsService
{
    public function __construct(
        private WhyChooseUsRepositoryInterface $repository
    ){}

    public function getLatest(): ?WhyChooseUs
    {
        return $this->repository->getLatest();
    }

    public function update(WhyChooseUsDto $dto): WhyChooseUs
    {
        $data = $dto->toArray();

        return $this->repository->update($data);
    }
}
