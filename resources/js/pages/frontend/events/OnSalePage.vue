<script setup lang="ts">
import { ref, computed } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import LandingLayout from '@/layouts/LandingLayout.vue'
import { useWishlist } from '@/composables/useWishlist'
import { ShoppingCart, Heart, Home, ChevronRight, CalendarDays, Tag } from 'lucide-vue-next'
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
                <h2 class="text-xl md:text-2xl font-black">Produk {{ label }}</h2>
                <span class="text-sm text-muted-foreground bg-muted rounded-full px-2.5 py-0.5 tabular-nums">
                    {{ products.length }} produk
                </span>
            </div>

            <div v-if="!products.length" class="py-24 text-center text-muted-foreground">
                <Tag class="h-14 w-14 mx-auto mb-4 opacity-20" />
                <p class="text-lg font-semibold">Belum ada produk di event ini.</p>
            </div>

            <div v-else class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-3 md:gap-4">
                <article v-for="p in products" :key="p.id"
                    class="group relative flex flex-col rounded-2xl bg-card border overflow-hidden
                           hover:shadow-lg hover:-translate-y-0.5 transition-all duration-200">

                    <!-- Corner flag badge -->
                    <div v-if="discInfo(p)"
                        class="absolute top-0 left-0 z-10 text-white text-[10px] font-black px-2 py-1 rounded-br-lg shadow"
                        :style="`background:${tc}`">
                        {{ discInfo(p)!.text }}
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
