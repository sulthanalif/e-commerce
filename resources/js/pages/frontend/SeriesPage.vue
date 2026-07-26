<script setup lang="ts">
import AddToCartModal, {
    type ModalProduct,
} from '@/Components/frontend/AddToCartModal.vue';
import { useWishlist } from '@/composables/useWishlist';
import LandingLayout from '@/layouts/LandingLayout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

interface ProductSku {
    id: string;
    sku_code: string;
    price: number;
    original_price: number | null;
    stock: number;
    attributes: { name: string; value: string }[];
}
interface Product {
    id: string;
    sku_id?: string;
    name: string;
    slug: string;
    brand: string;
    image: string;
    min_price: number;
    discount_type?: string | null;
    discount_value?: number | null;
    discounted_price?: number | null;
    skus?: ProductSku[];
}
interface FeatureBlock {
    title: string;
    description: string;
    layout: 'left' | 'right';
    image: string | null;
}
interface SeriesData {
    name: string;
    slug: string;
    tagline: string | null;
    hero_description: string | null;
    story: string | null;
    theme_color: string;
    hero_image: string | null;
    config: Record<string, any>;
    feature_blocks: FeatureBlock[];
    gallery: string[];
    specs: { label: string; value: string }[];
}

const props = defineProps<{ series: SeriesData; products: Product[] }>();

const page = usePage();
const { toggleItem: toggleWishlist, isInWishlist } = useWishlist();
const modalProduct = ref<ModalProduct | null>(null);

// ─── Theme (single accent) ────────────────────────────────────
const tc = computed(() => props.series.theme_color || '#2563eb');
const rootStyle = computed(() => ({
    '--accent': tc.value,
    '--accent-ink': props.series.config?.btn_text_color || '#ffffff',
}));

const fmtPrice = (n: number) =>
    new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(n);

const discPct = (p: Product) =>
    p.discount_type === 'percentage' && p.discount_value
        ? Math.round(p.discount_value)
        : null;

const isOutOfStock = (p: Product) =>
    !p.skus?.length || p.skus.every((s) => (s.stock ?? 0) <= 0);

const productCount = computed(() => props.products.length);
const featureCount = computed(() => props.series.feature_blocks.length);

// ─── WhatsApp CTA ─────────────────────────────────────────────
const whatsappUrl = computed(() => {
    let message = `Halo Jaya PC Jakarta,\n\nSaya tertarik dengan Series *${props.series.name}*.\n`;
    if (props.products.length) {
        message += `\nProduk di series ini:\n`;
        props.products.forEach((p, i) => {
            message += `${i + 1}. ${p.brand ? p.brand + ' ' : ''}${p.name}\n`;
        });
    }
    message += `\nMohon info ketersediaan dan detail pemesanannya. Terima kasih.`;

    const rawPhone =
        (page.props as any).helpSupport?.whatsapp_number ||
        (page.props as any).siteHeader?.number ||
        '6281280097479';
    const clean = String(rawPhone).replace(/\D/g, '');
    const finalPhone = clean.startsWith('0') ? '62' + clean.slice(1) : clean;
    return `https://wa.me/${finalPhone}?text=${encodeURIComponent(message)}`;
});

const ctaLink = computed(() => props.series.config?.cta_link || null);
const ctaText = computed(() => props.series.config?.cta_text || 'Order via WhatsApp');

const openModal = (p: Product) => {
    if (!p.skus?.length) return;
    modalProduct.value = {
        id: p.id,
        name: p.name,
        brand: p.brand,
        image: p.image,
        skus: p.skus,
    };
};

// ─── Scroll reveal (native IntersectionObserver, reduced-motion aware) ──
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
        { threshold: 0.15, rootMargin: '0px 0px -8% 0px' },
    );
    targets.forEach((t) => observer!.observe(t));
});

onBeforeUnmount(() => observer?.disconnect());
</script>

