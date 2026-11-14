# Fitur: Page Builder (Halaman Kustom)

Admin membuat halaman sendiri dari blok, atau membuat URL yang dialihkan (redirect). Menu: **Halaman Depan → Halaman Kustom**, permission `page-builder-page` (superadmin & admin).

## Files

| Bagian | Path |
|---|---|
| Model + konstanta | `app/Models/Page.php` (`TYPE_*`, `STATUS_*`, `LAYOUT_*`) |
| Service | `app/Services/PageService.php` (simpan, duplikat, whitelist blok) |
| Validasi | `app/Http/Requests/PageRequest.php` |
| Admin | `app/Http/Controllers/PageController.php` → `page-builder/Index.vue`, `page-builder/Edit.vue` |
| Publik | `app/Http/Controllers/Frontend/PageController.php` → `frontend/CustomPage.vue` |
| Renderer blok | `resources/js/components/page-blocks/PageBlock.vue`, `ProductGrid.vue` (+ `types.ts`) |
| Panel blok Produk | `resources/js/pages/page-builder/ProductPicker.vue` |
| Form sederhana | `resources/js/pages/page-builder/Simple.vue` |
| Harga & kartu produk | `app/Services/ProductCardService.php` (dipakai juga oleh `ShopController`) |
| Tes | `tests/Feature/PageBuilderTest.php` |

## Routing

Halaman publik dilayani oleh `Route::fallback` di baris terakhir `routes/web.php`, jadi hanya jalan kalau tidak ada route lain yang cocok. `PageRequest` menolak slug yang sudah dipakai route bawaan (dicek lewat `Route::getRoutes()->match()`), karena halaman seperti itu tidak akan pernah tampil.

- Draft dan slug yang tidak ada → 404. Admin bisa melihat draft di `/pages/{id}/preview`.
- `type = redirect` → `redirect($redirect_to, 301|302)`.
- Slug boleh bertingkat: `promo/ramadhan`.

## Halaman produk (form sederhana)

Tombol **Halaman produk** di daftar membuka `pages.create?mode=simple`: judul, URL, deskripsi, banner opsional, lalu pilih produk (pakai `ProductPicker`, default mode manual). Tidak ada tabel atau kolom baru: form ini menyimpan blok `hero` (judul + deskripsi + banner) dan satu blok `products` lewat `pages.store`/`pages.update` yang sama.

`PageController::isSimple()` menentukan editor yang dibuka di `pages.edit`: halaman yang bloknya persis `[products]` atau `[hero, products]` tanpa style dibuka di form sederhana, selain itu di builder lengkap. Kalau banner sudah berisi tulisan, admin mematikan "Tampilkan judul & deskripsi di atas banner". Ini menyimpan prop hero `hide_text`: gambar tampil utuh sesuai rasionya (bukan `cover`), dan judul tetap ada sebagai `h1.visually-hidden` untuk SEO dan pembaca layar. Opsi yang sama ada di builder lengkap.

`?builder=1` memaksa builder lengkap (link "Buka di builder lengkap"). Begitu admin menambah blok lain atau mengatur style, halaman otomatis selalu dibuka di builder lengkap.

## Struktur `blocks` (JSON)

```json
[{ "id": "x1", "type": "hero", "props": { "title": "…" }, "style": { "bg": "#fff", "py": "md", "hide": "mobile", "container": true } },
 { "id": "x2", "type": "columns", "props": { "gap": "4", "stack": "md" }, "style": {},
   "columns": [{ "span": 6, "blocks": [ … ] }, { "span": 6, "blocks": [ … ] }] }]
```

Tipe: `hero`, `text`, `image`, `button`, `spacer`, `html`, `columns`, `products`. Props yang boleh disimpan ada di `PageService::BLOCK_PROPS`; key lain dibuang.

Aturan yang dijaga server:
- Kolom hanya satu tingkat (Kolom di dalam Kolom ditolak), maksimal 4 kolom, span 1–12 (grid Bootstrap).
- Field link/gambar hanya boleh diawali `/`, `#`, `http(s)://`, `mailto:`, `tel:` (mencegah `javascript:`).
- Blok `html` hanya boleh ditambah atau diubah superadmin. Admin lain tetap boleh menyimpan halaman yang sudah berisi blok HTML selama isinya tidak berubah. `v-html` tidak menjalankan `<script>`.
- Blok `text` disanitasi DOMPurify saat dirender.

## Blok Produk

Props: `source` (`filter`|`manual`), `category_ids`, `brand_ids`, `exclude_ids`, `product_ids`, `on_sale`, `in_stock`, `sort` (newest|popular|rating|price_asc|price_desc), `limit` (maks 48), `per_row`, `title`, `more_label`, `more_url`.

- **filter**: produk aktif sesuai kategori (induk ikut membawa sub-kategori) dan brand, dikurangi `exclude_ids`. Produk baru yang cocok otomatis ikut tampil.
- **manual**: `product_ids` sesuai urutan pilihan admin. Isinya boleh **ID produk** (kartu produk utuh, harga termurah dari semua varian) atau **ID SKU** (kartu satu varian: nama + label varian, harga, diskon, stok, gambar varian, dan tombol Beli hanya untuk SKU itu, lewat `ProductCardService::skuCard()`). Kartu varian membuka `/product/{id}?sku={skuId}`, dan `ProductDetail.vue` memilih varian itu. Di picker, tombol + menambah produk utuh, tombol **Varian** membuka daftar SKU-nya. Kotak cari menerima nama produk maupun **kode SKU** (hanya di picker admin; pencarian toko tetap tidak memakai `sku_code`). Kalau yang diketik cocok dengan kode SKU, daftar varian produk itu langsung terbuka.
- Yang disimpan hanya props. Data produk (harga, diskon aktif, label event, stok) diisi saat render oleh `PageService::withProducts()`, jadi promo selalu live. Hitungannya sama dengan Shop karena memakai `ProductCardService`.
- Badge promo: nama event kalau diskonnya bagian dari event, selain itu `-X%` (lihat `docs/features` diskon / `lib/discount.ts`).
- Urutan panel picker: sumber (filter/manual) → cari → **daftar produk di halaman ini** → "Pengaturan tampilan" (judul, per baris, link lihat semua) yang terlipat kecuali sudah diisi. Item yang sudah dipilih ditandai "Ditambahkan" di hasil cari, dan di daftar pilihan diberi label "Semua varian" atau "Varian: …".
- Editor memanggil `GET /pages/products` untuk menampilkan hasil filter, daftar yang dikecualikan, dan pencarian di mode manual.

## Pratinjau

Tombol **Pratinjau** di editor mengirim isi editor (belum perlu disimpan) lewat axios ke `POST /pages/preview`. Server menormalisasi blok, menyimpannya di cache 1 jam per user, lalu mengembalikan URL `GET /pages/preview/{uuid}` yang dibuka di tab baru. Halaman itu dirender oleh `frontend/CustomPage` yang asli, jadi CSS toko, navbar, harga, dan promo produk sama persis dengan yang dilihat pengunjung. Sengaja tidak memakai form POST biasa karena token CSRF di `<meta>` bisa basi setelah login lewat Inertia (hasilnya 419).

`GET /pages/{id}/preview` tetap ada untuk versi yang sudah tersimpan.

## Menambah tipe blok baru

1. Tambah key + daftar props di `PageService::BLOCK_PROPS`.
2. Tambah ke `BlockType` di `page-blocks/types.ts`.
3. Tambah tampilan di `PageBlock.vue`.
4. Tambah definisi (label, ikon, default props, fields) di `DEFS` pada `page-builder/Edit.vue`.
