# Fitur: Setelan Admin

## Deskripsi

Semua konfigurasi runtime yang bisa diubah dari admin panel, tanpa perlu edit `.env` atau deploy ulang.

---

## Halaman Setelan

| Halaman | Route Name | Controller | Permission |
|---------|-----------|-----------|-----------|
| Profil Toko | `admin-settings.profile.*` | `Settings/StoreProfileController` | `setting-store` |
| Pengiriman | `admin-settings.shipping.*` | `Settings/ShippingController` | `setting-shipping` |
| Pembayaran | `admin-settings.payment.*` | `Settings/PaymentController` | `setting-payment` |
| Karir | `admin-settings.career.*` | `Settings/CareerSettingController` | `career-setting-page` |
| AI Chat | `admin-settings.chat-ai.*` | `Settings/ChatAiController` | `chat-ai-setting` |
| Affiliate | `admin-settings.affiliate.*` | `Settings/AffiliateSettingController` | `affiliate-setting` |
| Clipper | `admin-settings.clipper.*` | `Settings/ClipperSettingController` | (admin group) |

---

## Profil Toko

Halaman `settings/StoreProfile.vue` menulis ke **dua tempat sekaligus**:

- **`StoreSetting`** (key–value): `store_name`, `store_phone`, `store_email`, `store_address`,
  `whatsapp_number`, dan semua template pesan WhatsApp (lihat bagian di bawah). Hanya
  `store_name` yang `required`.
- **`Appearance`** (baris terbaru): `name_app`, `icon_app`, `logo_app`. Ini yang dipakai
  `app.blade.php` untuk `<title>` dan **favicon** — `icon_app` kosong berarti favicon jatuh ke
  `/favicon.ico` bawaan. Jadi ganti icon tab browser = upload di halaman ini, bukan ganti file.

> **Form-nya `form.post()` + `_method: 'put'`, jangan diubah ke `form.put()`.**
> Halaman ini mengunggah file (`app_icon`, `app_logo`) sehingga `forceFormData: true`, dan PHP
> **tidak mem-parse body `multipart/form-data` pada request PUT** — request sampai ke Laravel
> dalam keadaan kosong. Gejalanya menyesatkan: kolom sudah diisi tapi tetap muncul
> *"The store name field is required"*, dan upload icon/logo diam-diam tidak pernah tersimpan.
> Route tetap `Route::put`; Laravel membaca `_method` untuk mengarahkannya.

---

## WhatsApp

Semua tombol WhatsApp di frontend — tombol melayang, keranjang, detail produk, PC Builder,
Portfolio, Lacak Pesanan — memakai **satu nomor** dan template pesan yang diatur di
**Setelan → Profil Toko**.

### Alur datanya

```
config/whatsapp.php                daftar kolom + nilai default
        ↓
StoreSetting (key–value)           nilai yang diisi admin
        ↓
HandleInertiaRequests::whatsapp()  digabung, nomor dinormalkan
        ↓
prop `whatsapp` (semua halaman)
        ↓
useWhatsapp()                      composable perakit tautan
```

### `config/whatsapp.php` adalah sumber tunggalnya

Satu entri di `fields` mendefinisikan sekaligus: label di form admin, keterangannya, tinggi
textarea, variabel yang boleh dipakai, dan kalimat default. **Menambah konteks WhatsApp baru
cukup menambah satu entri di sana** — kolom di form admin, aturan validasi, dan prop yang
dikirim ke frontend ikut menyesuaikan sendiri. Tidak ada daftar kolom yang perlu diperbarui
di dua tempat.

| Key | Dipakai di | Variabel |
|-----|-----------|----------|
| `wa_msg_default` | Tombol melayang, menu mobile, Kontak, Beranda, Checkout | — |
| `wa_msg_product` | Detail produk | `{produk}` `{harga}` `{link}` |
| `wa_msg_cart_intro` | Kalimat sebelum daftar belanja | — |
| `wa_msg_cart_outro` | Kalimat setelah rincian total | — |
| `wa_msg_pcbuilder` | PC Builder | — |
| `wa_msg_package` | Portfolio / paket rakitan | `{paket}` |
| `wa_msg_track` | Lacak Pesanan | — |

### Aturan yang gampang dilanggar

> **Jangan tulis `https://wa.me/...` langsung di komponen.** Pakai `useWhatsapp()`. Nomor yang
> di-hardcode tidak bisa diubah admin, dan itulah asal masalah sebelumnya: nomornya sempat
> bercabang jadi **tiga** yang berbeda-beda antar halaman.

> **Kolom kosong berarti pakai default, bukan pesan kosong.** Nilainya tersimpan sebagai string
> `''`, bukan `null`, jadi `??` tidak menangkapnya — harus `trim(...) !== ''`. Kalau keliru,
> admin yang mengosongkan satu kolom akan menghilangkan pesannya sama sekali dari tautan WA.
> Aturan ini dipakai di **dua** tempat dan harus tetap sama: `HandleInertiaRequests::whatsapp()`
> (untuk frontend) dan `StoreProfileController::index()` (supaya form menampilkan kalimat yang
> benar-benar dipakai).

