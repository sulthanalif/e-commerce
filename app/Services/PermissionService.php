<?php

namespace App\Services;

use App\Interfaces\PermissionRepositoryInterface;

class PermissionService
{
    public function __construct(
        private PermissionRepositoryInterface $repository
    ){}

    // Logika bisnis utama 
}