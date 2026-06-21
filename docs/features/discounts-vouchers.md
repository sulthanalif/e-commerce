# Fitur: Diskon & Voucher

## Deskripsi

Dua sistem promosi berbeda:
- **Diskon** — potongan harga langsung per SKU, berlaku otomatis di toko
- **Voucher** — kode promo yang diinput buyer saat checkout

---

## Files

| Komponen | Path |
|----------|------|
| Controller (diskon) | `app/Http/Controllers/DiscountController.php` |
| Controller (voucher) | `app/Http/Controllers/VoucherController.php` |
| Service (diskon) | `app/Services/DiscountService.php` |
| Service (voucher) | `app/Services/VoucherService.php` |
| Service (poin) | `app/Services/PointService.php` |
| Model | `app/Models/Discount.php` |
| Model | `app/Models/DiscountItem.php` |
| Model | `app/Models/Voucher.php` |
| Model | `app/Models/VoucherUsage.php` |
| Model | `app/Models/UserPoint.php` |
| Vue (admin diskon) | `resources/js/pages/discounts/` |
| Vue (admin voucher) | `resources/js/pages/vouchers/` |

---

## Diskon

### Struktur

```
Discount (parent)
├── name, description
├── start_date, end_date
├── is_active
└── DiscountItem (hasMany)
    ├── product_sku_id → ProductSku
    ├── discount_type: 'percentage' | 'fixed'
    ├── discount_value
    └── max_qty (maksimal qty yang dapat diskon per order)
```

### Cara Kerja

- Diskon berlaku otomatis — buyer tidak perlu input kode
- Harga diskon tampil langsung di halaman produk dan cart
- `OrderItem.discount_item_id` mencatat diskon yang dipakai

---

## Voucher

### Tipe Voucher

| Tipe | Deskripsi |
|------|-----------|
| `product` | Potongan dari total produk |
| `shipping` | Gratis/diskon ongkir |

### Struktur

```
Voucher
├── code (kode unik yang diinput buyer)
├── type: 'product' | 'shipping'
├── discount_type: 'percentage' | 'fixed'
├── discount_value
├── min_purchase (minimum belanja)
├── max_discount (maksimal potongan)
├── start_date, end_date
├── usage_limit (null = unlimited)
├── usage_count (tracking penggunaan)
├── is_active
├── is_new_user_only (hanya user baru)
└── VoucherProduct (pivot — produk yang berlaku, null = semua)
```

### Flow: Pakai Voucher

```
Buyer klik "Pakai Voucher" di checkout
→ POST /checkout/voucher {code}
→ CheckoutController@applyVoucher
  1. Cari voucher by code
  2. Validasi: aktif, dalam periode, belum habis limit, min_purchase terpenuhi
  3. Validasi: jika is_new_user_only, cek apakah user pernah order
  4. Return detail voucher + potongan yang akan didapat
→ Buyer konfirmasi
→ Saat checkout.store: catat VoucherUsage, update usage_count
```

### Bulk Voucher

Admin bisa buat banyak voucher sekaligus via `POST /transactions/vouchers/bulk` → `VoucherController@bulkStore`.

---

## Poin Loyalitas

- User mendapat poin dari setiap order selesai
- Poin bisa ditukar di checkout
- Model: `UserPoint` (history transaksi poin)
- Controller: `app/Http/Controllers/PointController.php`
- Service: `app/Services/PointService.php`

---

## Permission yang Dibutuhkan

| Aksi | Permission |
|------|-----------|
| Kelola voucher | `voucher-page`, `voucher-create`, `voucher-edit`, `voucher-delete` |
| Kelola diskon | (tidak ada permission khusus — dalam admin role group) |
