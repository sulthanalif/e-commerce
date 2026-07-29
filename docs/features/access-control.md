# Fitur: Access Control

## Deskripsi

Manajemen user, role, permission (via Spatie Laravel Permission), audit log aktivitas, dan IP blacklist.

---

## Files

| Komponen | Path |
|----------|------|
| Controller | `app/Http/Controllers/UserController.php` |
| Controller | `app/Http/Controllers/RoleController.php` |
| Controller | `app/Http/Controllers/PermissionController.php` |
| Controller | `app/Http/Controllers/ActivityLogController.php` |
| Controller | `app/Http/Controllers/IpBlacklistController.php` |
| Service | `app/Services/UserService.php` |
| Service | `app/Services/PermissionService.php` |
| Service | `app/Services/RoleService.php` |
| Model | `app/Models/User.php` |
| Model | `app/Models/ActivityLog.php` |
| Model | `app/Models/IpBlacklist.php` |
| Vue (admin) | `resources/js/pages/access/` |
| Middleware | `app/Http/Middleware/EnsureUserIsActive.php` |
| Middleware | `app/Http/Middleware/CheckIpBlacklist.php` |
| Middleware | `app/Http/Middleware/EnsureWithinLoginSchedule.php` |
| Seeder | `database/seeders/RolePermissionSeeder.php` |
| Seeder | `database/seeders/AffiliatePermissionSeeder.php` |

---

## User Management

- **`is_active`** — akun nonaktif tidak bisa login (middleware `active`)
- Toggle aktif/nonaktif: `PATCH /users/{user}/toggle-active` [can:user-toggle-active]
- User bisa punya banyak role (Spatie many-to-many)

---

## Role & Permission

- 5 role utama: `superadmin`, `admin`, `sales`, `user`, `affiliate`
- Permission didefinisikan di seeder dan bisa dikelola via admin panel
- Untuk daftar lengkap permission lihat [`docs/permissions.md`](../permissions.md)

---

## Activity Log

Direkam via `ActivityLog::record()`:

```php
ActivityLog::record(
    module: 'affiliate',
    action: 'approve',
    description: 'Affiliate xyz disetujui oleh admin',
    subjectType: Affiliate::class,
    subjectId: $id
);
```

- Setiap aksi penting di sistem harus dilog
- Bisa difilter di admin panel `/activity-logs` [can:activity-log-page]

**Model:**
```
ActivityLog
├── module (affiliate, clipper, order, dll)
├── action (create, update, approve, dll)
├── description
├── subject_type (model class name)
├── subject_id (ULID)
└── user_id → User (siapa yang melakukan)
```

---

## IP Blacklist

- Middleware `ip.blacklist` dijalankan di setiap request
- IP yang ada di blacklist aktif akan di-abort 403
- Toggle aktif/nonaktif: `PATCH /ip-blacklists/{id}/toggle-active`
- CRUD: `ip-blacklists.*`

---

## Jadwal Login

Membatasi jam & hari akun staff boleh masuk. Diatur super admin di
**Manajemen Akses → Jadwal Login** (`login-schedule.index`).

Satu jendela waktu global, bukan aturan per role. Tersimpan sebagai satu baris JSON di
`store_settings` dengan key `login_schedule` — tidak ada tabel sendiri.

| Komponen | Path |
|----------|------|
| Service | `app/Services/LoginScheduleService.php` |
| Controller | `app/Http/Controllers/LoginScheduleController.php` |
| Request | `app/Http/Requests/LoginScheduleRequest.php` |
| Langkah pipeline login | `app/Actions/Fortify/RejectLoginOutsideSchedule.php` |
| Middleware | `app/Http/Middleware/EnsureWithinLoginSchedule.php` (alias `login.schedule`) |
| Vue (admin) | `resources/js/pages/access/LoginSchedule.vue` |
| Vue (banner) | `resources/js/components/LoginScheduleBanner.vue` |

### Siapa yang kena

```
(anggota role terpilih − excluded_user_ids) + included_user_ids
```

- `is_active` false → seluruh aturan diabaikan, konfigurasinya tetap tersimpan.
- **Super admin selalu dikecualikan** supaya tidak bisa mengunci dirinya sendiri. Role
  `superadmin`, `user`, dan `affiliate` tidak muncul sebagai pilihan
  (`LoginScheduleService::UNSCHEDULABLE_ROLES`).
- `excluded_user_ids` disimpan datar, bukan per role. UI mengelompokkannya di bawah tiap
  role, tapi user yang dikecualikan tetap dikecualikan lepas dari role mana pun.

### Dua titik penegakan

1. **Saat login** — `RejectLoginOutsideSchedule` disisipkan ke pipeline login Fortify lewat
   `Fortify::authenticateThrough()` di `FortifyServiceProvider::configureLoginPipeline()`,
   diletakkan **setelah** `AttemptToAuthenticate` supaya pesan penolakan tidak membocorkan
   keberadaan akun. Errornya di key `email`, jadi langsung tampil di drawer login.
2. **Saat request** — middleware `login.schedule` menendang sesi yang masih terbuka setelah
   jam tutup. Ditempel di grup `['auth', 'active', 'login.schedule']` di `routes/web.php`.
   Titik ini juga yang menangkap user 2FA, karena login 2FA tidak lewat pipeline di atas.

Banner hitung-mundur muncul `LoginScheduleService::WARN_MINUTES` (10) menit sebelum tutup.
Waktu tutupnya dikirim sekali lewat shared prop `loginSchedule` di `HandleInertiaRequests`;
banner menghitung sendiri di klien, tanpa polling, lalu memanggil `POST /logout` saat nol.

### Batasan

- Jendela yang melewati tengah malam (mis. 22:00–06:00) ditolak validasi `after:start_time`.
- Zona waktu ikut `config('app.timezone')` = `Asia/Jakarta`. Tidak ada zona waktu per user.
- `config()` di-cache `rememberForever` dan dibersihkan di `save()`. Mengubah baris
  `store_settings` langsung dari database tidak akan terbaca sampai cache dihapus.

---

## Permission yang Dibutuhkan

| Aksi | Permission |
|------|-----------|
| Kelola user | `user-page`, `user-create`, `user-edit`, `user-delete` |
| Toggle user active | `user-toggle-active` |
| Kelola role | `role-page`, `role-create`, `role-edit`, `role-delete` |
| Kelola permission | `permission-page`, `permission-create`, `permission-edit`, `permission-delete` |
| Lihat activity log | `activity-log-page` |
| Kelola IP blacklist | `ip-blacklist-*` |
| Lihat jadwal login | `login-schedule-page` (hanya superadmin) |
| Ubah jadwal login | `login-schedule-edit` (hanya superadmin) |
