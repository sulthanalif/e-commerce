<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import AppLayout from '@/layouts/AppLayout.vue'; // Layout khusus customer
import { Head, Link } from '@inertiajs/vue3';
import {
    Heart,
    Minus,
    Plus,
    ShieldCheck,
    ShoppingCart,
    Truck,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import DOMPurify from 'dompurify';

// --- INTERFACES ---
interface AttributeValue {
    attribute: { name: string };
    value: string;
}

interface SKU {
    id: string;
    sku_code: string;
    price: number;
    stock: number;
    weight: number;
    attribute_values: AttributeValue[];
}

interface Product {
    id: string;
    name: string;
    brand: string;
    description: string;
    category: { name: string };
    images: { image_path: string }[];
    skus: SKU[];
}

const props = defineProps<{
    product: Product;
}>();

// --- STATE ---
const selectedAttributes = ref<Record<string, string>>({});
const activeImage = ref(props.product.images[0]?.image_path || 'default.jpg');
const quantity = ref(1);

// --- LOGIKA VARIAN ---
// Ambil daftar atribut unik (misal: ['Warna', 'Ukuran'])
const attributeNames = computed(() => {
    const names = new Set<string>();
    props.product.skus.forEach((sku) => {
        sku.attribute_values.forEach((av) => names.add(av.attribute.name));
    });
    return Array.from(names);
});

// Ambil semua nilai unik untuk setiap atribut
const getAttributeValues = (attrName: string) => {
    const values = new Set<string>();
    props.product.skus.forEach((sku) => {
        const found = sku.attribute_values.find(
            (av) => av.attribute.name === attrName,
        );
        if (found) values.add(found.value);
    });
    return Array.from(values);
};

// Cari SKU yang cocok dengan pilihan user
const currentSku = computed(() => {
    return props.product.skus.find((sku) => {
        return attributeNames.value.every((name) => {
            return sku.attribute_values.find(
                (av) =>
                    av.attribute.name === name &&
                    av.value === selectedAttributes.value[name],
            );
        });
    });
});

// Penentuan Harga yang Tampil
const displayPrice = computed(() => {
    if (currentSku.value) return currentSku.value.price;
    const prices = props.product.skus.map((s) => s.price);
    return Math.min(...prices);
});

const isRangePrice = computed(() => {
    if (currentSku.value) return false;
    const prices = props.product.skus.map((s) => s.price);
    return Math.min(...prices) !== Math.max(...prices);
});

// --- FORMATTER ---
const formatRupiah = (val: number) => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
    }).format(val);
};

const addToCart = () => {
    if (
        attributeNames.value.length >
        Object.keys(selectedAttributes.value).length
    ) {
        alert('Pilih varian terlebih dahulu, Yang Mulia! 👑');
        return;
    }
    console.log('Menambahkan ke keranjang:', {
        sku_id: currentSku.value?.id,
        qty: quantity.value,
    });
};

const breadcrumbs = [
    { title: 'Master Produk', href: '#' },
    { title: 'Show', href: '#' },
];
</script>

