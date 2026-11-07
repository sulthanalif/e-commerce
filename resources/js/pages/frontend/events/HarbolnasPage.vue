<script setup lang="ts">
import AddToCartModal, {
    type ModalProduct,
} from '@/Components/frontend/AddToCartModal.vue';
import { useWishlist } from '@/composables/useWishlist';
import LandingLayout from '@/layouts/LandingLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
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
    image: string;
    min_price: number;
    discount_type?: string | null;
    discount_value?: number | null;
    discounted_price?: number | null;
    skus?: ProductSku[];
}
interface EventData {
    id: string;
    name: string;
    slug: string;
    type: string;
    headline: string | null;
    subheadline: string | null;
    theme_color: string;
    banner_image: string | null;
    start_date: string | null;
    end_date: string | null;
    config: Record<string, any>;
}

const props = defineProps<{ event: EventData; products: Product[] }>();
const { toggleItem: toggleWishlist, isInWishlist } = useWishlist();
const modalProduct = ref<ModalProduct | null>(null);

const tc = computed(() => props.event.theme_color || '#7c3aed');
const textColor = computed(() => props.event.config?.text_color || '#ffffff');
const bgColor = computed(() => props.event.config?.bg_color || tc.value);
const btnColor = computed(() => props.event.config?.btn_color || '#ffffff');
const btnTextColor = computed(
    () => props.event.config?.btn_text_color || tc.value,
);

const badge = computed(() => props.event.config?.badge_text || '6.6');
const sub = computed(
    () =>
        props.event.config?.celebration_subtitle ||
        'Hari Belanja Online Nasional',
);

const fmtPrice = (n: number) =>
    new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(n);

// Dari harga asli vs harga akhir, jadi diskon Rp juga dapat badge.
const discPct = (p: Product) =>
    p.discounted_price && p.discounted_price < p.min_price
        ? Math.max(1, Math.round((1 - p.discounted_price / p.min_price) * 100))
        : null;

const isOutOfStock = (p: Product) =>
    !p.skus?.length || p.skus.every((s) => (s.stock ?? 0) <= 0);

// Decorative dots
const dots = Array.from({ length: 18 }).map((_, i) => ({
    id: i,
    w: [8, 12, 16, 24][i % 4],
    h: [8, 12, 16, 24][i % 4],
    top: `${((i * 137) % 80) + 5}%`,
    left: `${((i * 97) % 88) + 3}%`,
    bg: [
        '#f59e0b',
        '#ec4899',
        '#ef4444',
        '#06b6d4',
        '#10b981',
        '#fbbf24',
        '#a78bfa',
        '#fb7185',
    ][i % 8],
    opacity: [0.55, 0.7, 0.45, 0.65, 0.5][i % 5],
    rotate: `${(i * 37) % 180}deg`,
    delay: `${((i * 0.25) % 1.8).toFixed(2)}s`,
    dur: `${1.6 + (i % 4) * 0.3}s`,
}));
</script>

