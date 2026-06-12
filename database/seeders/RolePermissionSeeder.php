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
        $sa = Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']);
        $a  = Role::firstOrCreate(['name' => 'admin',      'guard_name' => 'web']);
        $s  = Role::firstOrCreate(['name' => 'sales',      'guard_name' => 'web']);
        $u  = Role::firstOrCreate(['name' => 'user',       'guard_name' => 'web']);


        $saPermissions = [
            'dashboard',
            'user-page',
            'user-create',
            'user-edit',
            'user-delete',
            'user-toggle-active',
            'role-page',
            'role-create',
            'role-edit',
            'role-delete',
            'permission-page',
            'permission-create',
            'permission-edit',
            'permission-delete',

            'appearance-edit',
            'setting-store',
            'setting-shipping',
            'setting-payment',
            'career-setting-page',
            'career-setting-edit',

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
            'review-page',
            'review-approve',
            'review-delete',

            'order-page',
            'order-create',
            'order-update-status',
            'order-update-shipping',
            'order-shipper',
            'order-export',
            'voucher-page',
            'voucher-create',
            'voucher-edit',
            'voucher-delete',
            'laporan-page',
            'laporan-orders',
            'laporan-products',
            'laporan-vouchers',
            'laporan-points',
            'laporan-sales',
            'laporan-stock',
            'laporan-applications',
            'laporan-reviews',

            //landingpage
            'landingpage-page',
            'landingpage-event-create',
            'landingpage-event-edit',
            'landingpage-event-delete',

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

            'activity-log-page',
            'ip-blacklist-page',
            'ip-blacklist-create',
            'ip-blacklist-edit',
            'ip-blacklist-toggle',
            'ip-blacklist-delete',

            'chat-ai-setting',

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

            'landingpage-page',
            'landingpage-event-create',
            'landingpage-event-edit',
            'landingpage-event-delete',

            'blog-page',
            'blog-post-create',
            'blog-post-edit',
            'blog-category-create',
            'blog-category-edit',
            'blog-tag-create',
            'blog-tag-edit',

            'laporan-orders',
            'laporan-products',
            'laporan-vouchers',
            'laporan-points',
            'laporan-sales',
            'laporan-stock',
            'laporan-applications',
            'laporan-reviews',
            'review-page',
            'review-approve',
            'review-delete',

            'career-setting-page',
        ];

        $sPermissions = [
            'dashboard',
            'order-page',
        ];

        $uPermissions = [
            'dashboard',
        ];

        $allPermissions = array_unique(array_merge($saPermissions, $aPermissions, $sPermissions, $uPermissions));
        foreach ($allPermissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        $sa->syncPermissions($saPermissions);
        $a->syncPermissions($aPermissions);
        $s->syncPermissions($sPermissions);
        $u->syncPermissions($uPermissions);
    }
}
