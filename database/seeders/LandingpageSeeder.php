<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\FeaturedSection;
use App\Models\Footer;
use App\Models\GamingPc;
use App\Models\Header;
use App\Models\Product;
use App\Models\SearchingCategory;
use App\Models\Testimonial;
use App\Models\WhyChooseUs;
use Illuminate\Database\Seeder;

class LandingpageSeeder extends Seeder
{
    public function run(): void
    {
        // ── 1. HEADER ──────────────────────────────────────────────────────
        Header::withTrashed()->forceDelete();
        Header::create([
            'number'   => '0812-8009-7479',
            'email'    => 'info@jayapc.com',
            'day_open' => 'Senin–Sabtu 09.00–18.00 WIB',
            'hot_sale' => [
                ['icon' => 'fa-solid fa-bolt',         'title' => 'Gajian Sale',       'value' => 'Diskon s/d 50%'],
                ['icon' => 'fa-solid fa-truck-fast',   'title' => 'Gratis Ongkir',     'value' => 'Min. Rp 500.000'],
                ['icon' => 'fa-solid fa-shield-halved','title' => 'Garansi Resmi',     'value' => 'Distributor'],
                ['icon' => 'fa-brands fa-whatsapp',    'title' => 'Konsultasi Gratis', 'value' => 'via WhatsApp'],
            ],
            'navbar'   => [
                [
                    'title'    => 'Gaming PC',
                    'link'     => '/shop?cat=gaming',
                    'is_sale'  => false,
                    'sections' => [
                        [
                            'label' => 'Komponen Gaming',
                            'cols'  => 3,
                            'items' => [
                                ['icon' => 'fa-solid fa-microchip',  'title' => 'Graphics Card',    'desc' => 'NVIDIA GeForce & AMD Radeon',  'link' => '/shop?cat=gpu'],
                                ['icon' => 'fa-solid fa-cpu',         'title' => 'Processor',         'desc' => 'AMD Ryzen & Intel Core',       'link' => '/shop?cat=cpu'],
                                ['icon' => 'fa-solid fa-memory',      'title' => 'RAM DDR4 & DDR5',   'desc' => 'G.Skill, Corsair, Kingston',   'link' => '/shop?cat=ram'],
                                ['icon' => 'fa-solid fa-hard-drive',  'title' => 'Storage',            'desc' => 'SSD NVMe & HDD Internal',      'link' => '/shop?cat=storage'],
                                ['icon' => 'fa-solid fa-server',      'title' => 'Motherboard',        'desc' => 'AM5, LGA1700 — LGA1851',       'link' => '/shop?cat=motherboard'],
                                ['icon' => 'fa-solid fa-wind',        'title' => 'CPU Cooler',         'desc' => 'Air & AIO Liquid Cooling',     'link' => '/shop?cat=cooling'],
                            ],
                        ],
                        [
                            'label' => 'Aksesoris Gaming',
                            'cols'  => 3,
                            'items' => [
                                ['icon' => 'fa-solid fa-plug',    'title' => 'Power Supply', 'desc' => '80+ Bronze hingga Platinum', 'link' => '/shop?cat=psu'],
                                ['icon' => 'fa-solid fa-box',     'title' => 'PC Case',      'desc' => 'ATX, mATX, ITX',             'link' => '/shop?cat=case'],
                                ['icon' => 'fa-solid fa-display', 'title' => 'Monitor',      'desc' => '144Hz, 240Hz, 4K Gaming',    'link' => '/shop?cat=monitor'],
                            ],
                        ],
                    ],
                ],
                [
                    'title'    => 'Pre-Built PC',
                    'link'     => '/shop?cat=prebuilt',
                    'is_sale'  => false,
                    'sections' => [
                        [
                            'label' => '',
                            'cols'  => 2,
                            'items' => [
                                ['icon' => 'fa-solid fa-gamepad',  'title' => 'Gaming Point (Rakitan)', 'desc' => 'PC rakitan siap pakai',         'link' => '/shop?cat=gaming-pc'],
                                ['icon' => 'fa-solid fa-computer', 'title' => 'PC Fullset + Monitor',   'desc' => 'Paket lengkap siap kerja',      'link' => '/shop?cat=fullset'],
                                ['icon' => 'fa-solid fa-tv',       'title' => 'All-in-One PC',           'desc' => 'Hemat tempat, performa tinggi', 'link' => '/shop?cat=aio'],
                                ['icon' => 'fa-solid fa-cube',     'title' => 'Mini AIO PC',             'desc' => 'Compact & powerful',            'link' => '/shop?cat=mini-aio'],
                            ],
                        ],
                    ],
                ],
                [
                    'title'    => 'Office & Kerja',
                    'link'     => '/shop?cat=office',
                    'is_sale'  => false,
                    'sections' => [
                        [
                            'label' => '',
                            'cols'  => 2,
                            'items' => [
                                ['icon' => 'fa-solid fa-network-wired', 'title' => 'Networking',        'desc' => 'Router, Switch, Access Point', 'link' => '/shop?cat=networking'],
                                ['icon' => 'fa-solid fa-camera',        'title' => 'CCTV Camera',        'desc' => 'IP Cam, DVR, NVR System',      'link' => '/shop?cat=cctv'],
                                ['icon' => 'fa-solid fa-key',           'title' => 'Software & Lisensi', 'desc' => 'Windows, Office, Antivirus',   'link' => '/shop?cat=software'],
                                ['icon' => 'fa-solid fa-briefcase',     'title' => 'PC Workstation',     'desc' => 'Rendering, CAD, 3D Design',    'link' => '/shop?cat=workstation'],
                            ],
                        ],
                    ],
                ],
                [
                    'title'    => 'Aksesoris',
                    'link'     => '/shop?cat=aksesoris',
                    'is_sale'  => false,
                    'sections' => [
                        [
                            'label' => '',
                            'cols'  => 2,
                            'items' => [
                                ['icon' => 'fa-solid fa-keyboard',       'title' => 'Keyboard',           'desc' => 'Mechanical & Membrane',   'link' => '/shop?cat=keyboard'],
                                ['icon' => 'fa-solid fa-computer-mouse', 'title' => 'Mouse Gaming',        'desc' => 'Wired & Wireless',         'link' => '/shop?cat=mouse'],
                                ['icon' => 'fa-solid fa-headphones',     'title' => 'Headset & Speaker',   'desc' => 'Gaming & Studio Audio',    'link' => '/shop?cat=headset'],
                                ['icon' => 'fa-solid fa-expand',         'title' => 'Mousepad & Desk Mat', 'desc' => 'Small, Medium, XL, XXL',   'link' => '/shop?cat=mousepad'],
                            ],
                        ],
                    ],
                ],
                [
                    'title'    => 'Karir',
                    'link'     => '/careers',
                    'is_sale'  => false,
                    'sections' => [],
                ],
                [
                    'title'    => 'Blog',
                    'link'     => '/blog',
                    'is_sale'  => false,
                    'sections' => [],
                ],
            ],
            'jumbotron' => [
                [
                    'title'        => 'Gajian',
                    'title_accent' => 'Sale 50%',
                    'sub_title'    => 'Promo Eksklusif Jaya PC',
                    'label_icon'   => 'fa-solid fa-bolt',
                    'description'  => 'Komponen pilihan dengan diskon besar. GPU, CPU, RAM, SSD, dan pre-built PC — stok terbatas!',
                    'image'        => null,
                    'button'       => ['text' => 'Belanja Sekarang', 'link' => '/shop?filter=sale', 'icon' => 'fa-solid fa-bag-shopping'],
                    'button2'      => ['text' => 'Rakit PC', 'link' => '/pc-builder', 'icon' => '', 'is_wa' => false],
                ],
                [
                    'title'        => 'Rakit PC',
                    'title_accent' => 'Impianmu',
                    'sub_title'    => 'PC Configurator',
                    'label_icon'   => 'fa-solid fa-screwdriver-wrench',
                    'description'  => 'Pilih budget dan kebutuhan, kami carikan rekomendasi komponen terbaik dengan harga kompetitif.',
                    'image'        => null,
                    'button'       => ['text' => 'Mulai Konfigurasi', 'link' => '/pc-builder', 'icon' => 'fa-solid fa-screwdriver-wrench'],
                    'button2'      => ['text' => 'Tanya via WA', 'link' => 'https://wa.me/6281280097479', 'icon' => 'fa-brands fa-whatsapp', 'is_wa' => true],
                ],
                [
                    'title'        => 'Produktivitas',
                    'title_accent' => 'Tanpa Batas',
                    'sub_title'    => 'PC Office & Workstation',
                    'label_icon'   => 'fa-solid fa-briefcase',
                    'description'  => 'PC office dan workstation profesional untuk kerja, rendering, dan desain. Garansi resmi, rakit gratis.',
                    'image'        => null,
                    'button'       => ['text' => 'Lihat Koleksi', 'link' => '/shop?cat=workstation', 'icon' => 'fa-solid fa-desktop'],
                    'button2'      => ['text' => '', 'link' => '', 'icon' => '', 'is_wa' => false],
                ],
            ],
            'stats'     => [
                ['label' => 'Pelanggan Puas',    'value' => '5.000+'],
                ['label' => 'Produk Tersedia',   'value' => '500+'],
                ['label' => 'Rating Toko',       'value' => '4.9'],
                ['label' => 'Resmi Distributor', 'value' => '✓ Garansi'],
            ],
            'footer' => [
                ['title' => 'Garansi Resmi',    'sub_title' => 'Distributor terpercaya',   'icon' => 'fa-solid fa-shield-halved'],
                ['title' => 'Pengiriman Cepat', 'sub_title' => 'Same-day Jakarta',          'icon' => 'fa-solid fa-truck-fast'],
                ['title' => 'Konsultasi Gratis', 'sub_title' => 'Expert via WhatsApp',      'icon' => 'fa-brands fa-whatsapp'],
                ['title' => 'Cicilan 0%',        'sub_title' => 'Via kartu kredit',         'icon' => 'fa-solid fa-credit-card'],
            ],
        ]);

        // ── 2. GAMING PC CONFIGURATOR ─────────────────────────────────────
        GamingPc::updateOrCreate(['id' => 1], [
            'hero_title'         => 'Rakit PC Impianmu',
            'hero_description'   => 'Pilih budget dan kebutuhan, kami carikan rekomendasi komponen terbaik.',
            'configurator_title' => 'PC CONFIGURATOR',
            'budgets'            => [
                ['id' => '3-5jt',  'label' => 'Rp 3–5 Juta'],
                ['id' => '5-10jt', 'label' => 'Rp 5–10 Juta'],
                ['id' => '10-20jt','label' => 'Rp 10–20 Juta'],
                ['id' => '20jt+',  'label' => 'Rp 20 Juta+'],
            ],
            'usages'             => [
                ['id' => 'gaming',      'icon' => 'fa-solid fa-gamepad',   'label' => 'Gaming'],
                ['id' => 'kreator',     'icon' => 'fa-solid fa-palette',   'label' => 'Kreator'],
                ['id' => 'office',      'icon' => 'fa-solid fa-briefcase', 'label' => 'Office'],
                ['id' => 'workstation', 'icon' => 'fa-solid fa-server',    'label' => 'Workstation'],
            ],
            'background_image'   => null,
            'pc_image'           => null,
        ]);

        // ── 3. SEARCHING CATEGORY ─────────────────────────────────────────
        SearchingCategory::updateOrCreate(['id' => 1], [
            'subtitle'    => 'Jelajahi Produk',
            'title'       => 'Kategori Utama',
            'button_text' => 'Semua Produk',
            'button_link' => '/shop',
            'is_active'   => true,
            'max_display' => 16,
        ]);

        // ── 4. FEATURED SECTION ───────────────────────────────────────────
        // Ambil category_id langsung dari produk featured agar tab filter match
        $tabCategories = Product::where('is_featured', true)
            ->whereNotNull('category_id')
            ->pluck('category_id')
            ->unique()
            ->values()
            ->toArray();

        FeaturedSection::updateOrCreate(['id' => 1], [
            'subtitle'     => 'Pilihan Editor',
            'title'        => 'Produk Unggulan',
            'button_text'  => 'Lihat Semua Produk',
            'button_link'  => '/shop',
            'category_ids' => $tabCategories,
            'max_display'  => 8,
            'is_active'    => true,
        ]);

        // ── 5. WHY CHOOSE US ──────────────────────────────────────────────
        WhyChooseUs::updateOrCreate(['id' => 1], [
            'subtitle'    => 'Keunggulan Kami',
            'title'       => 'Mengapa Jaya PC?',
            'description' => 'Lebih dari 5 tahun melayani pelanggan gaming dan profesional di seluruh Indonesia.',
            'image'       => null,
            'features'    => [
                [
                    'icon'        => 'fa-solid fa-shield-halved',
                    'title'       => 'Garansi Resmi Distributor',
                    'description' => 'Semua produk dari distributor resmi. Garansi original yang bisa diklaim langsung ke service center.',
                ],
                [
                    'icon'        => 'fa-solid fa-truck-fast',
                    'title'       => 'Pengiriman Same-Day',
                    'description' => 'Order sebelum jam 14.00 WIB, produkmu tiba hari itu juga. Area Jakarta dan sekitarnya.',
                ],
                [
                    'icon'        => 'fa-solid fa-headset',
                    'title'       => 'Konsultasi Ahli Gratis',
                    'description' => 'Tim teknisi berpengalaman siap bantu pilih komponen yang tepat via WhatsApp.',
                ],
                [
                    'icon'        => 'fa-solid fa-credit-card',
                    'title'       => 'Cicilan 0% Mudah',
                    'description' => 'Rakit PC impian bayar lunak. Cicilan 0% hingga 24 bulan via kartu kredit dari bank terpilih.',
                ],
                [
                    'icon'        => 'fa-solid fa-certificate',
                    'title'       => 'Produk Original 100%',
                    'description' => 'Hanya menjual produk original bukan KW. Setiap produk dilengkapi kartu garansi resmi.',
                ],
                [
                    'icon'        => 'fa-solid fa-screwdriver-wrench',
                    'title'       => 'Rakit PC Gratis',
                    'description' => 'Beli komponen di Jaya PC, kami rakit gratis. Teknisi terlatih merakit dengan standar profesional.',
                ],
                [
                    'icon'        => 'fa-solid fa-users',
                    'title'       => '5.000+ Pelanggan Puas',
                    'description' => 'Rating 4.9 bintang dari ribuan pelanggan yang telah mempercayakan kebutuhan PC mereka ke Jaya PC.',
                ],
                [
                    'icon'        => 'fa-solid fa-rotate',
                    'title'       => 'Stok Update Harian',
                    'description' => 'Stok diperbarui setiap hari. Produk terbaru selalu tersedia di Jaya PC.',
                ],
            ],
            'consultation_title'       => 'Konsultasi Gratis via WhatsApp',
            'consultation_description' => 'Tim expert siap bantu — respon cepat',
            'consultation_button_text' => 'Chat Sekarang',
            'consultation_button_link' => 'https://wa.me/6281280097479',
        ]);

        // ── 6. TESTIMONIAL ────────────────────────────────────────────────
        Testimonial::updateOrCreate(['id' => 1], [
            'subtitle'          => 'Kata Pelanggan Kami',
            'title'             => 'Review Nyata',
            'rating_score'      => '4.9',
            'rating_count_text' => 'dari 500+ ulasan',
            'list'              => [
                [
                    'stars'    => 5,
                    'content'  => 'Beli RTX 4070 Ti Super di Jaya PC. Harganya paling kompetitif, produk 100% original, dan dikirim same-day ke Jakarta Selatan. Sudah 3x beli di sini dan selalu memuaskan!',
                    'name'     => 'Andi Surya',
                    'role'     => 'Jakarta Selatan',
                    'initials' => 'AS',
                    'color'    => '',
                ],
                [
                    'stars'    => 5,
                    'content'  => 'Konsultasi dulu via WhatsApp sebelum beli. CS-nya sabar banget njelasin perbedaan tiap CPU. Akhirnya ambil Ryzen 7 7800X3D dan hasilnya luar biasa untuk gaming!',
                    'name'     => 'Budi Raharjo',
                    'role'     => 'Depok, Jawa Barat',
                    'initials' => 'BR',
                    'color'    => '',
                ],
                [
                    'stars'    => 5,
                    'content'  => 'Beli PC AIO untuk kantor — proses cepat, tim rakit profesional, garansi resmi. PC sampai dalam kondisi perfect. Sudah order 5 unit dan pasti balik lagi!',
                    'name'     => 'Cindy Maharani',
                    'role'     => 'Tangerang Selatan',
                    'initials' => 'CM',
                    'color'    => '',
                ],
                [
                    'stars'    => 5,
                    'content'  => 'Ikut Gajian Sale dan dapat RTX 3080 dengan harga sangat terjangkau. Produk original, packaging aman, garansi resmi. Jaya PC memang juara untuk urusan promo gaming!',
                    'name'     => 'Doni Pratama',
                    'role'     => 'Bekasi, Jawa Barat',
                    'initials' => 'DP',
                    'color'    => '',
                ],
                [
                    'stars'    => 5,
                    'content'  => 'Gaming Point rakitan Jaya PC sudah saya pakai 8 bulan tanpa masalah. Pilihan komponen tepat, kabel management rapi, performa stabil. Worth every rupiah!',
                    'name'     => 'Eka Wijaya',
                    'role'     => 'Jakarta Barat',
                    'initials' => 'EW',
                    'color'    => '',
                ],
                [
                    'stars'    => 5,
                    'content'  => 'Mau upgrade CPU tapi bingung antara AMD atau Intel. Tanya CS Jaya PC, langsung dikasih perbandingan detail dan rekomendasi sesuai budget. Service-nya top!',
                    'name'     => 'Fajar Nugroho',
                    'role'     => 'Bogor, Jawa Barat',
                    'initials' => 'FN',
                    'color'    => '',
                ],
            ],
            'stats' => [
                ['label' => 'Pelanggan Puas', 'value' => '5.000+'],
                ['label' => 'Produk Tersedia', 'value' => '500+'],
                ['label' => 'Rating Toko',    'value' => '4.9'],
            ],
        ]);

        // ── 7. FOOTER ─────────────────────────────────────────────────────
        $brandIds = \App\Models\Brand::where('is_active', true)
            ->limit(12)
            ->pluck('id')
            ->toArray();

        Footer::updateOrCreate(['id' => 1], [
            'logo'          => null,
            'description'   => 'Toko PC gaming dan office terpercaya di Jakarta. Komponen original, garansi resmi, harga terbaik sejak 2020.',
            'social_links'  => [
                ['icon' => 'whatsapp',  'link' => 'https://wa.me/6281280097479'],
                ['icon' => 'instagram', 'link' => 'https://instagram.com/jayapc'],
                ['icon' => 'youtube',   'link' => 'https://youtube.com/@jayapc'],
                ['icon' => 'tiktok',    'link' => 'https://tiktok.com/@jayapc'],
                ['icon' => 'facebook',  'link' => 'https://facebook.com/jayapc'],
            ],
            'phone'         => '0812-8009-7479',
            'email'         => 'info@jayapc.com',
            'opening_hours' => 'Senin–Sabtu 09.00–18.00 WIB',
            'address'       => 'Jakarta, Indonesia',
            'menu_columns'  => [
                [
                    'title' => 'Komponen PC',
                    'links' => [
                        ['label' => 'Graphics Card',     'url' => '/shop?cat=gpu',         'is_highlighted' => false],
                        ['label' => 'Processor (CPU)',   'url' => '/shop?cat=cpu',         'is_highlighted' => false],
                        ['label' => 'RAM DDR4 & DDR5',   'url' => '/shop?cat=ram',         'is_highlighted' => false],
                        ['label' => 'SSD & HDD',         'url' => '/shop?cat=storage',     'is_highlighted' => false],
                        ['label' => 'Motherboard',       'url' => '/shop?cat=motherboard', 'is_highlighted' => false],
                        ['label' => 'Power Supply',      'url' => '/shop?cat=psu',         'is_highlighted' => false],
                        ['label' => 'PC Case',           'url' => '/shop?cat=case',        'is_highlighted' => false],
                        ['label' => 'CPU Cooler',        'url' => '/shop?cat=cooling',     'is_highlighted' => false],
                    ],
                ],
                [
                    'title' => 'Pre-Built & Office',
                    'links' => [
                        ['label' => 'Gaming Point (Rakitan)', 'url' => '/shop?cat=gaming-pc',  'is_highlighted' => false],
                        ['label' => 'PC Fullset + Monitor',   'url' => '/shop?cat=fullset',    'is_highlighted' => false],
                        ['label' => 'All-in-One PC',          'url' => '/shop?cat=aio',        'is_highlighted' => false],
                        ['label' => 'Mini AIO PC',            'url' => '/shop?cat=mini-aio',   'is_highlighted' => false],
                        ['label' => 'Networking',             'url' => '/shop?cat=networking', 'is_highlighted' => false],
                        ['label' => 'CCTV Camera',            'url' => '/shop?cat=cctv',       'is_highlighted' => false],
                        ['label' => 'Software & Lisensi',     'url' => '/shop?cat=software',   'is_highlighted' => false],
                    ],
                ],
                [
                    'title' => 'Layanan & Info',
                    'links' => [
                        ['label' => 'Help & Support',   'url' => '/contact',      'is_highlighted' => false],
                        ['label' => 'Lacak Pesanan',    'url' => '/track-order',  'is_highlighted' => false],
                        ['label' => 'Info Garansi',     'url' => '/kebijakan/kebijakan-garansi', 'is_highlighted' => false],
                        ['label' => 'Kebijakan Retur',  'url' => '/kebijakan/kebijakan-retur',   'is_highlighted' => false],
                        ['label' => 'Kontak Kami',      'url' => '/contact',      'is_highlighted' => false],
                        ['label' => 'Tentang Jaya PC',  'url' => '#',             'is_highlighted' => false],
                        ['label' => 'Blog & Tips',      'url' => '/blog',         'is_highlighted' => false],
                    ],
                ],
            ],
            'brand_ids'    => $brandIds,
            'copyright'    => '&copy; 2025 Jaya PC. Semua hak dilindungi. Jakarta, Indonesia.',
            'policy_links' => [
                ['label' => 'Kebijakan Privasi',  'url' => '/kebijakan/kebijakan-privasi'],
                ['label' => 'Syarat & Ketentuan', 'url' => '/kebijakan/syarat-ketentuan'],
            ],
        ]);
    }
}
