# AGENT.md — Jaya PC Jakarta E-Commerce

Panduan agent AI untuk proyek ini. Baca sebelum menulis kode apapun.

---

## Identitas Proyek

**Nama:** Jaya PC Jakarta — E-Commerce komputer & PC rakitan
**Bahasa:** Indonesia (UI, pesan error, komentar), English (kode, nama variabel)
**Tujuan:** Platform jual-beli online untuk produk PC, dengan sistem affiliate, clipper, blog, dan karir.

---

## Stack

| Layer | Teknologi |
|-------|-----------|
| Backend | Laravel 12, PHP 8.2+ |
| Auth | Laravel Fortify (login, register, 2FA, email verification) |
| RBAC | Spatie Laravel Permission v6 |
| Frontend | Vue 3 (`<script setup>` + TypeScript 5.2) |
| Routing | Inertia.js v2 (SPA tanpa full page reload) |
| Styling | Tailwind CSS v4 |
| Komponen UI | Reka UI + shadcn-vue (New York v4) |
| Payment | Midtrans |
| Logistik | Shipper API v3 |
| Excel | Maatwebsite/Excel 3.1 + PHPSpreadsheet |
| PDF | barryvdh/laravel-dompdf 3.1 |
| Timezone | Asia/Jakarta |
| Locale | id (Indonesia) |

---

## Primary Key — WAJIB ULID

**SEMUA tabel custom menggunakan ULID**, bukan auto-increment integer.

```php
// BENAR
$table->ulid('id')->primary();

// SALAH — JANGAN
$table->id();
$table->bigIncrements('id');
```

Model harus pakai trait: `use Illuminate\Database\Eloquent\Concerns\HasUlids;`

Pengecualian: tabel Spatie Permission (`roles`, `permissions`, `model_has_*`, `role_has_*`) menggunakan bigInteger karena tidak bisa diubah.

---

## Roles

| Role | Akses |
|------|-------|
| `superadmin` | Semua akses penuh |
| `admin` | Panel admin terbatas (tanpa setting, tanpa delete sensitif) |
| `sales` | Hanya halaman order |
| `user` | Frontend saja |
| `affiliate` | Dashboard affiliate + clipper |

---

## Konvensi WAJIB

### Service Layer
- Controller harus tipis — hanya validasi, panggil service, return response
- Logic bisnis ada di `app/Services/NamaService.php`

### Form Request
- Semua validasi input pakai dedicated `FormRequest` class di `app/Http/Requests/`
- Jangan validasi langsung di controller

### Settings Runtime
```php
// BENAR
StoreSetting::get('kunci_setting');
StoreSetting::set('kunci_setting', $value);

// SALAH — JANGAN hardcode di config/env untuk settings runtime
config('services.api_key');
```

### Pagination
```php
// SELALU pakai .through() untuk transform data
$result->through(fn($item) => [
    'id'   => $item->id,
    'name' => $item->name,
]);
```

### Audit Trail
```php
ActivityLog::record('modul', 'aksi', 'deskripsi', SubjectModel::class, $id);
```

### Flash Messages (Inertia)
```php
return back()->with('success', 'Berhasil disimpan.');
return back()->with('error', 'Terjadi kesalahan.');
```

### Inertia Render
```php
// PHP: Inertia::render('folder/NamaPage', [...])
// Maps to: resources/js/pages/folder/NamaPage.vue
```

---

## Pola yang DILARANG

- Jangan pakai `config()` untuk settings runtime → pakai `StoreSetting::get()`
- Jangan buat migration tanpa ULID primary key di tabel custom
- Jangan hardcode string status enum → definisikan di model atau konstanta
- Jangan buat `authorize(): bool { return true; }` di FormRequest — middleware sudah handle auth
- Jangan tambahkan API key ke `.env` untuk settings yang bisa diubah admin → masuk ke `store_settings`
- Jangan tambahkan logic bisnis di controller

---

## Di Mana Mencari Kode

| Komponen | Path |
|----------|------|
| Controller | `app/Http/Controllers/` |
| Controller (settings) | `app/Http/Controllers/Settings/` |
| Controller (affiliate/clipper) | `app/Http/Controllers/Affiliate/` |
| Controller (blog) | `app/Http/Controllers/Blog/` |
| Controller (karir) | `app/Http/Controllers/Careers/` |
| Controller (landing page CMS) | `app/Http/Controllers/Landingpage/` |
| Controller (frontend publik) | `app/Http/Controllers/Frontend/` |
| Service | `app/Services/` |
| Model | `app/Models/` |
| Form Request | `app/Http/Requests/` |
| Vue Pages | `resources/js/pages/` |
| Vue Composables | `resources/js/composables/` |
| Vue Components | `resources/js/components/` |
| Vue Layouts | `resources/js/layouts/` |
| Routes (web) | `routes/web.php` |
| Routes (auth) | `routes/settings.php` |
| Migrations | `database/migrations/` |
| Seeders | `database/seeders/` |

---

## Mode Agent — PONYTAIL FULL

