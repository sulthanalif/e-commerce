<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $sa = Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']);
        $a  = Role::firstOrCreate(['name' => 'admin',      'guard_name' => 'web']);
        $s  = Role::firstOrCreate(['name' => 'sales',      'guard_name' => 'web']);
        $u  = Role::firstOrCreate(['name' => 'user',       'guard_name' => 'web']);
        $f  = Role::firstOrCreate(['name' => 'finance',    'guard_name' => 'web']);

        // ── Superadmin — semua akses ───────────────────────────────────────────
        $saPermissions = [
            'dashboard',

            // Pengguna
            'user-page', 'user-create', 'user-edit', 'user-delete', 'user-toggle-active',

            // Hak akses
            'role-page', 'role-create', 'role-edit', 'role-delete',
            'permission-page', 'permission-create', 'permission-edit', 'permission-delete',

            // Setelan
            'appearance-edit',
            'setting-store', 'setting-shipping', 'setting-payment',
            'chat-ai-setting',
            'career-setting-page', 'career-setting-edit',

            // Keamanan
            'activity-log-page',
            'ip-blacklist-page', 'ip-blacklist-create', 'ip-blacklist-edit', 'ip-blacklist-toggle', 'ip-blacklist-delete',

            // Katalog
            'category-page', 'category-create', 'category-edit', 'category-delete',
            'product-page', 'product-create', 'product-edit', 'product-delete',
            'brand-page', 'brand-create', 'brand-edit', 'brand-delete',

            // Ulasan
            'review-page', 'review-approve', 'review-delete',

            // Halaman depan
            'landingpage-page', 'landingpage-event-create', 'landingpage-event-edit', 'landingpage-event-delete',

            // Blog
            'blog-page',
            'blog-post-create', 'blog-post-edit', 'blog-post-delete',
            'blog-category-create', 'blog-category-edit', 'blog-category-delete',
            'blog-tag-create', 'blog-tag-edit', 'blog-tag-delete',

            // Karir
            'job-category-page', 'job-category-create', 'job-category-edit', 'job-category-delete',
            'job-posting-page', 'job-posting-create', 'job-posting-edit', 'job-posting-delete',
            'job-application-page', 'job-application-edit', 'job-application-delete',

            // Transaksi
            'order-page', 'order-create', 'order-update-status', 'order-update-shipping', 'order-shipper', 'order-export',
            'voucher-page', 'voucher-create', 'voucher-edit', 'voucher-delete',

            // Laporan
            'laporan-page',
            'laporan-orders', 'laporan-products', 'laporan-vouchers', 'laporan-points',
            'laporan-sales', 'laporan-stock', 'laporan-applications', 'laporan-reviews',

            // Affiliate (admin)
            'affiliate-page', 'affiliate-approve',
            'affiliate-commission-page', 'affiliate-commission-approve',
            'affiliate-withdrawal-page', 'affiliate-withdrawal-approve',
            'affiliate-setting', 'affiliate-landing-page',

            // Clipper (admin)
            'clipper-page', 'clipper-approve',
        ];

        // ── Admin — konten, transaksi, affiliate; tanpa akses sistem ──────────
        $aPermissions = [
            'dashboard',

            // Pengguna (lihat + buat + edit, tanpa hapus & toggle)
            'user-page', 'user-create', 'user-edit',

            // Katalog
            'category-page', 'category-create', 'category-edit', 'category-delete',
            'product-page', 'product-create', 'product-edit', 'product-delete',
            'brand-page', 'brand-create', 'brand-edit', 'brand-delete',

            // Ulasan
            'review-page', 'review-approve', 'review-delete',

            // Halaman depan
            'landingpage-page', 'landingpage-event-create', 'landingpage-event-edit', 'landingpage-event-delete',

            // Blog
            'blog-page',
            'blog-post-create', 'blog-post-edit', 'blog-post-delete',
            'blog-category-create', 'blog-category-edit',
            'blog-tag-create', 'blog-tag-edit',

            // Karir
            'job-category-page', 'job-category-create', 'job-category-edit',
            'job-posting-page', 'job-posting-create', 'job-posting-edit',
            'job-application-page', 'job-application-edit',
            'career-setting-page',

            // Transaksi
            'order-page', 'order-create', 'order-update-status', 'order-update-shipping',
            'voucher-page', 'voucher-create', 'voucher-edit',

            // Laporan
            'laporan-orders', 'laporan-products', 'laporan-vouchers', 'laporan-points',
            'laporan-sales', 'laporan-stock', 'laporan-applications', 'laporan-reviews',

            // Affiliate (admin)
            'affiliate-page', 'affiliate-approve',
            'affiliate-commission-page', 'affiliate-commission-approve',
            'affiliate-withdrawal-page', 'affiliate-withdrawal-approve',
            'affiliate-landing-page',

            // Clipper (admin)
            'clipper-page', 'clipper-approve',
        ];

        // ── Sales — fokus pesanan ──────────────────────────────────────────────
        $sPermissions = [
            'dashboard',
            'order-page', 'order-create', 'order-update-status', 'order-update-shipping',
            'laporan-orders', 'laporan-sales',
        ];

        // ── User biasa — tidak perlu permission admin panel ────────────────────
        $uPermissions = [];

        // ── Finance — akses keuangan penuh ────────────────────────────────────
        $fPermissions = [
            'finance-dashboard',
            'setting-shipping',
            'setting-payment',
            'affiliate-setting',
            'laporan-keuangan',
            'laporan-orders',
        ];

        $allPermissions = array_unique(array_merge($saPermissions, $aPermissions, $sPermissions, $uPermissions, $fPermissions));
        foreach ($allPermissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        $sa->syncPermissions($saPermissions);
        $a->syncPermissions($aPermissions);
        $s->syncPermissions($sPermissions);
        $u->syncPermissions($uPermissions);
        $f->syncPermissions($fPermissions);
    }
}
