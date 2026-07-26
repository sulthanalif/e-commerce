<script setup lang="ts">
import AddToCartModal, {
    type ModalProduct,
} from '@/Components/frontend/AddToCartModal.vue';
import { useWishlist } from '@/composables/useWishlist';
import LandingLayout from '@/layouts/LandingLayout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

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

// ─── Theme ────────────────────────────────────────────────────
const tc = computed(() => props.series.theme_color || '#2563eb');
const bgColor = computed(() => props.series.config?.bg_color || '#0b0c10');
const textColor = computed(() => props.series.config?.text_color || '#ffffff');
const btnColor = computed(() => props.series.config?.btn_color || tc.value);
const btnTextColor = computed(
    () => props.series.config?.btn_text_color || '#ffffff',
);

const fmtPrice = (n: number) =>
    new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(n);

const discPct = (p: Product) =>
    p.discount_type === 'percentage' && p.discount_value
        ? p.discount_value
        : null;

const isOutOfStock = (p: Product) =>
    !p.skus?.length || p.skus.every((s) => (s.stock ?? 0) <= 0);

// ─── WhatsApp CTA ─────────────────────────────────────────────
const whatsappUrl = computed(() => {
    let message = `Halo Jaya PC Jakarta,\n\nSaya tertarik dengan Series *${props.series.name}*.\n`;
    if (props.products.length) {
        message += `\nProduk yang ada di series ini:\n`;
        props.products.forEach((p, i) => {
            message += `${i + 1}. ${p.brand ? p.brand + ' - ' : ''}${p.name}\n`;
        });
    }
    message += `\nMohon info ketersediaan dan detail pemesanannya. Terima kasih!`;

    const rawPhone =
        (page.props as any).helpSupport?.whatsapp_number ||
        (page.props as any).siteHeader?.number ||
        '6281280097479';
    const clean = String(rawPhone).replace(/\D/g, '');
    const finalPhone = clean.startsWith('0') ? '62' + clean.slice(1) : clean;
    return `https://wa.me/${finalPhone}?text=${encodeURIComponent(message)}`;
});

const ctaLink = computed(() => props.series.config?.cta_link || null);
const ctaText = computed(
    () => props.series.config?.cta_text || 'Order via WhatsApp',
);
</script>

