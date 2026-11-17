# Fitur: Katalog Produk

## Deskripsi

Manajemen produk dua-level: **Produk (parent)** berisi informasi umum, **SKU (variant)** berisi harga, stok, dan spesifikasi spesifik.

---

## Files

| Komponen | Path |
|----------|------|
| Controller | `app/Http/Controllers/ProductController.php` |
| Controller | `app/Http/Controllers/CategoryController.php` |
| Controller | `app/Http/Controllers/BrandController.php` |
| Controller | `app/Http/Controllers/ProductImportController.php` |
| Controller | `app/Http/Controllers/Master/ReviewAdminController.php` |
| Service | `app/Services/ProductService.php` |
| Service | `app/Services/CategoryService.php` |
| Service | `app/Services/BrandService.php` |
| Model | `app/Models/Product.php` |
| Model | `app/Models/ProductSku.php` |
| Model | `app/Models/ProductAttribute.php` |
| Model | `app/Models/ProductAttributeValue.php` |
| Model | `app/Models/ProductImage.php` |
| Model | `app/Models/ProductReview.php` |
| Model | `app/Models/Category.php` |
| Model | `app/Models/Brand.php` |
| Vue Pages | `resources/js/pages/master/` |

---

## Struktur Produk

```
Product (parent)
├── name, slug, description, specifications
├── category_id → Category
├── brand_id → Brand
├── extraCategories / extraBrands (pivot category_product, brand_product, khusus filter toko)
├── product_code (kode internal)
├── online_code (kode untuk penjualan online)
├── performance_data (JSON — untuk PC builder scoring)
└── ProductSku (hasMany — variant/varian)
    ├── sku_code (unik per toko)
    ├── price, stock
    ├── warehouse_sku
    ├── weight, dimensions
    ├── image_id → ProductImage
    └── ProductAttributeValue (hasMany via pivot)
```

---

## Filter di halaman /shop

Sidebar filter (`.jp-shop-sidebar`) **desktop-only** — di bawah 768px disembunyikan dan diganti
offcanvas `#jpFilterOffcanvas` yang dipicu tombol **Filter** di toolbar.

> **Markup filter ada dua salinan di `Shop.vue`, dan pernah melenceng.** Versi mobile dulu cuma
> menyalin sebagian: kategori dipotong `slice(0, 5)`, brand `slice(0, 4)`, dan bagian **harga**
> serta **rating tidak ikut disalin sama sekali**. Terukur 9 checkbox / 0 input harga / 0 rating
> di mobile versus 20 / 2 / 3 di desktop — pengunjung ponsel tidak bisa memfilter harga maupun
> rating. Sekarang keduanya sama persis; kalau menambah grup filter baru, **tambahkan di dua
> tempat** atau ekstrak jadi komponen bersama.

Kedua panel memakai `visibleCategories`/`visibleBrands` yang dibatasi `SIDEBAR_LIST_LIMIT` (10)
dengan tombol "Lainnya", jadi daftar brand yang panjang tidak jadi gulungan 5.000px.

### Chip kategori di bawah judul

Di **mobile** dibatasi `CHIP_LIMIT_MOBILE` (10) plus tombol **Lainnya (n)**; di desktop tampil
semua. Tanpa batas itu barisnya setinggi 568px di layar 390px — hampir satu layar penuh sebelum
produk pertama terlihat. Sekarang 232px.

Deteksi lebarnya memakai `matchMedia('(max-width: 767px)')` dengan listener `change`, bukan
sekadar membaca `innerWidth` sekali, supaya ikut menyesuaikan saat layar diputar. Saat kembali
ke desktop, state `chipsExpanded` direset agar tidak menyisakan tombol "Lebih sedikit".

---

## Pencarian Produk

Pemecahan katanya **satu tempat**: `App\Support\SearchTerms::split()` — memecah input jadi
kata, meng-escape wildcard, dan membatasi jumlahnya. Bentuk query-nya diserahkan ke pemanggil
karena tiap fitur punya kolom berbeda.

