<script setup lang="ts">
import { h, computed } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Pencil, ArrowLeft, Box, Tag,
    AlertTriangle, CheckCircle2,
    Layers, Package, Info
} from 'lucide-vue-next';
import { route } from 'ziggy-js';

// --- INTERFACES ---
interface Product {
    id: number;
    name: string;
    brand: { name: string };
    description: string;
    category: { name: string };
    images: { image_path: string }[];
    skus: {
        id: number;
        sku_code: string;
        price: number;
        stock: number;
        weight: number;
        attribute_values: { attribute: { name: string }, value: string }[];
    }[];
    is_active: boolean;
}

const props = defineProps<{ product: Product }>();

// --- CALCULATIONS ---
const totalStock = computed(() => props.product.skus.reduce((acc, sku) => acc + sku.stock, 0));
const priceRange = computed(() => {
    const prices = props.product.skus.map(s => s.price);
    const min = Math.min(...prices);
    const max = Math.max(...prices);
    return min === max ? formatRupiah(min) : `${formatRupiah(min)} - ${formatRupiah(max)}`;
});

const formatRupiah = (val: number) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val);
};

const breadcrumbs = [
    { title: 'Master Produk', href: route('master.products.index') },
    { title: 'Detail Produk', href: '#' },
];
</script>

<template>
    <Head :title="`Detail Admin: ${product.name}`" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="p-6 space-y-6">

            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                <div class="flex items-center gap-4">
                    <Button variant="outline" size="icon" @click="router.get(route('master.products.index'))">
                        <ArrowLeft class="w-4 h-4" />
                    </Button>
                    <div>
                        <div class="flex items-center gap-2">
                            <h2 class="text-3xl font-black">{{ product.name }}</h2>
                            <Badge :variant="product.is_active ? 'default' : 'secondary'" class="uppercase text-[10px]">
                                {{ product.is_active ? 'Aktif' : 'Draft' }}
                            </Badge>
                        </div>
                        <p class="text-muted-foreground text-sm">{{ product.brand.name }} • {{ product.category.name }} • ID: #PROD-{{ product.id }}</p>
                    </div>
                </div>
                <Button @click="router.get(route('master.products.edit', product.id))" class="gap-2">
                    <Pencil class="w-4 h-4" /> Edit Produk
                </Button>
            </div>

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
                <Card class="xl:col-span-2 border-none shadow-md overflow-hidden">
                    <CardHeader class="border-b bg-muted/20">
                        <CardTitle class="flex items-center gap-2"><Box class="w-5 h-5" /> Detail Inventaris Varian</CardTitle>
                    </CardHeader>
                    <CardContent class="p-0">
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm">
                                <thead class="bg-muted/50 border-b">
                                    <tr class="text-muted-foreground font-bold">
                                        <th class="p-4 text-left">SKU Code</th>
                                        <th class="p-4 text-left">Kombinasi Varian</th>
                                        <th class="p-4 text-left">Harga</th>
                                        <th class="p-4 text-left">Stok</th>
                                        <th class="p-4 text-left">Berat</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y">
                                    <tr v-for="sku in product.skus" :key="sku.id" class="hover:bg-muted/10 transition-colors">
                                        <td class="p-4 font-mono text-xs font-bold">{{ sku.sku_code }}</td>
                                        <td class="p-4">
                                            <div class="flex gap-1 flex-wrap">
                                                <Badge v-for="av in sku.attribute_values" :key="av.value" variant="outline" class="text-[10px]">
                                                    {{ av.attribute.name }}: {{ av.value }}
                                                </Badge>
                                            </div>
                                        </td>
                                        <td class="p-4 font-bold text-primary">{{ formatRupiah(sku.price) }}</td>
                                        <td class="p-4">
                                            <div class="flex items-center gap-2">
                                                <span :class="sku.stock <= 5 ? 'text-destructive font-black' : 'font-medium'">{{ sku.stock }}</span>
                                                <AlertTriangle v-if="sku.stock <= 5" class="w-3 h-3 text-destructive" />
                                            </div>
                                        </td>
                                        <td class="p-4 text-muted-foreground">{{ sku.weight }} gr</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </CardContent>
                </Card>

                <div class="space-y-6">
                    <Card class="border-none shadow-md">
                        <CardHeader><CardTitle class="text-sm uppercase tracking-widest font-black text-muted-foreground">Galeri Produk</CardTitle></CardHeader>
                        <CardContent>
                            <div class="grid grid-cols-3 gap-2">
                                <div v-for="(img, i) in product.images" :key="i" class="aspect-square rounded-lg border overflow-hidden">
                                    <img :src="`/storage/${img.image_path}`" class="w-full h-full object-cover" />
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <Card class="border-none shadow-md">
                        <CardHeader><CardTitle class="flex items-center gap-2 text-sm uppercase tracking-widest font-black text-muted-foreground"><Info class="w-4 h-4" /> Deskripsi</CardTitle></CardHeader>
                        <CardContent>
                            <p class="text-sm text-muted-foreground leading-relaxed italic line-clamp-6">
                                {{ product.description }}
                            </p>
                        </CardContent>
                    </Card>

                    <Card class="bg-primary/5 border-none">
                        <CardContent class="p-4 flex items-center gap-3">
                            <CheckCircle2 class="w-5 h-5 text-primary" />
                            <p class="text-[11px] text-primary/80 font-medium italic">Data produk ini disinkronkan secara real-time dengan inventaris gudang.</p>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
