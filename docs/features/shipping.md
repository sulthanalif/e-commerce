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
| `shipper_api_key` | API key Shipper merchant |
| `shipper_origin_area_id` | ID area asal pengiriman (dari Shipper area database) |
| `active_couriers` | Array kurir yang aktif (JNE, SICEPAT, dll) |
| `shipping_insurance` | Bebankan biaya asuransi ke pembeli (lihat [Asuransi](#asuransi)) |
| `handling_fee` | Biaya handling tambahan |
| `internal_delivery_*` | Konfigurasi opsi antar toko sendiri |

---

## Flow: Kalkulasi Ongkir (Checkout)

```
Buyer input alamat pengiriman
→ POST /checkout/shipping-rates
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
- `GET /checkout/shipper-area` — dipakai checkout frontend
- `GET /settings/shipping/search-area` — dipakai admin setelan
- `ShipperService::searchArea(query)` → Hit Shipper API area endpoint

---

## Webhook

Shipper mengirim update status ke `POST /webhooks/shipper`
(`ShipperWebhookController`, throttle 60/menit, tanpa auth — dicocokkan lewat
`shipper_order_id`).

| Kondisi | Response |
|---|---|
| Tanpa `order_id` | `400` |
| `order_id` tidak ada di DB | `404 {"message":"Order not found"}` |
| Order ditemukan | `200 {"message":"OK"}` + dispatch `SyncShipperOrderStatus` |

URL didaftarkan manual di Shipper Dashboard (tidak ada endpoint API-nya):
`https://jayapc.com/webhooks/shipper`.

Kalau webhook mati, status tetap ter-update lewat `shipper:sync` yang jalan tiap jam
(`routes/console.php`) — hanya tidak realtime.

---

## Hasil UAT

Form UAT V3 yang sudah diisi + bukti request/response ada di `docs/uat/`.

---

## Permission yang Dibutuhkan

| Aksi | Permission |
|------|-----------|
| Buat/sync order Shipper | `order-shipper` |
| Edit setelan pengiriman | `setting-shipping` |
