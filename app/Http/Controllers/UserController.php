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
            new Middleware('can:user-page', only: ['index']),
            new Middleware('can:user-create', only: ['store']),
            new Middleware('can:user-edit', only: ['update']),
            new Middleware('can:user-delete', only: ['destroy']),
            new Middleware('can:user-toggle-active', only: ['toggleActive']),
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
            $target = User::findOrFail($id);
            if ($target->hasRole('superadmin') && ! auth()->user()->hasRole('superadmin')) {
                return redirect()->back()->withErrors(['message' => 'Tidak dapat mengubah data akun superadmin.']);
            }
            $this->service->update($request->toDto(), $id);
            ActivityLog::record('user', 'update', "Mengubah data pengguna: {$request->name}", User::class, $id, $request->name);
            return redirect()->back()->with('success', 'Berhasil mengupdate user');
        } catch (\Throwable $th) {
            Log::error('Error updating user: ' . $th->getMessage());
            return redirect()->back()->withErrors(['message' => 'Kesalahan pada sistem saat mengupdate user']);
        }
    }

    public function toggleActive(string $id)
    {
        try {
            $target = User::findOrFail($id);

            if ($target->id === auth()->id()) {
                return redirect()->back()->withErrors(['message' => 'Tidak dapat mengubah status akun sendiri.']);
            }

            $target->update(['is_active' => ! $target->is_active]);
            $status = $target->is_active ? 'diaktifkan' : 'dinonaktifkan';
            ActivityLog::record('user', 'update', "Pengguna {$target->name} {$status}", User::class, $target->id, $target->name);

            return redirect()->back()->with('success', "User {$target->name} berhasil {$status}.");
        } catch (\Throwable $th) {
            Log::error('Error toggling user active: ' . $th->getMessage());
            return redirect()->back()->withErrors(['message' => 'Kesalahan saat mengubah status user.']);
        }
    }

    public function destroy(string $id)
    {
        try {
            $target = User::findOrFail($id);

            if ($target->id === auth()->id()) {
                return redirect()->back()->withErrors(['message' => 'Tidak dapat menghapus akun sendiri.']);
            }

            if ($target->hasRole('superadmin')) {
                return redirect()->back()->withErrors(['message' => 'Tidak dapat menghapus akun superadmin.']);
            }

            $name = $target->name;
            $this->service->delete($id);
            ActivityLog::record('user', 'delete', "Menghapus pengguna: {$name}", User::class, $id, $name);
            return redirect()->back()->with('success', 'Berhasil menghapus user');
        } catch (\Throwable $th) {
            Log::error('Error deleting user: ' . $th->getMessage());
            return redirect()->back()->withErrors(['message' => 'Kesalahan pada sistem saat menghapus user']);
        }
    }
}