| Fitur | Query | Kolom yang dicari |
|-------|-------|-------------------|
| Katalog publik `/shop` | `Product::scopeSearchTerms()` | nama, product_code, brand, kategori |
| Katalog admin | scope yang sama + `$extraColumns` | ditambah `online_code` |
| Ulasan admin | `ReviewAdminController` | nama pengulas, isi ulasan, nama produk |
| Order Manual (picker) | `ManualOrderController::searchProducts()` | sku_code, nama produk |

Karena setiap kata wajib cocok tapi boleh di kolom mana pun, pencarian jadi bisa menggabungkan
konteks: di Ulasan admin, `budi monitor` menemukan ulasan Budi untuk produk monitor, sedangkan
`siti monitor` nol hasil kalau Siti tidak pernah mengulas monitor.

Input **dipecah jadi kata**, bukan dicocokkan sebagai frasa:
setiap kata wajib cocok (AND) tapi boleh di kolom mana pun (OR).

Dulu memakai `LIKE %{seluruh input}%`, yang menuntut kata-katanya berdampingan persis — cari
`monitor 27` hanya menghasilkan **1** produk, padahal ada 286 monitor di katalog. Sekarang
kata `monitor` dan `27` boleh terpisah jauh di dalam nama, jadi
`Monitor MSI LED IPS MAG 272QPF E20 - WQHD 27" Inch` ikut ketemu (117 hasil).

Kolom yang dicari: `products.name`, `products.product_code`, nama **brand**, nama **kategori**.

> **`sku_code` sengaja tidak ikut dicari.** Kode SKU itu identifier internal berbentuk gabungan,
> dan substring di dalamnya membuat hasil ngawur: `PRD-MSI-MINIPC-0002-NONMONITOR-BAREBONETANPASSDRAM`
> ikut cocok untuk kata `monitor` **dan** `ram`, sehingga Mini PC muncul di puncak hasil
> pencarian monitor.

**Urutan relevansi** (`search_score`), dihitung dari nama produk saja:

| Kondisi | Poin per kata |
|---------|---------------|
| Nama **diawali** kata kunci | 3 |
| Nama memuat kata kunci di mana saja | 1 |

Bobot awalan itu penting karena nama produk di katalog ini diawali jenis barangnya
("Monitor …", "Memory …"). Tanpanya, cari `monitor` menaruh *"Packing Kayu 30 - 32 Inch Monitor"*
di atas monitor sungguhan. Skor diterapkan **sebelum** `sort` pilihan pengguna.

Dua pengaman: `%` dan `_` di-escape (`addcslashes`) supaya mengetik `50%` tidak jadi pola
tangkap-semua, dan jumlah kata dibatasi `Product::MAX_SEARCH_TERMS` (6) karena tiap kata menambah
satu grup `WHERE` berisi subquery `EXISTS`. Terukur ~0,8 detik untuk 1 maupun 6 kata di 3.033
produk — sama dengan tanpa pencarian.

> **Pemanggil wajib punya `select` dasar.** Scope menambahkan `search_score` lewat `selectRaw`;
> kalau query-nya belum menyebut kolom apa pun (mis. `Product::query()` polos), kolom skor itu
> akan jadi **satu-satunya** yang diambil. `ProductService` karena itu memakai
> `->select('products.*')` secara eksplisit.

> **Bungkus tiap kata dalam grup `where()` sendiri.** Order Manual dulu menulis
> `where('sku_code', ...)->orWhereHas('product', ...)` tanpa closure, lalu `->where('stock','>',0)`
> di belakangnya. SQL yang dihasilkan `sku_code LIKE ? OR (produk cocok AND stock > 0)` — karena
> `AND` mengikat lebih kuat — sehingga **SKU stok habis yang kodenya cocok tetap muncul** di
> pemilih produk. Sudah diperbaiki bersamaan dengan penyeragaman ini.

---

## Perubahan Kode Online (saat Brand/Category diganti)

Saat admin edit produk dan mengubah `brand_id`/`category_id`, `online_code` di-regenerate otomatis mengikuti format `PRD-{BRAND}-{CATEGORY}-{NNNN}` (lihat `GeneratesSkuCode::generateProductBaseCode()`).

