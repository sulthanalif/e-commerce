---
name: test-transaksi-ecommerce
description: Testing alur transaksi lengkap e-commerce (c:\Projects\e-commerce) dari checkout user login & guest sampai status otomatis Shipper. Menggunakan php artisan tinker.
---

# Skill: Test Alur Transaksi

Kamu diminta untuk menjalankan test alur transaksi lengkap pada project e-commerce Laravel ini (c:\Projects\e-commerce).

## Gambaran Alur yang Ditest

```
[Checkout User Login]  [Checkout Guest]  [Checkout + Voucher Produk]  [Checkout + Voucher Ongkir]
       ↓                      ↓                      ↓                           ↓
  POST /checkout → Order (status: pending)
       ↓
  Upload payment proof → status: reviewing
       ↓
  Admin konfirmasi pembayaran → status: paid
       ↓
  Admin set processing → status: processing
       (trigger CreateShipperShipment job → buat order di Shipper)
       ↓
  Admin klik "Jemput Barang" → requestPickup ke Shipper API
       ↓
  Sync status otomatis dari Shipper → status: shipping → completed
       ↓
  Poin loyalitas diberikan (user login only)
```

---

## Langkah-Langkah yang Harus Dilakukan

### PERSIAPAN

Jalankan cek awal untuk memastikan semua data tersedia:

```php
// php artisan tinker
$sku  = \App\Models\ProductSku::where('stock', '>', 0)->with('product')->first();
$user = \App\Models\User::where('email', 'user@gmail.com')->first();
$admin= \App\Models\User::where('email', 'superadmin@gmail.com')->first();
$settings = \App\Models\StoreSetting::whereIn('key', [
    'shipper_origin_area_id','shipper_api_key','store_name','store_phone','store_address'
])->pluck('value','key');

echo "SKU      : " . ($sku ? $sku->sku_code . ' | Stok: ' . $sku->stock . ' | Harga: Rp ' . number_format($sku->price,0,',','.') : 'TIDAK ADA') . "\n";
echo "User     : " . ($user ? $user->name . ' (' . $user->email . ')' : 'TIDAK ADA') . "\n";
echo "Admin    : " . ($admin ? $admin->name : 'TIDAK ADA') . "\n";
echo "API Key  : " . (isset($settings['shipper_api_key']) ? substr($settings['shipper_api_key'],0,12) . '...' : 'TIDAK ADA') . "\n";
echo "Origin   : " . ($settings['shipper_origin_area_id'] ?? 'TIDAK ADA') . "\n";

// Cek stok cukup (butuh minimal 4: 2 test biasa + 2 test voucher)
if ($sku && $sku->stock < 4) {
    echo "\nWARNING: Stok kurang dari 4. Tambah stok dulu:\n";
    echo "  \App\Models\ProductSku::where('id', '{$sku->id}')->increment('stock', 4);\n";
}
```

Jika API key atau origin area ID tidak ada → set dulu via StoreSetting atau .env sebelum lanjut.

---

### TEST 1: CHECKOUT SEBAGAI USER LOGIN

**Langkah 1.1 - Cari destination area ID dari Shipper API:**

```php
$shipper = app(\App\Services\ShipperService::class);

// Cari area ID untuk kecamatan tujuan pengiriman
$destDistrict = 'Kebayoran Baru'; // ganti sesuai tujuan test
$areas = $shipper->searchArea($destDistrict);

if (empty($areas)) {
    echo "ERROR: Tidak bisa cari area '$destDistrict' dari Shipper API\n";
    return;
}

// Ambil area level terdalam (adm_level_5 jika ada, fallback ke level 4)
$best = collect($areas)->first(fn($a) => isset($a['adm_level_5'])) ?? $areas[0];
$destAreaId = (string) ($best['adm_level_5']['id'] ?? $best['adm_level_4']['id'] ?? $best['adm_level_cur']['id'] ?? '');
$destDisplay = $best['display_txt'] ?? '-';

echo "Destination Area ID : $destAreaId\n";
echo "Display             : $destDisplay\n";
```

**Langkah 1.2 - Cek tarif tersedia dan pilih kurir termurah:**

```php
$originAreaId = \App\Models\StoreSetting::where('key','shipper_origin_area_id')->value('value');

$rates = $shipper->getRates([
    'origin_area_id'      => $originAreaId,
    'destination_area_id' => $destAreaId,
    'weight'              => 0.5,   // 500g per item default
    'height'              => 10,
    'length'              => 10,
    'width'               => 10,
    'item_value'          => (int) \App\Models\ProductSku::where('stock', '>', 0)->value('price'),
]);

if (empty($rates)) {
    echo "ERROR: Tidak ada tarif tersedia untuk rute ini. Coba ganti destAreaId.\n";
    return;
}

// Urutkan dari termurah
usort($rates, fn($a,$b) => $a['price'] <=> $b['price']);

echo "\n=== TARIF TERSEDIA (urut termurah) ===\n";
foreach (array_slice($rates, 0, 5) as $i => $r) {
    echo sprintf("  [%d] %s %s | Rp %s | %s | rate_id: %s\n",
        $i+1,
        $r['courier'],
        $r['service'],
        number_format($r['price'],0,',','.'),
        $r['etd'],
        $r['service_code']
    );
}

// Pilih yang termurah dan cocok (bukan same-day, bukan trucking)
$chosen = collect($rates)->first(fn($r) =>
    ! in_array(strtolower($r['rate_type'] ?? ''), ['same-day','instant','trucking'])
) ?? $rates[0];

echo "\n>>> Dipilih: {$chosen['courier']} {$chosen['service']} | Rp " .
     number_format($chosen['price'],0,',','.') . " | {$chosen['etd']}\n";
echo "    rate_id: {$chosen['service_code']} | courier_code: {$chosen['courier_code']}\n";
```

**Langkah 1.3 - Buat address user dan order:**

```php
$user = \App\Models\User::where('email', 'user@gmail.com')->first();
$sku  = \App\Models\ProductSku::where('stock', '>', 0)->first();

// Buat atau update address user dengan shipper_area_id yang valid
$address = \App\Models\Address::updateOrCreate(
    ['user_id' => $user->id, 'label' => 'Test Address'],
    [
        'receiver_name'  => 'Test User',
        'receiver_phone' => '081234567890',
        'phone_number'   => '081234567890',
        'full_address'   => 'Jl. Test No. 123, Kebayoran Baru, Jakarta Selatan',
        'province'       => 'DKI Jakarta',
        'city'           => 'Jakarta Selatan',
        'district'       => $destDistrict,
        'postal_code'    => '12160',
        'shipper_area_id'=> $destAreaId,
        'is_default'     => true,
    ]
);

$orderService = app(\App\Services\OrderService::class);
$payload = [
    'cart_items'          => [['sku_id' => $sku->id, 'qty' => 1]],
    'receiver_name'       => 'Test User Login',
    'receiver_phone'      => '081234567890',
    'shipping_address'    => $address->full_address,
    'shipping_cost'       => $chosen['price'],
    'courier'             => $chosen['courier_code'],
    'courier_service'     => $chosen['service'],
    'estimated_days'      => $chosen['etd'],
    'shipper_rate_id'     => $chosen['service_code'],
    'destination_area_id' => $destAreaId,
    'payment_method'      => 'bank_transfer',
    'notes'               => 'Test order dari skill test-transaksi (user login)',
];

$stockBefore = $sku->fresh()->stock;
$order = $orderService->createFromCheckout($payload, $user->id);
$stockAfter  = $sku->fresh()->stock;

echo "\n=== ORDER DIBUAT (USER LOGIN) ===\n";
echo "Order Number             : {$order->order_number}\n";
echo "Status                   : {$order->status}\n";
echo "Total Produk             : Rp " . number_format($order->total_product_price, 0, ',', '.') . "\n";
echo "Ongkir                   : Rp " . number_format($order->shipping_cost, 0, ',', '.') . "\n";
echo "Grand Total              : Rp " . number_format($order->grand_total, 0, ',', '.') . "\n";
echo "Kurir                    : {$order->courier} {$order->courier_service}\n";
echo "shipper_destination_area : {$order->shipper_destination_area_id}\n";
echo "shipper_rate_id          : {$order->shipper_rate_id}\n";
echo "Stok sebelum             : $stockBefore → sesudah: $stockAfter (berkurang " . ($stockBefore - $stockAfter) . ")\n";
```

