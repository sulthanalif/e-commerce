<?php

namespace App\Interfaces;

use App\Dto\User\StoreUserDto;
use App\Dto\User\UpdateUserDto;

interface UserRepositoryInterface
{
    public function getUsers(string $search = null, int $perPage);
    public function storeUser(StoreUserDto $dto);
    public function updateUser(UpdateUserDto $dto, string $id);
    public function deleteUser(string $id);
}