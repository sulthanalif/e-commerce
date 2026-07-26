<script setup lang="ts">
import LandingLayout from '@/layouts/LandingLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

interface SeriesItem {
    name: string;
    slug: string;
    tagline: string | null;
    theme_color: string;
    hero_image: string | null;
    products: number;
}

defineProps<{ series: SeriesItem[] }>();
</script>

<template>
    <Head title="Series & Portfolio — Jaya PC Jakarta" />
    <LandingLayout>
        <div class="jp-breadcrumb-wrap">
            <div class="jp-container">
                <ol class="jp-breadcrumb-list">
                    <li class="jp-breadcrumb-item">
                        <Link href="/">Home</Link>
                    </li>
                    <li class="jp-breadcrumb-item active" aria-current="page">
                        Series & Portfolio
                    </li>
                </ol>
            </div>
        </div>

        <div class="jp-shop-header">
            <div class="jp-container">
                <h1 class="jp-shop-page-title">
                    <i
                        class="fa-solid fa-layer-group"
                        style="color: var(--jp-primary); margin-right: 0.5rem"
                    ></i>
                    Series & Portfolio
                </h1>
                <p class="jp-shop-page-desc">
                    Koleksi build bertema & showcase rakitan pilihan kami.
                </p>
            </div>
        </div>

        <section class="jp-section jp-section-sm">
            <div class="jp-container">
                <div
                    v-if="series.length === 0"
                    style="
                        padding: var(--jp-space-12);
                        text-align: center;
                        color: var(--jp-gray-500);
                    "
                >
                    Belum ada series untuk ditampilkan.
                </div>

                <div v-else class="jp-series-index-grid">
                    <Link
                        v-for="s in series"
                        :key="s.slug"
                        :href="`/series/${s.slug}`"
                        class="jp-series-card"
                    >
                        <div
                            class="jp-series-card-media"
                            :style="
                                s.hero_image
                                    ? `background-image:url('${s.hero_image}')`
                                    : `background:linear-gradient(135deg, ${s.theme_color}dd, ${s.theme_color}88)`
                            "
                        >
                            <span
                                class="jp-series-card-count"
                                v-if="s.products"
                                >{{ s.products }} produk</span
                            >
                        </div>
                        <div class="jp-series-card-body">
                            <h3 class="jp-series-card-title">{{ s.name }}</h3>
                            <p v-if="s.tagline" class="jp-series-card-tagline">
                                {{ s.tagline }}
                            </p>
                            <span
                                class="jp-series-card-cta"
                                :style="`color:${s.theme_color}`"
                                >Lihat Series
                                <i class="fa-solid fa-arrow-right"></i
                            ></span>
                        </div>
                    </Link>
                </div>
            </div>
        </section>
    </LandingLayout>
</template>

<style scoped>
.jp-series-index-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 1.5rem;
}
.jp-series-card {
    display: flex;
    flex-direction: column;
    border: 1px solid var(--jp-border-color, #e5e7eb);
    border-radius: var(--jp-radius-xl, 16px);
    overflow: hidden;
    background: #fff;
    transition:
        transform 0.2s,
        box-shadow 0.2s;
}
.jp-series-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 32px rgba(0, 0, 0, 0.1);
}
.jp-series-card-media {
    position: relative;
    aspect-ratio: 16 / 9;
    background-size: cover;
    background-position: center;
}
.jp-series-card-count {
    position: absolute;
    top: 0.75rem;
    left: 0.75rem;
    background: rgba(0, 0, 0, 0.6);
    color: #fff;
    font-size: 0.7rem;
    font-weight: 600;
    padding: 0.2rem 0.6rem;
    border-radius: 999px;
}
.jp-series-card-body {
    padding: 1.25rem;
}
.jp-series-card-title {
    font-size: 1.15rem;
    font-weight: 700;
    margin: 0 0 0.35rem;
}
.jp-series-card-tagline {
    font-size: 0.9rem;
    color: var(--jp-gray-500, #6b7280);
    margin: 0 0 0.75rem;
}
.jp-series-card-cta {
    font-size: 0.85rem;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
}
</style>
