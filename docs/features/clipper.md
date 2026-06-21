# Fitur: Clipper

## Deskripsi

Sistem clipper memungkinkan affiliate mensubmit link video (TikTok, YouTube, Instagram, dll) untuk mendapatkan pembayaran berdasarkan jumlah views. Admin dapat memverifikasi keamanan link dan menganalisis views dari platform.

---

## Files

| Komponen | Path |
|----------|------|
| Controller (affiliate) | `app/Http/Controllers/Affiliate/ClipperSubmissionController.php` |
| Controller (admin) | `app/Http/Controllers/Affiliate/AdminClipperController.php` |
| Controller (setting) | `app/Http/Controllers/Settings/ClipperSettingController.php` |
| Service | `app/Services/ClipperService.php` |
| Form Request | `app/Http/Requests/StoreClipperRequest.php` |
| Model | `app/Models/ClipperSubmission.php` |
| Vue (affiliate) | `resources/js/pages/affiliate-dashboard/Clipper.vue` |
| Vue (admin list) | `resources/js/pages/affiliates/Clipper.vue` |
| Vue (admin detail) | `resources/js/pages/affiliates/ClipperShow.vue` |
| Vue (setting) | `resources/js/pages/settings/ClipperSetting.vue` |
| Composable | `resources/js/composables/useClipperFormatters.ts` |

---

## Flow: Submit Clip (Affiliate)

```
Affiliate akses /affiliate-dashboard/clipper
→ Klik "Submit Clip Baru" → isi form (judul, deskripsi, URL)
→ POST /affiliate-dashboard/clipper [throttle:5,1]
→ StoreClipperRequest validasi input
→ ClipperSubmissionController@store:
  1. Cek affiliate status = 'active' (abort 403 jika tidak)
  2. ClipperService::validateUrl(url):
     a. Cek whitelist domain (youtube, tiktok, instagram, vimeo, facebook)
     b. Jika domain tidak ada di whitelist → reject (unsafe)
     c. Jika ada Google Safe Browsing API key → cek via API
     d. Return: {status: safe|unsafe|unknown, reason: string}
  3. Jika status = 'unsafe' → return error, TIDAK simpan
  4. ClipperService::detectPlatform(url) → youtube|tiktok|instagram|facebook|vimeo|other
  5. ClipperService::extractVideoId(url, platform) → video_id (YouTube & Vimeo saja)
  6. Simpan ClipperSubmission (status: pending, safety_status: safe|unknown)
→ Flash success
```

---

## Flow: Review Clip (Admin)

```
Admin akses /clipper/
→ Filter by status, platform, search
→ Klik "Detail" → /clipper/{id}
→ AdminClipperController@show:
  - Tampil info video (platform, ID, embed URL jika YouTube/Vimeo)
  - Tampil safety badge (aman/tidak aman/belum dicek)
  - Tampil jumlah views + estimasi payment

Optional: Admin klik "Fetch Views (YouTube API)"
→ POST /clipper/{id}/fetch-views
→ ClipperService::fetchViews → hit YouTube Data API v3
→ Update view_count + last_fetched_at

Admin pilih:
  A. Setujui:
     → Validasi view_count >= clipper_min_views (dari StoreSetting)
     → Hitung payment = view_count / 1000 * clipper_rate_per_thousand
     → Simpan payment_amount (snapshot rate saat approval)
     → Update status: approved
  B. Tolak:
     → Wajib isi admin_notes (alasan penolakan)
     → Update status: rejected

Admin mark paid:
→ PATCH /clipper/{id}/mark-paid
→ Cek status = 'approved' (abort 422 jika tidak)
→ Update payment_status: paid
```

---

## Keamanan URL

**ClipperService::validateUrl()** — dua lapis validasi:

1. **Whitelist domain** — hanya domain berikut yang diterima:
   - `youtube.com`, `youtu.be`, `m.youtube.com`, `youtube-nocookie.com`
   - `tiktok.com`, `vm.tiktok.com`, `vt.tiktok.com`
   - `instagram.com`
   - `vimeo.com`
   - `facebook.com`, `fb.watch`
   
   URL dari domain lain langsung ditolak (safety_status: unsafe) tanpa disimpan.