Karena `AffiliateSkuRate` dan `AffiliateCommissionRuleSku` menyimpan `sku_code` sebagai **string biasa, bukan foreign key** (lihat [affiliate.md](affiliate.md)), perubahan kode berisiko memutus aturan komisi affiliate yang masih aktif memakai kode lama. Flow-nya:

1. Sebelum submit, frontend (`Form.vue`) POST ke `master.products.preview-code-change` — cek apakah brand/category berubah, dan berapa banyak SKU/aturan affiliate yang terdampak (`ProductService::previewCodeChange()`).
2. Kalau ada aturan affiliate yang terdampak (`affected_rules > 0`), tampilkan dialog konfirmasi dengan 2 pilihan:
   - **Tetap Pakai Kode Lama** (`code_change_action: keep`) — `online_code` produk berubah, tapi `sku_code` SKU & referensi di `AffiliateSkuRate`/`AffiliateCommissionRuleSku` **tidak** ikut berubah (aturan lama tetap berlaku untuk kode lama).
   - **Ubah Semua Kode Terkait** (`code_change_action: cascade`) — `sku_code` semua SKU produk & referensi di kedua tabel affiliate ikut dipindah ke kode baru (`ProductService::applyCodeChange()`).
3. Kalau tidak ada aturan affiliate yang terdampak, tidak ada dialog — otomatis cascade (aman, tidak ada yang putus).

Variant suffix SKU (bagian setelah `{NNNN}`, mis. `-OCEDITION`) diturunkan dari struktur `sku_code` itu sendiri (split by `-`, ambil segmen ke-5 dst), bukan dari `online_code` produk saat ini — supaya tetap benar walau produk pernah pakai "keep" sebelumnya (base code produk & prefix `sku_code` jadi tidak sinkron).

**Route:** `POST master.products.preview-code-change` (`can:product-edit`)

**Jalur lain yang ikut regenerate** (selalu cascade, tanpa dialog): bulk edit tabel (`ProductController::bulkUpdate`) dan "Samakan nilai" (`ProductService::bulkSetUniform`). Keduanya memanggil `applyCodeChange()` sebelum `update`.

**Yang tidak ikut regenerate:** mengganti **nama** brand/kategori di master data. Produk yang sudah ada tetap memakai kode dengan nama lama (mis. `PRD-ARTIC-...` setelah brand diganti jadi Arctic). Ini disengaja untuk saat ini, belum ada aturannya.

### Insiden 16 Nov 2026: bulk edit tidak mengganti kode online

Sebelum commit `e28d348a9`, bulk edit tabel menulis `brand_id`/`category_id` langsung tanpa `applyCodeChange()`, jadi produk yang brand-nya diganti dari kosong ke ASUS dkk. tetap berkode `PRD-NOBRAND-...`.

Perbaikan data di production (16 Nov 2026, lewat script PHP sekali jalan, karena tinker tidak bisa dipakai di hosting: `shell_exec()` dimatikan). Atas keputusan tim, hanya produk berkode `PRD-NOBRAND-...` yang diperbaiki (23 produk). `sku_code` SKU dan referensi affiliate ikut pindah. 170 produk lain yang kodenya juga tidak cocok dengan brand/kategori sekarang (kebanyakan karena pindah kategori atau ganti nama brand/kategori) **sengaja dibiarkan**.

Backup kode lama ada di server, di root project: `backup-online-code-20261116-160615.json` (isinya per produk: `id`, `old`, `new`, dan `sku_code` lama/baru per SKU).