**Langkah 1.4 - Upload payment proof + konfirmasi admin (paid):**

```php
$admin = \App\Models\User::where('email', 'superadmin@gmail.com')->first();

$order->update(['payment_proof' => 'test-proof-user.jpg']);
$orderService->updateStatus($order, 'reviewing', 'Test: bukti bayar diunggah', $user->id);
$order->refresh();
echo "Status setelah upload proof : {$order->status}\n";

$orderService->updateStatus($order, 'paid', 'Test: pembayaran dikonfirmasi admin', $admin->id);
$order->refresh();
echo "Status setelah konfirmasi   : {$order->status}\n";
echo "Paid at                     : {$order->paid_at}\n";
```

**Langkah 1.5 - Admin set processing → CreateShipperShipment job:**

```php
$orderService->updateStatus($order, 'processing', 'Test: order diproses', $admin->id);
$order->refresh();
echo "Status setelah processing : {$order->status}\n";
echo "Processed at              : {$order->processed_at}\n";

// CATATAN: Job CreateShipperShipment di-dispatch di OrderController, bukan OrderService.
// Saat test via tinker (bypass controller), job harus di-dispatch manual.
// Lihat REKOMENDASI #1 di akhir file untuk detail bug ini.
$order->refresh();
if ($order->shipper_order_id) {
    echo "\n>>> Shipper Order ID : {$order->shipper_order_id}\n";
    echo ">>> AWB              : " . ($order->shipper_awb ?? 'belum ada') . "\n";
} else {
    echo "\nShipper Order ID belum ada, dispatch manual (bug: job seharusnya jalan otomatis)...\n";
    try {
        $order->load('items', 'address');
        $result = $shipper->createOrderForOrder($order);
        echo "Shipper result: " . json_encode($result) . "\n";
        if ($result['success'] ?? false) {
            $order->update([
                'shipper_order_id' => $result['order_id'],
                'shipper_awb'      => $result['awb'] ?? null,
                'tracking_number'  => $result['awb'] ?? $order->tracking_number,
            ]);
            $order->refresh();
            echo ">>> Shipper Order ID : {$order->shipper_order_id}\n";
        } else {
            echo "ERROR: {$result['message']}\n";
            echo "DIAGNOSIS: Cek apakah shipper_destination_area_id ({$order->shipper_destination_area_id}) valid dan tarif tersedia.\n";
        }
    } catch (\Exception $e) {
        echo "EXCEPTION: " . $e->getMessage() . "\n";
    }
}
```

**Langkah 1.6 - Admin klik "Jemput Barang" (requestPickup):**

```php
$order->refresh();

if (! $order->shipper_order_id) {
    echo "\nSKIP pickup: tidak ada shipper_order_id\n";
} else {
    echo "\n=== SIMULASI ADMIN KLIK 'JEMPUT BARANG' ===\n";

    $slots = $shipper->getPickupTimeslots();
    if (! empty($slots)) {
        $slot = $slots[0];
        echo "Timeslot pertama tersedia: {$slot['start_time']} - {$slot['end_time']}\n";
        $pickupResult = $shipper->requestPickup(
            $order->shipper_order_id,
            $slot['start_time'],
            $slot['end_time']
        );
    } else {
        echo "Tidak ada timeslot, pakai pickup tanpa jadwal\n";
        $pickupResult = $shipper->requestPickup($order->shipper_order_id);
    }

    if ($pickupResult['success'] ?? false) {
        echo ">>> Pickup berhasil diajukan!\n";
        echo "    Pickup Code  : " . ($pickupResult['pickup_code'] ?? '-') . "\n";
        echo "    Pickup Time  : " . ($pickupResult['pickup_time'] ?? '-') . "\n";
        echo "    Is Activate  : " . (($pickupResult['is_activate'] ?? false) ? 'true' : 'false') . "\n";
    } else {
        echo "ERROR pickup: " . ($pickupResult['message'] ?? 'unknown') . "\n";
    }
}
```

**Langkah 1.7 - Sync status otomatis dari Shipper:**

```php
$order->refresh();

if ($order->shipper_order_id) {
    echo "\n=== SYNC STATUS DARI SHIPPER ===\n";

    \App\Jobs\SyncShipperOrderStatus::dispatchSync($order->id);
    $order->refresh();

    echo "Status sekarang  : {$order->status}\n";
    echo "AWB              : " . ($order->shipper_awb ?? '-') . "\n";

    $events = is_array($order->shipper_tracking_events) ? $order->shipper_tracking_events :
              (json_decode($order->shipper_tracking_events, true) ?? []);
    echo "Tracking events  : " . count($events) . " event(s)\n";
    foreach (array_slice($events, 0, 3) as $ev) {
        echo "  [{$ev['timestamp']}] {$ev['status_name']} - {$ev['logistic_status']}\n";
    }

    $detail = $shipper->getOrderDetail($order->shipper_order_id);
    echo "\nStatus di Shipper API   : " . ($detail['status']['name'] ?? '-') . "\n";
    echo "AWB di Shipper API      : " . ($detail['awb_number'] ?? '-') . "\n";
} else {
    echo "\nSKIP sync: tidak ada shipper_order_id\n";
    echo "Simulasi status 'shipping' dan 'completed' secara manual...\n";

    $orderService->updateStatus($order, 'shipping', 'Test: order dikirim (simulasi)', $admin->id);
    $order->refresh();
    echo "Status: {$order->status} | Shipped at: {$order->shipped_at}\n";

    $orderService->updateStatus($order, 'completed', 'Test: order selesai (simulasi)', $admin->id);
    $order->refresh();
    echo "Status: {$order->status} | Completed at: {$order->completed_at}\n";
}
```

**Langkah 1.8 - Verifikasi poin loyalitas (user login):**

```php
$order->refresh();
// Poin hanya diberikan saat status = completed
if ($order->status === 'completed') {
    $pointRecord = \App\Models\UserPoint::where('order_id', $order->id)->where('type', 'earn')->first();
    $expectedPoints = (int) floor(((float) $order->grand_total) / \App\Services\PointService::RUPIAH_PER_POINT);

    echo "\n=== VERIFIKASI POIN LOYALITAS ===\n";
    if ($pointRecord) {
        echo "Poin diberikan    : {$pointRecord->points} poin\n";
        echo "Poin diharapkan   : $expectedPoints poin (grand_total / Rp 10.000)\n";
        echo "Status            : " . ($pointRecord->points === $expectedPoints ? 'BENAR' : 'SALAH - PERLU DICEK') . "\n";
    } else {
        echo "WARNING: UserPoint record tidak ditemukan. Poin tidak diberikan.\n";
        echo "         Expected: $expectedPoints poin untuk grand_total Rp " . number_format($order->grand_total,0,',','.') . "\n";
    }
} else {
    echo "\nSKIP cek poin: status belum 'completed' ({$order->status})\n";
}

// Tampilkan history lengkap
echo "\n=== STATUS HISTORY (USER LOGIN) ===\n";
foreach ($order->statusHistories()->orderBy('created_at')->get() as $h) {
    echo "  [{$h->created_at->format('H:i:s')}] {$h->status}" .
         ($h->note ? " - {$h->note}" : '') . "\n";
}
echo "\nORDER USER LOGIN: SELESAI\n";
echo "Order ID: {$order->id} | Order Number: {$order->order_number}\n";
```

---

### TEST 2: CHECKOUT SEBAGAI GUEST

