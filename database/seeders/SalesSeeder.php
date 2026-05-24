<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class SalesSeeder extends Seeder
{
    public function run(): void
    {
        // Ensure required permissions exist
        $permissions = ['order-page', 'dashboard'];
        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        $role = Role::firstOrCreate(['name' => 'sales', 'guard_name' => 'web']);
        $role->syncPermissions($permissions);

        $salesUsers = [
            ['name' => 'Budi Santoso',   'email' => 'budi.sales@jayapc.id'],
            ['name' => 'Siti Rahayu',    'email' => 'siti.sales@jayapc.id'],
            ['name' => 'Andi Wijaya',    'email' => 'andi.sales@jayapc.id'],
            ['name' => 'Dewi Lestari',   'email' => 'dewi.sales@jayapc.id'],
            ['name' => 'Rizky Pratama',  'email' => 'rizky.sales@jayapc.id'],
        ];

        foreach ($salesUsers as $data) {
            $user = User::firstOrCreate(
                ['email' => $data['email']],
                [
                    'name'              => $data['name'],
                    'password'          => Hash::make('password'),
                    'email_verified_at' => now(),
                ]
            );
            $user->syncRoles([$role]);
        }
    }
}
