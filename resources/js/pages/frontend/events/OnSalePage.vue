<script setup lang="ts">
import AddToCartModal, {
    type ModalProduct,
} from '@/Components/frontend/AddToCartModal.vue';
import { useWishlist } from '@/composables/useWishlist';
import LandingLayout from '@/layouts/LandingLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { CalendarDays, Tag } from 'lucide-vue-next';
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

const tc = computed(() => props.event.theme_color || '#2563eb');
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

const label = computed(() => props.event.config?.promo_label || 'SALE');

const fmtPrice = (n: number) =>
    new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(n);

const discInfo = (p: Product) => {
    if (!p.discount_value) return null;
    return p.discount_type === 'percentage'
        ? { text: `-${p.discount_value}%` }
        : { text: `-Rp${(p.discount_value / 1000).toFixed(0)}rb` };
};

const dateRange = computed(() => {
    const fmt = (d: string) =>
        new Date(d).toLocaleDateString('id-ID', {
            day: 'numeric',
            month: 'long',
            year: 'numeric',
        });
    if (props.event.start_date && props.event.end_date)
        return `${fmt(props.event.start_date)} – ${fmt(props.event.end_date)}`;
    if (props.event.end_date) return `s.d. ${fmt(props.event.end_date)}`;
    return null;
});

const isOutOfStock = (p: Product) =>
    !p.skus?.length || p.skus.every((s) => (s.stock ?? 0) <= 0);
</script>

