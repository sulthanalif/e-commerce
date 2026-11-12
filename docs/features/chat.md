# Fitur: Chat Pelanggan ↔ Admin

## Deskripsi

Chat dua arah antara pelanggan (login atau tamu) dan staf (admin & sales). Berbasis **polling**, bukan WebSocket, karena hosting-nya shared hosting (tidak bisa menjalankan Reverb/Node). Lihat bagian Chat tamu di bawah.

Chat dikelompokkan per **sesi**. Satu pelanggan punya paling banyak satu sesi terbuka. Staf menutup sesi kalau urusannya selesai; pesan pelanggan berikutnya membuka sesi baru, sesi lama tetap tersimpan sebagai riwayat read-only. Sesi ditutup/spam bisa dihapus atasan, tapi hanya **soft delete** (lihat Supervisi atasan); tidak ada hapus permanen. Kalau akun pelanggan dihapus, sesinya tetap ada (`user_id` jadi null, nama tersimpan di `customer_name`).

---

## Files

| Komponen | Path |
|----------|------|
| Model | `app/Models/ChatSession.php`, `app/Models/ChatMessage.php` |
| Service | `app/Services/ChatService.php` |
| Controller (pelanggan) | `app/Http/Controllers/ChatController.php` |
| Controller (staf) | `app/Http/Controllers/Admin/ChatController.php` |
| Form Request | `app/Http/Requests/SendChatMessageRequest.php`, `BulkChatActionRequest.php` |
| Drawer pelanggan | `resources/js/components/frontend/ChatDrawer.vue` (dipasang di `LandingLayout`) |
| Inbox staf | `resources/js/pages/chat/Index.vue` |
| Polling | `resources/js/composables/usePolling.ts` |
| Tipe & helper bersama | `resources/js/lib/chat.ts` (`openChat()` membuka drawer dari halaman mana pun) |
| Test | `tests/Feature/ChatTest.php`, `ChatSupervisionTest.php` |

---

## Cara polling dibuat hemat

| Kondisi | Jeda |
|---|---|
| Drawer/thread terbuka, ada aktivitas | 4 detik |
| Sepi lebih dari 1 menit | 10 detik |
| Sepi lebih dari 5 menit | 30 detik |
| Tab disembunyikan / drawer ditutup | berhenti |
| Badge pelanggan (drawer tertutup), badge sidebar staf | 60 detik |
| Inbox staf | 10 detik |

- Poll mengirim `after` (ID pesan terakhir) dan `v` (versi: status sesi + tanda dibaca). Tidak ada perubahan → server membalas **204 tanpa body**.
- ID pesan adalah ULID yang dijamin naik per sesi (`ChatService::appendMessage` mengunci sesi lalu memastikan ID lebih besar dari pesan terakhir), jadi cursor `id > after` tidak pernah melompati pesan.
- Badge memakai counter `user_unread` / `admin_unread` di `chat_sessions` (satu lookup), dan ikut terbarui lewat shared prop `chat` setiap pindah halaman.

---

## Pintu masuk pelanggan

- Ikon chat di navbar (pelanggan login), dengan badge balasan belum dibaca
- Tombol "Chat dengan Admin" di drawer Pusat Bantuan dan menu mobile
- "Tanya produk ini ke admin" di detail produk (kartu produk ikut terlampir)
- "Tanya soal pesanan ini" di detail pesanan (kartu pesanan, hanya kalau pesanan milik pengirim)

Kartu produk/pesanan disimpan sebagai salinan JSON (`chat_messages.ref`) supaya tetap terbaca walau datanya berubah.

## Chat tamu

Pengunjung tanpa akun cukup mengisi nama dan pesan. Route `/chat/guest/*` ada di luar grup auth (`GuestChatController`), alur pelanggan login tidak berubah.

- **Identitas:** cookie acak `jp_guest_chat` (HttpOnly, 30 hari), database hanya menyimpan SHA-256-nya di `guest_token_hash`. Session Laravel tidak dipakai karena habis 120 menit dan berganti saat login. ID sesi dari klien tidak pernah dipercaya.
- **Cek bot:** `BotGuard` (honeypot, minimal 3 detik, Turnstile) di `StartGuestChatRequest`, sekali per sesi. Tidak ada baris database sebelum lolos. Sesi yang ditutup admin harus dimulai lagi lewat cek yang sama.
- **Batas:** 10 sesi baru/jam per IP, 30 sesi tamu/jam di seluruh toko, 10 pesan/menit per sesi browser, 30 pesan/menit per IP, 10 pesan belum dibaca per sesi.
- **Isi:** maksimal 1000 karakter, tanpa link, nama hanya huruf. Lampiran pesanan dibuang karena tamu tidak bisa membuktikan pemiliknya.
- **Spam:** tombol Spam di inbox mengubah status jadi `spam` (hilang dari kedua tab) dan memblokir cookie serta IP selama 24 jam lewat cache.

