<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Inertia\Inertia;
use Illuminate\Http\Request;
use App\Http\Requests\PermissionRequest;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Facades\DB;

class PermissionController extends Controller
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:permission-page', only: ['index']),
            new Middleware('can:permission-create', only: ['store']),
            new Middleware('can:permission-edit', only: ['update']),
            new Middleware('can:permission-delete', only: ['destroy']),
        ];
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

    public function store(PermissionRequest $request)
    {
        $data = $request->validated();
        DB::beginTransaction();
        try {
            $model = Permission::create($data);
            ActivityLog::record('permission', 'create', "Membuat izin: {$model->name}", Permission::class, $model->id, $model->name);
            DB::commit();
            return redirect()->back()->with('success', 'Data berhasil ditambahkan, Yang Mulia!');
        } catch (\Throwable $th) {
            DB::rollBack();
            return redirect()->back()->withErrors(['message' => 'Gagal menyimpan: ' . $th->getMessage()]);
        }
    }

    public function update(PermissionRequest $request, $id)
    {
        $model = Permission::findOrFail($id);
        $data = $request->validated();
        DB::beginTransaction();
        try {
            $model->update($data);
            ActivityLog::record('permission', 'update', "Mengubah izin: {$model->name}", Permission::class, $model->id, $model->name);
            DB::commit();
            return redirect()->back()->with('success', 'Data berhasil diperbarui, Yang Mulia!');
        } catch (\Throwable $th) {
            DB::rollBack();
            return redirect()->back()->withErrors(['message' => 'Gagal update: ' . $th->getMessage()]);
        }
    }

    public function destroy($id)
    {
        $model = Permission::findOrFail($id);
        DB::beginTransaction();
        try {
            $model->delete();
            ActivityLog::record('permission', 'delete', "Menghapus izin: {$model->name}", Permission::class, $model->id, $model->name);
            DB::commit();
            return redirect()->back()->with('success', 'Data berhasil dihapus.');
        } catch (\Throwable $th) {
            DB::rollBack();
            return redirect()->back()->withErrors(['message' => 'Gagal hapus: ' . $th->getMessage()]);
        }
    }
}
