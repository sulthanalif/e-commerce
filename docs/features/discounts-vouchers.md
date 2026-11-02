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
- Harga akhir dihitung di satu tempat, `DiscountItem::discountedPrice()`, lalu **dibulatkan ke atas ke ribuan** (`DiscountItem::ROUND_TO`) tanpa melebihi harga asli: Rp 9.250.000 − 7% = Rp 8.602.500 → Rp 8.603.000. Kartu, detail, keranjang, checkout dan order manual semua lewat `applyTo()`. Versi SQL untuk sort/filter ada di `ProductCardService::effectivePriceSql()`, dan versi JS untuk pratinjau admin di `resources/js/lib/discount.ts`. Ubah ketiganya bersamaan.
- Label di kartu produk (`ProductCardService::saleBadge()` / `discountBadge()` di JS): nama event kalau diskonnya bagian dari event, selain itu `-X%` dari harga asli vs harga akhir (diskon nominal juga ditampilkan sebagai persen).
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

- User mendapat poin dari setiap order selesai dan dari check-in harian
- Saldo = `SUM(user_points.points)`. Semua perubahan saldo (tukar, pengembalian, reset) dicatat sebagai baris baru, tidak pernah menghapus baris lama.
- Model: `UserPoint` (history transaksi poin)
- Controller: `app/Http/Controllers/PointController.php`
- Service: `app/Services/PointService.php`

### Tukar poin

- Admin mengisi hadiah di **Poin Member > Hadiah Poin** (`/point-rewards`, model `PointReward`): nama, gambar, harga poin, stok (kosong = tanpa batas), tampil/sembunyi.
- Sumber hadiah: **Buat sendiri** atau **Dari produk** (`product_id`). Dari produk mengisi nama dan deskripsi dari produk, dan memakai gambar utama produk kalau admin tidak mengunggah gambar sendiri (`PointReward::imagePath()`). Halaman tukar menampilkan tautan ke detail produk selama produknya aktif. Stok hadiah terpisah dari stok SKU: penukaran tidak mengurangi stok toko.
- Member menukar di `/my-points/rewards`. `PointService::redeem` mengunci baris user dan hadiah, mengecek saldo dan stok, memotong poin (`type=redeem`), mengurangi stok, lalu membuat `PointRedemption` berstatus `pending`.
- Admin memproses di **Poin Member > Penukaran Poin** (`/point-rewards/redemptions`): Menunggu, Diproses, Selesai, Ditolak. Ditolak wajib diberi alasan, poin dan stok dikembalikan sekali, dan statusnya terkunci. Kalau penukaran dibuat sebelum reset terakhir (`point_last_reset_at`), hanya stok yang kembali, supaya poin periode lama tidak masuk ke periode baru.
- Permission: `point-reward-page` (superadmin & admin), ditambahkan oleh migration `2026_10_28_000001_create_point_rewards_tables`.

### Check-in harian

- Diatur di **Setelan > Promo & Poin**: `point_checkin_enabled` dan `point_checkin_day_points` (poin hari 1 sampai 7, diisi per hari).
- Member menekan tombol check-in di `/my-points` (POST `/my-points/checkin`). `PointService::checkIn` mengunci baris user, menolak kalau sudah check-in hari ini, menghitung streak (kemarin check-in = lanjut, terlewat = mulai dari 1), lalu mencatat `UserPoint` `type=earn` dan `PointCheckin`. Unique `(user_id, checked_on)` jadi pengaman terakhir.
- Poin tiap hari mengikuti `PointService::checkinDayPoints()`. Setelah hari ke-7 (`PointService::CHECKIN_CYCLE`), hari ke-8 kembali memakai poin hari 1. Selain lewat tombol di `/my-points`, member juga bisa check-in dari popup di halaman toko (`CheckinPopup.vue`, data dari shared prop `checkinPopup`).

### Reset poin berkala

- Diatur di **Setelan > Promo & Poin**: `point_reset_enabled`, `point_reset_date` (tanggal reset berikutnya), `point_reset_interval_months` (1/3/6/12/24).
- Command `points:reset` dijadwalkan setiap hari 00:05 (`routes/console.php`). Kalau tanggal reset sudah tiba, setiap saldo positif dinolkan dengan baris `adjustment` "Poin direset ...", lalu `point_reset_date` digeser satu periode.
- Tanggal reset ditampilkan ke member di halaman Poin Saya dan Tukar Poin.

---

## Permission yang Dibutuhkan

| Aksi | Permission |
|------|-----------|
| Kelola voucher | `voucher-page`, `voucher-create`, `voucher-edit`, `voucher-delete` |
| Kelola diskon | (tidak ada permission khusus — dalam admin role group) |