**Langkah 2.1 - Buat order sebagai guest (pakai tarif dan area yang sudah dicari di Test 1):**

```php
// Variabel $destAreaId, $chosen, $orderService, $admin, $shipper sudah ada dari Test 1
// Jika test ini dijalankan terpisah, ulangi Langkah 1.1 dan 1.2 dulu

$sku = \App\Models\ProductSku::where('stock', '>', 0)->first();

$guestPayload = [
    'cart_items'          => [['sku_id' => $sku->id, 'qty' => 1]],
    'guest_email'         => 'guest.test@example.com',
    'receiver_name'       => 'Guest Tester',
    'receiver_phone'      => '089876543210',
    'shipping_address'    => 'Jl. Guest No. 456, Kebayoran Baru, Jakarta Selatan',
    'shipping_cost'       => $chosen['price'],
    'courier'             => $chosen['courier_code'],
    'courier_service'     => $chosen['service'],
    'estimated_days'      => $chosen['etd'],
    'shipper_rate_id'     => $chosen['service_code'],
    'destination_area_id' => $destAreaId,
    'payment_method'      => 'bank_transfer',
    'notes'               => 'Test order dari skill test-transaksi (guest)',
];

$guestOrder = $orderService->createFromCheckout($guestPayload, null); // userId = null

echo "\n=== ORDER DIBUAT (GUEST) ===\n";
echo "Order Number             : {$guestOrder->order_number}\n";
echo "Guest Email              : {$guestOrder->guest_email}\n";
echo "Status                   : {$guestOrder->status}\n";
echo "Grand Total              : Rp " . number_format($guestOrder->grand_total, 0, ',', '.') . "\n";
echo "User ID                  : " . ($guestOrder->user_id ?? 'NULL (guest)') . "\n";
echo "shipper_destination_area : {$guestOrder->shipper_destination_area_id}\n";
```

**Langkah 2.2 - Flow lengkap admin untuk guest order:**

```php
$guestOrder->update(['payment_proof' => 'test-proof-guest.jpg']);
$orderService->updateStatus($guestOrder, 'reviewing',   'Test guest: bukti bayar',              null);
$orderService->updateStatus($guestOrder, 'paid',        'Test guest: pembayaran dikonfirmasi',  $admin->id);
$orderService->updateStatus($guestOrder, 'processing',  'Test guest: diproses',                $admin->id);

$guestOrder->refresh();
if (! $guestOrder->shipper_order_id) {
    $guestOrder->load('items', 'address');
    $result = $shipper->createOrderForOrder($guestOrder);
    if ($result['success'] ?? false) {
        $guestOrder->update(['shipper_order_id' => $result['order_id'], 'shipper_awb' => $result['awb'] ?? null]);
        $guestOrder->refresh();
    }
}

if ($guestOrder->shipper_order_id) {
    echo "Shipper Order ID : {$guestOrder->shipper_order_id}\n";
    $pr = $shipper->requestPickup($guestOrder->shipper_order_id);
    echo "Pickup result    : " . (($pr['success'] ?? false) ? 'OK - is_activate: ' . (($pr['is_activate'] ?? false) ? 'true' : 'false') : 'GAGAL: ' . ($pr['message'] ?? '')) . "\n";
    \App\Jobs\SyncShipperOrderStatus::dispatchSync($guestOrder->id);
    $guestOrder->refresh();
    echo "Status setelah sync : {$guestOrder->status}\n";
} else {
    $orderService->updateStatus($guestOrder, 'shipping',   'Test guest: dikirim (simulasi)',  $admin->id);
    $orderService->updateStatus($guestOrder, 'completed',  'Test guest: selesai (simulasi)',  $admin->id);
    $guestOrder->refresh();
    echo "Status final : {$guestOrder->status}\n";
}

// Guest tidak dapat poin — verifikasi tidak ada UserPoint dibuat
$guestPoint = \App\Models\UserPoint::where('order_id', $guestOrder->id)->first();
echo "Poin guest   : " . ($guestPoint ? 'ADA (BUG!)' : 'Tidak ada (benar)') . "\n";

echo "\n=== STATUS HISTORY (GUEST) ===\n";
foreach ($guestOrder->statusHistories()->orderBy('created_at')->get() as $h) {
    echo "  [{$h->created_at->format('H:i:s')}] {$h->status}" .
         ($h->note ? " - {$h->note}" : '') . "\n";
}
echo "\nORDER GUEST: SELESAI\n";
```

---

### TEST 3: CHECKOUT DENGAN VOUCHER

#### Langkah 3.1 - Buat test vouchers

```php
// Buat 3 voucher test: produk (%), produk (fixed), dan ongkir (gratis penuh)
// Hapus dulu jika sudah ada dari run sebelumnya
\App\Models\Voucher::whereIn('code', ['TESTPRODUKPERSEN', 'TESTPRODUKFIXED', 'TESTONGKIRGRATIS', 'TESTONGKIRPERSEN'])->delete();

$voucherProdukPersen = \App\Models\Voucher::create([
    'code'           => 'TESTPRODUKPERSEN',
    'name'           => 'Test Diskon Produk 10%',
    'description'    => 'Test voucher - diskon produk 10 persen, maksimal Rp 100.000',
    'type'           => 'product_discount',   // potongan dari subtotal produk
    'discount_type'  => 'percentage',          // persen
    'discount_value' => 10,                    // 10%
    'max_discount'   => 100000,                // cap Rp 100.000
    'min_order'      => 0,
    'quota'          => 10,
    'used_count'     => 0,
    'per_user_limit' => 0,
    'start_date'     => now()->subDay(),
    'end_date'       => now()->addYear(),
    'is_active'      => true,
    'never_ordered'  => false,
]);

$voucherProdukFixed = \App\Models\Voucher::create([
    'code'           => 'TESTPRODUKFIXED',
    'name'           => 'Test Diskon Produk Rp 50.000',
    'description'    => 'Test voucher - potongan harga produk Rp 50.000 (fixed)',
    'type'           => 'product_discount',
    'discount_type'  => 'fixed',               // nominal tetap
    'discount_value' => 50000,                 // Rp 50.000
    'max_discount'   => null,
    'min_order'      => 100000,                // minimal order Rp 100.000
    'quota'          => 10,
    'used_count'     => 0,
    'per_user_limit' => 0,
    'start_date'     => now()->subDay(),
    'end_date'       => now()->addYear(),
    'is_active'      => true,
    'never_ordered'  => false,
]);

$voucherOngkirGratis = \App\Models\Voucher::create([
    'code'           => 'TESTONGKIRGRATIS',
    'name'           => 'Test Gratis Ongkir',
    'description'    => 'Test voucher - gratis ongkir penuh (shipping_discount, fixed, value=0)',
    'type'           => 'shipping_discount',   // potongan dari ongkos kirim
    'discount_type'  => 'fixed',               // nilai tetap
    'discount_value' => 0,                     // 0 = gratis ongkir penuh (lihat Voucher::calculateDiscount)
    'max_discount'   => null,
    'min_order'      => 0,
    'quota'          => 10,
    'used_count'     => 0,
    'per_user_limit' => 0,
    'start_date'     => now()->subDay(),
    'end_date'       => now()->addYear(),
    'is_active'      => true,
    'never_ordered'  => false,
]);

$voucherOngkirPersen = \App\Models\Voucher::create([
    'code'           => 'TESTONGKIRPERSEN',
    'name'           => 'Test Diskon Ongkir 50%',
    'description'    => 'Test voucher - diskon ongkir 50 persen, maksimal Rp 50.000',
    'type'           => 'shipping_discount',
    'discount_type'  => 'percentage',           // persen dari ongkir
    'discount_value' => 50,                     // 50%
    'max_discount'   => 50000,                  // cap Rp 50.000
    'min_order'      => 0,
    'quota'          => 10,
    'used_count'     => 0,
    'per_user_limit' => 0,
    'start_date'     => now()->subDay(),
    'end_date'       => now()->addYear(),
    'is_active'      => true,
    'never_ordered'  => false,
]);

echo "Voucher test dibuat:\n";
echo "  [1] {$voucherProdukPersen->code} - {$voucherProdukPersen->name}\n";
echo "  [2] {$voucherProdukFixed->code} - {$voucherProdukFixed->name}\n";
echo "  [3] {$voucherOngkirGratis->code} - {$voucherOngkirGratis->name}\n";
echo "  [4] {$voucherOngkirPersen->code} - {$voucherOngkirPersen->name}\n";
```

