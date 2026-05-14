<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import LandingLayout from '@/layouts/LandingLayout.vue'

const shareWA = () => {
    const url = window.location.href
    window.open('https://wa.me/?text=' + encodeURIComponent(document.title + ' - ' + url), '_blank', 'noopener')
}

const copyLink = () => {
    navigator.clipboard.writeText(window.location.href)
}

const relatedPosts = [
    { id: 'rtx4070-review', cat: 'review-gpu', catLabel: 'Review GPU', img: 'https://images.unsplash.com/photo-1591488320449-011701bb6704?w=600&q=80&auto=format&fit=crop', title: 'RTX 4070 Super Review: GPU Terbaik di Kelas Menengah untuk 1440p Gaming', excerpt: 'RTX 4070 Super menawarkan performa mendekati RTX 4080 dengan harga yang jauh lebih terjangkau.', date: '18 Mar 2025', readTime: '9 mnt' },
    { id: 'dlss3-fsr3-compare', cat: 'review-gpu', catLabel: 'Review GPU', img: 'https://images.unsplash.com/photo-1592859617783-f75dab9ba6fa?w=600&q=80&auto=format&fit=crop', title: 'DLSS 3 vs FSR 3: Perbandingan Lengkap Teknologi Upscaling GPU 2025', excerpt: 'NVIDIA DLSS 3 Frame Generation vs AMD FSR 3 — mana yang lebih baik?', date: '3 Mar 2025', readTime: '11 mnt' },
    { id: 'ryzen9-vs-i9', cat: 'panduan-beli', catLabel: 'Panduan Beli', img: 'https://images.unsplash.com/photo-1555617981-dac3880eac6e?w=600&q=80&auto=format&fit=crop', title: 'Ryzen 9 9950X vs Core i9-14900K: Mana yang Lebih Baik untuk Gaming & Editing?', excerpt: 'Perbandingan lengkap dua flagship CPU terbaik 2024/2025 untuk semua workload.', date: '8 Apr 2025', readTime: '12 mnt' },
]
</script>

