# Settings — Semua Key StoreSetting

Semua konfigurasi runtime disimpan di tabel `store_settings` (key-value store).
Diakses via `StoreSetting::get('key', 'default')` dan `StoreSetting::set('key', $value)`.

---

## Profil Toko

| Key | Tipe | Default | Deskripsi |
|-----|------|---------|-----------|
| `store_name` | string | `Jaya PC Jakarta` | Nama toko |
| `store_phone` | string | `081280097479` | Nomor telepon toko |
| `store_email` | string | `info@jayapc.com` | Email toko |
| `store_address` | string | `Jl. Raya Jakarta No. 1` | Alamat lengkap toko |
| `store_province` | string | `DKI Jakarta` | Provinsi toko |
| `store_city` | string | `Jakarta Pusat` | Kota toko |
| `store_postal_code` | string | `10110` | Kode pos toko |
| `bank_accounts` | JSON array | BCA + Mandiri | Daftar rekening bank (array of {bank, account_number, account_name}) |

**Halaman setelan:** `admin-settings.profile.*` → `Settings/StoreProfileController`

---

## Notifikasi & Chat

| Key | Tipe | Default | Deskripsi |
|-----|------|---------|-----------|
| `chat_enabled` | bool | true | Live chat pelanggan. Mati: tombol chat di toko hilang dan pengiriman pesan ditolak |
| `chat_guest_enabled` | bool | true | Chat tanpa login. Mati: tamu diarahkan ke login atau WhatsApp. Di produksi juga butuh `TURNSTILE_SECRET_KEY` |
| `pusher_enabled` | bool | false | Broadcast pesan chat ke Pusher. Mati: inbox staf memakai polling |
| `pusher_app_id` | string | `PUSHER_APP_ID` | App ID Pusher |
| `pusher_app_key` | string | `PUSHER_APP_KEY` | Key Pusher (juga dikirim ke browser) |
| `pusher_app_secret` | string | `PUSHER_APP_SECRET` | Secret Pusher. Dikosongkan saat simpan = nilai lama tetap dipakai |
| `pusher_app_cluster` | string | `ap1` | Cluster Pusher |
| `webpush_enabled` | bool | true | Kirim Web Push untuk pesan chat baru |
| `webpush_vapid_public_key` | string | `VAPID_PUBLIC_KEY` | Kunci publik VAPID untuk langganan browser. Kunci privat tetap di `.env` (`VAPID_PRIVATE_KEY`) |
| `chat_notif_target` | string | `staff_only` | `staff_only` atau `staff_and_customer` (balasan staf juga di-push ke pelanggan login) |
| `chat_idle_close_hours` | int | 24 | Sesi ditutup otomatis (alasan `unresponsive`) kalau pelanggan tidak membalas sekian jam setelah balasan staf. Sesi yang menunggu balasan staf tidak ditutup. 0 = mati. Dijalankan `chat:close-idle` tiap 15 menit |
| `chat_guest_cookie_days` | int | 30 | Umur cookie `jp_guest_chat`. Lewat dari ini browser tamu kehilangan akses ke sesinya |

Default berupa nama variabel berarti nilainya diambil dari `.env` kalau key belum diisi.

