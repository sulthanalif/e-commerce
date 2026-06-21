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
| `shipping_insurance` | Aktifkan asuransi otomatis |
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

## Permission yang Dibutuhkan

| Aksi | Permission |
|------|-----------|
| Buat/sync order Shipper | `order-shipper` |
| Edit setelan pengiriman | `setting-shipping` |