| Produk | Kode lama | Kode baru |
|---|---|---|
| Packing Kayu Komponen, Laptop dan PC | PRD-NOBRAND-MONITOR-0001 | PRD-NOBRAND-PACKINGKAYU-0001 |
| Packing Kayu 21 - 25 Inch Monitor | PRD-NOBRAND-MONITOR-0002 | PRD-NOBRAND-PACKINGKAYU-0002 |
| Packing Kayu 44 - 49 Inch Monitor | PRD-NOBRAND-MONITOR-0003 | PRD-NOBRAND-PACKINGKAYU-0003 |
| Packing Kayu 26 - 29 Inch Monitor | PRD-NOBRAND-MONITOR-0004 | PRD-NOBRAND-PACKINGKAYU-0004 |
| Packing Kayu 14 - 20 Inch Monitor | PRD-NOBRAND-MONITOR-0005 | PRD-NOBRAND-PACKINGKAYU-0005 |
| Packing Kayu 30 - 32 Inch Monitor | PRD-NOBRAND-MONITOR-0006 | PRD-NOBRAND-PACKINGKAYU-0006 |
| Packing Kayu 33 - 43 Inch Monitor | PRD-NOBRAND-MONITOR-0007 | PRD-NOBRAND-PACKINGKAYU-0007 |
| VGA ASUS Geforce GT 710 Silent 2GB | PRD-NOBRAND-GPU-0001 | PRD-ASUS-GPU-0032 |
| VGA Colorful GeForce RTX 3060 BATTLE-AX Duo 12GB | PRD-NOBRAND-GPU-0002 | PRD-COLORFUL-GPU-0031 |
| VGA MSI GeForce RTX 5080 Ventus 3X OC 16GB | PRD-NOBRAND-GPU-0003 | PRD-MSI-GPU-0043 |
| VGA ASUS GeForce GT 1030 SL 2GB | PRD-NOBRAND-GPU-0004 | PRD-ASUS-GPU-0033 |
| VGA Colorful IGame GeForce RTX 5080 Ultra W OC 16GB | PRD-NOBRAND-GPU-0005 | PRD-COLORFUL-GPU-0032 |
| VGA Colorful GeForce RTX 5060 Ti NB Duo 8GB | PRD-NOBRAND-GPU-0006 | PRD-COLORFUL-GPU-0033 |
| VGA Gigabyte GeForce RTX 3050 Windforce OC V2 6GB | PRD-NOBRAND-GPU-0007 | PRD-GIGABYTE-GPU-0021 |
| VGA Gigabyte GeForce RTX 3050 Windforce OC V2 8GB | PRD-NOBRAND-GPU-0008 | PRD-GIGABYTE-GPU-0022 |
| VGA Asus Prime GeForce RTX 5070 Ti OC 16GB | PRD-NOBRAND-GPU-0009 | PRD-ASUS-GPU-0034 |
| VGA Asus ROG Strix GeForce RTX 5070 OC 12GB | PRD-NOBRAND-GPU-0010 | PRD-ASUS-GPU-0035 |
| VGA Colorful IGame GeForce RTX 5060 Ultra Duo OC 8GB | PRD-NOBRAND-GPU-0011 | PRD-COLORFUL-GPU-0034 |
| VGA Colorful IGame GeForce RTX 5070 Ultra OC 12GB | PRD-NOBRAND-GPU-0012 | PRD-COLORFUL-GPU-0035 |
| VGA Colorful IGame GeForce RTX 5080 Ultra OC 16GB | PRD-NOBRAND-GPU-0013 | PRD-COLORFUL-GPU-0036 |
| VGA Asus Dual GeForce RTX 5060 Ti OC 16GB | PRD-NOBRAND-GPU-0014 | PRD-ASUS-GPU-0036 |
| VGA Gigabyte GeForce RTX 5070 Windforce OC SFF 12GB | PRD-NOBRAND-GPU-0015 | PRD-GIGABYTE-GPU-0023 |
| VGA Gigabyte Aorus GeForce RTX 5090 Master Ice 32GB | PRD-NOBRAND-GPU-0016 | PRD-GIGABYTE-GPU-0024 |

Pesanan lama (`order_items.sku_code`) tetap menyimpan kode lama karena memang snapshot riwayat.

---

## Kategori

- Nested: `parent_id` untuk sub-kategori
- Satu kategori **utama** (`category_id`) per produk, ditambah kategori **tambahan** opsional (pivot `category_product`)

### Kategori & brand tambahan

Tambahan hanya dibaca di sisi toko: filter dan jumlah produk di `/shop`, pencarian (`scopeSearchTerms`), grid produk page builder (`PageService`), dan chip "Juga ada di" di halaman produk. Pakai scope `Product::inCategories()` / `inBrands()` supaya utama dan tambahan ikut tercakup.

