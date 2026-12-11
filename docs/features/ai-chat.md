# Fitur: AI Chat

## Deskripsi

Widget AI chat yang bisa diakses dari admin panel. Mendukung multiple provider (OpenAI, Gemini, Claude, DeepSeek, dan gateway kompatibel OpenAI seperti Helipod/OpenRouter). Ada fitur "tool use" untuk eksekusi aksi tertentu dari chat.

---

## Files

| Komponen | Path |
|----------|------|
| Controller | `app/Http/Controllers/AiChatController.php` |
| Controller (setting) | `app/Http/Controllers/Settings/ChatAiController.php` |
| Service | `app/Services/AiProviderService.php` |
| Service | `app/Services/AiToolsService.php` |
| Vue (setting) | `resources/js/pages/settings/ChatAi.vue` |

---

## Route

| Method | URL | Route Name | Middleware |
|--------|-----|-----------|-----------|
| POST | `/ai/chat` | `ai.chat` | [throttle:30,1] |
| POST | `/ai/chat/execute` | `ai.chat.execute` | [throttle:30,1] |

---

## Konfigurasi (StoreSetting)

| Key | Deskripsi |
|-----|-----------|
| `chat_ai_enabled` | Master switch |
| `chat_ai_provider` | `openai` \| `gemini` \| `claude` \| `deepseek` \| `custom` |
| `chat_ai_api_key` | API key provider |
| `chat_ai_model` | Nama model (misal: `gpt-4o`, `gemini-1.5-pro`, `claude-sonnet-4-6`) |
| `chat_ai_base_url` | Base URL gateway kompatibel OpenAI, wajib (https) saat provider `custom`. Contoh `https://ai.helipod.io/v1` |
| `chat_ai_temperature` | Temperature 0.0–1.0 |
| `chat_ai_role_permissions` | Array role yang boleh akses (JSON) |

---

## AiProviderService

Service abstraksi untuk multiple provider:
- Mengirim pesan ke provider yang dikonfigurasi
- Handle format request/response yang berbeda per provider
- API key diambil dari `StoreSetting::get('chat_ai_api_key')`

---

## AiToolsService

Service untuk "tool use" / function calling:
- Admin bisa minta AI untuk menjalankan aksi (query data, dll)
- Aksi dieksekusi via `POST /ai/chat/execute`
- Throttle ketat: 30 req per menit

---

## Permission

Akses AI chat diatur via `chat_ai_role_permissions` — role yang ada dalam array ini yang bisa akses. Permission spesifik untuk edit setting: `chat-ai-setting` (superadmin only).

---

## Guard keamanan `run_select_query`

- Query yang menyebut tabel di luar `tableAccessMap` (sesuai permission user) ditolak, termasuk lewat `FROM a, b`, `FROM (b)` atau `STRAIGHT_JOIN`.
- Kolom rahasia (`password`, `two_factor_*`, `remember_token`, `access_token`) ditolak di query dan dibuang dari hasil `SELECT *`.
- Tool user (`update_user_role`, `toggle_user_active`, `delete_user`) mengikuti aturan `UserController`: akun sendiri dan superadmin dilindungi.
- `update_order_status` memakai `OrderController::processStatusUpdate` (validasi transisi, Shipper, komisi, email).

Tes: `tests/Feature/AiToolsGuardTest.php`.

---

## Bantuan & slash command

- `bantuan` / `help` / `/help`: dijawab server tanpa memanggil AI, isinya dari `AiChatController::HELP`, disaring sesuai tool yang boleh dipakai user.
- Ketik `/` di widget untuk menu perintah (`GET /ai/commands`, disaring per izin). Perintah dijabarkan di server (`AiChatController::COMMANDS`) jadi kalimat sebelum dikirim ke AI, misal `/penjualan minggu ini` → "Analisis penjualan minggu ini."
- `/clear` dijalankan di browser (hapus riwayat).
- Tambah perintah: satu baris di `COMMANDS`. Tes `AiChatHelpTest` gagal kalau tool-nya tidak ada.

---

## Antislop untuk tulisan blog

- System prompt (`AiChatController::buildSystemPrompt`, bagian GAYA TULISAN BLOG) berisi ringkasan aturan skill antislop-copywriting dalam bahasa Indonesia: tidak mengarang harga/spesifikasi/testimoni, tanpa em dash, tanpa frasa khas AI, tanpa penutup kosong.
- `AiToolsService::stripDashes` membuang em/en dash dari judul, konten, excerpt dan meta saat `create_blog_post` / `update_blog_post` (rentang angka jadi `-`).
- `analyze_blog_seo` punya cek `writing_style` dari `SLOP_PATTERNS`. Hanya peringatan, tidak memengaruhi skor SEO.

