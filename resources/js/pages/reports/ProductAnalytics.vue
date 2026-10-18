<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import DatePicker from '@/components/ui/date-picker/DatePicker.vue';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, router } from '@inertiajs/vue3';
import {
    ArrowDown,
    ArrowUp,
    ArrowUpDown,
    Download,
    Eye,
    Package,
    RotateCcw,
    Search,
    ShoppingCart,
    Star,
    TrendingUp,
} from 'lucide-vue-next';
import { ref, watch } from 'vue';

interface ProductRow {
    id: string;
    name: string;
    product_code: string | null;
    online_code: string | null;
    category_name: string;
    brand_name: string;
    image: string | null;
    views: number;
    cart_adds: number;
    cart_rate: number;
    sold_qty: number;
    revenue: number;
    avg_rating: number;
    reviews_count: number;
}

interface TopHighlight {
    id: string;
    name: string;
    image: string | null;
    views?: number;
    cart_adds?: number;
    rate?: number;
    cart_rate?: number;
    avg_rating?: number;
    reviews_count?: number;
}

const props = defineProps<{
    products: {
        data: ProductRow[];
        links: any[];
        current_page: number;
        last_page: number;
        per_page: number;
        from: number | null;
        to: number | null;
        total: number;
    };
    summary: {
        total_views: number;
        total_cart_adds: number;
        cart_conversion_rate: number;
        total_sold_qty: number;
        total_revenue: number;
        avg_store_rating: number;
        total_store_reviews: number;
        period_label: string;
    };
    highlights: {
        top_viewed: TopHighlight[];
        top_cart_adds: TopHighlight[];
        top_rated: TopHighlight[];
        top_conversion: TopHighlight[];
    };
    filters: Record<string, any>;
    categories: Array<{ id: string; name: string }>;
    brands: Array<{ id: string; name: string }>;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Laporan', href: '#' },
    { title: 'Analisis Produk', href: '/reports/product-analytics' },
];

const form = ref<Record<string, any>>({
    preset: props.filters.preset || 'this_month',
    date_from: props.filters.date_from || '',
    date_to: props.filters.date_to || '',
    category_id: props.filters.category_id || '',
    brand_id: props.filters.brand_id || '',
    search: props.filters.search || '',
    sort_by: props.filters.sort_by || 'views',
    sort_dir: props.filters.sort_dir || 'desc',
});

watch(
    () => props.filters,
    (newFilters) => {
        form.value = { ...newFilters };
    },
    { deep: true },
);

const presets = [
    { id: 'this_month', label: 'Bulan Ini' },
    { id: 'last_month', label: 'Bulan Lalu' },
    { id: 'last_7_days', label: '7 Hari Terakhir' },
    { id: 'last_30_days', label: '30 Hari Terakhir' },
    { id: 'this_year', label: 'Tahun Ini' },
    { id: 'custom', label: 'Kustom' },
];

function selectPreset(presetId: string) {
    form.value.preset = presetId;
    if (presetId !== 'custom') {
        form.value.date_from = '';
        form.value.date_to = '';
    }
    applyFilter();
}

function buildParams() {
    return Object.fromEntries(
        Object.entries(form.value).filter(
            ([, v]) => v !== undefined && v !== null && v !== '',
        ),
    );
}

function applyFilter() {
    router.get(route('reports.product-analytics'), buildParams(), {
        preserveScroll: true,
    });
}

function clearFilter() {
    form.value = {
        preset: 'this_month',
        date_from: '',
        date_to: '',
        category_id: '',
        brand_id: '',
        search: '',
        sort_by: 'views',
        sort_dir: 'desc',
    };
    router.get(route('reports.product-analytics'), { preset: 'this_month' });
}

function toggleSort(field: string) {
    if (form.value.sort_by === field) {
        form.value.sort_dir = form.value.sort_dir === 'asc' ? 'desc' : 'asc';
    } else {
        form.value.sort_by = field;
        form.value.sort_dir = 'asc';
    }
    applyFilter();
}

function formatRp(val: number) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(val);
}