Yang **sengaja tetap** pakai utama saja: `online_code`/`sku_code`, laporan & analitik, komisi affiliate, diskon, PC builder, featured section, katalog PDF, breadcrumb & SEO, produk terkait. Kalau tambahan ikut dibaca di sana, satu produk bisa terhitung dua kali atau kena dua aturan komisi.

`Product::syncExtras()` selalu membuang kategori/brand utama dari daftar tambahan. Diisi lewat form produk, bulk edit (ikut kolom Kategori/Brand; mode "samakan" mengganti daftar lama), dan import Excel (kolom `extra_categories` / `extra_brands`, nama dipisah koma; nama yang belum terdaftar **tidak** dibuat otomatis, dicatat sebagai peringatan). Import hanya mengisi tambahan untuk produk baru, sama seperti kolom lainnya.
- `slug` unik untuk URL
- Seluruh daftar dan filter kategori di frontend maupun backend diurutkan secara alfabetis (`name` ASC)

---

## Brand

- Flat list (tidak nested)
- Punya logo image
- Seluruh daftar dan filter brand di frontend maupun backend diurutkan secara alfabetis (`name` ASC)

---

## Import Produk

Tersedia via Excel:
- **Import Combined** — produk + SKU sekaligus dalam satu file (`ProductCombinedImport`)
- **Import Parent** — tambah produk parent. Kolom: `product_code`, `name`, `category`, `brand`, `short_description`, `description`, `warranty`, `tags`, `is_active`, `attribute_names`, `image_urls`, `extra_categories`, `extra_brands`
- **Import SKU** — tambah SKU/varian
- **Import Prices** — update harga massal
- **Export Prices** — download harga saat ini ke Excel

Catatan import parent:
- `description` plain text dikonversi otomatis ke HTML (`<p>`) agar kompatibel dengan Tiptap editor
- `image_urls` — link gambar dipisah koma, diunduh ke storage via queue (`ProcessProductImages` job). Format: jpg, png, webp, gif. Maks 10MB/gambar.
- `online_code` di-generate otomatis dengan format `PRD-{BRAND}-{CATEGORY}-{NNNN}` (sama dengan create manual)
- `product_code` opsional, kosong = null (tidak auto-generate)
- Kategori/brand dicocokkan case-insensitive by name sebelum membuat baru (tidak duplikat kalau beda kapitalisasi)

**Arsitektur: async via queue job** (bukan sinkron dalam request HTTP) — file besar (ratusan/ribuan baris) tadinya bikin request timeout. Sekarang:
1. `ProductImportController::queueImport()` cuma simpan file ke `storage/app/imports/` + bikin row `ProductImport` (status `queued`) + dispatch `ProcessProductImportJob`.
2. Job jalan di background: parse file, proses per-chunk 200 baris (tiap chunk commit transaksi sendiri, supaya progres tidak hilang kalau macet di tengah), lalu update row `ProductImport` jadi `done`/`failed` + `summary` + `errors`.
3. Frontend (`master/product/Index.vue`) polling endpoint `master.products.import.status/{id}` tiap 2.5 detik sampai selesai, baru tampilkan toast hasil + daftar baris yang dilewati.
4. Worker queue numpang di scheduler yang sudah ada (`routes/console.php`): `Schedule::command('queue:work --stop-when-empty ...')->everyMinute()` — jadi cukup satu cron `schedule:run` di server, tidak perlu daemon `queue:work` terpisah.

N+1 query juga sudah dioptimasi di `ProductCombinedImport`/`ProductSkuImport` (preload kategori/brand/attribute/SKU existing sekali di awal, bukan query per baris) — lihat `tests/Feature/ProductImportPerformanceTest.php`.

Route: `master.products.import.*` (termasuk `import.status/{id}`), `master.products.export.prices`

---

## Bulk Operations (Index)

Tersedia saat satu atau lebih produk dicentang di tabel:

