<script setup lang="ts">
import { ref, computed } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import LandingLayout from '@/layouts/LandingLayout.vue'
import { useWishlist } from '@/composables/useWishlist'
import { ShoppingCart, Heart, Home, ChevronRight, ArrowUpRight, Sparkles } from 'lucide-vue-next'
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
                <h2 class="text-xl md:text-2xl font-black">Koleksi Terbaru</h2>
                <span class="text-sm text-muted-foreground bg-muted rounded-full px-2.5 py-0.5 tabular-nums">
                    {{ products.length }} produk
                </span>
            </div>

            <div v-if="!products.length" class="py-24 text-center text-muted-foreground">
                <Sparkles class="h-14 w-14 mx-auto mb-4 opacity-20" />
                <p class="text-lg font-semibold">Belum ada produk baru saat ini.</p>
                <Link :href="route('shop')"
                    class="mt-3 inline-flex items-center gap-1 text-sm hover:underline font-medium"
                    :style="`color:${tc}`">
                    Lihat semua produk <ArrowUpRight class="h-3.5 w-3.5" />
                </Link>
            </div>

            <div v-else class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-3 md:gap-4">
                <article v-for="p in products" :key="p.id"
                    class="group relative flex flex-col rounded-2xl bg-card border overflow-hidden
                           hover:shadow-lg hover:-translate-y-0.5 transition-all duration-200">

                    <!-- NEW pill -->
                    <div class="absolute top-2.5 left-2.5 z-10 text-white text-[10px] font-black px-2 py-0.5 rounded-full shadow"
                        :style="`background:${tc}`">
                        NEW
                    </div>
                    <!-- Discount -->
                    <div v-if="discPct(p)"
                        class="absolute top-2.5 left-12 z-10 text-white text-[10px] font-black px-2 py-0.5 rounded-full shadow bg-rose-500">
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
                            class="w-full py-2.5 rounded-xl text-xs font-bold border-2 flex items-center justify-center gap-1.5 transition-all active:scale-95"
                            :style="`border-color:${tc}; color:${tc}`"
                            @mouseenter="(e) => { const el = e.currentTarget as HTMLElement; el.style.background=tc; el.style.color='white' }"
                            @mouseleave="(e) => { const el = e.currentTarget as HTMLElement; el.style.background=''; el.style.color=tc }"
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