<template>
    <Head :title="`${series.name} — Jaya PC Jakarta`" />
    <LandingLayout>
        <div ref="root" class="series" :style="rootStyle">
            <!-- grain overlay -->
            <div class="series-grain" aria-hidden="true"></div>

            <!-- ── Hero ── -->
            <header class="series-hero">
                <div class="series-hero-glow" aria-hidden="true"></div>
                <div class="series-hero-glow series-hero-glow--2" aria-hidden="true"></div>

                <div class="series-shell" :class="{ 'series-hero-split': series.hero_image }">
                    <div class="series-hero-copy">
                        <span class="series-eyebrow">
                            <span class="series-eyebrow-dot"></span> Series
                        </span>
                        <h1 class="series-hero-title">{{ series.name }}</h1>
                        <p v-if="series.tagline" class="series-hero-tagline">
                            {{ series.tagline }}
                        </p>
                        <p v-if="series.hero_description" class="series-hero-desc">
                            {{ series.hero_description }}
                        </p>

                        <div class="series-hero-actions">
                            <Link
                                v-if="ctaLink"
                                :href="ctaLink"
                                class="series-btn series-btn--primary"
                            >
                                {{ ctaText }}
                                <span class="series-btn-icon">
                                    <i class="fa-solid fa-arrow-right"></i>
                                </span>
                            </Link>
                            <a
                                v-else
                                :href="whatsappUrl"
                                target="_blank"
                                rel="noopener"
                                class="series-btn series-btn--primary"
                            >
                                <i class="fa-brands fa-whatsapp"></i>
                                {{ ctaText }}
                                <span class="series-btn-icon">
                                    <i class="fa-solid fa-arrow-right"></i>
                                </span>
                            </a>
                            <a
                                v-if="productCount"
                                href="#produk"
                                class="series-btn series-btn--ghost"
                            >
                                Lihat {{ productCount }} produk
                            </a>
                        </div>
                    </div>

                    <div v-if="series.hero_image" class="series-hero-media">
                        <div class="series-hero-frame">
                            <img
                                :src="series.hero_image"
                                :alt="`Visual ${series.name}`"
                                loading="eager"
                            />
                        </div>
                    </div>
                </div>
            </header>

            <!-- ── Story ── -->
            <section v-if="series.story" class="series-section">
                <div class="series-shell series-shell--narrow">
                    <p class="series-story reveal">{{ series.story }}</p>
                </div>
            </section>

            <!-- ── Feature Blocks ── -->
            <section v-if="featureCount" class="series-section">
                <div class="series-shell series-feature-list">
                    <template v-for="(block, i) in series.feature_blocks" :key="i">
                        <!-- With image: asymmetric split -->
                        <article
                            v-if="block.image"
                            class="series-feature reveal"
                            :class="{ 'series-feature--rev': block.layout === 'right' }"
                        >
                            <div class="series-feature-media">
                                <div class="series-hero-frame">
                                    <img :src="block.image" :alt="block.title" loading="lazy" />
                                </div>
                            </div>
                            <div class="series-feature-body">
                                <span class="series-feature-index">
                                    {{ String(i + 1).padStart(2, '0') }}
                                </span>
                                <h2 class="series-feature-title">{{ block.title }}</h2>
                                <p class="series-feature-desc">{{ block.description }}</p>
                            </div>
                        </article>

                        <!-- Without image: centered statement (breaks the zigzag rhythm) -->
                        <article v-else class="series-statement reveal">
                            <span class="series-feature-index">
                                {{ String(i + 1).padStart(2, '0') }}
                            </span>
                            <h2 class="series-statement-title">{{ block.title }}</h2>
                            <p class="series-statement-desc">{{ block.description }}</p>
                        </article>
                    </template>
                </div>
            </section>

            <!-- ── Gallery (masonry) ── -->
            <section v-if="series.gallery.length" class="series-section">
                <div class="series-shell">
                    <div class="series-head reveal">
                        <h2 class="series-head-title">Galeri</h2>
                    </div>
                    <div class="series-gallery">
                        <a
                            v-for="(img, i) in series.gallery"
                            :key="i"
                            :href="img"
                            target="_blank"
                            rel="noopener"
                            class="series-gallery-item reveal"
                        >
                            <img :src="img" :alt="`${series.name} ${i + 1}`" loading="lazy" />
                        </a>
                    </div>
                </div>
            </section>

            <!-- ── Specs (tile grid, not a bordered table) ── -->
            <section v-if="series.specs.length" class="series-section">
                <div class="series-shell">
                    <div class="series-head reveal">
                        <h2 class="series-head-title">Spesifikasi</h2>
                    </div>
                    <div class="series-specs">
                        <div
                            v-for="(spec, i) in series.specs"
                            :key="i"
                            class="series-spec reveal"
                        >
                            <span class="series-spec-label">{{ spec.label }}</span>
                            <span class="series-spec-value">{{ spec.value }}</span>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ── Products ── -->
            <section v-if="productCount" id="produk" class="series-section">
                <div class="series-shell">
                    <div class="series-head reveal">
                        <h2 class="series-head-title">Produk dalam series</h2>
                        <p class="series-head-sub">
                            {{ productCount }} produk pilihan yang melengkapi build ini.
                        </p>
                    </div>
                    <div class="series-grid">
                        <article
                            v-for="p in products"
                            :key="p.id"
                            class="series-prod reveal"
                        >
                            <div class="series-prod-media">
                                <Link :href="`/product/${p.id}`" class="series-prod-imglink">
                                    <img
                                        :src="p.image"
                                        :alt="p.name"
                                        loading="lazy"
                                        @error="(e) => ((e.target as HTMLImageElement).src = '/images/default.jpg')"
                                    />
                                </Link>
                                <span v-if="discPct(p)" class="series-prod-badge">
                                    -{{ discPct(p) }}%
                                </span>
                                <button
                                    class="series-prod-wish"
                                    :class="{ 'is-active': isInWishlist(p.id) }"
                                    :aria-label="isInWishlist(p.id) ? 'Hapus dari wishlist' : 'Tambah ke wishlist'"
                                    @click.prevent="
                                        toggleWishlist({
                                            id: p.id,
                                            name: p.name,
                                            price: p.discounted_price ?? p.min_price,
                                            image: p.image,
                                            brand: p.brand,
                                        })
                                    "
                                >
                                    <i :class="isInWishlist(p.id) ? 'fa-solid fa-heart' : 'fa-regular fa-heart'"></i>
                                </button>
                            </div>
                            <div class="series-prod-body">
                                <span v-if="p.brand" class="series-prod-brand">{{ p.brand }}</span>
                                <h3 class="series-prod-name">
                                    <Link :href="`/product/${p.id}`">{{ p.name }}</Link>
                                </h3>
                                <div class="series-prod-price">
                                    <span
                                        v-if="p.discounted_price"
                                        class="series-prod-price-was"
                                        >{{ fmtPrice(p.min_price) }}</span
                                    >
                                    <span class="series-prod-price-now">
                                        {{ fmtPrice(p.discounted_price ?? p.min_price) }}
                                    </span>
                                </div>
                                <button
                                    class="series-prod-buy"
                                    :disabled="isOutOfStock(p)"
                                    :title="isOutOfStock(p) ? 'Stok habis' : ''"
                                    @click="openModal(p)"
                                >
                                    <i class="fa-solid fa-cart-plus"></i>
                                    {{ isOutOfStock(p) ? 'Stok Habis' : 'Beli Sekarang' }}
                                </button>
                            </div>
                        </article>
                    </div>
                </div>
            </section>

            <!-- ── Closing CTA ── -->
            <section class="series-cta-section">
                <div class="series-cta-glow" aria-hidden="true"></div>
                <div class="series-shell series-cta reveal">
                    <h2 class="series-cta-title">Tertarik dengan series ini?</h2>
                    <p class="series-cta-desc">
                        Konsultasikan kebutuhanmu langsung ke tim kami. Kami bantu dari
                        pemilihan komponen sampai perakitan.
                    </p>
                    <a
                        :href="whatsappUrl"
                        target="_blank"
                        rel="noopener"
                        class="series-btn series-btn--primary series-btn--lg"
                    >
                        <i class="fa-brands fa-whatsapp"></i>
                        Order via WhatsApp
                        <span class="series-btn-icon">
                            <i class="fa-solid fa-arrow-right"></i>
                        </span>
                    </a>
                    <Link href="/series" class="series-cta-back">
                        Lihat semua series
                    </Link>
                </div>
            </section>
        </div>
    </LandingLayout>

    <AddToCartModal :product="modalProduct" @close="modalProduct = null" />
