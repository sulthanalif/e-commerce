# Permissions — Matrix Role & Permission

## Roles

| Role | Deskripsi |
|------|-----------|
| `superadmin` | Akses penuh semua fitur |
| `admin` | Panel admin terbatas (tanpa delete sensitif, tanpa setting sistem) |
| `sales` | Dashboard sales terpisah (`/sales-dashboard`), hanya bisa lihat order (read-only, tanpa aksi apapun) |
| `user` | Frontend saja (dashboard basic) |
| `affiliate` | Dashboard affiliate, komisi, penarikan, clipper |

---

## Matrix Permission

| Permission | superadmin | admin | sales | user | affiliate |
|-----------|:---:|:---:|:---:|:---:|:---:|
| **Umum** |
| `dashboard` | ✓ | ✓ | ✓ | ✓ | — |
| **Chat** |
| `chat-page` | ✓ | ✓ | ✓ | — | — |
| `chat-manage` (lihat tab Spam & Terhapus) | ✓ | — | — | — | — |
| `chat-delete` (hapus chat ke tempat sampah) | ✓ | — | — | — | — |
| `chat-restore` (pulihkan, batalkan spam) | ✓ | — | — | — | — |
| `chat-block` (blokir pengguna chat 24 jam) | ✓ | — | — | — | — |
| `chat-force-delete` (hapus permanen dari db) | ✓ | — | — | — | — |
| **User Management** |
| `user-page` | ✓ | ✓ | — | — | — |
| `user-create` | ✓ | ✓ | — | — | — |
| `user-edit` | ✓ | ✓ | — | — | — |
| `user-delete` | ✓ | — | — | — | — |
| `user-toggle-active` | ✓ | — | — | — | — |
| **Role & Permission** |
| `role-page` | ✓ | — | — | — | — |
| `role-create` | ✓ | — | — | — | — |
| `role-edit` | ✓ | — | — | — | — |
| `role-delete` | ✓ | — | — | — | — |
| `permission-page` | ✓ | — | — | — | — |
| `permission-create` | ✓ | — | — | — | — |
| `permission-edit` | ✓ | — | — | — | — |
| `permission-delete` | ✓ | — | — | — | — |
| **Setelan** |
| `appearance-edit` | ✓ | — | — | — | — |
| `setting-store` | ✓ | — | — | — | — |
| `setting-shipping` | ✓ | — | — | — | — |
| `setting-payment` | ✓ | — | — | — | — |
| `chat-ai-setting` | ✓ | — | — | — | — |
| `setting-notification` (Notifikasi & Chat: Pusher, Web Push, saklar chat) | ✓ | — | — | — | — |
| **Produk & Kategori** |
| `category-page` | ✓ | — | — | — | — |
| `category-create` | ✓ | — | — | — | — |
| `category-edit` | ✓ | — | — | — | — |
| `category-delete` | ✓ | — | — | — | — |
| `product-page` | ✓ | — | — | — | — |
| `product-create` | ✓ | — | — | — | — |
| `product-edit` | ✓ | — | — | — | — |
| `product-delete` | ✓ | — | — | — | — |
| `brand-page` | ✓ | — | — | — | — |
| `brand-create` | ✓ | — | — | — | — |
| `brand-edit` | ✓ | — | — | — | — |
| `brand-delete` | ✓ | — | — | — | — |
| `pc-builder-category-page` | ✓ | — | — | — | — |
| `pc-builder-category-create` | ✓ | — | — | — | — |
| `pc-builder-category-edit` | ✓ | — | — | — | — |
| `pc-builder-category-delete` | ✓ | — | — | — | — |
| `pc-option-page` | ✓ | — | — | — | — |
| `pc-option-create` | ✓ | — | — | — | — |
| `pc-option-edit` | ✓ | — | — | — | — |
| `pc-option-delete` | ✓ | — | — | — | — |
| `pc-package-page` | ✓ | — | — | — | — |
| `pc-package-create` | ✓ | — | — | — | — |
| `pc-package-edit` | ✓ | — | — | — | — |
| `pc-package-delete` | ✓ | — | — | — | — |
| `pc-compatibility-page` | ✓ | — | — | — | — |
| `pc-compatibility-create` | ✓ | — | — | — | — |
| `pc-compatibility-edit` | ✓ | — | — | — | — |
| `pc-compatibility-delete` | ✓ | — | — | — | — |
| `discount-page` | ✓ | — | — | — | — |
| `discount-create` | ✓ | — | — | — | — |
| `discount-edit` | ✓ | — | — | — | — |
| `discount-delete` | ✓ | — | — | — | — |
| **Review** |
| `review-page` | ✓ | ✓ | — | — | — |
| `review-approve` | ✓ | ✓ | — | — | — |
| `review-delete` | ✓ | ✓ | — | — | — |
| **Order** |
| `order-page` | ✓ | — | ✓ | — | — |
| `order-create` | ✓ | — | — | — | — |
| `order-update-status` | ✓ | — | — | — | — |
| `order-update-shipping` | ✓ | — | — | — | — |
| `order-shipper` | ✓ | — | — | — | — |
| `order-export` | ✓ | — | — | — | — |
| **Voucher** |
| `voucher-page` | ✓ | — | — | — | — |
| `voucher-create` | ✓ | — | — | — | — |
| `voucher-edit` | ✓ | — | — | — | — |
| `voucher-delete` | ✓ | — | — | — | — |
| **Laporan** |
| `laporan-page` | ✓ | — | — | — | — |
| `laporan-orders` | ✓ | ✓ | — | — | — |
| `laporan-products` | ✓ | ✓ | — | — | — |
| `laporan-vouchers` | ✓ | ✓ | — | — | — |
| `laporan-points` | ✓ | ✓ | — | — | — |
| `point-reward-page` | ✓ | ✓ | — | — | — |
| `laporan-sales` | ✓ | ✓ | — | — | — |
| `laporan-stock` | ✓ | ✓ | — | — | — |
| `laporan-applications` | ✓ | ✓ | — | — | — |
| `laporan-reviews` | ✓ | ✓ | — | — | — |
| **Landing Page** — satu pasang `-page`/`-edit` per seksi, tidak ada permission payung |
| `landingpage-header-page` / `-edit` | ✓ | ✓ | — | — | — |
| `landingpage-partner-brand-page` / `-create` / `-edit` / `-delete` | ✓ | ✓ | — | — | — |
| `landingpage-gaming-pc-page` / `-edit` | ✓ | ✓ | — | — | — |
| `landingpage-searching-category-page` / `-edit` | ✓ | ✓ | — | — | — |
| `landingpage-featured-section-page` / `-edit` | ✓ | ✓ | — | — | — |
| `landingpage-why-choose-us-page` / `-edit` | ✓ | ✓ | — | — | — |
| `landingpage-testimonial-page` / `-edit` | ✓ | ✓ | — | — | — |
| `landingpage-footer-page` / `-edit` | ✓ | ✓ | — | — | — |
| `landingpage-help-support-page` / `-edit` | ✓ | ✓ | — | — | — |
| `landingpage-pc-builder-page` / `-edit` | ✓ | ✓ | — | — | — |
| `landingpage-event-page` / `-create` / `-edit` / `-delete` | ✓ | ✓ | — | — | — |
| `landingpage-portfolio-page` / `-edit` | ✓ | ✓ | — | — | — |
| `landingpage-legal-page` / `-edit` | ✓ | ✓ | — | — | — |
| **Clipper** |
| `clipper-page` | ✓ | ✓ | — | — | — |
| `clipper-approve` | ✓ | ✓ | — | — | — |
| **Blog** |
| `blog-page` | ✓ | ✓ | — | — | — |
| `blog-post-create` | ✓ | ✓ | — | — | — |
| `blog-post-edit` | ✓ | ✓ | — | — | — |
| `blog-post-delete` | ✓ | — | — | — | — |
| `blog-category-create` | ✓ | ✓ | — | — | — |
| `blog-category-edit` | ✓ | ✓ | — | — | — |
| `blog-category-delete` | ✓ | — | — | — | — |
| `blog-tag-create` | ✓ | ✓ | — | — | — |
| `blog-tag-edit` | ✓ | ✓ | — | — | — |
| `blog-tag-delete` | ✓ | — | — | — | — |
| **Security** |
| `activity-log-page` | ✓ | — | — | — | — |
| `ip-blacklist-page` | ✓ | — | — | — | — |
| `ip-blacklist-create` | ✓ | — | — | — | — |
| `ip-blacklist-edit` | ✓ | — | — | — | — |
| `ip-blacklist-toggle` | ✓ | — | — | — | — |
| `ip-blacklist-delete` | ✓ | — | — | — | — |
| `login-schedule-page` | ✓ | — | — | — | — |
| `login-schedule-edit` | ✓ | — | — | — | — |
| **Karir** |
| `job-category-page` | ✓ | — | — | — | — |
| `job-category-create` | ✓ | — | — | — | — |
| `job-category-edit` | ✓ | — | — | — | — |
| `job-category-delete` | ✓ | — | — | — | — |
| `job-posting-page` | ✓ | — | — | — | — |
| `job-posting-create` | ✓ | — | — | — | — |
| `job-posting-edit` | ✓ | — | — | — | — |
| `job-posting-delete` | ✓ | — | — | — | — |
| `job-application-page` | ✓ | — | — | — | — |
| `job-application-edit` | ✓ | — | — | — | — |
| `job-application-delete` | ✓ | — | — | — | — |
| `career-setting-page` | ✓ | ✓ | — | — | — |
| `career-setting-edit` | ✓ | — | — | — | — |
| **Affiliate (admin)** |
| `affiliate-page` | ✓ | — | — | — | — |
| `affiliate-approve` | ✓ | — | — | — | — |
| `affiliate-commission-page` | ✓ | — | — | — | — |
| `affiliate-commission-approve` | ✓ | — | — | — | — |
| `affiliate-withdrawal-page` | ✓ | — | — | — | — |
| `affiliate-withdrawal-approve` | ✓ | — | — | — | — |
| `affiliate-setting` | ✓ | — | — | — | — |
| `affiliate-landing-page` | ✓ | — | — | — | — |
| **Affiliate (user)** |
| `affiliate-dashboard` | — | — | — | — | ✓ |
| `affiliate-commission` | — | — | — | — | ✓ |
| `affiliate-withdrawal` | — | — | — | — | ✓ |
| `affiliate-page` | — | — | — | — | ✓ (untuk sidebar) |

---

## Catatan

- Permission di-seed oleh `RolePermissionSeeder` dan `AffiliatePermissionSeeder`
- Untuk menambah permission baru: tambahkan ke seeder, jalankan `php artisan db:seed --class=NamaSeeder`
- Route menggunakan `->middleware('can:permission-name')` untuk guard permission
- Sidebar Vue mengecek `$page.props.auth.user.permissions` atau via `usePage()` 
