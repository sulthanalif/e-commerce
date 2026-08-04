# Architecture — Pola Kode & Konvensi

## Struktur Direktori

```
app/
├── Http/
│   ├── Controllers/         # Thin controllers
│   │   ├── Affiliate/       # Admin & affiliate user controllers
│   │   ├── Blog/            # Blog CMS
│   │   ├── Careers/         # Job posting & aplikasi
│   │   ├── Frontend/        # Halaman frontend publik
│   │   ├── Landingpage/     # CMS landing page (per section)
│   │   ├── Master/          # PC package, compatibility, review
│   │   └── Settings/        # Setelan admin & user
│   ├── Middleware/          # Custom middleware (active, ip.blacklist)
│   └── Requests/            # Form Request (semua validasi input)
├── Models/                  # Eloquent models
└── Services/                # Business logic layer

database/
├── migrations/              # Semua schema changes (kronologis)
└── seeders/                 # Role, permission, data awal

resources/
└── js/
    ├── pages/               # Vue pages (mirror struktur route)
    │   ├── frontend/        # Halaman publik
    │   ├── affiliates/      # Admin panel affiliate
    │   ├── affiliate-dashboard/  # Dashboard affiliate user
    │   ├── settings/        # Halaman setelan admin
    │   ├── blog/            # CMS blog
    │   ├── careers/         # CMS karir
    │   ├── landingpage/     # CMS landing page
    │   ├── master/          # Produk, brand, kategori
    │   ├── orders/          # Manajemen order
    │   ├── reports/         # Laporan
    │   └── access/          # User, role, permission
    ├── composables/         # Vue composables (shared logic)
    ├── components/          # Reusable Vue components
    │   └── ui/              # shadcn-vue components
    └── layouts/             # AppLayout, AuthLayout, dll

routes/
├── web.php                  # Semua route web (utama)
└── settings.php             # Route user settings (Fortify)
```

---

## Pola Service Layer

Controller harus **tipis** — hanya:
1. Terima request
2. Panggil service
3. Return response (Inertia render atau redirect)

```php
// BENAR
class ProductController extends Controller
{
    public function __construct(private ProductService $service) {}

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $this->service->create($request->validated());
        return redirect()->route('master.products.index')->with('success', 'Produk berhasil dibuat.');
    }
}

// SALAH — logic bisnis di controller
public function store(Request $request)
{
    $product = new Product();
    $product->name = $request->name;
    // ... 50 baris logic ...
}
```

---

## Primary Key — ULID

Semua tabel custom menggunakan ULID, bukan auto-increment.

```php
// Migration
Schema::create('namatabel', function (Blueprint $table) {
    $table->ulid('id')->primary();
    // ...
});

// Model
use Illuminate\Database\Eloquent\Concerns\HasUlids;

class NamaModel extends Model
{
    use HasUlids;
}
```

Pengecualian: tabel Spatie Permission (`roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`) — tidak diubah karena library milik Spatie.

---

## Inertia.js Pattern

```php
// Controller — path = folder/NamaFile (tanpa .vue)
return Inertia::render('settings/Profile', [
    'user' => $user,
]);
```

```
// Maps to:
resources/js/pages/settings/Profile.vue
```

Props dikirim dari controller langsung diakses via `defineProps` di Vue.

### Shared Props (tersedia di semua halaman)

Diset di `app/Http/Middleware/HandleInertiaRequests.php`:
- `auth.user` — user yang login
- `flash.success`, `flash.error` — flash messages
- `ziggy` — route names untuk frontend

---

## Form Request

Semua validasi input harus pakai Form Request, bukan validasi di controller.

```php
// app/Http/Requests/StoreProductRequest.php
class StoreProductRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name'  => 'required|string|max:255',
            'price' => 'required|integer|min:0',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama produk wajib diisi.',
        ];
    }
}
```

**Jangan** tambahkan `authorize(): bool { return true; }` — middleware sudah handle autentikasi dan otorisasi.

---

## StoreSetting — Runtime Config

Setting yang bisa diubah admin disimpan di tabel `store_settings`, bukan di `.env`.

```php
// Baca
$value = StoreSetting::get('kunci', 'default_value');

// Tulis
StoreSetting::set('kunci', $value);

// Baca semua sekaligus
$all = StoreSetting::allAsArray(); // returns ['key' => 'value', ...]
```

Lihat semua key yang tersedia di [`docs/settings.md`](settings.md).

---

## ActivityLog — Audit Trail

```php
ActivityLog::record(
    module: 'affiliate',
    action: 'approve',
    description: 'Affiliate ID xyz disetujui',
    subjectType: Affiliate::class,
    subjectId: $affiliate->id
);
```