</template>

<style scoped>
/* ── Palette (theme-locked dark, single accent = --accent) ── */
.series {
    --ink: #f4f5f7;
    --muted: #9aa0aa;
    --bg: #0a0b0f;
    --surface: rgba(255, 255, 255, 0.04);
    --hairline: rgba(255, 255, 255, 0.09);
    position: relative;
    background: var(--bg);
    color: var(--ink);
    overflow: clip;
    font-feature-settings: 'ss01';
}

.series-grain {
    position: fixed;
    inset: 0;
    z-index: 1;
    pointer-events: none;
    opacity: 0.5;
    mix-blend-mode: overlay;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='140' height='140'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='2'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='0.5'/%3E%3C/svg%3E");
}

.series-shell {
    width: 100%;
    max-width: 1200px;
    margin: 0 auto;
    padding-inline: 1.5rem;
    position: relative;
    z-index: 2;
}
.series-shell--narrow {
    max-width: 760px;
}

/* ── Buttons ── */
.series-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.6rem;
    padding: 0.85rem 1.35rem;
    border-radius: 999px;
    font-weight: 600;
    font-size: 0.95rem;
    text-decoration: none;
    cursor: pointer;
    border: 1px solid transparent;
    transition:
        transform 0.5s cubic-bezier(0.32, 0.72, 0, 1),
        box-shadow 0.5s cubic-bezier(0.32, 0.72, 0, 1),
        background 0.3s ease;
}
.series-btn:active {
    transform: scale(0.97);
}
.series-btn--primary {
    background: var(--accent);
    color: var(--accent-ink);
    box-shadow: 0 10px 30px -8px color-mix(in srgb, var(--accent) 60%, transparent);
}
.series-btn--primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 18px 44px -10px color-mix(in srgb, var(--accent) 70%, transparent);
}
.series-btn--ghost {
    background: rgba(255, 255, 255, 0.04);
    border-color: var(--hairline);
    color: var(--ink);
}
.series-btn--ghost:hover {
    background: rgba(255, 255, 255, 0.09);
    transform: translateY(-2px);
}
.series-btn--lg {
    padding: 1rem 1.6rem;
    font-size: 1.05rem;
}
.series-btn-icon {
    display: grid;
    place-items: center;
    width: 1.6rem;
    height: 1.6rem;
    border-radius: 999px;
    background: rgba(0, 0, 0, 0.18);
    font-size: 0.7rem;
    transition: transform 0.5s cubic-bezier(0.32, 0.72, 0, 1);
}
.series-btn:hover .series-btn-icon {
    transform: translateX(3px);
}