<template>
    <Head :title="`${series.name} — Jaya PC Jakarta`" />
    <LandingLayout>
        <!-- ── Hero ── -->
        <section
            class="jp-series-hero"
            :style="`background-color:${bgColor}; color:${textColor}`"
        >
            <div
                v-if="series.hero_image"
                class="jp-series-hero-bg"
                :style="`background-image:url('${series.hero_image}')`"
            ></div>
            <div
                class="jp-series-hero-glow"
                :style="`background: radial-gradient(circle, ${tc} 0%, transparent 70%)`"
            ></div>
            <div class="jp-container jp-series-hero-inner">
                <span
                    class="jp-series-badge"
                    :style="`background:${tc}22; color:${tc}; border-color:${tc}55`"
                    >Series</span
                >
                <h1 class="jp-series-hero-title">{{ series.name }}</h1>
                <p v-if="series.tagline" class="jp-series-hero-tagline">
                    {{ series.tagline }}
                </p>
                <p
                    v-if="series.hero_description"
                    class="jp-series-hero-desc"
                >
                    {{ series.hero_description }}
                </p>
                <div class="jp-series-hero-actions">
                    <Link
                        v-if="ctaLink"
                        :href="ctaLink"
                        class="jp-btn jp-btn-lg"
                        :style="`background:${btnColor}; color:${btnTextColor}`"
                    >
                        {{ ctaText }}
                    </Link>
                    <a
                        v-else
                        :href="whatsappUrl"
                        target="_blank"
                        rel="noopener"
                        class="jp-btn jp-btn-lg"
                        :style="`background:${btnColor}; color:${btnTextColor}`"
                    >
                        <i class="fa-brands fa-whatsapp"></i> {{ ctaText }}
                    </a>
                    <a
                        v-if="products.length"
                        href="#produk"
                        class="jp-btn jp-btn-lg jp-btn-outline-light"
                    >
                        Lihat Produk
                    </a>
                </div>
            </div>
        </section>

        <!-- ── Story ── -->
        <section
            v-if="series.story"
            class="jp-section jp-section-sm"
            aria-label="Tentang series"
        >
            <div class="jp-container">
                <p class="jp-series-story">{{ series.story }}</p>
            </div>
        </section>

        <!-- ── Feature Blocks ── -->
        <section
            v-if="series.feature_blocks.length"
            class="jp-section-surface jp-section-sm"
            aria-label="Fitur"
        >
            <div class="jp-container jp-series-blocks">
                <div
                    v-for="(block, i) in series.feature_blocks"
                    :key="i"
                    class="jp-series-block"
                    :class="{ 'jp-series-block--rev': block.layout === 'right' }"
                >
                    <div v-if="block.image" class="jp-series-block-media">
                        <img :src="block.image" :alt="block.title" loading="lazy" />
                    </div>
                    <div class="jp-series-block-body">
                        <h2 class="jp-series-block-title">{{ block.title }}</h2>
                        <p class="jp-series-block-desc">{{ block.description }}</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- ── Gallery ── -->
        <section
            v-if="series.gallery.length"
            class="jp-section jp-section-sm"
            aria-label="Galeri"
        >
            <div class="jp-container">
                <h2 class="jp-series-section-title">Galeri</h2>
                <div class="jp-series-gallery">
                    <a
                        v-for="(img, i) in series.gallery"
                        :key="i"
                        :href="img"
                        target="_blank"
                        rel="noopener"
                        class="jp-series-gallery-item"
                    >
                        <img :src="img" :alt="`${series.name} ${i + 1}`" loading="lazy" />
                    </a>
                </div>
            </div>
        </section>

        <!-- ── Specs ── -->
        <section
            v-if="series.specs.length"
            class="jp-section-surface jp-section-sm"
            aria-label="Spesifikasi"
        >
            <div class="jp-container">
                <h2 class="jp-series-section-title">Spesifikasi</h2>
                <table class="jp-series-specs">
                    <tbody>
                        <tr v-for="(spec, i) in series.specs" :key="i">
                            <th>{{ spec.label }}</th>
                            <td>{{ spec.value }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- ── Products ── -->
        <section
            v-if="products.length"
            id="produk"
            class="jp-section jp-section-sm"
            aria-label="Produk series"
        >
            <div class="jp-container">
                <h2 class="jp-series-section-title">Produk dalam Series Ini</h2>
                <div class="jp-product-grid" role="list">
                    <div
                        v-for="p in products"
                        :key="p.id"
                        class="jp-product-card-wrap"
                        role="listitem"
                    >
                        <article class="jp-product-card">
                            <div class="jp-product-card-img">
                                <Link :href="`/product/${p.id}`">
                                    <img
                                        :src="p.image"
                                        :alt="p.name"
                                        loading="lazy"
                                        @error="
                                            (
                                                $event.target as HTMLImageElement
                                            ).src = '/images/default.jpg'
                                        "
                                    />
                                </Link>
                                <div
                                    v-if="discPct(p)"
                                    class="jp-product-card-badges"
                                >
                                    <span class="jp-badge jp-badge-sale"
                                        >-{{ discPct(p) }}%</span
                                    >
                                </div>
                                <button
                                    class="jp-product-card-wishlist"
                                    :class="{ active: isInWishlist(p.id) }"
                                    :aria-label="
                                        isInWishlist(p.id)
                                            ? 'Hapus dari wishlist'
                                            : 'Tambah ke wishlist'
                                    "
                                    @click.prevent="
                                        toggleWishlist({
                                            id: p.id,
                                            name: p.name,
                                            price:
                                                p.discounted_price ??
                                                p.min_price,
                                            image: p.image,
                                            brand: p.brand,
                                        })
                                    "
                                >
                                    <i
                                        :class="
                                            isInWishlist(p.id)
                                                ? 'fa-solid fa-heart'
                                                : 'fa-regular fa-heart'
                                        "
                                    ></i>
                                </button>
                            </div>
                            <div class="jp-product-card-body">
                                <span class="jp-product-card-brand">{{
                                    p.brand
                                }}</span>
                                <h3 class="jp-product-card-name">
                                    <Link :href="`/product/${p.id}`">{{
                                        p.name
                                    }}</Link>
                                </h3>
                                <div class="jp-product-card-price">
                                    <span
                                        v-if="p.discounted_price"
                                        class="jp-price-original"
                                        >{{ fmtPrice(p.min_price) }}</span
                                    >
                                    <span
                                        class="jp-price"
                                        :class="{
                                            'jp-price-sale': p.discounted_price,
                                        }"
                                    >
                                        {{
                                            fmtPrice(
                                                p.discounted_price ??
                                                    p.min_price,
                                            )
                                        }}
                                    </span>
                                </div>
                            </div>
                            <div class="jp-product-card-footer">
                                <button
                                    class="jp-btn-cart"
                                    :style="`background:${btnColor}; color:${btnTextColor}`"
                                    :disabled="isOutOfStock(p)"
                                    :title="isOutOfStock(p) ? 'Stok habis' : ''"
                                    @click="
                                        p.skus?.length &&
                                        (modalProduct = {
                                            id: p.id,
                                            name: p.name,
                                            brand: p.brand,
                                            image: p.image,
                                            skus: p.skus,
                                        })
                                    "
                                >
                                    <i class="fa-solid fa-cart-plus"></i>
                                    {{
                                        isOutOfStock(p)
                                            ? 'Stok Habis'
                                            : 'Beli Sekarang'
                                    }}
                                </button>
                            </div>
                        </article>
                    </div>
                </div>
            </div>
        </section>

        <!-- ── Bottom CTA ── -->
        <section class="jp-section-sm" :style="`background:${bgColor}`">
            <div class="jp-container jp-series-cta">
                <h2 :style="`color:${textColor}`">Tertarik dengan series ini?</h2>
                <p :style="`color:${textColor}cc`">
                    Konsultasikan kebutuhanmu langsung ke tim kami via WhatsApp.
                </p>
                <a
                    :href="whatsappUrl"
                    target="_blank"
                    rel="noopener"
                    class="jp-btn jp-btn-lg"
                    :style="`background:${btnColor}; color:${btnTextColor}`"
                >
                    <i class="fa-brands fa-whatsapp"></i> Order via WhatsApp
                </a>
            </div>
        </section>
    </LandingLayout>

    <AddToCartModal :product="modalProduct" @close="modalProduct = null" />
