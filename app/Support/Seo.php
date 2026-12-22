<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Judul, meta description, dan canonical untuk HTML awal, sebelum JavaScript jalan.
 *
 * Judul di sini harus sama dengan <Head> di halaman Vue-nya: Inertia mengganti <title>
 * setelah halaman dimuat, sedangkan description dan canonical hanya dicetak dari sini.
 * ponytail: keduanya tidak ikut berubah saat pindah halaman via Inertia. Crawler selalu memuat penuh.
 */
class Seo
{
    /** @return array{title: ?string, description: ?string, canonical: ?string} */
    public static function for(array $page, string $appName): array
    {
        $get = fn (string $key, $default = null) => data_get($page['props'] ?? [], $key) ?: $default;
        $canonical = url()->current();

        [$title, $description] = match ($page['component'] ?? '') {
            'frontend/Home' => [
                'Jaya PC — Toko Komputer & Komponen PC Gaming Terpercaya',
                $get('siteFooter.description', 'Toko komponen komputer dan PC rakitan di Jakarta.'),
            ],
            'frontend/Shop' => self::shop($get, $canonical),
            'frontend/ProductDetail' => [
                $get('product.name') . ' | Jaya PC Jakarta',
                self::product($get),
            ],
            'frontend/PcBuilder' => [
                'PC Configurator — Rakit PC Impianmu | Jaya PC Jakarta',
                'Pilih prosesor, motherboard, RAM, VGA, dan komponen lain untuk merakit PC sesuai kebutuhan dan budget di Jaya PC Jakarta.',
            ],
            'frontend/Blog' => [
                'Blog & Tips PC — Jaya PC',
                'Artikel dan tips seputar komponen komputer, rakit PC, dan perawatannya dari Jaya PC Jakarta.',
            ],
            'frontend/BlogDetail' => [
                $get('post.meta_title', $get('post.title')),
                $get('post.meta_description', $get('post.excerpt', $get('post.content'))),
            ],
            'frontend/Career' => [
                'Karir — Bergabung Bersama Kami',
                'Lowongan kerja terbaru di Jaya PC Jakarta. Lihat posisi yang dibuka dan kirim lamaranmu.',
            ],
            'frontend/CareerDetail' => [
                $get('posting.title') . ' — Karir',
                'Lowongan ' . $get('posting.title') . ' di Jaya PC Jakarta. ' . $get('posting.description'),
            ],
            'frontend/Contact' => [
                $get('contact.hero_title', 'Kontak & Help Support') . ' — Jaya PC Jakarta',
                $get('contact.hero_subtitle', 'Alamat, nomor WhatsApp, email, dan jam operasional Jaya PC Jakarta.'),
            ],
            'frontend/Affiliate' => [
                'Program Affiliate — Jaya PC',
                $get('section.hero_subtitle', 'Program affiliate Jaya PC: dapatkan komisi dari pembelian lewat link referralmu.'),
            ],
            'frontend/Portfolio' => [
                $get('portfolio.name') . ' — Jaya PC Jakarta',
                $get('portfolio.hero_description', $get('portfolio.tagline')),
            ],
            'frontend/PortfolioBuild' => [
                $get('build.name') . ' — Portfolio Jaya PC Jakarta',
                $get('build.description', 'Spesifikasi dan pilihan komponen ' . $get('build.name') . ' di Jaya PC Jakarta.'),
            ],
            'frontend/Legal' => [
                $get('activePolicy.meta_title', $get('activePolicy.title') . ' — Jaya PC Jakarta'),
                $get('activePolicy.meta_description', $get('activePolicy.summary', $get('activePolicy.content'))),
            ],
            'frontend/CustomPage' => [
                $get('page.meta_title', $get('page.title') . ' — Jaya PC Jakarta'),
                $get('page.meta_description'),
            ],
            'frontend/events/FlashSalePage'  => self::event($get, 'Flash Sale'),
            'frontend/events/HarbolnasPage'  => self::event($get, 'Harbolnas ' . $get('event.config.badge_text', '6.6')),
            'frontend/events/OnSalePage'     => self::event($get, 'On Sale'),
            'frontend/events/NewArrivalPage' => self::event($get, 'New Arrival'),
            default => [null, null],
        };

        if ($title === null) {
            return ['title' => null, 'description' => null, 'canonical' => null];
        }

        // /kebijakan menampilkan isi yang sama dengan kebijakan pertama.
        if ($page['component'] === 'frontend/Legal') {
            $canonical = route('legal.show', $get('activePolicy.slug'));
        }

        // Halaman 2 dan seterusnya berisi item berbeda, jadi bukan duplikat halaman 1.
        $pageNumber = request()->integer('page');
        if ($pageNumber > 1 && in_array($page['component'], ['frontend/Shop', 'frontend/Blog', 'frontend/Career'])) {
            $canonical .= (str_contains($canonical, '?') ? '&' : '?') . 'page=' . $pageNumber;
        }

        return [
            // Aturan akhiran sama dengan callback `title` di resources/js/app.ts.
            'title'       => Str::contains($title, 'jaya pc', true) ? $title : "{$title} - {$appName}",
            'description' => self::plain($description) ?: null,
            'canonical'   => $canonical,
        ];
    }

