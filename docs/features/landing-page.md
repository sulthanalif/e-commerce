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
> dan `hero_description`.
>
> **Stat bar juga sudah pindah.** Kolomnya kini `Header.stats`, bukan `GamingPc.stats` —
> elemennya tampil di dalam hero, jadi tidak masuk akal kalau formnya ada di menu berbeda.
> Migrasi `move_stats_from_gaming_pcs_to_headers` ikut memindahkan isi lamanya.
| Searching Category | `Landingpage/SearchingCategoryController.php` | `SearchingCategory.php` | `landingpage/SearchingCategory.vue` |
| Featured Section | `Landingpage/FeaturedSectionController.php` | `FeaturedSection.php` | `landingpage/FeaturedSection.vue` |
| Why Choose Us | `Landingpage/WhyChooseUsController.php` | `WhyChooseUs.php` | `landingpage/WhyChooseUs.vue` |
| Testimonial | `Landingpage/TestimonialController.php` | `Testimonial.php` | `landingpage/Testimonial.vue` |
| Footer | `Landingpage/FooterController.php` | `Footer.php` | `landingpage/Footer.vue` |
| Partner Brand | `Landingpage/PartnerBrandSectionController.php` | `PartnerBrandSection.php` | `landingpage/PartnerBrand/Index.vue` + `Form.vue` |
| Kontak | `Landingpage/ContactSectionController.php` | `ContactSection.php` | `landingpage/Contact.vue` |
| Help & Support | `Landingpage/HelpSupportController.php` | `HelpSupport.php` | `landingpage/HelpSupport.vue` |