---

#### Langkah 3.2 - Checkout + Voucher Produk Persentase (10%)

```php
$sku          = \App\Models\ProductSku::where('stock', '>', 0)->first();
$user         = \App\Models\User::where('email', 'user@gmail.com')->first();
$orderService = app(\App\Services\OrderService::class);

// Hitung ekspektasi manual sebelum checkout
$subtotalExpected    = (float) $sku->price;
$discountExpected    = min(round($subtotalExpected * 0.10), 100000); // 10%, cap 100k
$shippingExpected    = (float) $chosen['price'];
$grandTotalExpected  = $subtotalExpected - $discountExpected + $shippingExpected;

echo "=== EKSPEKTASI KALKULASI (VOUCHER PRODUK 10%) ===\n";
echo "Subtotal produk  : Rp " . number_format($subtotalExpected, 0, ',', '.') . "\n";
echo "Diskon (10%)     : Rp " . number_format($discountExpected, 0, ',', '.') . " (cap Rp 100.000)\n";
echo "Ongkir           : Rp " . number_format($shippingExpected, 0, ',', '.') . "\n";
echo "Grand Total exp  : Rp " . number_format($grandTotalExpected, 0, ',', '.') . "\n";

$usedCountBefore = $voucherProdukPersen->fresh()->used_count;
$usageBefore     = \App\Models\VoucherUsage::where('voucher_id', $voucherProdukPersen->id)->count();

$orderVP = $orderService->createFromCheckout([
    'cart_items'          => [['sku_id' => $sku->id, 'qty' => 1]],
    'receiver_name'       => 'Test Voucher Produk Persen',
    'receiver_phone'      => '081234567890',
    'shipping_address'    => 'Jl. Test Voucher No.1',
    'shipping_cost'       => $chosen['price'],
    'courier'             => $chosen['courier_code'],
    'courier_service'     => $chosen['service'],
    'estimated_days'      => $chosen['etd'],
    'shipper_rate_id'     => $chosen['service_code'],
    'destination_area_id' => $destAreaId,
    'payment_method'      => 'bank_transfer',
    'voucher_code'        => 'TESTPRODUKPERSEN',  // ← voucher produk di slot yang benar
    'notes'               => 'Test order dari skill test-transaksi (voucher produk %)',
], $user->id);

$voucherProdukPersen->refresh();
$usageCurrent = \App\Models\VoucherUsage::where('voucher_id', $voucherProdukPersen->id)->where('order_id', $orderVP->id)->first();

echo "\n=== HASIL ORDER (VOUCHER PRODUK 10%) ===\n";
echo "Order Number         : {$orderVP->order_number}\n";
echo "voucher_code         : {$orderVP->voucher_code}\n";
echo "voucher_discount     : Rp " . number_format($orderVP->voucher_discount, 0, ',', '.') .
     " (exp: Rp " . number_format($discountExpected, 0, ',', '.') . ") " .
     ((float)$orderVP->voucher_discount === (float)$discountExpected ? '✓ BENAR' : '✗ SALAH') . "\n";
echo "shipping_voucher     : " . ($orderVP->shipping_voucher_code ?? 'NULL (benar, tidak dipakai)') . "\n";
echo "shipping_cost        : Rp " . number_format($orderVP->shipping_cost, 0, ',', '.') .
     " (exp: Rp " . number_format($shippingExpected, 0, ',', '.') . ") " .
     ((float)$orderVP->shipping_cost === (float)$shippingExpected ? '✓ BENAR' : '✗ SALAH') . "\n";
echo "grand_total          : Rp " . number_format($orderVP->grand_total, 0, ',', '.') .
     " (exp: Rp " . number_format($grandTotalExpected, 0, ',', '.') . ") " .
     (abs((float)$orderVP->grand_total - $grandTotalExpected) < 1 ? '✓ BENAR' : '✗ SALAH') . "\n";
echo "VoucherUsage dibuat  : " . ($usageCurrent ? '✓ ADA (discount: Rp ' . number_format($usageCurrent->discount_applied,0,',','.') . ')' : '✗ TIDAK ADA (BUG)') . "\n";
echo "used_count bertambah : {$usedCountBefore} → {$voucherProdukPersen->used_count} " .
     ($voucherProdukPersen->used_count === $usedCountBefore + 1 ? '✓ BENAR' : '✗ SALAH') . "\n";
```

---

#### Langkah 3.3 - Checkout + Voucher Produk Fixed (Rp 50.000)

```php
$subtotalFixed    = (float) $sku->fresh()->stock > 0 ? (float) \App\Models\ProductSku::where('stock', '>', 0)->value('price') : (float) $sku->price;
$discountFixed    = min(50000, $subtotalFixed); // fixed Rp 50.000, tidak boleh melebihi subtotal
$grandTotalFixed  = $subtotalFixed - $discountFixed + (float) $chosen['price'];

echo "=== EKSPEKTASI (VOUCHER PRODUK FIXED Rp 50.000) ===\n";
echo "Subtotal   : Rp " . number_format($subtotalFixed, 0, ',', '.') . "\n";
echo "Diskon     : Rp " . number_format($discountFixed, 0, ',', '.') . "\n";
echo "Grand Total: Rp " . number_format($grandTotalFixed, 0, ',', '.') . "\n";

$sku = \App\Models\ProductSku::where('stock', '>', 0)->first();
$orderVPF = $orderService->createFromCheckout([
    'cart_items'          => [['sku_id' => $sku->id, 'qty' => 1]],
    'receiver_name'       => 'Test Voucher Produk Fixed',
    'receiver_phone'      => '081234567890',
    'shipping_address'    => 'Jl. Test Voucher No.2',
    'shipping_cost'       => $chosen['price'],
    'courier'             => $chosen['courier_code'],
    'courier_service'     => $chosen['service'],
    'estimated_days'      => $chosen['etd'],
    'shipper_rate_id'     => $chosen['service_code'],
    'destination_area_id' => $destAreaId,
    'payment_method'      => 'bank_transfer',
    'voucher_code'        => 'TESTPRODUKFIXED',
    'notes'               => 'Test order dari skill test-transaksi (voucher produk fixed)',
], $user->id);

echo "\n=== HASIL (VOUCHER PRODUK FIXED) ===\n";
echo "voucher_discount : Rp " . number_format($orderVPF->voucher_discount, 0, ',', '.') .
     " (exp: Rp " . number_format($discountFixed, 0, ',', '.') . ") " .
     (abs((float)$orderVPF->voucher_discount - $discountFixed) < 1 ? '✓ BENAR' : '✗ SALAH') . "\n";
echo "grand_total      : Rp " . number_format($orderVPF->grand_total, 0, ',', '.') .
     " (exp: Rp " . number_format($grandTotalFixed, 0, ',', '.') . ") " .
     (abs((float)$orderVPF->grand_total - $grandTotalFixed) < 1 ? '✓ BENAR' : '✗ SALAH') . "\n";
```

---

#### Langkah 3.4 - Checkout + Voucher Ongkir Gratis