Tes: `tests/Feature/AiBlogAntislopTest.php`.

---

## Log aktivitas aksi AI

Setiap tool yang mengubah data (kategori create/edit/delete yang butuh konfirmasi) dicatat di `ActivityLog` dari satu titik, `AiToolsService::execute()` → `logAction()`. Deskripsi diawali `[AI Chat]`, actor = admin yang menjalankan, `properties` berisi nama tool dan argumennya (tanpa konten blog). Aksi yang gagal atau ditolak tidak dicatat.

## User MySQL read-only untuk `run_select_query`

Query bebas dari AI dan `get_database_schema` memakai koneksi `ai_readonly`: user MySQL yang hanya punya `SELECT` ke tabel di `tableAccessMap`, dan untuk tabel yang punya kolom rahasia (`SENSITIVE_COLUMNS`) hanya ke kolom yang aman. Jadi kalau guard regex kebobolan, MySQL tetap menolak. Setiap query juga dibatasi 5 detik (`MAX_EXECUTION_TIME`).

Setup (sekali per server, dan ulangi setelah menambah tabel ke `tableAccessMap` atau kolom baru di tabel berkolom rahasia):

```
php artisan ai:readonly-user          # butuh user DB dengan hak CREATE USER & GRANT
php artisan ai:readonly-user --print  # kalau tidak punya hak itu: cetak SQL untuk dijalankan root
```

Salin `DB_AI_READONLY_USERNAME` dan `DB_AI_READONLY_PASSWORD` yang dicetak ke `.env`, lalu `php artisan config:clear`. Selama belum diatur, query AI memakai koneksi utama (hanya dijaga regex) dan menulis peringatan ke log.

Tes: `tests/Feature/AiReadonlyUserTest.php` (membuat lalu menghapus user MySQL sungguhan di DB tes).

---

## Riwayat & konteks percakapan

- Server (`AiChatController::cleanHistory`) hanya menerima `role` + teks dari browser, memotong ke 12 pesan terakhir, dan memastikan pesan pertama dari user. Hasil tool palsu dari browser tidak bisa disisipkan.
- Setiap jawaban membawa `context`: ringkasan hasil tool di giliran itu (maks ~1.500 karakter per tool). Widget menyimpannya di pesan AI (tidak ditampilkan) dan mengirimnya lagi sebagai blok `[Data tool sebelumnya]`, sehingga perintah lanjutan seperti "set yang itu jadi 10" memakai ID yang benar tanpa mencari ulang.

Tes: `tests/Feature/AiChatHistoryTest.php`.

---

## Status bertahap (SSE)

Widget memanggil `POST /ai/chat` dengan `Accept: text/event-stream`. Server mengirim `event: status` di setiap langkah ("Memahami permintaan…", teks dari `AiChatController::TOOL_STATUS`, "Menyusun jawaban…") lalu `event: done` berisi jawaban akhir (bentuknya sama dengan respons JSON, plus `http_status`). Tanpa header itu endpoint tetap membalas JSON biasa.

Header `X-Accel-Buffering: no` mencegah nginx menahan event. Kalau server lain (Apache/LiteSpeed/CDN) tetap mem-buffer, status tidak tampil tapi jawaban akhir tetap datang.

Tes: `AiChatHistoryTest::test_stream_sends_step_status_then_final_answer`.

---

## Mode ngobrol

- System prompt membedakan pertanyaan data (pakai tools), pertanyaan saran/diskusi (ambil 1-2 data relevan lalu beri 3-5 saran yang menyebut fitur website), dan obrolan ringan (tanpa tools).
- Cakupan dibatasi ke toko dan website ini; topik di luar itu ditolak dengan sopan.
- Kalau 6 langkah tool habis, server meminta AI merangkum data yang sudah terkumpul (tanpa tools) alih-alih menampilkan hasil mentah tool terakhir.
- Slash command `/saran [topik]`.

---

## Kondisi toko di system prompt

`AiToolsService::storeSnapshot($user)` menambahkan ke system prompt: waktu sekarang, penjualan bulan ini s.d. hari ini vs periode sama bulan lalu, 5 produk terlaris 30 hari, order yang perlu ditindak, diskon & voucher aktif, dan ringkasan stok. Data di-cache 10 menit (`ai_store_snapshot`), lalu tiap baris disaring sesuai permission user (`laporan-sales`, `laporan-products`, `order-page`, `product-page`, `voucher-page`, `laporan-stock`).

Penjualan dihitung dari order berstatus paid, processing, shipping, completed.

## Tool analisis

- `analyze_sales`: periode berjalan vs periode sebelumnya dengan panjang sama, pertumbuhan %, 5 produk dengan revenue tertinggi.
- `analyze_funnel`: dilihat → keranjang → terjual per produk (dari `product_events`), plus daftar `viewed_not_sold` (≥ 20 view, 0 terjual) dan `carted_not_sold`.

