# Fitur: Checkout & Order

## Deskripsi

Sistem checkout mendukung guest checkout, user login, kalkulasi ongkir via Shipper, pembayaran online via Midtrans atau Faspay Xpress (hanya satu yang aktif, dipilih superadmin lewat `payment_gateway`) atau transfer bank (manual), dan tracking order.

---

## Files

| Komponen | Path |
|----------|------|
| Controller | `app/Http/Controllers/CheckoutController.php` |
| Controller | `app/Http/Controllers/OrderController.php` |
| Controller | `app/Http/Controllers/ManualOrderController.php` |
| Controller | `app/Http/Controllers/OrderReviewController.php` |
| Controller | `app/Http/Controllers/OrderTrackingController.php` |
| Controller | `app/Http/Controllers/MidtransWebhookController.php` |
| Controller | `app/Http/Controllers/FaspayWebhookController.php` |
| Service | `app/Services/OrderService.php` |
| Service | `app/Services/MidtransService.php` |
| Service | `app/Services/FaspayService.php` |
| Service | `app/Services/ShipperService.php` |
| Model | `app/Models/Order.php` |
| Model | `app/Models/OrderItem.php` |
| Model | `app/Models/OrderStatusHistory.php` |
| Vue (frontend) | `resources/js/pages/frontend/` |
| Vue (admin) | `resources/js/pages/orders/` |

---

## Flow: Checkout

```
User akses /cart (localStorage atau session)
→ /checkout → CheckoutController@index
  - Load data: alamat user, voucher tersedia, ongkir awal
→ User isi: alamat pengiriman, metode kirim, voucher, metode bayar
→ POST /checkout → CheckoutController@store
  1. Validasi stok produk
  2. Kalkulasi total: subtotal + ongkir - diskon voucher + pajak + service_fee
  3. Deteksi affiliate cookie → attach affiliate_id ke order
  4. Buat Order + OrderItems
  5. Update stok SKU
  6. Buat AffiliateCommission jika ada affiliate
  7. Jika Midtrans: buat transaksi Midtrans → return snap_token
     Jika Faspay: buat transaksi Xpress → return redirect ke halaman Faspay
  8. Jika transfer bank: langsung ke halaman konfirmasi
→ Redirect ke /order/{orderNumber}
```

---

## Flow: Pembayaran Midtrans

```
Frontend load Midtrans Snap popup dengan snap_token
→ User pilih metode bayar dan bayar
→ Midtrans kirim notifikasi ke POST /webhooks/midtrans
→ MidtransWebhookController@handle:
  - Verifikasi signature Midtrans
  - Update status order berdasarkan transaction_status
  - Jika payment_type = qris → update qr_image_url
→ User bisa polling via POST /order/{orderNumber}/check-payment
```

---

## Flow: Pembayaran Faspay

Pembeli memilih metode di website dengan pemilih yang sama seperti Midtrans (Checkout.vue dan modal
Ganti Metode di OrderDetail.vue). Daftarnya dari `FaspayService::checkoutChannels()` (channel terdaftar
di merchant ∩ pilihan admin), dikirim sebagai prop `faspayMethods` dan dikelompokkan per
`FaspayService::channelGroup()`.

- Channel dipilih (`faspay_channel`) → Debit Post Data Transaction (`/cvr/300011/10`, signature
  sha1(md5(user_id + password + bill_no))). VA dan minimarket (`IN_PAGE_GROUPS`): `trx_id` = nomor VA /
  kode bayar, ditampilkan di halaman pesanan lewat `FaspayService::paymentDetails()` dengan bentuk yang
  sama seperti detail Core API Midtrans (`bank_transfer` / `cstore`). Channel lain → redirect_url Faspay.
- Tidak ada channel (daftar kosong / tidak bisa diambil) → Xpress, pembeli memilih di halaman Faspay.

