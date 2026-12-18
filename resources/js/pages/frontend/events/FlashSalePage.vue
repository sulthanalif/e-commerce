<script setup lang="ts">
import AddToCartModal, {
    type ModalProduct,
} from '@/Components/frontend/AddToCartModal.vue';
import { useWishlist } from '@/composables/useWishlist';
import LandingLayout from '@/layouts/LandingLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, ref } from 'vue';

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
    created_at?: number;
    rating?: number;
    sold?: number;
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

const tc = computed(() => props.event.theme_color || '#ef4444');
const textColor = computed(() => props.event.config?.text_color || '#ffffff');
const bgColor = computed(() => props.event.config?.bg_color || '#0a0a0a');
const btnColor = computed(() => props.event.config?.btn_color || tc.value);
const btnTextColor = computed(
    () => props.event.config?.btn_text_color || '#ffffff',
);

// ── Countdown ──────────────────────────────────────────────────────────────
const time = ref({ d: 0, h: 0, m: 0, s: 0 });
let timer: ReturnType<typeof setInterval> | null = null;

const calculateTime = () => {
    const end = props.event.config?.countdown_end
        ? new Date(props.event.config.countdown_end).getTime()
        : new Date(props.event.end_date || '').getTime();
    const now = new Date().getTime();
    const diff = end - now;
    if (diff <= 0) {
        time.value = { d: 0, h: 0, m: 0, s: 0 };
        if (timer) clearInterval(timer);
        return;
    }
    time.value = {
        d: Math.floor(diff / (1000 * 60 * 60 * 24)),
        h: Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60)),
        m: Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60)),
        s: Math.floor((diff % (1000 * 60)) / 1000),
    };
};

onMounted(() => {
    calculateTime();
    timer = setInterval(calculateTime, 1000);
});
onUnmounted(() => timer && clearInterval(timer));

const pad = (n: number) => n.toString().padStart(2, '0');
const units = computed(() => [
    { label: 'Hari', val: time.value.d },
    { label: 'Jam', val: time.value.h },
    { label: 'Menit', val: time.value.m },
    { label: 'Detik', val: time.value.s },
]);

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

// Semua produk event dikirim sekaligus (tanpa paginasi), jadi urutkan di browser.
const sortBy = ref('terbaru');
const finalPrice = (p: Product) => p.discounted_price ?? p.min_price;
const sortedProducts = computed(() => {
    const list = [...props.products];
    if (sortBy.value === 'terbaru')
        list.sort((a, b) => (b.created_at ?? 0) - (a.created_at ?? 0));
    else if (sortBy.value === 'diskon')
        list.sort(
            (a, b) =>
                (discPct(b) ?? 0) - (discPct(a) ?? 0) ||
                finalPrice(a) - finalPrice(b),
        );
    else if (sortBy.value === 'harga-asc')
        list.sort((a, b) => finalPrice(a) - finalPrice(b));
    else if (sortBy.value === 'harga-desc')
        list.sort((a, b) => finalPrice(b) - finalPrice(a));
    else if (sortBy.value === 'rating')
        list.sort((a, b) => (b.rating ?? 0) - (a.rating ?? 0));
    else if (sortBy.value === 'populer')
        list.sort((a, b) => (b.sold ?? 0) - (a.sold ?? 0));
    return list;
});
</script>

