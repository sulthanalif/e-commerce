---
name: test-transaksi
description: Testing alur transaksi lengkap e-commerce dari checkout (user login & guest) sampai status otomatis Shipper. Menggunakan php artisan tinker untuk simulasi backend langsung.
allowed-tools: Bash, Read, Grep, Glob
---

<command-name>test-transaksi</command-name>

# Skill: Test Alur Transaksi

Kamu diminta untuk menjalankan test alur transaksi lengkap pada project e-commerce Laravel ini.

## Gambaran Alur yang Ditest

```
[Checkout User Login]  [Checkout Guest]
       ↓                      ↓
  POST /checkout → Order (status: pending)
       ↓
  Upload payment proof → status: reviewing
       ↓
  Admin konfirmasi pembayaran → status: paid
       ↓
  Admin set processing → status: processing
       (trigger CreateShipperShipment job)
       ↓
  Admin sync Shipper → status: shipping / completed
```

## Langkah-Langkah yang Harus Dilakukan

### PERSIAPAN

1. Pastikan server Laravel bisa dijalankan. Cek apakah ada server yang berjalan di port 8000 atau port lain dengan:
   ```
   php artisan env
   ```

2. Cek data yang tersedia di database:
   - Product SKU yang stoknya > 0
   - User dengan role 'user' (email: user@gmail.com, password: password)
   - User superadmin (email: superadmin@gmail.com, password: password)
   - Shipper area ID yang sudah dikonfigurasi di StoreSetting (shipper_origin_area_id)

   Gunakan tinker untuk mengecek:
   ```php
   // Cek product SKU tersedia
   \App\Models\ProductSku::where('stock', '>', 0)->with('product')->first()
   
   // Cek store settings shipper
   \App\Models\StoreSetting::whereIn('key', ['shipper_origin_area_id', 'shipper_api_key'])->get()
   
   // Cek user
   \App\Models\User::where('email', 'user@gmail.com')->first()
   ```

### TEST 1: CHECKOUT SEBAGAI USER LOGIN

Jalankan test ini via `php artisan tinker` dengan kode PHP berikut. Bungkus dalam satu blok dan jalankan secara berurutan.

**Langkah 1.1 - Buat order sebagai user login:**
```php
// Setup
$user = \App\Models\User::where('email', 'user@gmail.com')->first();
$sku = \App\Models\ProductSku::where('stock', '>', 0)->with('product')->first();

if (!$sku) {
    echo "ERROR: Tidak ada ProductSku dengan stok tersusedia\n";
    return;
}

$originAreaId = \App\Models\StoreSetting::get('shipper_origin_area_id', null);

// Buat address untuk user jika belum ada
$address = \App\Models\Address::firstOrCreate(
    ['user_id' => $user->id, 'label' => 'Test Address'],
    [
        'receiver_name'  => 'Test User',
        'receiver_phone' => '081234567890',
        'full_address'   => 'Jl. Test No. 123, Jakarta Selatan',
        'province'       => 'DKI Jakarta',
        'city'           => 'Jakarta Selatan',
        'district'       => 'Kebayoran Baru',
        'postal_code'    => '12160',
        'shipper_area_id'=> 10001, // fallback area ID, bisa diganti
        'is_default'     => true,
    ]
);

echo "User: {$user->name} ({$user->email})\n";
echo "SKU: {$sku->sku_code} | Stok: {$sku->stock} | Harga: {$sku->price}\n";
echo "Address: {$address->full_address}\n";
```

**Langkah 1.2 - Buat order langsung via OrderService:**
```php
$orderService = app(\App\Services\OrderService::class);

$payload = [
    'cart_items'          => [['sku_id' => $sku->id, 'qty' => 1]],
    'receiver_name'       => 'Test User Login',
    'receiver_phone'      => '081234567890',
    'shipping_address'    => 'Jl. Test No. 123, Jakarta Selatan',
    'shipping_cost'       => 15000,
    'courier'             => 'JNE',
    'courier_service'     => 'REG',
    'estimated_days'      => '2-3 hari',
    'shipper_rate_id'     => null, // null = skip server-side verification
    'destination_area_id' => null,
    'payment_method'      => 'bank_transfer',
    'notes'               => 'Test order dari skill test-transaksi (user login)',
];

$stockBefore = $sku->fresh()->stock;
$order = $orderService->createFromCheckout($payload, $user->id);
$stockAfter = $sku->fresh()->stock;

echo "\n=== ORDER DIBUAT (USER LOGIN) ===\n";
echo "Order Number: {$order->order_number}\n";
echo "Status: {$order->status}\n";
echo "Grand Total: Rp " . number_format($order->grand_total, 0, ',', '.') . "\n";
echo "Stok sebelum: {$stockBefore} → sesudah: {$stockAfter} (berkurang " . ($stockBefore - $stockAfter) . ")\n";
```