<template>
    <Head :title="`${event.name} — Harbolnas ${badge}`" />
    <LandingLayout>
        <!-- ── Hero Banner ────────────────────────────────────────────────── -->
        <section
            class="position-relative overflow-hidden"
            :style="`
                background: linear-gradient(165deg, ${bgColor} 0%, #1a0a3d 50%, #0d0520 100%);
                min-height: 640px;
            `"
        >
            <!-- Decorative Light Aura -->
            <div class="pe-none position-absolute" style="inset: 0">
                <div
                    class="position-absolute translate-middle rounded-circle start-50 top-50 blur-[180px]"
                    style="width: 1000px; height: 600px; opacity: 0.3"
                    :style="`background: radial-gradient(circle, ${tc} 0%, transparent 70%)`"
                />
            </div>

            <!-- Enhanced Confetti dots -->
            <div
                v-for="d in dots"
                :key="d.id"
                class="position-absolute pe-none rounded-circle shadow-lg"
                :style="{
                    width: d.w + 'px',
                    height: d.h + 'px',
                    top: d.top,
                    left: d.left,
                    background: d.bg,
                    opacity: d.opacity,
                    transform: `rotate(${d.rotate})`,
                    animation: `dotFloat ${d.dur} ${d.delay} ease-in-out infinite alternate`,
                }"
            />

            <!-- Banner Image Texture (if present) -->
            <div
                v-if="event.banner_image"
                class="pe-none position-absolute mix-blend-luminosity"
                style="
                    inset: 0;
                    background-size: cover;
                    background-position: center;
                    opacity: 0.15;
                "
                :style="`background-image:url('${event.banner_image}')`"
            />

            <!-- Content Area -->
            <div
                class="position-relative jp-container d-flex flex-column align-items-center justify-content-center hero-content text-center"
                style="z-index: 10; min-height: 720px; height: 100%"
            >
                <!-- Festive Header -->
                <div
                    class="d-flex align-items-center gap-4"
                    style="margin-bottom: 1.5rem"
                >
                    <div
                        style="
                            height: 2px;
                            width: 3rem;
                            background: linear-gradient(
                                to right,
                                transparent,
                                rgba(255, 255, 255, 0.4)
                            );
                        "
                    ></div>
                    <div
                        class="jp-hero-label"
                        style="
                            margin-bottom: 0;
                            background: rgba(255, 255, 255, 0.1);
                            border-color: rgba(255, 255, 255, 0.2);
                            backdrop-filter: blur(16px);
                            padding: 0.5rem 1.5rem;
                            font-size: 0.7rem;
                            font-weight: 900;
                            letter-spacing: 0.3em;
                        "
                    >
                        ✨ {{ sub }} ✨
                    </div>
                    <div
                        style="
                            height: 2px;
                            width: 3rem;
                            background: linear-gradient(
                                to left,
                                transparent,
                                rgba(255, 255, 255, 0.4)
                            );
                        "
                    ></div>
                </div>

                <!-- Center Piece: Giant Date Badge -->
                <div class="position-relative" style="margin-bottom: 2rem">
                    <!-- Dynamic Glowing Ring -->
                    <div
                        class="position-absolute rounded-circle animate-pulse blur-[100px]"
                        style="inset: -2rem; opacity: 0.25"
                        :style="`background:${tc}`"
                    ></div>

                    <h1
                        class="position-relative fw-black lh-1 user-select-none"
                        style="
                            font-size: clamp(5rem, 15vw, 10rem);
                            letter-spacing: -0.05em;
                            background: linear-gradient(
                                to bottom,
                                #fff 40%,
                                rgba(255, 255, 255, 0.4) 100%
                            );
                            -webkit-background-clip: text;
                            -webkit-text-fill-color: transparent;
                            filter: drop-shadow(0 20px 40px rgba(0, 0, 0, 0.5));
                        "
                    >
                        {{ badge }}
                    </h1>

                    <!-- Floating Icons -->
                    <div
                        class="position-absolute animate-bounce"
                        style="top: -1.5rem; right: -2rem; font-size: 3rem"
                    >
                        🎁
                    </div>
                    <div
                        class="position-absolute"
                        style="
                            bottom: -1.5rem;
                            left: -2rem;
                            font-size: 2.5rem;
                            animation: spin 10s linear infinite;
                        "
                    >
                        ✨
                    </div>
                </div>

                <!-- Event Title -->
                <h2
                    class="fw-black text-white"
                    style="
                        font-size: clamp(1.5rem, 5vw, 3rem);
                        letter-spacing: -0.02em;
                        line-height: 1.1;
                        max-width: 64rem;
                        margin-bottom: 1rem;
                    "
                    :style="`text-shadow: 0 15px 50px rgba(0,0,0,0.4); color:${textColor}`"
                >
                    {{ event.headline || event.name }}
                </h2>

                <p
                    class="fw-medium lh-base"
                    style="
                        font-size: clamp(0.875rem, 1.5vw, 1.125rem);
                        max-width: 42rem;
                        margin-bottom: 2rem;
                        opacity: 0.9;
                    "
                    :style="`color:${textColor}`"
                >
                    {{
                        event.subheadline ||
                        'Promo spesial hari ini saja! Nikmati penawaran terbaik kami.'
                    }}
                </p>

                <!-- CTA Button -->
                <a
                    href="#products"
                    class="jp-btn shadow-2xl"
                    style="
                        height: 3rem;
                        padding-left: 2.5rem;
                        padding-right: 2.5rem;
                        border-radius: 9999px;
                        font-size: 0.875rem;
                        font-weight: 900;
                        letter-spacing: 0.2em;
                        border: none;
                        text-decoration: none;
                        display: inline-flex;
                        align-items: center;
                    "
                    :style="`background:${btnColor}; color:${btnTextColor}`"
                >
                    DAPATKAN DISKON SEKARANG
                    <i
                        class="fa-solid fa-fire-flame-curved text-warning ms-3"
                    ></i>
                </a>
            </div>

            <!-- Elegant Curve at bottom -->
            <div
                class="position-absolute start-0 end-0 bottom-0"
                style="
                    height: 6rem;
                    background: linear-gradient(to top, #f8f9fa, transparent);
                "
            ></div>
        </section>

        <!-- ── Breadcrumb ──────────────────────────────────────────────────── -->
        <nav class="jp-breadcrumb-wrap sticky top-0 z-40">
            <div class="jp-container">
                <ul class="jp-breadcrumb-list">
                    <li class="jp-breadcrumb-item">
                        <Link href="/">Beranda</Link>
                    </li>
                    <li class="jp-breadcrumb-item active">{{ event.name }}</li>
                </ul>
            </div>
        </nav>

        <!-- ── Products ────────────────────────────────────────────────────── -->
        <section
            id="products"
            class="jp-section-surface"
            style="padding-top: 4rem; padding-bottom: 6rem"
        >
            <div class="jp-container">
                <!-- Section header -->
                <div class="jp-section-header">
                    <div class="jp-section-header-left">
                        <div class="d-flex align-items-start gap-3">
                            <div
                                class="rounded-pill mt-1 flex-shrink-0 shadow-sm"
                                style="width: 6px; height: 2.5rem"
                                :style="`background:${tc}; box-shadow: 0 4px 12px ${tc}40`"
                            ></div>
                            <div>
                                <h2
                                    class="fw-black text-dark text-uppercase"
                                    style="
                                        font-size: clamp(1.25rem, 3vw, 2.25rem);
                                        letter-spacing: -0.02em;
                                        line-height: 1;
                                    "
                                >
                                    Koleksi Spesial {{ badge }}
                                </h2>
                                <p
                                    class="fw-medium mt-2 mb-0"
                                    style="font-size: 0.875rem"
                                >
                                    🎉 Jangan lewatkan
                                    <span class="fw-bold" :style="`color:${tc}`"
                                        >{{ products.length }} produk</span
                                    >
                                    pilihan dengan harga terbaik
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="jp-section-header-right">
                        <span
                            class="jp-badge rounded-pill animate-pulse px-4 py-2 shadow-lg"
                            style="font-size: 0.75rem"
                            :style="`background:${tc} !important; text-shadow: 0 0 10px rgba(255,255,255,0.4)`"
                        >
                            🛍️ {{ badge }} Mega Sale
                        </span>
                    </div>
                </div>

                <!-- Empty -->
                <div
                    v-if="!products.length"
                    class="rounded-4 border-light mx-auto border bg-white text-center shadow-xl"
                    style="padding: 6rem 2rem; max-width: 36rem"
                >
                    <div class="mb-4" style="font-size: 4rem">🎉</div>
                    <h3
                        class="fw-black text-dark text-uppercase"
                        style="font-size: 1.25rem; letter-spacing: -0.02em"
                    >
                        Segera Hadir
                    </h3>
                    <p class="fw-medium mt-2 mb-0 text-secondary">
                        Pantau terus untuk kejutan menarik lainnya!
                    </p>
                </div>

                <!-- Grid -->
                <div v-else class="jp-product-grid-5">
                    <article
                        v-for="p in products"
                        :key="p.id"
                        class="jp-product-card"
                        :style="
                            p.discounted_price
                                ? `box-shadow: 0 10px 30px -10px ${tc}33, 0 0 0 1px ${tc}20`
                                : ''
                        "
                    >
                        <!-- Image area -->
                        <div class="jp-product-card-img">
                            <Link :href="route('product.detail', p.id)">
                                <img
                                    :src="p.image || '/images/default.jpg'"
                                    :alt="p.name"
                                    @error="
                                        (
                                            $event.target as HTMLImageElement
                                        ).src = '/images/default.jpg'
                                    "
                                    loading="lazy"
                                />
                            </Link>

                            <!-- Discount badge -->
                            <div class="jp-product-card-badges">
                                <span
                                    v-if="discPct(p)"
                                    class="jp-badge jp-badge-sale rounded-end-pill ps-3 pe-2"
                                    :style="`background:${tc}`"
                                    >HEMAT {{ discPct(p) }}%</span
                                >
                            </div>

                            <!-- Wishlist -->
                            <button
                                class="jp-product-card-wishlist shadow-lg"
                                :class="{ active: isInWishlist(p.id) }"
                                @click.prevent="
                                    toggleWishlist({
                                        id: p.id,
                                        name: p.name,
                                        price:
                                            p.discounted_price ?? p.min_price,
                                        image: p.image,
                                        brand: '',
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

                        <!-- Body -->
                        <div class="jp-product-card-body">
                            <Link :href="route('product.detail', p.id)">
                                <h3 class="jp-product-card-name">
                                    {{ p.name }}
                                </h3>
                            </Link>

                            <div class="jp-product-card-price">
                                <div class="d-flex flex-column">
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
                                        :style="
                                            p.discounted_price
                                                ? `color:${tc}`
                                                : ''
                                        "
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
                        </div>

                        <!-- Footer -->
                        <div class="jp-product-card-footer">
                            <button
                                class="jp-btn-cart justify-content-center w-100 py-3 shadow-sm"
                                :style="`background:${btnColor}; color:${btnTextColor}`"
                                :disabled="isOutOfStock(p)"
                                :title="isOutOfStock(p) ? 'Stok habis' : ''"
                                @click="
                                    p.skus?.length &&
                                    (modalProduct = {
                                        id: p.id,
                                        name: p.name,
                                        brand: '',
                                        image: p.image,
                                        skus: p.skus,
                                    })
                                "
                            >
                                <i class="fa-solid fa-bag-shopping me-1"></i>
                                {{
                                    isOutOfStock(p) ? 'Stok Habis' : 'Keranjang'
                                }}
                            </button>
                        </div>
                    </article>
                </div>
            </div>
        </section>
    </LandingLayout>

    <AddToCartModal :product="modalProduct" @close="modalProduct = null" />
</template>

<style scoped>
@keyframes dotFloat {
    from {
        transform: translateY(0) rotate(0);
    }
    to {
        transform: translateY(-20px) rotate(10deg);
    }
}
.hero-content {
    padding-top: 3.5rem;
    padding-bottom: 3.5rem;
}
@media (min-width: 768px) {
    .hero-content {
        padding-top: 4rem;
        padding-bottom: 4rem;
    }
}
.jp-product-card {
    transition: all 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);
    border-radius: 2rem;
}
.jp-product-card:hover {
    transform: translateY(-8px);
}
</style>
