# Fitur: Landing Page CMS

## Deskripsi

Halaman utama dikelola via CMS admin. Setiap section punya controller, model, dan Vue page terpisah.

---

## Files

| Section | Controller | Model | Vue Page |
|---------|-----------|-------|----------|
| Header/Hero | `Landingpage/HeaderController.php` | `Header.php` | `landingpage/Header.vue` |
| Gaming PC | `Landingpage/GamingPcController.php` | `GamingPc.php` | `landingpage/GamingPc.vue` |

> **Widget PC Configurator:** tombol budget & kebutuhannya **bukan** lagi dari
> `GamingPc.budgets`/`usages` — kedua kolom itu sudah dilepas dari model, request, dan DTO.
> Sekarang satu master dengan `/pc-builder`, diatur di **Katalog → Budget & Kebutuhan**
> (lihat `docs/features/pc-builder.md`). Panel pengaturannya di halaman admin Gaming PC
> diganti catatan penunjuk. Yang masih diatur di sana: `configurator_title`, `hero_title`,
> `hero_description`, dan `stats` (stat bar bawah hero).
| Searching Category | `Landingpage/SearchingCategoryController.php` | `SearchingCategory.php` | `landingpage/SearchingCategory.vue` |
| Featured Section | `Landingpage/FeaturedSectionController.php` | `FeaturedSection.php` | `landingpage/FeaturedSection.vue` |
| Why Choose Us | `Landingpage/WhyChooseUsController.php` | `WhyChooseUs.php` | `landingpage/WhyChooseUs.vue` |
| Testimonial | `Landingpage/TestimonialController.php` | `Testimonial.php` | `landingpage/Testimonial.vue` |
| Footer | `Landingpage/FooterController.php` | `Footer.php` | `landingpage/Footer.vue` |
| Partner Brand | `Landingpage/PartnerBrandSectionController.php` | `PartnerBrandSection.php` | `landingpage/PartnerBrand.vue` |
| Help & Support | `Landingpage/HelpSupportController.php` | `HelpSupport.php` | `landingpage/HelpSupport.vue` |
| PC Builder (hero/cara kerja/FAQ) | `Landingpage/PcBuilderSectionController.php` | `PcBuilderSection.php` | `landingpage/PcBuilderSection.vue` |
| Event Promo | `Landingpage/EventController.php` | `Event.php` | `landingpage/Events.vue` |
| Portfolio | `Landingpage/PortfolioController.php` (admin) + `PortfolioController.php` (publik) | `Portfolio.php` | `landingpage/Portfolio.vue` (admin) · `frontend/Portfolio.vue` + `frontend/PortfolioBuild.vue` (publik) |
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
GET/PUT /landingpage/portfolio              → landingpage.portfolio.*
GET/PUT /landingpage/affiliate              → landingpage.affiliate.*
```

**Halaman publik Portfolio** (di luar prefix `/landingpage/`, tanpa auth):

```
GET /portfolio             → portfolio       (showcase + daftar PC build) → frontend/Portfolio.vue
GET /portfolio/{package}   → portfolio.build (kustomisasi komponen)       → frontend/PortfolioBuild.vue
```

---

## Header/Hero — Banner Jumbotron

Slider hero di `Welcome.vue`/`Home.vue` bersifat **full-bleed** (`.jp-hero-slide` = `width: 100%`
selebar viewport, `aspect-ratio: 1200/600`, gambar `object-fit: contain`). Karena tidak dibatasi
container, di monitor 1920px gambar direntangkan selebar 1920px — dan di layar Retina sampai 2×
lagi dari itu.

**Konsekuensinya: lebar sumber harus ≥ lebar tampil, kalau tidak banner pasti pecah.**

| Aspek | Nilai |
|-------|-------|
| Rasio | 2:1 (`aspect-ratio: 1200/600` di `layout.css`) |
| Rekomendasi upload | **2400×1200px** (2× dari layout, aman untuk layar lebar & Retina) |
| Minimum lebar | 1920px |
| Cap penyimpanan | 2400px, WebP q90 (`HeaderService::update()`) |

`ImageHandler::convertToWebp()` memakai **`scaleDown()`**, bukan `scale()` — gambar yang lebih
kecil dari cap dibiarkan apa adanya (tidak di-upscale palsu), yang lebih besar baru dikecilkan.
Jangan diganti ke `scale()`: itu meng-upscale gambar kecil jadi file besar tanpa tambahan detail.

> **Jangan turunkan cap `width` di `HeaderService` ke 1200 lagi.** Itu penyebab bug banner pecah:
> upload 2400px yang bagus ikut dipotong jadi 1200px, lalu direntangkan balik oleh browser.

---

## Event Promo

- Punya `slug` unik untuk halaman event publik (`/event/{slug}`)
- Bisa diattach ke `discount_id` (diskon yang berlaku saat event)
- Punya tanggal mulai dan selesai (datetime)
- Gambar event (banner)

---

## Portfolio

Halaman showcase rakitan PC — **singleton**, satu halaman publik di `/portfolio` (pola CMS sama seperti Footer & Help Support: `index` + `update`, tanpa CRUD).

- **Admin:** `Landingpage/PortfolioController` → `landingpage/Portfolio.vue`.
- **Publik:** `PortfolioController@index` → `frontend/Portfolio.vue`; `@show` → `frontend/PortfolioBuild.vue`.
- **Model:** `Portfolio.php` / tabel `portfolios`. Akses barisnya lewat `Portfolio::singleton()`.
- **Konten (kolom `portfolios`):**
  - `name`, `is_active`, `tagline`, `hero_description`, `story`, `hero_image`.
  - `config` (JSON) — `cta_text`, `cta_link`.
  - `feature_blocks` (JSON) — `[{title, description, image, layout: left|right}]`.
  - `gallery` (JSON) — array path gambar.
  - `specs` (JSON) — `[{label, value}]`.
  - `pc_package_ids` (JSON) — **PC Package** mana yang dipamerkan (lihat [pc-builder.md](pc-builder.md)).
- **Build:** di-resolve `PcPackageService::formatByIds()`, urut sesuai pilihan admin. Paket tanpa komponen otomatis disembunyikan dari halaman publik (dan ditandai di form admin).
- **Kustomisasi:** `/portfolio/{package}` menampilkan tiap slot komponen sebagai accordion dengan **selisih harga terhadap konfigurasi bawaan** (`+ Rp …` / `− Rp …` / `Termasuk`), total live, dan tombol tambah ke keranjang. Filter kompatibilitas memakai composable bersama `usePcCompat.ts` (dipakai juga oleh `/pc-builder`).
- **Gambar:** hero, gambar feature block, dan gallery di-upload via `ImageHandler` ke folder `series/`. DB menyimpan path mentah; controller publik menambahkan prefix `/storage/`.
- **CSS:** `public/fe/assets/css/pages/portfolio.css` (kelas `jp-pf-*` untuk listing, `jp-pfb-*` untuk halaman kustomisasi).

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
| `landingpage-portfolio-page` | Akses halaman CMS Portfolio |
| `landingpage-portfolio-edit` | Simpan perubahan Portfolio |