**Langkah 1.3 - Upload payment proof (simulasi):**
```php
// Simulasi: langsung panggil updateStatus ke 'reviewing' (seperti setelah upload proof)
// Karena file upload butuh file fisik, kita simulasikan dengan update manual
$order->update(['payment_proof' => 'test-proof-user.jpg']);
$orderService->updateStatus($order, 'reviewing', 'Test: bukti bayar diunggah', $user->id);
$order->refresh();

echo "\nStatus setelah upload proof: {$order->status}\n";
```

**Langkah 1.4 - Admin konfirmasi pembayaran (paid):**
```php
$admin = \App\Models\User::where('email', 'superadmin@gmail.com')->first();
$orderService->updateStatus($order, 'paid', 'Test: pembayaran dikonfirmasi admin', $admin->id);
$order->refresh();

echo "Status setelah konfirmasi: {$order->status}\n";
echo "Paid at: {$order->paid_at}\n";
```

**Langkah 1.5 - Admin set processing (trigger Shipper job):**
```php
$orderService->updateStatus($order, 'processing', 'Test: order diproses', $admin->id);
$order->refresh();

echo "Status setelah processing: {$order->status}\n";
echo "Processed at: {$order->processed_at}\n";

// Note: CreateShipperShipment job akan dipanggil dari controller, bukan service langsung.
// Di sini kita cek apakah shipper_order_id sudah ada (jika ya, job sudah jalan)
// Untuk testing, kita dispatch manually:
if (!$order->shipper_order_id) {
    echo "Shipper order belum dibuat (wajar jika API key tidak tersedia atau test mode)\n";
    
    // Cek apakah Shipper API key tersedia
    $apiKey = \App\Models\StoreSetting::get('shipper_api_key', '');
    if (!$apiKey) {
        echo "INFO: Shipper API key belum dikonfigurasi - skip test Shipper integration\n";
    } else {
        echo "Mencoba dispatch CreateShipperShipment job...\n";
        \App\Jobs\CreateShipperShipment::dispatchSync($order->id);
        $order->refresh();
        echo "Shipper Order ID: " . ($order->shipper_order_id ?? 'GAGAL') . "\n";
    }
}
```

**Langkah 1.6 - Sync status Shipper (jika ada shipper_order_id):**
```php
$order->refresh();
if ($order->shipper_order_id) {
    echo "\nMencoba sync status dari Shipper API...\n";
    \App\Jobs\SyncShipperOrderStatus::dispatchSync($order->id);
    $order->refresh();
    echo "Status setelah sync Shipper: {$order->status}\n";
    echo "AWB: " . ($order->shipper_awb ?? '-') . "\n";
    $events = $order->shipper_tracking_events ?? [];
    echo "Tracking events: " . count($events) . " event(s)\n";
} else {
    echo "\nSKIP: Tidak ada shipper_order_id (Shipper API tidak dikonfigurasi)\n";
    echo "Simulasi status 'shipping' secara manual...\n";
    $orderService->updateStatus($order, 'shipping', 'Test: order dikirim (simulasi)', $admin->id);
    $order->refresh();
    echo "Status: {$order->status}\n";
    
    echo "Simulasi status 'completed' secara manual...\n";
    $orderService->updateStatus($order, 'completed', 'Test: order selesai (simulasi)', $admin->id);
    $order->refresh();
    echo "Status: {$order->status}\n";
    echo "Completed at: {$order->completed_at}\n";
}

// Tampilkan history status
echo "\n=== STATUS HISTORY (USER LOGIN) ===\n";
foreach ($order->statusHistories()->orderBy('created_at')->get() as $h) {
    echo "  [{$h->created_at->format('H:i:s')}] {$h->from_status} → {$h->to_status}" . 
         ($h->note ? " ({$h->note})" : '') . "\n";
}
echo "\nORDER USER LOGIN: SELESAI ✓\n";
echo "Order ID untuk referensi: {$order->id}\n";
```

---

### TEST 2: CHECKOUT SEBAGAI GUEST

**Langkah 2.1 - Buat order sebagai guest:**
```php
$orderService = app(\App\Services\OrderService::class);
$sku = \App\Models\ProductSku::where('stock', '>', 0)->first();

$payload = [
    'cart_items'          => [['sku_id' => $sku->id, 'qty' => 1]],
    'guest_email'         => 'guest.test@example.com',
    'receiver_name'       => 'Guest Tester',
    'receiver_phone'      => '089876543210',
    'shipping_address'    => 'Jl. Guest No. 456, Bandung',
    'shipping_cost'       => 20000,
    'courier'             => 'SICEPAT',
    'courier_service'     => 'REG',
    'estimated_days'      => '1-2 hari',
    'shipper_rate_id'     => null,
    'destination_area_id' => null,
    'payment_method'      => 'bank_transfer',
    'notes'               => 'Test order dari skill test-transaksi (guest)',
];

$guestOrder = $orderService->createFromCheckout($payload, null); // userId = null

echo "\n=== ORDER DIBUAT (GUEST) ===\n";
echo "Order Number: {$guestOrder->order_number}\n";
echo "Guest Email: {$guestOrder->guest_email}\n";
echo "Status: {$guestOrder->status}\n";
echo "Grand Total: Rp " . number_format($guestOrder->grand_total, 0, ',', '.') . "\n";
echo "User ID: " . ($guestOrder->user_id ?? 'NULL (guest)') . "\n";
```

