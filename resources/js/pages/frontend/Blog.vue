<script setup lang="ts">
import { ref } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import LandingLayout from '@/layouts/LandingLayout.vue'

const activeChip = ref('all')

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
    { id: 'review-rtx5090', title: 'RTX 5090 Review: Monster GPU untuk Gaming 4K & AI', views: '12.4k', image: 'https://images.unsplash.com/photo-1622473590773-f588134b6ce7?w=120&q=80&auto=format&fit=crop' },
    { id: 'ryzen9-vs-i9', title: 'Ryzen 9 9950X vs Core i9-14900K: Mana Lebih Baik?', views: '8.7k', image: 'https://images.unsplash.com/photo-1555617981-dac3880eac6e?w=120&q=80&auto=format&fit=crop' },
    { id: 'rakit-pc-5juta', title: 'Rakit PC Gaming Budget 5 Juta Terbaik 2025', views: '6.2k', image: 'https://images.unsplash.com/photo-1587202372775-e229f172b9d7?w=120&q=80&auto=format&fit=crop' },
    { id: 'panduan-ram-ddr5', title: 'DDR4 vs DDR5: Panduan Lengkap Pilih RAM 2025', views: '5.1k', image: 'https://images.unsplash.com/photo-1562976540-1502c2145186?w=120&q=80&auto=format&fit=crop' },
]

const sidebarCats = [
    { key: 'review-gpu', icon: 'fa-solid fa-microchip', label: 'Review GPU', count: 14 },
    { key: 'review-cpu', icon: 'fa-solid fa-cpu', label: 'Review CPU', count: 9 },
    { key: 'panduan-beli', icon: 'fa-solid fa-list-check', label: 'Panduan Beli', count: 18 },
    { key: 'tips-pc', icon: 'fa-solid fa-lightbulb', label: 'Tips PC', count: 22 },
    { key: 'rakit-pc', icon: 'fa-solid fa-screwdriver-wrench', label: 'Rakit PC', count: 11 },
    { key: 'promo', icon: 'fa-solid fa-fire', label: 'Promo & News', count: 7 },
]

const tags = ['RTX 4090', 'RTX 5090', 'Ryzen 9', 'Gaming 4K', 'DDR5', 'NVMe SSD', 'DLSS 3', 'Rakit PC', 'Budget Build', 'Content Creator', 'Benchmark', 'Upgrade PC']

const searchQuery = ref('')