```php
// Voucher gratis ongkir: type=shipping_discount, discount_type=fixed, discount_value=0
// Logika di Voucher::calculateDiscount(): jika fixed && value<=0 → return full shippingCost

$sku           = \App\Models\ProductSku::where('stock', '>', 0)->first();
$subtotalOngkir = (float) $sku->price;
$originalOngkir = (float) $chosen['price'];
$discountOngkir = $originalOngkir; // gratis penuh
$grandTotalOngkir = $subtotalOngkir + 0; // ongkir = 0 setelah diskon

echo "=== EKSPEKTASI (VOUCHER GRATIS ONGKIR) ===\n";
echo "Subtotal produk   : Rp " . number_format($subtotalOngkir, 0, ',', '.') . "\n";
echo "Ongkir asli       : Rp " . number_format($originalOngkir, 0, ',', '.') . "\n";
echo "Diskon ongkir     : Rp " . number_format($discountOngkir, 0, ',', '.') . " (gratis penuh)\n";
echo "Ongkir final      : Rp 0\n";
echo "Grand Total exp   : Rp " . number_format($grandTotalOngkir, 0, ',', '.') . "\n";

$usedCountOngkirBefore = $voucherOngkirGratis->fresh()->used_count;

$orderVO = $orderService->createFromCheckout([
    'cart_items'            => [['sku_id' => $sku->id, 'qty' => 1]],
    'receiver_name'         => 'Test Voucher Ongkir Gratis',
    'receiver_phone'        => '081234567890',
    'shipping_address'      => 'Jl. Test Voucher No.3',
    'shipping_cost'         => $chosen['price'],
    'courier'               => $chosen['courier_code'],
    'courier_service'       => $chosen['service'],
    'estimated_days'        => $chosen['etd'],
    'shipper_rate_id'       => $chosen['service_code'],
    'destination_area_id'   => $destAreaId,
    'payment_method'        => 'bank_transfer',
    'shipping_voucher_code' => 'TESTONGKIRGRATIS',  // ← voucher ongkir di slot yang benar
    'notes'                 => 'Test order dari skill test-transaksi (voucher ongkir gratis)',
], $user->id);

$voucherOngkirGratis->refresh();
$usageOngkir = \App\Models\VoucherUsage::where('voucher_id', $voucherOngkirGratis->id)->where('order_id', $orderVO->id)->first();

echo "\n=== HASIL ORDER (VOUCHER GRATIS ONGKIR) ===\n";
echo "shipping_voucher_code     : {$orderVO->shipping_voucher_code}\n";
echo "shipping_voucher_discount : Rp " . number_format($orderVO->shipping_voucher_discount, 0, ',', '.') .
     " (exp: Rp " . number_format($discountOngkir, 0, ',', '.') . ") " .
     (abs((float)$orderVO->shipping_voucher_discount - $discountOngkir) < 1 ? '✓ BENAR' : '✗ SALAH') . "\n";
echo "shipping_cost (final)     : Rp " . number_format($orderVO->shipping_cost, 0, ',', '.') .
     " (exp: Rp 0) " .
     ((float)$orderVO->shipping_cost === 0.0 ? '✓ BENAR' : '✗ SALAH') . "\n";
echo "voucher_code (produk)     : " . ($orderVO->voucher_code ?? 'NULL (benar, tidak dipakai)') . "\n";
echo "grand_total               : Rp " . number_format($orderVO->grand_total, 0, ',', '.') .
     " (exp: Rp " . number_format($grandTotalOngkir, 0, ',', '.') . ") " .
     (abs((float)$orderVO->grand_total - $grandTotalOngkir) < 1 ? '✓ BENAR' : '✗ SALAH') . "\n";
echo "VoucherUsage ongkir       : " . ($usageOngkir ? '✓ ADA' : '✗ TIDAK ADA (BUG)') . "\n";
echo "used_count ongkir         : {$usedCountOngkirBefore} → {$voucherOngkirGratis->used_count} " .
     ($voucherOngkirGratis->used_count === $usedCountOngkirBefore + 1 ? '✓ BENAR' : '✗ SALAH') . "\n";
```

---

#### Langkah 3.5 - Checkout + Voucher Ongkir Persentase (50%, max Rp 50.000)

```php
$sku              = \App\Models\ProductSku::where('stock', '>', 0)->first();
$originalOngkir2  = (float) $chosen['price'];
$discountOngkir2  = min(round($originalOngkir2 * 0.50), 50000); // 50%, cap 50k
$ongkirFinal2     = max(0, $originalOngkir2 - $discountOngkir2);
$grandTotalOngkir2 = (float) $sku->price + $ongkirFinal2;

echo "=== EKSPEKTASI (VOUCHER ONGKIR 50%, max 50rb) ===\n";
echo "Ongkir asli    : Rp " . number_format($originalOngkir2, 0, ',', '.') . "\n";
echo "Diskon (50%)   : Rp " . number_format($discountOngkir2, 0, ',', '.') . "\n";
echo "Ongkir final   : Rp " . number_format($ongkirFinal2, 0, ',', '.') . "\n";
echo "Grand Total exp: Rp " . number_format($grandTotalOngkir2, 0, ',', '.') . "\n";

$orderVOP = $orderService->createFromCheckout([
    'cart_items'            => [['sku_id' => $sku->id, 'qty' => 1]],
    'receiver_name'         => 'Test Voucher Ongkir Persen',
    'receiver_phone'        => '081234567890',
    'shipping_address'      => 'Jl. Test Voucher No.4',
    'shipping_cost'         => $chosen['price'],
    'courier'               => $chosen['courier_code'],
    'courier_service'       => $chosen['service'],
    'estimated_days'        => $chosen['etd'],
    'shipper_rate_id'       => $chosen['service_code'],
    'destination_area_id'   => $destAreaId,
    'payment_method'        => 'bank_transfer',
    'shipping_voucher_code' => 'TESTONGKIRPERSEN',
    'notes'                 => 'Test order dari skill test-transaksi (voucher ongkir %)',
], $user->id);

echo "\n=== HASIL (VOUCHER ONGKIR 50%) ===\n";
echo "shipping_voucher_discount : Rp " . number_format($orderVOP->shipping_voucher_discount, 0, ',', '.') .
     " (exp: Rp " . number_format($discountOngkir2, 0, ',', '.') . ") " .
     (abs((float)$orderVOP->shipping_voucher_discount - $discountOngkir2) < 1 ? '✓ BENAR' : '✗ SALAH') . "\n";
echo "shipping_cost (final)     : Rp " . number_format($orderVOP->shipping_cost, 0, ',', '.') .
     " (exp: Rp " . number_format($ongkirFinal2, 0, ',', '.') . ") " .
     (abs((float)$orderVOP->shipping_cost - $ongkirFinal2) < 1 ? '✓ BENAR' : '✗ SALAH') . "\n";
echo "grand_total               : Rp " . number_format($orderVOP->grand_total, 0, ',', '.') .
     " (exp: Rp " . number_format($grandTotalOngkir2, 0, ',', '.') . ") " .
     (abs((float)$orderVOP->grand_total - $grandTotalOngkir2) < 1 ? '✓ BENAR' : '✗ SALAH') . "\n";
```

---

#### Langkah 3.6 - Checkout + Kedua Voucher Sekaligus

