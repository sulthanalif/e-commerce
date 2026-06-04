<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue'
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

const tc = computed(() => props.event.theme_color || '#ef4444')

// ── Countdown ──────────────────────────────────────────────────────────────
const time = ref({ d: 0, h: 0, m: 0, s: 0 })
let timer: ReturnType<typeof setInterval> | null = null

const calcTime = () => {
    const end = props.event.config?.countdown_end
        ? new Date(props.event.config.countdown_end)
        : props.event.end_date ? new Date(props.event.end_date + 'T23:59:59') : null
    if (!end) return
    const diff = Math.max(0, end.getTime() - Date.now())
    time.value = {
        d: Math.floor(diff / 86400000),
        h: Math.floor((diff % 86400000) / 3600000),
        m: Math.floor((diff % 3600000) / 60000),
        s: Math.floor((diff % 60000) / 1000),
    }
}
onMounted(() => { calcTime(); timer = setInterval(calcTime, 1000) })
onUnmounted(() => { if (timer) clearInterval(timer) })
const pad = (n: number) => String(n).padStart(2, '0')

const fmtPrice = (n: number) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(n)

const discPct = (p: Product) =>
    p.discount_type === 'percentage' && p.discount_value ? p.discount_value : null

const units = computed(() => [
    { val: time.value.d, label: 'Hari' },
    { val: time.value.h, label: 'Jam' },
    { val: time.value.m, label: 'Menit' },
    { val: time.value.s, label: 'Detik' },
])
</script>

