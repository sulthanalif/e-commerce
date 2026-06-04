<script setup lang="ts">
import { ref, computed } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import LandingLayout from '@/layouts/LandingLayout.vue'
import { useWishlist } from '@/composables/useWishlist'
import { Home, ChevronRight, CalendarDays, Tag } from 'lucide-vue-next'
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

const tc    = computed(() => props.event.theme_color || '#2563eb')
const label = computed(() => props.event.config?.promo_label || 'SALE')

const fmtPrice = (n: number) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(n)

const discInfo = (p: Product) => {
    if (!p.discount_value) return null
    return p.discount_type === 'percentage'
        ? { text: `-${p.discount_value}%` }
        : { text: `-Rp${(p.discount_value / 1000).toFixed(0)}rb` }
}

const dateRange = computed(() => {
    const fmt = (d: string) =>
        new Date(d).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' })
    if (props.event.start_date && props.event.end_date)
        return `${fmt(props.event.start_date)} – ${fmt(props.event.end_date)}`
    if (props.event.end_date) return `s.d. ${fmt(props.event.end_date)}`
    return null
})
</script>

<template>
    <Head :title="`${event.name} — On Sale`" />
    <LandingLayout>

        <!-- ── Hero ───────────────────────────────────────────────────────── -->
        <section class="relative overflow-hidden" style="min-height: 340px">

            <!-- CASE A: has banner image -->
            <template v-if="event.banner_image">
                <img :src="event.banner_image" :alt="event.name"
                    class="absolute inset-0 w-full h-full object-cover" />
                <!-- Strong overlay: left-to-right gradient -->
                <div class="absolute inset-0"
                    :style="`background: linear-gradient(to right, ${tc}f2 0%, ${tc}bb 45%, ${tc}55 75%, transparent 100%)`" />
                <div class="relative container mx-auto px-4 py-16 md:py-20 text-white max-w-2xl">
                    <div class="inline-flex items-center gap-1.5 text-[11px] font-black tracking-widest uppercase px-3 py-1.5 rounded-full mb-4"
                        style="background:rgba(255,255,255,0.2); backdrop-filter:blur(4px)">
                        <Tag class="h-3 w-3" /> {{ label }}
                    </div>
                    <h1 class="text-4xl md:text-6xl font-black leading-tight mb-3">{{ event.headline || event.name }}</h1>
                    <p class="text-base text-white/80 max-w-md mb-4">
                        {{ event.subheadline || 'Harga terbaik untuk produk-produk pilihan kami.' }}
                    </p>
                    <p v-if="dateRange" class="text-sm text-white/60 flex items-center gap-1.5">
                        <CalendarDays class="h-3.5 w-3.5" /> {{ dateRange }}
                    </p>
                </div>
            </template>

            <!-- CASE B: no banner image — strong solid hero -->
            <template v-else>
                <!-- Base gradient (always strong, not transparent) -->
                <div class="absolute inset-0"
                    :style="`background: linear-gradient(135deg, ${tc} 0%, ${tc}cc 60%, ${tc}99 100%)`" />

                <!-- Decorative large "SALE" text watermark -->
                <div class="pointer-events-none absolute right-0 top-1/2 -translate-y-1/2 overflow-hidden leading-none select-none"
                    style="width: 55%">
                    <span class="block font-black text-white"
                        style="font-size: clamp(5rem, 15vw, 12rem); opacity: 0.1; letter-spacing: -0.04em; line-height:1">
                        SALE
                    </span>
                </div>

                <!-- Subtle glow -->
                <div class="pointer-events-none absolute -bottom-20 -left-20 w-80 h-80 rounded-full blur-3xl opacity-30"
                    style="background: rgba(255,255,255,0.5)" />

                <div class="relative container mx-auto px-4 py-14 md:py-20 text-white">
                    <div class="inline-flex items-center gap-1.5 text-[11px] font-black tracking-widest uppercase px-3 py-1.5 rounded-full mb-5"
                        style="background:rgba(255,255,255,0.2)">
                        <Tag class="h-3 w-3" /> {{ label }}
                    </div>
                    <h1 class="text-5xl md:text-7xl font-black leading-[1] mb-4 max-w-xl"
                        style="text-shadow: 0 4px 20px rgba(0,0,0,0.2)">
                        {{ event.headline || event.name }}
                    </h1>
                    <p class="text-lg text-white/80 max-w-lg mb-6">
                        {{ event.subheadline || 'Harga terbaik untuk produk-produk pilihan kami.' }}
                    </p>
                    <p v-if="dateRange" class="inline-flex items-center gap-1.5 text-sm text-white/70 bg-white/10 px-3 py-1.5 rounded-full">
                        <CalendarDays class="h-3.5 w-3.5" /> {{ dateRange }}
                    </p>
                    <div class="mt-7">
                        <a href="#products"
                            class="inline-flex items-center gap-2 font-bold px-7 py-3.5 rounded-full text-white transition-all hover:scale-105 active:scale-95"
                            style="background:rgba(255,255,255,0.2); border:2px solid rgba(255,255,255,0.4)">
                            Lihat Produk Sale <ChevronRight class="h-4 w-4" />
                        </a>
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
                            <h2 class="text-2xl font-black text-gray-900 leading-tight">Produk {{ label }}</h2>
                            <p class="text-sm text-gray-500 mt-0.5">
                                <Tag class="inline h-3.5 w-3.5 -mt-0.5 mr-0.5" /> {{ products.length }} produk tersedia
                            </p>
                        </div>
                    </div>
                    <p v-if="dateRange" class="hidden md:flex items-center gap-1.5 text-sm text-gray-500 bg-white rounded-full px-4 py-1.5 border border-gray-200 shadow-sm">
                        <CalendarDays class="h-3.5 w-3.5" /> {{ dateRange }}
                    </p>
                </div>

                <!-- Empty -->
                <div v-if="!products.length" class="bg-white rounded-2xl py-20 text-center shadow-sm">
                    <Tag class="h-12 w-12 mx-auto mb-4 text-gray-200" />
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
                            <div v-if="discInfo(p)"
                                class="absolute top-2.5 left-0 text-white text-[11px] font-black pl-3 pr-2.5 py-1 shadow-md"
                                :style="`background:${tc}; border-radius:0 6px 6px 0`">
                                {{ discInfo(p)!.text }}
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
