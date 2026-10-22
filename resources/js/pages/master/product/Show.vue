<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/AppLayout.vue';
import { goBack } from '@/lib/utils';
import { Head, router } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowLeft,
    Box,
    Info,
    Layers,
    Package,
    Pencil,
    Play,
    ShieldCheck,
    Tag,
} from 'lucide-vue-next';
import { computed } from 'vue';
import { route } from 'ziggy-js';
import DOMPurify from 'dompurify';

interface Sku {
    id: string;
    sku_code: string;
    warehouse_sku: string | null;
    price: number;
    stock: number;
    weight: number;
    length: number | null;
    width: number | null;
    height: number | null;
    attribute_values: { attribute: { name: string }; value: string }[];
}

interface Product {
    id: string;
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

const totalStock = computed(() =>
    props.product.skus.reduce((acc, s) => acc + s.stock, 0),
);
const priceRange = computed(() => {
    const prices = props.product.skus.map((s) => s.price);
    const min = Math.min(...prices);
    const max = Math.max(...prices);
    return min === max ? fmt(min) : `${fmt(min)} – ${fmt(max)}`;
});

const hasVariants = computed(() =>
    props.product.skus.some((s) => s.attribute_values.length > 0),
);

const fmt = (val: number) =>
    new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
    }).format(val);

const isVideoPath = (path: string) => /\.(mp4|webm|mov|avi|ogv)$/i.test(path);

const breadcrumbs = [
    { title: 'Produk', href: route('master.products.index') },
    { title: 'Detail Produk', href: '#' },
];
</script>

