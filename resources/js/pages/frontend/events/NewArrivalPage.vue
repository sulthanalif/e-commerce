<script setup lang="ts">
import AddToCartModal, {
    type ModalProduct,
} from '@/Components/frontend/AddToCartModal.vue';
import { useWishlist } from '@/composables/useWishlist';
import LandingLayout from '@/layouts/LandingLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { Sparkles } from 'lucide-vue-next';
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

const tc = computed(() => props.event.theme_color || '#10b981');
const textColor = computed(() => props.event.config?.text_color || '#ffffff');
const bgColor = computed(() => props.event.config?.bg_color || tc.value);
const btnColor = computed(() => props.event.config?.btn_color || tc.value);
const btnTextColor = computed(
    () => props.event.config?.btn_text_color || '#ffffff',
);
// No-banner: bg = tc, so button defaults to white to stay visible
const noBannerBtnColor = computed(
    () => props.event.config?.btn_color || '#ffffff',
);
const noBannerBtnTextColor = computed(
    () => props.event.config?.btn_text_color || tc.value,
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

const stats = computed(() => [
    { val: props.products.length, unit: 'Produk Baru' },
    { val: '100%', unit: 'Original' },
    { val: '1 Hari', unit: 'Pengiriman' },
]);

const isOutOfStock = (p: Product) =>
    !p.skus?.length || p.skus.every((s) => (s.stock ?? 0) <= 0);
</script>

<template>
    <Head :title="`${event.name} — New Arrival`" />
    <LandingLayout>
        <!-- ── Hero Banner ────────────────────────────────────────────────── -->
        <section
            class="position-relative d-flex align-items-center overflow-hidden"
            style="min-height: 720px"
            :style="`background-color:${bgColor}`"
        >
            <!-- CASE A: Has Banner Image -->
            <template v-if="event.banner_image">
                <img
                    :src="event.banner_image"
                    :alt="event.name"
                    class="position-absolute user-select-none h-100 w-100"
                    style="inset: 0; object-fit: cover"
                />

                <!-- Editorial Vignette Overlay -->
                <div
                    class="position-absolute"
                    style="
                        inset: 0;
                        background: linear-gradient(
                            to top,
                            #000,
                            rgba(0, 0, 0, 0.3),
                            transparent
                        );
                        opacity: 0.9;
                    "
                ></div>

                <div
                    class="position-relative jp-container w-100"
                    style="z-index: 10"
                >
                    <div class="hero-with-banner-content">
                        <div
                            class="d-inline-flex align-items-center rounded-pill gap-2 border border-white/20 bg-white/10 px-3 py-1 shadow-2xl backdrop-blur-xl"
                            style="margin-bottom: 1.5rem"
                        >
                            <Sparkles
                                class="animate-pulse text-white"
                                style="width: 0.875rem; height: 0.875rem"
                            />
                            <span
                                class="text-uppercase text-white"
                                style="
                                    font-size: 9px;
                                    font-weight: 900;
                                    letter-spacing: 0.4em;
                                "
                                >NEW ARRIVAL COLLECTION</span
                            >
                        </div>

                        <h1
                            class="fst-italic fw-black text-white"
                            style="
                                font-size: clamp(2.5rem, 7vw, 5rem);
                                line-height: 0.85;
                                letter-spacing: -0.05em;
                                margin-bottom: 1.5rem;
                            "
                        >
                            {{ event.headline || event.name }}
                        </h1>

                        <div
                            class="d-flex flex-column flex-lg-row align-items-lg-end justify-content-between gap-4"
                        >
                            <div style="max-width: 42rem">
                                <p
                                    class="fw-medium lh-base text-white"
                                    style="
                                        font-size: clamp(
                                            0.875rem,
                                            1.5vw,
                                            1.125rem
                                        );
                                        margin-bottom: 2rem;
                                        opacity: 0.95;
                                    "
                                >
                                    {{
                                        event.subheadline ||
                                        'Koleksi terbaru hadir untuk kamu. Jadilah yang pertama memilikinya!'
                                    }}
                                </p>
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
                                    EXPLORE THE DROP
                                    <i class="fa-solid fa-arrow-right ms-2"></i>
                                </a>
                            </div>

                            <!-- Floating Editorial Stats -->
                            <div class="d-flex gap-3">
                                <div
                                    v-for="s in stats"
                                    :key="s.unit"
                                    class="border border-white/20 bg-white/10 text-center shadow-2xl backdrop-blur-3xl"
                                    style="
                                        padding: 1.25rem;
                                        border-radius: 1.5rem;
                                        min-width: 6rem;
                                    "
                                >
                                    <div
                                        class="fw-black text-white"
                                        style="
                                            font-size: 1.5rem;
                                            font-weight: 1000;
                                            margin-bottom: 0.25rem;
                                        "
                                    >
                                        {{ s.val }}
                                    </div>
                                    <div
                                        class="text-uppercase fw-black text-white"
                                        style="
                                            font-size: 9px;
                                            letter-spacing: 0.3em;
                                            opacity: 0.4;
                                        "
                                    >
                                        {{ s.unit }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </template>

            <!-- CASE B: No Banner — Minimalist Editorial Layout -->
            <template v-else>
                <!-- Modern Minimalist Grid -->
                <div class="position-absolute" style="inset: 0">
                    <div
                        class="position-absolute"
                        style="
                            inset: 0;
                            opacity: 0.04;
                            background-image: radial-gradient(
                                #000 2px,
                                transparent 2px
                            );
                            background-size: 48px 48px;
                        "
                    ></div>
                    <!-- Animated Glow Orbs -->
                    <div
                        class="position-absolute rounded-circle blur-[160px]"
                        style="
                            top: -10rem;
                            right: -10rem;
                            width: 800px;
                            height: 800px;
                            opacity: 0.2;
                        "
                        :style="`background:${tc}`"
                    ></div>
                    <div
                        class="position-absolute"
                        style="
                            bottom: 0;
                            left: 0;
                            width: 50%;
                            height: 50%;
                            background: linear-gradient(
                                135deg,
                                rgba(255, 255, 255, 0.1),
                                transparent
                            );
                            filter: blur(140px);
                        "
                    ></div>
                </div>

                <div
                    class="position-relative jp-container w-100"
                    style="z-index: 10"
                >
                    <div
                        class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between hero-no-banner-content"
                        style="gap: 6rem"
                    >
                        <div class="flex-1" style="max-width: 64rem">
                            <div
                                class="d-flex align-items-center gap-4"
                                style="margin-bottom: 1.5rem"
                            >
                                <div
                                    style="
                                        height: 1px;
                                        width: 4rem;
                                        background: #000;
                                        opacity: 0.2;
                                    "
                                ></div>
                                <span
                                    class="fw-black text-uppercase"
                                    style="
                                        font-size: 11px;
                                        letter-spacing: 0.5em;
                                        opacity: 0.4;
                                    "
                                    >SPRING / SUMMER 2025</span
                                >
                            </div>

                            <h1
                                class="fst-italic fw-black"
                                style="
                                    font-size: clamp(2.5rem, 8vw, 5.5rem);
                                    line-height: 0.8;
                                    letter-spacing: 0.02em;
                                    margin-bottom: 1.5rem;
                                "
                                :style="`color:${textColor}`"
                            >
                                {{ event.headline || event.name }}
                            </h1>

                            <div
                                class="d-flex flex-column flex-md-row align-items-start gap-4"
                            >
                                <p
                                    class="fw-medium lh-sm"
                                    style="
                                        font-size: clamp(
                                            0.875rem,
                                            1.5vw,
                                            1.125rem
                                        );
                                        max-width: 32rem;
                                        opacity: 0.7;
                                    "
                                    :style="`color:${textColor}`"
                                >
                                    {{
                                        event.subheadline ||
                                        'Koleksi fresh yang baru hadir. Jadilah yang pertama memilikinya!'
                                    }}
                                </p>
                                <div
                                    class="d-flex flex-column w-md-auto w-100 gap-3"
                                >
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
                                            letter-spacing: 0.25em;
                                            border: none;
                                            text-decoration: none;
                                            display: inline-flex;
                                            align-items: center;
                                        "
                                        :style="`background:${noBannerBtnColor}; color:${noBannerBtnTextColor}`"
                                    >
                                        SHOP THE DROP
                                        <i
                                            class="fa-solid fa-arrow-down ms-2 animate-bounce"
                                        ></i>
                                    </a>
                                    <div
                                        class="d-flex align-items-center gap-3 px-2"
                                    >
                                        <div
                                            v-for="n in 3"
                                            :key="n"
                                            class="rounded-circle"
                                            style="
                                                width: 6px;
                                                height: 6px;
                                                background: rgba(0, 0, 0, 0.15);
                                            "
                                        ></div>
                                        <span
                                            class="fw-black text-uppercase"
                                            style="
                                                font-size: 10px;
                                                letter-spacing: 0.4em;
                                                opacity: 0.3;
                                            "
                                            >CURATED SELECTION</span
                                        >
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Side Vertical Text / Stats -->
                        <div class="d-none d-lg-flex flex-column gap-5">
                            <div v-for="s in stats" :key="s.unit">
                                <div
                                    class="fw-black lh-1"
                                    style="
                                        font-size: 4.5rem;
                                        font-weight: 1000;
                                        margin-bottom: 1rem;
                                    "
                                    :style="`color:${textColor}`"
                                >
                                    {{ s.val }}
                                </div>
                                <div
                                    class="fw-black text-uppercase"
                                    style="
                                        font-size: 12px;
                                        letter-spacing: 0.4em;
                                        opacity: 0.3;
                                    "
                                >
                                    {{ s.unit }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </template>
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
            style="padding-top: 4rem; padding-bottom: 7rem"
        >
            <div class="jp-container">
                <!-- Section header -->
                <div class="jp-section-header">
                    <div class="jp-section-header-left">
                        <div class="d-flex align-items-start gap-4">
                            <div
                                class="rounded-pill mt-1 flex-shrink-0 shadow-sm"
                                style="width: 10px; height: 3.5rem"
                                :style="`background:${tc}; box-shadow: 0 0 20px ${tc}40`"
                            ></div>
                            <div>
                                <h2
                                    class="fw-black text-dark text-uppercase"
                                    style="
                                        font-size: clamp(1.5rem, 4vw, 3.75rem);
                                        letter-spacing: -0.05em;
                                        line-height: 1;
                                    "
                                >
                                    Koleksi Terkini
                                </h2>
                                <p
                                    class="fw-medium d-flex align-items-center mt-3 mb-0 gap-2"
                                    style="
                                        font-size: clamp(
                                            0.875rem,
                                            1.5vw,
                                            1.125rem
                                        );
                                    "
                                >
                                    <Sparkles
                                        style="width: 1.25rem; height: 1.25rem"
                                        :style="`color:${tc}`"
                                    />
                                    <span class="fw-bold" :style="`color:${tc}`"
                                        >{{ products.length }} produk</span
                                    >
                                    baru saja mendarat di katalog kami
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="jp-section-header-right">
                        <Link
                            :href="route('shop')"
                            class="jp-see-all"
                            style="font-size: 1rem"
                            :style="`color:${tc}`"
                        >
                            Jelajahi Toko
                            <i
                                class="fa-solid fa-arrow-up-right-from-square ms-2"
                            ></i>
                        </Link>
                    </div>
                </div>

                <!-- Empty -->
                <div
                    v-if="!products.length"
                    class="border-light position-relative mx-auto overflow-hidden border bg-white text-center shadow-2xl"
                    style="
                        border-radius: 4rem;
                        padding: 8rem 2rem;
                        max-width: 48rem;
                    "
                >
                    <div
                        class="position-absolute"
                        style="
                            inset: 0;
                            opacity: 0.03;
                            background-image: radial-gradient(
                                circle,
                                #000 1px,
                                transparent 1px
                            );
                            background-size: 20px 20px;
                        "
                    ></div>
                    <Sparkles
                        class="text-light mx-auto mb-4 animate-pulse"
                        style="width: 4rem; height: 4rem"
                    />
                    <h3
                        class="fw-black text-dark text-uppercase"
                        style="font-size: 1.75rem; letter-spacing: -0.02em"
                    >
                        Koleksi Sedang Disiapkan
                    </h3>
                    <p
                        class="fw-medium lh-base mx-auto mt-3 text-secondary"
                        style="max-width: 28rem; font-size: 1.125rem"
                    >
                        Produk-produk terbaru sedang dalam proses kurasi.
                        Kembali lagi sebentar lagi!
                    </p>
                    <Link
                        :href="route('shop')"
                        class="d-inline-block jp-btn jp-btn-outline-primary rounded-pill mt-4"
                        :style="`color:${tc}; border-color:${tc}`"
                    >
                        Lihat Produk Lainnya
                    </Link>
                </div>

                <!-- Grid -->
                <div v-else class="jp-product-grid-5" style="gap: 2rem">
                    <article
                        v-for="p in products"
                        :key="p.id"
                        class="jp-product-card"
                        style="border-radius: 2.5rem"
                    >
                        <!-- Image area -->
                        <div
                            class="jp-product-card-img"
                            style="
                                aspect-ratio: 3/4;
                                background: #fbfbfb;
                                padding: 2rem;
                            "
                        >
                            <Link :href="route('product.detail', p.id)">
                                <img
                                    :src="p.image || '/images/default.jpg'"
                                    :alt="p.name"
                                    class="mix-blend-multiply"
                                    @error="
                                        (
                                            $event.target as HTMLImageElement
                                        ).src = '/images/default.jpg'
                                    "
                                    loading="lazy"
                                />
                            </Link>

                            <!-- Elegant New Label -->
                            <div class="jp-product-card-badges">
                                <span
                                    class="jp-badge jp-badge-new px-3 py-1 shadow-lg"
                                    :style="`background:${tc}`"
                                    >NEW</span
                                >
                                <span
                                    v-if="discPct(p)"
                                    class="jp-badge px-3 py-1 shadow-lg"
                                    style="background: #ef4444"
                                    >-{{ discPct(p) }}%</span
                                >
                            </div>

                            <!-- Wishlist -->
                            <button
                                class="jp-product-card-wishlist shadow-xl"
                                style="
                                    top: 1.5rem;
                                    right: 1.5rem;
                                    width: 2.75rem;
                                    height: 2.75rem;
                                "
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
                                    style="font-size: 1.125rem"
                                ></i>
                            </button>
                        </div>

                        <!-- Body -->
                        <div class="jp-product-card-body p-4">
                            <Link :href="route('product.detail', p.id)">
                                <h3
                                    class="jp-product-card-name fw-bold"
                                    style="font-size: 1rem"
                                >
                                    {{ p.name }}
                                </h3>
                            </Link>

                            <div
                                class="jp-product-card-price"
                                style="
                                    border: none;
                                    padding: 0;
                                    margin-top: auto;
                                "
                            >
                                <div class="d-flex flex-column gap-1">
                                    <span
                                        v-if="p.discounted_price"
                                        class="jp-price-original"
                                        style="font-size: 0.75rem"
                                        >{{ fmtPrice(p.min_price) }}</span
                                    >
                                    <span
                                        class="jp-price fw-black"
                                        style="
                                            font-size: 1.5rem;
                                            letter-spacing: -0.05em;
                                        "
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
                        <div
                            class="jp-product-card-footer p-4 pt-0"
                            style="background: #fff; border: none"
                        >
                            <button
                                class="jp-btn justify-content-center rounded-3 w-100 border-2"
                                style="
                                    padding-top: 1rem;
                                    padding-bottom: 1rem;
                                    font-size: 10px;
                                    letter-spacing: 0.2em;
                                "
                                :style="`border-color:${btnColor}; color:${btnColor}`"
                                :disabled="isOutOfStock(p)"
                                :title="isOutOfStock(p) ? 'Stok habis' : ''"
                                @mouseenter="
                                    (e) => {
                                        const el =
                                            e.currentTarget as HTMLElement;
                                        el.style.background = btnColor;
                                        el.style.color = btnTextColor;
                                    }
                                "
                                @mouseleave="
                                    (e) => {
                                        const el =
                                            e.currentTarget as HTMLElement;
                                        el.style.background = '';
                                        el.style.color = btnColor;
                                    }
                                "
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
                                    isOutOfStock(p)
                                        ? 'Stok Habis'
                                        : 'Beli Sekarang'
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
.hero-with-banner-content {
    padding-top: 5rem;
    padding-bottom: 4rem;
    max-width: 64rem;
}
.hero-no-banner-content {
    padding-top: 4rem;
    padding-bottom: 4rem;
}
@media (min-width: 768px) {
    .hero-no-banner-content {
        padding-top: 5rem;
        padding-bottom: 5rem;
    }
}
.jp-product-card {
    transition: all 0.6s cubic-bezier(0.165, 0.84, 0.44, 1);
}
.jp-product-card:hover {
    transform: translateY(-16px);
}
</style>
