<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Inertia\Inertia;
use Illuminate\Http\Request;
use App\Services\UserService;
use App\Traits\ServiceAction;
use App\Http\Requests\UserRequest;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Hash;
use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Routing\Controllers\HasMiddleware;

class UserController extends Controller implements HasMiddleware
{
    public function __construct(
        private UserService $service
    ){}

    public static function middleware(): array
    {
        return [
            // Syntax: new Middleware('nama-middleware', only: ['method1', 'method2'])
            new Middleware('can:user-page', only: ['index']),
            new Middleware('can:user-create', only: ['store']),
            new Middleware('can:user-edit', only: ['update']),
            new Middleware('can:user-delete', only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        return Inertia::render('master/User', [
            'users' => $this->service->getUsers($request),
            'roles' => $this->service->getRoles(),
        ]);
    }

    public function store(StoreUserRequest $request)
    {
        try {
            $user = $this->service->store($request->toDto());
            ActivityLog::record('user', 'create', "Membuat pengguna baru: {$request->name}", User::class, $user?->id, $request->name);
            return redirect()->back()->with('success', 'Berhasil membuat user baru');
        } catch (\Throwable $th) {
            Log::error('Error creating user: ' . $th->getMessage());
            return redirect()->back()->withErrors(['message' => 'Kesalahan pada sistem saat membuat user']);
        }
    }

    public function update(UpdateUserRequest $request, string $id)
    {
        try {
            $this->service->update($request->toDto(), $id);
            ActivityLog::record('user', 'update', "Mengubah data pengguna: {$request->name}", User::class, $id, $request->name);
            return redirect()->back()->with('success', 'Berhasil mengupdate user');
        } catch (\Throwable $th) {
            Log::error('Error updating user: ' . $th->getMessage());
            return redirect()->back()->withErrors(['message' => 'Kesalahan pada sistem saat mengupdate user']);
        }
    }

    public function destroy(string $id)
    {
        try {
            $target = User::find($id);
            $name   = $target?->name ?? $id;
            $this->service->delete($id);
            ActivityLog::record('user', 'delete', "Menghapus pengguna: {$name}", User::class, $id, $name);
            return redirect()->back()->with('success', 'Berhasil menghapus user');
        } catch (\Throwable $th) {
            Log::error('Error deleting user: ' . $th->getMessage());
            return redirect()->back()->withErrors(['message' => 'Kesalahan pada sistem saat menghapus user']);
        }
    }
}
