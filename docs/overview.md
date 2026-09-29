# Overview — Jaya PC Jakarta E-Commerce

## Identitas

| Field | Value |
|-------|-------|
| Nama Bisnis | Jaya PC Jakarta |
| Jenis | E-Commerce komputer, komponen PC, dan PC rakitan |
| Target | Konsumen ritel + reseller di Indonesia |
| Bahasa UI | Indonesia |
| Timezone | Asia/Jakarta |
| Locale | id (Indonesia) |

---

## Tech Stack

| Layer | Teknologi | Versi |
|-------|-----------|-------|
| Language | PHP | 8.2+ |
| Framework | Laravel | 12.x |
| Auth | Laravel Fortify | 1.30+ |
| RBAC | Spatie Laravel Permission | 6.24+ |
| Frontend Framework | Vue 3 (Composition API, `<script setup>`) | 3.x |
| TypeScript | TypeScript | 5.2 |
| SPA Routing | Inertia.js | v2 |
| Build Tool | Vite | 7.x |
| CSS | Tailwind CSS | v4 |
| UI Components | Reka UI + shadcn-vue (New York v4) | - |
| Data Tables | TanStack Vue Table | - |
| Icons | Lucide Vue | - |
| Rich Text | Tiptap (blog editor) | - |
| Payment | Midtrans (midtrans/midtrans-php 2.6+) atau Faspay Xpress v4 (HTTP, tanpa SDK). Hanya satu aktif, lihat `payment_gateway` | - |
| Logistik | Shipper API v3 | - |
| Excel Export | Maatwebsite/Excel 3.1 | - |
| PDF | barryvdh/laravel-dompdf 3.1 | - |
| Testing | PestPHP 4.2 | - |
| Linter PHP | Laravel Pint | - |
| Image Processing | Intervention Image Laravel 1.5 | - |
| Route Helper (JS) | Ziggy 2.6 | - |

---

## Struktur Aplikasi

```
Frontend publik (/)
├── Halaman utama (landing page CMS)
├── Toko produk (/shop, /product/:id)
├── Keranjang + Checkout
├── PC Builder publik
├── Blog
├── Karir (jobs)
├── Tracking order
└── Event promo

Auth (/login, /register, dll — Fortify)

Dashboard Admin (/dashboard)
├── Master data (produk, kategori, brand)
├── Transaksi (order, voucher)
├── Laporan
├── CMS Landing Page
├── Blog
├── Karir
├── Affiliate & Clipper
├── Akses (user, role, permission, IP blacklist)
└── Setelan (profil toko, shipping, payment, dll)

Dashboard Affiliate (/affiliate-dashboard)
├── Dashboard komisi
├── Penarikan
├── Clipper submission
└── Profil + bank account
```

---

## Entry Points

| File | Fungsi |
|------|--------|
| `routes/web.php` | Semua route web |
| `routes/settings.php` | Route settings user (profil, password, 2FA) |
| `resources/js/app.ts` | Entry point Vue + Inertia |
| `resources/js/pages/` | Semua halaman Vue (struktur mirror dari route) |
| `bootstrap/app.php` | Registrasi middleware (termasuk exclude CSRF untuk webhook Midtrans, Faspay, Shipper) |

---

## Authentication

Dihandle oleh **Laravel Fortify** + custom middleware:

| Middleware | File | Fungsi |
|-----------|------|--------|
| `auth` | Laravel built-in | Wajib login |
| `active` | `app/Http/Middleware/EnsureUserIsActive.php` | Wajib `is_active = true` |
| `ip.blacklist` | `app/Http/Middleware/CheckIpBlacklist.php` | Blokir IP terlarang |
| `verified` | Laravel built-in | Wajib verifikasi email |
| `role:superadmin\|admin` | Spatie | Cek role |
| `can:permission-name` | Spatie | Cek permission spesifik |

---

## Environment Variables Utama

Hanya konfigurasi **infrastruktur** yang ada di `.env`. Setting bisnis runtime ada di `store_settings` (lihat `docs/settings.md`).

```env
APP_NAME=
APP_URL=
APP_KEY=

DB_CONNECTION=mysql
DB_HOST=
DB_DATABASE=

MAIL_MAILER=smtp
MAIL_HOST=
MAIL_PORT=
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_FROM_ADDRESS=
MAIL_FROM_NAME=

VITE_APP_URL=
```

---

## Database

MySQL (production), SQLite support (dev/test). Primary key: **ULID** untuk semua tabel custom.

Untuk schema detail lihat [`docs/database.md`](database.md).