## Supervisi atasan

Untuk role yang dicentang di form Hak Akses → Layanan Pelanggan → **Supervisi Chat** (default hanya superadmin, butuh `chat-page` juga):

| Permission | Yang dibuka |
|---|---|
| `chat-manage` | Tab **Spam** dan **Terhapus** di inbox, dan membaca isi sesi spam/terhapus. Tanpa izin ini, sesi spam/terhapus dibalas 404 |
| `chat-delete` | Tombol **Hapus** untuk memindahkan sesi ditutup atau spam ke tempat sampah (soft delete) |
| `chat-restore` | **Pulihkan** dari tab Terhapus (kembali ke status sebelum dihapus) dan **Bukan spam** (spam → ditutup) |
| `chat-block` | Checkbox **Blokir pengguna** selama 24 jam saat menutup chat atau menandai spam |
| `chat-force-delete` | Tombol **Hapus Permanen** di tab Terhapus untuk menghapus sesi dan riwayat pesan secara permanen dari basis data |

- **Soft delete** (`chat_sessions.deleted_at`, `deleted_by`). Sesi terhapus otomatis hilang dari inbox staf, riwayat pelanggan, dan lookup tamu lewat global scope `SoftDeletes`.
- **Bukan spam** mencabut blokir cookie tamu. Blokir IP hanya dicabut kalau tidak ada spam lain dari IP yang sama dalam 24 jam terakhir, karena IP bisa dipakai bersama.
- **Aksi massal:** di tab Ditutup/Spam/Terhapus ada checkbox per baris dan "Pilih semua". Semua aksi (satu atau banyak) lewat `POST /admin/chat/bulk {action, ids[]}`, maksimal 100 id. Sesi yang tidak memenuhi syarat dilewati dan dihitung di `skipped`.
- Setiap aksi tercatat di Activity Log (`delete`, `restore`, `unspam`).

## Sistem Potting (Routing & Claiming Chat)

Mencegah staf admin/sales saling berebut atau bercampur saat membalas pesan pelanggan:

1. **Antrean Bebas (`assigned_to IS NULL`)**:
   - Chat baru dari pelanggan/tamu berstatus belum diambil siapa pun.
   - Muncul di filter **Antrean** bagi semua staf.
   - Pesan baru di antrean bebas memicu Web Push ke seluruh staf admin/sales yang aktif berlangganan.

2. **Klaim / Ambil Chat**:
   - Staf mengambil chat lewat tombol **Ambil Chat** (`POST /admin/chat/{session}/claim`), atau otomatis diklaim saat staf mengirim balasan pertama.
   - Kolom `assigned_to` terisi ID staf, `assigned_at` terisi timestamp.
   - Sesi berpindah ke **Chat Saya** milik staf tersebut, dan hilang dari daftar staf lain.

3. **Pemisahan Hak & Isolasi (Non-Supervisor)**:
   - Staf biasa hanya bisa mengakses sesi miliknya atau sesi antrean bebas.
   - Jika staf mencoba membuka sesi milik staf lain via URL atau ID, sistem membalas `403 Forbidden`.
   - Di tampilan thread, input balasan terkunci dengan keterangan nama staf yang sedang menangani jika dipegang orang lain.
   - Notifikasi pesan baru untuk chat yang sudah diklaim hanya dikirimkan ke staf penangan (+ superadmin).

4. **Supervisi Atasan (`chat-manage`)**:
   - Superadmin atau supervisor dapat memilih filter **Semua** atau menyaring per staf penangan.
   - Dapat memindahkan chat ke staf lain lewat dialog **Alihkan** (`POST /admin/chat/{session}/assign`).
   - Dapat mengembalikan chat ke antrean bebas via **Lepas** (`POST /admin/chat/{session}/release`).

---

## Saklar

Setelan → Notifikasi & Chat → Live Chat (`chat_enabled`, default aktif). Saat dimatikan, semua pintu masuk pelanggan hilang (shared prop `chatEnabled`) dan `POST /chat/messages` membalas 422. Inbox staf tetap bisa dibuka.

Saklar kedua `chat_guest_enabled` (default aktif) hanya mematikan chat tamu. Di `APP_ENV=production`, chat tamu juga tidak muncul selama `TURNSTILE_SECRET_KEY` kosong.

## Permission

`chat-page` → superadmin, admin, sales. `chat-manage`, `chat-delete`, `chat-restore`, `chat-block`, `chat-force-delete` → superadmin (lihat Supervisi atasan). Route staf ada di luar grup `admin.access` karena sales tidak lewat grup itu.
