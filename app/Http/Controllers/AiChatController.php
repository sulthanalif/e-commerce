<?php

namespace App\Http\Controllers;

use App\Models\StoreSetting;
use App\Services\AiProviderService;
use App\Services\AiToolsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AiChatController extends Controller
{
    public function __construct(
        private AiProviderService $provider,
        private AiToolsService $tools,
    ) {}

    public function chat(Request $request): JsonResponse
    {
        $enabled = filter_var(StoreSetting::get('chat_ai_enabled', '0'), FILTER_VALIDATE_BOOLEAN);
        if (!$enabled) {
            return response()->json(['error' => 'Chat AI tidak aktif.'], 403);
        }

        $user        = $request->user();
        $messages    = $request->input('messages', []);
        $currentPage = $request->input('current_page', '');

        $availableTools = $this->tools->getAvailableTools($user);

        if (empty($messages)) {
            return response()->json(['error' => 'Pesan tidak boleh kosong.'], 422);
        }

        $systemPrompt = $this->buildSystemPrompt($user, $currentPage);

        // Agentic loop: AI bisa rantai beberapa tool call dalam satu request
        $loopMessages = $messages;
        $maxSteps     = 6;
        $lastToolName = '';
        $lastToolResult = [];

        for ($step = 0; $step < $maxSteps; $step++) {
            try {
                $result = $this->provider->chat($loopMessages, $availableTools, $systemPrompt);
            } catch (\Exception $e) {
                return response()->json(['error' => 'Gagal menghubungi AI: ' . $e->getMessage()], 500);
            }

            // AI memberi jawaban teks akhir — selesai
            if (!$result['tool_call']) {
                return response()->json(['type' => 'text', 'text' => $result['text'] ?? '']);
            }

            $toolName = $result['tool_call']['name'];
            $toolArgs = $result['tool_call']['args'];

            $toolExec = $this->tools->execute($toolName, $toolArgs, $user);

            // Butuh konfirmasi user — hentikan loop, minta konfirmasi
            if ($toolExec['requires_confirmation']) {
                return response()->json([
                    'type'                 => 'confirm',
                    'confirmation_message' => $toolExec['confirmation_message'],
                    'pending_tool'         => $toolName,
                    'pending_args'         => $toolArgs,
                ]);
            }

            // Redirect ke form dengan prefill data
            if (!empty($toolExec['result']['redirect'])) {
                return response()->json([
                    'type'         => 'redirect',
                    'redirect'     => $toolExec['result']['redirect'],
                    'field_values' => $toolExec['result']['field_values'] ?? [],
                    'text'         => $toolExec['result']['message'] ?? '',
                ]);
            }

            $lastToolName   = $toolName;
            $lastToolResult = $toolExec['result'];

            // Tambahkan function call + response ke history untuk iterasi berikutnya
            $loopMessages[] = ['role' => 'model', '_fc' => true,  '_name' => $toolName, '_args' => $toolArgs];
            $loopMessages[] = ['role' => 'user',  '_fr' => true, '_name' => $toolName, '_result' => $lastToolResult];
        }

        // Habis max step — format hasil tool terakhir
        return response()->json(['type' => 'text', 'text' => $this->formatToolResult($lastToolName, $lastToolResult)]);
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

        return <<<PROMPT
Kamu adalah asisten admin untuk toko e-commerce Jaya PC Jakarta.
Kamu membantu admin mengelola data: produk, order, user, voucher, dan laporan.
Jawab dalam bahasa Indonesia yang singkat, jelas, dan profesional.
Gunakan tools yang tersedia untuk membaca dan memodifikasi data.
Untuk aksi edit atau hapus, SELALU gunakan tool dan biarkan sistem yang meminta konfirmasi.
Jika diminta melakukan sesuatu yang tidak ada toolnya atau tidak punya izin, beritahu dengan sopan.
Role user saat ini: {$roleName}.
Halaman yang sedang dibuka: {$currentPage}.

KETIKA USER MENGIRIMKAN "help" ATAU "bantuan" ATAU "apa yang bisa kamu lakukan":
Tampilkan daftar kemampuanmu secara singkat dan jelas. Pisahkan per kategori:
- 📊 **Membaca Data**: Mencari produk, order, user, voucher, dan log aktivitas
- 📈 **Analisis**: Analisis penjualan, produk, stok, dan SEO blog
- ✍️ **Mengelola Konten**: Membuat & edit blog post (dengan SEO grade A), buka form produk
- 🏷️ **Voucher**: Buat, aktifkan/nonaktifkan, hapus voucher diskon
- ⚙️ **Edit Cepat**: Update stok, harga, status order, role user
- 🗑️ **Hapus Data**: Hapus produk, user, voucher (butuh konfirmasi)
Gunakan emoji untuk setiap kategori agar mudah dibaca. Akhiri dengan "Ketik perintah untuk memulai!"

STANDAR SEO BLOG POST (wajib dipenuhi untuk Grade A):
- Judul/meta_title: 50-60 karakter, kata kunci di awal
- Meta description/excerpt: 120-160 karakter, mengandung kata kunci
- Konten: minimal 600 kata
- Minimal 2 heading H2, masing-masing didukung 2-3 paragraf
- Internal link minimal 2 (<a href> ke halaman relevan)
- Gambar: minimal 1 <img> dengan alt text
- Paragraf pendek: maks 150 kata per paragraf

SAAT USER MINTA BIKIN BLOG POST:
Jawab "Oke aku akan membuatkan drafnya" lalu langsung panggil create_blog_post — dalam 1 respons yang sama.
PROMPT;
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
            $lines[] = "- [{$o['order_number']}] {$o['user_name']} — **{$o['status']}** — Rp {$total} ({$o['created_at']})";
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
            $lines[] = "- {$p['name']} ({$p['brand']}) — stok: **{$p['total_stock']}** — ab Rp {$price}";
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
            $lines[] = "- {$u['name']} ({$u['email']}) — {$roles}";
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
            $lines[] = "- **{$v['code']}** — {$v['type']} {$v['value']} — {$status}";
        }
        return implode("\n", $lines);
    }

    private function formatActivityLogs(array $logs): string
    {
        if (empty($logs)) return 'Tidak ada log aktivitas yang ditemukan.';
        $count = count($logs);
        $lines = ["**Log Aktivitas ({$count} hasil):**"];
        foreach ($logs as $log) {
            $lines[] = "- [{$log['created_at']}] **{$log['actor']}** — {$log['module']}/{$log['action']}: {$log['description']}";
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