```php
$sku               = \App\Models\ProductSku::where('stock', '>', 0)->first();
$subtotalDual      = (float) $sku->price;
$discProdukDual    = min(round($subtotalDual * 0.10), 100000); // voucher produk 10%
$ongkirDual        = (float) $chosen['price'];
$discOngkirDual    = $ongkirDual; // gratis ongkir penuh
$grandTotalDual    = $subtotalDual - $discProdukDual + 0; // ongkir 0

echo "=== EKSPEKTASI (KEDUA VOUCHER) ===\n";
echo "Subtotal           : Rp " . number_format($subtotalDual, 0, ',', '.') . "\n";
echo "Diskon produk 10%  : Rp " . number_format($discProdukDual, 0, ',', '.') . "\n";
echo "Diskon ongkir gratis: Rp " . number_format($discOngkirDual, 0, ',', '.') . "\n";
echo "Grand Total exp    : Rp " . number_format($grandTotalDual, 0, ',', '.') . "\n";

$orderVDual = $orderService->createFromCheckout([
    'cart_items'            => [['sku_id' => $sku->id, 'qty' => 1]],
    'receiver_name'         => 'Test Kedua Voucher',
    'receiver_phone'        => '081234567890',
    'shipping_address'      => 'Jl. Test Voucher No.5',
    'shipping_cost'         => $chosen['price'],
    'courier'               => $chosen['courier_code'],
    'courier_service'       => $chosen['service'],
    'estimated_days'        => $chosen['etd'],
    'shipper_rate_id'       => $chosen['service_code'],
    'destination_area_id'   => $destAreaId,
    'payment_method'        => 'bank_transfer',
    'voucher_code'          => 'TESTPRODUKPERSEN',   // slot 1: produk
    'shipping_voucher_code' => 'TESTONGKIRGRATIS',   // slot 2: ongkir
    'notes'                 => 'Test order dari skill test-transaksi (kedua voucher)',
], $user->id);

$usagesDual = \App\Models\VoucherUsage::where('order_id', $orderVDual->id)->count();

echo "\n=== HASIL (KEDUA VOUCHER) ===\n";
echo "voucher_code              : {$orderVDual->voucher_code}\n";
echo "voucher_discount          : Rp " . number_format($orderVDual->voucher_discount, 0, ',', '.') .
     " " . (abs((float)$orderVDual->voucher_discount - $discProdukDual) < 1 ? '✓' : '✗ SALAH') . "\n";
echo "shipping_voucher_code     : {$orderVDual->shipping_voucher_code}\n";
echo "shipping_voucher_discount : Rp " . number_format($orderVDual->shipping_voucher_discount, 0, ',', '.') .
     " " . (abs((float)$orderVDual->shipping_voucher_discount - $discOngkirDual) < 1 ? '✓' : '✗ SALAH') . "\n";
echo "shipping_cost (final)     : Rp " . number_format($orderVDual->shipping_cost, 0, ',', '.') .
     " " . ((float)$orderVDual->shipping_cost === 0.0 ? '✓' : '✗ SALAH') . "\n";
echo "grand_total               : Rp " . number_format($orderVDual->grand_total, 0, ',', '.') .
     " (exp: Rp " . number_format($grandTotalDual, 0, ',', '.') . ") " .
     (abs((float)$orderVDual->grand_total - $grandTotalDual) < 1 ? '✓ BENAR' : '✗ SALAH') . "\n";
echo "VoucherUsage records      : $usagesDual (exp: 2) " . ($usagesDual === 2 ? '✓' : '✗ SALAH') . "\n";
```

---

#### Langkah 3.7 - Negative Cases (Validasi Voucher)

```php
echo "\n=== NEGATIVE CASES ===\n";
$voucherSvc  = app(\App\Services\VoucherService::class);
$subtotalTest = (float) \App\Models\ProductSku::where('stock', '>', 0)->value('price');

// Case A: Kode voucher tidak ada
$r = $voucherSvc->validate('TIDAKADA123', $subtotalTest, $user->id);
echo "[A] Kode tidak ada       : " . ($r['valid'] === false ? '✓ Ditolak - ' . $r['message'] : '✗ Harusnya ditolak') . "\n";

// Case B: Voucher ongkir dipakai di slot produk (type mismatch — ditangani di OrderService)
try {
    $orderSvc = app(\App\Services\OrderService::class);
    $sku2 = \App\Models\ProductSku::where('stock', '>', 0)->first();
    $orderSvc->createFromCheckout([
        'cart_items'          => [['sku_id' => $sku2->id, 'qty' => 1]],
        'receiver_name'       => 'Test Negative',
        'receiver_phone'      => '081111111111',
        'shipping_address'    => 'Jl Test',
        'shipping_cost'       => $chosen['price'],
        'courier'             => $chosen['courier_code'],
        'courier_service'     => $chosen['service'],
        'estimated_days'      => $chosen['etd'],
        'shipper_rate_id'     => $chosen['service_code'],
        'destination_area_id' => $destAreaId,
        'payment_method'      => 'bank_transfer',
        'voucher_code'        => 'TESTONGKIRGRATIS', // voucher ongkir di slot produk
    ], $user->id);
    echo "[B] Voucher ongkir di slot produk : ✗ Harusnya ditolak tapi tidak error\n";
} catch (\Exception $e) {
    echo "[B] Voucher ongkir di slot produk : ✓ Ditolak - " . $e->getMessage() . "\n";
}

// Case C: Voucher produk dipakai di slot ongkir (type mismatch)
try {
    $sku3 = \App\Models\ProductSku::where('stock', '>', 0)->first();
    $orderSvc->createFromCheckout([
        'cart_items'            => [['sku_id' => $sku3->id, 'qty' => 1]],
        'receiver_name'         => 'Test Negative 2',
        'receiver_phone'        => '081111111111',
        'shipping_address'      => 'Jl Test',
        'shipping_cost'         => $chosen['price'],
        'courier'               => $chosen['courier_code'],
        'courier_service'       => $chosen['service'],
        'estimated_days'        => $chosen['etd'],
        'shipper_rate_id'       => $chosen['service_code'],
        'destination_area_id'   => $destAreaId,
        'payment_method'        => 'bank_transfer',
        'shipping_voucher_code' => 'TESTPRODUKPERSEN', // voucher produk di slot ongkir
    ], $user->id);
    echo "[C] Voucher produk di slot ongkir : ✗ Harusnya ditolak tapi tidak error\n";
} catch (\Exception $e) {
    echo "[C] Voucher produk di slot ongkir : ✓ Ditolak - " . $e->getMessage() . "\n";
}

// Case D: Voucher expired
$voucherExpired = \App\Models\Voucher::create([
    'code' => 'TESTEXPIRED', 'name' => 'Test Expired',
    'type' => 'product_discount', 'discount_type' => 'fixed', 'discount_value' => 10000,
    'quota' => 5, 'used_count' => 0, 'is_active' => true,
    'start_date' => now()->subDays(10), 'end_date' => now()->subDay(), // sudah berakhir kemarin
]);
$r = $voucherSvc->validate('TESTEXPIRED', $subtotalTest, $user->id);
echo "[D] Voucher expired      : " . ($r['valid'] === false ? '✓ Ditolak - ' . $r['message'] : '✗ Harusnya ditolak') . "\n";
$voucherExpired->delete();

// Case E: Quota habis (quota=1, used_count=1)
$voucherHabis = \App\Models\Voucher::create([
    'code' => 'TESTQUOTAHABIS', 'name' => 'Test Quota Habis',
    'type' => 'product_discount', 'discount_type' => 'fixed', 'discount_value' => 10000,
    'quota' => 1, 'used_count' => 1, // quota penuh
    'is_active' => true,
    'start_date' => now()->subDay(), 'end_date' => now()->addYear(),
]);
$r = $voucherSvc->validate('TESTQUOTAHABIS', $subtotalTest, $user->id);
echo "[E] Quota habis          : " . ($r['valid'] === false ? '✓ Ditolak - ' . $r['message'] : '✗ Harusnya ditolak') . "\n";
$voucherHabis->delete();

// Case F: Min order tidak terpenuhi (min_order > subtotal)
$r = $voucherSvc->validate('TESTPRODUKFIXED', 1000, $user->id); // subtotal Rp 1.000 < min Rp 100.000
echo "[F] Min order tidak terpenuhi : " . ($r['valid'] === false ? '✓ Ditolak - ' . $r['message'] : '✗ Harusnya ditolak') . "\n";

// Case G: Voucher non-aktif (is_active = false)
$voucherNonaktif = \App\Models\Voucher::create([
    'code' => 'TESTNONAKTIF', 'name' => 'Test Non Aktif',
    'type' => 'product_discount', 'discount_type' => 'fixed', 'discount_value' => 10000,
    'quota' => 5, 'used_count' => 0, 'is_active' => false, // dinonaktifkan
    'start_date' => now()->subDay(), 'end_date' => now()->addYear(),
]);
$r = $voucherSvc->validate('TESTNONAKTIF', $subtotalTest, $user->id);
echo "[G] Voucher non-aktif    : " . ($r['valid'] === false ? '✓ Ditolak - ' . $r['message'] : '✗ Harusnya ditolak') . "\n";
$voucherNonaktif->delete();
```

