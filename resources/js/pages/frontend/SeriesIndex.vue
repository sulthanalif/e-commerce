<script setup lang="ts">
import LandingLayout from '@/layouts/LandingLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted, ref } from 'vue';

interface SeriesItem {
    name: string;
    slug: string;
    tagline: string | null;
    theme_color: string;
    hero_image: string | null;
    products: number;
}

defineProps<{ series: SeriesItem[] }>();

const root = ref<HTMLElement | null>(null);
let observer: IntersectionObserver | null = null;

onMounted(() => {
    const el = root.value;
    if (!el) return;
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    el.classList.add('reveal-ready');
    const targets = Array.from(el.querySelectorAll<HTMLElement>('.reveal'));
    if (reduce || !('IntersectionObserver' in window)) {
        targets.forEach((t) => t.classList.add('is-in'));
        return;
    }
    observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-in');
                    observer?.unobserve(entry.target);
                }
            });
        },
        { threshold: 0.15, rootMargin: '0px 0px -6% 0px' },
    );
    targets.forEach((t) => observer!.observe(t));
});
onBeforeUnmount(() => observer?.disconnect());
</script>

<template>
    <Head title="Series & Portfolio — Jaya PC Jakarta" />
    <LandingLayout>
        <div ref="root" class="sx">
            <div class="sx-grain" aria-hidden="true"></div>

            <header class="sx-hero">
                <div class="sx-hero-glow" aria-hidden="true"></div>
                <div class="sx-shell">
                    <span class="sx-eyebrow">
                        <span class="sx-eyebrow-dot"></span> Portfolio
                    </span>
                    <h1 class="sx-title">Series &amp; Portfolio</h1>
                    <p class="sx-sub">
                        Koleksi build bertema dan showcase rakitan pilihan kami. Setiap
                        series menghadirkan komponen yang dikurasi untuk kebutuhan spesifik.
                    </p>
                </div>
            </header>

            <section class="sx-section">
                <div class="sx-shell">
                    <div v-if="series.length === 0" class="sx-empty">
                        Belum ada series untuk ditampilkan.
                    </div>

                    <div v-else class="sx-grid">
                        <Link
                            v-for="s in series"
                            :key="s.slug"
                            :href="`/series/${s.slug}`"
                            class="sx-card reveal"
                            :style="{ '--accent': s.theme_color }"
                        >
                            <div class="sx-card-media">
                                <img
                                    v-if="s.hero_image"
                                    :src="s.hero_image"
                                    :alt="s.name"
                                    loading="lazy"
                                />
                                <div v-else class="sx-card-fallback" aria-hidden="true"></div>
                                <span v-if="s.products" class="sx-card-count">
                                    {{ s.products }} produk
                                </span>
                            </div>
                            <div class="sx-card-body">
                                <h3 class="sx-card-name">{{ s.name }}</h3>
                                <p v-if="s.tagline" class="sx-card-tagline">{{ s.tagline }}</p>
                                <span class="sx-card-cta">
                                    Lihat series
                                    <span class="sx-card-icon">
                                        <i class="fa-solid fa-arrow-right"></i>
                                    </span>
                                </span>
                            </div>
                        </Link>
                    </div>
                </div>
            </section>
        </div>
    </LandingLayout>
</template>

<style scoped>
.sx {
    --ink: #f4f5f7;
    --muted: #9aa0aa;
    --bg: #0a0b0f;
    --hairline: rgba(255, 255, 255, 0.09);
    position: relative;
    background: var(--bg);
    color: var(--ink);
    overflow: clip;
    min-height: 70vh;
}
.sx-grain {
    position: fixed;
    inset: 0;
    z-index: 1;
    pointer-events: none;
    opacity: 0.5;
    mix-blend-mode: overlay;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='140' height='140'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='2'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='0.5'/%3E%3C/svg%3E");
}
.sx-shell {
    width: 100%;
    max-width: 1200px;
    margin: 0 auto;
    padding-inline: 1.5rem;
    position: relative;
    z-index: 2;
}

