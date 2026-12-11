<?php

namespace App\Services;

use App\Models\Product;

/** Baca poin spek dari deskripsi produk memakai AI. Dipakai perintah ai:extract-specs dan tool chat AI. */
class ProductSpecExtractor
{
    private ?array $keysByCategory = null;

    public function __construct(private AiProviderService $ai) {}

    /** Semua spek yang terbaca dari deskripsi produk. */
    public function extractFor(Product $product): array
    {
        return $this->extract($product->name, (string) $product->description, $this->knownKeys($product->category_id));
    }

    /**
     * Cek murah tanpa AI: deskripsi kosong atau tidak ada tanda spek sama sekali
     * (poin list, "Nama: nilai", atau angka bersatuan) tidak perlu dikirim ke AI.
     */
    public static function mayHaveSpecs(?string $html): bool
    {
        $text = trim(strip_tags((string) $html));
        if ($text === '') return false;
        return (bool) preg_match('/<li|\w\s*:\s*\S|\d\s*(gb|tb|mb|mhz|ghz|hz|w|watt|mm|cm|inch|"|rpm|v|mah|nm|bit|fps|ms|dpi|core|thread)\b/i', (string) $html);
    }

    /** Gabungkan spek baru ke spek lama. replace: nilai baru menang untuk nama yang sama; add: hanya nama yang belum ada. */
    public static function merge(array $old, array $new, string $mode): array
    {
        if ($mode !== 'replace') return $old + self::onlyNew($old, $new);
        $newLower = array_change_key_case($new, CASE_LOWER);
        $kept = array_filter($old, fn ($k) => !isset($newLower[mb_strtolower($k)]), ARRAY_FILTER_USE_KEY);
        return $kept + $new;
    }

    /** Spek dari deskripsi yang belum ada di produk (nama spek dibandingkan tanpa beda huruf besar kecil). */
    public function newSpecs(Product $product): array
    {
        return self::onlyNew((array) ($product->specifications ?? []), $this->extractFor($product));
    }

    public static function onlyNew(array $existing, array $found): array
    {
        $have = array_change_key_case($existing, CASE_LOWER);
        return array_filter($found, fn ($v, $k) => !isset($have[mb_strtolower($k)]), ARRAY_FILTER_USE_BOTH);
    }

    /** Nama spek yang sudah dipakai di kategori, supaya AI tidak bikin "Memori" kalau katalog sudah pakai "VRAM". */
    private function knownKeys(?string $categoryId): array
    {
        $this->keysByCategory ??= Product::whereNotNull('specifications')->get(['category_id', 'specifications'])
            ->groupBy('category_id')
            ->map(fn ($g) => $g->flatMap(fn ($p) => array_keys((array) $p->specifications))
                ->countBy()->sortDesc()->keys()->take(40)->all())
            ->all();

        return $this->keysByCategory[$categoryId] ?? [];
    }

    public function extract(string $name, string $html, array $knownKeys = []): array
    {
        // HTML → teks, poin list jadi baris sendiri
        $text = preg_replace('/<\s*(\/li|br\s*\/?|\/p|\/h\d|\/tr|\/div)\s*>/i', "\n", $html);
        $text = html_entity_decode(strip_tags(str_replace('<li>', '- ', $text)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = mb_substr(trim(preg_replace("/\n\s*\n+/", "\n", $text)), 0, 6000);
        if ($text === '') return [];

        $prompt = 'Kamu mengekstrak spesifikasi teknis dari deskripsi produk toko komputer. '
            . 'Balas HANYA satu JSON object {"Nama Spek": "nilai"} tanpa penjelasan. Aturan: '
            . '1) Ambil hanya fakta yang tertulis di deskripsi. Jangan menambah, menebak, atau melengkapi dari pengetahuanmu. '
            . '2) Abaikan kalimat promosi dan fitur yang bukan spek teknis terukur (misal "desain tangguh", "performa terbaik"). '
            . '3) Poin gabungan dipecah bila jelas, misal "12GB GDDR6X 192-bit" menjadi VRAM dan Memory Bus. '
            . '4) Nilai ditulis apa adanya beserta satuannya. '
            . '5) Kalau tidak ada spek teknis, balas {}.'
            . ($knownKeys ? ' Nama spek yang sudah dipakai di kategori ini, pakai yang sama bila maknanya sama: ' . implode(', ', $knownKeys) . '.' : '');

        $reply = $this->ai->chat([['role' => 'user', 'content' => "Produk: {$name}\n\nDeskripsi:\n{$text}"]], [], $prompt)['text'] ?? '';

        if (!preg_match('/\{.*\}/s', $reply, $m) || !is_array($data = json_decode($m[0], true))) {
            throw new \RuntimeException('Balasan AI bukan JSON: ' . mb_substr($reply, 0, 100));
        }

        return self::clean($data);
    }

    /** Hanya pasangan teks, nama maks 60 dan nilai maks 300 karakter. */
    public static function clean(array $data): array
    {
        $out = [];
        foreach ($data as $k => $v) {
            if (!is_scalar($v)) continue;
            $k = trim(mb_substr((string) $k, 0, 60));
            $v = trim(mb_substr((string) $v, 0, 300));
            if ($k !== '' && $v !== '') $out[$k] = $v;
        }
        return $out;
    }
}
