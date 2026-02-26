<?php

namespace App\Repositories;

use Spatie\Permission\Models\Role;
use App\Interfaces\RoleRepositoryInterface;

class RoleRepository implements RoleRepositoryInterface
{
    public function getRoleForSelect()
    {
        return Role::select('id', 'name')->get();
    }
}