<script setup lang="ts">
import { h, computed } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Pencil, ArrowLeft, Box, Tag,
    AlertTriangle, Layers, Package, Info,
    ShieldCheck, Play,
} from 'lucide-vue-next';
import { route } from 'ziggy-js';

interface Sku {
    id: number;
    sku_code: string;
    warehouse_sku: string | null;
    price: number;
    cost_price: number | null;
    stock: number;
    weight: number;
    length: number | null;
    width: number | null;
    height: number | null;
    attribute_values: { attribute: { name: string }; value: string }[];
}

interface Product {
    id: number;
    product_code: string | null;
    online_code: string | null;
    name: string;
    brand: { name: string } | null;
    description: string;
    short_description: string | null;
    warranty: string | null;
    tags: string[] | null;
    category: { name: string };
    images: { image_path: string }[];
    skus: Sku[];
    is_active: boolean;
    is_featured: boolean;
}

const props = defineProps<{ product: Product }>();

const totalStock  = computed(() => props.product.skus.reduce((acc, s) => acc + s.stock, 0));
const priceRange  = computed(() => {
    const prices = props.product.skus.map(s => s.price);
    const min = Math.min(...prices);
    const max = Math.max(...prices);
    return min === max ? fmt(min) : `${fmt(min)} – ${fmt(max)}`;
});

const hasVariants = computed(() =>
    props.product.skus.some(s => s.attribute_values.length > 0)
);

const fmt = (val: number) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val);

const isVideoPath = (path: string) => /\.(mp4|webm|mov|avi|ogv)$/i.test(path);

const breadcrumbs = [
    { title: 'Produk', href: route('master.products.index') },
    { title: 'Detail Produk', href: '#' },
];
</script>