> **Help & Support tidak lagi mengatur nomor WhatsApp.** Nomor dan kalimat pesannya terpusat di
> Setelan → Profil Toko (lihat [settings-admin.md](settings-admin.md#whatsapp)). Halaman ini
> sekarang hanya mengatur tampilan tombolnya — label, deskripsi, dan jam operasional.
| PC Builder (hero/cara kerja/FAQ) | `Landingpage/PcBuilderSectionController.php` | `PcBuilderSection.php` | `landingpage/PcBuilderSection.vue` |
| Event Promo | `Landingpage/EventController.php` | `Event.php` | `landingpage/Events.vue` |
| Portfolio | `Landingpage/PortfolioController.php` (admin) + `PortfolioController.php` (publik) | `Portfolio.php` | `landingpage/Portfolio.vue` (admin) · `frontend/Portfolio.vue` + `frontend/PortfolioBuild.vue` (publik) |
| Affiliate Section | `Landingpage/AffiliateLandingpageController.php` | `AffiliateSection.php` | `landingpage/Affiliate.vue` |

**Frontend publik:** `LandingPageController@index` mengambil semua section dan render ke
`frontend/Home.vue`.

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
GET/PUT /landingpage/contact                → landingpage.contact.*
GET/PUT /landingpage/help-support           → landingpage.help-support.*
GET/PUT /landingpage/pc-builder-section     → landingpage.pc-builder-section.*
CRUD    /landingpage/events                 → landingpage.events.*
GET/PUT /landingpage/portfolio              → landingpage.portfolio.*
GET/PUT /landingpage/affiliate              → landingpage.affiliate.*
GET/PUT /landingpage/legal                  → landingpage.legal.*
```

**Halaman publik Kebijakan & Legal** (di luar prefix `/landingpage/`, tanpa auth):

```
GET /kebijakan/{slug?}         → legal.show      (pusat kebijakan 4 pilar)    → frontend/Legal.vue
GET /kebijakan-garansi         → redirect ke /kebijakan/kebijakan-garansi
GET /kebijakan-retur           → redirect ke /kebijakan/kebijakan-retur
GET /kebijakan-privasi         → redirect ke /kebijakan/kebijakan-privasi
GET /syarat-ketentuan          → redirect ke /kebijakan/syarat-ketentuan
```

**Halaman publik Portfolio** (di luar prefix `/landingpage/`, tanpa auth):

```
GET /portfolio             → portfolio       (showcase + daftar PC build) → frontend/Portfolio.vue
GET /portfolio/{package}   → portfolio.build (kustomisasi komponen)       → frontend/PortfolioBuild.vue
```

---

## Header/Hero — Gaya menu navbar

Tiap menu punya tombol **Aktif/Nonaktif** (`navbar.*.is_active`, bawaan aktif untuk data lama). Menu nonaktif tetap tersimpan dan bisa diedit di admin, tapi dibuang dari shared prop `siteHeader` di `HandleInertiaRequests`, jadi tidak tampil di navbar desktop maupun mobile. Tiap menu juga punya tombol Highlight (`navbar.*.is_highlight`). Gaya menu aktif dan highlight dipilih di bagian atas kartu Menu Navigasi, tersimpan di `headers.navbar_style` (`variant` a-d, `active_color`, `highlight_color`). Null berarti gaya bawaan C. CSS-nya di `resources/css/nav-styles.css`, dipakai navbar toko dan preview admin. `lib/navStyle.ts` menurunkan warna teks dari warna pilihan supaya tetap lolos 4,5:1.

### Ikon aksi navbar

Navbar hanya memuat **Cari, Akun, Keranjang**, ditambah tombol Rakit PC (dan hamburger di bawah 1200px). Lacak Pesanan, Wishlist (dengan jumlahnya), dan Pusat Bantuan ada di drawer Akun, baik untuk tamu (`.jp-drawer-quick` di bawah form login) maupun member, serta di drawer hamburger. Chat lewat tombol melayang `.jp-chat-float`. Ikon-ikon itu dilepas karena dobel dan memakan ruang menu, sehingga menu sering masuk "Lainnya" di layar 1366px. Container navbar juga dikunci di 1320px (`components.css`), tidak ikut menyempit ke 1140/960px seperti isi halaman, jadi 7 menu (2 di-highlight) muat tanpa "Lainnya" dari 1200px ke atas. Jangan menambah ikon ke navbar tanpa mengecek lagi apakah semua menu masih muat.

## Header/Hero — Banner Jumbotron

Slider hero di `frontend/Home.vue` bersifat **full-bleed** (`.jp-hero-slide` = `width: 100%`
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

### Mekanisme slider

Slide **tidak** ditumpuk dengan `display: none` — semuanya berjajar di dalam `.jp-hero-track`
(flex, tiap slide `flex: 0 0 100%`) dan track-nya digeser dengan `translate3d`.
`.jp-hero-carousel` yang menahan `overflow: hidden`.

| Perilaku | Cara kerja |
|----------|-----------|
| Autoplay | 5 detik. `startAutoplay()` memanggil `stopAutoplay()` dulu supaya interval tidak menumpuk saat kursor keluar-masuk berkali-kali. Mati kalau slide cuma satu |
| Geser kursor/sentuh | Pointer events di `.jp-hero-carousel`. Track ikut kursor real-time saat `pointermove` (transisi dimatikan), lepas ≥50px pindah slide, di bawah itu balik ke posisi semula |
| Perputaran | Slide terakhir dikloning di depan dan slide pertama di belakang. `trackSlides` = `[last, ...slides, first]`, jadi `pos` mulai dari **1**. Saat transisi mendarat di kloning, `snapTo()` memindahkan posisi ke slide asli **tanpa transisi** — tidak terlihat, dan tidak ada gerakan mundur melintasi semua slide |

> **Jangan pernah ubah `pos` langsung — pakai `movePos()`.** Fungsi itu menjepit nilainya ke
> `0..n+1` dan memasang timer snap. Dua-duanya wajib:
>
> - **Penjepitan.** Tanpa itu klik next berkali-kali dengan cepat menaikkan `pos` melewati ujung
>   track, dan hero berubah jadi **kotak hitam kosong**. Pernah terjadi, bisa direproduksi dengan
>   10 klik beruntun berjarak ~60ms.
> - **Timer, bukan cuma `transitionend`.** Transisi CSS yang diinterupsi perubahan nilai baru
>   **tidak** memicu `transitionend` sama sekali — persis yang terjadi saat klik cepat. Kalau snap
>   hanya bergantung pada event itu, penukaran kloning tidak pernah jalan.
| Animasi konten | `.jp-hero-slide.active` (di `pages/home.css`) menaikkan judul/tombol. `activateSlide()` menunda 2 frame lewat `requestAnimationFrame` agar transisi terpicu ulang |

> `requestAnimationFrame` tidak ada saat SSR (`resources/js/ssr.ts` aktif). Karena itu watcher
> `activateSlide` **tidak** boleh `immediate: true` — state awalnya diisi di `onMounted`.

### Posisi tombol bebas

Tiap slide bisa menaruh Tombol Utama dan Tombol Kedua di mana saja di atas gambar. Admin menyeret tombolnya di preview pada form Header (bagian "Posisi tombol di banner"), atau memakai panah keyboard (Shift = langkah 5%).

| Aspek | Nilai |
|-------|-------|
| Data | `jumbotron.*.button.pos` dan `button2.pos` = `{x, y}`, persen sudut kiri-atas tombol dari kiri/atas banner. `null` = tombol tetap di blok teks seperti dulu |
| Komponen | `components/frontend/HeroCtaLayer.vue`, dipakai **sama persis** oleh `Home.vue` dan preview admin. Data tombol diturunkan lewat `lib/heroCta.ts` |
| Ukuran | Semua dalam `cqw` (layer = `container-type: inline-size`), font `1.25cqw` = 16px di banner 1280px. Tombol membesar dan mengecil bersama gambar, jadi preview yang diperkecil identik dengan banner asli |
| Batas | Tombol dijepit supaya tidak keluar banner (x ≤ 100 − lebar tombol) |
| Breakpoint | Hanya ≥992px (`layout.css`). Di bawahnya ukuran berbasis `cqw` terlalu kecil untuk ditekan, jadi tombol kembali ke blok teks |

Preview admin hanya menampilkan gambar dan tombol, tanpa judul/deskripsi (yang ukurannya per breakpoint, bukan `cqw`). Sudut kanan-bawah banner tertutup tombol chat/WA mengambang di layar sempit, jadi hindari menaruh tombol di sana.

> **CSS frontend di `public/fe/` di-cache browser — versinya harus ikut berubah.**
> File-file itu bukan aset Vite, jadi namanya tidak ber-hash. `app.blade.php` menambahkan
> `?v=` dari `filemtime()` file-nya; **jangan** kembali ke angka manual. Dulu angkanya ditulis
> tangan (`?v=10`) dan lupa dinaikkan, sehingga di server browser tetap memakai `layout.css`
> lama yang belum punya `.jp-hero-track { display: flex }` — sementara JS-nya sudah menggeser
> track sejauh `-100%`. Akibatnya **banner hilang total**, dan hanya muncul kalau CSS dimuat
> paksa. Gejala khasnya: normal, hilang lagi setiap reload halaman biasa.
>
> `display: flex` track juga ditulis inline di `trackStyle` sebagai pengaman, karena display
> dan transform saling bergantung — salah satu ketinggalan, hero kosong.

### Search: tombol pemicu + overlay

Kolom search **tidak menetap di navbar**. Yang ada di navbar hanya tombol ikon
`.jp-search-trigger` (di dalam kelompok `.jp-navbar-actions`); kolomnya muncul sebagai overlay
`.jp-search-overlay` yang di-`Teleport` ke `body`.

Alasannya: sebagai kolom menetap, search cuma kebagian **111–187px bahkan di layar 1920px**,
karena menu (419–644px) dan blok aksi (301–342px) tidak mau menyusut. Versi dua baris sempat
dicoba (search jadi 514–839px) tapi ditolak karena tampilannya jadi berat.

Cara membukanya: klik tombol, tekan `/`, atau `Ctrl/Cmd+K`. Menutup: `Esc`, tombol ×, atau klik
latar. Input di-`focus()` lewat `nextTick` supaya keyboard mobile langsung terbuka.

> **Form-nya wajib punya `<button type="submit">`.** Tombol kaca pembesar di dalam overlay itu
> submit sungguhan, bukan ikon hiasan — form tanpa tombol submit **tidak memicu event `submit`
> sama sekali** saat pengguna menekan Enter. Input juga memasang `@keydown.enter.prevent`
> sebagai jalur kedua.

> Pintasan `/` dan `Ctrl+K` diabaikan kalau fokus sedang di `input`, `textarea`, atau elemen
> `contenteditable` — kalau tidak, mengetik garis miring di kolom lain akan membuka overlay.

Karena elemen `.jp-navbar-search` sudah tidak ada, aturan CSS-nya dihapus dari `components.css`,
`responsive/mobile.css`, dan `responsive/tablet.css`. Kelas `.jp-navbar-search-icon` **tetap
dipakai** oleh kolom search di dalam drawer mobile — jangan ikut dihapus.

### Urutan muat CSS frontend

`app.blade.php` memuatnya dengan urutan ini:

```
variables → base → components → layout → responsive/{desktop,tablet,mobile} → pages/*.css → product.css
```

**`pages/*.css` dimuat SETELAH `responsive/*.css`.** Jadi untuk elemen yang aturan dasarnya ada
di `pages/home.css` (mis. `.jp-brand-banner`), override mobile-nya **harus ditulis di file itu
juga** — menaruhnya di `responsive/mobile.css` tidak berpengaruh sama sekali karena kalah urutan
meski media query-nya cocok. Elemen yang dasarnya di `layout.css`/`components.css` tidak kena
masalah ini.

### Gaya inline mengunci responsivitas

Banner Partner Brand dulu seluruh tata letaknya ditulis `:style` di `Home.vue`. Gaya inline
mengalahkan stylesheet, sehingga **tidak ada breakpoint yang bisa menyesuaikannya** — di 390px
kotaknya jadi nyaris bujur sangkar dan `background-size: cover` memotong 60% lebar gambar.
Sekarang hanya `background-image` yang inline (memang dinamis dari admin); sisanya kelas
`.jp-brand-banner*`. Pola yang sama berlaku untuk elemen lain: kalau nilainya tidak dinamis,
jangan ditulis inline.

`min-height` banner disetel per breakpoint agar kotaknya mendekati rasio gambar 3:1 —
240px (768–991) · 300px (992–1199) · 360px (≥1200); di 768px ke atas potongannya nol.

**Di bawah 768px banner bergambar tidak lagi menimpakan teks di atas gambar.** Menimpakan teks
memaksa kotaknya lebih tinggi dari rasio 3:1, dan `cover` menutup selisihnya dengan memotong sisi
kiri-kanan — sempat hilang 60%, dan masih 18% setelah sekadar dipendekkan. Sekarang kelas
`.jp-brand-banner-photo` (dipasang Vue hanya kalau ada `banner_image`) memakai
`background-size: 100% auto` + `padding-top: 33.333%`. Persentase padding dihitung dari **lebar**,
jadi angka itu persis tinggi gambar 3:1: gambar tampil utuh di atas, teks turun ke bawahnya.
Banner tanpa gambar (gradient) tidak ikut didorong.

### Stat bar hero

Diatur di **Halaman Depan → Header & Navigasi**, kolom `Header.stats`. Boleh dikosongkan —
frontend memakai empat nilai bawaan di `Home.vue` kalau kosong.

`.jp-hero-stats-inner` memakai `repeat(var(--jp-stat-count, 4), 1fr)`; nilainya dikirim `Home.vue`
dari `heroStats.length`. Dulu dipatok `repeat(4, 1fr)`, jadi admin yang mengisi 3 stat menyisakan
satu sel kosong. Dikirim sebagai custom property, **bukan** `grid-template-columns` inline, supaya
CSS tetap bisa menimpanya per breakpoint.

Di mobile tetap 2 kolom, dan item terakhir dilebarkan penuh kalau jumlahnya ganjil
(`:last-child:nth-child(odd)`). Garis pemisahnya dihitung dari belakang
(`:nth-last-child(2):nth-child(odd)`) supaya tidak lagi mengasumsikan tepat 4 item seperti dulu.

### Nomor langkah PC Configurator

`responsive/mobile.css` mengecilkan kotak `.jp-config-step-number` jadi 36px, tapi
`pages/home.css` — yang dimuat **setelahnya** — menetapkan `font-size: 2xl` (30px), sehingga
angkanya tumpah keluar kotak dan baris langkahnya berantakan di mobile. Override mobile-nya
karena itu ada di `pages/home.css`, sekalian menggeser garis konektor `::before` dari `left: 23px`
(tengah lingkaran 48px) ke `16px` (tengah lingkaran 34px).

`logicalIndex(idx)` memetakan indeks di `trackSlides` ke indeks slide asli; dipakai untuk kelas
`active`, `loading="eager"` pada slide pertama, dan indikator dot.

---

## Kontak

Isi halaman publik `/contact`. Singleton seperti Footer & Help Support
(`ContactSectionService::getOrCreate()`).

Sebelumnya **seluruh isinya ditulis mati** di `frontend/Contact.vue` — nomor telepon, email,
alamat, dan jam operasional tidak bisa diubah admin sama sekali. Route-nya pun cuma
`Inertia::render('frontend/Contact')` tanpa props. Nilainya juga berbeda dari yang tersimpan di
`Header` maupun `HelpSupport`, jadi ada tiga versi nomor telepon yang beredar.

Kolom: `hero_title`, `hero_subtitle`, `info_title`, `info_desc`, `whatsapp_label`, `phone`,
`email`, `address`, `maps_link`, `hours` (JSON `[{day, time}]`), `form_title`, `form_desc`,
`topics` (JSON `[{icon, label}]`).

> **Nomor WhatsApp-nya bukan dari sini.** Baris WhatsApp memakai nomor terpusat dari
> Setelan → Profil Toko (lihat [settings-admin.md](settings-admin.md#whatsapp)), ditampilkan
> dalam format lokal `08xx` sementara tautannya tetap `628xx` milik wa.me. Kolom `phone` di
> section ini khusus nomor telepon biasa. Yang diatur di sini hanya `whatsapp_label`,
> keterangan kecil di bawah nomornya.

Baris jam bertuliskan "Tutup" otomatis diredupkan di frontend — pencocokannya `/tutup/i`, jadi
admin tidak perlu menandai apa pun.

Migrasi pembuatnya sekalian mengisi baris pertama dengan nilai yang selama ini tampil, supaya
halaman tidak berubah tampilannya begitu migrasi jalan.

Permission: `landingpage-contact-page` dan `landingpage-contact-edit`, mengikuti pola per-section
seperti Footer dan Help Support — **bukan** `landingpage-page` yang generik, karena role
superadmin pun tidak memilikinya.

---

## Event Promo

- Punya `slug` unik untuk halaman event publik (`/event/{slug}`)
- Bisa diattach ke `discount_id` (diskon yang berlaku saat event)
- Punya tanggal mulai dan selesai (datetime)
- **Boleh lebih dari satu event aktif di periode yang sama.** Tidak ada lagi validasi bentrok jadwal.
  Homepage menerima prop `activeEvents` (array) dan menampilkannya sebagai slider. Urutan slide:
  `sort_order` naik (field "Urutan di Slider" di form admin, default 0, angka kecil duluan); kalau
  sama, yang paling cepat berakhir di depan dan event tanpa `end_date` paling belakang.
  - Scroll-snap bawaan browser (`.jp-event-track`), jadi swipe di HP tanpa library.
  - Titik indikator selalu tampil kalau event > 1; tombol panah hanya muncul saat hover di desktop.
  - Autoplay 6 detik, berhenti saat hover/fokus/disentuh, dan mati kalau `prefers-reduced-motion`.
  - Countdown dihitung per slide dari satu jam bersama yang diperbarui per menit.
- **Pengaturan Stok Produk:**
  - Opsi `show_out_of_stock` di dalam `config` (`config.show_out_of_stock`).
  - **Default: false (nonaktif)** — produk dalam diskon event yang semua stok SKU-nya habis (`total_stock <= 0`) otomatis difilter dan tidak ditampilkan di halaman event publik (`/event/{slug}`).
  - Jika diaktifkan (true), produk habis tetap dimuat dengan status out-of-stock.
- **Banner Event:**
  - Rekomendasi kanvas: **1600×532px** (rasio ~3:1, widescreen hero).
  - Tampil di **Halaman Depan (Homepage)** pada section Active Event (`.jp-event-banner.jp-event-banner-photo`) dengan `aspect-ratio: 1600 / 532`, menjaga gambar tampil utuh sesuai rasio aslinya tanpa terpotong (*zero crop*).
  - Tampil di **Halaman Detail Event** (`/event/{slug}`) sebagai latar belakang hero responsif.
  - Form admin di `landingpage/Events/Form.vue` menyediakan preview dengan rasio `aspect-[1600/532]`.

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
- `pinned_product_ids` tampil duluan sesuai urutan array (diatur admin dengan tombol naik/turun); sisanya diacak

---

## Searching Category

- Kategori shortcut di search bar halaman utama
- Bisa attach beberapa `category_ids` dan `brand_ids`

---

## Partner Brand Section

Berbeda dari section lain — full CRUD karena bisa ada banyak partner brand. Hanya **satu** yang
tampil di halaman depan: baris `is_active` yang rentang `start_date`–`end_date`-nya mencakup hari
ini (`LandingPageController::resolvePartnerBrands()`). `PartnerBrandSectionService::hasOverlap()`
menolak simpan kalau jadwalnya bentrok dengan partner brand aktif lain.

### Kolom penting

| Kolom | Isi |
|-------|-----|
| `brand_id` | Brand yang dipamerkan |
| `product_ids` (JSON) | Produk yang ditampilkan |
| `pinned_product_ids` (JSON) | Sub-himpunan `product_ids` yang tampil paling depan |
| `section_title` | Judul section. Kosong → fallback `"{Brand} Collection"` |
| `banner_*` | Badge, judul, sub-judul, CTA, gambar, dan gradient banner di atas grid |

### Form admin (`PartnerBrand/Form.vue`)

- **Brand** pakai `ComboBox` ber-search (`components/ui/combo-box`), bukan `<select>` biasa —
  daftar brand terlalu panjang untuk di-scroll.
- **Produk** pakai `CompatibilityProductPickerModal` milik pc-builder dengan `multiple`, bukan
  daftar checkbox. Modal itu berbagi bentuk `SlotProduct`, jadi payload produk dipetakan ke
  `{id, name, product_code, category_name, brand_name, image}` di `pickerOptions`.
  > `imgSrc()` di modal menerima URL absolut (diawali `/`) maupun path storage mentah —
  > controller Partner Brand mengirim yang sudah ber-prefix `/storage/`.
- Produk terpilih tampil sebagai daftar dengan tombol **pin** 📌 dan hapus. Pin menentukan siapa
  yang pasti tampil di halaman depan sekaligus urutannya; tidak ada drag-and-drop, urutan pin
  mengikuti urutan klik.
- Boleh memilih lebih dari 8 produk — sisanya masuk rotasi acak (lihat bagian berikutnya).

### Aturan tampil di halaman depan

- **Maksimal 8 produk** — 4 kolom × 2 baris (`LandingPageController::PARTNER_BRAND_LIMIT`).
  Pakai `jp-product-grid` biasa, jadi ikut breakpoint yang sama dengan section produk lain.
- **Produk yang di-pin selalu dapat slot dan urut paling depan.** Sisa slotnya diisi dari produk
  lain secara **acak setiap halaman dimuat** (`partition` → `shuffle` → `take`), supaya produk
  yang tidak di-pin tetap kebagian tampil. Tidak ada cache di `index()`, jadi acaknya memang
  berubah tiap request — kalau nanti halaman depan di-cache, rotasi ini ikut beku.
- **Stok habis tidak ditampilkan.** Query-nya `whereHas('skus', stock > 0)` — produk yang semua
  SKU-nya nol tidak dikirim ke frontend sama sekali. Kalau habis semua, `resolvePartnerBrands()`
  mengembalikan `null` dan section-nya hilang.
- `section_title` dirender dengan **kata terakhir diberi warna aksen**, meniru `Collection` pada
  judul default. Logikanya `partnerBrandTitle` di `Home.vue` dan `sectionTitleParts` di form.

Preview di form admin memakai batas yang sama (8, pinned dulu, stok habis disembunyikan) dan
memberi tahu berapa produk yang masuk rotasi acak — tapi preview-nya sendiri tidak diacak, jadi
yang ditampilkan cuma salah satu kemungkinan.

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
