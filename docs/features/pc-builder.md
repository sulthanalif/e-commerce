# Fitur: PC Builder

## Deskripsi

Tiga komponen: **Kategori Builder** (bentuk rakitan), **PC Package** (preset rakitan admin),
dan **Compatibility Rules** (aturan kompatibilitas antar komponen — di-scope per kategori builder).

---

## Files

| Komponen | Path |
|----------|------|
| Controller (admin) | `app/Http/Controllers/Master/PcBuilderCategoryController.php` |
| Controller (admin) | `app/Http/Controllers/Master/PcPackageController.php` |
| Controller (admin) | `app/Http/Controllers/Master/PcCompatibilityController.php` |
| Service | `app/Services/PcPackageService.php` |
| Model | `app/Models/PcBuilderCategory.php` |
| Model | `app/Models/PcPackage.php` |
| Model | `app/Models/PcPackageItem.php` |
| Vue (admin) | `resources/js/pages/master/PcBuilderCategory.vue` |
| Vue (admin) | `resources/js/pages/master/pc-packages/` |
| Vue (admin) | `resources/js/pages/master/pc-compatibility/` |
| Vue (publik) | (dirender via frontend pages) |

---

## Kategori Builder

Menu **Katalog → Kategori Builder**. CRUD sederhana (`name`, `description`, `is_active`)
dengan tiga isi bawaan: PC, PC Mini, PC AIO. Perannya dua:

1. **Mengelompokkan paket** — tiap paket admin wajib punya satu kategori builder.
2. **Menentukan aturan kompatibilitas yang berlaku** — lihat bagian berikutnya.

Kategori yang masih dipakai paket ditolak saat dihapus (kalau lolos, aturan
kompatibilitasnya ikut hilang lewat cascade).

Permission: `pc-builder-category-page/create/edit/delete`. Seperti menu lain, harus
terdaftar di tiga tempat: `RolePermissionSeeder`, whitelist `HandleInertiaRequests`,
dan entri `AppSidebar.vue`.

### Kompatibilitas di-scope per kategori builder

Satu produk anchor bisa punya daftar pasangan **berbeda** per bentuk rakitan — mobo yang
sama cocok dengan casing ATX di "PC" tapi casing SFF di "PC Mini". Karena itu form
Kompatibilitas PC mengunci pemilihan produk sampai kategori builder dipilih, dan
`syncPairs()` hanya menghapus/menulis ulang baris milik kategori itu saja.

Alurnya di form paket: ganti kategori builder → `router.reload({ only: ['products'] })`
mengambil ulang `productOptions()` dengan `builderCategoryId` baru, jadi filter
`enforce_compatibility` memakai aturan kategori yang sesuai. Isian form tidak hilang
karena `router.reload` sudah preserve state secara bawaan.

`PcPackageService::productOptions($slots, $builderCategoryId)` dengan `$builderCategoryId`
**null** mengembalikan gabungan aturan semua kategori — filternya jadi lebih longgar, tidak
pernah lebih ketat. Dipakai Portfolio, yang tidak meminta pengunjung memilih bentuk rakitan.

### Tab kategori di halaman publik

`/pc-builder` punya satu tab **Rekomendasi Otomatis**, lalu satu tab rakit per kategori
builder aktif. Label tab = `"Rakit {nama kategori}"` — jadi kategori PC, PC Mini, PC AIO
tampil sebagai **Rakit PC**, **Rakit PC Mini**, **Rakit PC AIO**, sama dengan judul panel
di dalamnya. Tidak ada label yang dihardcode: tambah kategori di admin langsung menambah
tab. Urutannya `orderBy('id')` — ULID urut waktu dibuat, jadi PC selalu pertama dan
kategori baru dari admin menempel di belakang.

Pindah tab memicu `router.reload({ only: ['products', 'slotDefs'] })` dengan
`builder_category_id` tab tersebut. **Rakitannya tidak direset** — pilihan di slot yang
sama-sama dimiliki kedua kategori tetap terbawa. Yang berganti: daftar pilihan, peringatan
kompatibilitas, dan sejak komponen bisa diatur per kategori, daftar slotnya sendiri. Baris
milik slot yang tidak ada di kategori tujuan dibuang — kalau dibiarkan ia tak terlihat tapi
ikut tersimpan. Build yang disimpan pelanggan mencatat `builder_category_id` tab tempat ia
dirakit.

### Kenapa productOptions() di-cache

Menyusun daftar komponen memakan ~7 detik dan ~2 MB JSON (2.500-an SKU dengan varian,
gambar, spesifikasi). Tanpa cache, tiap klik tab pengunjung menunggu selama itu lagi.
Hasilnya di-cache 10 menit per (slots × kategori builder), dan versinya di-bump lewat
`PcPackageService::flushProductOptionsCache()` saat aturan kompatibilitas atau kategori
builder berubah. Perubahan produk sendiri menyusul paling lama 10 menit.

