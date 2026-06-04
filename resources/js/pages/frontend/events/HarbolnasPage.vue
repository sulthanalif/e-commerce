<script setup lang="ts">
import { ref, computed } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import LandingLayout from '@/layouts/LandingLayout.vue'
import { useWishlist } from '@/composables/useWishlist'
import { Home, ChevronRight } from 'lucide-vue-next'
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
        <nav class="bg-white border-b">
            <div class="container mx-auto px-4 py-3 flex items-center gap-1.5 text-sm text-gray-500">
                <Link href="/" class="hover:text-gray-800 flex items-center gap-1 transition-colors">
                    <Home class="h-3.5 w-3.5" /> Beranda
                </Link>
                <ChevronRight class="h-3 w-3 opacity-40" />
                <span class="font-semibold" :style="`color:${tc}`">{{ event.name }}</span>
            </div>
        </nav>

        <!-- ── Products ────────────────────────────────────────────────────── -->
        <section id="products" class="bg-gray-50 py-10 md:py-14">
            <div class="container mx-auto px-4">

                <!-- Section header -->
                <div class="flex items-center justify-between mb-8">
                    <div class="flex items-center gap-3">
                        <span class="w-1.5 h-10 rounded-full flex-shrink-0" :style="`background:${tc}`"></span>
                        <div>
                            <h2 class="text-2xl font-black text-gray-900 leading-tight">Produk Pilihan {{ badge }}</h2>
                            <p class="text-sm text-gray-500 mt-0.5">🎉 {{ products.length }} penawaran spesial hari ini</p>
                        </div>
                    </div>
                    <span class="hidden sm:inline-flex items-center gap-1.5 text-xs font-bold px-3 py-1.5 rounded-full text-white shadow" :style="`background:${tc}`">
                        🛍️ {{ badge }} Sale
                    </span>
                </div>

                <!-- Empty -->
                <div v-if="!products.length" class="bg-white rounded-2xl py-20 text-center shadow-sm">
                    <p class="text-5xl mb-4">🎉</p>
                    <p class="text-lg font-bold text-gray-700">Belum ada produk di event ini</p>
                    <p class="text-sm text-gray-400 mt-1">Pantau terus, produk baru segera hadir!</p>
                </div>

                <!-- Grid -->
                <div v-else class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-3 md:gap-4">
                    <article v-for="p in products" :key="p.id"
                        class="group bg-white rounded-2xl overflow-hidden flex flex-col transition-all duration-200 hover:-translate-y-1"
                        :style="p.discounted_price ? `box-shadow: 0 2px 8px 0 ${tc}22, 0 0 0 2px ${tc}33` : 'box-shadow: 0 1px 4px rgba(0,0,0,0.06); border: 1px solid #f3f4f6'">

                        <!-- Image area -->
                        <div class="relative">
                            <Link :href="route('product.detail', p.id)">
                                <div class="aspect-square bg-gray-50 overflow-hidden">
                                    <img :src="p.image || '/images/default.jpg'" :alt="p.name"
                                        class="w-full h-full object-contain p-3 group-hover:scale-105 transition-transform duration-300"
                                        @error="($event.target as HTMLImageElement).src = '/images/default.jpg'" loading="lazy" />
                                </div>
                            </Link>
                            <!-- Discount badge (ribbon) -->
                            <div v-if="discPct(p)"
                                class="absolute top-3 -left-px text-white text-[11px] font-black pl-3 pr-2.5 py-0.5 shadow"
                                :style="`background:${tc}; border-radius:0 6px 6px 0`">
                                -{{ discPct(p) }}%
                            </div>
                            <!-- Wishlist -->
                            <button
                                class="absolute top-2.5 right-2.5 w-8 h-8 rounded-full bg-white shadow-md border border-gray-100 flex items-center justify-center text-sm transition-all hover:scale-110"
                                :class="isInWishlist(p.id) ? 'text-red-500' : 'text-gray-400'"
                                :aria-label="isInWishlist(p.id) ? 'Hapus wishlist' : 'Tambah wishlist'"
                                @click.prevent="toggleWishlist({ id: p.id, name: p.name, price: p.discounted_price ?? p.min_price, image: p.image, brand: '' })">
                                <i :class="isInWishlist(p.id) ? 'fa-solid fa-heart' : 'fa-regular fa-heart'"></i>
                            </button>
                        </div>

                        <!-- Body -->
                        <div class="p-3 flex-1 flex flex-col gap-2">
                            <Link :href="route('product.detail', p.id)">
                                <h3 class="text-[13px] font-semibold text-gray-800 line-clamp-2 leading-snug hover:opacity-70 transition-opacity">{{ p.name }}</h3>
                            </Link>
                            <div class="mt-auto pt-2 border-t border-gray-100">
                                <p v-if="p.discounted_price" class="text-[11px] text-gray-400 line-through leading-none mb-1">{{ fmtPrice(p.min_price) }}</p>
                                <p class="text-base font-black leading-tight" :style="p.discounted_price ? `color:${tc}` : 'color:#111827'">
                                    {{ fmtPrice(p.discounted_price ?? p.min_price) }}
                                </p>
                            </div>
                        </div>

                        <!-- Footer -->
                        <div class="px-3 pb-3">
                            <button
                                class="w-full py-2.5 rounded-xl text-xs font-bold text-white flex items-center justify-center gap-1.5 transition-all hover:brightness-110 active:scale-95 disabled:opacity-40 disabled:cursor-not-allowed"
                                :style="`background:${tc}`"
                                :disabled="!p.skus?.length"
                                @click="p.skus?.length && (modalProduct = { id: p.id, name: p.name, brand: '', image: p.image, skus: p.skus })">
                                <i class="fa-solid fa-bag-shopping"></i> Tambah Keranjang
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
    from { transform: translateY(0) rotate(var(--r, 0deg)) }
    to   { transform: translateY(-12px) rotate(calc(var(--r, 0deg) + 15deg)) }
}
@keyframes spin  { to { transform: rotate(360deg) } }
@keyframes bounce {
    0%,100% { transform: translateY(0) }
    50%     { transform: translateY(-8px) }
}
</style>
