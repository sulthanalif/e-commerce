<script setup lang="ts">
import { ref, computed } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import LandingLayout from '@/layouts/LandingLayout.vue'
import { useWishlist } from '@/composables/useWishlist'
import { ShoppingCart, Heart, Home, ChevronRight } from 'lucide-vue-next'
import AddToCartModal, { type ModalProduct } from '@/Components/frontend/AddToCartModal.vue'

interface ProductSku {
    id: string; sku_code: string; price: number; original_price: number | null; stock: number
    attributes: { name: string; value: string }[]
}
interface Product {
    id: string; sku_id?: string; name: string; slug: string; image: string
    min_price: number; discount_type?: string | null; discount_value?: number | null
    discounted_price?: number | null; skus?: ProductSku[]
}
interface EventData {
    id: string; name: string; slug: string; type: string
    headline: string | null; subheadline: string | null
    theme_color: string; banner_image: string | null
    start_date: string | null; end_date: string | null
    config: Record<string, any>
}

const props = defineProps<{ event: EventData; products: Product[] }>()
const { toggleItem: toggleWishlist, isInWishlist } = useWishlist()
const modalProduct = ref<ModalProduct | null>(null)

const tc    = computed(() => props.event.theme_color || '#7c3aed')
const badge = computed(() => props.event.config?.badge_text || '6.6')
const sub   = computed(() => props.event.config?.celebration_subtitle || 'Hari Belanja Online Nasional')

const fmtPrice = (n: number) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(n)

const discPct = (p: Product) =>
    p.discount_type === 'percentage' && p.discount_value ? p.discount_value : null

// Confetti items (deterministic positions)
const dots = Array.from({ length: 18 }, (_, i) => ({
    id: i,
    w:  [6,8,10,5,7,9][i % 6],
    h:  [6,8,5,9,7,6][i % 6],
    top:  `${((i * 137) % 80) + 5}%`,
    left: `${((i * 97) % 88) + 3}%`,
    bg: ['#f59e0b','#ec4899','#ef4444','#06b6d4','#10b981','#fbbf24','#a78bfa','#fb7185'][i % 8],
    opacity: [0.55, 0.70, 0.45, 0.65, 0.50][i % 5],
    rotate: `${(i * 37) % 180}deg`,
    delay: `${((i * 0.25) % 1.8).toFixed(2)}s`,
    dur:   `${1.6 + (i % 4) * 0.3}s`,
}))
</script>

