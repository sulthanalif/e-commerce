# Fitur: Analytics (GTM + GA4)

Situs hanya memuat GTM. GA4 dipasang dari dalam GTM. Jangan menambah `gtag.js` di kode, karena data akan terhitung dua kali.

## Cara kerja

- ID GTM diisi di Setelan > Profil Toko (`StoreSetting` `gtm_container_id`). Kosong berarti tidak ada script Google dan tidak ada banner.
- GTM dimuat setelah pengunjung menekan "Terima" (`localStorage` `jp_cookie_consent`). Pilihan bisa diubah lewat "Pengaturan cookie" di footer.
- Berlaku di semua halaman publik (`frontend/`, `errors/`, `auth/`). Masuk ke panel admin dari toko memuat ulang halaman satu kali supaya GTM lepas.
- `token`, `email`, dan sejenisnya dibuang dari URL dan referrer sebelum dikirim.

| Bagian | File |
|---|---|
| Consent, pemuatan GTM, event | `resources/js/lib/analytics.ts` |
| Aturan link dan URL | `resources/js/lib/analyticsRules.ts` |
| Banner | `resources/js/components/frontend/CookieConsent.vue` |
| Container GTM siap impor | `docs/analytics/gtm-container.json` |

## Daftar event

| Event | Kapan | Parameter |
|---|---|---|
| `page_view` | Tiap URL baru, termasuk pindah halaman Inertia | `page_location`, `page_referrer`, `page_title` |
| `article_cta_click` | Klik link `/product/...`, `/shop`, `/event/...` di isi artikel | `article_slug`, `cta_type`, `cta_name`, `cta_position`, `destination_url`, `campaign_name` |
| `whatsapp_click` | Klik link chat WhatsApp, bukan tombol bagikan | `click_location` |
| `pc_builder_click` | Klik link ke `/pc-builder` | `click_location` |
| `form_submit` | Server menerima form kontak | `form_name` |
| `select_item` | Klik produk di luar artikel | `ecommerce` |
| `view_item`, `add_to_cart`, `begin_checkout` | Alur belanja | `ecommerce` |
| `purchase` | Halaman order yang sudah dibayar, maksimal 7 hari setelah lunas | `ecommerce` |

- `cta_position`: `bottom` kalau link ada di sepertiga akhir artikel, selain itu `middle`.
- `campaign_name`: dari kolom Nama Campaign di form artikel. Kalau kosong: slug event, atau `(none)` untuk produk.
- Di GA4, `campaign_name` dikirim sebagai `cta_campaign`. Nama `campaign_name` dipakai GA4 untuk sumber traffic, jadi memakainya di sini akan mengacaukan laporan akuisisi.
- Form baru (misalnya form event): panggil `trackFormSubmit('nama_form')` di `onSuccess`.

## Setup GTM dan GA4

1. Di GTM: Admin > Import Container, pilih `gtm-container.json`, workspace baru, opsi Merge.
2. Ubah variabel `GA4 Measurement ID` menjadi ID GA4 (`G-...`).
3. Di GA4, Data stream > Enhanced measurement: matikan "Page changes based on browser history events" (di pengaturan lanjutan Page views) dan "Form interactions". Keduanya akan menggandakan `page_view` dan `form_submit`.
4. Di GA4, Data stream > Redact data: aktifkan untuk email dan parameter URL `token`, sebagai lapis kedua.
5. Di GA4, Custom definitions, buat dimensi event-scoped: `article_slug`, `cta_type`, `cta_name`, `cta_position`, `destination_url`, `cta_campaign`, `click_location`, `form_name`.
6. Tandai `form_submit`, `whatsapp_click`, dan `purchase` sebagai key event kalau ingin dihitung sebagai konversi.
7. Isi ID GTM di Setelan > Profil Toko.

## Uji sebelum publish

Pakai GTM Preview (Tag Assistant) dan GA4 DebugView. Tekan "Terima" di banner dulu, karena GTM belum dimuat sebelum itu.

- [ ] Tekan "Tolak": tidak ada request ke `googletagmanager.com`.
- [ ] Buka beranda, lalu pindah ke Blog: satu `page_view` per halaman.
- [ ] Klik CTA produk di tengah dan di akhir artikel: `cta_position` sesuai, tanpa `select_item`.
- [ ] Klik WhatsApp dan Rakit PC: satu event per klik.
- [ ] Kirim form kontak: satu `form_submit`, email diterima.
- [ ] Bayar satu order uji: satu `purchase`, tidak bertambah saat halaman dimuat ulang.
- [ ] Buka link order tamu: tidak ada `token` di `page_location`.

## Batasan

- Pengunjung yang menolak atau mengabaikan banner tidak tercatat.
- `purchase` hanya tercatat kalau pembeli membuka lagi halaman order setelah lunas. Order yang selesai lewat WhatsApp tidak tercatat. Untuk angka omzet, pakai laporan di panel admin.
- `purchase` dicegah ganda per browser. Order yang sama dibuka di perangkat lain bisa terkirim lagi dengan `transaction_id` yang sama.

## Draf paragraf untuk Kebijakan Privasi

Tempel di Halaman Depan > Kebijakan setelah diperiksa pemilik toko:

> **Cookie dan statistik kunjungan.** Kalau kamu menekan "Terima" di banner cookie, kami memakai Google Analytics untuk mencatat halaman yang kamu buka, tombol yang kamu klik, produk yang kamu lihat atau beli, serta jenis perangkatmu. Kami tidak mengirim nama, email, nomor telepon, atau isi pesanmu ke Google Analytics. Kamu bisa mengubah pilihan kapan saja lewat "Pengaturan cookie" di bagian bawah halaman.