---

#### Langkah 3.8 - Test Pembatalan Order dengan Voucher (Rollback)

```php
// Buat order dengan voucher, lalu cancel — verifikasi rollback stok, voucher, dan VoucherUsage

$sku  = \App\Models\ProductSku::where('stock', '>', 0)->first();
$stockSebelumCancel = $sku->fresh()->stock;
$usedCountSebelumCancel = $voucherProdukPersen->fresh()->used_count;

$orderCancel = $orderService->createFromCheckout([
    'cart_items'          => [['sku_id' => $sku->id, 'qty' => 1]],
    'receiver_name'       => 'Test Cancel Voucher',
    'receiver_phone'      => '081234567890',
    'shipping_address'    => 'Jl. Test Cancel',
    'shipping_cost'       => $chosen['price'],
    'courier'             => $chosen['courier_code'],
    'courier_service'     => $chosen['service'],
    'estimated_days'      => $chosen['etd'],
    'shipper_rate_id'     => $chosen['service_code'],
    'destination_area_id' => $destAreaId,
    'payment_method'      => 'bank_transfer',
    'voucher_code'        => 'TESTPRODUKPERSEN',
    'notes'               => 'Test order untuk cancel + rollback voucher',
], $user->id);

$stockSetelahOrder   = $sku->fresh()->stock;
$usedCountSetelahOrder = $voucherProdukPersen->fresh()->used_count;
echo "\n=== TEST CANCEL ORDER + ROLLBACK ===\n";
echo "Stok sebelum order      : $stockSebelumCancel → {$stockSetelahOrder} (berkurang " . ($stockSebelumCancel - $stockSetelahOrder) . ")\n";
echo "used_count sebelum order: {$usedCountSebelumCancel} → {$usedCountSetelahOrder}\n";

// Cancel order
$orderService->updateStatus($orderCancel, 'cancelled', 'Test: cancel untuk verifikasi rollback', $admin->id);
$orderCancel->refresh();
$voucherProdukPersen->refresh();

$stockSetelahCancel    = $sku->fresh()->stock;
$usedCountSetelahCancel = $voucherProdukPersen->fresh()->used_count;
$usageSetelahCancel     = \App\Models\VoucherUsage::where('order_id', $orderCancel->id)->count();

echo "Status setelah cancel   : {$orderCancel->status}\n";
echo "Stok rollback           : {$stockSetelahOrder} → {$stockSetelahCancel} " .
     ($stockSetelahCancel === $stockSebelumCancel ? '✓ KEMBALI KE AWAL' : '✗ STOK TIDAK KEMBALI') . "\n";
echo "used_count rollback     : {$usedCountSetelahOrder} → {$usedCountSetelahCancel} " .
     ($usedCountSetelahCancel === $usedCountSebelumCancel ? '✓ KEMBALI KE AWAL' : '✗ TIDAK ROLLBACK') . "\n";
echo "VoucherUsage dihapus    : " . ($usageSetelahCancel === 0 ? '✓ DIHAPUS' : "✗ MASIH ADA ({$usageSetelahCancel} record)") . "\n";
echo "Cancelled at            : {$orderCancel->cancelled_at}\n";
```

---

#### Langkah 3.9 - Cleanup Test Vouchers

```php
// Hapus voucher test setelah selesai
$deleted = \App\Models\Voucher::whereIn('code', ['TESTPRODUKPERSEN','TESTPRODUKFIXED','TESTONGKIRGRATIS','TESTONGKIRPERSEN'])->delete();
echo "\nVoucher test dihapus: $deleted records\n";

// Ringkasan semua order voucher yang dibuat
echo "\n=== RINGKASAN ORDER TEST VOUCHER ===\n";
$orders = \App\Models\Order::where('notes', 'LIKE', 'Test order dari skill test-transaksi (voucher%)')
    ->orWhere('notes', 'LIKE', 'Test order dari skill test-transaksi (kedua%)')
    ->orWhere('notes', 'LIKE', 'Test order untuk cancel%')
    ->latest()->get();
foreach ($orders as $o) {
    echo "- {$o->order_number} | {$o->status} | voucher: " . ($o->voucher_code ?? '-') .
         " | ship_voucher: " . ($o->shipping_voucher_code ?? '-') .
         " | grand_total: Rp " . number_format($o->grand_total,0,',','.') . "\n";
}
```

---

### TEST 4: VERIFIKASI DATA DI DATABASE

```php
$orders = \App\Models\Order::latest()->take(5)->with('user')->get();
echo "\n=== 5 ORDER TERBARU ===\n";
foreach ($orders as $o) {
    $tipe = $o->user_id ? "Login ({$o->user->email})" : "Guest ({$o->guest_email})";
    echo "- {$o->order_number} | $tipe | {$o->status} | Rp " .
         number_format($o->grand_total,0,',','.') .
         " | Shipper: " . ($o->shipper_order_id ?? '-') .
         " | Voucher: " . ($o->voucher_code ?? '-') .
         " | ShipVoucher: " . ($o->shipping_voucher_code ?? '-') . "\n";
}

echo "\n=== VERIFIKASI STOK ===\n";
$sku = \App\Models\ProductSku::first();
echo "SKU {$sku->sku_code}: stok sekarang = {$sku->stock}\n";

echo "\n=== TIMESTAMPS ORDER TERBARU ===\n";
$o = \App\Models\Order::latest()->first();
echo "paid_at      : {$o->paid_at}\n";
echo "processed_at : {$o->processed_at}\n";
echo "shipped_at   : {$o->shipped_at}\n";
echo "completed_at : {$o->completed_at}\n";

echo "\n=== VOUCHER USAGE SUMMARY ===\n";
$usages = \App\Models\VoucherUsage::with('voucher')->latest()->take(5)->get();
foreach ($usages as $u) {
    echo "- Order: {$u->order_id} | Voucher: " . ($u->voucher?->code ?? $u->voucher_id) .
         " | Diskon: Rp " . number_format($u->discount_applied,0,',','.') . "\n";
}
```

---

### CHECKLIST HASIL YANG DIHARAPKAN

**Persiapan:**
- [ ] Shipper API key dan origin_area_id ada di database
- [ ] `searchArea()` mengembalikan area ID valid untuk tujuan

**Tarif & Kurir:**
- [ ] `getRates()` mengembalikan daftar tarif untuk rute
- [ ] Tarif dipilih: termurah yang bukan same-day/trucking
- [ ] `destination_area_id` + `shipper_rate_id` tersimpan di order

**Test 1 (User Login):**
- [ ] Order berhasil dibuat (status: pending)
- [ ] Stok ProductSku berkurang sesuai qty
- [ ] Status berubah: pending → reviewing → paid → processing
- [ ] `CreateShipperShipment` job berhasil → `shipper_order_id` terisi
- [ ] Admin request pickup → `is_activate: true` diterima
- [ ] `SyncShipperOrderStatus` job berjalan, tracking events tersimpan
- [ ] Status otomatis update sesuai respons Shipper
- [ ] Timestamp (paid_at, processed_at) terisi
- [ ] Poin loyalitas dibuat saat status completed (floor(grand_total / 10.000))

**Test 2 (Guest):**
- [ ] Order dibuat tanpa user_id, guest_email tersimpan
- [ ] Flow status berjalan sama seperti user login termasuk Shipper
- [ ] UserPoint TIDAK dibuat untuk guest