---

## Pagination dengan `.through()`

Selalu gunakan `.through()` untuk transform data pagination, bukan `->map()` yang merusak metadata.

```php
return $query->paginate(20)->through(fn($item) => [
    'id'   => $item->id,
    'name' => $item->name,
    // hanya expose field yang perlu ke frontend
]);
```

---

## Flash Messages

```php
// Controller
return back()->with('success', 'Data berhasil disimpan.');
return back()->with('error', 'Terjadi kesalahan.');
return redirect()->route('some.route')->with('success', 'OK');
```

```vue
<!-- Vue — flash tersedia via usePage() -->
<script setup>
const page = usePage();
const flash = computed(() => page.props.flash);
</script>

<template>
  <div v-if="flash.success">{{ flash.success }}</div>
  <div v-if="flash.error">{{ flash.error }}</div>
</template>
```

---

## Vue Composables

Shared logic (formatter, helper) diletakkan di `resources/js/composables/`.

Contoh yang sudah ada:
- `useClipperFormatters.ts` — formatter untuk clipper (fmt, statusLabel, platformLabel, safetyLabel, dll)

---

## Throttle (Rate Limiting)

Route yang bisa diakses publik atau sering dipanggil pakai throttle:

```php
Route::post('/clipper', ...)->middleware('throttle:5,1');  // 5 req per menit
Route::prefix('ai')->middleware('throttle:30,1');           // 30 req per menit
Route::post('/webhooks/midtrans', ...)->middleware('throttle:60,1'); // webhook wajib throttle
```

---

## Keamanan — Pola Wajib

### Guest Order Token
Token akses order guest menggunakan `bin2hex(random_bytes(32))` (256-bit entropy), bukan `Str::random()`. Token dipakai di `Order::$access_token` dan diverifikasi via `hash_equals()`.

### Order State Machine
Transisi status order harus melalui validasi `Order::canTransitionTo()`. Status yang sudah terminal (`completed`, `cancelled`) **tidak bisa diubah kembali**.

```php
// app/Models/Order.php
public const VALID_TRANSITIONS = [
    'pending'    => ['reviewing', 'paid', 'cancelled'],
    'reviewing'  => ['paid', 'cancelled'],
    'paid'       => ['processing', 'cancelled'],
    'processing' => ['shipping', 'cancelled'],
    'shipping'   => ['completed'],
    'completed'  => [], // terminal
    'cancelled'  => [], // terminal
];

// Selalu validasi sebelum updateStatus
if (! $order->canTransitionTo($newStatus)) {
    return back()->withErrors(['status' => '...']);
}
```

### Race Condition — Affiliate Commission
Pembuatan komisi affiliate dibungkus `DB::transaction` + `Order::lockForUpdate()` untuk mencegah double-commission saat dua request concurrent menyelesaikan order yang sama. Logic ada di `OrderService::createAffiliateCommissionIfEligible()`, dipanggil `OrderController` lewat `$this->service`.

### Race Condition — Affiliate Withdrawal
Withdrawal di-serialize dengan `Affiliate::lockForUpdate()` di dalam transaksi, sehingga balance selalu dihitung ulang setelah lock — mencegah penarikan melebihi saldo.

### IDOR Sales Dashboard
`OrderController::index()` dan `::show()` otomatis menambahkan filter `sales_id = auth()->id()` saat diakses dari route `sales-dashboard.*` dengan role `sales`. Sales tidak bisa mengakses order milik sales lain.

### Permission Guard di Frontend
Halaman `orders/Index.vue` dan `orders/Show.vue` menggunakan helper `can(permission)` lokal untuk menyembunyikan action button sesuai role. **Ini hanya UI guard** — server-side middleware dan permission check tetap menjadi satu-satunya lapisan keamanan nyata.

`HandleInertiaRequests.php` hanya mengirim **whitelist boolean object** (6 permission UI saja), bukan seluruh daftar permission role. `array_filter` membuang entry `false` sehingga client hanya menerima permission yang benar-benar dimiliki user. Frontend menggunakan `!!perms[p]` (object key lookup, bukan array `includes`).

---

## Email (Mail)

Semua email menggunakan Laravel Mailable class di `app/Mail/`. Dikirim via SMTP yang dikonfigurasi di `.env`.

Lihat [`docs/features/notifications.md`](features/notifications.md) untuk daftar email yang dikirim sistem.

---

## Ziggy — Route Names di Frontend

Route names dari PHP tersedia di TypeScript via Ziggy:

```typescript
import { route } from 'ziggy-js';

const url = route('master.products.index');
route().current('clipper.*'); // true jika current route match
```