| Aksi | Keterangan |
|------|-----------|
| **Ganti Status** | Toggle `is_active` semua produk terpilih (`NOT is_active`) |
| **Update Produk** | Edit field produk secara massal — 2 langkah: pilih kolom dulu, lalu edit. Field: Kode Toko, Nama, Brand, Kategori, Garansi, Tags |
| **Update SKU** | Edit SKU secara massal — 2 langkah: pilih kolom dulu, lalu edit. Field: Harga, Stok, Berat, SKU Gudang, Dimensi |
| **Hapus** | Hapus produk terpilih beserta semua SKU dan gambar (dengan konfirmasi) |

Toggle status satu produk juga tersedia langsung di kolom Status tabel (tanpa perlu bulk select).

### Mode "Samakan Semua Produk"

Di dialog pilih-kolom **Update Produk** ada checkbox mode di samping **Pilih Semua**: **Samakan Semua
Produk** ("Isi sekali, berlaku untuk semua produk terpilih"). Ini sakelar, bukan kolom — kolom yang dicentang
tetap dari daftar yang sama.

| Mode | Halaman `master/product/BulkEdit` |
|------|-----------------------------------|
| **OFF** (default) | Satu kartu per produk, tiap produk diisi sendiri-sendiri → `PATCH master.products.bulk-update` |
| **ON** | Satu kartu berisi nilai bersama + kartu daftar produk terpilih → `PATCH master.products.bulk-set-uniform` |

Kartu mode ON memakai template kartu yang sama, cuma di-render sekali dengan baris virtual `uniformRow`
(id `__uniform__`), jadi tidak ada form kedua yang perlu dirawat.

**Kolom yang dikunci saat mode ON** (`UNIFORM_LOCKED` di `Index.vue`, `UNIFORM_COLUMNS` di controller):
Nama & Kode Toko (harus unik per produk), Gambar & Varian/Atribut (isinya per-produk). Checkbox-nya
di-disable dan diredupkan. Sisanya boleh: Kategori, Brand, Garansi, Tags, Status Aktif, Deskripsi Singkat,
Deskripsi Lengkap, Spesifikasi, Performa.

Semantiknya **timpa**, bukan merge — Tags lama dibuang dan diganti persis dengan yang diisi, supaya semua
produk benar-benar identik. Kategori wajib terisi kalau dipilih (kolomnya not-null di DB, divalidasi pakai
`Rule::requiredIf`).

`ProductService::bulkSetUniform($ids, $updates)` menerima array kolom → nilai; key yang tidak ada tidak
disentuh. Kalau `category_id` / `brand_id` ikut berubah, `applyCodeChange()` dipanggil seperti edit produk
satuan: `online_code` di-regenerate, `sku_code` turunan ikut pindah, dan referensi `AffiliateSkuRate` /
`AffiliateCommissionRuleSku` ikut di-update. Bulk update biasa (mode OFF) **tidak** melakukan ini — dia
cuma menimpa `category_id`.

---

## Review Produk

- User bisa beri review setelah order selesai
- Admin bisa approve/reject/bulk-approve
- Ada setting auto-approve (`auto_approve_reviews` via StoreSetting atau toggle di UI)
- Review diattach ke `order_item_id` untuk verifikasi pembelian

**Route:** `master.reviews.*`

---

## Status Enum (ProductSku)

Tidak ada status enum — stok > 0 berarti tersedia, stok = 0 berarti habis.

---

## Permission yang Dibutuhkan

| Aksi | Permission |
|------|-----------|
| Lihat produk | `product-page` |
| Tambah produk | `product-create` |
| Edit produk | `product-edit` |
| Hapus produk | `product-delete` |
| Lihat review | `review-page` |
| Approve review | `review-approve` |
| Hapus review | `review-delete` |

---

## Gambar di Deskripsi & Performa

Gambar di editor deskripsi (Form + Bulk Edit) dan gambar `performance_data` di-upload ke `POST /master/products/description-image` (`master.products.description-image`). File dikonversi ke WebP (lebar maks 1200px, nama acak) di `storage/products/content/`, lalu yang disimpan hanya URL relatif `/storage/...`.

