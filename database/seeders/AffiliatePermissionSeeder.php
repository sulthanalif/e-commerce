<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class AffiliatePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $affiliateRole = Role::firstOrCreate(['name' => 'affiliate', 'guard_name' => 'web']);

        $affiliatePermissions = [
            'affiliate-dashboard',
            'affiliate-commission',
            'affiliate-withdrawal',
        ];

        $adminPermissions = [
            'affiliate-page',
            'affiliate-approve',
            'affiliate-commission-page',
            'affiliate-commission-approve',
            'affiliate-withdrawal-page',
            'affiliate-withdrawal-approve',
            'affiliate-setting',
            'affiliate-landing-page',
        ];

        $allNew = array_merge($affiliatePermissions, $adminPermissions);
        foreach ($allNew as $p) {
            Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
        }

        $affiliateRole->syncPermissions($affiliatePermissions);

        $sa = Role::findByName('superadmin', 'web');
        if ($sa) {
            $sa->givePermissionTo($adminPermissions);
        }
    }
}