<template>
    <Head :title="`Detail: ${product.name}`" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="p-6 space-y-6">

            <!-- Header -->
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                <div class="flex items-center gap-4">
                    <Button variant="outline" size="icon" @click="router.get(route('master.products.index'))">
                        <ArrowLeft class="w-4 h-4" />
                    </Button>
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <h2 class="text-3xl font-black">{{ product.name }}</h2>
                            <Badge :variant="product.is_active ? 'default' : 'secondary'" class="uppercase text-[10px]">
                                {{ product.is_active ? 'Aktif' : 'Draft' }}
                            </Badge>
                            <Badge v-if="product.is_featured" class="bg-amber-100 text-amber-700 border-amber-200 uppercase text-[10px]" variant="outline">
                                Featured
                            </Badge>
                        </div>
                        <div class="flex items-center gap-2 mt-1 flex-wrap">
                            <span class="font-mono text-xs font-bold tracking-widest bg-primary/5 border border-primary/20 text-primary rounded px-2 py-0.5" title="Kode Toko">
                                {{ product.product_code ?? '—' }}
                            </span>
                            <span v-if="product.online_code" class="font-mono text-xs font-bold tracking-widest bg-emerald-50 border border-emerald-200 text-emerald-700 rounded px-2 py-0.5" title="Kode Online">
                                {{ product.online_code }}
                            </span>
                            <span class="text-muted-foreground text-sm">{{ product.brand?.name ?? '—' }} &bull; {{ product.category.name }}</span>
                        </div>
                    </div>
                </div>
                <Button @click="router.get(route('master.products.edit', product.id))" class="gap-2">
                    <Pencil class="w-4 h-4" /> Edit Produk
                </Button>
            </div>

            <!-- Stats -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <Card>
                    <CardContent class="p-6 flex items-center gap-4">
                        <div class="p-3 bg-primary/10 rounded-xl text-primary"><Package class="w-6 h-6" /></div>
                        <div>
                            <p class="text-xs text-muted-foreground font-bold uppercase">Total Stok</p>
                            <p class="text-2xl font-black">{{ totalStock }} Unit</p>
                        </div>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent class="p-6 flex items-center gap-4">
                        <div class="p-3 bg-amber-500/10 rounded-xl text-amber-600"><Layers class="w-6 h-6" /></div>
                        <div>
                            <p class="text-xs text-muted-foreground font-bold uppercase">Varian SKU</p>
                            <p class="text-2xl font-black">{{ product.skus.length }} Kombinasi</p>
                        </div>
                    </CardContent>
                </Card>
                <Card class="col-span-2">
                    <CardContent class="p-6 flex items-center gap-4">
                        <div class="p-3 bg-emerald-500/10 rounded-xl text-emerald-600"><Tag class="w-6 h-6" /></div>
                        <div>
                            <p class="text-xs text-muted-foreground font-bold uppercase">Rentang Harga</p>
                            <p class="text-2xl font-black text-emerald-600">{{ priceRange }}</p>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">

                <!-- Left: SKU Table -->
                <Card class="xl:col-span-2 border-none shadow-md overflow-hidden">
                    <CardHeader class="border-b bg-muted/20">
                        <CardTitle class="flex items-center gap-2"><Box class="w-5 h-5" /> Detail Inventaris Varian</CardTitle>
                    </CardHeader>
                    <CardContent class="p-0">
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm">
                                <thead class="bg-muted/50 border-b">
                                    <tr class="text-muted-foreground font-bold text-xs uppercase tracking-wide">
                                        <th class="p-4 text-left">SKU Sistem</th>
                                        <th class="p-4 text-left">SKU Gudang</th>
                                        <th v-if="hasVariants" class="p-4 text-left">Varian</th>
                                        <th class="p-4 text-left">Harga Jual</th>
                                        <th class="p-4 text-left">Harga Modal</th>
                                        <th class="p-4 text-left">Stok</th>
                                        <th class="p-4 text-left">Berat</th>
                                        <th class="p-4 text-left">P × L × T (cm)</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y">
                                    <tr v-for="sku in product.skus" :key="sku.id" class="hover:bg-muted/10 transition-colors">
                                        <td class="p-4 font-mono text-[11px] text-slate-500">
                                            {{ sku.sku_code }}
                                        </td>
                                        <td class="p-4 font-mono text-[11px]">
                                            <span v-if="sku.warehouse_sku" class="text-slate-700">{{ sku.warehouse_sku }}</span>
                                            <span v-else class="text-slate-300">—</span>
                                        </td>
                                        <td v-if="hasVariants" class="p-4">
                                            <div class="flex gap-1 flex-wrap">
                                                <Badge v-for="av in sku.attribute_values" :key="av.value" variant="outline" class="text-[10px]">
                                                    {{ av.attribute.name }}: {{ av.value }}
                                                </Badge>
                                            </div>
                                        </td>
                                        <td class="p-4 font-bold text-primary">{{ fmt(sku.price) }}</td>
                                        <td class="p-4 text-slate-600">
                                            <span v-if="sku.cost_price">{{ fmt(sku.cost_price) }}</span>
                                            <span v-else class="text-slate-300">—</span>
                                        </td>
                                        <td class="p-4">
                                            <div class="flex items-center gap-1.5">
                                                <span :class="sku.stock <= 5 ? 'text-destructive font-black' : 'font-medium'">{{ sku.stock }}</span>
                                                <AlertTriangle v-if="sku.stock <= 5" class="w-3 h-3 text-destructive" />
                                            </div>
                                        </td>
                                        <td class="p-4 text-muted-foreground">{{ sku.weight }} gr</td>
                                        <td class="p-4 text-muted-foreground text-xs">
                                            <span v-if="sku.length || sku.width || sku.height">
                                                {{ sku.length ?? '?' }} × {{ sku.width ?? '?' }} × {{ sku.height ?? '?' }}
                                            </span>
                                            <span v-else class="text-slate-300">—</span>
                                        </td>
                                    </tr>
                                    <tr v-if="!product.skus.length">
                                        <td colspan="8" class="p-8 text-center text-muted-foreground text-sm">Belum ada SKU. Import SKU untuk produk ini.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </CardContent>
                </Card>

                <!-- Right: Info -->
                <div class="space-y-4">

                    <!-- Galeri -->
                    <Card class="border-none shadow-md">
                        <CardHeader class="pb-2">
                            <CardTitle class="text-sm uppercase tracking-widest font-black text-muted-foreground">Galeri Produk</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <div v-if="product.images.length" class="grid grid-cols-3 gap-2">
                                <div v-for="(img, i) in product.images" :key="i" class="relative group aspect-square rounded-lg border overflow-hidden bg-black">
                                    <video v-if="isVideoPath(img.image_path)"
                                        :src="`/storage/${img.image_path}`"
                                        class="w-full h-full object-cover opacity-80"
                                        muted preload="metadata"
                                        controls
                                    />
                                    <img v-else :src="`/storage/${img.image_path}`" class="w-full h-full object-cover" />
                                    <div v-if="isVideoPath(img.image_path)" class="absolute inset-0 flex items-center justify-center pointer-events-none group-hover:opacity-0 transition-opacity">
                                        <Play class="w-7 h-7 text-white/80 drop-shadow" />
                                    </div>
                                </div>
                            </div>
                            <p v-else class="text-xs text-muted-foreground italic">Belum ada foto/video produk.</p>
                        </CardContent>
                    </Card>

                    <!-- Deskripsi -->
                    <Card class="border-none shadow-md">
                        <CardHeader class="pb-2">
                            <CardTitle class="flex items-center gap-2 text-sm uppercase tracking-widest font-black text-muted-foreground"><Info class="w-4 h-4" /> Deskripsi</CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-2">
                            <p v-if="product.short_description" class="text-sm font-medium text-slate-700 italic">{{ product.short_description }}</p>
                            <p class="text-sm text-muted-foreground leading-relaxed line-clamp-6">{{ product.description }}</p>
                        </CardContent>
                    </Card>

                    <!-- Detail Tambahan -->
                    <Card class="border-none shadow-md">
                        <CardHeader class="pb-2">
                            <CardTitle class="text-sm uppercase tracking-widest font-black text-muted-foreground">Detail Tambahan</CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-3">
                            <div v-if="product.warranty" class="flex items-center gap-2 text-sm">
                                <ShieldCheck class="w-4 h-4 text-emerald-500 shrink-0" />
                                <span class="text-slate-700">{{ product.warranty }}</span>
                            </div>
                            <div v-if="product.tags?.length" class="flex items-start gap-2 text-sm">
                                <Tag class="w-4 h-4 text-violet-500 shrink-0 mt-0.5" />
                                <div class="flex flex-wrap gap-1">
                                    <Badge v-for="tag in product.tags" :key="tag" variant="secondary" class="text-[10px]">{{ tag }}</Badge>
                                </div>
                            </div>
                            <p v-if="!product.warranty && !product.tags?.length" class="text-xs text-muted-foreground italic">
                                Belum ada detail tambahan.
                            </p>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
