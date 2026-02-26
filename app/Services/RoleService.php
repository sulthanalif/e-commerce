<?php

namespace App\Services;

use App\Interfaces\RoleRepositoryInterface;

class RoleService
{
    public function __construct(
        private RoleRepositoryInterface $repository
    ){}

    public function getRoleForSelect()
    {
        return $this->repository->getRoleForSelect();
    }
}