Jangan simpan gambar sebagai base64: kolom `description` bertipe `text` (maks 64KB), satu foto base64 sudah cukup membuat save gagal. `TiptapEditor` menyembunyikan tombol upload kalau prop `upload-url` tidak diisi, jadi editor baru wajib diberi `upload-url`.

Ukuran gambar diatur dengan menarik pegangan di sudut bawah gambar (fitur `resize` bawaan Tiptap). Lebar dan tinggi tersimpan sebagai atribut `width`/`height` di `<img>`. Di frontend, CSS `.jp-article-body img` / `.jp-prose img` membatasi `max-width: 100%; height: auto` supaya tidak melebar di layar kecil.

---

## Generate Katalog PDF

Tombol **Generate Katalog** di Master Produk membuka `/master/products/catalog` (`ProductCatalogController`, izin `product-page`). Admin mengatur filter dan tampilan, preview PDF diperbarui otomatis, lalu **Download PDF** membuat file lengkap.

| Komponen | Path |
|----------|------|
| Controller | `app/Http/Controllers/ProductCatalogController.php` |
| Template PDF (dompdf) | `resources/views/product-catalog.blade.php` |
| Halaman form + preview | `resources/js/pages/master/product/Catalog.vue` |
| Test | `tests/Feature/ProductCatalogTest.php` |

Opsi (query string, sama untuk `preview` dan `download`):

| Param | Nilai | Default |
|-------|-------|---------|
| `category_ids[]`, `brand_ids[]` | ID | semua |
| `product_ids[]` | ID produk tertentu, diterapkan bersama filter lain (AND) | semua yang lolos filter |
| `discount_ids[]` | ID diskon (boleh lebih dari satu). Hanya produk/varian yang ikut diskon itu; harga memakai diskon itu walau event belum mulai; SKU di beberapa diskon pakai harga termurah. Sampul menampilkan nama + periode promo | tanpa filter (harga pakai diskon aktif hari ini) |
| `stock` | `hide` / `label` / `show` (stok kosong disembunyikan / diberi label "Stok Habis" / tampil biasa) | `hide` |
| `paper` | `a4` / `folio` (F4) / `letter` / `a5` | `a4` |
| `orientation` | `portrait` / `landscape` | `portrait` |
| `layout` | `grid2` / `grid3` / `grid4` / `table` | `grid3` |
| `contact_wa`, `contact_phone`, `contact_email`, `contact_address` | Kontak yang dicetak di sampul, penutup, dan footer (mis. nomor sales/cabang). Terkirim tapi kosong = baris itu tidak dicetak. Form mengisinya dengan kontak toko | kontak toko (`whatsapp_number`, `store_phone`, `store_email`, `store_address`) |
| `sort` | `name` / `price_asc` / `price_desc` | `name` |
| `title` | maks 80 karakter | `Katalog Produk` |
| `theme` | `klasik` (sampul navy, perkenalan toko) / `promo` (aksen oranye, badge diskon menonjol) / `minimal` (Hemat Tinta, untuk printer kantor) | `klasik` |
| `show_price`, `show_discount`, `show_variants`, `group_category`, `cover` | `1`/`0` (`show_discount=0`: harga normal saja, tanpa harga coret/badge) | `1` |
| `show_desc`, `show_code`, `include_inactive` | `1`/`0` | `0` |
| `show_qr` | `1`/`0`: QR code ke halaman detail produk (`product.detail`) di tiap kartu grid, atau kolom "Detail" di tabel harga. Produk nonaktif tidak diberi QR (halamannya 404) | `1` |

