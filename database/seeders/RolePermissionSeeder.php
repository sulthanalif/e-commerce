<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $sa = Role::create(['name' => 'superadmin']);
        $a = Role::create(['name' => 'admin']);
        $s = Role::create(['name' => 'sales']);
        $u = Role::create(['name' => 'user']);


        $saPermissions = [
            'dashboard',
            'user-page',
            'user-create',
            'user-edit',
            'user-delete',
            'role-page',
            'role-create',
            'role-edit',
            'role-delete',
            'permission-page',
            'permission-create',
            'permission-edit',
            'permission-delete',

            'appearance-edit',

            'category-page',
            'category-create',
            'category-edit',
            'category-delete',
            'product-page',
            'product-create',
            'product-edit',
            'product-delete',
            'brand-page',
            'brand-create',
            'brand-edit',
            'brand-delete',

            'order-page',
            'voucher-page',

            //landingpage
            'landingpage-page',

            //blog
            'blog-page',
            'blog-post-create',
            'blog-post-edit',
            'blog-post-delete',
            'blog-category-create',
            'blog-category-edit',
            'blog-category-delete',
            'blog-tag-create',
            'blog-tag-edit',
            'blog-tag-delete',

            //carrier
            'job-category-page',
            'job-posting-page',
            'job-application-page',
            'job-posting-create',
            'job-posting-edit',
            'job-posting-delete',
            'job-category-create',
            'job-category-edit',
            'job-category-delete',
            'job-application-edit',
            'job-application-delete',

        ];

        $aPermissions = [
            'dashboard',
            'user-page',
            'user-create',
            'user-edit',

            'blog-page',
            'blog-post-create',
            'blog-post-edit',
            'blog-category-create',
            'blog-category-edit',
            'blog-tag-create',
            'blog-tag-edit',
        ];

        $sPermissions = [
            'dashboard',
            'order-page',
        ];

        $uPermissions = [
            'dashboard',
        ];

        foreach ($saPermissions as $permission) {
            Permission::create(['name' => $permission, 'guard_name' => 'web']);
        }

       $sa->givePermissionTo($saPermissions);
       $a->givePermissionTo($aPermissions);
       $s->givePermissionTo($sPermissions);
       $u->givePermissionTo($uPermissions);
    }
}