2. **Google Safe Browsing API v4** — jika `clipper_safe_browsing_key` dikonfigurasi:
   - Cek MALWARE, SOCIAL_ENGINEERING, UNWANTED_SOFTWARE
   - Jika terdeteksi ancaman → safety_status: unsafe, TIDAK disimpan
   - Jika API tidak dikonfigurasi → safety_status: unknown (tetap disimpan, admin informasi manual)

---

## Platform & Video ID Extraction

| Platform | Whitelist Domain | Video ID Support |
|----------|-----------------|-----------------|
| YouTube | youtube.com, youtu.be, m.youtube.com | ✓ (via regex: watch?v=, /shorts/, /embed/, youtu.be/) |
| TikTok | tiktok.com, vm.tiktok.com, vt.tiktok.com | — |
| Instagram | instagram.com | — |
| Vimeo | vimeo.com | ✓ (via regex: /video/ID atau /ID) |
| Facebook | facebook.com, fb.watch | — |

---

## Embed Preview

`ClipperSubmission::getEmbedUrlAttribute()`:
- YouTube → `https://www.youtube.com/embed/{video_id}` (hanya jika video_id ada)
- Vimeo → `https://player.vimeo.com/video/{video_id}`
- Lainnya → null (tampil pesan "preview tidak tersedia")

Iframe embed di `ClipperShow.vue` menggunakan `sandbox="allow-scripts allow-same-origin allow-presentation"` dan `referrerpolicy="strict-origin-when-cross-origin"`.

---

## Fetch Views API

Hanya YouTube yang didukung auto-fetch via YouTube Data API v3.
- API key disimpan di StoreSetting: `clipper_youtube_api_key`
- Hit endpoint: `https://www.googleapis.com/youtube/v3/videos?id={video_id}&part=statistics&key={apiKey}`
- Platform lain: views harus diupdate manual oleh admin

---

## Model: ClipperSubmission

**Tabel:** `clipper_submissions`

| Kolom | Tipe | Keterangan |
|-------|------|-----------|
| `id` | ULID | Primary key |
| `affiliate_id` | ULID FK | Pemilik submission |
| `title` | string | Judul clip |
| `description` | text nullable | Deskripsi |
| `video_url` | string | URL video original |
| `platform` | enum | `youtube\|tiktok\|instagram\|facebook\|vimeo\|other` |
| `video_id` | string nullable | ID video (YouTube/Vimeo saja) |
| `status` | enum | `pending\|approved\|rejected\|flagged` |
| `safety_status` | enum | `unknown\|safe\|unsafe` |
| `view_count` | bigint | Jumlah views terakhir |
| `last_fetched_at` | datetime nullable | Kapan views terakhir difetch |
| `rate_per_thousand` | decimal(10,2) nullable | Rate yang dipakai saat approval (snapshot) |
| `payment_amount` | decimal(15,2) nullable | Jumlah yang akan dibayar (snapshot saat approval) |
| `payment_status` | enum | `unpaid\|paid` |
| `admin_notes` | text nullable | Catatan/alasan dari admin |

**Mengapa payment_amount disimpan (bukan dihitung):** Rate bisa berubah setelah approval, dan view_count bisa di-update. Menyimpan snapshot memastikan akurasi historis.

---

## Composable: useClipperFormatters.ts

Tersedia di semua Vue halaman clipper:
```typescript
fmt(n)               // Rp format dengan locale id-ID
platformLabel(p)     // 'youtube' → 'YouTube'
statusLabel(s)       // 'pending' → 'Menunggu'
statusBadge(s)       // returns Badge variant
safetyLabel(s)       // 'safe' → 'Aman'
safetyBadge(s)       // returns Badge variant
paymentStatusLabel(s) // 'unpaid' → 'Belum Dibayar'
```

---

## Key Settings (StoreSetting)

| Key | Default | Deskripsi |
|-----|---------|-----------|
| `clipper_rate_per_thousand` | Rp 5.000 | Rate per 1.000 views |
| `clipper_min_views` | 1.000 | Minimum views untuk approve |
| `clipper_youtube_api_key` | null | YouTube Data API v3 key |
| `clipper_safe_browsing_key` | null | Google Safe Browsing v4 key |