<template>
    <Head :title="`${event.name} — Flash Sale`" />
    <LandingLayout>
        <!-- ── Hero Banner ────────────────────────────────────────────────── -->
        <section
            class="position-relative overflow-hidden"
            :style="`background-color:${bgColor}`"
        >
            <!-- Deep Glow Background -->
            <div
                class="pe-none position-absolute overflow-hidden"
                style="inset: 0"
            >
                <div
                    class="position-absolute translate-middle-x rounded-circle start-50 opacity-40 blur-[120px]"
                    style="bottom: -20%; width: 120%; height: 70%"
                    :style="`background: radial-gradient(circle, ${tc} 0%, transparent 70%)`"
                />
                <div
                    class="position-absolute rounded-circle opacity-20 blur-[150px]"
                    style="
                        top: -10rem;
                        left: -10rem;
                        width: 600px;
                        height: 600px;
                    "
                    :style="`background:${tc}`"
                />
            </div>

            <!-- Banner Image Texture -->
            <div
                v-if="event.banner_image"
                class="pe-none position-absolute mix-blend-luminosity"
                style="
                    inset: 0;
                    background-size: cover;
                    background-position: center;
                    opacity: 0.1;
                "
                :style="`background-image:url('${event.banner_image}')`"
            />

            <!-- Content Area -->
            <div
                class="position-relative jp-container d-flex flex-column align-items-center justify-content-center hero-content"
                style="z-index: 10; min-height: 700px"
            >
                <div
                    class="d-flex flex-column align-items-center mx-auto w-100 text-center"
                    style="max-width: 64rem"
                >
                    <!-- Flash Badge -->
                    <div
                        class="d-inline-flex align-items-center rounded-pill gap-2 border border-white/10 bg-white/5 px-3 py-1 shadow-2xl backdrop-blur-md"
                        style="margin-bottom: 1.25rem"
                    >
                        <span
                            class="rounded-circle flex-shrink-0 animate-pulse"
                            style="
                                width: 6px;
                                height: 6px;
                                display: inline-block;
                            "
                            :style="`background:${tc}`"
                        ></span>
                        <span
                            class="text-uppercase text-white"
                            style="
                                font-size: 9px;
                                font-weight: 900;
                                letter-spacing: 0.35em;
                            "
                        >
                            {{ event.config?.sale_badge || 'FLASH SALE' }}
                        </span>
                    </div>

                    <!-- Main Headline -->
                    <h1
                        class="fst-italic user-select-none text-white"
                        style="
                            font-size: clamp(2.5rem, 7vw, 5rem);
                            line-height: 0.85;
                            letter-spacing: -0.05em;
                            font-weight: 1000;
                            margin-bottom: 1.5rem;
                        "
                        :style="`text-shadow: 0 20px 60px rgba(0,0,0,0.5), 0 0 40px ${tc}40; color:${textColor}`"
                    >
                        {{ event.headline || event.name }}
                    </h1>

                    <!-- Decorative Line -->
                    <div
                        class="d-flex align-items-center w-100 gap-4"
                        style="
                            max-width: 20rem;
                            opacity: 0.5;
                            margin-bottom: 1.5rem;
                        "
                    >
                        <div
                            class="flex-1"
                            style="
                                height: 1px;
                                flex: 1;
                                background: linear-gradient(
                                    to right,
                                    transparent,
                                    rgba(255, 255, 255, 0.4)
                                );
                            "
                        ></div>
                        <div
                            class="border border-white/60"
                            style="
                                width: 8px;
                                height: 8px;
                                transform: rotate(45deg);
                            "
                            :style="`background:${tc}`"
                        ></div>
                        <div
                            class="flex-1"
                            style="
                                height: 1px;
                                flex: 1;
                                background: linear-gradient(
                                    to left,
                                    transparent,
                                    rgba(255, 255, 255, 0.4)
                                );
                            "
                        ></div>
                    </div>

                    <!-- Subheadline -->
                    <p
                        class="fw-medium lh-base"
                        style="
                            font-size: clamp(0.875rem, 1.5vw, 1.125rem);
                            max-width: 36rem;
                            margin-bottom: 2rem;
                            opacity: 0.8;
                        "
                        :style="`color:${textColor}`"
                    >
                        {{
                            event.subheadline ||
                            'Penawaran terbatas! Segera dapatkan produk favoritmu sebelum kehabisan.'
                        }}
                    </p>

                    <!-- Large Countdown -->
                    <div
                        class="d-flex flex-column align-items-center gap-3"
                        style="margin-bottom: 2.5rem"
                    >
                        <div class="d-flex align-items-center gap-md-4 gap-3">
                            <template
                                v-for="(unit, i) in units"
                                :key="unit.label"
                            >
                                <div
                                    class="d-flex flex-column align-items-center gap-2"
                                >
                                    <div
                                        class="position-relative d-flex align-items-center justify-content-center rounded-4 countdown-box border border-white/10 bg-white/5 shadow-2xl"
                                    >
                                        <span
                                            class="font-monospace fw-black"
                                            style="
                                                font-size: clamp(
                                                    1.25rem,
                                                    3vw,
                                                    2.25rem
                                                );
                                                letter-spacing: -0.05em;
                                            "
                                            :style="`color:${textColor}; text-shadow: 0 0 20px ${tc}80`"
                                        >
                                            {{ pad(unit.val) }}
                                        </span>
                                        <div
                                            class="position-absolute rounded-4"
                                            style="
                                                inset: 0;
                                                background: linear-gradient(
                                                    135deg,
                                                    rgba(255, 255, 255, 0.05),
                                                    transparent
                                                );
                                                opacity: 0;
                                            "
                                        ></div>
                                    </div>
                                    <span
                                        class="text-uppercase fw-black text-white"
                                        style="
                                            font-size: 9px;
                                            letter-spacing: 0.25em;
                                            opacity: 0.4;
                                        "
                                    >
                                        {{ unit.label }}
                                    </span>
                                </div>
                                <span
                                    v-if="i < 3"
                                    class="fw-black align-self-start text-white"
                                    style="
                                        font-size: clamp(1rem, 2vw, 1.75rem);
                                        margin-top: 1rem;
                                        opacity: 0.2;
                                    "
                                    >:</span
                                >
                            </template>
                        </div>
                    </div>

                    <!-- Action Button -->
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
                        LIHAT SEMUA PENAWARAN
                        <i
                            class="fa-solid fa-arrow-down ms-2 animate-bounce"
                        ></i>
                    </a>
                </div>
            </div>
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
        <section id="products" class="jp-section-surface py-16 md:py-24">
            <div class="jp-container">
                <!-- Section header -->
                <div class="jp-section-header">
                    <div class="jp-section-header-left">
                        <div class="d-flex align-items-start gap-3">
                            <span
                                class="rounded-pill mt-1 flex-shrink-0"
                                style="width: 6px; height: 2.5rem"
                                :style="`background:${tc}; box-shadow: 0 0 10px ${tc}60`"
                            ></span>
                            <div>
                                <h2
                                    class="text-uppercase fw-black text-dark"
                                    style="
                                        font-size: clamp(1.25rem, 3vw, 2.25rem);
                                        letter-spacing: -0.02em;
                                        line-height: 1;
                                    "
                                >
                                    Produk Pilihan
                                </h2>
                                <p
                                    class="fw-medium mt-2 mb-0"
                                    style="font-size: 0.875rem"
                                >
                                    ⚡
                                    <span
                                        class="fw-bold"
                                        :style="`color:${tc}`"
                                        >{{ products.length }}</span
                                    >
                                    penawaran terbatas yang tidak boleh
                                    dilewatkan
                                </p>
                            </div>
                        </div>
                    </div>
                    <div
                        class="jp-section-header-right d-flex align-items-center gap-3"
                    >
                        <select
                            v-if="products.length > 1"
                            v-model="sortBy"
                            class="jp-sort-select"
                            aria-label="Urutkan produk"
                        >
                            <option value="terbaru">Terbaru</option>
                            <option value="harga-asc">Harga: Terendah</option>
                            <option value="harga-desc">Harga: Tertinggi</option>
                            <option value="diskon">Diskon Tertinggi</option>
                            <option value="rating">Rating Tertinggi</option>
                            <option value="populer">Terlaris</option>
                        </select>
                        <Link
                            :href="route('shop')"
                            class="jp-see-all"
                            :style="`color:${tc}`"
                        >
                            Eksplor Semua
                            <i class="fa-solid fa-chevron-right ms-1"></i>
                        </Link>
                    </div>
                </div>

                <!-- Empty -->
                <div
                    v-if="!products.length"
                    class="rounded-4 border-light mx-auto border bg-white py-5 text-center shadow-xl"
                    style="max-width: 42rem"
                >
                    <div
                        class="rounded-circle bg-light d-flex align-items-center justify-content-center mx-auto mb-4 text-secondary"
                        style="width: 5rem; height: 5rem"
                    >
                        <i class="fa-solid fa-bolt" style="font-size: 2rem"></i>
                    </div>
                    <h3
                        class="fw-black text-dark text-uppercase"
                        style="font-size: 1.25rem; letter-spacing: -0.02em"
                    >
                        Belum ada produk
                    </h3>
                    <p class="fw-medium mt-2 mb-0 text-secondary">
                        Pantau terus, produk eksklusif segera hadir!
                    </p>
                </div>

                <!-- Grid -->
                <div v-else class="jp-product-grid-5">
                    <article
                        v-for="p in sortedProducts"
                        :key="p.id"
                        class="jp-product-card"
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

                            <!-- Badges -->
                            <div class="jp-product-card-badges">
                                <span
                                    v-if="discPct(p)"
                                    class="jp-badge jp-badge-sale"
                                    >-{{ discPct(p) }}%</span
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
                                class="jp-btn-cart justify-content-center w-100 py-2"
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
                                <i class="fa-solid fa-cart-plus me-1"></i>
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
.hero-content {
    padding-top: 3.5rem;
    padding-bottom: 3.5rem;
}
@media (min-width: 768px) {
    .hero-content {
        padding-top: 4.5rem;
        padding-bottom: 4.5rem;
    }
}
.countdown-box {
    width: 4rem;
    height: 4rem;
}
@media (min-width: 768px) {
    .countdown-box {
        width: 5.5rem;
        height: 5.5rem;
    }
}
.jp-product-card {
    transition: all 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);
}
.jp-product-card:hover {
    transform: translateY(-8px);
}
</style>
