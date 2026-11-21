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
            'chat-ai-setting', 'setting-notification',
            'career-setting-page', 'career-setting-edit',
            'login-schedule-page', 'login-schedule-edit',

            // Keamanan
            'activity-log-page',
            'ip-blacklist-page', 'ip-blacklist-create', 'ip-blacklist-edit', 'ip-blacklist-toggle', 'ip-blacklist-delete',

            // Katalog
            'category-page', 'category-create', 'category-edit', 'category-delete',
            'product-page', 'product-create', 'product-edit', 'product-delete',
            'brand-page', 'brand-create', 'brand-edit', 'brand-delete',
            'pc-builder-category-page', 'pc-builder-category-create', 'pc-builder-category-edit', 'pc-builder-category-delete',
            'pc-option-page', 'pc-option-create', 'pc-option-edit', 'pc-option-delete',
            'pc-package-page', 'pc-package-create', 'pc-package-edit', 'pc-package-delete',
            'pc-compatibility-page', 'pc-compatibility-create', 'pc-compatibility-edit', 'pc-compatibility-delete',
            'discount-page', 'discount-create', 'discount-edit', 'discount-delete',

            // Ulasan
            'review-page', 'review-approve', 'review-delete',

            // Halaman depan
            'landingpage-header-page', 'landingpage-header-edit',
            'landingpage-partner-brand-page', 'landingpage-partner-brand-create', 'landingpage-partner-brand-edit', 'landingpage-partner-brand-delete',
            'landingpage-gaming-pc-page', 'landingpage-gaming-pc-edit',
            'landingpage-searching-category-page', 'landingpage-searching-category-edit',
            'landingpage-featured-section-page', 'landingpage-featured-section-edit',
            'landingpage-why-choose-us-page', 'landingpage-why-choose-us-edit',
            'landingpage-testimonial-page', 'landingpage-testimonial-edit',
            'landingpage-footer-page', 'landingpage-footer-edit',
            'landingpage-contact-page', 'landingpage-contact-edit',
            'landingpage-help-support-page', 'landingpage-help-support-edit',
            'landingpage-pc-builder-page', 'landingpage-pc-builder-edit',
            'landingpage-event-page', 'landingpage-event-create', 'landingpage-event-edit', 'landingpage-event-delete',
            'landingpage-portfolio-page', 'landingpage-portfolio-edit',
            'landingpage-legal-page', 'landingpage-legal-edit',
            'page-builder-page',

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
            'point-reward-page',

            // Layanan Pelanggan & Chat
            'chat-page', 'chat-manage', 'chat-delete', 'chat-restore', 'chat-block', 'chat-force-delete',

            // Laporan
            'laporan-page',
            'laporan-orders', 'laporan-products', 'laporan-vouchers', 'laporan-points',
            'laporan-sales', 'laporan-stock', 'laporan-applications', 'laporan-reviews',
            'laporan-keuangan-diskon', 'laporan-keuangan-midtrans', 'laporan-keuangan-shipper',
            'laporan-keuangan-fee-toko', 'laporan-keuangan-affiliate', 'laporan-keuangan-clipper',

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
            'landingpage-header-page', 'landingpage-header-edit',
            'landingpage-partner-brand-page', 'landingpage-partner-brand-create', 'landingpage-partner-brand-edit', 'landingpage-partner-brand-delete',
            'landingpage-gaming-pc-page', 'landingpage-gaming-pc-edit',
            'landingpage-searching-category-page', 'landingpage-searching-category-edit',
            'landingpage-featured-section-page', 'landingpage-featured-section-edit',
            'landingpage-why-choose-us-page', 'landingpage-why-choose-us-edit',
            'landingpage-testimonial-page', 'landingpage-testimonial-edit',
            'landingpage-footer-page', 'landingpage-footer-edit',
            'landingpage-contact-page', 'landingpage-contact-edit',
            'landingpage-help-support-page', 'landingpage-help-support-edit',
            'landingpage-pc-builder-page', 'landingpage-pc-builder-edit',
            'landingpage-event-page', 'landingpage-event-create', 'landingpage-event-edit', 'landingpage-event-delete',
            'landingpage-portfolio-page', 'landingpage-portfolio-edit',
            'landingpage-legal-page', 'landingpage-legal-edit',
            'page-builder-page',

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
            'point-reward-page',

            // Layanan Pelanggan & Chat
            'chat-page',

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
            'chat-page',
            'laporan-orders', 'laporan-sales',
        ];

        // ── User biasa — tidak perlu permission admin panel ────────────────────
        $uPermissions = [];

        // ── Finance — hanya lihat laporan keuangan ────────────────────────────
        $fPermissions = [
            'finance-dashboard',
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
