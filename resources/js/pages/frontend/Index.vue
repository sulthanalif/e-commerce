<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import {
    Search,
    ShoppingCart,
    User,
    ChevronRight,
    Star,
    Filter,
    ArrowRight
} from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Badge } from '@/components/ui/badge';
import { route } from 'ziggy-js';

interface Header {
    id: number;
    number: string;
    day_open: string;
    hot_sale: string;
    navbar: [
        title: string,
        link: string,
        route: string
    ],
    jumbotron: [
        title: string,
        sub_title: string,
        description: string,
        link: string,
        image: string,
    ],
    footer: [
        title: string,
        sub_title: string,
        icon: string
    ]
}


const props = defineProps<{
    header: Header[];
}>();

const formatRupiah = (value: number) => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0
    }).format(value);
};

const searchQuery = ref('');
</script>

<template>
    <Head title="Selamat Datang di Toko Kami" />

    <div class="min-h-screen bg-slate-50 font-sans text-slate-900">
        <nav class="sticky top-0 z-50 w-full border-b bg-white/80 backdrop-blur-md">
            <div class="container mx-auto flex h-16 items-center justify-between px-4">
                <Link href="/" class="text-2xl font-black tracking-tighter text-primary">
                    MAHKOTA<span class="text-slate-400">STORE</span>
                </Link>

                <div class="hidden flex-1 px-8 md:block">
                    <div class="relative max-w-md">
                        <Search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                        <Input
                            v-model="searchQuery"
                            placeholder="Cari produk impian Yang Mulia..."
                            class="w-full rounded-full bg-slate-100 pl-10 border-none focus-visible:ring-primary"
                        />
                    </div>
                </div>

                <div class="flex items-center gap-4">
                    <Button variant="ghost" size="icon" class="relative">
                        <ShoppingCart class="h-5 w-5" />
                        <span class="absolute -right-1 -top-1 flex h-4 w-4 items-center justify-center rounded-full bg-primary text-[10px] font-bold text-white">3</span>
                    </Button>
                    <Link :href="route('login')">
                        <Button variant="outline" class="hidden rounded-full md:flex">Masuk</Button>
                    </Link>
                    <Button variant="ghost" size="icon" class="md:hidden"><Search class="h-5 w-5" /></Button>
                </div>
            </div>
        </nav>

        <header class="container mx-auto px-4 py-8">
            <div class="relative overflow-hidden rounded-[2rem] bg-slate-900 p-8 md:p-16 text-white shadow-2xl">
                <div class="relative z-10 max-w-2xl">
                    <Badge class="mb-4 bg-primary/20 text-primary border-none text-xs uppercase tracking-widest">Koleksi Terbaru 2026</Badge>
                    <h1 class="mb-6 text-4xl font-black leading-tight md:text-6xl">
                        Kualitas Terbaik untuk <br/> <span class="text-primary">Gaya Hidup</span> Anda.
                    </h1>
                    <p class="mb-8 text-lg text-slate-400">
                        Dapatkan produk pilihan dari brand ternama dengan harga yang jujur dan pelayanan sekelas bangsawan.
                    </p>
                    <div class="flex gap-4">
                        <Button size="lg" class="rounded-full px-8 font-bold">Belanja Sekarang</Button>
                        <Button size="lg" variant="outline" class="rounded-full border-white/20 text-white hover:bg-white/10">Lihat Promo</Button>
                    </div>
                </div>
                <div class="absolute -right-20 -top-20 h-96 w-96 rounded-full bg-primary/20 blur-[100px]"></div>
                <div class="absolute bottom-0 right-10 hidden lg:block">
                    <img src="https://illustrations.popsy.co/white/shopping-bag.svg" class="h-80 w-80 opacity-20" alt="Hero Illustration" />
                </div>
            </div>
        </header>

        <section class="container mx-auto px-4 py-12">
            <div class="mb-8 flex items-center justify-between">
                <h2 class="text-2xl font-bold tracking-tight">Kategori Populer</h2>
                <Link href="#" class="group flex items-center text-sm font-bold text-primary">
                    Lihat Semua <ChevronRight class="ml-1 h-4 w-4 transition-transform group-hover:translate-x-1" />
                </Link>
            </div>
            <div class="grid grid-cols-2 gap-4 md:grid-cols-4 lg:grid-cols-6">
                <div
                    v-for="cat in categories" :key="cat.id"
                    class="group cursor-pointer rounded-2xl bg-white p-6 text-center shadow-sm ring-1 ring-slate-200 transition-all hover:shadow-md hover:ring-primary/50"
                >
                    <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-slate-50 transition-colors group-hover:bg-primary/10">
                        <span class="text-2xl">{{ cat.name.charAt(0) }}</span>
                    </div>
                    <span class="text-sm font-bold">{{ cat.name }}</span>
                </div>
            </div>
        </section>

        <main class="container mx-auto px-4 py-12">
            <div class="mb-10 text-center">
                <h2 class="text-3xl font-black tracking-tight">Produk Unggulan</h2>
                <p class="mt-2 text-muted-foreground">Pilihan terbaik yang paling banyak dicari oleh rakyat saat ini.</p>
            </div>

            <div class="grid grid-cols-2 gap-6 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5">
                <div
                    v-for="product in latestProducts" :key="product.id"
                    class="group flex flex-col overflow-hidden rounded-[1.5rem] bg-white shadow-sm ring-1 ring-slate-200 transition-all hover:-translate-y-1 hover:shadow-xl"
                >
                    <div class="relative aspect-[4/5] overflow-hidden bg-slate-100">
                        <img
                            :src="product.image"
                            class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-110"
                        />
                        <div class="absolute right-3 top-3 opacity-0 transition-opacity group-hover:opacity-100">
                            <Button variant="secondary" size="icon" class="h-8 w-8 rounded-full shadow-lg">
                                <Star class="h-4 w-4 fill-amber-400 text-amber-400" />
                            </Button>
                        </div>
                    </div>
                    <div class="flex flex-1 flex-col p-4">
                        <span class="text-[10px] font-bold uppercase tracking-widest text-slate-400">{{ product.brand }}</span>
                        <h3 class="mt-1 line-clamp-2 text-sm font-bold leading-snug tracking-tight group-hover:text-primary">
                            {{ product.name }}
                        </h3>
                        <div class="mt-auto pt-4 flex items-center justify-between">
                            <span class="text-base font-black text-slate-900">{{ formatRupiah(product.min_price) }}</span>
                            <Link :href="route('master.products.index')">
                                <Button size="icon" variant="ghost" class="h-8 w-8 rounded-full bg-slate-100 hover:bg-primary hover:text-white">
                                    <ArrowRight class="h-4 w-4" />
                                </Button>
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </main>

        <footer class="mt-20 border-t bg-white py-12">
            <div class="container mx-auto px-4 text-center">
                <p class="text-sm font-medium text-slate-500">
                    &copy; 2026 MAHKOTA STORE. Didesain khusus untuk <strong>Yang Mulia {{ $page.props.auth.user?.name }} 👑</strong>
                </p>
            </div>
        </footer>
    </div>
</template>
