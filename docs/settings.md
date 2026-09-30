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

## Shipping (Shipper API)

| Key | Tipe | Default | Deskripsi |
|-----|------|---------|-----------|
| `shipper_api_key` | string | null | API key Shipper |
| `shipper_origin_area_id` | string | null | ID area asal pengiriman (Shipper area ID) |
| `active_couriers` | JSON array | `[]` | Kurir yang aktif (JNE, SICEPAT, dll) |
| `shipping_insurance` | bool | false | Bebankan biaya asuransi ke pembeli (order selalu diasuransikan — lihat `docs/features/shipping.md`) |
| `handling_fee` | decimal | 0 | Biaya handling (ditambahkan ke ongkir) |
| `internal_delivery_enabled` | bool | false | Aktifkan antar toko |
| `internal_delivery_name` | string | `Antar Toko` | Nama opsi antar toko |
| `internal_delivery_cost` | decimal | 0 | Biaya antar toko |
| `internal_delivery_etd` | string | - | Estimasi waktu antar toko |
| `internal_delivery_description` | string | - | Deskripsi antar toko |
| `internal_delivery_area` | string | `all` | `all` atau `specific` |
| `internal_delivery_cities` | JSON array | `[]` | Kota yang dilayani (jika specific) |
| `internal_delivery_min_order` | decimal | 0 | Minimum order untuk antar toko |

**Halaman setelan:** `admin-settings.shipping.*` → `Settings/ShippingController`

---

## Payment (Midtrans / Faspay)

| Key | Tipe | Default | Deskripsi |
|-----|------|---------|-----------|
| `midtrans_server_key` | string | null | Server key Midtrans |
| `midtrans_client_key` | string | null | Client key Midtrans |
| `midtrans_environment` | string | `sandbox` | `sandbox` atau `production` |
| `midtrans_enabled_payments` | JSON array | `[]` | Metode bayar yang aktif |
| `midtrans_merchant_id` | string | null | Merchant ID Midtrans |
| `payment_gateway` | string | `midtrans` | Gateway aktif: `midtrans`, `faspay`, atau `none` (hanya transfer bank). Satu key supaya dua gateway tidak mungkin aktif bersamaan. Khusus superadmin |
| `faspay_merchant_id` | string | null | Merchant ID Faspay (superadmin) |
| `faspay_merchant_name` | string | null | Nama merchant, dipakai saat membatalkan transaksi |
| `faspay_user_id` | string | null | User ID API Faspay |
| `faspay_password` | string | null | Password API Faspay. Tidak pernah dikirim ke halaman; kosong saat simpan = tidak diubah |
| `faspay_xpress_url` | string | sandbox | URL buat transaksi Xpress (`FaspayService::SANDBOX_XPRESS_URL`) |
| `faspay_debit_url` | string | sandbox | Base URL inquiry & cancel (`FaspayService::SANDBOX_DEBIT_URL`) |
| `faspay_enabled_channels` | JSON array | `[]` | Kode channel yang tampil di halaman Faspay. Pilihan di halaman setelan diambil dari Payment Channel Inquiry (`FaspayService::registeredChannels()`, `/cvr/100001/10`, cache 10 menit); gagal diambil = daftar lengkap `CHANNELS` + peringatan. Kosong = `payment_channel` tidak dikirim, Faspay menampilkan channel yang terdaftar di merchant. Channel yang dicentang tapi belum terdaftar membuat Faspay menolak transaksi (`702 not registered to merchant`). Selalu string (`"702"`): key numerik `CHANNELS` jadi integer di PHP, jadi `enabledChannels()` meng-`strval` hasilnya; tanpa itu validasi `string` menolak semua channel dan setting tidak tersimpan |
| `tax_enabled` | bool | false | Aktifkan pajak |
| `tax_percentage` | decimal | 11 | Persentase pajak (%) |
| `service_fee` | decimal | 0 | Biaya layanan tetap |

**Halaman setelan:** `admin-settings.payment.*` → `Settings/PaymentController`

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
