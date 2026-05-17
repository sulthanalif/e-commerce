# Dokumentasi Proyek — E-Commerce Jaya PC

> Terakhir diperbarui: 17 Mei 2026

---

## Daftar Isi

1. [Gambaran Umum](#gambaran-umum)
2. [Tech Stack](#tech-stack)
3. [Fitur Frontend (Publik)](#fitur-frontend-publik)
4. [Fitur Admin Panel](#fitur-admin-panel)
5. [Autentikasi & Keamanan](#autentikasi--keamanan)
6. [Model & Database](#model--database)
7. [Changelog](#changelog)

---

## Gambaran Umum

Platform e-commerce khusus komponen PC dan perakitan komputer untuk **Jaya PC Jakarta**. Terdiri dari dua sisi utama:

- **Frontend publik** — halaman belanja, PC Builder, detail produk, keranjang, checkout
- **Admin panel** — kelola produk, kategori, diskon, paket PC Builder, CMS halaman depan, dan manajemen akses pengguna

---

## Tech Stack

| Layer | Teknologi |
|-------|-----------|
| Backend | Laravel 12, PHP 8.2+, Eloquent ORM |
| Auth | Laravel Fortify (login, register, 2FA, reset password) |
| RBAC | Spatie Laravel Permissions |
| Frontend | Vue 3 (Composition API, `<script setup>`), TypeScript 5.2 |
| Routing | Inertia.js v2 (SPA tanpa full page reload) |
| Styling | Tailwind CSS v4 |
| Komponen UI | Reka UI + shadcn-vue (New York v4) |
| Tabel | TanStack Vue Table (server-side pagination) |
| Icons | Lucide Vue |
| Database | SQLite (dev), MySQL-compatible (prod) |
| Build | Vite 7 |
| Testing | Pest (PHPUnit wrapper) |
| Linter | PHP Pint, ESLint, Prettier |

---

## Fitur Frontend (Publik)

### Halaman Utama (Landing Page)
- Hero banner dengan CTA utama
- Section **Banner Gaming PC** — gambar promo dengan overlay teks, dapat di-edit admin
- Section **Partner Brand** — logo brand yang tersedia di toko
- Section **Telusuri Kategori** — kategori produk dengan icon dan navigasi cepat
- Section **Produk Unggulan** — produk pilihan yang ditampilkan di halaman depan
- Section **Keunggulan Kami** — poin keunggulan toko (garansi, rakit gratis, dll.)
- Section **Testimonial** — ulasan pelanggan
- Footer dengan informasi kontak dan link sosial media

### Toko (Shop)
- Listing produk dengan filter: kategori, brand, rentang harga
- Sorting produk
- Pencarian produk
- Pagination

### Detail Produk
- Galeri foto produk
- Pemilihan varian (SKU) — warna, ukuran, dll.
- Informasi harga (termasuk harga diskon jika ada)
- Informasi stok per varian
- Tombol tambah ke keranjang & wishlist

### PC Builder / Configurator
PC Builder berbasis 3 langkah:
1. **Pilih Budget** — Rp 3-5 Juta / 5-10 Juta / 10-20 Juta / 20 Juta+
2. **Pilih Kebutuhan** — Gaming / Kreator Konten / Office / Workstation
3. **Lihat Rekomendasi** — komponen yang direkomendasikan admin sesuai pilihan

Fitur PC Builder:
- Rekomendasi berbasis paket yang dikurasi admin (bukan algoritma otomatis — menjamin kompatibilitas komponen)
- Jika kombinasi budget + kebutuhan belum tersedia → tampil pesan fallback + CTA WhatsApp konsultasi
- Tambah semua komponen rekomendasi ke keranjang sekaligus
- Harga otomatis terupdate jika ada diskon aktif
- Bisa diakses via URL langsung dengan parameter `?budget=5-10jt&type=gaming`
- FAQ seputar rakit PC

### Keranjang (Cart)
- Tambah, kurangi, hapus item
- Kalkulasi total otomatis
- Persistent di localStorage

### Checkout
- Form alamat pengiriman
- Review pesanan sebelum submit

### Lacak Pesanan
- Input nomor order untuk melihat status

### Wishlist
- Simpan produk favorit (localStorage)

### Blog
- Daftar artikel blog dan halaman detail

### Kontak
- Halaman informasi kontak

---

## Fitur Admin Panel

Semua halaman admin menggunakan layout yang konsisten: sidebar navigasi + DataTable dengan search, pagination server-side, dan filter per-halaman.

### Katalog

#### Kategori (`/master/categories`)
- CRUD kategori produk
- Dukungan sub-kategori (kategori induk/anak)
- Upload gambar kategori
- Toggle aktif/non-aktif
- Form via side sheet (tidak full-page)

#### Brand (`/master/brands`)
- CRUD brand/produsen
- Upload logo brand
- Urutan tampilan (order)
- Toggle aktif/non-aktif
- Form via side sheet

#### Produk (`/master/products`)
- CRUD produk lengkap dengan:
  - Multi-gambar (galeri)
  - Varian produk (atribut + nilai → auto-generate SKU)
  - Harga dan stok per SKU/varian
  - Berat per SKU
  - Kategori dan brand
- Draft tersimpan di localStorage (tidak hilang jika refresh)
- Struktur varian terkunci saat edit (menjaga konsistensi data SKU)

#### Paket PC Builder (`/master/pc-packages`)
- CRUD paket rekomendasi komponen PC
- Setiap paket memiliki:
  - Nama, tipe (gaming/kreator/office/workstation), rentang budget (3-5jt/5-10jt/10-20jt/20jt+)
  - Badge opsional (BEST SELLER, PILIHAN ENTHUSIAST, dll.)
  - Deskripsi singkat
  - 8 slot komponen: CPU, GPU, Motherboard, RAM, Storage, PSU, PC Case, CPU Cooler
- List produk per slot **difilter sesuai kategorinya** — slot CPU hanya tampilkan produk kategori CPU, dll.
- Komponen wajib: CPU, GPU, RAM, Storage (tidak bisa simpan tanpa keempatnya)
- Komponen opsional: Motherboard, PSU, PC Case, CPU Cooler
- Validasi di frontend (visual error per slot) + backend (ValidationException)
- Ringkasan real-time: jumlah komponen wajib terisi, total komponen, estimasi harga

#### Diskon (`/discounts`)
- CRUD diskon dengan periode waktu (tanggal mulai & berakhir)
- Satu diskon dapat mencakup banyak produk
- Tipe diskon per produk: persentase (%) atau nominal (Rp)
- Preview harga setelah diskon secara real-time di form
- Status otomatis: **Berjalan** (aktif & dalam periode) / **Terjadwal** (aktif tapi belum mulai) / **Non-aktif**
- Pencarian produk untuk ditambahkan ke daftar diskon

### CMS Halaman Depan (`/landingpage/*`)
Semua section halaman depan dapat diedit oleh admin tanpa menyentuh kode:

| Section | URL |
|---------|-----|
| Header & Navigasi | `/landingpage/header` |
| Banner Gaming PC | `/landingpage/gaming-pc` |
| Partner Brand | `/landingpage/partner-brand` |
| Telusuri Kategori | `/landingpage/searching-category` |
| Produk Unggulan | `/landingpage/featured-section` |
| Keunggulan Kami | `/landingpage/why-choose-us` |
| Testimonial | `/landingpage/testimonial` |
| Footer | `/landingpage/footer` |

### Manajemen Akses

#### Pengguna (`/users`)
- CRUD pengguna admin
- Assign peran (role) per pengguna
- Form via side sheet

#### Hak Akses / Role (`/roles`)
- CRUD role
- Assign banyak izin (permissions) per role menggunakan SelectTags (multi-select)
- Form via side sheet

#### Izin / Permission (`/permissions`)
- CRUD permission
- Konvensi penamaan: `resource-action` (contoh: `product-create`, `brand-edit`)
- Form via side sheet

### Settings (Per-User)
- **Profil** — nama, email, foto profil
- **Password** — ganti kata sandi
- **Tampilan** — tema warna (light mode)
- **Two-Factor Auth** — aktifkan/nonaktifkan 2FA via OTP

---

## Autentikasi & Keamanan

- Login & Register via Laravel Fortify
- **Two-Factor Authentication (2FA)** — OTP berbasis TOTP
- Verifikasi email setelah register
- Reset password via email
- RBAC (Role-Based Access Control) via Spatie Permissions — setiap fitur admin dilindungi izin spesifik
- Throttle middleware pada operasi sensitif (login, CRUD)
- Method spoofing (`_method: PUT`) untuk upload file via POST (workaround Laravel + multipart)

---

## Model & Database

| Model | Tabel | Keterangan |
|-------|-------|-----------|
| `User` | `users` | Pengguna sistem |
| `Category` | `categories` | Kategori produk (mendukung parent-child) |
| `Brand` | `brands` | Brand/produsen |
| `Product` | `products` | Produk utama |
| `ProductSku` | `product_skus` | Varian produk (harga, stok, berat) |
| `ProductAttribute` | `product_attributes` | Nama atribut (Warna, Ukuran, dll.) |
| `ProductAttributeValue` | `product_attribute_values` | Nilai atribut per SKU |
| `ProductImage` | `product_images` | Galeri foto produk |
| `Discount` | `discounts` | Header diskon (judul, periode) |
| `DiscountItem` | `discount_items` | Detail diskon per produk (tipe + nilai) |
| `PcPackage` | `pc_packages` | Paket rekomendasi PC Builder |
| `PcPackageItem` | `pc_package_items` | Komponen per slot per paket |
| `Order` | `orders` | Pesanan |
| `OrderItem` | `order_items` | Item dalam pesanan |
| `Address` | `addresses` | Alamat pengiriman |
| `Header` | `headers` | CMS: Header & Navigasi |
| `GamingPc` | `gaming_pcs` | CMS: Banner Gaming PC |
| `PartnerBrandSection` | `partner_brand_sections` | CMS: Partner Brand |
| `SearchingCategory` | `searching_categories` | CMS: Telusuri Kategori |
| `FeaturedSection` | `featured_sections` | CMS: Produk Unggulan |
| `WhyChooseUs` | `why_choose_us` | CMS: Keunggulan Kami |
| `Testimonial` | `testimonials` | CMS: Testimonial |
| `Footer` | `footers` | CMS: Footer |
| `Appearance` | `appearances` | Pengaturan tampilan & nama aplikasi |

---

## Changelog

Format: `[Tanggal] Tipe — Deskripsi`

---

### [17 Mei 2026]

#### Ditambahkan
- **Fitur Paket PC Builder (admin)** — halaman Index dan Form untuk membuat/mengedit paket rekomendasi PC
- **Validasi komponen wajib pada Form Paket PC** — CPU, GPU, RAM, Storage wajib diisi; Motherboard, PSU, Case, Cooling opsional. Error ditampilkan per slot secara visual + validasi backend
- **Filter produk per slot di Form Paket PC** — setiap slot ComboBox hanya menampilkan produk dari kategori yang relevan (slot CPU → produk kategori CPU, slot GPU → GPU, dst.)
- **Ringkasan form Paket PC** — counter "Komponen wajib X/4" berubah hijau/merah real-time
- **Kategori COOLING** — ditambahkan ke seeder di bawah grup GAMING & PC COMPONENTS
- **5 paket PC seeder** untuk testing frontend PC Builder:
  - Gaming Starter — Budget (3-5jt)
  - Gaming Mid-Range — AMD (5-10jt)
  - Gaming High-End — AMD Flagship (10-20jt)
  - Kreator Konten Pro (10-20jt)
  - Office Produktif — Intel (5-10jt)
- **Produk seeder baru** (PSU, PC Case, Cooling, budget CPU/GPU, Intel MOBO):
  - CPU: Core i5-13400F
  - GPU: Radeon RX 6600 8GB
  - MOBO: ASUS Prime B760M-K D4 (Intel LGA1700)
  - PSU: Corsair RM850x 850W, Seasonic Focus GX-650 650W
  - PC CASE: Lian Li O11 Dynamic EVO, NZXT H7 Flow
  - COOLING: ROG Ryujin III 360 AIO, Noctua NH-D15, Corsair iCUE H150i Elite 360mm
- **Server-side pagination** untuk halaman Paket PC Builder dan Diskon
- **DataTable component** — komponen tabel terpusat dengan fitur lengkap: search (debounce 400ms), pilih baris per halaman (10/25/50/100), pagination, toggle kolom, teks bahasa Indonesia

#### Diperbarui
- **Semua halaman index katalog** (Kategori, Brand, Produk, Paket PC, Diskon) — tampilan seragam menggunakan DataTable + composable `useDataTable`
- **Form Paket PC** — native HTML `<select>` diganti shadcn `<Select>` untuk Tipe dan Budget; slot komponen menggunakan `<ComboBox>` dengan pencarian
- **Form Diskon** — custom toggle button diganti shadcn `<Switch>`; raw `<input type="number">` diganti shadcn `<Input>`
- **Form Kategori** — field Deskripsi diubah dari `<Input>` (single line) menjadi `<Textarea>`
- **UserForm** — semua teks diterjemahkan ke Bahasa Indonesia (label, placeholder, judul sheet, tombol)
- **RoleForm** — semua teks diterjemahkan ke Bahasa Indonesia; toast message diperbarui
- **PermissionForm** — semua teks diterjemahkan ke Bahasa Indonesia; toast message diperbarui
- **Sidebar admin** — diorganisasi ulang menjadi 4 grup: Dashboard, Katalog, Halaman Depan, Manajemen Akses; semua label Bahasa Indonesia; Diskon dipindah masuk ke grup Katalog
- **ProductSeeder** — produk "ROG Ryujin III 360 AIO" dipindah dari kategori PC CASE ke COOLING (kategori yang benar)
- **Parameter pagination** — distandarisasi ke `per_page` (snake_case) di semua controller dan composable

#### Dihapus
- **Dark mode** — dihapus, aplikasi hanya mendukung light mode
- **Custom toggle switch** di Form Diskon — diganti komponen shadcn `Switch`
- Label "Opsional" pada semua slot Paket PC — diganti dengan label yang lebih jelas: slot wajib ditandai `*` merah, slot opsional tetap berlabel "Opsional"

---

### Sebelum [17 Mei 2026]

#### Ditambahkan
- Halaman Diskon (admin) — CRUD diskon multi-produk dengan tipe persentase dan nominal
- Halaman Paket PC Builder (frontend) — wizard 3 langkah: pilih budget → pilih kebutuhan → lihat rekomendasi
- Halaman Shop — listing produk dengan filter kategori, brand, harga
- Halaman Wishlist, Lacak Pesanan, Blog, Kontak
- CMS Halaman Depan — 8 section yang dapat diedit admin
- Two-Factor Authentication (2FA) via Laravel Fortify
- RBAC via Spatie Laravel Permissions
- Composable `useDataTable` untuk menangani state search, pagination, dan per-page secara terpusat
- Composable `useCart` untuk state keranjang belanja (localStorage)
- Komponen `DataTable` berbasis TanStack Vue Table
- Komponen `ComboBox` untuk select dengan pencarian (banyak pilihan)
- Komponen `SelectTags` untuk multi-select (dipakai di RoleForm untuk assign permissions)

---

## Catatan Arsitektur

### Pola yang Digunakan
- **Controller → Service → Repository → Model** — controller tipis, logika bisnis di Service, akses data di Repository
- **Inertia.js** — SPA routing tanpa API JSON; data di-pass langsung dari controller ke Vue page via `Inertia::render()`
- **Server-side pagination** — semua DataTable menggunakan `->paginate()` di backend, bukan pagination frontend
- **Method spoofing** — PUT/PATCH dengan file upload menggunakan POST + `_method: put` (workaround multipart/form-data Laravel)
- **Draft localStorage** — Form Produk menyimpan draft otomatis sehingga tidak hilang jika halaman di-refresh

### Konvensi Penamaan
- Route: `master.products.index`, `discounts.store`, `landingpage.header.update`
- Permission: `resource-action` — contoh: `product-create`, `brand-edit`, `category-delete`
- Slot PC Builder: `cpu`, `gpu`, `mobo`, `ram`, `ssd`, `psu`, `case`, `cooling`

### Komponen Wajib per Slot PC Builder

| Slot | Wajib | Kategori Produk |
|------|-------|----------------|
| CPU | Ya | CPU |
| GPU | Ya | GPU |
| Motherboard | Tidak | MOBO |
| RAM | Ya | RAM |
| Storage | Ya | STORAGE |
| PSU | Tidak | PSU |
| PC Case | Tidak | PC CASE |
| CPU Cooler | Tidak | COOLING |
