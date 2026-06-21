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

## Permission yang Dibutuhkan

| Aksi | Permission |
|------|-----------|
| Kelola user | `user-page`, `user-create`, `user-edit`, `user-delete` |
| Toggle user active | `user-toggle-active` |
| Kelola role | `role-page`, `role-create`, `role-edit`, `role-delete` |
| Kelola permission | `permission-page`, `permission-create`, `permission-edit`, `permission-delete` |
| Lihat activity log | `activity-log-page` |
| Kelola IP blacklist | `ip-blacklist-*` |
