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