<template>
    <LandingLayout>
        <Head>
            <title>RTX 5090 Review: Monster GPU untuk Gaming 4K &amp; AI Rendering di Indonesia | Blog Jaya PC</title>
        </Head>

        <main id="jp-main-content" class="jp-page-main">

            <!-- Breadcrumb -->
            <div class="jp-breadcrumb-wrap">
                <div class="jp-container">
                    <ol class="jp-breadcrumb-list">
                        <li class="jp-breadcrumb-item"><Link href="/">Home</Link></li>
                        <li class="jp-breadcrumb-item"><Link href="/blog">Blog</Link></li>
                        <li class="jp-breadcrumb-item"><Link href="/blog?cat=review-gpu">Review GPU</Link></li>
                        <li class="jp-breadcrumb-item active" aria-current="page">RTX 5090 Review</li>
                    </ol>
                </div>
            </div>

            <!-- Article Layout -->
            <section class="jp-section jp-section-sm" aria-label="Artikel blog">
                <div class="jp-container">
                    <div class="jp-article-layout">

                        <!-- Article Main -->
                        <article itemscope itemtype="https://schema.org/Article">

                            <!-- Article Header -->
                            <header class="jp-article-header">
                                <Link href="/blog?cat=review-gpu" class="jp-article-cat">
                                    <i class="fa-solid fa-microchip" aria-hidden="true"></i> Review GPU
                                </Link>
                                <h1 class="jp-article-title" itemprop="headline">
                                    RTX 5090 Review: Monster GPU untuk Gaming 4K &amp; AI Rendering di Indonesia
                                </h1>
                                <div class="jp-article-meta">
                                    <span class="jp-article-meta-item">
                                        <i class="fa-solid fa-user-tie" aria-hidden="true"></i> Tim Jaya PC
                                    </span>
                                    <span class="jp-article-meta-item">
                                        <i class="fa-regular fa-calendar" aria-hidden="true"></i>
                                        <time datetime="2025-04-16">16 April 2025</time>
                                    </span>
                                    <span class="jp-article-meta-item">
                                        <i class="fa-regular fa-clock" aria-hidden="true"></i> 8 menit baca
                                    </span>
                                    <span class="jp-article-meta-item">
                                        <i class="fa-regular fa-eye" aria-hidden="true"></i> 12.4k views
                                    </span>
                                    <span class="jp-article-meta-item">
                                        <i class="fa-regular fa-comment" aria-hidden="true"></i> 24 komentar
                                    </span>
                                </div>
                            </header>

                            <!-- Featured Image -->
                            <div class="jp-article-featured-img">
                                <img src="https://images.unsplash.com/photo-1622473590773-f588134b6ce7?w=1200&q=80&auto=format&fit=crop" alt="NVIDIA GeForce RTX 5090 — Review lengkap oleh Jaya PC" loading="eager" width="1200" height="525" itemprop="image">
                            </div>

                            <!-- Article Body -->
                            <div class="jp-article-body" itemprop="articleBody">

                                <p><strong>NVIDIA GeForce RTX 5090</strong> adalah GPU flaghship terbaru dari NVIDIA berbasis arsitektur <strong>Blackwell</strong> — penerus dari Ada Lovelace yang sudah kita kenal di seri RTX 4000. Dengan klaim performa 2x lebih cepat dari RTX 4090 dan VRAM yang naik signifikan menjadi <strong>32GB GDDR7</strong>, ini adalah GPU paling powerful yang pernah ada untuk konsumen.</p>

                                <p>Tapi dengan harga yang tentunya premium, pertanyaan terbesar adalah: <em>apakah RTX 5090 benar-benar worthit untuk gamer dan kreator konten di Indonesia?</em> Tim Jaya PC menguji GPU ini selama dua minggu dengan berbagai skenario gaming, rendering, dan AI workload.</p>

                                <h2>Spesifikasi Utama RTX 5090</h2>

                                <table>
                                    <thead>
                                        <tr><th>Spesifikasi</th><th>RTX 5090</th><th>RTX 4090 (Pembanding)</th></tr>
                                    </thead>
                                    <tbody>
                                        <tr><td>Arsitektur</td><td>Blackwell (GB202)</td><td>Ada Lovelace (AD102)</td></tr>
                                        <tr><td>CUDA Cores</td><td>21.760</td><td>16.384</td></tr>
                                        <tr><td>VRAM</td><td>32GB GDDR7</td><td>24GB GDDR6X</td></tr>
                                        <tr><td>Memory Bus</td><td>512-bit</td><td>384-bit</td></tr>
                                        <tr><td>Memory Bandwidth</td><td>1.79 TB/s</td><td>1.008 TB/s</td></tr>
                                        <tr><td>Boost Clock</td><td>2.41 GHz</td><td>2.52 GHz</td></tr>
                                        <tr><td>TDP</td><td>575W</td><td>450W</td></tr>
                                        <tr><td>Harga Rilis</td><td>±Rp 32.000.000</td><td>±Rp 22.500.000</td></tr>
                                    </tbody>
                                </table>

                                <h2>Performa Gaming — Benchmark 4K</h2>

                                <p>Kami menguji RTX 5090 dengan 8 game AAA di resolusi 4K Ultra settings berpasangan dengan Ryzen 9 9950X dan RAM DDR5 64GB 6000MHz. Hasilnya sangat mengesankan, terutama untuk game yang sudah mendukung DLSS 4.</p>

                                <img src="https://images.unsplash.com/photo-1592859617783-f75dab9ba6fa?w=900&q=80&auto=format&fit=crop" alt="Setup PC Gaming dengan RTX 5090 pada resolusi 4K" loading="lazy">

                                <p>Dalam pengujian kami, <strong>Cyberpunk 2077</strong> di 4K Ultra + Ray Tracing Psycho mencapai rata-rata <strong>95 fps</strong> dengan DLSS 4 Quality aktif — naik sekitar 45% dibanding RTX 4090 di kondisi yang sama. Tanpa DLSS pun RTX 5090 masih mampu 58 fps stabil, angka yang tidak pernah dicapai RTX 4090 tanpa bantuan upscaling.</p>

                                <blockquote>
                                    <p>"RTX 5090 bukan sekadar upgrade — ini adalah lompatan generasi yang sesungguhnya. Untuk pertama kalinya, 4K native Ultra tanpa upscaling terasa benar-benar playable di game-game berat."</p>
                                </blockquote>

                                <h2>DLSS 4 — Multi Frame Generation</h2>

                                <p>Fitur terbesar RTX 5090 adalah <strong>DLSS 4 Multi Frame Generation</strong> yang mampu menghasilkan hingga <strong>3 frame tambahan</strong> untuk setiap 1 frame yang di-render secara native. Hasilnya? Pada beberapa game yang mendukung, RTX 5090 bisa mencapai 200+ fps di 4K — angka yang sebelumnya mustahil.</p>

                                <p>Latency-nya pun dijaga rendah berkat <strong>NVIDIA Reflex 2</strong> yang baru. Meski frame generation menambah sedikit latency dibanding native rendering, angkanya masih sangat kompetitif untuk gaming kompetitif.</p>

                                <h2>Performa AI &amp; Kreator Konten</h2>

                                <p>Dengan VRAM 32GB, RTX 5090 membuka pintu untuk workload AI yang sebelumnya hanya bisa dilakukan di workstation tier:</p>

                                <ul>
                                    <li><strong>Fine-tuning LLM 13B parameter</strong> — kini bisa dilakukan secara lokal dengan kecepatan yang jauh lebih baik berkat GDDR7 bandwidth 1.79 TB/s</li>
                                    <li><strong>Video encoding 8K</strong> — dual NVENC AV1 yang baru 2x lebih efisien dalam encoding video dibanding seri sebelumnya</li>
                                    <li><strong>Stable Diffusion / FLUX</strong> — generate gambar AI di resolusi tinggi dengan kecepatan luar biasa. Image 4096×4096 selesai dalam hitungan detik</li>
                                    <li><strong>Rendering Blender</strong> — scene kompleks yang membutuhkan 8 menit di RTX 4090 kini selesai dalam 4.5 menit</li>
                                </ul>

                                <h2>Konsumsi Daya — Perhatian Utama</h2>

                                <p>TDP 575W adalah angka yang perlu kamu pertimbangkan serius. Dengan PSU minimum yang direkomendasikan adalah <strong>1000W 80+ Gold</strong>, dan idealnya <strong>1200W Platinum</strong> untuk headroom yang aman, biaya build PC bertambah signifikan.</p>

                                <p>Dalam pengujian full load kami, konsumsi daya dari wall mencapai 620W untuk GPU saja. Pastikan sistem pendingin case kamu memadai karena GPU ini mengeluarkan panas yang cukup besar.</p>

                                <h2>Apakah RTX 5090 Worthit untuk Indonesia?</h2>

                                <p>Jawabannya tergantung <em>profil penggunaan kamu</em>:</p>

                                <ul>
                                    <li>✅ <strong>Worth it jika</strong> kamu gamer hardcore 4K yang ingin pengalaman gaming terbaik tanpa kompromi, atau kreator konten / AI researcher yang butuh VRAM 32GB dan performa compute tertinggi</li>
                                    <li>❌ <strong>Kurang worth it jika</strong> kamu masih gaming di 1080p atau 1440p — RTX 4070 Super atau RTX 4080 sudah lebih dari cukup dengan harga jauh lebih hemat</li>
                                    <li>⚠️ <strong>Pertimbangkan juga</strong> biaya PSU upgrade, kemungkinan butuh upgrade motherboard, dan konsumsi listrik bulanan yang meningkat</li>
                                </ul>

                                <h2>Kesimpulan &amp; Rekomendasi Jaya PC</h2>

                                <p>RTX 5090 adalah pencapaian teknis yang luar biasa. Performa gaming 4K-nya tidak tertandingi, DLSS 4 Multi Frame Generation adalah revolusi nyata, dan kapabilitas AI-nya membuka peluang baru. Namun harganya yang premium (±Rp 32 juta) membuatnya menjadi pilihan niche untuk enthusiast sejati.</p>

                                <p>Untuk mayoritas gamer Indonesia, <strong>RTX 4070 Ti Super</strong> atau <strong>RTX 4080 Super</strong> masih merupakan sweet spot terbaik di 2025. Tapi jika budget bukan masalah dan kamu ingin yang terbaik dari yang terbaik — RTX 5090 adalah jawabannya.</p>

                            </div>

                            <!-- Tags -->
                            <div style="display:flex;flex-wrap:wrap;gap:var(--jp-space-2);margin-top:var(--jp-space-8);padding-top:var(--jp-space-5);border-top:var(--jp-border-width) solid var(--jp-border-color);">
                                <span style="font-size:var(--jp-text-sm);font-weight:var(--jp-fw-semibold);color:var(--jp-gray-700);">Tags:</span>
                                <Link href="/blog?tag=rtx5090"    class="jp-tag">RTX 5090</Link>
                                <Link href="/blog?tag=blackwell"  class="jp-tag">Blackwell</Link>
                                <Link href="/blog?tag=gaming4k"   class="jp-tag">Gaming 4K</Link>
                                <Link href="/blog?tag=dlss4"      class="jp-tag">DLSS 4</Link>
                                <Link href="/blog?tag=review-gpu" class="jp-tag">Review GPU</Link>
                                <Link href="/blog?tag=nvidia"     class="jp-tag">NVIDIA</Link>
                                <Link href="/blog?tag=ai-gpu"     class="jp-tag">AI GPU</Link>
                            </div>

                            <!-- Share Buttons -->
                            <div class="jp-article-share" role="complementary" aria-label="Bagikan artikel">
                                <span class="jp-share-label">Bagikan artikel ini:</span>
                                <button class="jp-share-btn jp-share-btn-wa" type="button" @click="shareWA" aria-label="Bagikan via WhatsApp">
                                    <i class="fa-brands fa-whatsapp" aria-hidden="true"></i> WhatsApp
                                </button>
                                <a href="https://www.facebook.com/sharer/sharer.php?u=https://jayapc.com/blog/review-rtx-5090/" class="jp-share-btn" target="_blank" rel="noopener" style="background:#1877f2;color:#fff;" aria-label="Bagikan ke Facebook">
                                    <i class="fa-brands fa-facebook-f" aria-hidden="true"></i> Facebook
                                </a>
                                <a href="https://twitter.com/intent/tweet?text=RTX+5090+Review+oleh+Jaya+PC&url=https://jayapc.com/blog/review-rtx-5090/" class="jp-share-btn" target="_blank" rel="noopener" style="background:#000;color:#fff;" aria-label="Bagikan ke X/Twitter">
                                    <i class="fa-brands fa-x-twitter" aria-hidden="true"></i> Twitter
                                </a>
                                <button class="jp-share-btn jp-share-btn-copy" type="button" @click="copyLink" aria-label="Salin link artikel">
                                    <i class="fa-solid fa-link" aria-hidden="true"></i> Salin Link
                                </button>
                            </div>

                            <!-- Author Box -->
                            <div class="jp-author-box" aria-label="Tentang penulis">
                                <div class="jp-author-avatar" aria-hidden="true">
                                    <img src="https://jayapc.com/wp-content/uploads/2024/12/logo-color-1.png" alt="Tim Jaya PC" style="padding:8px;object-fit:contain;">
                                </div>
                                <div class="jp-author-info">
                                    <div class="jp-author-name">Tim Jaya PC</div>
                                    <div class="jp-author-role"><i class="fa-solid fa-pen-nib" aria-hidden="true"></i> Tech Writer &amp; Hardware Reviewer</div>
                                    <p class="jp-author-bio">Tim editorial Jaya PC terdiri dari para enthusiast hardware yang berpengalaman lebih dari 8 tahun di industri PC gaming Indonesia. Kami menguji setiap produk secara independen sebelum memberikan rekomendasi kepada pelanggan.</p>
                                </div>
                            </div>

                            <!-- Product CTA -->
                            <div style="background:linear-gradient(135deg,var(--jp-gray-900) 0%,#1a1a2e 100%);border-radius:var(--jp-radius-2xl);padding:var(--jp-space-8);display:flex;align-items:center;gap:var(--jp-space-6);flex-wrap:wrap;margin-bottom:var(--jp-space-8);">
                                <div style="flex:1;min-width:200px;">
                                    <div class="jp-badge jp-badge-new" style="margin-bottom:var(--jp-space-3);">Beli di Jaya PC</div>
                                    <div style="font-size:var(--jp-text-xl);font-weight:var(--jp-fw-extrabold);color:#fff;text-transform:uppercase;letter-spacing:-0.02em;margin-bottom:var(--jp-space-2);">NVIDIA GeForce RTX 5090</div>
                                    <div style="font-size:var(--jp-text-2xl);font-weight:var(--jp-fw-extrabold);color:var(--jp-accent);">Rp 32.000.000</div>
                                    <div style="font-size:var(--jp-text-xs);color:rgba(255,255,255,0.5);margin-top:var(--jp-space-1);">Garansi resmi distributor · Pengiriman same-day Jakarta</div>
                                </div>
                                <div style="display:flex;flex-direction:column;gap:var(--jp-space-3);flex-shrink:0;">
                                    <Link href="/product/rtx5090" class="jp-btn jp-btn-accent jp-btn-lg" aria-label="Lihat produk RTX 5090">
                                        <i class="fa-solid fa-bag-shopping" aria-hidden="true"></i> Beli Sekarang
                                    </Link>
                                    <a href="https://wa.me/6281280097479?text=Halo%20Jaya%20PC%2C%20saya%20ingin%20tanya%20RTX%205090" class="jp-btn jp-btn-wa" target="_blank" rel="noopener" aria-label="Tanya harga via WhatsApp">
                                        <i class="fa-brands fa-whatsapp" aria-hidden="true"></i> Tanya Harga via WA
                                    </a>
                                </div>
                            </div>

                        </article>

                        <!-- Sidebar -->
                        <aside class="jp-blog-sidebar" aria-label="Sidebar artikel">

                            <!-- Daftar Isi -->
                            <div class="jp-blog-widget">
                                <div class="jp-blog-widget-header">
                                    <h2 class="jp-blog-widget-title">Daftar Isi</h2>
                                </div>
                                <div class="jp-blog-widget-body" style="padding-top:var(--jp-space-3);">
                                    <ol style="list-style:decimal;padding-left:var(--jp-space-5);margin:0;display:flex;flex-direction:column;gap:var(--jp-space-2);">
                                        <li style="font-size:var(--jp-text-sm);"><a href="#" style="color:var(--jp-gray-700);">Spesifikasi Utama RTX 5090</a></li>
                                        <li style="font-size:var(--jp-text-sm);"><a href="#" style="color:var(--jp-gray-700);">Performa Gaming 4K</a></li>
                                        <li style="font-size:var(--jp-text-sm);"><a href="#" style="color:var(--jp-gray-700);">DLSS 4 Multi Frame Gen</a></li>
                                        <li style="font-size:var(--jp-text-sm);"><a href="#" style="color:var(--jp-gray-700);">Performa AI &amp; Kreator</a></li>
                                        <li style="font-size:var(--jp-text-sm);"><a href="#" style="color:var(--jp-gray-700);">Konsumsi Daya</a></li>
                                        <li style="font-size:var(--jp-text-sm);"><a href="#" style="color:var(--jp-gray-700);">Kesimpulan &amp; Rekomendasi</a></li>
                                    </ol>
                                </div>
                            </div>

                            <!-- Produk Dibahas -->
                            <div class="jp-blog-widget">
                                <div class="jp-blog-widget-header">
                                    <h2 class="jp-blog-widget-title">Produk Dibahas</h2>
                                </div>
                                <div class="jp-blog-widget-body">
                                    <div style="display:flex;gap:var(--jp-space-3);padding:var(--jp-space-3) 0;border-bottom:var(--jp-border-width) solid var(--jp-border-color);">
                                        <div style="width:60px;height:60px;border-radius:var(--jp-radius-md);background:var(--jp-gray-50);border:var(--jp-border-width) solid var(--jp-border-color);overflow:hidden;flex-shrink:0;">
                                            <img src="https://images.unsplash.com/photo-1622473590773-f588134b6ce7?w=120&q=80&auto=format&fit=crop" alt="RTX 5090" style="width:100%;height:100%;object-fit:contain;padding:4px;" loading="lazy">
                                        </div>
                                        <div style="flex:1;min-width:0;">
                                            <div style="font-size:var(--jp-text-xs);font-weight:var(--jp-fw-semibold);color:var(--jp-primary);text-transform:uppercase;letter-spacing:var(--jp-ls-wider);">NVIDIA GeForce</div>
                                            <div style="font-size:var(--jp-text-xs);font-weight:var(--jp-fw-semibold);color:var(--jp-gray-900);margin-bottom:4px;">RTX 5090 32GB GDDR7</div>
                                            <div style="font-size:var(--jp-text-base);font-weight:var(--jp-fw-bold);color:var(--jp-price-sale);">Rp 32.000.000</div>
                                            <Link href="/product/rtx5090" class="jp-btn jp-btn-primary jp-btn-sm" style="margin-top:8px;font-size:10px;padding:4px 10px;">Lihat Produk</Link>
                                        </div>
                                    </div>
                                    <div style="display:flex;gap:var(--jp-space-3);padding:var(--jp-space-3) 0;">
                                        <div style="width:60px;height:60px;border-radius:var(--jp-radius-md);background:var(--jp-gray-50);border:var(--jp-border-width) solid var(--jp-border-color);overflow:hidden;flex-shrink:0;">
                                            <img src="https://images.unsplash.com/photo-1622473590773-f588134b6ce7?w=120&q=80&auto=format&fit=crop" alt="RTX 4090" style="width:100%;height:100%;object-fit:contain;padding:4px;" loading="lazy">
                                        </div>
                                        <div style="flex:1;min-width:0;">
                                            <div style="font-size:var(--jp-text-xs);font-weight:var(--jp-fw-semibold);color:var(--jp-primary);text-transform:uppercase;letter-spacing:var(--jp-ls-wider);">NVIDIA GeForce</div>
                                            <div style="font-size:var(--jp-text-xs);font-weight:var(--jp-fw-semibold);color:var(--jp-gray-900);margin-bottom:4px;">RTX 4090 24GB GDDR6X</div>
                                            <div style="font-size:var(--jp-text-base);font-weight:var(--jp-fw-bold);color:var(--jp-price-normal);">Rp 22.500.000</div>
                                            <Link href="/product/rtx4090-24gb" class="jp-btn jp-btn-outline-primary jp-btn-sm" style="margin-top:8px;font-size:10px;padding:4px 10px;">Lihat Produk</Link>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Baca Juga -->
                            <div class="jp-blog-widget">
                                <div class="jp-blog-widget-header">
                                    <h2 class="jp-blog-widget-title">Baca Juga</h2>
                                </div>
                                <div class="jp-blog-widget-body">
                                    <div class="jp-recent-post">
                                        <div class="jp-recent-post-img">
                                            <img src="https://images.unsplash.com/photo-1555617981-dac3880eac6e?w=120&q=80&auto=format&fit=crop" alt="Ryzen 9 vs i9" loading="lazy">
                                        </div>
                                        <div>
                                            <div class="jp-recent-post-title"><Link href="/blog/ryzen9-vs-i9">Ryzen 9 9950X vs Core i9-14900K: Mana yang Lebih Baik?</Link></div>
                                            <div class="jp-recent-post-date">Panduan Beli · 12 mnt</div>
                                        </div>
                                    </div>
                                    <div class="jp-recent-post">
                                        <div class="jp-recent-post-img">
                                            <img src="https://images.unsplash.com/photo-1591488320449-011701bb6704?w=120&q=80&auto=format&fit=crop" alt="RTX 4070 Super Review" loading="lazy">
                                        </div>
                                        <div>
                                            <div class="jp-recent-post-title"><Link href="/blog/rtx4070-review">RTX 4070 Super Review: GPU Sweet Spot 1440p</Link></div>
                                            <div class="jp-recent-post-date">Review GPU · 9 mnt</div>
                                        </div>
                                    </div>
                                    <div class="jp-recent-post">
                                        <div class="jp-recent-post-img">
                                            <img src="https://images.unsplash.com/photo-1587202372775-e229f172b9d7?w=120&q=80&auto=format&fit=crop" alt="Rakit PC 5 Juta" loading="lazy">
                                        </div>
                                        <div>
                                            <div class="jp-recent-post-title"><Link href="/blog/rakit-pc-5juta">Rakit PC Gaming Budget 5 Juta Terbaik 2025</Link></div>
                                            <div class="jp-recent-post-date">Rakit PC · 15 mnt</div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- WA CTA -->
                            <div style="background:var(--jp-primary);border-radius:var(--jp-radius-xl);padding:var(--jp-space-6);color:#fff;text-align:center;">
                                <i class="fa-brands fa-whatsapp" style="font-size:2.5rem;margin-bottom:var(--jp-space-3);display:block;opacity:0.9;" aria-hidden="true"></i>
                                <h3 style="font-size:var(--jp-text-base);font-weight:var(--jp-fw-bold);text-transform:uppercase;letter-spacing:var(--jp-ls-tight);margin-bottom:var(--jp-space-2);">Butuh Saran?</h3>
                                <p style="font-size:var(--jp-text-xs);opacity:0.8;margin-bottom:var(--jp-space-4);line-height:var(--jp-lh-relaxed);">Tanya tim ahli kami — mana GPU yang paling sesuai budget &amp; kebutuhanmu.</p>
                                <a href="https://wa.me/6281280097479?text=Halo%20Jaya%20PC%2C%20saya%20sudah%20baca%20review%20RTX%205090%20dan%20ingin%20konsultasi" class="jp-btn jp-btn-accent jp-btn-sm jp-btn-block" target="_blank" rel="noopener" aria-label="Konsultasi via WhatsApp">
                                    <i class="fa-brands fa-whatsapp" aria-hidden="true"></i> Konsultasi Gratis
                                </a>
                            </div>

                        </aside>

                    </div>

                    <!-- Related Posts -->
                    <div class="jp-related-posts">
                        <div class="jp-section-header">
                            <div class="jp-section-header-left">
                                <div class="jp-section-label">Review GPU</div>
                                <h2 class="jp-section-title">Artikel <span class="accent">Terkait</span></h2>
                            </div>
                            <div class="jp-section-header-right">
                                <Link href="/blog?cat=review-gpu" class="jp-see-all">Semua Review GPU <i class="fa-solid fa-arrow-right"></i></Link>
                            </div>
                        </div>
                        <div class="jp-blog-grid" role="list" aria-label="Artikel terkait">
                            <article v-for="post in relatedPosts" :key="post.id" class="jp-blog-card" role="listitem">
                                <div class="jp-blog-card-img">
                                    <Link :href="`/blog/${post.id}`">
                                        <img :src="post.img" :alt="post.title" loading="lazy" width="400" height="225">
                                    </Link>
                                </div>
                                <div class="jp-blog-card-body">
                                    <Link :href="`/blog?cat=${post.cat}`" class="jp-blog-cat">{{ post.catLabel }}</Link>
                                    <h3 class="jp-blog-title"><Link :href="`/blog/${post.id}`">{{ post.title }}</Link></h3>
                                    <p class="jp-blog-excerpt">{{ post.excerpt }}</p>
                                    <div class="jp-blog-meta">
                                        <span><i class="fa-regular fa-calendar"></i> {{ post.date }}</span>
                                        <span><i class="fa-regular fa-clock"></i> {{ post.readTime }}</span>
                                        <Link :href="`/blog/${post.id}`" class="jp-blog-read-more ms-auto">Baca <i class="fa-solid fa-arrow-right"></i></Link>
                                    </div>
                                </div>
                            </article>
                        </div>
                    </div>

                </div>
            </section>

        </main>
    </LandingLayout>
</template>