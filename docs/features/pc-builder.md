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
    ├── component_slot (cpu, gpu, ram, ssd, mobo, psu, case, cooling)
    ├── product_sku_id → ProductSku
    └── quantity
```

Slot komponen didefinisikan di dua tempat yang harus selaras:
`PcPackage::SLOT_CATEGORIES` (PHP) dan `resources/js/composables/usePcSlots.ts` (frontend).

### Slot multi & jumlah

Satu slot boleh berisi **beberapa komponen berbeda**, masing-masing dengan
`quantity` sendiri — mis. Storage = SSD 1TB ×1 + HDD 2TB ×2, atau RAM 16GB ×2.

| Konstanta | Isi | Arti |
|-----------|-----|------|
| `PcPackage::MULTI_SLOTS` | `ram`, `ssd` | Slot yang boleh punya lebih dari satu baris |
| `PcPackage::REQUIRED_SLOTS` | `cpu`, `ram`, `ssd` | Slot wajib — **hanya untuk build pelanggan** (lihat di bawah) |

Padanan frontend: flag `multi` dan `required` di `SLOTS` (`usePcSlots.ts`).

**Qty tersedia di semua slot, bukan cuma slot multi.** `multi` mengatur boleh-tidaknya
satu slot punya beberapa *baris komponen berbeda*; stepper qty muncul untuk komponen
apa pun begitu dipilih (mis. 1 CPU + 2 GPU). Di `ComponentSlotPicker.vue` ini
prop `show-qty` — kalau tidak diisi, defaultnya ikut `slot.multi`. Form paket admin
mengirim `show-qty`; builder pelanggan belum.

### Slot wajib: pelanggan ya, paket admin tidak

`validateRequiredSlots()` hanya dipanggil dari `PcCustomBuildController` — build yang
dirakit pelanggan tetap harus punya CPU, RAM, dan Storage supaya berfungsi.

Form paket admin (`master/pc-packages/Form.vue`) **tidak punya slot wajib** sama sekali:
admin perlu bisa bikin paket upgrade yang isinya cuma GPU, atau bundel RAM saja. Form
memakai `FORM_SLOTS` (salinan `SLOTS` dengan `required: false`) supaya tanda `*` tidak
muncul, dan controller-nya cuma memvalidasi `items` `required|array|min:1` — paket harus
berisi minimal satu komponen, bebas slot apa.

Karena itu `PcPackageService::formatForBuilder()` mengembalikan
`components` sebagai `Record<slot, Component[]>` (list, bukan satu komponen),
dan `total_price` menjumlahkan `price × qty`.

Berlaku di tiga tempat: form paket admin, "Rakit Sendiri" (`/pc-builder`),
dan kustomisasi build Portfolio (`/portfolio/{package}` — pengunjung juga bisa
menambah sendiri baris RAM/Storage di luar bawaan paket).

### Tier "Paling Laku"

`PcPackageService::soldByBudgetTier()` menghitung unit komponen terjual per
`budget_tier` dari order berstatus paid/processing/shipping/completed. Tier
dengan angka tertinggi diberi badge **Paling Laku** di Step 1 `/pc-builder` dan
digeser ke urutan pertama.

Ini heuristik: order tidak menyimpan referensi ke PC Package, jadi yang dihitung
adalah SKU terjual yang kebetulan jadi bagian paket di tier tersebut. Selama
belum ada order tercatat, tidak ada tier yang diberi badge.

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
