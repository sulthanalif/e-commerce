<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class AffiliatePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $affiliateRole = Role::firstOrCreate(['name' => 'affiliate', 'guard_name' => 'web']);

        $permissions = [
            'affiliate-dashboard',
            'affiliate-commission',
            'affiliate-withdrawal',
        ];

        foreach ($permissions as $p) {
            Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
        }

        $affiliateRole->syncPermissions($permissions);
    }
}
