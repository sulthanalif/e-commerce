<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Inertia\Inertia;
use Illuminate\Http\Request;
use App\Traits\ServiceAction;
use App\Http\Requests\RoleRequest;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RoleController extends Controller
{
    use ServiceAction;

    public $tempPermissions = [];

    protected function getModelClass(): string { return Role::class; }
    protected function getRequestClass(): string { return RoleRequest::class; }

    public static function middleware(): array
    {
        return [
            // Syntax: new Middleware('nama-middleware', only: ['method1', 'method2'])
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

    protected function beforeStore(array $data): array
    {
        $this->tempPermissions = $data['permissions'];
        unset($data['permissions']);
        return $data;
    }
    

    protected function afterStore(Role $model, array $data): void
    {
        $model->givePermissionTo($this->tempPermissions);
        ActivityLog::record('role', 'create', "Membuat hak akses: {$model->name}", Role::class, $model->id, $model->name);
    }

    protected function beforeUpdate(Role $model, array $data): array
    {
        $this->tempPermissions = $data['permissions'];
        unset($data['permissions']);
        return $data;
    }

    protected function afterUpdate(Role $model, array $data): void
    {
        $model->syncPermissions($this->tempPermissions);
        ActivityLog::record('role', 'update', "Mengubah hak akses: {$model->name}", Role::class, $model->id, $model->name);
    }

    protected function afterDestroy(Role $model): void
    {
        ActivityLog::record('role', 'delete', "Menghapus hak akses: {$model->name}", Role::class, $model->id, $model->name);
    }

}
