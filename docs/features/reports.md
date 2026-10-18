# Fitur: Laporan (Reports)

## Deskripsi

8 jenis laporan dengan filter dan export ke Excel/CSV. Ditambahkan laporan Analisis Produk untuk melihat performa detail dilihat, klik keranjang, rating, dan konversi.

---

## Files

| Komponen | Path |
|----------|------|
| Controller | `app/Http/Controllers/ReportController.php` |
| Service | `app/Services/ProductAnalyticsService.php` |
| Vue (admin) | `resources/js/pages/reports/` |

---

## Jenis Laporan

| Laporan | Route Name | Permission |
|---------|-----------|-----------|
| Order | `reports.orders` | `laporan-orders` |
| Produk | `reports.products` | `laporan-products` |
| Analisis Produk | `reports.product-analytics` | `laporan-products` |
| Voucher | `reports.vouchers` | `laporan-vouchers` |
| Poin | `reports.points` | `laporan-points` |
| Sales | `reports.sales` | `laporan-sales` |
| Stok | `reports.stock` | `laporan-stock` |
| Lamaran Karir | `reports.applications` | `laporan-applications` |
| Review Produk | `reports.reviews` | `laporan-reviews` |

---

## Export

Tiap laporan punya endpoint export:
- `GET /reports/{type}/export` → download Excel/CSV
- Dihandle via Maatwebsite/Excel

---

## Filter

Tiap laporan mendukung filter berbeda sesuai konteks (tanggal, status, kategori, dll). Pada laporan stok produk, opsi filter kategori dan brand diurutkan secara alfabetis (A–Z).