/* ── Hero ── */
.series-hero {
    position: relative;
    padding-block: clamp(4.5rem, 9vw, 8rem) clamp(3.5rem, 7vw, 6rem);
    isolation: isolate;
}
.series-hero-glow {
    position: absolute;
    z-index: 0;
    width: 60rem;
    height: 60rem;
    max-width: 120vw;
    top: -32rem;
    left: 50%;
    transform: translateX(-50%);
    background: radial-gradient(circle, color-mix(in srgb, var(--accent) 55%, transparent) 0%, transparent 62%);
    opacity: 0.55;
    filter: blur(30px);
    pointer-events: none;
}
.series-hero-glow--2 {
    top: auto;
    bottom: -34rem;
    left: 15%;
    width: 40rem;
    height: 40rem;
    opacity: 0.28;
}

.series-hero-split {
    display: grid;
    gap: clamp(2rem, 5vw, 4rem);
    align-items: center;
}
@media (min-width: 900px) {
    .series-hero-split {
        grid-template-columns: 1.05fr 0.95fr;
    }
}

.series-eyebrow {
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
    backdrop-filter: blur(8px);
}
.series-eyebrow-dot {
    width: 6px;
    height: 6px;
    border-radius: 999px;
    background: var(--accent);
    box-shadow: 0 0 10px var(--accent);
}