const filteredArticles = () => {
    let result = activeChip.value === 'all' ? articles : articles.filter(a => a.cat === activeChip.value)
    const q = searchQuery.value.trim().toLowerCase()
    if (q) result = result.filter(a => a.title.toLowerCase().includes(q) || a.excerpt.toLowerCase().includes(q))
    return result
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
                            </div>

                            <!-- Empty state -->
                            <div v-if="filteredArticles().length === 0" style="text-align:center;padding:var(--jp-space-12) var(--jp-space-4);color:var(--jp-gray-500);">
                                <i class="fa-solid fa-newspaper" style="font-size:2.5rem;display:block;margin-bottom:var(--jp-space-4);color:var(--jp-gray-300);"></i>
                                Belum ada artikel dalam kategori ini.
                            </div>

                            <!-- Pagination -->
                            <nav v-if="filteredArticles().length > 0" class="jp-pagination" aria-label="Navigasi halaman" style="margin-top:var(--jp-space-8);">
                                <button type="button" class="jp-pagination-btn" disabled aria-label="Halaman sebelumnya">
                                    <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
                                </button>
                                <button type="button" class="jp-pagination-btn active" aria-current="page">1</button>
                                <button type="button" class="jp-pagination-btn">2</button>
                                <button type="button" class="jp-pagination-btn">3</button>
                                <span class="jp-pagination-ellipsis">…</span>
                                <button type="button" class="jp-pagination-btn">8</button>
                                <button type="button" class="jp-pagination-btn" aria-label="Halaman berikutnya">
                                    <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                                </button>
                            </nav>
                        </div>

                        <!-- Sidebar -->
                        <aside class="jp-blog-sidebar" aria-label="Sidebar blog">

                            <!-- Widget: Cari Artikel -->
                            <div class="jp-blog-widget">
                                <div class="jp-blog-widget-header">
                                    <h3 class="jp-blog-widget-title">Cari Artikel</h3>
                                </div>
                                <div class="jp-blog-widget-body">
                                    <div style="position:relative;">
                                        <input type="search" v-model="searchQuery" class="jp-form-control" placeholder="Cari artikel..." aria-label="Cari artikel blog" style="padding-right:40px;">
                                        <button type="button" style="position:absolute;right:8px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--jp-gray-400);cursor:pointer;font-size:var(--jp-text-sm);" aria-label="Cari">
                                            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Widget: Kategori -->
                            <div class="jp-blog-widget">
                                <div class="jp-blog-widget-header">
                                    <h3 class="jp-blog-widget-title">Kategori</h3>
                                </div>
                                <div class="jp-blog-widget-body" style="padding-top:var(--jp-space-2);padding-bottom:var(--jp-space-2);">
                                    <button v-for="(cat, i) in sidebarCats" :key="cat.key" type="button"
                                        class="jp-blog-cat-chip"
                                        :style="{ display:'flex', justifyContent:'space-between', width:'100%', marginBottom: i < sidebarCats.length - 1 ? 'var(--jp-space-2)' : '0' }"
                                        @click="activeChip = cat.key">
                                        <span><i :class="cat.icon" aria-hidden="true"></i> {{ cat.label }}</span>
                                        <span class="jp-filter-count">{{ cat.count }}</span>
                                    </button>
                                </div>
                            </div>

                            <!-- Widget: Artikel Terpopuler -->
                            <div class="jp-blog-widget">
                                <div class="jp-blog-widget-header">
                                    <h3 class="jp-blog-widget-title">Artikel Terpopuler</h3>
                                </div>
                                <div class="jp-blog-widget-body">
                                    <div v-for="post in popularPosts" :key="post.id" class="jp-recent-post">
                                        <div class="jp-recent-post-img">
                                            <img :src="post.image" :alt="post.title" loading="lazy">
                                        </div>
                                        <div>
                                            <div class="jp-recent-post-title">
                                                <Link :href="`/blog/${post.id}`">{{ post.title }}</Link>
                                            </div>
                                            <div class="jp-recent-post-date">
                                                <i class="fa-regular fa-eye" aria-hidden="true"></i> {{ post.views }} views
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Widget: Tag Populer -->
                            <div class="jp-blog-widget">
                                <div class="jp-blog-widget-header">
                                    <h3 class="jp-blog-widget-title">Tag Populer</h3>
                                </div>
                                <div class="jp-blog-widget-body">
                                    <div class="jp-tag-cloud">
                                        <a v-for="tag in tags" :key="tag" href="#" class="jp-tag">{{ tag }}</a>
                                    </div>
                                </div>
                            </div>

                            <!-- PC Builder CTA -->
                            <div style="background:var(--jp-primary);border-radius:var(--jp-radius-xl);padding:var(--jp-space-6);color:#fff;text-align:center;">
                                <i class="fa-solid fa-screwdriver-wrench" style="font-size:2rem;opacity:0.8;margin-bottom:var(--jp-space-4);display:block;" aria-hidden="true"></i>
                                <h3 style="font-size:var(--jp-text-base);font-weight:var(--jp-fw-bold);text-transform:uppercase;letter-spacing:var(--jp-ls-tight);margin-bottom:var(--jp-space-3);">Siap Rakit PC?</h3>
                                <p style="font-size:var(--jp-text-xs);opacity:0.8;margin-bottom:var(--jp-space-4);line-height:var(--jp-lh-relaxed);">Gunakan PC Configurator kami untuk menemukan komponen terbaik sesuai budget.</p>
                                <Link href="/pc-builder" class="jp-btn jp-btn-accent jp-btn-sm jp-btn-block">
                                    <i class="fa-solid fa-screwdriver-wrench" aria-hidden="true"></i> Mulai Konfigurasi
                                </Link>
                            </div>

                        </aside>
                    </div>
                </div>
            </section>

        </main>
    </LandingLayout>
</template>