<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Inertia\Inertia;
use Illuminate\Http\Request;
use App\Http\Requests\RoleRequest;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Facades\DB;

class RoleController extends Controller
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:role-page', only: ['index']),
            new Middleware('can:role-create', only: ['create', 'store']),
            new Middleware('can:role-edit', only: ['edit', 'update']),
            new Middleware('can:role-delete', only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        $perPage = $request->input('perPage', 10);
        $search = $request->input('search', null);

        return Inertia::render('master/Role', [
            'roles' => Role::with('permissions')
                ->when($search, function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%");
                })
                ->paginate($perPage),
        ]);
    }

    public function create()
    {
        return Inertia::render('master/RoleEdit', [
            'role' => null,
            'permissions' => Permission::all(),
        ]);
    }

    public function edit(Role $role)
    {
        return Inertia::render('master/RoleEdit', [
            'role' => $role->load('permissions'),
            'permissions' => Permission::all(),
        ]);
    }

    public function store(RoleRequest $request)
    {
        $data = $request->validated();
        $permissions = $data['permissions'];
        unset($data['permissions']);
        DB::beginTransaction();
        try {
            $role = Role::create($data);
            $role->givePermissionTo($permissions);
            ActivityLog::record('role', 'create', "Membuat hak akses: {$role->name}", Role::class, $role->id, $role->name);
            DB::commit();
            return redirect()->back()->with('success', 'Data berhasil ditambahkan, Yang Mulia!');
        } catch (\Throwable $th) {
            DB::rollBack();
            return redirect()->back()->withErrors(['message' => 'Gagal menyimpan: ' . $th->getMessage()]);
        }
    }

    public function update(RoleRequest $request, $id)
    {
        $role = Role::findOrFail($id);
        $data = $request->validated();
        $permissions = $data['permissions'];
        unset($data['permissions']);
        DB::beginTransaction();
        try {
            $role->update($data);
            $role->syncPermissions($permissions);
            ActivityLog::record('role', 'update', "Mengubah hak akses: {$role->name}", Role::class, $role->id, $role->name);
            DB::commit();
            return redirect()->back()->with('success', 'Data berhasil diperbarui, Yang Mulia!');
        } catch (\Throwable $th) {
            DB::rollBack();
            return redirect()->back()->withErrors(['message' => 'Gagal update: ' . $th->getMessage()]);
        }
    }

    private const PROTECTED_ROLES = ['superadmin', 'admin', 'sales', 'affiliate', 'user', 'finance'];

    public function destroy($id)
    {
        $role = Role::findOrFail($id);

        if (in_array($role->name, self::PROTECTED_ROLES, true)) {
            return redirect()->back()->withErrors(['message' => 'Role bawaan sistem tidak bisa dihapus.']);
        }

        DB::beginTransaction();
        try {
            $role->delete();
            ActivityLog::record('role', 'delete', "Menghapus hak akses: {$role->name}", Role::class, $role->id, $role->name);
            DB::commit();
            return redirect()->back()->with('success', 'Data berhasil dihapus.');
        } catch (\Throwable $th) {
            DB::rollBack();
            return redirect()->back()->withErrors(['message' => 'Gagal hapus: ' . $th->getMessage()]);
        }
    }
}
