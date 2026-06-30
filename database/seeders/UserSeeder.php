<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $superadmin = User::firstOrCreate(
            ['email' => 'superadmin@gmail.com'],
            ['name' => 'Super Admin', 'password' => bcrypt('password'), 'email_verified_at' => now()]
        );
        $superadmin->assignRole('superadmin');

        $sales = User::firstOrCreate(
            ['email' => 'sales@gmail.com'],
            ['name' => 'Sales', 'password' => bcrypt('password'), 'email_verified_at' => now()]
        );
        $sales->assignRole('sales');

        $user = User::firstOrCreate(
            ['email' => 'user@gmail.com'],
            ['name' => 'Regular User', 'password' => bcrypt('password'), 'email_verified_at' => now()]
        );
        $user->assignRole('user');

        $finance = User::firstOrCreate(
            ['email' => 'finance@gmail.com'],
            [
                'name'              => 'Finance',
                'password'          => bcrypt('password'),
                'email_verified_at' => now(),
            ]
        );
        $finance->assignRole('finance');

        // Create 2 admin users
        // for ($i = 1; $i <= 2; $i++) {
        //     $admin = User::create([
        //         'name' => 'Admin ' . $i,
        //         'email' => 'admin' . $i . '@gmail.com',
        //         'password' => bcrypt('password'),
        //         'email_verified_at' => now(),
        //     ]);
        //     $admin->assignRole('admin');
        // }

        // Create 10 regular users
        // for ($i = 1; $i <= 10; $i++) {
        //     $user = User::create([
        //         'name' => 'User ' . $i,
        //         'email' => 'user' . $i . '@gmail.com',
        //         'password' => bcrypt('password'),
        //         'email_verified_at' => now(),
        //     ]);
        //     $user->assignRole('user');
        // }
    }
}
