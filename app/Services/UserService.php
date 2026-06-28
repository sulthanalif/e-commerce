<?php

namespace App\Services;

use App\Dto\User\StoreUserDto;
use App\Dto\User\UpdateUserDto;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class UserService
{
    public function getUsers(Request $request)
    {
        $search  = $request->input('search', null);
        $perPage = $request->input('per_page', 10);

        $query = User::with('roles');

        if ($search) {
            $query->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%");
        }

        return $query->paginate($perPage);
    }

    public function getRoles()
    {
        return Role::select('id', 'name')->where('name', '!=', 'superadmin')->get();
    }

    public function store(StoreUserDto $dto)
    {
        return DB::transaction(function () use ($dto) {
            $user = User::create([
                'name'     => $dto->name,
                'email'    => $dto->email,
                'password' => bcrypt($dto->password),
            ]);

            $user->assignRole($dto->role);

            if ($dto->role !== 'user') {
                $user->email_verified_at = now();
                $user->save();
            }

            return $user;
        });
    }

    public function update(UpdateUserDto $dto, string $id)
    {
        return DB::transaction(function () use ($dto, $id) {
            $user = User::findOrFail($id);

            $user->update([
                'name'     => $dto->name,
                'email'    => $dto->email,
                'password' => $dto->password ? bcrypt($dto->password) : $user->password,
            ]);

            $user->syncRoles([$dto->role]);
        });
    }

    public function delete(string $id)
    {
        return DB::transaction(function () use ($id) {
            $user = User::findOrFail($id);
            $user->delete();
        });
    }
}
