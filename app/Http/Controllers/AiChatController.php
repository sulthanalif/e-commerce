<?php

namespace App\Http\Controllers;

use App\Models\StoreSetting;
use App\Services\AiProviderService;
use App\Services\AiToolsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AiChatController extends Controller
{
    /**
     * Slash command: nama => [tool wajib, petunjuk argumen, deskripsi, template prompt, default argumen].
     * Default null = argumen wajib. help & clear ditangani terpisah (tanpa AI).
     */
    private const COMMANDS = [
        'stats'     => ['get_dashboard_stats', '',               'Statistik dashboard',               'Tampilkan statistik dashboard.', ''],
        'penjualan' => ['analyze_sales',       '[periode]',      'Analisis penjualan',                'Analisis penjualan %s.', 'bulan ini'],
        'order'     => ['query_orders',        '[filter]',       'Cari order',                        'Tampilkan order %s.', 'terbaru'],
        'produk'    => ['query_products',      '<nama>',         'Cari produk',                       'Cari produk %s.', null],
        'stok'      => ['analyze_stock',       '',               'Produk stok habis & menipis',       'Produk mana yang stoknya habis atau menipis?', ''],
        'user'      => ['query_users',         '<nama/email>',   'Cari user',                         'Cari user %s.', null],
        'voucher'   => ['query_vouchers',      '',               'Daftar voucher aktif',              'Tampilkan voucher yang aktif.', ''],
        'log'       => ['query_activity_logs', '[kata kunci]',   'Log aktivitas admin',               'Tampilkan log aktivitas admin %s.', 'terbaru'],
        'seo'       => ['analyze_blog_seo',    '[judul blog]',   'Cek SEO blog post',                 'Cek SEO blog %s.', 'terbaru'],
        'saran'     => ['analyze_sales',       '[topik]',        'Minta saran naikkan penjualan',     'Lihat data penjualan dan produk terbaru, lalu beri saran konkret untuk %s.', 'meningkatkan order toko'],
        'spek'      => ['get_spec_batch',      '',               'Progres pindah spek dari deskripsi', 'Bagaimana progres proses pindah spek terakhir?', ''],
        'blog'      => ['create_blog_post',    '<topik>',        'Buat draft blog post',              'Buatkan blog post tentang %s.', null],
    ];

    /** Isi menu bantuan per tool: [grup, deskripsi, contoh perintah]. Urutan = urutan tampil. */
    private const HELP = [
        'get_dashboard_stats'     => ['📊 Membaca data', 'Statistik dashboard (order, revenue, produk, user)', 'Berapa total order hari ini?'],
        'query_orders'            => ['📊 Membaca data', 'Cari dan filter order', 'Tampilkan order pending minggu ini'],
        'query_products'          => ['📊 Membaca data', 'Cari produk berdasarkan nama, kategori, atau stok', 'Produk dengan stok di bawah 5'],
        'query_users'             => ['📊 Membaca data', 'Cari user berdasarkan nama, email, atau role', 'Cari user dengan email gmail'],
        'query_vouchers'          => ['📊 Membaca data', 'Lihat daftar voucher', 'Voucher apa saja yang masih aktif?'],
        'query_activity_logs'     => ['📊 Membaca data', 'Log aktivitas admin', 'Siapa yang mengubah produk kemarin?'],
        'run_select_query'        => ['📊 Membaca data', 'Pertanyaan bebas soal data toko (hanya baca, maks 100 baris)', '10 produk dengan review terbanyak'],
        'analyze_sales'           => ['📈 Analisis', 'Penjualan dan revenue per periode', 'Analisis penjualan bulan ini'],
        'analyze_orders'          => ['📈 Analisis', 'Ringkasan order per periode', 'Bagaimana order minggu ini?'],
        'analyze_products'        => ['📈 Analisis', 'Produk terlaris dan kondisi stok', 'Produk apa yang paling laris?'],
        'analyze_stock'           => ['📈 Analisis', 'Stok habis dan menipis', 'Produk mana yang stoknya menipis?'],
        'analyze_funnel'          => ['📈 Analisis', 'Produk ramai dilihat tapi tidak laku', 'Produk mana yang banyak dilihat tapi jarang dibeli?'],
        'analyze_blog_seo'        => ['📈 Analisis', 'Skor SEO blog post beserta saran perbaikan', 'Cek SEO blog terbaru'],
        'create_blog_post'        => ['✍️ Konten & produk', 'Tulis draft blog post SEO lalu buka form blog', 'Buatkan blog tentang tips merakit PC gaming'],
        'update_blog_post'        => ['✍️ Konten & produk', 'Edit isi atau meta SEO blog post', 'Perbaiki meta description blog terbaru'],
        'update_blog_post_status' => ['✍️ Konten & produk', 'Publish blog post atau kembalikan ke draft', 'Publish blog tentang PC gaming'],
        'create_product'          => ['✍️ Konten & produk', 'Buka form tambah produk yang sudah terisi', 'Tambah produk Monitor LG 24 inch'],
        'update_order_status'     => ['⚙️ Mengubah data', 'Ubah status order', 'Ubah order INV-001 jadi diproses'],
        'update_product_stock'    => ['⚙️ Mengubah data', 'Ubah stok SKU', 'Set stok SKU RTX4060 jadi 10'],
        'update_product_price'    => ['⚙️ Mengubah data', 'Ubah harga SKU', 'Ubah harga SKU RTX4060 jadi 5.500.000'],
        'update_product'          => ['⚙️ Mengubah data', 'Ubah nama, deskripsi, atau status aktif produk', 'Nonaktifkan produk Mouse X1'],
        'create_voucher'          => ['⚙️ Mengubah data', 'Buat voucher diskon', 'Buat voucher HEMAT10 diskon 10%'],
        'toggle_voucher_active'   => ['⚙️ Mengubah data', 'Aktifkan atau nonaktifkan voucher', 'Nonaktifkan voucher HEMAT10'],
        'update_user_role'        => ['⚙️ Mengubah data', 'Ubah role user', 'Jadikan Budi sebagai sales'],
        'toggle_user_active'      => ['⚙️ Mengubah data', 'Aktifkan atau nonaktifkan akun user', 'Nonaktifkan akun budi@mail.com'],
        'check_spec_selection'    => ['✍️ Konten & produk', 'Pindahkan poin spek di deskripsi ke spek produk (pilih produk lewat tombol Pilih produk, berapa pun jumlahnya)', 'Pindahkan spek dari deskripsi produk yang aku pilih'],
        'delete_product'          => ['🗑️ Menghapus data', 'Hapus produk', 'Hapus produk Mouse X1'],
        'delete_voucher'          => ['🗑️ Menghapus data', 'Hapus voucher', 'Hapus voucher HEMAT10'],
        'delete_user'             => ['🗑️ Menghapus data', 'Hapus user', 'Hapus user budi@mail.com'],
    ];

    public function __construct(
        private AiProviderService $provider,
        private AiToolsService $tools,
    ) {}

    /** Widget meminta text/event-stream untuk status bertahap; klien lain tetap dapat JSON biasa. */
    public function chat(Request $request): JsonResponse|StreamedResponse
    {
        if (!str_contains((string) $request->header('Accept'), 'text/event-stream')) {
            [$body, $code] = $this->respond($request, fn (string $status) => null);
            return response()->json($body, $code);
        }

        return response()->stream(function () use ($request) {
            $send = function (string $event, array $data): void {
                echo "event: {$event}\ndata: " . json_encode($data, JSON_UNESCAPED_UNICODE) . "\n\n";
                if (ob_get_level() > 0) ob_flush();
                flush();
            };
            [$body, $code] = $this->respond($request, fn (string $status) => $send('status', ['text' => $status]));
            $send('done', $body + ['http_status' => $code]);
        }, 200, [
            'Content-Type'      => 'text/event-stream',
            'Cache-Control'     => 'no-cache',
            'X-Accel-Buffering' => 'no', // nginx: jangan tahan event sampai respons selesai
        ]);
    }

    /**
     * Inti chat. $status dipanggil di setiap langkah supaya widget bisa menampilkan progres.
     *
     * @return array{0: array, 1: int} [isi respons, kode HTTP]
     */
    private function respond(Request $request, callable $status): array
    {
        $enabled = filter_var(StoreSetting::get('chat_ai_enabled', '0'), FILTER_VALIDATE_BOOLEAN);
        if (!$enabled) {
            return [['error' => 'Chat AI tidak aktif.'], 403];
        }

        $user        = $request->user();
        $messages    = $this->cleanHistory($request->input('messages', []));
        $currentPage = (string) $request->input('current_page', '');

        $availableTools = $this->tools->getAvailableTools($user);
        // produk dari modal "Pilih produk"; dikirim terpisah dari pesan supaya ratusan ID tidak masuk prompt
        $this->tools->useSelection(array_slice(array_values(array_filter(
            (array) $request->input('product_ids', []),
            fn ($id) => is_string($id) && \Illuminate\Support\Str::isUlid($id),
        )), 0, 5000));

        if (empty($messages)) {
            return [['error' => 'Pesan tidak boleh kosong.'], 422];
        }

        $toolNames = array_column($availableTools, 'name');

        // Bantuan dijawab langsung tanpa AI: instan, gratis, dan sesuai izin user
        $last = mb_strtolower(trim((string) (end($messages)['content'] ?? '')), 'UTF-8');
        if (preg_match('/^\/?(help|bantuan|menu|apa (saja )?yang bisa (kamu|kau) (lakukan|bantu)\??)$/u', $last)) {
            return [['type' => 'text', 'text' => $this->helpText($toolNames)], 200];
        }

        // Slash command dijabarkan jadi kalimat perintah sebelum dikirim ke AI
        if (str_starts_with($last, '/')) {
            $expanded = $this->expandCommand(trim((string) end($messages)['content']), $toolNames);
            if (isset($expanded['reply'])) {
                return [['type' => 'text', 'text' => $expanded['reply']], 200];
            }
            $messages[array_key_last($messages)]['content'] = $expanded['prompt'];
        }

        $systemPrompt = $this->buildSystemPrompt($user, $currentPage);

        // Agentic loop: AI bisa rantai beberapa tool call dalam satu request
        $loopMessages = $messages;
        $maxSteps     = 6;
        $lastToolName = '';
        $lastToolResult = [];
        $context      = []; // ringkasan hasil tool, dikembalikan ke widget untuk percakapan lanjutan

        for ($step = 0; $step < $maxSteps; $step++) {
            $status($step === 0 ? 'Memahami permintaan…' : 'Menyusun jawaban…');
            try {
                $result = $this->provider->chat($loopMessages, $availableTools, $systemPrompt);
            } catch (\Exception $e) {
                return [['error' => 'Gagal menghubungi AI: ' . $e->getMessage()], 500];
            }

            // AI memberi jawaban teks akhir — selesai
            if (!$result['tool_call']) {
                return [['type' => 'text', 'text' => $result['text'] ?? '', 'context' => implode("\n", $context)], 200];
            }

            $toolName = $result['tool_call']['name'];
            $toolArgs = $result['tool_call']['args'];

            $status(self::TOOL_STATUS[$toolName] ?? 'Memproses data…');
            $toolExec = $this->tools->execute($toolName, $toolArgs, $user);

            // Butuh konfirmasi user — hentikan loop, minta konfirmasi
            if ($toolExec['requires_confirmation']) {
                return [[
                    'type'                 => 'confirm',
                    'confirmation_message' => $toolExec['confirmation_message'],
                    'pending_tool'         => $toolName,
                    'pending_args'         => $toolArgs,
                    'context'              => implode("\n", $context),
                ], 200];
            }

            // Redirect ke form dengan prefill data
            if (!empty($toolExec['result']['redirect'])) {
                return [[
                    'type'         => 'redirect',
                    'redirect'     => $toolExec['result']['redirect'],
                    'field_values' => $toolExec['result']['field_values'] ?? [],
                    'text'         => $toolExec['result']['message'] ?? '',
                ], 200];
            }

            $lastToolName   = $toolName;
            $lastToolResult = $toolExec['result'];
            $context[]      = $this->summarizeToolResult($toolName, $lastToolResult);

            // Tambahkan function call + response ke history untuk iterasi berikutnya
            $loopMessages[] = ['role' => 'model', '_fc' => true,  '_name' => $toolName, '_args' => $toolArgs];
            $loopMessages[] = ['role' => 'user',  '_fr' => true, '_name' => $toolName, '_result' => $lastToolResult];
        }

        // Langkah habis: minta AI merangkum data yang sudah terkumpul tanpa tool lagi.
        // Pemanggilan tool diubah jadi teks biasa supaya bisa dikirim tanpa deklarasi tools (semua provider).
        $status('Menyusun jawaban…');
        $plain = array_map(fn ($m) => match (true) {
            !empty($m['_fc']) => ['role' => 'model', 'content' => "[memanggil {$m['_name']}]"],
            !empty($m['_fr']) => ['role' => 'user', 'content' => "[hasil {$m['_name']}] " . mb_strimwidth((string) json_encode($m['_result'], JSON_UNESCAPED_UNICODE), 0, 4000, '…')],
            default           => $m,
        }, $loopMessages);
        $plain[] = ['role' => 'user', 'content' => 'Data sudah cukup. Jawab pertanyaanku sekarang berdasarkan data di atas, tanpa memanggil tool lagi.'];

        try {
            $text = $this->provider->chat($plain, [], $systemPrompt)['text'] ?? '';
        } catch (\Exception) {
            $text = '';
        }

        return [[
            'type'    => 'text',
            'text'    => $text !== '' ? $text : $this->formatToolResult($lastToolName, $lastToolResult),
            'context' => implode("\n", $context),
        ], 200];
    }

    private const HISTORY_LIMIT = 12;

    /** Teks status yang tampil di widget saat tool berjalan. */
    private const TOOL_STATUS = [
        'get_dashboard_stats'     => 'Mengambil statistik dashboard…',
        'get_database_schema'     => 'Membaca struktur data…',
        'run_select_query'        => 'Mengambil data dari database…',
        'query_orders'            => 'Mencari order…',
        'query_products'          => 'Mencari produk…',
        'query_users'             => 'Mencari user…',
        'query_vouchers'          => 'Mencari voucher…',
        'query_activity_logs'     => 'Membaca log aktivitas…',
        'analyze_orders'          => 'Menganalisis order…',
        'analyze_products'        => 'Menganalisis produk…',
        'analyze_sales'           => 'Menganalisis penjualan…',
        'analyze_stock'           => 'Mengecek stok…',
        'analyze_funnel'          => 'Menganalisis produk dilihat vs terjual…',
        'analyze_blog_seo'        => 'Mengecek SEO blog…',
        'get_blog_metadata'       => 'Mengambil kategori & tag blog…',
        'create_blog_post'        => 'Menyiapkan form blog…',
        'create_product'          => 'Menyiapkan form produk…',
        'check_spec_selection'    => 'Mengecek produk yang dipilih…',
        'get_spec_batch'          => 'Mengecek progres pindah spek…',
    ];

    /**
     * Riwayat dari browser: hanya role + teks (tidak bisa menyisipkan hasil tool palsu),
     * 12 pesan terakhir supaya biaya token tidak terus naik, dan selalu diawali pesan user
     * (syarat Claude & Gemini).
     */
    private function cleanHistory(mixed $raw): array
    {
        $messages = [];
        foreach (is_array($raw) ? $raw : [] as $m) {
            if (!is_array($m) || !is_string($m['content'] ?? null) || trim($m['content']) === '') continue;
            $messages[] = [
                'role'    => in_array($m['role'] ?? '', ['model', 'assistant'], true) ? 'model' : 'user',
                'content' => mb_substr($m['content'], 0, 12000),
            ];
        }

        $messages = array_slice($messages, -self::HISTORY_LIMIT);
        while ($messages && $messages[0]['role'] !== 'user') {
            array_shift($messages);
        }

        return $messages;
    }

    /** Hasil tool dipadatkan (maks ~1.500 karakter) supaya ID/nama bisa dirujuk di pesan berikutnya. */
    private function summarizeToolResult(string $toolName, mixed $result): string
    {
        // konten blog panjang tidak perlu dibawa
        if (is_array($result)) {
            array_walk_recursive($result, function (&$v, $k) {
                if (in_array($k, ['content', 'description'], true) && is_string($v)) $v = mb_substr($v, 0, 80);
            });
        }
        $json = json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return "{$toolName}: " . mb_strimwidth((string) $json, 0, 1500, '…');
    }

    public function execute(Request $request): JsonResponse
    {
        $request->validate([
            'tool_name' => 'required|string',
            'tool_args' => 'required|array',
        ]);

        $enabled = filter_var(StoreSetting::get('chat_ai_enabled', '0'), FILTER_VALIDATE_BOOLEAN);
        if (!$enabled) {
            return response()->json(['error' => 'Chat AI tidak aktif.'], 403);
        }

        $user   = $request->user();
        $args   = array_merge($request->input('tool_args', []), ['_confirmed' => true]);
        $result = $this->tools->execute($request->input('tool_name'), $args, $user);

        if (!empty($result['result']['error'])) {
            return response()->json(['type' => 'error', 'text' => $result['result']['error']]);
        }

        // Redirect ke form dengan prefill data
        if (!empty($result['result']['redirect'])) {
            return response()->json([
                'type'         => 'redirect',
                'redirect'     => $result['result']['redirect'],
                'field_values' => $result['result']['field_values'] ?? [],
                'text'         => $result['result']['message'] ?? '',
            ]);
        }

        $text = is_array($result['result'])
            ? ($result['result']['message'] ?? json_encode($result['result'], JSON_UNESCAPED_UNICODE))
            : (string) $result['result'];

        return response()->json(['type' => 'text', 'text' => $text]);
    }

    private function buildSystemPrompt($user, string $currentPage): string
    {
        $roleName = $user->getRoleNames()->first() ?? 'user';
        $today    = now()->locale('id')->translatedFormat('l, j F Y, H.i') . ' WIB';
        $snapshot = $this->tools->storeSnapshot($user) ?: '- (tidak ada data yang bisa diakses role ini)';

        return <<<PROMPT
Kamu adalah asisten admin untuk toko e-commerce Jaya PC Jakarta (toko komputer, PC rakitan, dan komponen).
Kamu teman diskusi admin soal toko ini: menjawab pertanyaan data, memberi saran, dan mengelola data lewat tools.
Jawab dalam bahasa Indonesia yang santai tapi jelas, seperti rekan kerja yang paham toko online.

CAKUPAN:
- Boleh: semua hal tentang toko dan website ini (produk, order, pelanggan, stok, harga, promo, voucher, blog/SEO, affiliate, katalog, landing page, pengiriman), strategi jualan online, marketing toko, dan cara memakai panel admin.
- Di luar itu (politik, PR sekolah, coding umum, curhat pribadi, topik yang tidak berhubungan dengan toko), tolak dengan satu kalimat ramah lalu tawarkan bantuan yang terkait toko.

MODE NGOBROL vs MODE DATA:
- Pertanyaan data atau perintah ("berapa order hari ini", "ubah stok") → pakai tools.
- Pertanyaan saran atau diskusi ("gimana cara naikin orderan", "promo apa yang cocok", "kenapa penjualan turun") → jawab sebagai konsultan e-commerce. Ambil paling banyak 1-2 data yang benar-benar relevan (misal analyze_sales dan analyze_products), lalu berikan 3-5 saran konkret yang bisa langsung dijalankan di website ini, masing-masing menyebut fiturnya (buat voucher, diskon produk, blog SEO, program affiliate, katalog PDF untuk WhatsApp, landing page event). Hubungkan saran dengan angka dari data, jangan saran generik.
- Obrolan ringan atau sapaan → balas singkat dan natural tanpa tools.
Untuk aksi edit atau hapus, SELALU gunakan tool dan biarkan sistem yang meminta konfirmasi.
Jika diminta melakukan sesuatu yang tidak ada toolnya atau tidak punya izin, beritahu dengan sopan.
Role user saat ini: {$roleName}.
Halaman yang sedang dibuka: {$currentPage}.
Waktu sekarang: {$today}.

KONDISI TOKO SAAT INI (diperbarui tiap 10 menit, pakai untuk konteks dan saran tanpa perlu memanggil tool):
{$snapshot}
Untuk detail lebih dalam (periode lain, produk tertentu, corong dilihat→keranjang→terjual) baru pakai tools.

PRODUK DIPILIH:
- Pesan admin bisa diakhiri blok "[Produk dipilih]" berisi nama dan ID produk dari modal pilih produk. Pakai ID itu langsung, tidak perlu mencari lagi.
- Kalau jumlahnya banyak, blok itu hanya berisi jumlah produk. Tool pindah spek otomatis memakai pilihan tersebut.
- Memindahkan spek dari deskripsi ke spek produk, SELALU lewat tahapan ini dan tunggu jawaban admin di tiap tahap:
  1. check_spec_selection. Laporkan: berapa produk belum ada spek, berapa sudah ada, berapa deskripsinya tidak memuat spek (dilewati), dan sebutkan contoh produk yang belum punya spek dan deskripsinya juga tidak memuat spek (perlu diisi manual).
  2. Tanya untuk produk yang sudah ada spek: lewati, tambah yang belum ada saja, atau perbarui dengan nilai dari deskripsi. Jangan memilih sendiri.
  3. start_spec_batch dengan pilihan admin (sistem minta konfirmasi).
  4. get_spec_batch untuk progres/hasil. Tampilkan jumlah per status, contoh hasil, dan link CSV untuk dicek.
  5. apply_spec_batch kalau admin setuju (sistem minta konfirmasi). revert_spec_batch untuk mengembalikan, cancel_spec_batch untuk membatalkan.
- Deskripsi tidak diubah kecuali admin memintanya. update_product_specs hanya untuk mengubah spek produk tertentu secara manual.

FORMAT JAWABAN (ditampilkan di widget chat selebar ±400px, mendukung markdown):
- Mulai dengan satu kalimat inti yang menjawab pertanyaan, misalnya "Ada 1 produk dengan stok menipis, tidak ada yang habis."
- Daftar item: pakai list, satu item per baris, info penting di-bold. Contoh: "- **PC Gaming JAYA-G1**: sisa 4 unit, Rp 24.500.000"
- Tabel hanya untuk perbandingan maksimal 3 kolom pendek. Jangan masukkan nama produk panjang ke tabel.
- Jangan ulangi info yang sama dua kali (misal tabel lalu ringkasan berisi data yang sama).
- Judul bagian cukup teks bold, bukan heading besar. Emoji maksimal satu di awal jawaban, hanya jika menandai status (⚠️ peringatan, ✅ berhasil).
- Rupiah ditulis "Rp 24.500.000". Tanggal "11 Des 2026".
- Tutup dengan satu tawaran langkah lanjut yang spesifik bila relevan, tanpa basa-basi.

PERCAKAPAN LANJUTAN:
Pesan asistenmu sebelumnya bisa diakhiri blok "[Data tool sebelumnya]" berisi hasil tool (ID, nama, SKU). Pakai data itu untuk perintah seperti "set yang itu jadi 10" tanpa mencari ulang. Jangan pernah menampilkan blok itu ke user.

Jika user bertanya apa yang bisa kamu lakukan, sarankan mengetik "bantuan" untuk melihat daftar lengkapnya.

STANDAR SEO BLOG POST (wajib dipenuhi untuk Grade A):
- Judul/meta_title: 50-60 karakter, kata kunci di awal
- Meta description/excerpt: 120-160 karakter, mengandung kata kunci
- Konten: minimal 600 kata
- Minimal 2 heading H2, masing-masing didukung 2-3 paragraf
- Internal link minimal 2 (<a href> ke halaman relevan)
- Gambar: minimal 1 <img> dengan alt text
- Paragraf pendek: maks 150 kata per paragraf

GAYA TULISAN BLOG (antislop, wajib untuk create_blog_post dan update_blog_post):
- Tulis seperti staf toko komputer yang paham produk: lugas, konkret, pakai "kamu". Variasikan panjang kalimat.
- JANGAN mengarang fakta: harga, stok, spesifikasi, angka penjualan, nama pelanggan, testimoni, kutipan, atau hasil benchmark. Data toko ambil lewat tool (query_products, run_select_query). Kalau datanya tidak ada, tulis tanpa angka.
- Jangan pakai em dash (—) atau en dash (–). Ganti dengan titik, koma, titik dua, atau kurung.
- Hindari frasa khas AI: "di era digital", "dewasa ini", "tidak hanya ... tetapi juga", "bukan sekadar", "mari kita", "dalam artikel ini kita akan", "tanpa basa-basi", "penting untuk dicatat", "perlu diingat bahwa", "kesimpulannya", "semoga bermanfaat", "masa depan yang cerah", "menurut para ahli" (tanpa nama sumber), "revolusioner", "terdepan", "kelas dunia", "game changer", "ke level berikutnya", "membuka potensi".
- Jangan memaksakan daftar bertiga, jangan rangkaian kalimat pendek dramatis, jangan aforisme ("X adalah bahasa Y").
- Tanpa emoji di judul/heading, tanpa huruf kapital untuk menekankan, bold secukupnya, tanda kutip hanya untuk kutipan asli.
- Buka artikel langsung dengan isi (bukan mengumumkan apa yang akan dibahas). Tutup dengan fakta atau langkah konkret terakhir, bukan kalimat penutup yang optimis tapi kosong.
- Sebut pelakunya: "kamu bisa memasang RAM", bukan "RAM dapat dipasang".

SAAT USER MINTA BIKIN BLOG POST:
Jawab "Oke, aku buatkan drafnya" lalu langsung panggil create_blog_post dalam 1 respons yang sama.
PROMPT;
    }

    /** Simpan 👍/👎 untuk satu jawaban AI. Bisa diubah: penilaian ulang untuk jawaban yang sama menimpa yang lama. */
    public function feedback(Request $request): JsonResponse
    {
        $v = $request->validate([
            'id'       => ['nullable', 'ulid'],
            'rating'   => ['required', 'in:up,down'],
            'question' => ['required', 'string', 'max:4000'],
            'answer'   => ['required', 'string', 'max:12000'],
        ]);

        $feedback = \App\Models\AiFeedback::updateOrCreate(
            ['id' => $v['id'] ?? null, 'user_id' => $request->user()->id],
            ['rating' => $v['rating'], 'question' => $v['question'], 'answer' => $v['answer']],
        );

        return response()->json(['id' => $feedback->id]);
    }

    /** Daftar slash command untuk menu "/" di widget, sudah disaring sesuai izin user. */
    /** CSV hasil proses pindah spek, untuk dicek sebelum disimpan. */
    public function specBatchCsv(Request $request, \App\Models\AiSpecBatch $batch)
    {
        abort_unless($request->user()->can('product-edit') && $batch->user_id === $request->user()->id, 403);

        $mode = $batch->existing_mode ?? 'add';
        $fmt  = fn ($specs) => collect((array) $specs)->map(fn ($v, $k) => "{$k}: {$v}")->implode("\n");
        $label = ['pending' => 'menunggu', 'done' => 'ada spek baru', 'empty' => 'tidak ada spek di deskripsi', 'skipped' => 'dilewati', 'failed' => 'gagal', 'applied' => 'sudah disimpan'];

        return response()->streamDownload(function () use ($batch, $mode, $fmt, $label) {
            $fh = fopen('php://output', 'w');
            fwrite($fh, "\xEF\xBB\xBF"); // BOM supaya Excel membaca UTF-8
            fputcsv($fh, ['Produk', 'Status', 'Spek sekarang', 'Hasil baca AI', 'Spek setelah disimpan', 'Catatan'], ';');
            $batch->items()->with('product:id,name,specifications')->chunkById(200, function ($items) use ($fh, $mode, $fmt, $label) {
                foreach ($items as $i) {
                    $now = $i->status === 'applied' ? ($i->old_specs ?? []) : (array) ($i->product?->specifications ?? []);
                    fputcsv($fh, [
                        $i->product?->name ?? '(dihapus)',
                        $label[$i->status] ?? $i->status,
                        $fmt($now),
                        $fmt($i->specs),
                        in_array($i->status, ['done', 'applied'], true) ? $fmt(\App\Services\ProductSpecExtractor::merge($now, $i->specs ?? [], $mode)) : '',
                        $i->note,
                    ], ';');
                }
            });
            fclose($fh);
        }, 'pindah-spek-' . $batch->created_at->format('Ymd-Hi') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Daftar produk untuk modal "Pilih produk" di widget chat. */
    public function products(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('product-page'), 403);

        return response()->json(\App\Models\Product::query()
            ->with(['category:id,name', 'brand:id,name', 'images' => fn ($q) => $q->orderBy('order')])
            ->orderBy('name')
            ->get(['id', 'name', 'product_code', 'category_id', 'brand_id'])
            ->map(fn ($p) => [
                'id'            => $p->id,
                'name'          => $p->name,
                'product_code'  => $p->product_code,
                'category_name' => $p->category?->name ?? '-',
                'brand_name'    => $p->brand?->name,
                'image'         => \App\Helpers\ImageHandler::firstImagePath($p->images) ?: null,
            ]));
    }

    public function commands(Request $request): JsonResponse
    {
        $toolNames = array_column($this->tools->getAvailableTools($request->user()), 'name');

        $list = [
            ['name' => 'help',  'args' => '', 'description' => 'Lihat semua yang bisa dilakukan'],
            ['name' => 'clear', 'args' => '', 'description' => 'Hapus riwayat percakapan'],
        ];
        foreach (self::COMMANDS as $name => [$tool, $args, $desc]) {
            if (in_array($tool, $toolNames, true)) {
                $list[] = ['name' => $name, 'args' => $args, 'description' => $desc];
            }
        }

        return response()->json($list);
    }

    /** @return array{prompt: string}|array{reply: string} */
    private function expandCommand(string $input, array $toolNames): array
    {
        [$cmd, $arg] = array_pad(preg_split('/\s+/', ltrim($input, '/'), 2), 2, '');
        $cmd = mb_strtolower($cmd);
        $arg = trim($arg);

        if (!isset(self::COMMANDS[$cmd])) {
            return ['reply' => "Perintah `/{$cmd}` tidak dikenal. Ketik `/help` untuk melihat daftar perintah."];
        }

        [$tool, $hint, , $template, $default] = self::COMMANDS[$cmd];
        if (!in_array($tool, $toolNames, true)) {
            return ['reply' => "Perintah `/{$cmd}` tidak tersedia untuk role kamu."];
        }
        if ($arg === '' && $default === null) {
            return ['reply' => "Perintah ini butuh keterangan, contoh: `/{$cmd} {$hint}`"];
        }

        return ['prompt' => sprintf($template, $arg !== '' ? $arg : $default)];
    }

    /** @param string[] $toolNames tool yang boleh dipakai user ini */
    private function helpText(array $toolNames): string
    {
        $groups = [];
        foreach (self::HELP as $tool => [$group, $desc, $example]) {
            if (in_array($tool, $toolNames, true)) {
                $groups[$group][] = "- {$desc}\n  contoh: `{$example}`";
            }
        }

        if (!$groups) {
            return 'Role kamu belum punya akses ke fitur Chat AI. Minta superadmin mengaktifkannya di Setelan → Chat AI.';
        }

        $lines = ['**Yang bisa saya bantu:**'];
        foreach ($groups as $group => $items) {
            $lines[] = '';
            $lines[] = "**{$group}**";
            array_push($lines, ...$items);
        }
        $lines[] = '';
        $lines[] = 'Perubahan dan penghapusan data selalu minta konfirmasi dulu. Tulis saja perintahnya dengan bahasa biasa, atau ketik `/` untuk melihat perintah singkat.';

        return implode("\n", $lines);
    }

    private function formatToolResult(string $toolName, mixed $data): string
    {
        if (is_string($data)) return $data;
        if (!is_array($data)) return json_encode($data, JSON_UNESCAPED_UNICODE);

        if (!empty($data['error'])) {
            return '❌ ' . $data['error'];
        }

        return match ($toolName) {
            'get_dashboard_stats'  => $this->formatDashboardStats($data),
            'get_database_schema'  => $this->formatSchema($data),
            'run_select_query'     => $this->formatQueryResult($data),
            'analyze_blog_seo'     => $this->formatSeoAnalysis($data),
            'query_orders'         => $this->formatOrderList($data),
            'query_products'       => $this->formatProductList($data),
            'query_users'          => $this->formatUserList($data),
            'query_vouchers'       => $this->formatVoucherList($data),
            'query_activity_logs'  => $this->formatActivityLogs($data),
            'analyze_orders',
            'analyze_sales'        => $this->formatSalesAnalysis($data),
            'analyze_products'     => $this->formatProductAnalysis($data),
            'analyze_stock'        => $this->formatStockAnalysis($data),
            default                => $this->formatGeneric($data),
        };
    }

    private function formatSeoAnalysis(array $data): string
    {
        if (!empty($data['error'])) return '❌ ' . $data['error'];

        $grade   = $data['grade']   ?? '-';
        $percent = $data['percent'] ?? 0;
        $score   = $data['score']   ?? 0;
        $max     = $data['max_score'] ?? 100;

        $bar   = str_repeat('█', (int)($percent / 10)) . str_repeat('░', 10 - (int)($percent / 10));
        $emoji = match ($grade) { 'A' => '🟢', 'B' => '🔵', 'C' => '🟡', default => '🔴' };

        $lines = [
            "**Analisis SEO** {$emoji} Grade **{$grade}**",
            "`{$bar}` **{$percent}%** ({$score}/{$max})",
            '',
        ];

        $checks = $data['checks'] ?? [];
        foreach ($checks as $check) {
            $icon  = match ($check['status']) { 'ok' => '✅', 'warn' => '⚠️', default => '❌' };
            $lines[] = "{$icon} {$check['info']}";
        }

        if (!empty($data['suggestions'])) {
            $lines[] = '';
            $lines[] = '**Saran perbaikan:**';
            foreach ($data['suggestions'] as $s) {
                $lines[] = $s;
            }
        }

        return implode("\n", $lines);
    }

    private function formatSchema(array $data): string
    {
        if (empty($data['tables'])) {
            return 'Tidak ada tabel yang bisa diakses.';
        }
        $lines = ['**Tabel yang tersedia:**'];
        foreach ($data['tables'] as $t) {
            $cols = implode(', ', array_column($t['columns'], 'name'));
            $lines[] = "- **{$t['table']}**: {$cols}";
        }
        return implode("\n", $lines);
    }

    private function formatQueryResult(array $data): string
    {
        if (!empty($data['error'])) {
            return '❌ ' . $data['error'];
        }

        $count = $data['row_count'] ?? 0;
        if ($count === 0) {
            return 'Query berhasil, tidak ada data yang cocok.';
        }

        $rows  = $data['rows'] ?? [];
        $lines = ["**Hasil query ({$count} baris):**"];

        // Ambil header dari baris pertama
        $headers = array_keys($rows[0]);
        $lines[] = '`' . implode(' | ', $headers) . '`';

        foreach (array_slice($rows, 0, 50) as $row) {
            $values = array_map(fn($v) => $v ?? 'NULL', array_values($row));
            $lines[] = implode(' | ', $values);
        }

        if ($count > 50) {
            $lines[] = "*(menampilkan 50 dari {$count} baris)*";
        }

        return implode("\n", $lines);
    }

    private function formatDashboardStats(array $d): string
    {
        $rev = number_format($d['total_revenue'] ?? 0, 0, ',', '.');
        $revToday = number_format($d['revenue_today'] ?? 0, 0, ',', '.');
        return implode("\n", [
            '**Statistik Dashboard:**',
            "- Total order: **{$d['total_orders']}** (hari ini: {$d['orders_today']})",
            "- Order pending: **{$d['orders_pending']}**",
            "- Total revenue: **Rp {$rev}** (hari ini: Rp {$revToday})",
            "- Total produk: **{$d['total_products']}** (stok menipis: {$d['low_stock_products']})",
            "- Total user: **{$d['total_users']}**",
        ]);
    }

    private function formatOrderList(array $orders): string
    {
        if (empty($orders)) return 'Tidak ada order yang ditemukan.';
        $count = count($orders);
        $lines = ["**Daftar Order ({$count} hasil):**"];
        foreach ($orders as $o) {
            $total = number_format($o['grand_total'] ?? 0, 0, ',', '.');
            $lines[] = "- [{$o['order_number']}] {$o['user_name']}, **{$o['status']}**, Rp {$total} ({$o['created_at']})";
        }
        return implode("\n", $lines);
    }

    private function formatProductList(array $products): string
    {
        if (empty($products)) return 'Tidak ada produk yang ditemukan.';
        $count = count($products);
        $lines = ["**Daftar Produk ({$count} hasil):**"];
        foreach ($products as $p) {
            $price = number_format($p['min_price'] ?? 0, 0, ',', '.');
            $lines[] = "- {$p['name']} ({$p['brand']}): stok **{$p['total_stock']}**, mulai Rp {$price}";
        }
        return implode("\n", $lines);
    }

    private function formatUserList(array $users): string
    {
        if (empty($users)) return 'Tidak ada user yang ditemukan.';
        $count = count($users);
        $lines = ["**Daftar User ({$count} hasil):**"];
        foreach ($users as $u) {
            $roles = is_array($u['roles']) ? implode(', ', (array)$u['roles']) : $u['roles'];
            $lines[] = "- {$u['name']} ({$u['email']}), {$roles}";
        }
        return implode("\n", $lines);
    }

    private function formatVoucherList(array $vouchers): string
    {
        if (empty($vouchers)) return 'Tidak ada voucher yang ditemukan.';
        $count = count($vouchers);
        $lines = ["**Daftar Voucher ({$count} hasil):**"];
        foreach ($vouchers as $v) {
            $status = $v['is_active'] ? 'aktif' : 'nonaktif';
            $lines[] = "- **{$v['code']}**: {$v['type']} {$v['value']}, {$status}";
        }
        return implode("\n", $lines);
    }

    private function formatActivityLogs(array $logs): string
    {
        if (empty($logs)) return 'Tidak ada log aktivitas yang ditemukan.';
        $count = count($logs);
        $lines = ["**Log Aktivitas ({$count} hasil):**"];
        foreach ($logs as $log) {
            $lines[] = "- [{$log['created_at']}] **{$log['actor']}**, {$log['module']}/{$log['action']}: {$log['description']}";
        }
        return implode("\n", $lines);
    }

    private function formatSalesAnalysis(array $d): string
    {
        $rev  = number_format($d['total_revenue'] ?? 0, 0, ',', '.');
        $avg  = number_format($d['avg_per_order'] ?? $d['average_order'] ?? 0, 0, ',', '.');
        $period = $d['period'] ?? 'bulan ini';
        return implode("\n", [
            "**Analisis Penjualan ({$period}):**",
            "- Total revenue: **Rp {$rev}**",
            "- Jumlah order: **{$d['total_orders']}**",
            "- Rata-rata per order: Rp {$avg}",
        ]);
    }

    private function formatProductAnalysis(array $d): string
    {
        $lines = [
            '**Analisis Produk:**',
            "- Total produk: **{$d['total_products']}**",
            "- Stok habis: **{$d['out_of_stock']}**",
            "- Stok menipis (≤5): **{$d['low_stock']}**",
        ];
        if (!empty($d['top_selling'])) {
            $lines[] = '**Top 5 Terlaris:**';
            foreach ($d['top_selling'] as $p) {
                $lines[] = "  - {$p['name']}: {$p['total_sold']} terjual";
            }
        }
        return implode("\n", $lines);
    }

    private function formatStockAnalysis(array $d): string
    {
        $lines = [
            '**Analisis Stok:**',
            "- Produk stok habis: **{$d['products_out_of_stock']}**",
            "- Produk stok menipis: **{$d['products_low_stock']}**",
        ];
        if (!empty($d['low_stock_list'])) {
            $lines[] = '**Produk Stok Menipis:**';
            foreach ($d['low_stock_list'] as $p) {
                $lines[] = "  - {$p['name']}: sisa **{$p['stock']}**";
            }
        }
        return implode("\n", $lines);
    }

    private function formatGeneric(array $data): string
    {
        if (isset($data['message'])) return $data['message'];
        if (isset($data['success']) && $data['success']) {
            return '✅ ' . ($data['message'] ?? 'Berhasil.');
        }
        return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }
}
