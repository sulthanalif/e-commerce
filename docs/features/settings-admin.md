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
  `whatsapp_number`. Hanya `store_name` yang `required`.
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

## Pengiriman (Shipper)

Settings: `shipper_api_key`, `shipper_origin_area_id`, `active_couriers`, `shipping_insurance`, `handling_fee`, `internal_delivery_*`

Ada tombol "Test Koneksi Shipper" untuk verifikasi API key.

---

## Pembayaran (Midtrans)

Settings: `midtrans_server_key`, `midtrans_client_key`, `midtrans_environment`, `midtrans_enabled_payments`, `midtrans_merchant_id`, `bank_accounts`, `tax_enabled`, `tax_percentage`, `service_fee`

Ada tombol "Test Midtrans" untuk verifikasi koneksi.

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