`builderIndex()` mengirim `packages`, `section`, `products`, `soldByTier` sebagai **closure**,
bukan nilai jadi — supaya partial reload yang cuma minta `products` tidak ikut menghitung
ulang paket dan statistik penjualan.

> Sisa latensi pindah tab (~3 detik) datang dari `HandleInertiaRequests::share()`: request
> Inertia apa pun di aplikasi ini butuh ~3 detik walau responsnya cuma 222 byte. Itu
> masalah lama yang berlaku di semua halaman, bukan khusus PC Builder.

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

### Komponen per kategori builder

Slot komponen **bukan lagi konstanta** — tiap kategori builder punya kumpulannya sendiri,
diatur di **Master → Kategori Builder** dan diambil dari kategori produk. Jadi PC AIO bisa
punya MONITOR tanpa PC CASE, sementara PC tetap lengkap.

| Komponen | Path |
|----------|------|
| Tabel | `pc_builder_category_components` |
| Model | `app/Models/PcBuilderCategoryComponent.php` |
| Resolusi slot | `PcBuilderCategory::slotDefs()` |
| Jalur cadangan | `PcBuilderCategory::legacySlotDefs()` |

**`slot_key` sengaja terpisah dari `category_id`.** Nilainya yang tersimpan di
`pc_package_items.component_slot`, dipakai paket admin maupun build pelanggan. Delapan slot
lama mempertahankan kuncinya (`cpu`, `ssd`, `case`, …) supaya data hidup tidak perlu
dimigrasi; kategori baru dapat kunci dari slug namanya. `PcBuilderCategoryController::syncComponents()`
tidak pernah mengganti kunci kategori yang sudah terdaftar.

Kategori builder **tanpa komponen** jatuh ke 8 slot lama lewat `legacySlotDefs()` — satu-satunya
tempat `PcPackage::SLOT_CATEGORIES` masih hidup di sisi server. Instalasi baru berada di
kondisi ini, karena migration backfill hanya mengisi kategori produk yang sudah ada.

Server mengirim `slotDefs` sebagai prop; frontend menggabungnya lewat `mergeSlotDefs()` di
`usePcSlots.ts`. `SLOTS` di sana **berubah peran jadi kamus tampilan** (label pendek + ikon
per `slot_key`), bukan lagi daftar slot. Label komponen baru memakai nama kategorinya.

Melepas komponen dari sebuah kategori builder **tidak menghapus** item paket yang memakainya
— datanya dibiarkan dan tetap terbaca.

Slotnya dulu ada di **tiga** salinan hardcode. Yang ketiga, `PcCompatibilityController::SLOTS`,
sudah dihapus juga — form Kompatibilitas PC kini memuat `slotDefs` + `slotProducts` per
kategori builder dan mengambilnya ulang lewat `router.reload({ only: [...] })` tiap kategori
diganti. Konsekuensinya ganti kategori di form itu sekarang butuh satu request ke server;
sebelumnya semua produk slot dimuat sekaligus di awal.

### Slot multi & jumlah

Satu slot boleh berisi **beberapa komponen berbeda**, masing-masing dengan
`quantity` sendiri — mis. Storage = SSD 1TB ×1 + HDD 2TB ×2, atau RAM 16GB ×2.

| Konstanta | Isi | Arti |
|-----------|-----|------|
| `pc_builder_category_components.is_multi` | per komponen | Diatur admin per kategori builder |
| `PcPackage::MULTI_SLOTS` | `ram`, `ssd` | Hanya dipakai jalur cadangan & backfill migration |

**Qty tersedia di semua slot, bukan cuma slot multi.** `multi` mengatur boleh-tidaknya
satu slot punya beberapa *baris komponen berbeda*; stepper qty muncul untuk komponen
apa pun begitu dipilih (mis. 1 CPU + 2 GPU).

### Tidak ada slot wajib

Dulu ada `PcPackage::REQUIRED_SLOTS` (`cpu`, `ram`, `ssd`) plus
`PcPackageService::validateRequiredSlots()` — keduanya sudah dihapus, begitu juga flag
`required` di `PcSlotDef`. Alasannya: paket upgrade yang isinya cuma GPU dan build
parsial yang disimpan pelanggan sama-sama sah.

Syaratnya sekarang tinggal **minimal satu komponen**, divalidasi `items` =>
`required|array|min:1` di dua tempat:

| Controller | Form |
|-----------|------|
| `Master\PcPackageController@store/@update` | Form paket admin |
| `Frontend\PcCustomBuildController@store` | "Rakit Sendiri" (`/pc-builder`) |

Frontend keduanya menonaktifkan tombol simpan selama belum ada komponen terpilih, jadi
validasi server itu jaring pengaman, bukan jalur utama.

