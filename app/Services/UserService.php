<?php

namespace App\Services;

use Illuminate\Http\Request;
use App\Dto\User\StoreUserDto;
use App\Dto\User\UpdateUserDto;
use App\Interfaces\RoleRepositoryInterface;
use App\Interfaces\UserRepositoryInterface;

class UserService
{
    public function __construct(
        private UserRepositoryInterface $repository,
        private RoleRepositoryInterface $roleRepository
    ){}

    public function getUsers(Request $request)
    {
        $search = $request->input('search', null);
        $perPage = $request->input('per_page', 10);

        return $this->repository->getUsers($search, $perPage);
    }

    public function getRoles()
    {
        return $this->roleRepository->getRoleForSelect();
    }

    public function store(StoreUserDto $dto)
    {
        return $this->repository->storeUser($dto);
    }

    public function update(UpdateUserDto $dto, string $id)
    {
        return $this->repository->updateUser($dto, $id);
    }

    public function delete(string $id)
    {
        return $this->repository->deleteUser($id);
    }
}