Tes: `tests/Feature/AiStoreInsightTest.php`.

---

## Penilaian jawaban (👍/👎)

- Tombol suka/tidak suka di bawah setiap jawaban AI (kecuali pesan error). `POST /ai/feedback` menyimpan rating + pertanyaan (pesan user sebelumnya) + jawaban ke tabel `ai_feedback` (model `AiFeedback`). Menilai ulang jawaban yang sama menimpa rating lama milik user itu sendiri.
- Setelan → Chat AI menampilkan jumlah 👍/👎 dan 20 jawaban 👎 terbaru beserta pertanyaannya, untuk menemukan jenis pertanyaan yang masih gagal.

Tes: `tests/Feature/AiFeedbackTest.php`.

## Tabel rakit PC

`pc_package_types` dan `pc_budget_tiers` (permission `pc-option-page`), `pc_builder_categories` dan `pc_builder_category_components` (`pc-builder-category-page`), serta `product_compatibilities` (`pc-compatibility-page`) bisa dibaca AI lewat `run_select_query`. Tabel yang tidak ada di `tableAccessMap` tetap tidak bisa dibaca sama sekali.

## Pindahkan spek dari deskripsi

Logika ekstraksi ada di `App\Services\ProductSpecExtractor`: deskripsi HTML diubah jadi teks, AI diminta membalas JSON `{"Nama Spek": "nilai"}` hanya dari fakta yang tertulis, dengan nama spek yang sudah dipakai di kategori yang sama sebagai acuan. Spek yang namanya sudah ada di produk (tanpa beda huruf besar kecil) tidak ditimpa. Deskripsi tidak diubah.

**Lewat chat (berapa pun jumlah produknya)**
- Tombol "Pilih produk" di widget membuka `CompatibilityProductPickerModal` (modal yang sama dengan halaman Katalog). Daftar produk dari `GET /ai/products` (permission `product-page`). ID produk terpilih dikirim terpisah sebagai `product_ids` di request chat, bukan di teks pesan; teks hanya berisi nama+ID kalau ≤10 produk, selebihnya hanya jumlahnya. `AiToolsService::useSelection()` menyimpan pilihan itu untuk tool.
- Tahapan (prompt mewajibkan AI menunggu jawaban admin di tiap tahap), semua butuh permission `product-edit`:
  1. `check_spec_selection` membuat `ai_spec_batches` (status `draft`) dan satu `ai_spec_batch_items` per produk. Deskripsi yang kosong atau tanpa tanda spek (cek regex `ProductSpecExtractor::mayHaveSpecs`, tanpa AI) langsung `skipped`. Hasilnya: jumlah produk belum/sudah punya spek, yang dilewati, dan contoh produk yang tidak punya spek di mana pun.
  2. AI menanyakan perlakuan untuk produk yang sudah punya spek: `skip`, `add` (tambah yang belum ada), atau `replace` (nilai dari deskripsi menggantikan nama spek yang sama, spek lain tetap).
  3. `start_spec_batch` (konfirmasi berisi rincian jumlah). Maksimal 10 produk dikerjakan langsung; lebih dari itu masuk antrean `ai` lewat `ExtractProductSpecsJob` (3 percobaan, jeda 30 dan 120 detik). Worker di `routes/console.php` memproses `--queue=default,ai`, jadi job Shipper dan impor tetap didahulukan. Kira-kira 10 produk per menit.
  4. `get_spec_batch` (juga `/spek`) menampilkan progres, contoh hasil, dan link CSV `GET /ai/spec-batches/{batch}/csv` (hanya pemilik proses).
  5. `apply_spec_batch` menyimpan dengan cadangan `old_specs` per produk; `revert_spec_batch` mengembalikannya; `cancel_spec_batch` membatalkan proses yang belum disimpan (job yang belum jalan berhenti sendiri).
- `update_product_specs` tetap ada untuk mengubah spek produk tertentu secara manual (maks 10 produk, dengan konfirmasi).

**Massal: `php artisan ai:extract-specs`**
- Tanpa opsi: pratinjau ke `storage/app/spec-extract/preview.json` dan `preview.csv` (pemisah `;`, untuk Excel setelan Indonesia). Disimpan per produk, jadi kalau proses putus tinggal dijalankan lagi; berhenti sendiri kalau 3 produk berturut-turut gagal.
- `--apply`: menyimpan isi pratinjau tanpa memanggil AI lagi, dicatat di log aktivitas sebagai `[AI Spek]`.
- `--product=<slug>` mengulang satu produk, `--limit=N` membatasi jumlah per putaran, `--fresh` memulai pratinjau dari awal.