Karena itu `PcPackageService::formatForBuilder()` mengembalikan
`components` sebagai `Record<slot, Component[]>` (list, bukan satu komponen),
dan `total_price` menjumlahkan `price × qty`.

Berlaku di tiga tempat: form paket admin, "Rakit Sendiri" (`/pc-builder`),
dan kustomisasi build Portfolio (`/portfolio/{package}` — pengunjung juga bisa
menambah sendiri baris RAM/Storage di luar bawaan paket).

### Master Budget Tier & Kebutuhan

Pilihan budget dan kebutuhan **bukan lagi konstanta**. Diatur di
**Katalog → Budget & Kebutuhan** (`master.pc-options.index`), satu halaman dua tab.

| Komponen | Path |
|----------|------|
| Tabel | `pc_budget_tiers`, `pc_package_types` |
| Model | `app/Models/PcBudgetTier.php`, `app/Models/PcPackageType.php` |
| Controller | `app/Http/Controllers/Master/PcOptionController.php` |
| Vue (admin) | `resources/js/pages/master/PcOption.vue` |
| Seeder | `database/seeders/PcOptionSeeder.php` |
| Permission | `pc-option-page/-create/-edit/-delete` (hanya superadmin) |

`key` adalah nilai yang tersimpan di `pc_packages.budget_tier` dan `pc_packages.type`,
karena itu **terkunci setelah dibuat** (`PcOptionController::updateTier()` membuang `key`
dari payload update) dan **hapus ditolak kalau masih dipakai paket**.

`min_price`/`max_price` bukan sekadar label: `PcBudgetTier::classify()` memakainya untuk
menebak tier dari total harga komponen, dipakai `PcPackageService::classifyBudget()` (build
pelanggan) dan mode "Otomatis" di form paket admin. `max_price` null = tanpa batas atas.
Kalau tidak ada tier yang cocok, `classifyBudget()` jatuh ke tier tertinggi — kolomnya
NOT NULL jadi tidak boleh null.

Yang dulu hardcode dan sekarang membaca master:

| Tempat | Dulu |
|---|---|
| `PcPackageController` validasi | `in:0-3jt,3-5jt,…` |
| `PcPackageService::classifyBudget()` | ambang angka literal |
| `PcBuilder.vue` | dua array kartu + `validBudgets`/`validTypes` |
| `pc-packages/Form.vue` | `BUDGET_LABELS`, `BUDGET_RANGES`, `<SelectItem>` satu-satu |
| `pc-packages/Index.vue` | peta label kolom |
| `Home.vue` (widget) | `GamingPc.budgets`/`usages` — kolomnya sudah dilepas dari model |

**`type` = `custom`** dipakai build pelanggan (`PcCustomBuildController`) dan sengaja tidak
ada di master — ia bukan pilihan yang boleh dipilih admin di form paket.

Ikon lucide di tabel admin (`pc-packages/Index.vue`) masih dipeta per kunci lama; tipe baru
buatan admin memakai ikon `Sparkles`. Ikon FontAwesome untuk kartu publik diambil dari master.

### Tier "Paling Laku"

`PcPackageService::soldByBudgetTier()` menghitung unit komponen terjual per
`budget_tier` dari order berstatus paid/processing/shipping/completed. Tier
dengan angka tertinggi diberi badge **Paling Laku** di langkah Budget `/pc-builder` dan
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

Aturan kompatibilitas antar komponen, disimpan sebagai pasangan produk:

```
product_compatibilities
├── builder_category_id → PcBuilderCategory (nullable, data lama)
├── product_id → Product
├── compatible_product_id → Product
└── is_primary: bool
unique(builder_category_id, product_id, compatible_product_id)
```

Tabel lama `pc_compatibility_rules` (`component_type_a`, `product_sku_id_a`, `is_compatible`,
`notes`) sudah di-drop lewat migration `2026_07_03_224500`. Modelnya juga tidak ada lagi —
controller memakai `DB::table('product_compatibilities')` langsung.

**Tiap pasangan ditulis dua baris.** Baris milik anchor `is_primary = true`, baris cerminnya
`false`, supaya pencarian bisa berangkat dari sisi mana pun sementara halaman daftar cukup
membaca yang primary saja — kalau tidak, setiap produk yang kebetulan jadi pasangan orang lain
ikut muncul sebagai entri tersendiri.

Dipakai builder frontend untuk cek apakah kombinasi komponen compatible.
Logic filternya ada di composable `resources/js/composables/usePcCompat.ts` —
dipakai bersama oleh `/pc-builder` dan halaman kustomisasi Portfolio.

### Produk utama boleh lebih dari satu (mode tambah)

Form kirim `anchor_ids[]`, bukan `anchor_id`. Daftar pasangan yang disusun admin dipasang ke
**semua** produk utama yang dipilih — untuk komponen yang kompatibilitasnya identik, admin tidak
perlu mengulang form yang sama berkali-kali. Mode **edit** tetap satu produk, karena yang sedang
diubah memang aturan milik satu produk.

