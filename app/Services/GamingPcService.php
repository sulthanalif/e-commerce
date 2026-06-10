<?php

namespace App\Services;

use App\Dto\Pc\GamingPcDto;
use App\Interfaces\GamingPcRepositoryInterface;
use App\Models\GamingPc;

class GamingPcService
{
    public function __construct(
        private GamingPcRepositoryInterface $repository
    ){}

    public function dataGamingPc()
    {
        return $this->repository->getGamingPcData();
    }

    public function update(GamingPcDto $dto): GamingPc
    {
        return $this->repository->update($dto->toArray());
    }
}
