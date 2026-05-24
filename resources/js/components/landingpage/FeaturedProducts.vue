<script setup lang="ts">
import { ref, computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { ShoppingCart, Eye, Star } from 'lucide-vue-next';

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
    categories: { id: string, name: string }[]; // Kategori yang dijadikan Tab
}>();

// State untuk Tab Aktif (0 berarti "Semua")
const activeTab = ref(0);

// Filter produk berdasarkan tab yang dipilih
const filteredProducts = computed(() => {
    if (activeTab.value === 0) return props.products.slice(0, 8);
    return props.products.filter(p => p.category === props.categories.find(c => c.id === activeTab.value)?.name).slice(0, 8);
});

// Helper Format Rupiah
const formatPrice = (price: number) => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0
    }).format(price);
};
</script>

<template>
    <section class="py-24 bg-[#0b0c10] relative overflow-hidden">
        <div class="absolute top-0 right-0 w-[500px] h-[500px] bg-blue-600/5 blur-[120px] rounded-full"></div>

        <div class="container mx-auto px-6 relative z-10">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between mb-12 gap-8">
                <div class="space-y-2">
                    <span class="text-blue-500 font-black tracking-[0.4em] uppercase text-[10px]">—— {{ subtitle }}</span>
                    <h2 class="text-4xl lg:text-5xl font-black tracking-tighter text-white uppercase italic">{{ title }}</h2>
                </div>

                <div class="flex flex-wrap gap-2">
                    <button
                        @click="activeTab = 0"
                        :class="[activeTab === 0 ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/20' : 'bg-white/5 text-slate-400 hover:bg-white/10']"
                        class="px-6 py-2 rounded-full text-[10px] font-black uppercase tracking-widest transition-all duration-300"
                    >
                        Semua
                    </button>
                    <button
                        v-for="cat in categories" :key="cat.id"
                        @click="activeTab = cat.id"
                        :class="[activeTab === cat.id ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/20' : 'bg-white/5 text-slate-400 hover:bg-white/10']"
                        class="px-6 py-2 rounded-full text-[10px] font-black uppercase tracking-widest transition-all duration-300"
                    >
                        {{ cat.name }}
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                <div
                    v-for="product in filteredProducts" :key="product.id"
                    class="group relative bg-white/[0.03] border border-white/5 rounded-2xl overflow-hidden hover:border-blue-600/30 transition-all duration-500"
                >
                    <div class="absolute top-4 left-4 z-20">
                        <span class="px-3 py-1 bg-blue-600 text-white text-[8px] font-black uppercase tracking-widest rounded-full">
                            {{ product.category }}
                        </span>
                    </div>

                    <div class="aspect-square overflow-hidden bg-slate-900 relative">
                        <img
                            :src="product.image"
                            :alt="product.name"
                            class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-110"
                        />
                        <div class="absolute inset-0 bg-[#0b0c10]/60 flex items-center justify-center gap-3 opacity-0 group-hover:opacity-100 transition-all duration-500 translate-y-10 group-hover:translate-y-0">
                            <Link :href="`/product/${product.slug}`" class="p-3 bg-white text-dark-bg rounded-full hover:bg-blue-600 hover:text-white transition-colors">
                                <Eye class="w-5 h-5" />
                            </Link>
                            <button class="p-3 bg-blue-600 text-white rounded-full hover:bg-blue-500 transition-colors shadow-xl">
                                <ShoppingCart class="w-5 h-5" />
                            </button>
                        </div>
                    </div>

                    <div class="p-6 space-y-4">
                        <h3 class="text-white font-bold text-sm line-clamp-2 min-h-[2.5rem] group-hover:text-blue-400 transition-colors">
                            {{ product.name }}
                        </h3>
                        <div class="flex items-center justify-between">
                            <div class="space-y-1">
                                <p class="text-slate-500 text-[10px] uppercase tracking-widest">Mulai dari</p>
                                <p class="text-blue-500 font-black text-lg italic tracking-tighter">
                                    {{ formatPrice(product.min_price) }}
                                </p>
                            </div>
                            <div class="flex items-center gap-2">
                                <div class="flex items-center gap-1 text-amber-500 bg-amber-500/10 px-2 py-1 rounded-lg">
                                    <Star class="w-3 h-3 fill-current" />
                                    <span class="text-[10px] font-black">4.9</span>
                                </div>
                                <span class="text-[10px] text-slate-500">120+ Terjual</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div v-if="filteredProducts.length === 0" class="py-20 text-center border-2 border-dashed border-white/5 rounded-3xl">
                <p class="text-slate-500 uppercase tracking-widest text-xs font-bold">Belum ada produk unggulan di kategori ini, Yang Mulia.</p>
            </div>
        </div>
    </section>
</template>