**Test 3 (Voucher):**
- [ ] Voucher produk persentase: `voucher_discount = subtotal × rate`, dibatasi `max_discount` ✓/✗
- [ ] Voucher produk fixed: `voucher_discount = discount_value` (tidak melebihi subtotal) ✓/✗
- [ ] `grand_total = subtotal - voucher_discount + shipping_cost` ✓/✗
- [ ] Voucher ongkir gratis (fixed, value=0): `shipping_cost = 0` di order ✓/✗
- [ ] Voucher ongkir persentase: `shipping_cost = original - (original × rate)`, dibatasi `max_discount` ✓/✗
- [ ] `grand_total = subtotal + shipping_cost_final` (ongkir setelah diskon) ✓/✗
- [ ] Kedua voucher: product discount + shipping discount teraplikasi bersamaan ✓/✗
- [ ] `VoucherUsage` record dibuat untuk setiap voucher yang dipakai ✓/✗
- [ ] `used_count` bertambah 1 setiap ada order yang pakai voucher ✓/✗
- [ ] Negative [A] kode salah → ditolak ✓/✗
- [ ] Negative [B] voucher ongkir di slot produk → ditolak ✓/✗
- [ ] Negative [C] voucher produk di slot ongkir → ditolak ✓/✗
- [ ] Negative [D] voucher expired → ditolak ✓/✗
- [ ] Negative [E] quota habis → ditolak ✓/✗
- [ ] Negative [F] min_order tidak terpenuhi → ditolak ✓/✗
- [ ] Negative [G] voucher non-aktif → ditolak ✓/✗
- [ ] Cancel order: stok kembali, `VoucherUsage` dihapus, `used_count` turun ✓/✗

---

### NOTES PENTING

- `QUEUE_CONNECTION=sync`: Job berjalan synchronous, tidak perlu queue worker terpisah.
- Shipper order baru dibuat → AWB mungkin belum ada (perlu kurir pickup dulu).
- Status di Shipper API butuh waktu update (pickup → in transit → delivered).
- Jika `getRates()` kosong → ganti `destDistrict` ke kecamatan lain atau cek kurir aktif di StoreSetting `active_couriers`.
- Cleanup test data:
  ```php
  \App\Models\Order::where('notes', 'LIKE', 'Test order%')->orWhere('notes', 'LIKE', 'Test order untuk cancel%')->delete();
  \App\Models\Voucher::whereIn('code', ['TESTPRODUKPERSEN','TESTPRODUKFIXED','TESTONGKIRGRATIS','TESTONGKIRPERSEN'])->delete();
  \App\Models\ProductSku::where('id', $sku->id)->increment('stock', 6); // 1 login + 1 guest + 4 voucher test
  ```

---

## REKOMENDASI PERUBAHAN SISTEM

Berikut bug dan inkonsistensi yang ditemukan saat membaca kode sumber. Perlu diperbaiki agar sistem bekerja benar.

---

### [BUG #1 - KRITIKAL] CreateShipperShipment job tidak auto-dispatch dari OrderService

**File:** `app/Http/Controllers/OrderController.php:85-87`

**Masalah:** Job `CreateShipperShipment` hanya di-dispatch di dalam `OrderController::updateStatus()`, bukan di `OrderService` atau `OrderRepository`. Akibatnya, semua jalur yang mengubah status ke `processing` tanpa melalui controller (tinker, artisan command, API internal, scheduled job) tidak akan membuat order di Shipper secara otomatis.

**Fix yang disarankan:** Pindahkan dispatch ke `OrderRepository::updateStatus()` setelah status diubah ke `processing`:

```php
// app/Repositories/OrderRepository.php — di dalam updateStatus(), setelah $order->update($updateData)
if ($status === 'processing' && ! $order->shipper_order_id) {
    \App\Jobs\CreateShipperShipment::dispatch($order->id);
}
if (in_array($status, ['processing', 'shipping']) && $order->shipper_order_id) {
    \App\Jobs\SyncShipperOrderStatus::dispatch($order->id)->delay(now()->addHours(2));
}
```

Kemudian hapus logika dispatch yang sama dari `OrderController::updateStatus()`.

---

### [BUG #2 - KRITIKAL] Voucher dengan product restriction selalu gagal

**File:** `app/Services/OrderService.php:97,114` dan `app/Repositories/OrderRepository.php:119-129`

**Masalah:** `VoucherService::validate()` menerima parameter `$cartItems` untuk mengecek apakah produk yang dibeli eligible untuk voucher. Namun yang dikirim adalah `$payload['cart_items']` yang hanya berisi `['sku_id', 'qty']`, padahal validate() mengakses `$item['product_id']`. Field `product_id` juga tidak ada di `$validated['items']` dari `lockAndValidateItems()`.

Akibatnya, loop di validate() (`if (in_array($item['product_id'], $eligibleProductIds))`) selalu false, sehingga `$eligibleSubtotal` selalu 0, dan voucher produk-spesifik selalu ditolak dengan pesan "Voucher ini hanya berlaku untuk produk tertentu yang tidak ada di keranjangmu."

**Fix yang disarankan:**

```php
// app/Repositories/OrderRepository.php — di lockAndValidateItems(), tambahkan product_id ke items[]
$items[] = [
    'sku_id'     => $sku->id,
    'product_id' => $sku->product_id,  // ← tambahkan ini
    'sku_code'   => $sku->sku_code,
    'qty'        => $cartItem['qty'],
    'price'      => $finalPrice,
    'name'       => $sku->product->name,
    'image'      => $imagePath ? '/storage/' . $imagePath : null,
];

// app/Services/OrderService.php — ganti $cartItems dengan $validated['items'] di kedua panggilan validate()
$result = $this->voucherService->validate($payload['voucher_code'], $subtotal, $userId, $validated['items'], true);
// ...
$result = $this->voucherService->validate($payload['shipping_voucher_code'], $subtotal, $userId, $validated['items'], true);
```

---

### [BUG #3 - MINOR] VoucherService::validate() mengembalikan diskon salah untuk shipping voucher

**File:** `app/Services/VoucherService.php:174`

**Masalah:** Di baris `$discount = $voucher->calculateDiscount($effectiveSubtotal)`, tidak ada `$shippingCost` yang di-pass. Metode `calculateDiscount($subtotal, $shippingCost = 0)` untuk `shipping_discount` menggunakan `$shippingCost` sebagai base value, sehingga jika `$shippingCost = 0` (default), diskon yang dikembalikan selalu 0 atau salah.

`OrderService` mengatasinya dengan memanggil `calculateDiscount($subtotal, $shippingCost)` sendiri (baris 119), tapi nilai `discount` dalam return value `validate()` tetap salah. Ini bisa menyebabkan bug di fitur preview diskon di checkout frontend.

**Fix yang disarankan:**

```php
// app/Services/VoucherService.php — tambahkan parameter $shippingCost
public function validate(string $code, float $subtotal, ?string $userId = null, array $cartItems = [], bool $lock = false, bool $adminBypass = false, float $shippingCost = 0): array
{
    // ...
    // Ganti baris terakhir kalkulasi diskon:
    $discount = $voucher->calculateDiscount($effectiveSubtotal, $shippingCost);

    return [
        'valid'    => true,
        'voucher'  => $voucher,
        'discount' => $discount,
        // ...
    ];
}
```

Dan update semua pemanggil `validate()` di `OrderService` untuk meneruskan `$shippingCost`.

---

### [IMPROVEMENT] Tambah test untuk automatic discount (diskon produk dari Discount/DiscountItem)

Sistem sudah punya diskon otomatis per produk via `Discount` + `DiscountItem` (diproses di `lockAndValidateItems()`). Jika ada produk dengan diskon aktif, harga yang dipakai di order adalah harga setelah diskon, bukan harga asli. Perlu ditambahkan test case:

- Buat `Discount` aktif dengan `DiscountItem` untuk SKU yang ditest
- Checkout, verifikasi `price_at_purchase` di `OrderItem` = harga setelah diskon
- Verifikasi `total_product_price` sudah reflect harga diskon, bukan harga asli
- Pastikan voucher dihitung dari harga setelah automatic discount (bukan harga asli)
