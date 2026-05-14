<script setup lang="ts">
import { ref } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import LandingLayout from '@/layouts/LandingLayout.vue'

const activeChip = ref('all')
const newsletterEmail = ref('')
const newsletterMsg = ref<'success' | 'error' | null>(null)

const catChips = [
    { key: 'all', icon: 'fa-solid fa-th-large', label: 'Semua' },
    { key: 'review-gpu', icon: 'fa-solid fa-microchip', label: 'Review GPU' },
    { key: 'review-cpu', icon: 'fa-solid fa-cpu', label: 'Review CPU' },
    { key: 'panduan-beli', icon: 'fa-solid fa-list-check', label: 'Panduan Beli' },
    { key: 'tips-pc', icon: 'fa-solid fa-lightbulb', label: 'Tips PC' },
    { key: 'rakit-pc', icon: 'fa-solid fa-screwdriver-wrench', label: 'Rakit PC' },
]

const articles = [
    { id: 'ryzen9-vs-i9', cat: 'panduan-beli', catLabel: 'Panduan Beli', title: 'Ryzen 9 9950X vs Core i9-14900K: Mana yang Lebih Baik untuk Gaming & Editing?', excerpt: 'Perbandingan lengkap dua flagship CPU terbaik 2024/2025. Kami bandingkan gaming, rendering, encoding, dan value for money untuk kamu.', image: 'https://images.unsplash.com/photo-1555617981-dac3880eac6e?w=600&q=80&auto=format&fit=crop', date: '8 Apr 2025', readTime: '12 mnt' },
    { id: 'panduan-ram-ddr5', cat: 'tips-pc', catLabel: 'Tips PC', title: 'DDR4 vs DDR5: Panduan Lengkap Pilih RAM untuk PC Gaming 2025', excerpt: 'Upgrade RAM tapi bingung antara DDR4 atau DDR5? Kami jelaskan perbedaan performa, kompatibilitas, dan mana yang lebih worth it untuk build kamu.', image: 'https://images.unsplash.com/photo-1562976540-1502c2145186?w=600&q=80&auto=format&fit=crop', date: '1 Apr 2025', readTime: '10 mnt' },
    { id: 'rakit-pc-5juta', cat: 'rakit-pc', catLabel: 'Rakit PC', title: 'Rakit PC Gaming Budget 5 Juta Terbaik 2025: Spek Optimal untuk Gaming 1080p', excerpt: 'Dengan budget 5 juta rupiah, kamu bisa rakit PC gaming yang kencang untuk 1080p medium-high. Ini rekomendasi komponen terbaik dari tim Jaya PC.', image: 'https://images.unsplash.com/photo-1587202372775-e229f172b9d7?w=600&q=80&auto=format&fit=crop', date: '25 Mar 2025', readTime: '15 mnt' },
    { id: 'rtx4070-review', cat: 'review-gpu', catLabel: 'Review GPU', title: 'Review RTX 4070 Super 12GB: GPU Sweet-Spot Terbaik untuk 1440p di 2025', excerpt: 'RTX 4070 Super menawarkan performa mendekati RTX 4080 dengan harga jauh lebih terjangkau. Apakah ini GPU gaming terbaik di kelasnya?', image: 'https://images.unsplash.com/photo-1591488320449-011701bb6704?w=600&q=80&auto=format&fit=crop', date: '18 Mar 2025', readTime: '9 mnt' },
    { id: 'panduan-psu', cat: 'tips-pc', catLabel: 'Tips PC', title: 'Panduan Memilih PSU yang Tepat: Watt, Efisiensi, dan Brand Terbaik 2025', excerpt: 'PSU yang salah bisa merusak komponen PC kamu. Pelajari cara menghitung kebutuhan watt, memilih rating 80 Plus, dan brand PSU terpercaya.', image: 'https://images.unsplash.com/photo-1593640495253-23196b27a87f?w=600&q=80&auto=format&fit=crop', date: '10 Mar 2025', readTime: '11 mnt' },
    { id: 'review-ryzen7-7800x3d', cat: 'review-cpu', catLabel: 'Review CPU', title: 'Review AMD Ryzen 7 7800X3D: Raja Gaming CPU 2024 Masih Layak di 2025?', excerpt: 'AMD Ryzen 7 7800X3D masih menjadi CPU gaming terbaik berkat teknologi 3D V-Cache. Kami uji dengan game-game terbaru untuk kamu.', image: 'https://images.unsplash.com/photo-1622473590773-f588134b6ce7?w=600&q=80&auto=format&fit=crop', date: '5 Mar 2025', readTime: '13 mnt' },
]

const popularPosts = [
    { id: 'review-rtx5090', title: 'RTX 5090 Review: Monster GPU untuk Gaming 4K', date: '16 Apr 2025', views: '12.4k' },
    { id: 'rakit-pc-5juta', title: 'Rakit PC Gaming Budget 5 Juta Terbaik 2025', date: '25 Mar 2025', views: '8.2k' },
    { id: 'rtx4070-review', title: 'Review RTX 4070 Super 12GB', date: '18 Mar 2025', views: '6.1k' },
    { id: 'panduan-ram-ddr5', title: 'DDR4 vs DDR5: Panduan Lengkap 2025', date: '1 Apr 2025', views: '5.4k' },
]