</template>

<style scoped>
.jp-series-hero {
    position: relative;
    overflow: hidden;
    padding: 5rem 0;
}
.jp-series-hero-bg {
    position: absolute;
    inset: 0;
    background-size: cover;
    background-position: center;
    opacity: 0.35;
}
.jp-series-hero-glow {
    position: absolute;
    bottom: -30%;
    left: 50%;
    transform: translateX(-50%);
    width: 120%;
    height: 80%;
    opacity: 0.4;
    filter: blur(120px);
    pointer-events: none;
}
.jp-series-hero-inner {
    position: relative;
    z-index: 1;
    text-align: center;
    max-width: 720px;
}
.jp-series-badge {
    display: inline-block;
    padding: 0.25rem 0.9rem;
    border: 1px solid;
    border-radius: 999px;
    font-size: 0.75rem;
    font-weight: 700;
    letter-spacing: 0.1em;
    text-transform: uppercase;
    margin-bottom: 1rem;
}
.jp-series-hero-title {
    font-size: clamp(2rem, 5vw, 3.5rem);
    font-weight: 800;
    line-height: 1.1;
    text-transform: uppercase;
    margin: 0 0 0.75rem;
}
.jp-series-hero-tagline {
    font-size: 1.25rem;
    font-weight: 600;
    opacity: 0.9;
    margin: 0 0 0.75rem;
}
.jp-series-hero-desc {
    font-size: 1rem;
    opacity: 0.75;
    margin: 0 auto 1.75rem;
    max-width: 560px;
}
.jp-series-hero-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 0.75rem;
    justify-content: center;
}
.jp-btn-outline-light {
    background: transparent;
    border: 1.5px solid rgba(255, 255, 255, 0.4);
    color: #fff;
}
.jp-series-story {
    max-width: 760px;
    margin: 0 auto;
    text-align: center;
    font-size: 1.05rem;
    line-height: 1.8;
    color: var(--jp-gray-600);
    white-space: pre-line;
}
.jp-series-section-title {
    font-size: clamp(1.4rem, 3vw, 2rem);
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: -0.02em;
    margin: 0 0 1.75rem;
    text-align: center;
}
.jp-series-blocks {
    display: flex;
    flex-direction: column;
    gap: 3rem;
}
.jp-series-block {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 2.5rem;
    align-items: center;
}
.jp-series-block--rev .jp-series-block-media {
    order: 2;
}
.jp-series-block-media img {
    width: 100%;
    border-radius: var(--jp-radius-xl, 16px);
    object-fit: cover;
    aspect-ratio: 4 / 3;
}
.jp-series-block-title {
    font-size: 1.5rem;
    font-weight: 800;
    margin: 0 0 0.75rem;
}
.jp-series-block-desc {
    font-size: 1rem;
    line-height: 1.75;
    color: var(--jp-gray-600);
    white-space: pre-line;
}
.jp-series-gallery {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
    gap: 1rem;
}
.jp-series-gallery-item img {
    width: 100%;
    aspect-ratio: 1 / 1;
    object-fit: cover;
    border-radius: 12px;
    transition: transform 0.2s;
}
.jp-series-gallery-item:hover img {
    transform: scale(1.03);
}
.jp-series-specs {
    width: 100%;
    max-width: 720px;
    margin: 0 auto;
    border-collapse: collapse;
    background: #fff;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06);
}
.jp-series-specs th,
.jp-series-specs td {
    padding: 0.85rem 1.25rem;
    text-align: left;
    border-bottom: 1px solid var(--jp-border-color, #e5e7eb);
    font-size: 0.95rem;
}
.jp-series-specs th {
    width: 40%;
    font-weight: 600;
    color: var(--jp-gray-700, #374151);
    background: var(--jp-bg-surface, #f9fafb);
}
.jp-series-cta {
    text-align: center;
}
.jp-series-cta h2 {
    font-size: clamp(1.4rem, 3vw, 2rem);
    font-weight: 800;
    margin: 0 0 0.5rem;
}
.jp-series-cta p {
    margin: 0 0 1.5rem;
}
@media (max-width: 768px) {
    .jp-series-block {
        grid-template-columns: 1fr;
        gap: 1.25rem;
    }
    .jp-series-block--rev .jp-series-block-media {
        order: 0;
    }
}
</style>
