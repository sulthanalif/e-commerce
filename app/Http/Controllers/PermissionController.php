<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Inertia\Inertia;
use Illuminate\Http\Request;
use App\Traits\ServiceAction;
use App\Http\Requests\PermissionRequest;
use Spatie\Permission\Models\Permission;

class PermissionController extends Controller
{
    use ServiceAction;

    protected function getModelClass(): string { return Permission::class; }
    protected function getRequestClass(): string { return PermissionRequest::class; }

    public static function middleware(): array
    {
        return [
            // Syntax: new Middleware('nama-middleware', only: ['method1', 'method2'])
            new Middleware('can:permission-page', only: ['index']),
            new Middleware('can:permission-create', only: ['store']),
            new Middleware('can:permission-edit', only: ['update']),
            new Middleware('can:permission-delete', only: ['destroy']),
        ];
    }

    protected function afterStore(Permission $model, array $data): void
    {
        ActivityLog::record('permission', 'create', "Membuat izin: {$model->name}", Permission::class, $model->id, $model->name);
    }

    protected function afterUpdate(Permission $model, array $data): void
    {
        ActivityLog::record('permission', 'update', "Mengubah izin: {$model->name}", Permission::class, $model->id, $model->name);
    }

    protected function afterDestroy(Permission $model): void
    {
        ActivityLog::record('permission', 'delete', "Menghapus izin: {$model->name}", Permission::class, $model->id, $model->name);
    }

    public function index(Request $request)
    {
        $perPage = $request->input('perPage', 10);
        $search = $request->input('search', null);

        return Inertia::render('master/Permission', [
            'permissions' => Permission::when($search, function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%");
                })
                ->paginate($perPage),
        ]);
    }
}
