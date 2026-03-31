<?php

namespace App\Services;

use App\Interfaces\HeaderRepositoryInterface;

class HeaderService
{
    public function __construct(
        private HeaderRepositoryInterface $repository
    ){}

    public function dataHeader()
    {
        return $this->repository->dataHeader();
    }
}