```
POST /checkout (payment_method = faspay, faspay_channel opsional)
→ FaspayService::createTransaction (bill_no = order_number, channel = orders.faspay_channel) → simpan faspay_*
  → VA/minimarket: ke halaman pesanan; lainnya: redirect ke Faspay
  (gagal: order tetap dibuat, pembeli klik "Bayar Sekarang" → POST /order/{orderNumber}/faspay-pay)
  (field teks — cust_name, receiver_name_for_shipping, shipping_address, bill_desc, item.product —
   lewat FaspayService::text(): Faspay hanya menerima huruf, angka, spasi, dan . - / & # : + _ @;
   koma/kutip/kurung ditolak "<field> must be alphanumeric". Alasan gagal ada di log "Faspay createTransaction failed")
→ Pembeli pilih channel dan bayar di halaman Faspay
→ Faspay kirim notifikasi ke POST /webhooks/faspay (JSON atau XML; JSON bisa datang dengan Content-Type form, jadi body mentah yang diawali `{` di-decode langsung)
→ FaspayWebhookController@handle:
  - Verifikasi signature sha1(md5(user_id + password + bill_no + payment_status_code))
  - FaspayService::applyPaymentStatus: 2 → paid, 7/8 → cancelled, lainnya tidak mengubah status
  - Hanya transaksi aktif (bill_no = orders.faspay_bill_no) yang boleh mengubah status
  - Selalu balas response_code 00 kecuali signature salah (supaya Faspay tidak kirim ulang)
→ Faspay redirect pembeli ke GET /payment/faspay/return?bill_no=...
  - Status TIDAK diambil dari query string; dicek ulang via Inquiry Payment Status
→ "Cek Pembayaran" (check-payment) juga memakai inquiry
```

- Transaksi kedaluwarsa diperbarui dengan bill_no baru `order_number-<timestamp>`.
- Ganti metode bayar atau order dibatalkan admin → transaksi Faspay aktif ikut dibatalkan (best-effort).
- Gateway yang tidak aktif ditolak di `StoreOrderRequest` dan `changePaymentMethod`, walau request dikirim manual. Order lama dari gateway itu tetap bisa dicek statusnya.

---

## Flow: Upload Bukti Transfer

```
User akses /order/{orderNumber}
→ Upload bukti transfer (gambar)
→ POST /order/{orderNumber}/payment-proof
→ Order status berubah ke 'waiting_confirmation'
→ Admin review di admin panel
→ Admin konfirmasi → status 'processing'
```

---

## Status Order & Transisi Valid

| Status | Deskripsi |
|--------|-----------|
| `pending` | Baru dibuat, menunggu pembayaran |
| `reviewing` | Bukti transfer diupload, menunggu konfirmasi admin |
| `paid` | Pembayaran terkonfirmasi |
| `processing` | Sedang diproses / dikemas |
| `shipping` | Sudah dikirim |
| `completed` | Order selesai (terminal — tidak bisa diubah) |
| `cancelled` | Dibatalkan (terminal — tidak bisa diubah) |

**State Machine** — transisi hanya diizinkan sesuai jalur berikut (diterapkan via `Order::canTransitionTo()`):

```
pending → reviewing, paid, cancelled
reviewing → paid, cancelled
paid → processing, cancelled
processing → shipping, cancelled
shipping → completed
completed → (tidak bisa diubah)
cancelled → (tidak bisa diubah)
```

`OrderController::updateStatus()` memvalidasi transisi ini sebelum mengeksekusi perubahan.

---

## Manual Order (Admin)

Admin bisa buat order manual via `/transactions/orders/create`:
- Cari produk (`/transactions/orders/search-products`)
- Cari customer (`/transactions/orders/search-customers`)
- Input alamat manual
- Apply voucher
- Pilih metode bayar

Route prefix: `transactions.orders.create`, `transactions.orders.store`

---

## Order Tracking

Publik: `/track-order` → user input nomor order → lihat status dan riwayat

---

## Guest Order

Order tanpa login didukung dengan field `guest_*` di tabel orders:
- `guest_name`, `guest_email`, `guest_phone`
- Akses order via link unik dengan `access_token`

---

## Model: Order (Kolom Utama)

| Kolom | Keterangan |
|-------|-----------|
| `order_number` | Format: ORD-YYYYMMDD-XXXX |
| `user_id` | null untuk guest |
| `affiliate_id` | Affiliate yang dapat komisi |
| `sales_id` | Sales yang menginput (manual order) |
| `status` | Status order (enum di atas) |
| `payment_method` | `midtrans`, `faspay` (lunas: `Faspay - <channel>`), `bank_transfer` |
| `midtrans_*` | token, order_id, payment_type, payment_details |
| `faspay_*` | bill_no, trx_id, redirect_url, payment_channel, expired_at |
| `shipping_*` | courier, service, cost, awb_number, shipper_* |
| `voucher_id`, `shipping_voucher_id` | Voucher yang dipakai |
| `tax_amount`, `service_fee`, `handling_fee` | Komponen biaya |
| `subtotal`, `shipping_cost`, `total_amount` | Total |
| `access_token` | Untuk akses guest order |

---

## Permission yang Dibutuhkan

| Aksi | Permission |
|------|-----------|
| Lihat order admin | `order-page` |
| Buat order manual | `order-create` |
| Update status order | `order-update-status` |
| Update info pengiriman | `order-update-shipping` |
| Shipper integration | `order-shipper` |
| Export invoice/receipt | `order-export` |