    /** Filter satu kategori atau satu merek punya canonical sendiri; kombinasi lain dan pencarian ikut /shop. */
    private static function shop(callable $get, string &$canonical): array
    {
        $slugs = [...$get('filters.categories', []), ...$get('filters.brands', [])];

        if (count($slugs) === 1 && ! $get('filters.q') && ! $get('filters.on_sale')) {
            $isCategory = (bool) $get('filters.categories');
            $options = $isCategory
                ? collect($get('categories', []))->flatMap(fn ($c) => [$c, ...(data_get($c, 'children') ?? [])])
                : collect($get('brands', []));
            $name = data_get($options->first(fn ($o) => data_get($o, 'slug') === $slugs[0]), 'name');

            if ($name) {
                $canonical .= '?' . http_build_query([$isCategory ? 'cat' : 'brand' => $slugs[0]]);

                return ["Jual {$name} | Jaya PC Jakarta", "Daftar produk {$name} di Jaya PC Jakarta. Bandingkan harga dan spesifikasi, lalu pesan online."];
            }
        }

        return [
            'Toko Komponen PC Gaming — GPU, CPU, RAM, SSD | Jaya PC Jakarta',
            'Belanja GPU, CPU, RAM, SSD, motherboard, casing, dan komponen PC lain di Jaya PC Jakarta. Bandingkan harga dan spesifikasi, lalu pesan online.',
        ];
    }

    private static function product(callable $get): string
    {
        // Pembuka yang sama di ribuan produk, disalin dari listing marketplace.
        $text = preg_replace([
            '~(HARGA SPECIAL UNTUK PEMBELIAN QTTY\? )?YUK CHAT ADMIN SEKARANG?~i',
            '~Dapatkan product ASLI hanya di Jaya PC\.?~i',
            '~(https?://|www\.)\S+~i',
            '~={3,}~',
            '~BENEFIT RAKIT DI JAYA PC.*?(?=SPESIFIKASI)~is',
        ], ' ', self::text($get('product.description')));
        // Nama produk sudah ada di judul.
        $text = preg_replace('~^' . preg_quote(Str::squish((string) $get('product.name')), '~') . '[\s:.,-]*~iu', '', Str::squish($text));

        // Deskripsi yang terlalu pendek tidak berguna sebagai cuplikan hasil pencarian.
        $text = mb_strlen($text) >= 50
            ? $text
            : trim("Jual {$get('product.name')} di Jaya PC Jakarta. {$text}");

        // plain() membaca HTML, jadi "<" dalam teks ("noise < 25dB") harus di-escape agar tidak dianggap tag.
        return e($text);
    }

    private static function event(callable $get, string $label): array
    {
        return [
            "{$get('event.name')} — {$label}",
            $get('event.subheadline', $get('event.headline', $get('event.name') . ' di Jaya PC Jakarta.')),
        ];
    }

    private static function plain(?string $html): string
    {
        return Str::limit(self::text($html), 157, '...', true);
    }

    private static function text(?string $html): string
    {
        // Spasi sebelum tag mencegah "<p>A</p><p>B</p>" menjadi "AB".
        return Str::squish(html_entity_decode(strip_tags(str_replace('<', ' <', (string) $html)), ENT_QUOTES | ENT_HTML5));
    }
}
