# Fitur: Chat Pelanggan ↔ Admin

## Deskripsi

Chat dua arah antara pelanggan yang login dan staf (admin & sales). Berbasis **polling**, bukan WebSocket, karena hosting-nya shared hosting (tidak bisa menjalankan Reverb/Node). Guest diarahkan ke login atau WhatsApp.

Chat dikelompokkan per **sesi**. Satu pelanggan punya paling banyak satu sesi terbuka. Staf menutup sesi kalau urusannya selesai; pesan pelanggan berikutnya membuka sesi baru, sesi lama tetap tersimpan sebagai riwayat read-only. **Tidak ada route hapus**, riwayat chat sengaja permanen. Kalau akun pelanggan dihapus, sesinya tetap ada (`user_id` jadi null, nama tersimpan di `customer_name`).

---

## Files

| Komponen | Path |
|----------|------|
| Model | `app/Models/ChatSession.php`, `app/Models/ChatMessage.php` |
| Service | `app/Services/ChatService.php` |
| Controller (pelanggan) | `app/Http/Controllers/ChatController.php` |
| Controller (staf) | `app/Http/Controllers/Admin/ChatController.php` |
| Form Request | `app/Http/Requests/SendChatMessageRequest.php` |
| Drawer pelanggan | `resources/js/components/frontend/ChatDrawer.vue` (dipasang di `LandingLayout`) |
| Inbox staf | `resources/js/pages/chat/Index.vue` |
| Polling | `resources/js/composables/usePolling.ts` |
| Tipe & helper bersama | `resources/js/lib/chat.ts` (`openChat()` membuka drawer dari halaman mana pun) |
| Test | `tests/Feature/ChatTest.php` |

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

## Permission

`chat-page` → superadmin, admin, sales. Route staf ada di luar grup `admin.access` karena sales tidak lewat grup itu.
