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

---

## Kategori

- Nested: `parent_id` untuk sub-kategori
- Satu produk hanya punya satu kategori
- `slug` unik untuk URL

---

## Brand

- Flat list (tidak nested)
- Punya logo image

---

## Import Produk

Tersedia via Excel:
- **Import Combined** — produk + SKU sekaligus dalam satu file (`ProductCombinedImport`)
- **Import Parent** — tambah produk parent. Kolom: `product_code`, `name`, `category`, `brand`, `short_description`, `description`, `warranty`, `tags`, `is_active`, `attribute_names`, `image_urls`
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

### Mode "Samakan" (Kategori / Brand)

Di dialog pilih-kolom **Update Produk** ada grup terpisah berisi **Samakan Kategori** dan **Samakan Brand**.
Keduanya boleh dicentang bersamaan, tapi tidak bisa digabung dengan kolom per-produk di atasnya — mencentang
salah satu grup otomatis melepas grup lainnya.

Alurnya: pilih opsi → halaman `master/product/BulkEdit` tampil dalam mode khusus (dropdown kategori dan/atau
brand di atas + daftar produk terpilih beserta nilai lamanya) → Simpan memindahkan semua produk sekaligus
lewat `PATCH master.products.bulk-set-category-brand` → `ProductService::bulkSetCategoryBrand()`.

Argumen `null` di service berarti field itu tidak diubah, jadi satu endpoint melayani ketiga kombinasi
(kategori saja, brand saja, keduanya). Validasi pakai `required_without` supaya minimal satu terisi.

Berbeda dengan bulk update biasa yang hanya menimpa `category_id`, mode ini memakai `applyCodeChange()` yang
sama dengan edit produk satuan: `online_code` di-regenerate, `sku_code` turunan ikut dipindah ke kode baru,
dan referensi `AffiliateSkuRate` / `AffiliateCommissionRuleSku` ikut di-update.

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