**Selalu gunakan Ponytail full mode.** Jalankan `/ponytail` di awal sesi jika belum aktif.

Ladder yang harus dijalankan sebelum menulis kode baru:
1. YAGNI — apakah fitur ini perlu ada sekarang?
2. Stdlib — apakah PHP/Laravel sudah punya fungsi ini?
3. Native — apakah platform (DB, CSS, browser) bisa handle ini?
4. Dependency yang sudah ada — cek `composer.json` dan `package.json` terlebih dahulu
5. One-liner — bisa diselesaikan satu baris?
6. Minimum code yang works

### Skill yang Tersedia

| Skill | Kapan Digunakan |
|-------|-----------------|
| `/ponytail-audit` | Audit seluruh codebase untuk over-engineering |
| `/ponytail-review` | Review diff/PR sebelum commit |
| `/ponytail-debt` | Lacak hutang teknis (deliberate shortcuts) |
| `/code-review` | Review correctness & bug |
| `/verify` | Verifikasi fitur berjalan sesuai ekspektasi |

---

## Skill WAJIB — Semua Agent

Berlaku untuk **semua agent** (Claude Code, Antigravity, Gemini CLI, Codex, Cursor, dan lainnya). Skill proyek ini tersimpan di repo, di **`.agents/skills/<nama>/SKILL.md`**. Folder skill tiap tool hanya symlink ke folder yang sama:

| Tool | Folder skill | Sumber |
|------|-------------|--------|
| Claude Code | `.claude/skills/` | symlink → `.agents/skills/` |
| Antigravity | `.agents/skills/` | langsung (dibaca otomatis) |
| Gemini CLI | `.gemini/skills/` | symlink → `.agents/skills/` |
| Codex & tool lain yang membaca `.agents/skills/` | `.agents/skills/` | langsung |

**Aturan:** sebelum mengerjakan tugas yang cocok dengan pemicu di bawah, **baca `SKILL.md` skill itu lebih dulu dan ikuti isinya**. Kalau tool-mu tidak punya fitur skill, buka file-nya langsung dengan tool baca file. Jangan mengandalkan ingatan soal isi skill.

| Pemicu tugas | Skill yang wajib dibaca |
|---|---|
| Kerja UI, tampilan, komponen, warna, layout | `antislop` (core, selalu dulu) lalu `antislop-ui`. Arah desain dari `DESIGN.md`. Mode: **DURING** (aturan diterapkan saat bekerja, tidak perlu ditanyakan lagi) |
| Menulis atau mengubah teks UI, headline, CTA, pesan error | `antislop` + `antislop-copywriting` |
| Kontras, keyboard, fokus, state UI | `antislop` + `antislop-human` (ada `contrast-check.py`) |
| Layout HP / responsif | `antislop` + `antislop-layoutmobile` |
| Menulis atau merapikan komentar kode | `antislop-code` |
| Semua kerja kode | `ponytail` (mode FULL, lihat bagian Mode Agent di atas) |
| Review over-engineering / audit repo / daftar utang ponytail | `ponytail-review` / `ponytail-audit` / `ponytail-debt` |
| Redesign atau polish antarmuka yang sudah ada | `impeccable`, `redesign-skill` |
| Halaman marketing / landing page baru | `taste-skill`, `soft-skill` |
| Butuh referensi gaya, palet, pasangan font, pola UX | `ui-ux-pro-max` |
| Prototipe HTML, slide, animasi | `huashu-design` |
| Test alur transaksi checkout sampai Shipper | `test-transaksi-ecommerce` |

**Update skill:** skill disalin dari instalasi Claude Code. Setelah skill di-update di sana (misalnya `claude plugin update antislop@anti-slop`), jalankan `bash scripts/sync-agent-skills.sh` lalu commit. Jangan mengedit file di `.agents/skills/` langsung, karena akan tertimpa saat sync. Pengecualian: `test-transaksi-ecommerce` milik repo ini dan diedit langsung di sana.

---

## Dokumentasi Teknis

Referensi lengkap ada di folder `docs/`:

- [`docs/overview.md`](docs/overview.md) — Stack, environment, entry points
- [`docs/database.md`](docs/database.md) — Schema semua tabel + relasi
- [`docs/routes.md`](docs/routes.md) — Inventaris semua route
- [`docs/permissions.md`](docs/permissions.md) — Matrix role & permission
- [`docs/architecture.md`](docs/architecture.md) — Pola kode & konvensi
- [`docs/settings.md`](docs/settings.md) — Semua key StoreSetting
- [`docs/kilasan-update.md`](docs/kilasan-update.md) — Standar & format pembuatan PDF "Kilasan Update"
- [`docs/features/`](docs/features/) — Dokumentasi per fitur:
  - affiliate.md, clipper.md, catalog.md, checkout-orders.md
  - shipping.md, discounts-vouchers.md, blog.md, careers.md
  - landing-page.md, reports.md, pc-builder.md, access-control.md
  - settings-admin.md, ai-chat.md, auth.md, notifications.md, page-builder.md, chat.md
