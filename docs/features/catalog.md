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
- **Import Parent** — tambah/update produk parent
- **Import SKU** — tambah/update SKU
- **Import Prices** — update harga massal
- **Export Prices** — download harga saat ini ke Excel

Route: `master.products.import.*`, `master.products.export.prices`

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
