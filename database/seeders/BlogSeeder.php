<?php

namespace Database\Seeders;

use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\BlogTag;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class BlogSeeder extends Seeder
{
    public function run(): void
    {
        $author = User::role('superadmin')->first() ?? User::first();

        // ── Categories ────────────────────────────────────────────────
        $categories = collect([
            ['name' => 'Gaming',           'description' => 'Ulasan, tips, dan rekomendasi untuk PC gaming.'],
            ['name' => 'Hardware Review',  'description' => 'Review mendalam komponen PC terbaru.'],
            ['name' => 'Tips & Tutorial',  'description' => 'Panduan merakit, setting, dan optimasi PC.'],
            ['name' => 'Berita Teknologi', 'description' => 'Berita terbaru seputar dunia teknologi dan hardware.'],
        ])->map(fn ($cat, $i) => BlogCategory::firstOrCreate(
            ['slug' => Str::slug($cat['name'])],
            [...$cat, 'order' => $i + 1]
        ));

        // ── Tags ──────────────────────────────────────────────────────
        $tags = collect([
            'PC Gaming', 'GPU', 'CPU', 'RAM', 'SSD', 'Budget Build',
            'High-End', 'Overclocking', 'Peripheral', 'Cooling',
        ])->map(fn ($name, $i) => BlogTag::firstOrCreate(
            ['slug' => Str::slug($name)],
            ['name' => $name, 'order' => $i + 1]
        ));

        // ── Posts ─────────────────────────────────────────────────────
        $posts = [
            [
                'title'       => 'Panduan Lengkap Merakit PC Gaming Budget 2025',
                'excerpt'     => 'Ingin main game AAA tanpa menguras kantong? Kami merangkum komponen terbaik untuk PC gaming budget Rp 5–8 juta yang tetap bertenaga.',
                'content'     => $this->contentBudgetBuild(),
                'status'      => 'published',
                'is_featured' => true,
                'categories'  => ['Gaming', 'Tips & Tutorial'],
                'tags'        => ['PC Gaming', 'Budget Build', 'CPU', 'GPU'],
                'published_at' => now()->subDays(5),
            ],
            [
                'title'       => 'Review NVIDIA GeForce RTX 5080: Raja Baru Kelas Enthusiast',
                'excerpt'     => 'RTX 5080 hadir dengan arsitektur Blackwell dan VRAM 24 GB. Apakah layak untuk gamer Indonesia? Simak ulasan lengkapnya.',
                'content'     => $this->contentGpuReview(),
                'status'      => 'published',
                'is_featured' => true,
                'categories'  => ['Hardware Review', 'Gaming'],
                'tags'        => ['GPU', 'High-End', 'PC Gaming'],
                'published_at' => now()->subDays(10),
            ],
            [
                'title'       => 'Tips Overclocking RAM DDR5 untuk Performa Maksimal',
                'excerpt'     => 'Overclocking RAM DDR5 bisa meningkatkan performa gaming dan rendering secara signifikan. Berikut langkah aman yang bisa kamu ikuti.',
                'content'     => $this->contentRamOC(),
                'status'      => 'published',
                'is_featured' => false,
                'categories'  => ['Tips & Tutorial'],
                'tags'        => ['RAM', 'Overclocking'],
                'published_at' => now()->subDays(18),
            ],
            [
                'title'       => 'SSD vs HDD di 2025: Masih Relevan Pakai HDD?',
                'excerpt'     => 'Dengan harga SSD yang makin terjangkau, apakah HDD masih memiliki tempat di build PC modern? Kami membahasnya secara objektif.',
                'content'     => $this->contentSsdVsHdd(),
                'status'      => 'published',
                'is_featured' => false,
                'categories'  => ['Hardware Review', 'Tips & Tutorial'],
                'tags'        => ['SSD'],
                'published_at' => now()->subDays(25),
            ],
            [
                'title'       => '5 Cooler CPU Terbaik untuk Prosesor High-End 2025',
                'excerpt'     => 'Memakai prosesor Ryzen 9 atau Core i9? Pastikan pendinginannya sepadan. Kami merekomendasikan 5 cooler terbaik di kelasnya.',
                'content'     => $this->contentCoolerRec(),
                'status'      => 'published',
                'is_featured' => false,
                'categories'  => ['Hardware Review'],
                'tags'        => ['Cooling', 'High-End', 'CPU'],
                'published_at' => now()->subDays(35),
            ],
            [
                'title'       => 'Rekomendasi Peripheral Gaming Murah Berkualitas 2025',
                'excerpt'     => 'Mouse, keyboard, dan headset gaming tidak harus mahal. Kami pilihkan yang terbaik di bawah Rp 500 ribu per item.',
                'content'     => $this->contentPeripheral(),
                'status'      => 'published',
                'is_featured' => false,
                'categories'  => ['Gaming'],
                'tags'        => ['Peripheral', 'Budget Build', 'PC Gaming'],
                'published_at' => now()->subDays(42),
            ],
        ];

        $tagMap      = $tags->keyBy('name');
        $categoryMap = $categories->keyBy('name');

        foreach ($posts as $data) {
            $postCategories = array_map(fn ($n) => $categoryMap->get($n)?->id, $data['categories']);
            $postTags       = array_map(fn ($n) => $tagMap->get($n)?->id, $data['tags']);

            $slug = Str::slug($data['title']);
            $post = BlogPost::firstOrCreate(['slug' => $slug], [
                'user_id'          => $author->id,
                'title'            => $data['title'],
                'slug'             => $slug,
                'excerpt'          => $data['excerpt'],
                'content'          => $data['content'],
                'status'           => $data['status'],
                'is_featured'      => $data['is_featured'],
                'published_at'     => $data['published_at'],
                'meta_title'       => $data['title'] . ' — Jaya PC',
                'meta_description' => $data['excerpt'],
            ]);

            $post->categories()->sync(array_filter($postCategories));
            $post->tags()->sync(array_filter($postTags));
        }

        $this->command->info('BlogSeeder: ' . count($posts) . ' posts, ' . $categories->count() . ' categories, ' . $tags->count() . ' tags seeded.');
    }

    private function contentBudgetBuild(): string
    {
        return <<<HTML
<h2>Kenapa PC Gaming Budget Masih Relevan?</h2>
<p>Di tengah melonjaknya harga GPU flagship, membangun PC gaming dengan budget terbatas justru makin menantang dan seru. Dengan pilihan yang tepat, kamu bisa mendapatkan performa yang memuaskan untuk game-game populer seperti Valorant, CS2, hingga GTA V tanpa perlu merogoh kocek lebih dari Rp 8 juta.</p>
<h2>Rekomendasi Komponen</h2>
<h3>Prosesor: AMD Ryzen 5 7600</h3>
<p>Prosesor 6-core 12-thread ini adalah pilihan terbaik di kelasnya. Dengan TDP 65W dan performa single-core yang sangat baik, Ryzen 5 7600 mampu menjalankan game modern tanpa hambatan. Harga sekitar <strong>Rp 1,8 juta</strong>.</p>
<h3>GPU: RX 7600 XT / RTX 4060</h3>
<p>Kedua GPU ini bersaing ketat di segmen budget. RX 7600 XT unggul di rasterization sementara RTX 4060 punya DLSS 3 yang sangat berguna untuk game yang mendukungnya. Budget: <strong>Rp 2,5–3 juta</strong>.</p>
<h3>RAM: 16 GB DDR5 5600 MHz</h3>
<p>RAM minimal untuk gaming modern adalah 16 GB. Pilih dual-channel (2×8 GB) untuk performa terbaik. Kit DDR5 sudah relatif terjangkau di kisaran <strong>Rp 400–600 ribu</strong>.</p>
<h3>Storage: SSD NVMe 1 TB</h3>
<p>Jangan pernah kompromi di storage. SSD NVMe Gen 4 memberikan loading time yang jauh lebih cepat dibanding HDD. Brand seperti Samsung 980, WD Black SN770, atau Crucial P3 Plus tersedia di kisaran <strong>Rp 600–900 ribu</strong>.</p>
<h2>Estimasi Total Build</h2>
<blockquote>CPU + GPU + RAM + SSD + Mobo B650 + PSU 650W + Case = sekitar Rp 6,5–8 juta.</blockquote>
<h2>Kesimpulan</h2>
<p>PC gaming budget di 2025 bukan berarti lemah. Dengan pemilihan komponen yang cermat, kamu bisa mendapatkan machine yang mampu gaming 1080p di 60+ fps untuk mayoritas game. Jangan lupa pertimbangkan upgrade path juga!</p>
HTML;
    }

    private function contentGpuReview(): string
    {
        return <<<HTML
<h2>Pengantar: Era Baru GPU Enthusiast</h2>
<p>NVIDIA meluncurkan GeForce RTX 5080 sebagai kartu grafis kelas enthusiast terbaru dengan arsitektur Blackwell. Dengan VRAM 24 GB GDDR7 dan peningkatan signifikan di DLSS 4, kartu ini membidik gamer dan kreator konten kelas atas.</p>
<h2>Spesifikasi Utama</h2>
<ul><li><strong>Arsitektur:</strong> Blackwell (GB203)</li><li><strong>VRAM:</strong> 24 GB GDDR7</li><li><strong>TDP:</strong> 360W</li><li><strong>Interface:</strong> PCIe 5.0 x16</li><li><strong>Harga Referensi:</strong> $999 / sekitar Rp 16 juta</li></ul>
<h2>Hasil Benchmark</h2>
<h3>Gaming 4K (Cyberpunk 2077 Pathtracing Ultra)</h3>
<p>Di sini RTX 5080 benar-benar bersinar. Dengan DLSS 4 Quality mode diaktifkan, kami mencatat rata-rata <strong>87 fps</strong> — sebuah lompatan 40% dibanding RTX 4080 generasi sebelumnya.</p>
<h3>Gaming 1440p (Valorant, CS2, Marvel Rivals)</h3>
<p>Untuk game-game esports, RTX 5080 jelas overkill. Namun angka frame rate di atas 400+ fps di Valorant dan 300+ fps di CS2 membuktikan GPU ini juga sangat cocok untuk high-refresh rate monitor.</p>
<h2>Temperatur &amp; Konsumsi Daya</h2>
<p>Dalam pengujian kami menggunakan cooler tiga kipas bawaan (FE version), suhu GPU berada di kisaran 72–76°C saat full load. Konsumsi daya memang tinggi di 360W, jadi pastikan PSU kamu minimal 850W.</p>
<blockquote>Verdict: RTX 5080 adalah GPU paling efisien di kelasnya untuk 4K gaming dengan ray tracing. Harganya memang premium, tapi performa per watt yang ditawarkan benar-benar impressive.</blockquote>
<h2>Kesimpulan</h2>
<p>Jika budget bukan masalah dan kamu menginginkan pengalaman gaming 4K terbaik tanpa harus mengeluarkan uang untuk RTX 5090, RTX 5080 adalah pilihan ideal. Tersedia di toko kami — <strong>segera cek stok!</strong></p>
HTML;
    }

    private function contentRamOC(): string
    {
        return <<<HTML
<h2>Mengapa Overclocking RAM Penting?</h2>
<p>RAM DDR5 secara default sering berjalan di kecepatan lebih rendah dari potensi sebenarnya (4800 MHz), padahal kit yang sama mampu mencapai 6000–7200 MHz dengan setting yang tepat. Overclocking RAM bisa meningkatkan performa gaming 5–15% di beberapa title, terutama yang CPU-bound.</p>
<h2>Langkah-Langkah Overclocking RAM DDR5</h2>
<h3>1. Aktifkan XMP/EXPO di BIOS</h3>
<p>Ini adalah cara termudah dan teraman. Masuk BIOS, cari menu Memory atau OC, lalu aktifkan <strong>Intel XMP 3.0</strong> (untuk platform Intel) atau <strong>AMD EXPO</strong> (untuk Ryzen). Ini langsung membawa RAM ke kecepatan yang sudah divalidasi oleh produsen.</p>
<h3>2. Manual Timing Tuning</h3>
<p>Setelah XMP/EXPO aktif, kamu bisa memperketat timing secara manual:</p>
<ul><li>Coba turunkan CAS Latency (CL) 1–2 step</li><li>Perhatikan tRCD dan tRP — nilai lebih rendah = lebih baik</li><li>Selalu jalankan stress test (MemTest86 atau HCI Memtest) setelah setiap perubahan</li></ul>
<h3>3. Voltase</h3>
<p>DDR5 beroperasi di 1.1V default. Untuk OC, batas aman adalah <strong>1.35–1.4V</strong>. Lebih dari itu bisa memperpendek umur modul.</p>
<h2>Tools yang Diperlukan</h2>
<ul><li><strong>CPU-Z</strong> — memantau kecepatan dan timing RAM secara real-time</li><li><strong>MemTest86</strong> — stress test memori untuk deteksi error</li><li><strong>AIDA64</strong> — benchmark bandwidth dan latency RAM</li></ul>
<blockquote>Tips: Jika sistem tidak stabil setelah OC, tekan tombol CLR_CMOS di motherboard atau cabut baterai CMOS untuk reset BIOS ke default.</blockquote>
<h2>Hasil yang Bisa Diharapkan</h2>
<p>Dari pengujian kami dengan Corsair Dominator Titanium DDR5-6000 CL30, setelah manual tune ke CL28 kami mendapat peningkatan ~8% di game Cyberpunk 2077 dan ~12% di benchmark Blender CPU render.</p>
HTML;
    }

    private function contentSsdVsHdd(): string
    {
        return <<<HTML
<h2>Sejarah Singkat: Dari HDD ke NVMe</h2>
<p>Hard Disk Drive (HDD) telah menjadi pilihan utama storage selama puluhan tahun karena kapasitas besar dengan harga murah. Namun sejak SSD NVMe hadir dan harganya terus turun, pertanyaan besar muncul: <em>apakah HDD masih relevan di 2025?</em></p>
<h2>Perbandingan Kecepatan</h2>
<ul><li><strong>HDD 7200 RPM:</strong> ~150 MB/s sequential read</li><li><strong>SSD SATA:</strong> ~500–550 MB/s sequential read</li><li><strong>SSD NVMe Gen 3:</strong> ~3.000–3.500 MB/s sequential read</li><li><strong>SSD NVMe Gen 4:</strong> ~7.000–7.400 MB/s sequential read</li></ul>
<p>Perbedaannya drastis — terutama untuk loading game, boot OS, dan transfer file besar. NVMe Gen 4 bisa mencapai hampir <strong>50x lebih cepat</strong> dari HDD biasa.</p>
<h2>Kapasitas &amp; Harga per GB</h2>
<p>Di sinilah HDD masih unggul. HDD 4 TB bisa ditemukan di kisaran Rp 700–900 ribu, sementara SSD NVMe 4 TB masih di atas Rp 2 juta. Untuk kebutuhan storage arsip seperti koleksi film, backup data, atau foto, HDD masih masuk akal secara ekonomis.</p>
<h2>Kapan Pakai HDD, Kapan Pakai SSD?</h2>
<h3>Gunakan SSD untuk:</h3>
<ul><li>Drive OS dan aplikasi utama</li><li>Game yang ingin kamu mainkan aktif</li><li>Project editing video/foto yang sedang aktif dikerjakan</li></ul>
<h3>Gunakan HDD untuk:</h3>
<ul><li>Arsip data jangka panjang</li><li>NAS/backup</li><li>Library game yang jarang dimainkan</li></ul>
<blockquote>Rekomendasi terbaik 2025: Kombinasi SSD NVMe 1–2 TB sebagai drive utama + HDD 2–4 TB sebagai storage sekunder.</blockquote>
<h2>Kesimpulan</h2>
<p>HDD belum mati, tapi perannya sudah bergeser. Untuk build PC modern, SSD NVMe adalah wajib untuk drive primer. HDD boleh hadir sebagai pelengkap jika kamu butuh kapasitas besar dengan budget terbatas.</p>
HTML;
    }

    private function contentCoolerRec(): string
    {
        return <<<HTML
<h2>Mengapa Cooler yang Tepat Sangat Penting?</h2>
<p>Prosesor high-end modern seperti AMD Ryzen 9 9950X atau Intel Core i9-14900K menghasilkan panas yang signifikan, terutama saat overclocking. Cooler bawaan (stock) sama sekali tidak cukup — kamu butuh aftermarket cooler yang serius.</p>
<h2>5 Cooler CPU Terbaik 2025</h2>
<h3>1. Noctua NH-D15 G2 — Rp 1,4 juta</h3>
<p>Raja pendinginan air tanpa pompa. NH-D15 G2 hadir dengan desain dual tower yang direvisi dan dua kipas NF-A15 Gen 2 yang sangat senyap. Mampu menangani TDP hingga 350W tanpa keringat.</p>
<h3>2. be quiet! Dark Rock Elite — Rp 1,2 juta</h3>
<p>Pesaing serius Noctua dengan estetika yang lebih menarik (all-black). Tujuh heatpipe dan dua kipas Silent Wings Pro 4 membuatnya sangat efisien dan senyap.</p>
<h3>3. Thermalright Phantom Spirit 120 SE — Rp 450 ribu</h3>
<p>Value king di segmen mid-range. Untuk harga yang sangat terjangkau, cooler ini mampu mendinginkan Ryzen 7 9700X dengan baik. Pilihan terbaik untuk budget build yang tidak ingin kompromi di thermal.</p>
<h3>4. Arctic Liquid Freezer III 360 — Rp 1,1 juta</h3>
<p>Jika kamu lebih suka AIO (All-in-One) liquid cooler, Liquid Freezer III 360 adalah pilihan terbaik di kelasnya. Radiator 360mm dengan tiga kipas P12 Max memberikan performa termal luar biasa.</p>
<h3>5. DeepCool AK620 Digital — Rp 750 ribu</h3>
<p>Twin tower dengan display mini OLED yang menampilkan suhu CPU secara real-time. Performa setara NH-D15 lama namun dengan fitur modern dan harga lebih terjangkau.</p>
<h2>Tips Memilih Cooler</h2>
<ul><li>Periksa kompatibilitas socket (AM5, LGA1700, dll.)</li><li>Perhatikan tinggi cooler vs clearance case kamu</li><li>Untuk tower cooler dual fan, cek clearance RAM jika menggunakan RAM dengan heatspreader tinggi</li><li>Selalu ganti thermal paste bawaan dengan Thermal Grizzly Kryonaut atau MX-6 untuk hasil terbaik</li></ul>
<blockquote>Investasi di cooler yang baik adalah investasi umur panjang prosesor kamu. Jangan pelit di sini!</blockquote>
HTML;
    }

    private function contentPeripheral(): string
    {
        return <<<HTML
<h2>Peripheral Gaming Tidak Harus Mahal</h2>
<p>Banyak gamer berpikir bahwa performa gaming bergantung pada perangkat mahal. Kenyataannya, peripheral di bawah Rp 500 ribu sekarang sudah sangat capable untuk gaming kompetitif. Berikut rekomendasi terbaik kami.</p>
<h2>Mouse Gaming</h2>
<h3>Logitech G203 — Rp 250 ribu</h3>
<p>Mouse terlaris untuk pemula dan gamer kasual. Sensor HERO 8K dengan akurasi tinggi, desain yang nyaman, dan bobot ringan ~85g. Cocok untuk gaming FPS maupun MOBA.</p>
<h3>Razer DeathAdder Essential — Rp 320 ribu</h3>
<p>Desain ergonomis ikonik dengan sensor optik 6400 DPI. Sangat direkomendasikan untuk gamer dengan grip style palm atau claw.</p>
<h2>Keyboard Gaming</h2>
<h3>Rexus Legionare MX5 TKL — Rp 350 ribu</h3>
<p>Keyboard mechanical TKL (tenkeyless) dengan switch blue/red/brown yang bisa dipilih. Build quality solid untuk harga ini, dan desainnya bersih tanpa distraksi.</p>
<h3>Royal Kludge RK61 — Rp 400 ribu</h3>
<p>Keyboard 60% wireless dengan koneksi tri-mode (Bluetooth 5.0, 2.4 GHz, USB-C). Sangat compact dan portabel, cocok untuk setup minimalis.</p>
<h2>Headset Gaming</h2>
<h3>HyperX Cloud Stinger 2 — Rp 450 ribu</h3>
<p>Headset dengan driver 50mm, suara yang cukup luas untuk gaming, dan mic yang bisa dilipat untuk mute otomatis. Nyaman dipakai berjam-jam dengan earcup yang lembut.</p>
<h2>Mouse Pad</h2>
<p>Jangan lupa mousepad! SteelSeries QcK M atau Logitech G240 tersedia di kisaran <strong>Rp 100–200 ribu</strong> dan memberikan permukaan yang konsisten untuk sensor mouse kamu.</p>
<blockquote>Pro tip: Investasikan lebih ke mouse yang bagus daripada keyboard atau headset. Presisi mouse jauh lebih mempengaruhi performa gaming, terutama di FPS.</blockquote>
<h2>Total Budget Peripheral Lengkap</h2>
<ul><li>Mouse + Keyboard + Headset + Mousepad ≈ <strong>Rp 1,1–1,5 juta</strong></li></ul>
<p>Dengan budget segitu, kamu sudah punya setup gaming yang solid dan siap tempur!</p>
HTML;
    }
}