<template>
    <Head :title="`${event.name} — On Sale`" />
    <LandingLayout>
        <!-- ── Hero Banner ────────────────────────────────────────────────── -->
        <section
            class="position-relative d-flex align-items-center overflow-hidden"
            style="min-height: 640px"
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

                <!-- Modern Split Overlay -->
                <div
                    class="position-absolute"
                    style="
                        inset: 0;
                        background: linear-gradient(
                            to right,
                            rgba(0, 0, 0, 0.85),
                            rgba(0, 0, 0, 0.4),
                            transparent
                        );
                    "
                ></div>

                <div class="position-relative jp-container" style="z-index: 10">
                    <div
                        class="hero-with-banner-content"
                        style="max-width: 48rem"
                    >
                        <div
                            class="d-inline-flex align-items-center rounded-2 gap-2 border border-white/20 bg-white/10 px-3 py-1 shadow-xl backdrop-blur-md"
                            style="margin-bottom: 1.5rem"
                        >
                            <Tag
                                class="text-white"
                                style="width: 0.875rem; height: 0.875rem"
                            />
                            <span
                                class="text-uppercase fw-black text-white"
                                style="font-size: 9px; letter-spacing: 0.25em"
                                >{{ label }}</span
                            >
                        </div>

                        <h1
                            class="fw-black text-white"
                            style="
                                font-size: clamp(2rem, 6vw, 4.5rem);
                                line-height: 0.85;
                                letter-spacing: -0.05em;
                                margin-bottom: 1.25rem;
                            "
                        >
                            {{ event.headline || event.name }}
                        </h1>

                        <p
                            class="fw-medium lh-base text-white"
                            style="
                                font-size: clamp(0.875rem, 1.5vw, 1.125rem);
                                opacity: 0.8;
                                margin-bottom: 2rem;
                                max-width: 36rem;
                            "
                        >
                            {{
                                event.subheadline ||
                                'Harga terbaik untuk produk-produk pilihan kami.'
                            }}
                        </p>

                        <div class="d-flex align-items-center flex-wrap gap-3">
                            <a
                                href="#products"
                                class="jp-btn shadow-2xl"
                                style="
                                    height: 3rem;
                                    padding-left: 2.5rem;
                                    padding-right: 2.5rem;
                                    border-radius: 0.75rem;
                                    font-size: 0.8125rem;
                                    font-weight: 900;
                                    letter-spacing: 0.2em;
                                    border: none;
                                    text-decoration: none;
                                    display: inline-flex;
                                    align-items: center;
                                "
                                :style="`background:${btnColor}; color:${btnTextColor}`"
                            >
                                MULAI BELANJA
                                <i class="fa-solid fa-arrow-right ms-2"></i>
                            </a>
                            <div
                                v-if="dateRange"
                                class="d-flex align-items-center fw-bold rounded-3 gap-2 border border-white/10 bg-black/30 text-white backdrop-blur-md"
                                style="
                                    font-size: 0.875rem;
                                    opacity: 0.7;
                                    padding: 0.625rem 1.25rem;
                                "
                            >
                                <CalendarDays
                                    style="width: 1rem; height: 1rem"
                                />
                                {{ dateRange }}
                            </div>
                        </div>
                    </div>
                </div>
            </template>

            <!-- CASE B: No Banner — Minimalist Direct Layout -->
            <template v-else>
                <!-- Dynamic Abstract Background -->
                <div class="position-absolute" style="inset: 0">
                    <div
                        class="position-absolute"
                        style="
                            inset: 0;
                            opacity: 0.04;
                            background-image: repeating-linear-gradient(
                                45deg,
                                #000 0,
                                #000 1px,
                                transparent 0,
                                transparent 50%
                            );
                            background-size: 32px 32px;
                        "
                    ></div>
                    <div
                        class="position-absolute end-0 top-0 h-100"
                        style="
                            width: 50%;
                            background: linear-gradient(
                                to left,
                                rgba(255, 255, 255, 0.1),
                                transparent
                            );
                            filter: blur(120px);
                        "
                    ></div>
                </div>

                <div
                    class="position-relative jp-container w-100"
                    style="z-index: 10"
                >
                    <div
                        class="d-flex flex-column flex-md-row align-items-md-center justify-content-between hero-no-banner-content"
                        style="gap: 5rem"
                    >
                        <div style="max-width: 48rem">
                            <div
                                class="d-inline-flex align-items-center rounded-2 gap-2 border px-3 py-1"
                                style="margin-bottom: 1.5rem; opacity: 0.5"
                                :style="`color:${textColor}; border-color:currentColor`"
                            >
                                <Tag
                                    style="width: 0.875rem; height: 0.875rem"
                                />
                                <span
                                    class="fw-black text-uppercase"
                                    style="
                                        font-size: 9px;
                                        letter-spacing: 0.3em;
                                    "
                                    >{{ label }}</span
                                >
                            </div>

                            <h1
                                class="fw-black"
                                style="
                                    font-size: clamp(2rem, 6vw, 4.5rem);
                                    line-height: 0.85;
                                    letter-spacing: -0.05em;
                                    margin-bottom: 1.25rem;
                                "
                                :style="`color:${textColor}`"
                            >
                                {{ event.headline || event.name }}
                            </h1>

                            <p
                                class="fw-medium lh-sm"
                                style="
                                    font-size: clamp(0.875rem, 1.5vw, 1.125rem);
                                    margin-bottom: 2rem;
                                    opacity: 0.8;
                                    max-width: 42rem;
                                "
                                :style="`color:${textColor}`"
                            >
                                {{
                                    event.subheadline ||
                                    'Harga terbaik untuk produk-produk pilihan kami.'
                                }}
                            </p>

                            <div
                                class="d-flex align-items-center flex-wrap gap-3"
                            >
                                <a
                                    href="#products"
                                    class="jp-btn shadow-2xl"
                                    style="
                                        height: 3rem;
                                        padding-left: 2.5rem;
                                        padding-right: 2.5rem;
                                        border-radius: 0.75rem;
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
                                    MULAI BELANJA
                                    <i
                                        class="fa-solid fa-cart-shopping ms-2"
                                    ></i>
                                </a>
                            </div>
                        </div>

                        <!-- Right Side Visual -->
                        <div
                            class="d-none d-lg-flex flex-column align-items-end gap-4 text-end"
                        >
                            <div
                                class="on-sale-card border border-white/10 bg-white/5 shadow-2xl backdrop-blur-3xl"
                                :style="`color:${textColor}`"
                            >
                                <span
                                    class="d-block fw-black text-uppercase"
                                    style="
                                        font-size: 0.75rem;
                                        letter-spacing: 0.4em;
                                        opacity: 0.4;
                                        margin-bottom: 1rem;
                                    "
                                    >OFFER ENDS IN</span
                                >
                                <span
                                    class="fw-black"
                                    style="
                                        font-size: 3.75rem;
                                        font-weight: 1000;
                                        letter-spacing: -0.05em;
                                    "
                                    >{{
                                        dateRange ? 'LIMITED' : 'SPECIAL'
                                    }}</span
                                >
                            </div>
                            <p
                                v-if="dateRange"
                                class="fw-black text-uppercase pe-4"
                                style="
                                    font-size: 1rem;
                                    letter-spacing: 0.3em;
                                    opacity: 0.4;
                                "
                                :style="`color:${textColor}`"
                            >
                                {{ dateRange }}
                            </p>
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
            style="padding-top: 4rem; padding-bottom: 6rem"
        >
            <div class="jp-container">
                <!-- Section header -->
                <div class="jp-section-header">
                    <div class="jp-section-header-left">
                        <div class="d-flex align-items-start gap-3">
                            <div
                                class="rounded-pill mt-1 flex-shrink-0 shadow-sm"
                                style="width: 8px; height: 3rem"
                                :style="`background:${tc}`"
                            ></div>
                            <div>
                                <h2
                                    class="fw-black text-dark text-uppercase"
                                    style="
                                        font-size: clamp(1.25rem, 3.5vw, 3rem);
                                        letter-spacing: -0.02em;
                                        line-height: 1;
                                    "
                                >
                                    Koleksi {{ label }}
                                </h2>
                                <p
                                    class="fw-medium d-flex align-items-center mt-3 mb-0 gap-2"
                                    style="font-size: 0.875rem"
                                >
                                    <Tag style="width: 1rem; height: 1rem" />
                                    Temukan
                                    <span class="fw-bold" :style="`color:${tc}`"
                                        >{{ products.length }} produk</span
                                    >
                                    dengan penawaran eksklusif
                                </p>
                            </div>
                        </div>
                    </div>
                    <div
                        v-if="dateRange"
                        class="jp-section-header-right d-none d-lg-block"
                    >
                        <div
                            class="d-flex align-items-center fw-bold rounded-pill border-light gap-2 border bg-white px-4 py-2 text-secondary shadow-sm"
                            style="font-size: 0.875rem"
                        >
                            <CalendarDays
                                style="width: 1rem; height: 1rem"
                                :style="`color:${tc}`"
                            />
                            {{ dateRange }}
                        </div>
                    </div>
                </div>

                <!-- Empty -->
                <div
                    v-if="!products.length"
                    class="border-light mx-auto border bg-white text-center shadow-xl"
                    style="
                        border-radius: 3rem;
                        padding: 8rem 2rem;
                        max-width: 42rem;
                    "
                >
                    <div
                        class="rounded-circle bg-light d-flex align-items-center justify-content-center mx-auto mb-4 text-secondary"
                        style="width: 5rem; height: 5rem"
                    >
                        <i class="fa-solid fa-tag" style="font-size: 2rem"></i>
                    </div>
                    <h3
                        class="fw-black text-dark text-uppercase"
                        style="font-size: 1.25rem; letter-spacing: -0.02em"
                    >
                        Belum ada penawaran
                    </h3>
                    <p class="fw-medium mt-2 mb-0 text-secondary">
                        Kami sedang menyiapkan sesuatu yang spesial untuk Anda.
                    </p>
                </div>

                <!-- Grid -->
                <div v-else class="jp-product-grid-5">
                    <article
                        v-for="p in products"
                        :key="p.id"
                        class="jp-product-card"
                        style="border-radius: 2rem"
                    >
                        <!-- Image area -->
                        <div
                            class="jp-product-card-img"
                            style="
                                border: none;
                                background: #f9fafb;
                                padding: 1.5rem;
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

                            <!-- Elegant Discount badge -->
                            <div class="jp-product-card-badges">
                                <span
                                    v-if="discInfo(p)"
                                    class="jp-badge jp-badge-sale rounded-end-pill ps-3 pe-2 shadow-lg"
                                    :style="`background:${tc}`"
                                    >{{ discInfo(p)!.text }}</span
                                >
                            </div>

                            <!-- Wishlist -->
                            <button
                                class="jp-product-card-wishlist shadow-lg"
                                style="
                                    top: 1.25rem;
                                    right: 1.25rem;
                                    width: 2.5rem;
                                    height: 2.5rem;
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
                                ></i>
                            </button>
                        </div>

                        <!-- Body -->
                        <div
                            class="jp-product-card-body align-items-center p-4 text-center"
                        >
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
                                <div
                                    class="d-flex flex-column align-items-center gap-1"
                                >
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
                                class="jp-btn-cart justify-content-center rounded-3 w-100 shadow-lg"
                                style="padding-top: 1rem; padding-bottom: 1rem"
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
                                <i class="fa-solid fa-cart-shopping me-1"></i>
                                {{
                                    isOutOfStock(p)
                                        ? 'Stok Habis'
                                        : 'Tambah Keranjang'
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
    padding-top: 4rem;
    padding-bottom: 4rem;
}
@media (min-width: 768px) {
    .hero-with-banner-content {
        padding-top: 5rem;
        padding-bottom: 5rem;
    }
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
.on-sale-card {
    padding: 3rem;
    border-radius: 4rem;
    transform: rotate(6deg);
    transition: all 0.3s ease;
}
.on-sale-card:hover {
    transform: rotate(0deg) scale(1.1);
}
.jp-product-card {
    transition: all 0.5s cubic-bezier(0.165, 0.84, 0.44, 1);
}
.jp-product-card:hover {
    transform: translateY(-12px);
}
</style>
