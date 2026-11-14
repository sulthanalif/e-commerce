# Fitur: Notifikasi

## Deskripsi

Sistem punya dua jalur notifikasi:

- **Email**: semua email otomatis, memakai Laravel Mailable di `app/Mail/`. Daftarnya di bawah.
- **Notifikasi browser untuk live chat**: Web Push lewat service worker, plus suara, kedip judul tab, dan pop-up desktop di inbox staf. Detailnya ada di [`chat.md` → Realtime & notifikasi](chat.md#realtime--notifikasi).

---

## Web Push (ringkas)

| Item | Nilai |
|------|-------|
| Paket | `laravel-notification-channels/webpush` (`config/webpush.php`) |
| Notification class | `app/Notifications/ChatMessageWebPushNotification.php` (satu-satunya push saat ini) |
| Tabel | `push_subscriptions` (ULID, morph `subscribable` ke `User`) |
| Service worker | `public/sw.js` |
| Kunci | `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY`, opsional `VAPID_SUBJECT` di `.env`. Buat dengan `php artisan webpush:vapid` |
| Setelan | Setelan → Notifikasi & Chat (`webpush_enabled`, `webpush_vapid_public_key`, `chat_notif_target`) |
| Tes | Tombol **Tes Web Push** di halaman setelan, mengirim push ke browser admin yang sedang login |

Web Push hanya jalan di HTTPS (atau `localhost`) dan butuh izin notifikasi dari browser.

---

## Email yang Dikirim Sistem

### Affiliate

| Trigger | Penerima | Keterangan |
|---------|----------|-----------|
| Affiliate disetujui admin | Affiliate (user email) | Status berubah ke `active` |
| Affiliate disuspend | Affiliate (user email) | Status berubah ke `suspended` |
| Komisi baru (dari order) | Affiliate | Order baru dengan referral mereka |
| Komisi diapprove | Affiliate | Admin approve komisi |
| Komisi paid | Affiliate | Komisi ditandai sudah dibayar |
| Withdrawal diapprove | Affiliate | Admin approve penarikan |
| Withdrawal ditolak | Affiliate | Admin reject penarikan |
| Withdrawal paid | Affiliate | Admin tandai penarikan sudah dibayar |

### Order

| Trigger | Penerima | Keterangan |
|---------|----------|-----------|
| Order baru berhasil | Buyer (user/guest email) | Konfirmasi order |
| Pembayaran terkonfirmasi | Buyer | Status order berubah ke processing |
| Order dikirim | Buyer | Status berubah ke shipped + info AWB |
| Order selesai | Buyer | Status berubah ke delivered/completed |

### Karir

| Trigger | Penerima | Keterangan |
|---------|----------|-----------|
| Lamaran baru masuk | HRD (`career_hrd_email`) | Notifikasi ke HRD |
| Status lamaran berubah | Pelamar (email di form lamaran) | Update status aplikasi |

### Auth (via Fortify)

| Trigger | Penerima | Keterangan |
|---------|----------|-----------|
| Register baru | User | Link verifikasi email |
| Reset password | User | Link reset password |

---

## Konfigurasi Email

SMTP dikonfigurasi di `.env`:
```env
MAIL_MAILER=smtp
MAIL_HOST=
MAIL_PORT=
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_FROM_ADDRESS=
MAIL_FROM_NAME=
```

---

## Menambah Email Baru

1. Buat Mailable: `php artisan make:mail NamaEmail`
2. Buat Blade template di `resources/views/emails/`
3. Dispatch dari Service atau Controller: `Mail::to($email)->send(new NamaEmail(...))`
4. Dokumentasikan di file ini
