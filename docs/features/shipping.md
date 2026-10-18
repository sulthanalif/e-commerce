# Fitur: Pengiriman (Shipping)

## Deskripsi

Integrasi dengan **Shipper API v3** untuk kalkulasi ongkir, pembuatan order pengiriman, request pickup, dan sinkronisasi tracking.

---

## Files

| Komponen | Path |
|----------|------|
| Service | `app/Services/ShipperService.php` |
| Controller (settings) | `app/Http/Controllers/Settings/ShippingController.php` |
| Controller (order actions) | `app/Http/Controllers/OrderController.php` (metode shipper) |

---

## Konfigurasi (StoreSetting)

| Key | Deskripsi |
|-----|-----------|
| `shipper_api_key` | API key Shipper merchant (key sandbox hanya berlaku di URL sandbox) |
| `shipper_base_url` | Sandbox `https://merchant-api-sandbox.shipper.id/v3`, production `https://merchant-api.shipper.id/v3`. `/v3` ditambahkan otomatis bila lupa — tanpa itu Shipper membalas 403 "Unauthorized Access" seolah API key salah |
| `shipper_origin_area_id` | ID area asal pengiriman (dari Shipper area database) |
| `active_couriers` | Array kurir yang aktif (JNE, SICEPAT, dll) |
| `shipping_insurance` | Bebankan biaya asuransi ke pembeli (lihat [Asuransi](#asuransi)) |
| `handling_fee` | Biaya handling tambahan |
| `internal_delivery_*` | Konfigurasi opsi antar toko sendiri |

---

## Flow: Kalkulasi Ongkir (Checkout)

```
Buyer pilih provinsi → kota → kecamatan → kelurahan (WilayahSelector)
→ Saat kelurahan dipilih: GET /checkout/shipper-area?village=&district=&city=
→ ShipperService::resolveAreaId() → area_id Shipper level kelurahan (lihat Shipper Area)
→ area_id kosong: tampilkan pesan "Kelurahan ini belum dikenali...", tarif tidak diambil
→ POST /checkout/shipping-rates (destination_area_id = area_id kelurahan)
→ CheckoutController@getShippingRates
→ ShipperService::getRates(origin, destination, weight, dimensions)
→ Hit Shipper API /v3/pricing/domestic
→ Return list kurir + harga ke frontend
→ Buyer pilih kurir → lanjut checkout
```

---

## Asuransi

**Order Shipper SELALU dibuat dengan `use_insurance: true`.** Ini bukan pilihan: kalau nilai
barang melewati threshold Shipper, `use_insurance: false` ditolak dengan error
`21018 — This order must use insurance.` (terverifikasi di sandbox, 14 Sep 2026).

Setting `shipping_insurance` karena itu **tidak** menentukan asuransi aktif atau tidak, tapi
**siapa yang menanggung biayanya** — diterapkan di `ShipperService::buyerPrice()`:

| `shipping_insurance` | Di atas threshold (`must_use_insurance: true`) | Di bawah threshold |
|---|---|---|
| `true` (pembeli menanggung) | `final_price` (asuransi sudah termasuk) | `final_price + insurance_fee` |
| `false` (toko menanggung) | `final_price - insurance_fee` | `final_price` |

Catatan penting dari respons pricing Shipper:
- Di atas threshold, `final_price` = `discounted_price` + `insurance_fee`.
- Di bawah threshold, `final_price` **tidak pernah** memuat asuransi. Biaya sebenarnya baru
  diketahui setelah order dibuat (`courier.insurance_amount`), makanya ditambahkan manual.
- Param `use_insurance` pada endpoint **pricing** tidak berpengaruh sama sekali — sudah diuji,
  hasilnya identik. Karena itu tidak dikirim.

Tes: `tests/Unit/ShipperBuyerPriceTest.php`.

---

## Flow: Buat Order Shipper

```
Admin konfirmasi order processing
→ POST /transactions/orders/{id}/create-shipper
→ OrderController@createShipperOrder
→ ShipperService::createOrder(order)
→ Hit Shipper API buat order pengiriman
→ Simpan shipper_order_id ke tabel orders
```

---

## Flow: Request Pickup

```
Admin lihat timeslot: GET /transactions/orders/{id}/pickup-timeslots
→ ShipperService::getPickupTimeslots()
→ Admin pilih timeslot
→ POST /transactions/orders/{id}/request-pickup
→ ShipperService::requestPickup(order, timeslot)
→ Update pickup_requested_at
```

---

## Flow: Batalkan Order

```
Admin klik "Batalkan Pesanan" (status pending/reviewing/paid/processing, atau bulk status)
→ OrderController::processStatusUpdate()
→ Jika order punya shipper_order_id (bukan internal):
    ShipperService::cancelOrder(id, catatan admin | "Dibatalkan oleh admin")
    → DELETE /v3/order/{id} body {"reason": ...}
    → Sukses bila data.cancel_order.cancel = true (dicatat Log::info "Shipper cancelOrder success")
    → Ditolak (25002 "Order Cannot Be Canceled"): cek tracking; kalau sudah 999 tetap dianggap sukses
    → Ditolak karena alasan lain: status lokal TIDAK berubah, admin melihat flash error dari Shipper
→ Status lokal → cancelled (stok, voucher, komisi affiliate di-rollback seperti biasa)
```

- Shipper order dibuat saat status `processing`, jadi tombol batal juga tersedia di status itu.
- `CreateShipperShipment` melewati order yang sudah `cancelled` (kalau dibatalkan saat job masih antre).
- Order yang sudah dibatalkan tidak bisa di-pickup lagi; Shipper mewajibkan order baru.
- Detail order Shipper menampilkan pembatalan di `shipment_status` ("Order Dibatalkan", `reason`, `updated_by` = akun pemilik API key).
  Field `is_active` tetap `true` setelah batal, jadi jangan dipakai sebagai penanda.

Referensi: [Cancel Order](https://logistics-docs.shipper.id/docs/cancel-order-1), [Order Cancellation](https://logistics-docs.shipper.id/docs/cancelled-order).

---

## Flow: Sync Tracking

```
Admin atau user trigger: POST /transactions/orders/{id}/sync-shipper
→ OrderController@syncShipper
→ ShipperService::syncTracking(order)
→ Hit Shipper API tracking endpoint
→ Update AWB, shipper status, tracking history
```

---

## Antar Toko (Internal Delivery)

Opsi pengiriman sendiri (tanpa Shipper) untuk area tertentu:
- Bisa dibatasi per kota atau semua area
- Biaya dan ETD dikonfigurasi manual di setelan
- Tampil sebagai opsi terpisah di checkout

---

## Shipper Area

Untuk cari area origin/destination:
- `GET /checkout/shipper-area?village=&district=&city=` → `{"area_id": "..."}` (kosong kalau tidak cocok).
  Dipakai `WilayahSelector` (Akun & Checkout) dan form order manual admin (`orders/Create.vue`),
  dipanggil saat **kelurahan** dipilih.
- `GET /settings/shipping/search-area` — dipakai admin setelan
- `ShipperService::searchArea(query)` → `GET /v3/location?keyword=` (maks. 10 hasil)

**Area ID wajib level kelurahan (`adm_level_5`).** Diuji di sandbox:

| Dikirim ke pricing | Hasil |
|---|---|
| `area_id` kelurahan | Tarif untuk tujuan yang benar |
| `suburb_id` kecamatan saja | Ditolak (31012) |
| ID kecamatan sebagai `area_id` | **Diterima** tapi dianggap kelurahan lain (491 Kebayoran Baru → Serahi, Kintamani) |

`ShipperService::resolveAreaId(village, district, city)`:
- Kata kunci `"<kelurahan> <kecamatan> <kota>"`, lalu `"<kelurahan> <kecamatan>"`. Kecamatan saja
  tidak cukup: 10 hasil teratas "Gambir" semuanya di Sumatera Utara.
- Hanya menerima hasil yang nama kelurahan, kecamatan, dan kota **sama persis** setelah dinormalisasi
  (huruf kecil, buang "Kota/Kabupaten/Kab/Administrasi/Adm", tanda baca, dan spasi). Nama dari API wilayah
  ("Kota Administrasi Jakarta Selatan", "Gegerkalong") dan Shipper ("Bogor, Kab.", "Geger Kalong") berbeda format.
- Tidak ada yang cocok → `null`. Jangan pakai hasil pertama; sebelum 29 Sep 2026 checkout memakai
  hasil pertama pencarian nama kecamatan, sehingga ongkir dan order Shipper bisa ke tujuan yang salah.

Alamat tersimpan (`addresses`) menyimpan `village` dan `shipper_area_id`. Alamat yang dibuat sebelum
29 Sep 2026 tidak punya `village` dan `shipper_area_id`-nya bisa salah; perbaiki dengan edit alamat
dan pilih ulang kecamatan → kelurahan.

---

## Webhook

Shipper mengirim update status ke `POST /webhooks/shipper`
(`ShipperWebhookController`, throttle 60/menit, tanpa auth — dicocokkan lewat
`shipper_order_id`).

| Kondisi | Response |
|---|---|
| Tanpa `tracking_id`/`order_id` dan `external_id` (ping registrasi) | `200 {"message":"OK"}` |
| Order tidak ada di DB | `200` + `Log::warning` |
| Order ditemukan & belum final | `200` + dispatch `SyncShipperOrderStatus` (butuh queue worker) |

URL didaftarkan manual di Shipper Dashboard (tidak ada endpoint API-nya):
`https://jayapc.com/webhooks/shipper`.

Payload yang dikirim (terverifikasi dari ping registrasi 14 Sep 2026): `auth`, `order_id`,
`tracking_id`, `order_tracking_id`, `external_id`, `event_name`, `status_date`, `internal`,
`external`, `internal_status`, `external_status`, `awb`. Perhatikan: **`order_id` adalah object ID
internal Shipper**, ID order yang kita simpan di `shipper_order_id` ada di **`tracking_id`**.
`awb` hanya dikirim kalau resi sudah terbit. `event_name` tidak ada di dokumentasi resmi.

Saat registrasi, Shipper mem-ping endpoint dengan payload berisi semua field bernilai `null`.
Karena itu handler **selalu** membalas 200 — membalas 4xx membuat registrasi ditolak dengan
pesan "endpoint tidak mendukung".

Event yang di-subscribe: **Shipping Status Changed** (opsional: AWB Created, AWB Failed).

Demo/uji di laptop: Shipper tidak bisa menjangkau `localhost`. Jalankan `composer dev`
(server + queue worker) lalu `cloudflared tunnel --url http://localhost:8000`, dan daftarkan
`https://<acak>.trycloudflare.com/webhooks/shipper` di dashboard sandbox. URL berubah tiap tunnel
dijalankan ulang.

Kalau webhook mati, status tetap ter-update lewat `shipper:sync` yang jalan tiap jam
(`routes/console.php`) — hanya tidak realtime.

### Mapping status

`ShipperService::mapShipperStatusCode()` — kode dari
[daftar resmi Shipper Status](https://logistics-docs.shipper.id/docs/shipper-external-status):

| Kode | Status order |
|---|---|
| 1000, 1001 | tidak berubah (masih persiapan) |
| 1010–1420 | `shipping` |
| 2000, 2010, 3000 | `completed` |
| 999 | `cancelled` |

1370 (Gagal Kirim) & 1380 (Paket Hilang/Rusak) status final di sisi Shipper, tapi sengaja
**tidak** ditutup otomatis — dibiarkan `shipping` + `Log::warning` supaya admin menangani
klaim/retur. Tidak ada kode ≥ 4000 di daftar Shipper.

---

## Hasil UAT

Form UAT V3 yang sudah diisi + bukti request/response ada di `docs/uat/`.

---

## Permission yang Dibutuhkan

| Aksi | Permission |
|------|-----------|
| Buat/sync order Shipper | `order-shipper` |
| Edit setelan pengiriman | `setting-shipping` |