**Halaman setelan:** `admin-settings.notification.*` → `Settings/NotificationSettingController`. Detail perilaku di [`docs/features/chat.md`](features/chat.md#realtime--notifikasi).

---

## Shipping (Shipper API)

| Key | Tipe | Default | Deskripsi |
|-----|------|---------|-----------|
| `shipper_api_key` | string | null | API key Shipper |
| `shipper_origin_area_id` | string | null | ID area asal pengiriman (Shipper area ID) |
| `active_couriers` | JSON array | `[]` | Kurir yang aktif (JNE, SICEPAT, dll) |
| `shipping_insurance` | bool | false | Bebankan biaya asuransi ke pembeli (order selalu diasuransikan — lihat `docs/features/shipping.md`) |
| `handling_fee` | decimal | 2000 | Tambahan ke setiap tarif kurir Shipper (bukan kurir toko) |
| `internal_delivery_enabled` | bool | false | Aktifkan antar toko |
| `internal_delivery_name` | string | `Antar Toko` | Nama opsi antar toko |
| `internal_delivery_cost` | decimal | 0 | Biaya antar toko |
| `internal_delivery_etd` | string | - | Estimasi waktu antar toko |
| `internal_delivery_description` | string | - | Deskripsi antar toko |
| `internal_delivery_area` | string | `all` | `all` atau `specific` |
| `internal_delivery_cities` | JSON array | `[]` | Kota yang dilayani (jika specific) |
| `internal_delivery_min_order` | decimal | 0 | Minimum order untuk antar toko |
| `internal_delivery_free_min_order` | decimal | 5000000 | Antar toko gratis mulai subtotal ini (0 = selalu pakai `internal_delivery_cost`) |

**Halaman setelan:** `admin-settings.shipping.*` → `Settings/ShippingController`

---

## Payment (Midtrans)

| Key | Tipe | Default | Deskripsi |
|-----|------|---------|-----------|
| `midtrans_server_key` | string | null | Server key Midtrans |
| `midtrans_client_key` | string | null | Client key Midtrans |
| `midtrans_environment` | string | `sandbox` | `sandbox` atau `production` |
| `midtrans_enabled_payments` | JSON array | `[]` | Metode bayar yang aktif |
| `midtrans_merchant_id` | string | null | Merchant ID Midtrans |
| `tax_enabled` | bool | false | Aktifkan pajak |
| `tax_percentage` | decimal | 11 | Persentase pajak (%) |
| `service_fee` | decimal | 5000 | Biaya layanan |
| `service_fee_gateway_only` | bool | true | Biaya layanan hanya untuk `payment_method = midtrans`; dihitung ulang saat pembeli ganti metode bayar |

**Halaman setelan:** `admin-settings.payment.*` → `Settings/PaymentController`

---

Nilai awal `service_fee`, `handling_fee`, `internal_delivery_free_min_order`, dan area kurir toko Jakarta diisi migration
`2026_10_21_184052_set_default_promo_fee_settings` (hanya kalau belum ada atau masih 0).

---

## Promo & Poin

| Key | Tipe | Default | Deskripsi |
|-----|------|---------|-----------|
| `point_rupiah_per_point` | integer | 1000 | Belanja (Rp) per 1 poin |
| `point_base` | string | `subtotal` | `subtotal` (harga produk - voucher) atau `grand_total` |
| `point_promo_multiplier` | integer | 10 | Pengali poin di hari promo (tidak ditumpuk) |
| `point_promo_twin_date` | bool | true | Promo tanggal kembar (1/1 sampai 12/12) |
| `point_promo_payday` | bool | true | Promo gajian |
| `point_promo_payday_from` | integer | 25 | Promo gajian berlaku dari tanggal ini sampai akhir bulan |
| `point_promo_custom` | bool | false | Promo periode khusus dengan tanggal pilihan admin |
| `point_promo_custom_from` | date | - | Tanggal mulai periode khusus |
| `point_promo_custom_to` | date | - | Tanggal akhir periode khusus (ikut dihitung) |
| `point_reset_enabled` | bool | false | Reset saldo poin berkala aktif |
| `point_reset_date` | date | - | Tanggal reset berikutnya, digeser otomatis setelah reset |
| `point_last_reset_at` | datetime | - | Waktu reset terakhir dijalankan, diisi otomatis oleh `points:reset` |
| `point_reset_interval_months` | integer | 12 | Jarak antar reset (1, 3, 6, 12, 24 bulan) |
| `point_roles` | JSON array nama role | `["user"]` | Role yang dapat poin belanja, check-in, membuka Poin Saya, dan tukar hadiah. Kosong = tidak ada |
| `point_checkin_enabled` | bool | false | Check-in harian aktif |
| `point_checkin_day_points` | JSON array 7 angka | `[5,5,5,5,5,5,25]` | Poin check-in hari 1 sampai 7 berturut-turut; hari ke-8 kembali ke hari 1 |
| `point_checkin_points`, `point_checkin_streak_bonus` | integer | 5, 20 | Setelan lama. Hanya dipakai sebagai cadangan selama `point_checkin_day_points` belum pernah disimpan |

Tanggal promo poin memakai `orders.created_at`, poin diberikan saat order selesai (`PointService`).

**Halaman setelan:** `admin-settings.promo.*` → `Settings/PromoController` (permission `setting-payment`)

---

## Affiliate

| Key | Tipe | Default | Deskripsi |
|-----|------|---------|-----------|
| `affiliate_enabled` | bool | false | Aktifkan sistem affiliate |
| `affiliate_commission_rate` | decimal | 5 | Rate komisi default (%) |
| `affiliate_min_withdrawal` | integer | 100000 | Minimal nominal penarikan (Rp) |
| `affiliate_cookie_days` | integer | 30 | Masa aktif cookie referral (hari) |
| `affiliate_cookie_reset_after_order` | bool | true | Reset cookie setelah order selesai |

**Halaman setelan:** `admin-settings.affiliate.*` → `Settings/AffiliateSettingController`

---

## Clipper

| Key | Tipe | Default | Deskripsi |
|-----|------|---------|-----------|
| `clipper_rate_per_thousand` | decimal | 5000 | Rate pembayaran per 1.000 views (Rp) |
| `clipper_min_views` | integer | 1000 | Minimum views untuk bisa diapprove |
| `clipper_youtube_api_key` | string | null | API key YouTube Data API v3 (untuk fetch views) |
| `clipper_safe_browsing_key` | string | null | API key Google Safe Browsing v4 (untuk cek keamanan URL) |

**Halaman setelan:** `admin-settings.clipper.*` → `Settings/ClipperSettingController`

---

## Karir

| Key | Tipe | Default | Deskripsi |
|-----|------|---------|-----------|
| `career_hrd_email` | string | - | Email HRD penerima notifikasi lamaran |

**Halaman setelan:** `admin-settings.career.*` → `Settings/CareerSettingController`

---

## AI Chat

| Key | Tipe | Default | Deskripsi |
|-----|------|---------|-----------|
| `chat_ai_enabled` | bool | false | Aktifkan AI chat widget |
| `chat_ai_provider` | string | - | Provider: `openai`, `gemini`, `anthropic` |
| `chat_ai_api_key` | string | null | API key provider AI |
| `chat_ai_model` | string | - | Nama model (misal: `gpt-4o`, `gemini-pro`, `claude-sonnet-4-6`) |
| `chat_ai_temperature` | decimal | 0.7 | Temperature model (0.0–2.0) |
| `chat_ai_role_permissions` | JSON array | `[]` | Role yang boleh akses AI chat |

**Halaman setelan:** `admin-settings.chat-ai.*` → `Settings/ChatAiController`

---

## Cara Menambah Key Baru

1. Buat migration `add_xxx_settings.php` yang insert ke tabel `store_settings`
2. Tambahkan baca/tulis di controller Settings yang relevan
3. Dokumentasikan di file ini