const filteredArticles = () => activeChip.value === 'all' ? articles : articles.filter(a => a.cat === activeChip.value)

const submitNewsletter = () => {
    const email = newsletterEmail.value.trim()
    if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        newsletterMsg.value = 'error'
        return
    }
    newsletterMsg.value = 'success'
    newsletterEmail.value = ''
}
</script>

<template>
    <LandingLayout>
        <Head>
            <title>Blog &amp; Tips PC Gaming — Review GPU, CPU, Panduan Rakit PC | Jaya PC</title>
        </Head>

        <main id="jp-main-content" class="jp-page-main">

            <!-- Breadcrumb -->
            <div class="jp-breadcrumb-wrap">
                <div class="jp-container">
                    <ol class="jp-breadcrumb-list">
                        <li class="jp-breadcrumb-item"><Link href="/">Home</Link></li>
                        <li class="jp-breadcrumb-item active" aria-current="page">Blog</li>
                    </ol>
                </div>
            </div>

            <!-- Blog Header -->
            <div class="jp-blog-header">
                <div class="jp-container">
                    <div class="jp-blog-header-inner">
                        <div>
                            <div class="jp-section-label">Tips &amp; Panduan</div>
                            <h1 class="jp-shop-page-title">Blog Jaya PC</h1>
                            <p class="jp-shop-page-desc">Review GPU &amp; CPU terbaru, panduan rakit PC gaming, dan tips upgrade komponen terlengkap</p>
                            <div class="jp-blog-cat-filter" role="navigation" aria-label="Filter kategori blog">
                                <button v-for="chip in catChips" :key="chip.key" type="button" :class="['jp-blog-cat-chip', { active: activeChip === chip.key }]" @click="activeChip = chip.key">
                                    <i :class="chip.icon" aria-hidden="true"></i> {{ chip.label }}
                                </button>
                                <button type="button" :class="['jp-blog-cat-chip', { active: activeChip === 'promo' }]" style="border-color:var(--jp-accent);color:var(--jp-accent-dark);" @click="activeChip = 'promo'">
                                    <i class="fa-solid fa-fire" aria-hidden="true" style="color:var(--jp-accent);"></i> Promo &amp; News
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Blog Content -->
            <section class="jp-section jp-section-sm" aria-label="Konten blog">
                <div class="jp-container">

                    <!-- Featured Article -->
                    <article class="jp-blog-featured" aria-label="Artikel utama">
                        <div class="jp-blog-featured-img">
                            <Link href="/blog/review-rtx5090">
                                <img src="https://images.unsplash.com/photo-1622473590773-f588134b6ce7?w=1000&q=80&auto=format&fit=crop" alt="Review RTX 5090" loading="eager" width="600" height="375">
                            </Link>
                        </div>
                        <div class="jp-blog-featured-body">
                            <div class="jp-blog-featured-label"><i class="fa-solid fa-star" aria-hidden="true"></i> Review GPU</div>
                            <h2 class="jp-blog-featured-title">
                                <Link href="/blog/review-rtx5090">RTX 5090 Review: Monster GPU untuk Gaming 4K &amp; AI Rendering di Indonesia</Link>
                            </h2>
                            <p class="jp-blog-featured-excerpt">
                                NVIDIA RTX 5090 hadir dengan 32GB GDDR7 dan arsitektur Blackwell. Apakah benar-benar worthit untuk gamer dan kreator konten Indonesia? Kami menguji dengan game AAA terbaru, benchmark, dan workload AI.
                            </p>
                            <div class="jp-blog-featured-meta">
                                <span><i class="fa-regular fa-calendar" aria-hidden="true"></i> 16 April 2025</span>
                                <span><i class="fa-regular fa-clock" aria-hidden="true"></i> 8 mnt baca</span>
                                <span><i class="fa-regular fa-eye" aria-hidden="true"></i> 12.4k views</span>
                            </div>
                            <Link href="/blog/review-rtx5090" class="jp-btn jp-btn-primary jp-btn-sm" style="width:fit-content;margin-top:var(--jp-space-2);">
                                Baca Selengkapnya <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                            </Link>
                        </div>
                    </article>

                    <!-- Blog Layout: Grid + Sidebar -->
                    <div class="jp-blog-layout">
                        <div>
                            <div class="jp-blog-grid" role="list" aria-label="Daftar artikel blog">
                                <article v-for="article in filteredArticles()" :key="article.id" class="jp-blog-card" role="listitem">
                                    <div class="jp-blog-card-img">
                                        <Link :href="`/blog/${article.id}`">
                                            <img :src="article.image" :alt="article.title" loading="lazy" width="400" height="225">
                                        </Link>
                                    </div>
                                    <div class="jp-blog-card-body">
                                        <button type="button" class="jp-blog-cat" @click="activeChip = article.cat">{{ article.catLabel }}</button>
                                        <h2 class="jp-blog-title"><Link :href="`/blog/${article.id}`">{{ article.title }}</Link></h2>
                                        <p class="jp-blog-excerpt">{{ article.excerpt }}</p>
                                        <div class="jp-blog-meta">
                                            <span><i class="fa-regular fa-calendar" aria-hidden="true"></i> {{ article.date }}</span>
                                            <span><i class="fa-regular fa-clock" aria-hidden="true"></i> {{ article.readTime }}</span>
                                            <Link :href="`/blog/${article.id}`" class="jp-blog-read-more ms-auto">Baca <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></Link>
                                        </div>
                                    </div>
                                </article>
                                <div v-if="filteredArticles().length === 0" style="text-align:center;padding:var(--jp-space-12);color:var(--jp-gray-500);">
                                    <i class="fa-solid fa-newspaper" style="font-size:2.5rem;display:block;margin-bottom:var(--jp-space-4);color:var(--jp-gray-300);"></i>
                                    Belum ada artikel dalam kategori ini.
                                </div>
                            </div>
                        </div>

                        <!-- Sidebar -->
                        <aside class="jp-blog-sidebar" aria-label="Sidebar blog">
                            <!-- Popular Posts -->
                            <div class="jp-blog-widget">
                                <h3 class="jp-blog-widget-title">Artikel Populer</h3>
                                <div style="display:flex;flex-direction:column;gap:var(--jp-space-4);">
                                    <Link v-for="(post, i) in popularPosts" :key="post.id" :href="`/blog/${post.id}`" style="display:flex;gap:var(--jp-space-3);align-items:flex-start;text-decoration:none;color:inherit;">
                                        <div style="width:32px;height:32px;border-radius:var(--jp-radius-md);background:var(--jp-primary-subtle);color:var(--jp-primary);font-weight:var(--jp-fw-black);display:flex;align-items:center;justify-content:center;font-size:var(--jp-text-sm);flex-shrink:0;">{{ i + 1 }}</div>
                                        <div>
                                            <div style="font-size:var(--jp-text-sm);font-weight:var(--jp-fw-medium);color:var(--jp-gray-900);line-height:var(--jp-lh-snug);">{{ post.title }}</div>
                                            <div style="font-size:var(--jp-text-xs);color:var(--jp-gray-400);margin-top:4px;"><i class="fa-regular fa-eye"></i> {{ post.views }}</div>
                                        </div>
                                    </Link>
                                </div>
                            </div>

                            <!-- Newsletter -->
                            <div class="jp-blog-widget" style="background:linear-gradient(135deg,var(--jp-primary),#0d1b3e);border-radius:var(--jp-radius-xl);padding:var(--jp-space-6);color:#fff;">
                                <h3 style="font-size:var(--jp-text-lg);font-weight:var(--jp-fw-bold);margin-bottom:var(--jp-space-2);color:#fff;">Newsletter Jaya PC</h3>
                                <p style="font-size:var(--jp-text-sm);color:rgba(255,255,255,0.7);margin-bottom:var(--jp-space-4);">Dapatkan tips PC gaming dan promo eksklusif langsung di inbox-mu.</p>
                                <div v-if="newsletterMsg === 'success'" style="background:rgba(255,255,255,0.15);border-radius:var(--jp-radius-md);padding:var(--jp-space-3);font-size:var(--jp-text-sm);margin-bottom:var(--jp-space-3);">
                                    <i class="fa-solid fa-circle-check"></i> Berhasil! Cek email kamu.
                                </div>
                                <form @submit.prevent="submitNewsletter">
                                    <input type="email" v-model="newsletterEmail" class="jp-form-control" placeholder="email@kamu.com" style="margin-bottom:var(--jp-space-3);">
                                    <button type="submit" class="jp-btn jp-btn-accent jp-btn-block"><i class="fa-solid fa-paper-plane"></i> Subscribe Gratis</button>
                                </form>
                            </div>

                            <!-- PC Builder CTA -->
                            <div class="jp-blog-widget" style="background:var(--jp-primary-subtle);border-color:var(--jp-primary);">
                                <h3 style="font-size:var(--jp-text-base);font-weight:var(--jp-fw-bold);color:var(--jp-primary);margin-bottom:var(--jp-space-3);">Rakit PC Gratis!</h3>
                                <p style="font-size:var(--jp-text-xs);color:var(--jp-gray-600);margin-bottom:var(--jp-space-4);">Konsultasikan PC build impianmu ke tim ahli Jaya PC. Gratis, tanpa tekanan!</p>
                                <Link href="/pc-builder" class="jp-btn jp-btn-primary jp-btn-sm jp-btn-block"><i class="fa-solid fa-screwdriver-wrench"></i> Mulai Konfigurasi</Link>
                                <a href="https://wa.me/6281280097479" class="jp-btn jp-btn-wa jp-btn-sm jp-btn-block" style="margin-top:var(--jp-space-2);" target="_blank" rel="noopener"><i class="fa-brands fa-whatsapp"></i> Konsultasi via WA</a>
                            </div>
                        </aside>
                    </div>
                </div>
            </section>

        </main>
    </LandingLayout>
</template>