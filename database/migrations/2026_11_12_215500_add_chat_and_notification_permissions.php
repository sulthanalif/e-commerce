<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private array $permissions = [
        'setting-notification' => ['superadmin'],
        'chat-page'           => ['superadmin', 'admin', 'sales'],
        'chat-manage'         => ['superadmin'],
        'chat-delete'         => ['superadmin'],
        'chat-restore'        => ['superadmin'],
        'chat-block'          => ['superadmin'],
        'chat-force-delete'   => ['superadmin'],
    ];

    public function up(): void
    {
        $now = now();

        foreach ($this->permissions as $permissionName => $roleNames) {
            DB::table('permissions')->insertOrIgnore([
                'name'       => $permissionName,
                'guard_name' => 'web',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $permissionId = DB::table('permissions')
                ->where('name', $permissionName)
                ->where('guard_name', 'web')
                ->value('id');

            if (! $permissionId) {
                continue;
            }

            $roleIds = DB::table('roles')
                ->whereIn('name', $roleNames)
                ->where('guard_name', 'web')
                ->pluck('id');

            foreach ($roleIds as $roleId) {
                DB::table('role_has_permissions')->insertOrIgnore([
                    'permission_id' => $permissionId,
                    'role_id'       => $roleId,
                ]);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        $names = array_keys($this->permissions);
        $permissionIds = DB::table('permissions')
            ->whereIn('name', $names)
            ->where('guard_name', 'web')
            ->pluck('id');

        DB::table('role_has_permissions')->whereIn('permission_id', $permissionIds)->delete();
        DB::table('permissions')->whereIn('id', $permissionIds)->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
