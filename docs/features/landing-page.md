# Fitur: Landing Page CMS

## Deskripsi

Halaman utama dikelola via CMS admin. Setiap section punya controller, model, dan Vue page terpisah.

---

## Files

| Section | Controller | Model | Vue Page |
|---------|-----------|-------|----------|
| Header/Hero | `Landingpage/HeaderController.php` | `Header.php` | `landingpage/Header.vue` |
| Gaming PC | `Landingpage/GamingPcController.php` | `GamingPc.php` | `landingpage/GamingPc.vue` |
| Searching Category | `Landingpage/SearchingCategoryController.php` | `SearchingCategory.php` | `landingpage/SearchingCategory.vue` |
| Featured Section | `Landingpage/FeaturedSectionController.php` | `FeaturedSection.php` | `landingpage/FeaturedSection.vue` |
| Why Choose Us | `Landingpage/WhyChooseUsController.php` | `WhyChooseUs.php` | `landingpage/WhyChooseUs.vue` |
| Testimonial | `Landingpage/TestimonialController.php` | `Testimonial.php` | `landingpage/Testimonial.vue` |
| Footer | `Landingpage/FooterController.php` | `Footer.php` | `landingpage/Footer.vue` |
| Partner Brand | `Landingpage/PartnerBrandSectionController.php` | `PartnerBrandSection.php` | `landingpage/PartnerBrand.vue` |
| Help & Support | `Landingpage/HelpSupportController.php` | `HelpSupport.php` | `landingpage/HelpSupport.vue` |
| PC Builder (hero/cara kerja/FAQ) | `Landingpage/PcBuilderSectionController.php` | `PcBuilderSection.php` | `landingpage/PcBuilderSection.vue` |
| Event Promo | `Landingpage/EventController.php` | `Event.php` | `landingpage/Events.vue` |
| Series / Portfolio | `Landingpage/SeriesController.php` (admin) + `SeriesPageController.php` (publik) | `Series.php` | `landingpage/Series/{Index,Form}.vue` (admin) · `frontend/Series{Page,Index}.vue` (publik) |
| Affiliate Section | `Landingpage/AffiliateLandingpageController.php` | `AffiliateSection.php` | `landingpage/Affiliate.vue` |

**Frontend publik:** `LandingPageController.php` mengambil semua section dan render ke `Welcome.vue`.

---

## Route

Semua di prefix `/landingpage/` dengan permission `landingpage-page`.

```
GET/PUT /landingpage/header                 → landingpage.header.*
GET/PUT /landingpage/gaming-pc              → landingpage.gaming-pc.*
GET/PUT /landingpage/searching-category     → landingpage.searching-category.*
GET/PUT /landingpage/featured-section       → landingpage.featured-section.*
GET/PUT /landingpage/why-choose-us          → landingpage.why-choose-us.*
GET/PUT /landingpage/testimonial            → landingpage.testimonial.*
GET/PUT /landingpage/footer                 → landingpage.footer.*
CRUD    /landingpage/partner-brand          → landingpage.partner-brand.*
GET/PUT /landingpage/help-support           → landingpage.help-support.*
GET/PUT /landingpage/pc-builder-section     → landingpage.pc-builder-section.*
CRUD    /landingpage/events                 → landingpage.events.*
CRUD    /landingpage/series                 → landingpage.series.*
GET/PUT /landingpage/affiliate              → landingpage.affiliate.*
```

**Halaman publik Series** (di luar prefix `/landingpage/`, tanpa auth):

```
GET /series           → series.index (listing semua series aktif)  → frontend/SeriesIndex.vue
GET /series/{slug}     → series.show  (halaman showcase satu series) → frontend/SeriesPage.vue
```

---

## Event Promo

- Punya `slug` unik untuk halaman event publik (`/event/{slug}`)
- Bisa diattach ke `discount_id` (diskon yang berlaku saat event)
- Punya tanggal mulai dan selesai (datetime)
- Gambar event (banner)

---

## Series / Portfolio

Halaman showcase produk bertema (mis. koleksi rakitan / kolaborasi), meniru pola **Event** tapi diperkaya blok portfolio. Full CRUD (banyak entry, berbasis `slug`).

- **Admin CRUD:** `SeriesController` (pola sama dengan `EventController` — `HasMiddleware`, `index/create/store/edit/update/destroy`).
- **Publik:** `SeriesPageController@show($slug)` (pola `EventPageController`) render `frontend/SeriesPage.vue`; `@index` render listing `frontend/SeriesIndex.vue`.
- **Konten (kolom `series`):**
  - `name`, `slug` (unik), `is_active`, `sort_order`, `tagline`, `hero_description`, `story`, `theme_color`, `hero_image`.
  - `config` (JSON) — `bg_color`, `text_color`, `btn_color`, `btn_text_color`, `cta_text`, `cta_link`.
  - `feature_blocks` (JSON) — `[{title, description, image, layout: left|right}]`, blok gambar/teks bergantian.
  - `gallery` (JSON) — array path gambar.
  - `specs` (JSON) — `[{label, value}]`, tabel spesifikasi.
  - `product_ids` (JSON) — produk katalog yang ditampilkan (pola sama `FeaturedSection`).
- **Produk:** di-resolve oleh `App\Support\SeriesProductMapper::map($product_ids)` → bentuk kartu produk yang cocok dengan `AddToCartModal` (`ModalProduct`). Mapper ini mengekstrak logika mapping yang juga dipakai `LandingPageController` (featured/partner-brand).
- **Gambar:** hero, gambar tiap feature block, dan gallery di-upload via `ImageHandler` ke folder `series/`. DB menyimpan path mentah; controller publik menambahkan prefix `/storage/`.
- **CTA:** jika `config.cta_link` diisi → tombol mengarah ke link tsb; jika kosong → tombol "Order via WhatsApp" (nomor dari `helpSupport.whatsapp_number` / `siteHeader.number`, pola sama seperti keranjang).

---

## Featured Section

- Berisi list produk yang di-feature di halaman utama
- Bisa dipilih produk manual atau kategori
- `product_ids` disimpan sebagai JSON array

---

## Searching Category

- Kategori shortcut di search bar halaman utama
- Bisa attach beberapa `category_ids` dan `brand_ids`

---

## Partner Brand Section

Berbeda dari section lain — full CRUD karena bisa ada banyak partner brand.

---

## PC Builder Section

Beda dari section lain di file ini — bukan dikonsumsi oleh `Welcome.vue`, tapi oleh halaman publik `/pc-builder` (`PcPackageController@builderIndex`, lihat [pc-builder.md](pc-builder.md)). Isinya:

- `hero_badge`, `hero_title`, `hero_desc` — hero di atas halaman
- `how_it_works` (JSON array `{title, desc}`) — section "Cara Kerja"
- `faq` (JSON array `{question, answer}`) — section FAQ

---

## Permission

| Permission | Deskripsi |
|-----------|-----------|
| `landingpage-page` | Akses semua halaman CMS landing page |
| `landingpage-event-create` | Buat event |
| `landingpage-event-edit` | Edit event |
| `landingpage-event-delete` | Hapus event |
| `landingpage-series-page` | Akses halaman CMS Series / Portfolio |
| `landingpage-series-create` | Buat series |
| `landingpage-series-edit` | Edit series |
| `landingpage-series-delete` | Hapus series |