Pemilihan filter di form:
- **Kategori, Brand, Diskon** dipilih lewat satu modal yang sama (`pickers` di `Catalog.vue`), alurnya meniru picker produk di kompatibilitas: kartu dicentang, tiap klik langsung tersimpan ke form (modal tertutup tidak menghapus pilihan), ada Pilih semua / Hapus semua untuk hasil pencarian. Pilihan tampil sebagai chip dengan tombol ×. Kartu kategori/brand menampilkan jumlah produk, kartu diskon menampilkan periode, status, dan jumlah item.
- **Produk terpilih** (di bawah "Produk dengan stok kosong") memakai `CompatibilityProductPickerModal`. Daftar produk adalah prop `products` yang dikirim dengan `Inertia::optional()`: baru diambil (`router.reload({ only: ['products'] })`) saat modal pertama kali dibuka, supaya halaman awal tidak memuat ribuan produk. Isi modal disaring sesuai kategori, brand, dan `include_inactive`; kalau filter itu berubah, produk terpilih yang tidak lagi masuk cakupan dilepas. Filter diskon tidak ikut menyaring isi modal, jadi produk di luar diskon terpilih tidak akan muncul di PDF.
- **Lazy render**: modal kategori/brand/diskon dan daftar produk terpilih merender 30 item lalu menambah 30 saat di-scroll mendekati bawah. Modal produk menambah 16 per scroll dan fotonya `loading="lazy"`.

Catatan teknis:
- **Harga** memakai `DiscountItem::active()` + `DiscountItem::applyTo()`, rumus yang sama dengan `ShopController`, jadi harga katalog = harga di website.
- **Preview** hanya merender produk untuk ±2 halaman (grid: kolom × 4, tabel: 30 baris). Jumlah total dan yang tampil dikirim lewat header `X-Catalog-Total` / `X-Catalog-Shown`.
- **Foto** diperkecil jadi JPEG 360px dan di-cache di `storage/app/catalog-thumbs/` (key: path + waktu ubah file). Tanpa ini, 26 produk = 7,8 MB; dengan cache ±1,3 MB. Thumbnail hanya dibuat untuk produk yang benar-benar dirender (preview tidak ikut membuat thumbnail semua produk: 426 produk dari 54 detik jadi ±3 detik).
- **`WarmCatalogThumbs`** dijalankan dengan `dispatchAfterResponse()` saat halaman katalog dibuka, maksimal sekali per 30 menit (`Cache::add`). Jalan di proses PHP yang sama setelah halaman terkirim, jadi tidak butuh queue worker. Ia menyiapkan thumbnail semua produk supaya download pertama tidak habis waktu (426 produk: 92 detik tanpa cache, ±25 detik setelah warm).
- **Batas per file** (`MAX_PRODUCTS`): 400 produk untuk grid, 600 untuk tabel. Di atas itu download ditolak (422) dan form menampilkan peringatan. Terukur: 426 produk bergambar = ±145 MB memori, ±26 detik; demo dengan 2.991 produk sekaligus error 500.
- **QR code** dibuat `ProductCatalogController::qr()` dengan `bacon/bacon-qr-code` (sudah terpasang lewat Fortify) sebagai PNG 180px, di-cache di `storage/app/catalog-thumbs/qr-{md5(url)}.png`. URL memakai domain dari request saat download, jadi unduh katalog dari domain produksi, bukan dari `localhost`/IP lokal.
- **Logo** diambil dari Appearance `logo_app`, kalau kosong pakai `icon_app`.
- **Font**: Inter (Regular/SemiBold/ExtraBold, lisensi OFL) di `resources/fonts/inter/`, dipakai lewat `@font-face`. dompdf menulis metrik font ke `storage/fonts/` (di-gitignore, dibuat otomatis oleh controller).
- **Sampul full-bleed**: `@page :first { margin: 0 }`, isi sampul diposisikan absolut dari tinggi kertas. Blok sampul sengaja 24pt lebih pendek dari kertas (dompdf meluber ke halaman 2 kalau penuh); warna latarnya dari `.cover-bg` absolut setinggi kertas. Halaman penutup (kontak pemesanan) ikut muncul kalau sampul aktif; header/footer tidak digambar di sampul dan penutup.
- **Header/footer halaman** digambar lewat `page_script` dompdf di `drawHeaderFooter()`, bukan `position: fixed`, supaya tidak muncul di sampul. Margin `@page` di template ditulis dalam pt agar sejajar dengan koordinat itu.
- Download dirender sinkron (`set_time_limit(300)`). Kalau katalog ribuan produk mulai timeout, pindahkan ke queue job seperti import produk.