<template>
    <Head :title="`${event.name} — Harbolnas ${badge}`" />
    <LandingLayout>

        <!-- ── Hero ───────────────────────────────────────────────────────── -->
        <section
            class="relative overflow-hidden"
            :style="`
                background: linear-gradient(150deg, ${tc} 0%, ${tc}cc 35%, #1a0a3d 70%, #0d0520 100%);
                min-height: 520px;
            `"
        >
            <!-- Decorative glow -->
            <div class="pointer-events-none absolute inset-0">
                <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[700px] h-[700px] rounded-full blur-[160px] opacity-20"
                    style="background: rgba(255,255,255,0.8)" />
            </div>

            <!-- Confetti dots -->
            <div v-for="d in dots" :key="d.id"
                class="absolute pointer-events-none rounded-sm"
                :style="{
                    width: d.w+'px', height: d.h+'px',
                    top: d.top, left: d.left,
                    background: d.bg, opacity: d.opacity,
                    transform: `rotate(${d.rotate})`,
                    animation: `dotFloat ${d.dur} ${d.delay} ease-in-out infinite alternate`,
                }" />

            <!-- Banner image -->
            <div v-if="event.banner_image"
                class="pointer-events-none absolute inset-0 bg-cover bg-center opacity-10"
                :style="`background-image:url('${event.banner_image}')`" />

            <!-- Content -->
            <div class="relative container mx-auto px-4 py-12 md:py-16 flex flex-col items-center text-center text-white">
                <!-- Sub-label -->
                <div class="inline-flex items-center gap-2 mb-3 px-4 py-1.5 rounded-full text-xs font-bold tracking-widest uppercase"
                    style="background:rgba(255,255,255,0.15); backdrop-filter:blur(6px)">
                    ✨ {{ sub }} ✨
                </div>

                <!-- Giant date number -->
                <div class="relative mb-2 select-none leading-none">
                    <span
                        class="font-black"
                        style="font-size: clamp(6rem, 20vw, 14rem); line-height: 1; letter-spacing: -0.03em;
                               text-shadow: 0 8px 40px rgba(0,0,0,0.5), 0 0 80px rgba(255,255,255,0.1);">
                        {{ badge }}
                    </span>
                    <span class="absolute -top-2 -right-4 text-3xl" style="animation: spin 4s linear infinite">✨</span>
                    <span class="absolute -bottom-2 -left-4 text-2xl" style="animation: bounce 1.4s ease-in-out infinite">🎉</span>
                </div>

                <!-- Headline -->
                <h1 class="text-3xl md:text-5xl font-black mb-3 leading-tight max-w-2xl">
                    {{ event.headline || event.name }}
                </h1>

                <p class="text-base text-white/70 max-w-md mb-8 leading-relaxed">
                    {{ event.subheadline || 'Promo spesial hari ini saja! Nikmati penawaran terbaik kami.' }}
                </p>

                <a href="#products"
                    class="inline-flex items-center gap-2 font-bold px-8 py-3.5 rounded-full transition-all hover:scale-105 active:scale-95"
                    style="background:rgba(255,255,255,0.18); border:2px solid rgba(255,255,255,0.35); backdrop-filter:blur(6px)">
                    🛍️ Lihat Semua Produk <ChevronRight class="h-4 w-4" />
                </a>
            </div>
        </section>

        <!-- ── Breadcrumb ──────────────────────────────────────────────────── -->
        <nav class="container mx-auto px-4 py-3 flex items-center gap-1.5 text-sm text-muted-foreground border-b">
            <Link href="/" class="hover:text-foreground flex items-center gap-1">
                <Home class="h-3.5 w-3.5" /> Beranda
            </Link>
            <ChevronRight class="h-3 w-3 opacity-40" />
            <span class="font-medium" :style="`color:${tc}`">{{ event.name }}</span>
        </nav>

        <!-- ── Products ────────────────────────────────────────────────────── -->
        <section id="products" class="container mx-auto px-4 pt-8 pb-20">
            <div class="flex items-center gap-3 mb-7">
                <span class="inline-block w-1 h-7 rounded-full" :style="`background:${tc}`"></span>
                <h2 class="text-xl md:text-2xl font-black">Produk Pilihan {{ badge }}</h2>
                <span class="text-sm text-muted-foreground bg-muted rounded-full px-2.5 py-0.5 tabular-nums">
                    {{ products.length }} produk
                </span>
            </div>

            <div v-if="!products.length" class="py-24 text-center text-muted-foreground">
                <p class="text-5xl mb-4">🎉</p>
                <p class="text-lg font-semibold">Belum ada produk di event ini.</p>
            </div>

            <div v-else class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-3 md:gap-4">
                <article v-for="p in products" :key="p.id"
                    class="group relative flex flex-col rounded-2xl bg-card border-2 overflow-hidden
                           hover:shadow-lg hover:-translate-y-0.5 transition-all duration-200"
                    :style="p.discounted_price ? `border-color:${tc}25` : 'border-color:transparent'">

                    <!-- Ribbon badge -->
                    <div v-if="discPct(p)"
                        class="absolute top-3.5 -left-0.5 z-10 text-white text-[11px] font-black pl-3 pr-2 py-0.5 shadow-md"
                        :style="`background:${tc}; clip-path:polygon(0 0,calc(100% - 5px) 0,100% 50%,calc(100% - 5px) 100%,0 100%)`">
                        -{{ discPct(p) }}%
                    </div>

                    <button type="button"
                        class="absolute top-2.5 right-2.5 z-10 w-7 h-7 rounded-full bg-white/90 dark:bg-black/50 shadow flex items-center justify-center transition-transform hover:scale-110"
                        :class="isInWishlist(p.id) ? 'text-red-500' : 'text-muted-foreground'"
                        @click.prevent="toggleWishlist({ id: p.id, name: p.name, price: p.discounted_price ?? p.min_price, image: p.image, brand: '' })">
                        <Heart class="h-3.5 w-3.5" :class="{'fill-current': isInWishlist(p.id)}" />
                    </button>

                    <Link :href="route('product.detail', p.id)" class="flex flex-col flex-1">
                        <div class="aspect-square overflow-hidden bg-muted">
                            <img :src="p.image" :alt="p.name"
                                class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" />
                        </div>
                        <div class="p-3 flex-1 flex flex-col gap-1">
                            <p class="text-[13px] font-medium line-clamp-2 leading-snug flex-1">{{ p.name }}</p>
                            <div v-if="p.discounted_price" class="mt-1">
                                <p class="text-[11px] text-muted-foreground line-through leading-none">{{ fmtPrice(p.min_price) }}</p>
                                <p class="text-sm font-black leading-tight" :style="`color:${tc}`">{{ fmtPrice(p.discounted_price) }}</p>
                            </div>
                            <p v-else class="text-sm font-black mt-1">{{ fmtPrice(p.min_price) }}</p>
                        </div>
                    </Link>

                    <div class="px-3 pb-3">
                        <button type="button"
                            class="w-full py-2.5 rounded-xl text-xs font-bold text-white flex items-center justify-center gap-1.5 transition-all hover:brightness-110 active:scale-95"
                            :style="`background:${tc}`"
                            :disabled="!p.skus?.length"
                            @click="p.skus?.length && (modalProduct = { id: p.id, name: p.name, brand: '', image: p.image, skus: p.skus })">
                            <ShoppingCart class="h-3.5 w-3.5" /> Tambah Keranjang
                        </button>
                    </div>
                </article>
            </div>
        </section>

    </LandingLayout>

    <AddToCartModal :product="modalProduct" @close="modalProduct = null" />
</template>

<style scoped>
@keyframes dotFloat {
    from { transform: translateY(0) rotate(var(--r, 0deg)) }
    to   { transform: translateY(-12px) rotate(calc(var(--r, 0deg) + 15deg)) }
}
@keyframes spin  { to { transform: rotate(360deg) } }
@keyframes bounce {
    0%,100% { transform: translateY(0) }
    50%     { transform: translateY(-8px) }
}
</style>