**Langkah 2.2 - Flow admin untuk guest order (singkat):**
```php
$admin = \App\Models\User::where('email', 'superadmin@gmail.com')->first();

// Upload proof simulasi
$guestOrder->update(['payment_proof' => 'test-proof-guest.jpg']);
$orderService->updateStatus($guestOrder, 'reviewing', 'Test guest: bukti bayar', null);

// Konfirmasi paid
$orderService->updateStatus($guestOrder, 'paid', 'Test guest: pembayaran dikonfirmasi', $admin->id);

// Processing
$orderService->updateStatus($guestOrder, 'processing', 'Test guest: diproses', $admin->id);

// Completed (simulasi tanpa Shipper)
$orderService->updateStatus($guestOrder, 'completed', 'Test guest: selesai (simulasi)', $admin->id);

$guestOrder->refresh();
echo "\n=== STATUS HISTORY (GUEST) ===\n";
foreach ($guestOrder->statusHistories()->orderBy('created_at')->get() as $h) {
    echo "  [{$h->created_at->format('H:i:s')}] {$h->from_status} → {$h->to_status}\n";
}
echo "\nORDER GUEST: SELESAI ✓\n";
```

---

### TEST 3: VERIFIKASI DATA DI DATABASE

Setelah semua test selesai, verifikasi hasilnya:

```php
// Ambil 3 order terbaru
$orders = \App\Models\Order::latest()->take(3)->get();
echo "\n=== 3 ORDER TERBARU ===\n";
foreach ($orders as $o) {
    $tipe = $o->user_id ? "Login ({$o->user->email})" : "Guest ({$o->guest_email})";
    echo "- {$o->order_number} | {$tipe} | Status: {$o->status} | Total: Rp " . 
         number_format($o->grand_total, 0, ',', '.') . "\n";
}

// Cek stock berkurang dengan benar
echo "\n=== VERIFIKASI STOK ===\n";
$sku = \App\Models\ProductSku::where('stock', '>=', 0)->first();
echo "SKU {$sku->sku_code}: stok sekarang = {$sku->stock}\n";
```

---

### CARA MENJALANKAN

Jalankan setiap blok kode di atas via `php artisan tinker`. Bisa dijalankan satu per satu atau disatukan dalam satu sesi tinker.

Contoh cara menjalankan dengan tinker interaktif:
```bash
php artisan tinker
```
Kemudian paste kode PHP di atas.

Atau jalankan via file:
```bash
php artisan tinker --execute="..."
```

---

### CHECKLIST HASIL YANG DIHARAPKAN

Setelah menjalankan semua test, laporkan hasil berikut:

**Test 1 (User Login):**
- [ ] Order berhasil dibuat (status: pending)
- [ ] Stok ProductSku berkurang sesuai qty
- [ ] Status berubah: pending → reviewing → paid → processing → shipping → completed
- [ ] Timestamp (paid_at, processed_at, shipped_at, completed_at) terisi
- [ ] Status history tercatat di order_status_histories

**Test 2 (Guest):**
- [ ] Order berhasil dibuat tanpa user_id
- [ ] guest_email tersimpan di order
- [ ] Flow status berjalan sama seperti user login

**Test 3 (Shipper - jika API key ada):**
- [ ] shipper_order_id tersimpan setelah processing
- [ ] shipper_awb tersimpan setelah pickup
- [ ] Status update otomatis: processing → shipping → completed

**Jika ada error:** Tampilkan error message lengkap dan beri diagnosis singkat.

---

### NOTES PENTING

- `QUEUE_CONNECTION=sync`: Semua job (CreateShipperShipment, SyncShipperOrderStatus) berjalan **synchronous** (langsung), tidak perlu queue worker terpisah.
- Shipper API: Jika `shipper_api_key` tidak dikonfigurasi di StoreSetting, skip test Shipper integration dan simulasikan status change secara manual.
- Data test tidak perlu di-rollback (bisa dihapus manual jika perlu): `\App\Models\Order::where('notes', 'LIKE', 'Test order%')->delete()`
- Stok yang berkurang karena test bisa di-restore: `\App\Models\ProductSku::where('id', $sku->id)->increment('stock', 2)`