.series-hero-title {
    margin: 1.25rem 0 0;
    font-size: clamp(2.6rem, 6.5vw, 4.75rem);
    line-height: 1.02;
    font-weight: 800;
    letter-spacing: -0.03em;
    text-wrap: balance;
    background: linear-gradient(180deg, #fff 30%, color-mix(in srgb, var(--ink) 55%, transparent));
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
}
.series-hero-tagline {
    margin: 1rem 0 0;
    font-size: clamp(1.1rem, 2vw, 1.4rem);
    font-weight: 600;
    color: var(--accent);
    letter-spacing: -0.01em;
}
.series-hero-desc {
    margin: 1.1rem 0 0;
    max-width: 46ch;
    font-size: 1.05rem;
    line-height: 1.7;
    color: var(--muted);
    text-wrap: pretty;
}
.series-hero-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 0.85rem;
    margin-top: 2rem;
}

/* nested-bezel media frame */
.series-hero-frame {
    padding: 0.5rem;
    background: rgba(255, 255, 255, 0.05);
    border: 1px solid var(--hairline);
    border-radius: 1.75rem;
    box-shadow:
        inset 0 1px 0 rgba(255, 255, 255, 0.12),
        0 40px 80px -30px color-mix(in srgb, var(--accent) 45%, #000);
}
.series-hero-frame img {
    display: block;
    width: 100%;
    aspect-ratio: 4 / 3;
    object-fit: cover;
    border-radius: 1.35rem;
}

/* ── Sections ── */
.series-section {
    position: relative;
    z-index: 2;
    padding-block: clamp(3.5rem, 7vw, 6.5rem);
}
.series-head {
    max-width: 640px;
    margin-bottom: clamp(2rem, 4vw, 3.25rem);
}
.series-head-title {
    font-size: clamp(1.7rem, 3.6vw, 2.6rem);
    font-weight: 800;
    letter-spacing: -0.025em;
    margin: 0;
    color: var(--ink);
}
.series-head-sub {
    margin: 0.6rem 0 0;
    color: var(--muted);
    font-size: 1.02rem;
    line-height: 1.6;
}

/* Story */
.series-story {
    font-size: clamp(1.25rem, 2.6vw, 1.7rem);
    line-height: 1.6;
    font-weight: 500;
    letter-spacing: -0.01em;
    color: color-mix(in srgb, var(--ink) 88%, transparent);
    text-wrap: pretty;
    white-space: pre-line;
}

/* Feature blocks */
.series-feature-list {
    display: flex;
    flex-direction: column;
    gap: clamp(3rem, 6vw, 5.5rem);
}
.series-feature {
    display: grid;
    gap: clamp(1.75rem, 4vw, 3.5rem);
    align-items: center;
}
@media (min-width: 860px) {
    .series-feature {
        grid-template-columns: 1fr 1fr;
    }
    .series-feature--rev .series-feature-media {
        order: 2;
    }
}
.series-feature-index,
.series-statement .series-feature-index {
    display: inline-block;
    font-size: 0.8rem;
    font-weight: 700;
    letter-spacing: 0.1em;
    color: var(--accent);
    margin-bottom: 0.75rem;
}
.series-feature-title {
    font-size: clamp(1.5rem, 3vw, 2.1rem);
    font-weight: 800;
    letter-spacing: -0.02em;
    margin: 0 0 0.75rem;
    line-height: 1.15;
    color: var(--ink);
}
.series-feature-desc {
    color: var(--muted);
    font-size: 1.05rem;
    line-height: 1.75;
    max-width: 52ch;
    white-space: pre-line;
}

/* Statement (image-less block) */
.series-statement {
    text-align: center;
    max-width: 720px;
    margin-inline: auto;
    padding: clamp(2rem, 4vw, 3rem);
    border: 1px solid var(--hairline);
    border-radius: 1.75rem;
    background: linear-gradient(180deg, var(--surface), transparent);
}
.series-statement-title {
    font-size: clamp(1.6rem, 3.4vw, 2.4rem);
    font-weight: 800;
    letter-spacing: -0.025em;
    margin: 0 0 0.85rem;
    text-wrap: balance;
    color: var(--ink);
}
.series-statement-desc {
    color: var(--muted);
    font-size: 1.08rem;
    line-height: 1.75;
    max-width: 56ch;
    margin-inline: auto;
    white-space: pre-line;
}

/* Gallery masonry */
.series-gallery {
    columns: 3 220px;
    column-gap: 1rem;
}
.series-gallery-item {
    display: block;
    margin-bottom: 1rem;
    border-radius: 1rem;
    overflow: hidden;
    border: 1px solid var(--hairline);
    break-inside: avoid;
}
.series-gallery-item img {
    display: block;
    width: 100%;
    transition: transform 0.6s cubic-bezier(0.32, 0.72, 0, 1);
}
.series-gallery-item:hover img {
    transform: scale(1.04);
}

/* Specs tiles */
.series-specs {
    display: grid;
    gap: 1rem;
    grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
}
.series-spec {
    padding: 1.25rem 1.35rem;
    border-radius: 1.1rem;
    background: var(--surface);
    border: 1px solid var(--hairline);
    display: flex;
    flex-direction: column;
    gap: 0.4rem;
}
.series-spec-label {
    font-size: 0.72rem;
    font-weight: 600;
    letter-spacing: 0.14em;
    text-transform: uppercase;
    color: var(--muted);
}
.series-spec-value {
    font-size: 1.15rem;
    font-weight: 700;
    letter-spacing: -0.01em;
    color: var(--ink);
}

/* Product grid */
.series-grid {
    display: grid;
    gap: 1.25rem;
    grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
}
.series-prod {
    display: flex;
    flex-direction: column;
    border-radius: 1.35rem;
    background: var(--surface);
    border: 1px solid var(--hairline);
    overflow: hidden;
    transition:
        transform 0.5s cubic-bezier(0.32, 0.72, 0, 1),
        border-color 0.3s ease,
        box-shadow 0.5s cubic-bezier(0.32, 0.72, 0, 1);
}
.series-prod:hover {
    transform: translateY(-4px);
    border-color: color-mix(in srgb, var(--accent) 45%, var(--hairline));
    box-shadow: 0 26px 50px -24px color-mix(in srgb, var(--accent) 55%, #000);
}
.series-prod-media {
    position: relative;
    aspect-ratio: 1 / 1;
    background: #fff;
}
.series-prod-imglink {
    display: block;
    height: 100%;
}
.series-prod-media img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    padding: 1.1rem;
}
.series-prod-badge {
    position: absolute;
    top: 0.75rem;
    left: 0.75rem;
    background: var(--accent);
    color: var(--accent-ink);
    font-size: 0.72rem;
    font-weight: 700;
    padding: 0.2rem 0.55rem;
    border-radius: 0.5rem;
}
.series-prod-wish {
    position: absolute;
    top: 0.6rem;
    right: 0.6rem;
    width: 2.2rem;
    height: 2.2rem;
    display: grid;
    place-items: center;
    border-radius: 999px;
    border: none;
    cursor: pointer;
    background: rgba(10, 11, 15, 0.55);
    color: #fff;
    backdrop-filter: blur(6px);
    transition: transform 0.3s ease, background 0.3s ease;
}
.series-prod-wish:hover {
    transform: scale(1.08);
}
.series-prod-wish.is-active {
    color: #ff4d6d;
}
.series-prod-body {
    display: flex;
    flex-direction: column;
    gap: 0.35rem;
    padding: 1rem 1.1rem 1.15rem;
    flex: 1;
}
.series-prod-brand {
    font-size: 0.7rem;
    font-weight: 700;
    letter-spacing: 0.1em;
    text-transform: uppercase;
    color: var(--accent);
}
.series-prod-name {
    font-size: 0.98rem;
    font-weight: 600;
    line-height: 1.35;
    margin: 0;
}
.series-prod-name a {
    color: var(--ink);
    text-decoration: none;
}
.series-prod-name a:hover {
    color: var(--accent);
}
.series-prod-price {
    display: flex;
    flex-direction: column;
    margin-top: auto;
    padding-top: 0.5rem;
}
.series-prod-price-was {
    font-size: 0.8rem;
    color: var(--muted);
    text-decoration: line-through;
}
.series-prod-price-now {
    font-size: 1.2rem;
    font-weight: 800;
    letter-spacing: -0.01em;
}
.series-prod-buy {
    margin-top: 0.85rem;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    width: 100%;
    padding: 0.7rem;
    border-radius: 0.85rem;
    border: 1px solid var(--hairline);
    background: rgba(255, 255, 255, 0.05);
    color: var(--ink);
    font-weight: 600;
    font-size: 0.9rem;
    cursor: pointer;
    transition: background 0.3s ease, transform 0.3s ease;
}
.series-prod-buy:hover:not(:disabled) {
    background: var(--accent);
    color: var(--accent-ink);
    border-color: transparent;
}
.series-prod-buy:active:not(:disabled) {
    transform: scale(0.98);
}
.series-prod-buy:disabled {
    opacity: 0.4;
    cursor: not-allowed;
}

/* Closing CTA */
.series-cta-section {
    position: relative;
    z-index: 2;
    padding-block: clamp(4rem, 8vw, 7rem);
    text-align: center;
    isolation: isolate;
}
.series-cta-glow {
    position: absolute;
    inset: 0;
    z-index: -1;
    background: radial-gradient(circle at 50% 120%, color-mix(in srgb, var(--accent) 40%, transparent) 0%, transparent 55%);
    opacity: 0.6;
    pointer-events: none;
}
.series-cta-title {
    font-size: clamp(1.8rem, 4vw, 2.8rem);
    font-weight: 800;
    letter-spacing: -0.03em;
    margin: 0;
    text-wrap: balance;
    color: var(--ink);
}
.series-cta-desc {
    margin: 1rem auto 2rem;
    max-width: 52ch;
    color: var(--muted);
    font-size: 1.08rem;
    line-height: 1.7;
}
.series-cta-back {
    display: block;
    margin-top: 1.5rem;
    color: var(--muted);
    font-size: 0.9rem;
    text-decoration: none;
    transition: color 0.3s ease;
}
.series-cta-back:hover {
    color: var(--ink);
}

/* ── Scroll reveal ── */
.reveal-ready .reveal {
    opacity: 0;
    transform: translateY(26px);
    transition:
        opacity 0.8s cubic-bezier(0.16, 1, 0.3, 1),
        transform 0.8s cubic-bezier(0.16, 1, 0.3, 1);
    will-change: transform, opacity;
}
.reveal-ready .reveal.is-in {
    opacity: 1;
    transform: none;
}

@media (prefers-reduced-motion: reduce) {
    .series-btn,
    .series-prod,
    .series-gallery-item img,
    .reveal-ready .reveal {
        transition: none !important;
        transform: none !important;
    }
    .reveal-ready .reveal {
        opacity: 1 !important;
    }
}
</style>