function formatNumber(val: number) {
    return new Intl.NumberFormat('id-ID').format(val);
}

function exportUrl(format: 'csv' | 'excel') {
    const params = new URLSearchParams({ ...buildParams(), format }).toString();
    return route('reports.product-analytics.export') + '?' + params;
}
</script>

<template>
    <Head title="Laporan Analisis Produk" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex-1 space-y-6 p-6 pt-4">
            <!-- Header Halaman -->
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-2xl font-bold tracking-tight">Laporan Analisis Produk</h2>
                    <p class="text-sm text-muted-foreground">
                        Statistik detail dilihat, penambahan ke keranjang, konversi, penjualan, dan rating produk.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a :href="exportUrl('csv')">
                        <Button variant="outline" size="sm">
                            <Download class="mr-2 h-4 w-4" /> Export CSV
                        </Button>
                    </a>
                    <a :href="exportUrl('excel')">
                        <Button variant="outline" size="sm">
                            <Download class="mr-2 h-4 w-4" /> Export Excel
                        </Button>
                    </a>
                </div>
            </div>

            <!-- Smart Filter Box -->
            <Card class="border shadow-sm">
                <CardHeader class="pb-3">
                    <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                        <div class="flex items-center gap-2">
                            <CardTitle class="text-base font-semibold">Filter Analisis</CardTitle>
                            <Badge variant="secondary" class="font-normal text-xs">
                                Periode: {{ summary.period_label }}
                            </Badge>
                        </div>

                        <!-- Preset Pilihan Cepat -->
                        <div class="flex flex-wrap gap-1.5">
                            <Button
                                v-for="p in presets"
                                :key="p.id"
                                size="sm"
                                :variant="form.preset === p.id ? 'default' : 'outline'"
                                class="h-8 text-xs font-medium"
                                @click="selectPreset(p.id)"
                            >
                                {{ p.label }}
                            </Button>
                        </div>
                    </div>
                </CardHeader>

                <CardContent class="pt-0">
                    <div class="grid gap-3 pt-2 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-5">
                        <!-- Dari Tanggal -->
                        <div class="flex flex-col gap-1">
                            <label class="text-xs font-medium text-muted-foreground">Dari Tanggal</label>
                            <DatePicker
                                v-model="form.date_from"
                                placeholder="Pilih tanggal mulai..."
                                @update:model-value="form.preset = 'custom'"
                            />
                        </div>

                        <!-- Sampai Tanggal -->
                        <div class="flex flex-col gap-1">
                            <label class="text-xs font-medium text-muted-foreground">Sampai Tanggal</label>
                            <DatePicker
                                v-model="form.date_to"
                                placeholder="Pilih tanggal akhir..."
                                @update:model-value="form.preset = 'custom'"
                            />
                        </div>

                        <!-- Kategori -->
                        <div class="flex flex-col gap-1">
                            <label class="text-xs font-medium text-muted-foreground">Kategori Produk</label>
                            <Select
                                :model-value="form.category_id || '_all'"
                                @update:model-value="(val) => { form.category_id = val === '_all' ? '' : val; }"
                            >
                                <SelectTrigger class="h-9 text-xs">
                                    <SelectValue placeholder="Semua Kategori" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="_all">Semua Kategori</SelectItem>
                                    <SelectItem
                                        v-for="cat in categories"
                                        :key="cat.id"
                                        :value="cat.id"
                                    >
                                        {{ cat.name }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        <!-- Brand -->
                        <div class="flex flex-col gap-1">
                            <label class="text-xs font-medium text-muted-foreground">Brand / Merk</label>
                            <Select
                                :model-value="form.brand_id || '_all'"
                                @update:model-value="(val) => { form.brand_id = val === '_all' ? '' : val; }"
                            >
                                <SelectTrigger class="h-9 text-xs">
                                    <SelectValue placeholder="Semua Brand" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="_all">Semua Brand</SelectItem>
                                    <SelectItem
                                        v-for="b in brands"
                                        :key="b.id"
                                        :value="b.id"
                                    >
                                        {{ b.name }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        <!-- Cari Nama / Kode -->
                        <div class="flex flex-col gap-1">
                            <label class="text-xs font-medium text-muted-foreground">Pencarian</label>
                            <div class="relative">
                                <Search class="absolute left-2.5 top-2.5 h-4 w-4 text-muted-foreground" />
                                <Input
                                    v-model="form.search"
                                    placeholder="Cari nama atau kode..."
                                    class="h-9 pl-9 text-xs"
                                    @keyup.enter="applyFilter"
                                />
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 flex items-center justify-end gap-2 border-t pt-3">
                        <Button size="sm" variant="outline" class="h-8 text-xs" @click="clearFilter">
                            <RotateCcw class="mr-1.5 h-3.5 w-3.5" /> Reset
                        </Button>
                        <Button size="sm" class="h-8 text-xs" @click="applyFilter">
                            <Search class="mr-1.5 h-3.5 w-3.5" /> Terapkan Filter
                        </Button>
                    </div>
                </CardContent>
            </Card>

            <!-- Ringkasan KPI -->
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <!-- Total Dilihat -->
                <Card class="border shadow-sm">
                    <CardHeader class="flex flex-row items-center justify-between pb-2">
                        <CardTitle class="text-xs font-medium text-muted-foreground">
                            Total Detail Dilihat
                        </CardTitle>
                        <Eye class="h-4 w-4 text-muted-foreground" />
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold tracking-tight">
                            {{ formatNumber(summary.total_views) }}
                        </div>
                        <p class="text-xs text-muted-foreground mt-1">
                            Kunjungan halaman detail produk
                        </p>
                    </CardContent>
                </Card>

                <!-- Total Klik Keranjang -->
                <Card class="border shadow-sm">
                    <CardHeader class="flex flex-row items-center justify-between pb-2">
                        <CardTitle class="text-xs font-medium text-muted-foreground">
                            Klik Masuk Keranjang
                        </CardTitle>
                        <ShoppingCart class="h-4 w-4 text-muted-foreground" />
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold tracking-tight text-foreground">
                            {{ formatNumber(summary.total_cart_adds) }}
                        </div>
                        <p class="text-xs text-muted-foreground mt-1">
                            Frekuensi produk ditambahkan
                        </p>
                    </CardContent>
                </Card>

                <!-- Rasio Masuk Keranjang -->
                <Card class="border shadow-sm">
                    <CardHeader class="flex flex-row items-center justify-between pb-2">
                        <CardTitle class="text-xs font-medium text-muted-foreground">
                            Rasio Keranjang
                        </CardTitle>
                        <TrendingUp class="h-4 w-4 text-muted-foreground" />
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold tracking-tight text-foreground">
                            {{ summary.cart_conversion_rate }}%
                        </div>
                        <p class="text-xs text-muted-foreground mt-1">
                            Persentase pengunjung yang menambah keranjang
                        </p>
                    </CardContent>
                </Card>

                <!-- Terjual & Rating Toko -->
                <Card class="border shadow-sm">
                    <CardHeader class="flex flex-row items-center justify-between pb-2">
                        <CardTitle class="text-xs font-medium text-muted-foreground">
                            Penjualan & Kepuasan
                        </CardTitle>
                        <Star class="h-4 w-4 fill-amber-400 text-amber-500" />
                    </CardHeader>
                    <CardContent>
                        <div class="flex items-baseline gap-2">
                            <span class="text-2xl font-bold tracking-tight">
                                {{ summary.avg_store_rating > 0 ? summary.avg_store_rating : '-' }}
                            </span>
                            <span class="text-xs text-muted-foreground">
                                / 5 ({{ summary.total_store_reviews }} ulasan)
                            </span>
                        </div>
                        <p class="text-xs text-muted-foreground mt-1">
                            {{ formatNumber(summary.total_sold_qty) }} unit terjual ({{ formatRp(summary.total_revenue) }})
                        </p>
                    </CardContent>
                </Card>
            </div>

            <!-- Top Highlights Insights -->
            <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                <!-- 1. Paling Banyak Dilihat -->
                <Card class="border shadow-sm">
                    <CardHeader class="pb-2">
                        <CardTitle class="text-xs font-semibold uppercase tracking-wider text-muted-foreground flex items-center gap-1.5">
                            <Eye class="h-3.5 w-3.5 text-primary" /> Paling Banyak Dilihat
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="pt-0">
                        <div v-if="highlights.top_viewed.length === 0" class="py-6 text-center text-xs text-muted-foreground">
                            Belum ada aktivitas tercatat pada periode ini.
                        </div>
                        <ul v-else class="divide-y text-xs">
                            <li
                                v-for="(item, idx) in highlights.top_viewed"
                                :key="item.id"
                                class="flex items-center justify-between py-2 gap-2"
                            >
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="w-4 font-semibold text-muted-foreground shrink-0">{{ idx + 1 }}.</span>
                                    <span class="truncate font-medium text-foreground" :title="item.name">{{ item.name }}</span>
                                </div>
                                <span class="font-semibold shrink-0 text-foreground">
                                    {{ formatNumber(item.views || 0) }}x
                                </span>
                            </li>
                        </ul>
                    </CardContent>
                </Card>

                <!-- 2. Paling Banyak Masuk Keranjang -->
                <Card class="border shadow-sm">
                    <CardHeader class="pb-2">
                        <CardTitle class="text-xs font-semibold uppercase tracking-wider text-muted-foreground flex items-center gap-1.5">
                            <ShoppingCart class="h-3.5 w-3.5 text-muted-foreground" /> Masuk Keranjang Terbanyak
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="pt-0">
                        <div v-if="highlights.top_cart_adds.length === 0" class="py-6 text-center text-xs text-muted-foreground">
                            Belum ada aktivitas tercatat pada periode ini.
                        </div>
                        <ul v-else class="divide-y text-xs">
                            <li
                                v-for="(item, idx) in highlights.top_cart_adds"
                                :key="item.id"
                                class="flex items-center justify-between py-2 gap-2"
                            >
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="w-4 font-semibold text-muted-foreground shrink-0">{{ idx + 1 }}.</span>
                                    <span class="truncate font-medium text-foreground" :title="item.name">{{ item.name }}</span>
                                </div>
                                <span class="font-semibold shrink-0 text-foreground">
                                    {{ formatNumber(item.cart_adds || 0) }}x
                                </span>
                            </li>
                        </ul>
                    </CardContent>
                </Card>

                <!-- 3. Rating Tertinggi -->
                <Card class="border shadow-sm">
                    <CardHeader class="pb-2">
                        <CardTitle class="text-xs font-semibold uppercase tracking-wider text-muted-foreground flex items-center gap-1.5">
                            <Star class="h-3.5 w-3.5 fill-amber-400 text-amber-500" /> Rating Tertinggi
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="pt-0">
                        <div v-if="highlights.top_rated.length === 0" class="py-6 text-center text-xs text-muted-foreground">
                            Belum ada ulasan terverifikasi.
                        </div>
                        <ul v-else class="divide-y text-xs">
                            <li
                                v-for="(item, idx) in highlights.top_rated"
                                :key="item.id"
                                class="flex items-center justify-between py-2 gap-2"
                            >
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="w-4 font-semibold text-muted-foreground shrink-0">{{ idx + 1 }}.</span>
                                    <span class="truncate font-medium text-foreground" :title="item.name">{{ item.name }}</span>
                                </div>
                                <div class="flex items-center gap-1 shrink-0 font-semibold text-amber-600 dark:text-amber-400">
                                    <Star class="h-3 w-3 fill-amber-400 text-amber-500" />
                                    <span>{{ item.avg_rating }}</span>
                                    <span class="text-[10px] text-muted-foreground font-normal">({{ item.reviews_count }})</span>
                                </div>
                            </li>
                        </ul>
                    </CardContent>
                </Card>

                <!-- 4. Rasio Konversi Keranjang -->
                <Card class="border shadow-sm">
                    <CardHeader class="pb-2">
                        <CardTitle class="text-xs font-semibold uppercase tracking-wider text-muted-foreground flex items-center gap-1.5">
                            <TrendingUp class="h-3.5 w-3.5 text-muted-foreground" /> Konversi Keranjang Teratas
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="pt-0">
                        <div v-if="highlights.top_conversion.length === 0" class="py-6 text-center text-xs text-muted-foreground">
                            Belum ada aktivitas konversi pada periode ini.
                        </div>
                        <ul v-else class="divide-y text-xs">
                            <li
                                v-for="(item, idx) in highlights.top_conversion"
                                :key="item.id"
                                class="flex items-center justify-between py-2 gap-2"
                            >
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="w-4 font-semibold text-muted-foreground shrink-0">{{ idx + 1 }}.</span>
                                    <span class="truncate font-medium text-foreground" :title="item.name">{{ item.name }}</span>
                                </div>
                                <span class="font-semibold shrink-0 text-foreground">
                                    {{ item.cart_rate }}%
                                </span>
                            </li>
                        </ul>
                    </CardContent>
                </Card>
            </div>

            <!-- Tabel Data Utama -->
            <Card class="border shadow-sm">
                <CardHeader class="pb-3">
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <CardTitle class="text-base font-semibold">Tabel Analisis Produk</CardTitle>
                            <p class="text-xs text-muted-foreground">
                                Klik judul kolom untuk mengurutkan data berdasarkan metrik terkait.
                            </p>
                        </div>
                    </div>
                </CardHeader>
                <CardContent class="p-0">
                    <div class="overflow-x-auto">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead class="min-w-[260px]">
                                        <button
                                            type="button"
                                            class="group flex items-center gap-1 font-semibold text-foreground hover:text-primary transition-colors"
                                            @click="toggleSort('name')"
                                        >
                                            Produk
                                            <ArrowUp v-if="form.sort_by === 'name' && form.sort_dir === 'asc'" class="h-3.5 w-3.5 text-primary" />
                                            <ArrowDown v-else-if="form.sort_by === 'name' && form.sort_dir === 'desc'" class="h-3.5 w-3.5 text-primary" />
                                            <ArrowUpDown v-else class="h-3.5 w-3.5 text-muted-foreground/30 group-hover:text-muted-foreground transition-colors" />
                                        </button>
                                    </TableHead>
                                    <TableHead class="text-right whitespace-nowrap">
                                        <button
                                            type="button"
                                            class="group ml-auto flex items-center gap-1 font-semibold text-foreground hover:text-primary transition-colors"
                                            @click="toggleSort('views')"
                                        >
                                            Dilihat
                                            <ArrowUp v-if="form.sort_by === 'views' && form.sort_dir === 'asc'" class="h-3.5 w-3.5 text-primary" />
                                            <ArrowDown v-else-if="form.sort_by === 'views' && form.sort_dir === 'desc'" class="h-3.5 w-3.5 text-primary" />
                                            <ArrowUpDown v-else class="h-3.5 w-3.5 text-muted-foreground/30 group-hover:text-muted-foreground transition-colors" />
                                        </button>
                                    </TableHead>
                                    <TableHead class="text-right whitespace-nowrap">
                                        <button
                                            type="button"
                                            class="group ml-auto flex items-center gap-1 font-semibold text-foreground hover:text-primary transition-colors"
                                            @click="toggleSort('cart_adds')"
                                        >
                                            Ke Keranjang
                                            <ArrowUp v-if="form.sort_by === 'cart_adds' && form.sort_dir === 'asc'" class="h-3.5 w-3.5 text-primary" />
                                            <ArrowDown v-else-if="form.sort_by === 'cart_adds' && form.sort_dir === 'desc'" class="h-3.5 w-3.5 text-primary" />
                                            <ArrowUpDown v-else class="h-3.5 w-3.5 text-muted-foreground/30 group-hover:text-muted-foreground transition-colors" />
                                        </button>
                                    </TableHead>
                                    <TableHead class="text-right whitespace-nowrap">
                                        <button
                                            type="button"
                                            class="group ml-auto flex items-center gap-1 font-semibold text-foreground hover:text-primary transition-colors"
                                            @click="toggleSort('cart_rate')"
                                        >
                                            Rasio Keranjang
                                            <ArrowUp v-if="form.sort_by === 'cart_rate' && form.sort_dir === 'asc'" class="h-3.5 w-3.5 text-primary" />
                                            <ArrowDown v-else-if="form.sort_by === 'cart_rate' && form.sort_dir === 'desc'" class="h-3.5 w-3.5 text-primary" />
                                            <ArrowUpDown v-else class="h-3.5 w-3.5 text-muted-foreground/30 group-hover:text-muted-foreground transition-colors" />
                                        </button>
                                    </TableHead>
                                    <TableHead class="text-right whitespace-nowrap">
                                        <button
                                            type="button"
                                            class="group ml-auto flex items-center gap-1 font-semibold text-foreground hover:text-primary transition-colors"
                                            @click="toggleSort('sold_qty')"
                                        >
                                            Terjual
                                            <ArrowUp v-if="form.sort_by === 'sold_qty' && form.sort_dir === 'asc'" class="h-3.5 w-3.5 text-primary" />
                                            <ArrowDown v-else-if="form.sort_by === 'sold_qty' && form.sort_dir === 'desc'" class="h-3.5 w-3.5 text-primary" />
                                            <ArrowUpDown v-else class="h-3.5 w-3.5 text-muted-foreground/30 group-hover:text-muted-foreground transition-colors" />
                                        </button>
                                    </TableHead>
                                    <TableHead class="text-right whitespace-nowrap">
                                        <button
                                            type="button"
                                            class="group ml-auto flex items-center gap-1 font-semibold text-foreground hover:text-primary transition-colors"
                                            @click="toggleSort('revenue')"
                                        >
                                            Pendapatan
                                            <ArrowUp v-if="form.sort_by === 'revenue' && form.sort_dir === 'asc'" class="h-3.5 w-3.5 text-primary" />
                                            <ArrowDown v-else-if="form.sort_by === 'revenue' && form.sort_dir === 'desc'" class="h-3.5 w-3.5 text-primary" />
                                            <ArrowUpDown v-else class="h-3.5 w-3.5 text-muted-foreground/30 group-hover:text-muted-foreground transition-colors" />
                                        </button>
                                    </TableHead>
                                    <TableHead class="text-right whitespace-nowrap">
                                        <button
                                            type="button"
                                            class="group ml-auto flex items-center gap-1 font-semibold text-foreground hover:text-primary transition-colors"
                                            @click="toggleSort('rating')"
                                        >
                                            Rating & Ulasan
                                            <ArrowUp v-if="form.sort_by === 'rating' && form.sort_dir === 'asc'" class="h-3.5 w-3.5 text-primary" />
                                            <ArrowDown v-else-if="form.sort_by === 'rating' && form.sort_dir === 'desc'" class="h-3.5 w-3.5 text-primary" />
                                            <ArrowUpDown v-else class="h-3.5 w-3.5 text-muted-foreground/30 group-hover:text-muted-foreground transition-colors" />
                                        </button>
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                <TableRow v-if="products.data.length === 0">
                                    <TableCell colspan="7" class="py-12 text-center">
                                        <div class="flex flex-col items-center justify-center gap-2">
                                            <Package class="h-8 w-8 text-muted-foreground" />
                                            <p class="text-sm font-medium text-foreground">
                                                Tidak ada data produk yang cocok
                                            </p>
                                            <p class="text-xs text-muted-foreground">
                                                Cobalah ubah filter periode tanggal, kategori, atau kata kunci pencarian.
                                            </p>
                                            <Button size="sm" variant="outline" class="mt-2 text-xs" @click="clearFilter">
                                                Reset Semua Filter
                                            </Button>
                                        </div>
                                    </TableCell>
                                </TableRow>
                                <TableRow
                                    v-for="p in products.data"
                                    :key="p.id"
                                    class="hover:bg-muted/50 transition-colors"
                                >
                                    <!-- Detail Produk -->
                                    <TableCell>
                                        <div class="flex items-center gap-3">
                                            <div class="h-10 w-10 shrink-0 overflow-hidden rounded border bg-muted">
                                                <img
                                                    v-if="p.image"
                                                    :src="p.image"
                                                    :alt="p.name"
                                                    class="h-full w-full object-cover"
                                                />
                                                <div v-else class="flex h-full w-full items-center justify-center text-muted-foreground">
                                                    <Package class="h-5 w-5" />
                                                </div>
                                            </div>
                                            <div class="min-w-0 flex-1">
                                                <div class="font-medium text-foreground truncate" :title="p.name">
                                                    {{ p.name }}
                                                </div>
                                                <div class="flex items-center gap-2 text-xs text-muted-foreground">
                                                    <span>{{ p.product_code || p.online_code || '-' }}</span>
                                                    <span>•</span>
                                                    <span>{{ p.category_name }}</span>
                                                    <span>•</span>
                                                    <span>{{ p.brand_name }}</span>
                                                </div>
                                            </div>
                                        </div>
                                    </TableCell>

                                    <!-- Dilihat -->
                                    <TableCell class="text-right font-medium">
                                        {{ formatNumber(p.views) }}
                                    </TableCell>

                                    <!-- Masuk Keranjang -->
                                    <TableCell class="text-right font-medium">
                                        {{ formatNumber(p.cart_adds) }}
                                    </TableCell>

                                    <!-- Rasio Keranjang -->
                                    <TableCell class="text-right font-medium">
                                        {{ p.cart_rate }}%
                                    </TableCell>

                                    <!-- Terjual -->
                                    <TableCell class="text-right font-medium">
                                        {{ formatNumber(p.sold_qty) }}
                                    </TableCell>

                                    <!-- Pendapatan -->
                                    <TableCell class="text-right font-medium">
                                        {{ formatRp(p.revenue) }}
                                    </TableCell>

                                    <!-- Rating -->
                                    <TableCell class="text-right">
                                        <div v-if="p.reviews_count > 0" class="inline-flex items-center gap-1 font-semibold text-amber-600 dark:text-amber-400">
                                            <Star class="h-3.5 w-3.5 fill-amber-400 text-amber-500" />
                                            <span>{{ p.avg_rating }}</span>
                                            <span class="text-xs font-normal text-muted-foreground">({{ p.reviews_count }})</span>
                                        </div>
                                        <span v-else class="text-xs text-muted-foreground">
                                            Belum ada ulasan
                                        </span>
                                    </TableCell>
                                </TableRow>
                            </TableBody>
                        </Table>
                    </div>

                    <!-- Pagination -->
                    <div
                        v-if="products.total > 0"
                        class="flex flex-col gap-3 border-t p-4 sm:flex-row sm:items-center sm:justify-between text-xs"
                    >
                        <span class="text-muted-foreground">
                            Menampilkan {{ products.from ?? 0 }} - {{ products.to ?? 0 }} dari {{ products.total }} produk
                        </span>
                        <div class="flex flex-wrap gap-1">
                            <template v-for="link in products.links" :key="link.label">
                                <button
                                    v-if="link.url"
                                    type="button"
                                    @click="router.get(link.url, {}, { preserveScroll: true })"
                                    :class="[
                                        'inline-flex h-8 items-center justify-center rounded-md border px-2.5 text-xs font-medium transition-colors',
                                        link.active
                                            ? 'border-primary bg-primary text-primary-foreground'
                                            : 'border-input bg-background hover:bg-accent text-foreground'
                                    ]"
                                    v-html="link.label"
                                />
                                <span
                                    v-else
                                    class="inline-flex h-8 cursor-not-allowed items-center justify-center rounded-md border border-input px-2.5 text-xs font-medium opacity-40 text-muted-foreground"
                                    v-html="link.label"
                                />
                            </template>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>