<template>
    <Head :title="`${event.name} — Flash Sale`" />
    <LandingLayout>

        <!-- ── Urgent marquee bar ──────────────────────────────────────────── -->
        <div class="text-white overflow-hidden py-2" :style="`background: ${tc}`">
            <div class="flex whitespace-nowrap" style="animation: marquee 20s linear infinite; width: max-content">
                <span v-for="i in 8" :key="i" class="inline-flex items-center gap-3 px-6 text-xs font-bold tracking-wider uppercase shrink-0">
                    ⚡ {{ event.config?.sale_badge || 'FLASH SALE' }}
                    <span class="opacity-50">•</span>
                    STOK TERBATAS
                    <span class="opacity-50">•</span>
                    HARGA TERENDAH HARI INI
                    <span class="opacity-50">•</span>
                </span>
            </div>
        </div>

        <!-- ── Hero ───────────────────────────────────────────────────────── -->
        <section
            class="relative overflow-hidden"
            :style="`background: linear-gradient(160deg, #0a0a0a 0%, #1c0303 50%, #2d0505 100%)`"
        >
            <!-- Glow orbs -->
            <div class="pointer-events-none absolute inset-0 overflow-hidden">
                <div class="absolute -top-32 left-1/3 w-[600px] h-[600px] rounded-full blur-[120px] opacity-25"
                    :style="`background: ${tc}`" />
                <div class="absolute bottom-0 right-0 w-80 h-80 rounded-full blur-[100px] opacity-15"
                    :style="`background: ${tc}`" />
            </div>

            <!-- Banner image -->
            <div v-if="event.banner_image"
                class="pointer-events-none absolute inset-0 bg-cover bg-center opacity-[0.08]"
                :style="`background-image: url('${event.banner_image}')`" />

            <div class="relative container mx-auto px-4 py-14 md:py-20 text-center text-white">
                <!-- Badge -->
                <div class="inline-flex items-center gap-2 mb-5 text-xs font-black tracking-[0.2em] uppercase px-4 py-1.5 rounded-full border"
                    :style="`color:${tc}; border-color:${tc}60; background:${tc}18`">
                    ⚡ {{ event.config?.sale_badge || 'FLASH SALE' }}
                </div>

                <!-- Title -->
                <h1 class="text-5xl md:text-7xl lg:text-8xl font-black leading-[0.9] mb-4 tracking-tight"
                    :style="`color:${tc}; text-shadow: 0 0 60px ${tc}60`">
                    {{ event.headline || event.name }}
                </h1>

                <p class="text-base md:text-lg text-white/60 max-w-lg mx-auto mb-10">
                    {{ event.subheadline || 'Penawaran terbatas! Segera dapatkan produk favoritmu sebelum kehabisan.' }}
                </p>

                <!-- Countdown -->
                <div class="inline-flex flex-col items-center gap-3">
                    <p class="text-xs font-semibold tracking-[0.15em] uppercase text-white/40">Berakhir dalam</p>
                    <div class="flex items-center gap-2 md:gap-3">
                        <template v-for="(unit, i) in units" :key="unit.label">
                            <div class="flex flex-col items-center">
                                <div class="w-16 h-16 md:w-20 md:h-20 lg:w-24 lg:h-24 rounded-2xl flex items-center justify-center relative overflow-hidden border"
                                    :style="`background: rgba(255,255,255,0.05); border-color:${tc}30`">
                                    <div class="absolute inset-0 opacity-30" :style="`background: linear-gradient(to bottom, ${tc}, transparent)`" />
                                    <span class="relative z-10 text-2xl md:text-3xl lg:text-4xl font-black font-mono text-white tabular-nums">
                                        {{ pad(unit.val) }}
                                    </span>
                                </div>
                                <span class="mt-1.5 text-[10px] md:text-xs font-semibold uppercase tracking-widest text-white/40">
                                    {{ unit.label }}
                                </span>
                            </div>
                            <span v-if="i < 3" class="text-2xl font-black text-white/30 mb-5 self-start mt-4">:</span>
                        </template>
                    </div>
                </div>

                <!-- CTA -->
                <div class="mt-10">
                    <a href="#products"
                        class="inline-flex items-center gap-2 font-bold px-8 py-3.5 rounded-full text-white transition-all hover:scale-105 hover:brightness-110 active:scale-95"
                        :style="`background: ${tc}; box-shadow: 0 8px 30px ${tc}60`">
                        Lihat Semua Produk <ChevronRight class="h-4 w-4" />
                    </a>
                </div>
            </div>
        </section>

        <!-- ── Breadcrumb ──────────────────────────────────────────────────── -->
        <nav class="container mx-auto px-4 py-3 flex items-center gap-1.5 text-sm text-muted-foreground border-b">
            <Link href="/" class="hover:text-foreground flex items-center gap-1">
                <Home class="h-3.5 w-3.5" /> Beranda
            </Link>
            <ChevronRight class="h-3 w-3 opacity-40" />
            <span class="font-medium" :style="`color: ${tc}`">{{ event.name }}</span>
        </nav>

        <!-- ── Products ────────────────────────────────────────────────────── -->
        <section id="products" class="container mx-auto px-4 pt-8 pb-20">
            <div class="flex items-center gap-3 mb-7">
                <span class="inline-block w-1 h-7 rounded-full" :style="`background:${tc}`"></span>
                <h2 class="text-xl md:text-2xl font-black">Produk Flash Sale</h2>
                <span class="text-sm text-muted-foreground bg-muted rounded-full px-2.5 py-0.5 tabular-nums">
                    {{ products.length }} produk
                </span>
            </div>

            <div v-if="!products.length" class="py-24 text-center text-muted-foreground">
                <p class="text-5xl mb-4">⚡</p>
                <p class="text-lg font-semibold">Belum ada produk di event ini.</p>
            </div>

            <div v-else class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-3 md:gap-4">
                <article v-for="p in products" :key="p.id"
                    class="group relative flex flex-col rounded-2xl bg-card border overflow-hidden
                           hover:shadow-lg hover:-translate-y-0.5 transition-all duration-200">

                    <!-- Discount badge -->
                    <div v-if="discPct(p)"
                        class="absolute top-2.5 left-2.5 z-10 w-10 h-10 rounded-full flex items-center justify-center text-[11px] font-black text-white shadow-md"
                        :style="`background:${tc}`">
                        -{{ discPct(p) }}%
                    </div>

                    <!-- Wishlist -->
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
                            <ShoppingCart class="h-3.5 w-3.5" /> Beli Sekarang
                        </button>
                    </div>
                </article>
            </div>
        </section>

    </LandingLayout>

    <AddToCartModal :product="modalProduct" @close="modalProduct = null" />
</template>

<style scoped>
@keyframes marquee {
    0%   { transform: translateX(0) }
    100% { transform: translateX(-50%) }
}
</style>
