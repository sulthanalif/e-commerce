<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Eye, ShoppingCart, Star } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface Product {
    id: string;
    name: string;
    slug: string;
    image: string;
    min_price: number;
    category: string;
    brand_id: string;
}

const props = defineProps<{
    title: string;
    subtitle: string;
    products: Product[];
    categories: { id: string; name: string }[]; // Kategori yang dijadikan Tab
}>();

// State untuk Tab Aktif (0 berarti "Semua")
const activeTab = ref(0);

// Filter produk berdasarkan tab yang dipilih
const filteredProducts = computed(() => {
    if (activeTab.value === 0) return props.products.slice(0, 8);
    return props.products
        .filter(
            (p) =>
                p.category ===
                props.categories.find((c) => c.id === activeTab.value)?.name,
        )
        .slice(0, 8);
});

// Helper Format Rupiah
const formatPrice = (price: number) => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
    }).format(price);
};
</script>

<template>
    <section class="relative overflow-hidden bg-[#0b0c10] py-24">
        <div
            class="absolute top-0 right-0 h-[500px] w-[500px] rounded-full bg-blue-600/5 blur-[120px]"
        ></div>

        <div class="relative z-10 container mx-auto px-6">
            <div
                class="mb-12 flex flex-col justify-between gap-8 lg:flex-row lg:items-end"
            >
                <div class="space-y-2">
                    <span
                        class="text-[10px] font-black tracking-[0.4em] text-blue-500 uppercase"
                        >—— {{ subtitle }}</span
                    >
                    <h2
                        class="text-4xl font-black tracking-tighter text-white uppercase italic lg:text-5xl"
                    >
                        {{ title }}
                    </h2>
                </div>

                <div class="flex flex-wrap gap-2">
                    <button
                        @click="activeTab = 0"
                        :class="[
                            activeTab === 0
                                ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/20'
                                : 'bg-white/5 text-slate-400 hover:bg-white/10',
                        ]"
                        class="rounded-full px-6 py-2 text-[10px] font-black tracking-widest uppercase transition-all duration-300"
                    >
                        Semua
                    </button>
                    <button
                        v-for="cat in categories"
                        :key="cat.id"
                        @click="activeTab = cat.id"
                        :class="[
                            activeTab === cat.id
                                ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/20'
                                : 'bg-white/5 text-slate-400 hover:bg-white/10',
                        ]"
                        class="rounded-full px-6 py-2 text-[10px] font-black tracking-widest uppercase transition-all duration-300"
                    >
                        {{ cat.name }}
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
                <div
                    v-for="product in filteredProducts"
                    :key="product.id"
                    class="group relative overflow-hidden rounded-2xl border border-white/5 bg-white/[0.03] transition-all duration-500 hover:border-blue-600/30"
                >
                    <div class="absolute top-4 left-4 z-20">
                        <span
                            class="rounded-full bg-blue-600 px-3 py-1 text-[8px] font-black tracking-widest text-white uppercase"
                        >
                            {{ product.category }}
                        </span>
                    </div>

                    <div
                        class="relative aspect-square overflow-hidden bg-slate-900"
                    >
                        <img
                            :src="product.image"
                            :alt="product.name"
                            class="h-full w-full object-cover transition-transform duration-700 group-hover:scale-110"
                        />
                        <div
                            class="absolute inset-0 flex translate-y-10 items-center justify-center gap-3 bg-[#0b0c10]/60 opacity-0 transition-all duration-500 group-hover:translate-y-0 group-hover:opacity-100"
                        >
                            <Link
                                :href="`/product/${product.slug}`"
                                class="rounded-full bg-white p-3 text-dark-bg transition-colors hover:bg-blue-600 hover:text-white"
                            >
                                <Eye class="h-5 w-5" />
                            </Link>
                            <button
                                class="rounded-full bg-blue-600 p-3 text-white shadow-xl transition-colors hover:bg-blue-500"
                            >
                                <ShoppingCart class="h-5 w-5" />
                            </button>
                        </div>
                    </div>

                    <div class="space-y-4 p-6">
                        <h3
                            class="line-clamp-2 min-h-[2.5rem] text-sm font-bold text-white transition-colors group-hover:text-blue-400"
                        >
                            {{ product.name }}
                        </h3>
                        <div class="flex items-center justify-between">
                            <div class="space-y-1">
                                <p
                                    class="text-[10px] tracking-widest text-slate-500 uppercase"
                                >
                                    Mulai dari
                                </p>
                                <p
                                    class="text-lg font-black tracking-tighter text-blue-500 italic"
                                >
                                    {{ formatPrice(product.min_price) }}
                                </p>
                            </div>
                            <div class="flex items-center gap-2">
                                <div
                                    class="flex items-center gap-1 rounded-lg bg-amber-500/10 px-2 py-1 text-amber-500"
                                >
                                    <Star class="h-3 w-3 fill-current" />
                                    <span class="text-[10px] font-black"
                                        >4.9</span
                                    >
                                </div>
                                <span class="text-[10px] text-slate-500"
                                    >120+ Terjual</span
                                >
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div
                v-if="filteredProducts.length === 0"
                class="rounded-3xl border-2 border-dashed border-white/5 py-20 text-center"
            >
                <p
                    class="text-xs font-bold tracking-widest text-slate-500 uppercase"
                >
                    Belum ada produk unggulan di kategori ini, Yang Mulia.
                </p>
            </div>
        </div>
    </section>
</template>
