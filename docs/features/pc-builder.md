# Fitur: PC Builder

## Deskripsi

Dua komponen: **PC Package** (preset rakitan admin) dan **Compatibility Rules** (aturan kompatibilitas antar komponen).

---

## Files

| Komponen | Path |
|----------|------|
| Controller (admin) | `app/Http/Controllers/Master/PcPackageController.php` |
| Controller (admin) | `app/Http/Controllers/Master/PcCompatibilityController.php` |
| Service | `app/Services/PcPackageService.php` |
| Model | `app/Models/PcPackage.php` |
| Model | `app/Models/PcPackageItem.php` |
| Model | `app/Models/PcCompatibilityRule.php` |
| Vue (admin) | `resources/js/pages/master/pc-packages/` |
| Vue (admin) | `resources/js/pages/master/pc-compatibility/` |
| Vue (publik) | (dirender via frontend pages) |

---

## PC Package

Template preset PC rakitan yang dibuat admin:

```
PcPackage
├── name, description
├── thumbnail
├── is_active
└── PcPackageItem (hasMany)
    ├── component_type (cpu, gpu, ram, storage, motherboard, dll)
    ├── product_sku_id → ProductSku
    └── quantity
```

Slot komponen didefinisikan di dua tempat yang harus selaras:
`PcPackage::SLOT_CATEGORIES` (PHP) dan `resources/js/composables/usePcSlots.ts` (frontend).

**Halaman publik:** `/pc-builder` → `PcPackageController@builderIndex`

PC Package juga dipakai ulang oleh halaman **Portfolio** (`/portfolio`) — admin memilih
paket mana yang dipamerkan, lalu pengunjung bisa mengganti komponennya di
`/portfolio/{package}`. Lihat [landing-page.md](landing-page.md#portfolio).

Konten hero, "Cara Kerja", dan FAQ di halaman ini dikelola terpisah lewat `PcBuilderSection` — lihat [landing-page.md](landing-page.md#pc-builder-section).

---

## Compatibility Rules

Aturan kompatibilitas antar komponen:

```
PcCompatibilityRule
├── component_type_a
├── product_sku_id_a → ProductSku
├── component_type_b
├── product_sku_id_b → ProductSku (nullable = semua SKU)
└── is_compatible: bool
└── notes
```

Dipakai builder frontend untuk cek apakah kombinasi komponen compatible.
Logic filternya ada di composable `resources/js/composables/usePcCompat.ts` —
dipakai bersama oleh `/pc-builder` dan halaman kustomisasi Portfolio.

---

## Route

| Route | Deskripsi |
|-------|-----------|
| `master.pc-packages.*` | CRUD PC Package (admin) |
| `master.pc-compatibility.*` | CRUD Compatibility Rule (admin) |
| `pc-builder` | Halaman publik PC Builder |