<template>
    <Head :title="product.name" />
    <AppLayout>
        <div class="mx-auto max-w-7xl p-4 md:p-8">
            <nav
                class="mb-8 flex items-center gap-2 text-sm text-muted-foreground"
            >
                <Link href="/" class="hover:text-primary">Home</Link>
                <span>/</span>
                <span class="font-medium text-foreground">{{
                    product.category.name
                }}</span>
            </nav>

            <div class="grid grid-cols-1 gap-12 lg:grid-cols-2">
                <div class="space-y-4">
                    <div
                        class="aspect-square overflow-hidden rounded-3xl border bg-white shadow-inner"
                    >
                        <img
                            :src="`/storage/${activeImage}`"
                            class="h-full w-full object-contain p-8"
                        />
                    </div>
                    <div class="flex gap-4 overflow-x-auto pb-2">
                        <button
                            v-for="(img, i) in product.images"
                            :key="i"
                            @click="activeImage = img.image_path"
                            class="h-20 w-20 flex-shrink-0 overflow-hidden rounded-xl border-2 transition-all"
                            :class="
                                activeImage === img.image_path
                                    ? 'border-primary shadow-md'
                                    : 'border-transparent opacity-60 hover:opacity-100'
                            "
                        >
                            <img
                                :src="`/storage/${img.image_path}`"
                                class="h-full w-full object-cover"
                            />
                        </button>
                    </div>
                </div>

                <div class="flex flex-col gap-6">
                    <div>
                        <Badge
                            variant="secondary"
                            class="mb-2 text-[10px] tracking-widest uppercase"
                            >{{ product.brand || 'Original' }}</Badge
                        >
                        <h1
                            class="text-4xl leading-tight font-black text-foreground"
                        >
                            {{ product.name }}
                        </h1>
                        <div class="mt-4 flex items-center gap-4">
                            <p class="text-3xl font-bold text-primary">
                                {{ formatRupiah(displayPrice) }}
                                <span
                                    v-if="isRangePrice"
                                    class="text-lg font-medium text-muted-foreground"
                                >
                                    -
                                    {{
                                        formatRupiah(
                                            Math.max(
                                                ...product.skus.map(
                                                    (s) => s.price,
                                                ),
                                            ),
                                        )
                                    }}</span
                                >
                            </p>
                        </div>
                    </div>

                    <hr class="border-dashed" />

                    <div
                        v-for="name in attributeNames"
                        :key="name"
                        class="space-y-3"
                    >
                        <h3
                            class="text-sm font-bold tracking-wider text-muted-foreground uppercase"
                        >
                            Pilih {{ name }}
                        </h3>
                        <div class="flex flex-wrap gap-3">
                            <button
                                v-for="val in getAttributeValues(name)"
                                :key="val"
                                @click="selectedAttributes[name] = val"
                                class="rounded-full border-2 px-5 py-2.5 text-sm font-bold transition-all"
                                :class="
                                    selectedAttributes[name] === val
                                        ? 'border-primary bg-primary text-white shadow-lg shadow-primary/30'
                                        : 'border-muted bg-white text-foreground hover:border-primary/50'
                                "
                            >
                                {{ val }}
                            </button>
                        </div>
                    </div>

                    <div class="mt-4 space-y-3">
                        <h3
                            class="text-sm font-bold tracking-wider text-muted-foreground uppercase"
                        >
                            Jumlah
                        </h3>
                        <div class="flex items-center gap-6">
                            <div
                                class="flex items-center rounded-full border-2 bg-muted/20 p-1"
                            >
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    class="rounded-full"
                                    @click="quantity > 1 ? quantity-- : null"
                                    ><Minus class="h-4 w-4"
                                /></Button>
                                <span
                                    class="w-12 text-center text-lg font-bold"
                                    >{{ quantity }}</span
                                >
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    class="rounded-full"
                                    @click="quantity++"
                                    ><Plus class="h-4 w-4"
                                /></Button>
                            </div>
                            <p
                                v-if="currentSku"
                                class="text-sm font-medium"
                                :class="
                                    currentSku.stock > 0
                                        ? 'text-emerald-600'
                                        : 'text-red-600'
                                "
                            >
                                {{
                                    currentSku.stock > 0
                                        ? `Stok Tersedia: ${currentSku.stock}`
                                        : 'Stok Habis'
                                }}
                            </p>
                            <p v-else class="text-sm text-amber-600 italic">
                                Pilih varian untuk cek stok.
                            </p>
                        </div>
                    </div>

                    <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <Button
                            size="lg"
                            class="h-14 gap-2 rounded-2xl text-lg font-bold shadow-xl shadow-primary/20"
                            @click="addToCart"
                            :disabled="currentSku && currentSku.stock <= 0"
                        >
                            <ShoppingCart class="h-5 w-5" /> Tambah Keranjang
                        </Button>
                        <Button
                            size="lg"
                            variant="outline"
                            class="h-14 gap-2 rounded-2xl text-lg font-bold hover:border-red-200 hover:bg-red-50 hover:text-red-600"
                        >
                            <Heart class="h-5 w-5" /> Wishlist
                        </Button>
                    </div>

                    <Card
                        class="mt-4 grid grid-cols-2 gap-4 border-none bg-muted/30 p-4"
                    >
                        <div class="flex items-center gap-3">
                            <Truck class="h-5 w-5 text-primary" />
                            <div class="text-[11px] leading-tight">
                                <p class="font-bold">Pengiriman Cepat</p>
                                <p class="text-muted-foreground">
                                    Ke seluruh Indonesia
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center gap-3">
                            <ShieldCheck class="h-5 w-5 text-primary" />
                            <div class="text-[11px] leading-tight">
                                <p class="font-bold">Garansi Ori</p>
                                <p class="text-muted-foreground">
                                    Jaminan uang kembali
                                </p>
                            </div>
                        </div>
                    </Card>
                </div>
            </div>

            <div class="mt-20 max-w-4xl">
                <h2 class="mb-6 text-2xl font-black">Deskripsi Produk</h2>
                <div
                    class="leading-relaxed text-muted-foreground [&_a]:text-primary [&_a]:underline [&_blockquote]:border-l-4 [&_blockquote]:border-border [&_blockquote]:pl-4 [&_blockquote]:italic [&_h2]:mt-4 [&_h2]:text-xl [&_h2]:font-bold [&_h2]:text-foreground [&_h3]:mt-3 [&_h3]:text-lg [&_h3]:font-semibold [&_h3]:text-foreground [&_ol]:mb-2 [&_ol]:ml-5 [&_ol]:list-decimal [&_p]:mb-2 [&_strong]:font-semibold [&_ul]:mb-2 [&_ul]:ml-5 [&_ul]:list-disc"
                    v-html="DOMPurify.sanitize(product.description)"
                />
            </div>
        </div>
    </AppLayout>
</template>
