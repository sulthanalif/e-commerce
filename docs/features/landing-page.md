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
| Event Promo | `Landingpage/EventController.php` | `Event.php` | `landingpage/Events.vue` |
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
CRUD    /landingpage/events                 → landingpage.events.*
GET/PUT /landingpage/affiliate              → landingpage.affiliate.*
```

---

## Event Promo

- Punya `slug` unik untuk halaman event publik (`/event/{slug}`)
- Bisa diattach ke `discount_id` (diskon yang berlaku saat event)
- Punya tanggal mulai dan selesai (datetime)
- Gambar event (banner)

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

## Permission

| Permission | Deskripsi |
|-----------|-----------|
| `landingpage-page` | Akses semua halaman CMS landing page |
| `landingpage-event-create` | Buat event |
| `landingpage-event-edit` | Edit event |
| `landingpage-event-delete` | Hapus event |
