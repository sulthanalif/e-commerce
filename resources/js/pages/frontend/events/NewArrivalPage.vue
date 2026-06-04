<script setup lang="ts">
import { ref, computed } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import LandingLayout from '@/layouts/LandingLayout.vue'
import { useWishlist } from '@/composables/useWishlist'
import { Home, ChevronRight, ArrowUpRight, Sparkles } from 'lucide-vue-next'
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

const tc = computed(() => props.event.theme_color || '#10b981')

const fmtPrice = (n: number) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(n)

const discPct = (p: Product) =>
    p.discount_type === 'percentage' && p.discount_value ? p.discount_value : null

const stats = computed(() => [
    { val: props.products.length, unit: 'Produk Baru' },
    { val: '100%', unit: 'Original' },
    { val: '1 Hari', unit: 'Pengiriman' },
])
</script>

<template>
    <Head :title="`${event.name} — New Arrival`" />
    <LandingLayout>

        <!-- ── Hero ───────────────────────────────────────────────────────── -->
        <section class="relative overflow-hidden" style="min-height: 340px">

            <!-- CASE A: banner image -->
            <template v-if="event.banner_image">
                <img :src="event.banner_image" :alt="event.name"
                    class="absolute inset-0 w-full h-full object-cover" />
                <div class="absolute inset-0" style="background:linear-gradient(to bottom, rgba(0,0,0,0) 0%, rgba(0,0,0,0.75) 100%)" />
                <div class="absolute bottom-0 inset-x-0 container mx-auto px-4 pb-10 text-white">
                    <div class="inline-flex items-center gap-1.5 text-[11px] font-bold tracking-widest uppercase px-3 py-1 rounded-full mb-3"
                        :style="`background:${tc}; color:white`">
                        <Sparkles class="h-3 w-3" /> NEW ARRIVAL
                    </div>
                    <h1 class="text-4xl md:text-5xl font-black leading-tight">{{ event.headline || event.name }}</h1>
                    <p class="text-base text-white/75 mt-2">{{ event.subheadline || 'Koleksi terbaru hadir untuk kamu.' }}</p>
                </div>
            </template>

            <!-- CASE B: no banner — colored hero -->
            <template v-else>
                <!-- Subtle grid pattern -->
                <div class="pointer-events-none absolute inset-0 opacity-[0.06]"
                    style="background-image: repeating-linear-gradient(45deg, white 0, white 1px, transparent 0, transparent 50%); background-size: 20px 20px" />
                <!-- Glow orb -->
                <div class="pointer-events-none absolute top-1/2 right-8 -translate-y-1/2 w-72 h-72 rounded-full blur-3xl opacity-25"
                    style="background: rgba(255,255,255,0.8)" />

                <div class="relative container mx-auto px-4 py-14 md:py-20 text-white">
                    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-8">
                        <!-- Left: content -->
                        <div class="flex-1 max-w-xl">
                            <div class="inline-flex items-center gap-1.5 text-[11px] font-bold tracking-widest uppercase px-3 py-1 rounded-full mb-5"
                                style="background:rgba(255,255,255,0.2)">
                                <Sparkles class="h-3 w-3" /> NEW ARRIVAL
                            </div>
                            <h1 class="text-4xl md:text-6xl font-black leading-tight mb-4"
                                style="text-shadow: 0 4px 20px rgba(0,0,0,0.15)">
                                {{ event.headline || event.name }}
                            </h1>
                            <p class="text-lg text-white/80 mb-7 max-w-md leading-relaxed">
                                {{ event.subheadline || 'Koleksi fresh yang baru hadir. Jadilah yang pertama memilikinya!' }}
                            </p>
                            <div class="flex items-center gap-3 flex-wrap">
                                <a href="#products"
                                    class="inline-flex items-center gap-2 font-bold px-7 py-3 rounded-full transition-all hover:scale-105 active:scale-95"
                                    style="background:rgba(255,255,255,0.2); border:2px solid rgba(255,255,255,0.4)">
                                    Lihat Koleksi <ChevronRight class="h-4 w-4" />
                                </a>
                                <Link :href="route('shop')"
                                    class="inline-flex items-center gap-1 text-sm text-white/70 hover:text-white transition-colors">
                                    Semua produk <ArrowUpRight class="h-3.5 w-3.5" />
                                </Link>
                            </div>
                        </div>

                        <!-- Right: stats -->
                        <div class="flex md:flex-col gap-6 md:gap-4 shrink-0">
                            <div v-for="s in stats" :key="s.unit"
                                class="flex flex-col items-center text-center bg-white/10 rounded-2xl px-5 py-4 backdrop-blur-sm">
                                <span class="text-2xl md:text-3xl font-black leading-none">{{ s.val }}</span>
                                <span class="text-[11px] text-white/70 mt-1 font-medium">{{ s.unit }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </template>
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
                            <h2 class="text-2xl font-black text-gray-900 leading-tight">Koleksi Terbaru</h2>
                            <p class="text-sm text-gray-500 mt-0.5">
                                <Sparkles class="inline h-3.5 w-3.5 -mt-0.5 mr-0.5" /> {{ products.length }} produk baru hadir
                            </p>
                        </div>
                    </div>
                    <Link :href="route('shop')"
                        class="hidden sm:flex items-center gap-1.5 text-sm font-semibold transition-colors hover:opacity-80"
                        :style="`color:${tc}`">
                        Semua Produk <ArrowUpRight class="h-4 w-4" />
                    </Link>
                </div>

                <!-- Empty -->
                <div v-if="!products.length" class="bg-white rounded-2xl py-20 text-center shadow-sm">
                    <Sparkles class="h-12 w-12 mx-auto mb-4 text-gray-200" />
                    <p class="text-lg font-bold text-gray-700">Belum ada produk baru saat ini</p>
                    <p class="text-sm text-gray-400 mt-1">Koleksi terbaru segera hadir!</p>
                    <Link :href="route('shop')" class="mt-4 inline-flex items-center gap-1 text-sm font-semibold hover:underline" :style="`color:${tc}`">
                        Lihat semua produk <ArrowUpRight class="h-3.5 w-3.5" />
                    </Link>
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
                            <!-- Badges -->
                            <div class="absolute top-2.5 left-2.5 flex flex-col gap-1">
                                <span class="text-white text-[10px] font-black px-2 py-0.5 rounded-full shadow" :style="`background:${tc}`">NEW</span>
                                <span v-if="discPct(p)" class="bg-rose-500 text-white text-[10px] font-black px-2 py-0.5 rounded-full shadow">-{{ discPct(p) }}%</span>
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
                                class="w-full py-2.5 rounded-xl text-xs font-bold flex items-center justify-center gap-1.5 transition-all active:scale-95 disabled:opacity-40 disabled:cursor-not-allowed border-2"
                                :style="`border-color:${tc}; color:${tc}`"
                                :disabled="!p.skus?.length"
                                @mouseenter="(e) => { const el = e.currentTarget as HTMLElement; el.style.background=tc; el.style.color='white' }"
                                @mouseleave="(e) => { const el = e.currentTarget as HTMLElement; el.style.background=''; el.style.color=tc }"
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
