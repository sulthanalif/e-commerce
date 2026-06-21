# Fitur: Autentikasi (Auth)

## Deskripsi

Autentikasi dihandle oleh **Laravel Fortify** dengan fitur: login, register, logout, reset password, email verification, dan Two-Factor Authentication (2FA).

---

## Files

| Komponen | Path |
|----------|------|
| Route auth | `routes/settings.php` (Fortify routes) |
| Controller (password) | `app/Http/Controllers/Settings/PasswordController.php` |
| Controller (profile) | `app/Http/Controllers/Settings/ProfileController.php` |
| Controller (2FA) | `app/Http/Controllers/Settings/TwoFactorAuthenticationController.php` |
| Vue (settings user) | `resources/js/pages/settings/` |
| Vue (auth pages) | `resources/js/pages/auth/` |
| Fortify config | `config/fortify.php` |
| Fortify service provider | `app/Providers/FortifyServiceProvider.php` |

---

## Fitur Fortify

| Fitur | Deskripsi |
|-------|-----------|
| Login | Email + password |
| Register | Nama, email, password (dengan verifikasi email) |
| Logout | Session invalidation |
| Reset Password | Via link ke email |
| Email Verification | Link verifikasi dikirim saat register |
| 2FA | Time-based OTP (TOTP via authenticator app) |

---

## Middleware Auth

| Middleware | Fungsi |
|-----------|--------|
| `auth` | Wajib login |
| `active` | Wajib `is_active = true` pada user |
| `verified` | Wajib verifikasi email (untuk aksi sensitif) |

---

## User Model

```
User
├── name, email, password
├── email_verified_at
├── is_active (bool — diset admin, false = tidak bisa login)
├── two_factor_secret, two_factor_recovery_codes
└── roles (BelongsToMany via Spatie)
```

---

## Settings User (Route `settings.php`)

Halaman yang diakses user untuk kelola akun sendiri:
- Profil (`/settings/profile`)
- Password (`/settings/password`)
- Two-Factor Auth (`/settings/two-factor-authentication`)

**Berbeda dengan** `/account` (AccountController) yang untuk kelola profil belanja (alamat, dll).

---

## Alur Register Affiliate

```
User register biasa → role: user
→ Akses /affiliate (landing page publik)
→ Klik "Daftar Jadi Affiliate"
→ /affiliate/daftar → AffiliateController@registerForm
→ Isi form affiliate (nama, bio, NIK, bank account)
→ POST → buat record Affiliate (status: pending)
→ Admin approve → role user tetap 'user' tapi kini punya Affiliate record aktif
→ Lihat: user affiliate teridentifikasi via hasMany Affiliate
```

Affiliate bisa akses `/affiliate-dashboard/` karena route mengecek `role:affiliate|superadmin|admin|sales`. Role `affiliate` diberikan via seeder atau manual dari admin.
