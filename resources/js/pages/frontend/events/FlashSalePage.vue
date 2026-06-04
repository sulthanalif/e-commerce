<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue'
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

        <!-- ── Marquee bar ────────────────────────────────────────────────── -->
        <div class="overflow-hidden py-2.5" :style="`background:${tc}`">
            <div class="marquee-track flex whitespace-nowrap select-none">
                <span v-for="i in 10" :key="i"
                    class="inline-flex items-center gap-4 px-8 text-[11px] font-black tracking-[0.18em] uppercase text-white shrink-0">
                    ⚡ {{ event.config?.sale_badge || 'FLASH SALE' }}
                    <span class="opacity-40">◆</span>
                    STOK TERBATAS
                    <span class="opacity-40">◆</span>
                    HARGA TERENDAH HARI INI
                    <span class="opacity-40">◆</span>
                </span>
            </div>
        </div>

        <!-- ── Hero ───────────────────────────────────────────────────────── -->
        <section class="relative overflow-hidden" style="background:#0a0a0a">

            <!-- Radial glow merah di tengah-bawah -->
            <div class="pointer-events-none absolute inset-0"
                :style="`background: radial-gradient(ellipse 90% 60% at 50% 100%, ${tc}30 0%, transparent 65%)`" />

            <!-- Glow sudut kiri atas -->
            <div class="pointer-events-none absolute -top-32 -left-32 w-[500px] h-[500px] rounded-full blur-[160px]"
                :style="`background:${tc}; opacity:0.10`" />

            <!-- Banner image (jika ada) -->
            <div v-if="event.banner_image"
                class="pointer-events-none absolute inset-0 bg-cover bg-center opacity-[0.07]"
                :style="`background-image:url('${event.banner_image}')`" />

            <!-- Content -->
            <div class="relative z-10 container mx-auto px-4 py-16 md:py-20 flex flex-col items-center text-center text-white">

                <!-- Badge pill -->
                <div class="inline-flex items-center gap-2 mb-8 text-[11px] font-black tracking-[0.22em] uppercase px-5 py-2 rounded-full"
                    :style="`background:${tc}; color:white; box-shadow: 0 4px 20px ${tc}60`">
                    ⚡ {{ event.config?.sale_badge || 'FLASH SALE' }}
                </div>

                <!-- Title -->
                <h1 class="text-5xl md:text-7xl lg:text-8xl font-black leading-tight tracking-tight mb-4 max-w-3xl text-white">
                    {{ event.headline || event.name }}
                </h1>

                <!-- Garis dekoratif -->
                <div class="w-14 h-1 rounded-full mb-6" :style="`background:${tc}`"></div>

                <!-- Subheadline -->
                <p class="text-base md:text-lg text-white/65 max-w-sm mx-auto mb-10 leading-relaxed">
                    {{ event.subheadline || 'Penawaran terbatas! Segera dapatkan produk favoritmu sebelum kehabisan.' }}
                </p>

                <!-- Countdown -->
                <div class="flex flex-col items-center gap-3 mb-10">
                    <p class="text-[10px] font-bold tracking-[0.22em] uppercase text-white/35">⏱ Berakhir Dalam</p>
                    <div class="flex items-center gap-1.5 md:gap-2">
                        <template v-for="(unit, i) in units" :key="unit.label">
                            <div class="flex flex-col items-center gap-1.5">
                                <div class="w-[72px] h-[72px] md:w-[86px] md:h-[86px] rounded-xl flex items-center justify-center"
                                    :style="`background:rgba(255,255,255,0.05); border:1.5px solid ${tc}50; box-shadow: 0 0 16px ${tc}20`">
                                    <span class="text-[2.1rem] md:text-[2.4rem] font-black font-mono text-white tabular-nums leading-none"
                                        :style="`text-shadow: 0 0 24px ${tc}80`">
                                        {{ pad(unit.val) }}
                                    </span>
                                </div>
                                <span class="text-[10px] font-semibold uppercase tracking-widest text-white/35">
                                    {{ unit.label }}
                                </span>
                            </div>
                            <!-- Separator titik dua center dengan kotak angka -->
                            <span v-if="i < 3"
                                class="text-white/30 text-2xl font-black leading-none self-center mb-4">:</span>
                        </template>
                    </div>
                </div>

                <!-- CTA -->
                <a href="#products"
                    class="inline-flex items-center gap-2.5 font-bold px-8 py-3.5 rounded-full text-sm transition-all hover:scale-105 active:scale-95"
                    style="background:white; color:#111827; box-shadow: 0 6px 24px rgba(255,255,255,0.15)">
                    Lihat Semua Produk
                    <span class="w-5 h-5 rounded-full flex items-center justify-center text-white"
                        :style="`background:${tc}`">
                        <ChevronRight class="h-3 w-3" />
                    </span>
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
                            <h2 class="text-2xl font-black text-gray-900 leading-tight">Produk Flash Sale</h2>
                            <p class="text-sm text-gray-500 mt-0.5">⚡ {{ products.length }} produk penawaran terbatas</p>
                        </div>
                    </div>
                    <a href="#" class="hidden sm:flex items-center gap-1.5 text-sm font-semibold transition-colors hover:opacity-80" :style="`color:${tc}`">
                        Lihat Semua <ChevronRight class="h-4 w-4" />
                    </a>
                </div>

                <!-- Empty -->
                <div v-if="!products.length" class="bg-white rounded-2xl py-20 text-center shadow-sm">
                    <p class="text-5xl mb-4">⚡</p>
                    <p class="text-lg font-bold text-gray-700">Belum ada produk di event ini</p>
                    <p class="text-sm text-gray-400 mt-1">Pantau terus, produk baru segera hadir!</p>
                </div>

                <!-- Grid -->
                <div v-else class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-3 md:gap-4">
                    <article v-for="p in products" :key="p.id"
                        class="group bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden flex flex-col hover:shadow-md hover:-translate-y-1 transition-all duration-200">

                        <!-- Image area -->
                        <div class="relative">
                            <Link :href="route('product.detail', p.id)">
                                <div class="aspect-square bg-gray-50 overflow-hidden">
                                    <img :src="p.image || '/images/default.jpg'" :alt="p.name"
                                        class="w-full h-full object-contain p-3 group-hover:scale-105 transition-transform duration-300"
                                        @error="($event.target as HTMLImageElement).src = '/images/default.jpg'" loading="lazy" />
                                </div>
                            </Link>
                            <!-- Discount badge -->
                            <div v-if="discPct(p)"
                                class="absolute top-2.5 left-2.5 h-9 w-9 rounded-full flex items-center justify-center text-[11px] font-black text-white shadow-md"
                                :style="`background:${tc}`">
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
                                <i class="fa-solid fa-bag-shopping"></i> Beli Sekarang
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
.marquee-track {
    animation: marquee-scroll 28s linear infinite;
    width: max-content;
}
@keyframes marquee-scroll {
    0%   { transform: translateX(0) }
    100% { transform: translateX(-50%) }
}
</style>
