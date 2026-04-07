<script setup lang="ts">
import { ref, onMounted, onUnmounted } from 'vue';
import { Link } from '@inertiajs/vue3';
import {
    Phone, Mail, Clock, Search, User,
    Heart, ShoppingBag, Menu, X,
    Facebook, Instagram, Twitter, Youtube, Flame,
    MapPin, ChevronRight
} from 'lucide-vue-next';

interface Props {
    header: any;
    footer: any;
    brands: any[];
}

const props = defineProps<Props>();

const isMobileMenuOpen = ref(false);
const isHeaderSticky = ref(false);

// Logic untuk Sticky Header agar tetap gagah saat di-scroll
const handleScroll = () => {
    isHeaderSticky.value = window.scrollY > 150;
};

onMounted(() => {
    window.addEventListener('scroll', handleScroll);
});

onUnmounted(() => {
    window.removeEventListener('scroll', handleScroll);
});
</script>

<template>
    <div class="min-h-screen bg-[#0b0c10] text-white font-sans selection:bg-blue-600 selection:text-white">

        <header :class="['w-full z-50 transition-all duration-300', isHeaderSticky ? 'fixed top-0 bg-[#0b0c10]/95 backdrop-blur-md shadow-xl border-b border-white/5' : 'relative']">

            <div v-if="!isHeaderSticky" class="hidden lg:block border-b border-white/5 bg-slate-900/50 py-2">
                <div class="container mx-auto px-4 flex justify-between items-center text-[11px] font-bold uppercase tracking-widest text-slate-400">
                    <div class="flex items-center gap-6">
                        <div class="flex items-center gap-2">
                            <Phone class="w-3.5 h-3.5 text-blue-500" /> {{ header.number }}
                        </div>
                        <div class="flex items-center gap-2">
                            <Mail class="w-3.5 h-3.5 text-blue-500" /> {{ header.email }}
                        </div>
                        <div class="flex items-center gap-2">
                            <Clock class="w-3.5 h-3.5 text-blue-500" /> {{ header.day_open }}
                        </div>
                    </div>
                    <div class="text-blue-400 animate-pulse">
                         🔥 {{ header.hot_sale }}
                    </div>
                </div>
            </div>

            <nav class="container mx-auto px-4 py-4 lg:py-6 flex justify-between items-center">
                <Link href="/" class="flex items-center gap-2 group">
                    <div class="w-10 h-10 bg-blue-600 rounded-lg flex items-center justify-center group-hover:rotate-12 transition-transform shadow-lg shadow-blue-600/20">
                        <span class="text-xl font-black italic">JP</span>
                    </div>
                    <div class="flex flex-col">
                        <span class="text-lg font-black tracking-tighter leading-none">JAYA PC</span>
                        <span class="text-[8px] font-bold tracking-[0.3em] text-blue-500 uppercase">Technology</span>
                    </div>
                </Link>

                <div class="hidden lg:flex items-center gap-8">
                    <Link v-for="(nav, i) in header.navbar" :key="i" :href="nav.link" class="text-xs font-bold uppercase tracking-widest hover:text-blue-500 transition-colors">
                        {{ nav.title }}
                    </Link>
                    <Link href="/products" class="text-xs font-bold uppercase tracking-widest hover:text-blue-500 transition-colors">Katalog</Link>
                    <Link href="/about" class="text-xs font-bold uppercase tracking-widest hover:text-blue-500 transition-colors">Tentang Kami</Link>
                </div>

                <div class="flex items-center gap-3 lg:gap-6">
                    <div class="hidden md:flex items-center bg-white/5 border border-white/10 rounded-full px-4 py-1.5 focus-within:border-blue-600 transition-all">
                        <input type="text" placeholder="Cari Part PC..." class="bg-transparent border-none focus:ring-0 text-xs w-32 xl:w-48 placeholder:text-slate-600" />
                        <Search class="w-4 h-4 text-slate-500" />
                    </div>
                    <div class="flex items-center gap-4">
                        <button class="relative group"><Heart class="w-5 h-5 text-slate-400 group-hover:text-blue-500 transition-colors" /></button>
                        <button class="relative group"><ShoppingBag class="w-5 h-5 text-slate-400 group-hover:text-blue-500 transition-colors" /><span class="absolute -top-2 -right-2 bg-blue-600 text-[9px] font-black w-4 h-4 rounded-full flex items-center justify-center">0</span></button>
                        <button @click="isMobileMenuOpen = true" class="lg:hidden text-white"><Menu class="w-6 h-6" /></button>
                    </div>
                </div>
            </nav>
        </header>

        <transition name="slide">
            <div v-if="isMobileMenuOpen" class="fixed inset-0 z-[100] bg-[#0b0c10] p-6 flex flex-col">
                <div class="flex justify-between items-center mb-12">
                    <span class="text-xl font-black italic">JAYA PC</span>
                    <button @click="isMobileMenuOpen = false" class="p-2 bg-white/5 rounded-full"><X class="w-6 h-6" /></button>
                </div>
                <div class="flex flex-col gap-8 text-2xl font-black tracking-tighter">
                    <Link v-for="(nav, i) in header.navbar" :key="i" :href="nav.link" @click="isMobileMenuOpen = false">{{ nav.title }}</Link>
                    <Link href="/products" @click="isMobileMenuOpen = false">Katalog Produk</Link>
                    <Link href="/contact" @click="isMobileMenuOpen = false">Hubungi Kami</Link>
                </div>
            </div>
        </transition>

        <main>
            <slot />
        </main>

        <footer class="bg-slate-950 border-t border-white/5 pt-20">
            <div class="container mx-auto px-4 mb-20">
                <div class="text-center mb-10">
                    <span class="text-[10px] font-bold text-blue-500 tracking-[0.4em] uppercase">Brand Partner Resmi</span>
                </div>
                <div class="flex flex-wrap justify-center items-center gap-8 lg:gap-16 opacity-40 hover:opacity-80 transition-opacity grayscale hover:grayscale-0">
                    <div v-for="brandId in footer.brand_ids" :key="brandId" class="h-6">
                        <span class="text-lg font-black italic text-slate-400">{{ brands.find(b => b.id === brandId)?.name }}</span>
                    </div>
                </div>
            </div>

            <div class="container mx-auto px-4 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-12 pb-20">
                <div class="space-y-6">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 bg-blue-600 rounded flex items-center justify-center font-black italic text-sm">JP</div>
                        <span class="text-lg font-black tracking-tighter">JAYA PC</span>
                    </div>
                    <p class="text-slate-500 text-xs leading-relaxed">{{ footer.description }}</p>
                    <div class="flex gap-4">
                        <div v-for="(soc, i) in footer.social_links" :key="i" class="w-9 h-9 rounded-lg border border-white/10 flex items-center justify-center hover:bg-blue-600 hover:border-blue-600 transition-all cursor-pointer">
                            <component :is="soc.icon === 'instagram' ? Instagram : soc.icon === 'facebook' ? Facebook : Twitter" class="w-4 h-4" />
                        </div>
                    </div>
                </div>

                <div v-for="(col, i) in footer.menu_columns" :key="i" class="space-y-6">
                    <h4 class="text-xs font-black uppercase tracking-[0.2em] text-blue-500 border-l-2 border-blue-600 pl-4">{{ col.title }}</h4>
                    <ul class="space-y-3">
                        <li v-for="(link, j) in col.links" :key="j">
                            <Link :href="link.url" class="text-xs text-slate-500 hover:text-blue-500 transition-all flex items-center gap-2">
                                {{ link.label }}
                                <Flame v-if="link.is_highlighted" class="w-3.5 h-3.5 text-orange-500" />
                            </Link>
                        </li>
                    </ul>
                </div>

                <div class="space-y-6">
                    <h4 class="text-xs font-black uppercase tracking-[0.2em] text-blue-500 border-l-2 border-blue-600 pl-4">HUBUNGI KAMI</h4>
                    <div class="space-y-4 text-xs text-slate-500">
                        <div class="flex items-start gap-4">
                            <MapPin class="w-5 h-5 text-blue-600 shrink-0" />
                            <span>{{ footer.address }}</span>
                        </div>
                        <div class="flex items-center gap-4">
                            <Phone class="w-4 h-4 text-blue-600" />
                            <span>{{ footer.phone }}</span>
                        </div>
                        <div class="flex items-center gap-4">
                            <Mail class="w-4 h-4 text-blue-600" />
                            <span>{{ footer.email }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="border-t border-white/5 py-8">
                <div class="container mx-auto px-4 flex flex-col md:flex-row justify-between items-center gap-4 text-[10px] font-bold text-slate-600 uppercase tracking-[0.1em]">
                    <p>{{ footer.copyright }}</p>
                    <div class="flex gap-6">
                        <Link v-for="(policy, i) in footer.policy_links" :key="i" :href="policy.url" class="hover:text-white transition-colors">{{ policy.label }}</Link>
                    </div>
                </div>
            </div>
        </footer>

        <a :href="'https://wa.me/' + header.number.replace(/[^0-9]/g, '')" target="_blank" class="fixed bottom-6 right-6 z-[60] bg-green-500 p-4 rounded-full shadow-2xl shadow-green-500/20 hover:scale-110 active:scale-95 transition-transform">
            <svg class="w-6 h-6 text-white" viewBox="0 0 24 24" fill="currentColor">
                <path d="M12.031 6.062c-3.414 0-6.188 2.774-6.188 6.189 0 1.092.284 2.152.83 3.084l-.883 3.225 3.298-.865c.903.493 1.92.753 2.943.753h.001c3.415 0 6.188-2.774 6.188-6.189 0-3.415-2.773-6.188-6.188-6.188..."/>
            </svg>
        </a>

    </div>
</template>

<style>
/* Animasi Slide untuk Mobile Menu */
.slide-enter-active, .slide-leave-active { transition: transform 0.4s cubic-bezier(0.65, 0, 0.35, 1); }
.slide-enter-from, .slide-leave-to { transform: translateX(100%); }
</style>