Nomor boleh ditulis `08…` maupun `628…`; `whatsapp()` merapikannya ke format `wa.me`.

**Rincian belanja di pesan keranjang dirakit di `Cart.vue`, bukan oleh admin.** Admin hanya
mengatur kalimat pembuka dan penutup — daftar item, varian, jumlah, harga, voucher, dan total
tetap dibentuk kode supaya formatnya tidak bisa rusak dari panel.

### Yang belum ikut terpusat

Dua tautan WhatsApp ini kolom URL bebas dan diatur di tempat lain:

- **Ikon WhatsApp di footer** — Landingpage → Footer, sebaris dengan Instagram/TikTok/Facebook.
- **Tombol "Chat Sekarang" di Beranda** — Landingpage → Why Choose Us, field
  `consultation_button_link`.

Keduanya tetap bisa diubah admin, tapi terpisah — dan inilah yang dulu bikin nomornya
bercabang. Kalau ada laporan "nomor WA-nya beda", cek dua tempat itu dulu.

`HelpSupport` **tidak lagi** menyimpan nomornya sendiri. Kolom `whatsapp_number` dan
`whatsapp_message` masih ada di tabel supaya data lama tidak hilang, tapi sudah tidak dikirim
form dan tidak dibaca frontend.

---

## Pengiriman (Shipper)

Settings: `shipper_api_key`, `shipper_origin_area_id`, `active_couriers`, `shipping_insurance`, `handling_fee`, `internal_delivery_*`

Ada tombol "Test Koneksi Shipper" untuk verifikasi API key.

---

## Pembayaran (Midtrans / Faspay)

Settings: `midtrans_server_key`, `midtrans_client_key`, `midtrans_environment`, `midtrans_enabled_payments`, `midtrans_merchant_id`, `bank_accounts`, `tax_enabled`, `tax_percentage`, `service_fee`

Ada tombol "Test Midtrans" untuk verifikasi koneksi.

Khusus superadmin: pilihan gateway aktif (`payment_gateway`: Midtrans / Faspay Xpress / tanpa gateway) dan semua setting `faspay_*`. Role lain yang punya `setting-payment` tidak melihat bagian ini, dan server membuang key tersebut dari request mereka. Faspay ditolak kalau Merchant ID, User ID, atau Password belum diisi. Tombol "Cek Koneksi Faspay" memakai inquiry transaksi fiktif (55 = kredensial salah, 03 = merchant tidak dikenal, 56 = IP belum di-whitelist). Error Faspay dibungkus `{"response_error":{...}}`; `postDebit()` membuka bungkusnya, dan respons tanpa kode dianggap gagal. Daftar channel boleh kosong (ikut channel yang terdaftar di akun Faspay). Checkbox channel hanya berisi channel yang terdaftar di merchant, diambil lewat Payment Channel Inquiry setelah kredensial tersimpan (cache 10 menit, key ikut kredensial); channel tersimpan yang tidak terdaftar tidak ikut tercentang dan terbuang saat simpan berikutnya. Kalau inquiry gagal, halaman menampilkan semua kode `CHANNELS` dengan peringatan. Halaman juga menampilkan URL notifikasi dan return URL yang harus didaftarkan ke Faspay. Bagian setting Midtrans hanya tampil saat `payment_gateway = midtrans`, bagian Faspay hanya saat `faspay`; pilihan `none` menyembunyikan keduanya. Error validasi per channel (`faspay_enabled_channels.N`) ikut ditampilkan di bawah daftar channel.

---

## Affiliate

Settings: `affiliate_enabled`, `affiliate_commission_rate`, `affiliate_min_withdrawal`, `affiliate_cookie_days`, `affiliate_cookie_reset_after_order`

Plus manajemen **SKU Rate** — rate komisi per SKU code khusus:
- POST `/settings/affiliate/sku-rates` → tambah rate per SKU
- POST `/settings/affiliate/sku-rates/bulk` → bulk import
- DELETE `/settings/affiliate/sku-rates/{skuCode}` → hapus

---

## Clipper

Settings: `clipper_rate_per_thousand`, `clipper_min_views`, `clipper_youtube_api_key`, `clipper_safe_browsing_key`

API key ditampilkan sebagai input password (tidak terlihat).

---

## AI Chat

Settings: `chat_ai_enabled`, `chat_ai_provider`, `chat_ai_model`, `chat_ai_api_key`, `chat_ai_temperature`, `chat_ai_role_permissions`

Ada tombol "Test Koneksi" untuk verifikasi API key dan model.

---

## Karir

Settings: `career_hrd_email`

---

## Pola Implementasi Setelan Baru

Jika perlu tambah halaman setelan baru:
1. Buat controller di `app/Http/Controllers/Settings/`
2. Buat migration insert key baru ke `store_settings`
3. Baca via `StoreSetting::get()`, tulis via `StoreSetting::set()`
4. Buat Vue page di `resources/js/pages/settings/`
5. Tambahkan route di `routes/web.php` prefix `settings/`
6. Tambahkan ke sidebar (AppSidebar.vue) di section "Setelan"
7. Dokumentasikan key baru di [`docs/settings.md`](../settings.md)

Lihat detail semua key di [`docs/settings.md`](../settings.md).