> **Hapus dulu untuk semua anchor, baru insert.** `syncPairs()` menerima array dan menjalankan
> keduanya dalam satu transaksi. Kalau dikerjakan per anchor secara berurutan, anchor berikutnya
> akan menghapus pasangan yang baru saja dibuat anchor sebelumnya — kejadian ketika satu anchor
> ikut dicantumkan di daftar pasangan anchor yang lain (A dan B sama-sama anchor, dan B ada di
> daftar pasangan). Sudah diuji: relasi A↔B bertahan.

Baris kembar disaring sebelum insert, karena dua anchor yang saling mencantumkan bisa
menghasilkan pasangan yang sama dua kali dan menabrak unique index.

### Pilihan modal tidak hilang saat modal tertutup

Modal multi-select (`CompatibilityProductPickerModal.vue`) meneruskan `emit('select', ids)`
**tiap klik kartu**, bukan menahan di `localSelectedIds` sampai tombol simpan ditekan. Dulu
modal yang tertutup tak sengaja — klik di luar backdrop — membuang semua pilihan dan admin
harus mengisi ulang satu slot dari nol.

Karena itu tombol footernya juga berubah: "Batal" → **Tutup**, "Simpan Pilihan" → **Selesai**.
Keduanya sekarang cuma menutup modal; tidak ada lagi yang bisa dibatalkan.

**Simpan ke server tetap manual** lewat tombol "Simpan Kompatibilitas". Auto-save ke server
sempat dibuat lalu dilepas: kebutuhannya cuma mencegah kehilangan pilihan di modal, dan itu
sudah selesai di sisi lokal. Auto-save juga membuat `flushProductOptionsCache()` terpanggil
berkali-kali per sesi edit (rebuild cache ~7 detik tiap kali).

### Filter halaman daftar

`master.pc-compatibility.index` punya dua filter yang bisa dipakai bersamaan, keduanya
lewat query string (`useDataTable::handleFilterChange`):

| Query | Difilter ke |
|---|---|
| `builder_category_id` | `product_compatibilities.builder_category_id` |
| `category_id` | `products.category_id` (kategori produk anchor) |

Opsi kategori produk = seluruh `Category` aktif, bukan hanya yang sudah punya aturan.

---

## Stok komponen

`stock` SKU ikut dikirim ke frontend di dua payload:

| Sumber | Dipakai |
|---|---|
| `PcPackageService::buildProductOptions()` → `stock` per SKU | Modal pilih komponen |
| `PcPackageService::formatForBuilder()` → `stock` per komponen paket | Kartu paket rekomendasi |

**Modal pilih komponen** (`ComponentPickerModal.vue`) menandai SKU `stock <= 0` dengan badge
merah "Stok Habis" di pojok kanan gambar. Prop `admin` membedakan dua konteks:

| Halaman | `admin` | Perilaku |
|---|---|---|
| `/pc-builder` (publik) | tidak diset | Kartu stok kosong redup + `disabled`; tanpa nomor urut |
| Form paket admin (`pc-packages/Form.vue`) | `true` | Stok kosong tetap bisa dipilih (badge tetap tampil), plus nomor urut di pojok kiri |

Admin sengaja boleh memilih SKU kosong — paket sering disiapkan sebelum stok masuk. Satu prop
dipakai untuk dua perilaku karena keduanya selalu aktif bersamaan.

Modal produk di form Kompatibilitas (`CompatibilityProductPickerModal.vue`) memang hanya ada di
admin, jadi nomor urutnya selalu tampil tanpa prop. Nomor mengikuti urutan hasil filter yang
sedang tampil, bukan ID.

**Kartu paket rekomendasi** di `/pc-builder` memakai `stock < qty` sebagai batas habis (stok 1
untuk slot yang butuh 2 unit tetap tidak bisa dipenuhi). Kalau ada yang habis: banner merah
menyebut nama komponennya + minta ganti lewat Kustomisasi, badge "Stok habis" di barisnya, dan
tombol "Tambah Semua ke Keranjang" jadi disabled berlabel "Ada Komponen Habis".

> `stock` ikut masuk cache `productOptions()` (10 menit). Perubahan stok baru terlihat setelah
> cache kedaluwarsa — belum ada flush khusus untuk itu.

---

## Route

| Route | Deskripsi |
|-------|-----------|
| `master.pc-builder-categories.*` | CRUD Kategori Builder (admin) |
| `master.pc-packages.*` | CRUD PC Package (admin) |
| `master.pc-compatibility.*` | CRUD Compatibility Rule (admin) — `edit`/`destroy` butuh `builder_category_id` |
| `pc-builder` | Halaman publik PC Builder |