<template>
    <Head :title="`Detail: ${product.name}`" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="space-y-6 p-6">
            <!-- Header -->
            <div
                class="flex flex-col items-start justify-between gap-4 md:flex-row md:items-center"
            >
                <div class="flex items-center gap-4">
                    <Button
                        variant="outline"
                        size="icon"
                        @click="goBack(route('master.products.index'))"
                    >
                        <ArrowLeft class="h-4 w-4" />
                    </Button>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-3xl font-black">
                                {{ product.name }}
                            </h2>
                            <Badge
                                :variant="
                                    product.is_active ? 'default' : 'secondary'
                                "
                                class="text-[10px] uppercase"
                            >
                                {{ product.is_active ? 'Aktif' : 'Draft' }}
                            </Badge>
                            <Badge
                                v-if="product.is_featured"
                                class="border-amber-200 bg-amber-100 text-[10px] text-amber-700 uppercase"
                                variant="outline"
                            >
                                Featured
                            </Badge>
                        </div>
                        <div class="mt-1 flex flex-wrap items-center gap-2">
                            <span
                                class="rounded border border-primary/20 bg-primary/5 px-2 py-0.5 font-mono text-xs font-bold tracking-widest text-primary"
                                title="Kode Toko"
                            >
                                {{ product.product_code ?? '—' }}
                            </span>
                            <span
                                v-if="product.online_code"
                                class="rounded border border-emerald-200 bg-emerald-50 px-2 py-0.5 font-mono text-xs font-bold tracking-widest text-emerald-700"
                                title="Kode Online"
                            >
                                {{ product.online_code }}
                            </span>
                            <span class="text-sm text-muted-foreground"
                                >{{ product.brand?.name ?? '—' }} &bull;
                                {{ product.category.name }}</span
                            >
                        </div>
                    </div>
                </div>
                <Button
                    @click="
                        window.open(
                            route('master.products.edit', product.id),
                            '_blank',
                        )
                    "
                    class="gap-2"
                >
                    <Pencil class="h-4 w-4" /> Edit Produk
                </Button>
            </div>

            <!-- Stats -->
            <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
                <Card>
                    <CardContent class="flex items-center gap-4 p-6">
                        <div class="rounded-xl bg-primary/10 p-3 text-primary">
                            <Package class="h-6 w-6" />
                        </div>
                        <div>
                            <p
                                class="text-xs font-bold text-muted-foreground uppercase"
                            >
                                Total Stok
                            </p>
                            <p class="text-2xl font-black">
                                {{ totalStock }} Unit
                            </p>
                        </div>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent class="flex items-center gap-4 p-6">
                        <div
                            class="rounded-xl bg-amber-500/10 p-3 text-amber-600"
                        >
                            <Layers class="h-6 w-6" />
                        </div>
                        <div>
                            <p
                                class="text-xs font-bold text-muted-foreground uppercase"
                            >
                                Varian SKU
                            </p>
                            <p class="text-2xl font-black">
                                {{ product.skus.length }} Kombinasi
                            </p>
                        </div>
                    </CardContent>
                </Card>
                <Card class="col-span-2">
                    <CardContent class="flex items-center gap-4 p-6">
                        <div
                            class="rounded-xl bg-emerald-500/10 p-3 text-emerald-600"
                        >
                            <Tag class="h-6 w-6" />
                        </div>
                        <div>
                            <p
                                class="text-xs font-bold text-muted-foreground uppercase"
                            >
                                Rentang Harga
                            </p>
                            <p class="text-2xl font-black text-emerald-600">
                                {{ priceRange }}
                            </p>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
                <!-- Left: SKU Table -->
                <Card
                    class="overflow-hidden border-none shadow-md xl:col-span-2"
                >
                    <CardHeader class="border-b bg-muted/20">
                        <CardTitle class="flex items-center gap-2"
                            ><Box class="h-5 w-5" /> Detail Inventaris
                            Varian</CardTitle
                        >
                    </CardHeader>
                    <CardContent class="p-0">
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm">
                                <thead class="border-b bg-muted/50">
                                    <tr
                                        class="text-xs font-bold tracking-wide text-muted-foreground uppercase"
                                    >
                                        <th class="p-4 text-left">
                                            SKU Sistem
                                        </th>
                                        <th class="p-4 text-left">
                                            SKU Gudang
                                        </th>
                                        <th
                                            v-if="hasVariants"
                                            class="p-4 text-left"
                                        >
                                            Varian
                                        </th>
                                        <th class="p-4 text-left">
                                            Harga Jual
                                        </th>
                                        <th class="p-4 text-left">Stok</th>
                                        <th class="p-4 text-left">Berat</th>
                                        <th class="p-4 text-left">
                                            P × L × T (cm)
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y">
                                    <tr
                                        v-for="sku in product.skus"
                                        :key="sku.id"
                                        class="transition-colors hover:bg-muted/10"
                                    >
                                        <td
                                            class="p-4 font-mono text-[11px] text-slate-500"
                                        >
                                            {{ sku.sku_code }}
                                        </td>
                                        <td class="p-4 font-mono text-[11px]">
                                            <span
                                                v-if="sku.warehouse_sku"
                                                class="text-slate-700"
                                                >{{ sku.warehouse_sku }}</span
                                            >
                                            <span v-else class="text-slate-300"
                                                >—</span
                                            >
                                        </td>
                                        <td v-if="hasVariants" class="p-4">
                                            <div class="flex flex-wrap gap-1">
                                                <Badge
                                                    v-for="av in sku.attribute_values"
                                                    :key="av.value"
                                                    variant="outline"
                                                    class="text-[10px]"
                                                >
                                                    {{ av.attribute.name }}:
                                                    {{ av.value }}
                                                </Badge>
                                            </div>
                                        </td>
                                        <td class="p-4 font-bold text-primary">
                                            {{ fmt(sku.price) }}
                                        </td>
                                        <td class="p-4">
                                            <div
                                                class="flex items-center gap-1.5"
                                            >
                                                <span
                                                    :class="
                                                        sku.stock <= 5
                                                            ? 'font-black text-destructive'
                                                            : 'font-medium'
                                                    "
                                                    >{{ sku.stock }}</span
                                                >
                                                <AlertTriangle
                                                    v-if="sku.stock <= 5"
                                                    class="h-3 w-3 text-destructive"
                                                />
                                            </div>
                                        </td>
                                        <td class="p-4 text-muted-foreground">
                                            {{ sku.weight }} gr
                                        </td>
                                        <td
                                            class="p-4 text-xs text-muted-foreground"
                                        >
                                            <span
                                                v-if="
                                                    sku.length ||
                                                    sku.width ||
                                                    sku.height
                                                "
                                            >
                                                {{ sku.length ?? '?' }} ×
                                                {{ sku.width ?? '?' }} ×
                                                {{ sku.height ?? '?' }}
                                            </span>
                                            <span v-else class="text-slate-300"
                                                >—</span
                                            >
                                        </td>
                                    </tr>
                                    <tr v-if="!product.skus.length">
                                        <td
                                            colspan="8"
                                            class="p-8 text-center text-sm text-muted-foreground"
                                        >
                                            Belum ada SKU. Import SKU untuk
                                            produk ini.
                                        </td>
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
                            <CardTitle
                                class="text-sm font-black tracking-widest text-muted-foreground uppercase"
                                >Galeri Produk</CardTitle
                            >
                        </CardHeader>
                        <CardContent>
                            <div
                                v-if="product.images.length"
                                class="grid grid-cols-3 gap-2"
                            >
                                <div
                                    v-for="(img, i) in product.images"
                                    :key="i"
                                    class="group relative aspect-square overflow-hidden rounded-lg border bg-black"
                                >
                                    <video
                                        v-if="isVideoPath(img.image_path)"
                                        :src="`/storage/${img.image_path}`"
                                        class="h-full w-full object-cover opacity-80"
                                        muted
                                        preload="metadata"
                                        controls
                                    />
                                    <img
                                        v-else
                                        :src="`/storage/${img.image_path}`"
                                        class="h-full w-full object-cover"
                                    />
                                    <div
                                        v-if="isVideoPath(img.image_path)"
                                        class="pointer-events-none absolute inset-0 flex items-center justify-center transition-opacity group-hover:opacity-0"
                                    >
                                        <Play
                                            class="h-7 w-7 text-white/80 drop-shadow"
                                        />
                                    </div>
                                </div>
                            </div>
                            <p
                                v-else
                                class="text-xs text-muted-foreground italic"
                            >
                                Belum ada foto/video produk.
                            </p>
                        </CardContent>
                    </Card>

                    <!-- Deskripsi -->
                    <Card class="border-none shadow-md">
                        <CardHeader class="pb-2">
                            <CardTitle
                                class="flex items-center gap-2 text-sm font-black tracking-widest text-muted-foreground uppercase"
                                ><Info class="h-4 w-4" /> Deskripsi</CardTitle
                            >
                        </CardHeader>
                        <CardContent class="space-y-2">
                            <p
                                v-if="product.short_description"
                                class="text-sm font-medium text-slate-700 italic"
                            >
                                {{ product.short_description }}
                            </p>
                            <div
                                class="text-sm leading-relaxed text-muted-foreground [&_blockquote]:border-l-2 [&_blockquote]:pl-3 [&_blockquote]:italic [&_h2]:text-base [&_h2]:font-bold [&_h3]:font-semibold [&_ol]:ml-5 [&_ol]:list-decimal [&_p]:mb-1 [&_ul]:ml-5 [&_ul]:list-disc"
                                v-html="DOMPurify.sanitize(product.description)"
                            />
                        </CardContent>
                    </Card>

                    <!-- Detail Tambahan -->
                    <Card class="border-none shadow-md">
                        <CardHeader class="pb-2">
                            <CardTitle
                                class="text-sm font-black tracking-widest text-muted-foreground uppercase"
                                >Detail Tambahan</CardTitle
                            >
                        </CardHeader>
                        <CardContent class="space-y-3">
                            <div
                                v-if="product.warranty"
                                class="flex items-center gap-2 text-sm"
                            >
                                <ShieldCheck
                                    class="h-4 w-4 shrink-0 text-emerald-500"
                                />
                                <span class="text-slate-700">{{
                                    product.warranty
                                }}</span>
                            </div>
                            <div
                                v-if="product.tags?.length"
                                class="flex items-start gap-2 text-sm"
                            >
                                <Tag
                                    class="mt-0.5 h-4 w-4 shrink-0 text-violet-500"
                                />
                                <div class="flex flex-wrap gap-1">
                                    <Badge
                                        v-for="tag in product.tags"
                                        :key="tag"
                                        variant="secondary"
                                        class="text-[10px]"
                                        >{{ tag }}</Badge
                                    >
                                </div>
                            </div>
                            <p
                                v-if="
                                    !product.warranty && !product.tags?.length
                                "
                                class="text-xs text-muted-foreground italic"
                            >
                                Belum ada detail tambahan.
                            </p>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