.sx-hero {
    position: relative;
    padding-block: clamp(4rem, 8vw, 7rem) clamp(2rem, 4vw, 3rem);
    isolation: isolate;
}
.sx-hero-glow {
    position: absolute;
    z-index: 0;
    width: 50rem;
    height: 50rem;
    max-width: 120vw;
    top: -28rem;
    left: 50%;
    transform: translateX(-50%);
    background: radial-gradient(circle, rgba(37, 99, 235, 0.5) 0%, transparent 62%);
    opacity: 0.5;
    filter: blur(30px);
    pointer-events: none;
}
.sx-eyebrow {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.35rem 0.85rem;
    border: 1px solid var(--hairline);
    background: rgba(255, 255, 255, 0.04);
    border-radius: 999px;
    font-size: 0.7rem;
    font-weight: 600;
    letter-spacing: 0.22em;
    text-transform: uppercase;
    color: var(--muted);
}
.sx-eyebrow-dot {
    width: 6px;
    height: 6px;
    border-radius: 999px;
    background: #2563eb;
    box-shadow: 0 0 10px #2563eb;
}
.sx-title {
    margin: 1.25rem 0 0;
    font-size: clamp(2.4rem, 5.5vw, 4rem);
    line-height: 1.03;
    font-weight: 800;
    letter-spacing: -0.03em;
    background: linear-gradient(180deg, #fff 40%, rgba(244, 245, 247, 0.55));
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
}
.sx-sub {
    margin: 1.1rem 0 0;
    max-width: 56ch;
    color: var(--muted);
    font-size: 1.05rem;
    line-height: 1.7;
}

.sx-section {
    position: relative;
    z-index: 2;
    padding-block: clamp(2.5rem, 5vw, 4rem) clamp(4rem, 8vw, 6rem);
}
.sx-empty {
    padding: 4rem 1rem;
    text-align: center;
    color: var(--muted);
    border: 1px dashed var(--hairline);
    border-radius: 1.25rem;
}
.sx-grid {
    display: grid;
    gap: 1.5rem;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
}

.sx-card {
    display: flex;
    flex-direction: column;
    border-radius: 1.5rem;
    overflow: hidden;
    background: rgba(255, 255, 255, 0.04);
    border: 1px solid var(--hairline);
    text-decoration: none;
    color: var(--ink);
    transition:
        transform 0.5s cubic-bezier(0.32, 0.72, 0, 1),
        border-color 0.3s ease,
        box-shadow 0.5s cubic-bezier(0.32, 0.72, 0, 1);
}
.sx-card:hover {
    transform: translateY(-5px);
    border-color: color-mix(in srgb, var(--accent) 50%, var(--hairline));
    box-shadow: 0 30px 60px -28px color-mix(in srgb, var(--accent) 60%, #000);
}
.sx-card-media {
    position: relative;
    aspect-ratio: 16 / 10;
    overflow: hidden;
}
.sx-card-media img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.6s cubic-bezier(0.32, 0.72, 0, 1);
}
.sx-card:hover .sx-card-media img {
    transform: scale(1.05);
}
.sx-card-fallback {
    width: 100%;
    height: 100%;
    background:
        radial-gradient(circle at 30% 20%, color-mix(in srgb, var(--accent) 55%, transparent), transparent 60%),
        linear-gradient(135deg, color-mix(in srgb, var(--accent) 40%, #0a0b0f), #0a0b0f);
}
.sx-card-count {
    position: absolute;
    top: 0.85rem;
    left: 0.85rem;
    background: rgba(10, 11, 15, 0.6);
    backdrop-filter: blur(6px);
    border: 1px solid var(--hairline);
    color: #fff;
    font-size: 0.7rem;
    font-weight: 600;
    padding: 0.25rem 0.65rem;
    border-radius: 999px;
}
.sx-card-body {
    padding: 1.35rem 1.4rem 1.5rem;
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
    flex: 1;
}
.sx-card-name {
    font-size: 1.25rem;
    font-weight: 800;
    letter-spacing: -0.02em;
    margin: 0;
    color: var(--ink);
}
.sx-card-tagline {
    color: var(--muted);
    font-size: 0.95rem;
    line-height: 1.5;
    margin: 0;
}
.sx-card-cta {
    display: inline-flex;
    align-items: center;
    gap: 0.55rem;
    margin-top: auto;
    padding-top: 0.75rem;
    font-size: 0.9rem;
    font-weight: 600;
    color: var(--accent);
}
.sx-card-icon {
    display: grid;
    place-items: center;
    width: 1.5rem;
    height: 1.5rem;
    border-radius: 999px;
    background: color-mix(in srgb, var(--accent) 18%, transparent);
    font-size: 0.65rem;
    transition: transform 0.5s cubic-bezier(0.32, 0.72, 0, 1);
}
.sx-card:hover .sx-card-icon {
    transform: translateX(3px);
}

.reveal-ready .reveal {
    opacity: 0;
    transform: translateY(24px);
    transition:
        opacity 0.7s cubic-bezier(0.16, 1, 0.3, 1),
        transform 0.7s cubic-bezier(0.16, 1, 0.3, 1);
}
.reveal-ready .reveal.is-in {
    opacity: 1;
    transform: none;
}
@media (prefers-reduced-motion: reduce) {
    .sx-card,
    .sx-card-media img,
    .reveal-ready .reveal {
        transition: none !important;
        transform: none !important;
    }
    .reveal-ready .reveal {
        opacity: 1 !important;
    }
}
</style>
