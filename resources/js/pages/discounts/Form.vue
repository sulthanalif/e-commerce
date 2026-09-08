<script setup lang="ts">
import DiscountProductPickerModal, {
    SkuOption,
} from '@/components/discounts/DiscountProductPickerModal.vue';
import SearchSelectDropdown, {
    SelectOption,
} from '@/components/discounts/SearchSelectDropdown.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { DatePicker } from '@/components/ui/date-picker';
import { Input } from '@/components/ui/input';
import InputCurrency from '@/components/ui/input/InputCurrency.vue';
import { Label } from '@/components/ui/label';
import { Separator } from '@/components/ui/separator';
import { Switch } from '@/components/ui/switch';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Calendar,
    DollarSign,
    Package,
    Percent,
    Plus,
    RotateCcw,
    Save,
    Search,
    Tag,
    Trash2,
    X,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { toast } from 'vue-sonner';

// ─── Types ────────────────────────────────────────────────────────
interface DiscountItem {
    product_sku_id: string;
    product_name: string;
    product_code?: string | null;
    sku_code?: string | null;
    variant: string;
    category_name?: string | null;
    brand_name?: string | null;
    product_image: string;
    price: number; // harga per SKU
    type: 'percentage' | 'fixed';
    value: number | string; // yang disimpan ke DB: % untuk percentage, Rp untuk fixed
    nominal: number | null; // UI-only: harga akhir dalam Rp (input utama)
    max_qty: number | null; // batas maksimum qty terjual dengan diskon ini
}

interface DiscountData {
    id: string;
    title: string;
    description: string | null;
    start_date: string;
    end_date: string;
    is_active: boolean;
    items: DiscountItem[];
}

const props = defineProps<{
    discount?: DiscountData;
    skus: SkuOption[];
}>();

const isEdit = computed(() => !!props.discount?.id);

// Hitung nominal (Harga Akhir) dari value tersimpan — untuk mode edit
const nominalFromValue = (item: {
    type: string;
    value: number | string;
    price: number;
}): number => {
    const v = Number(item.value) || 0;
    if (item.type === 'percentage') {
        return Math.round(item.price * (1 - v / 100));
    }
    return Math.max(0, item.price - v);
};

// ─── Form ─────────────────────────────────────────────────────────
const form = useForm({
    title: props.discount?.title ?? '',
    description: props.discount?.description ?? '',
    start_date: props.discount?.start_date ?? '',
    end_date: props.discount?.end_date ?? '',
    is_active: props.discount?.is_active ?? true,
    items: (props.discount?.items ?? []).map((i) => {
        const price = parseFloat(i.price as any) || 0;
        const value = parseFloat(i.value as any) || 0;
        return {
            ...i,
            category_name: i.category_name ?? null,
            brand_name: i.brand_name ?? null,
            product_code: i.product_code ?? null,
            sku_code: i.sku_code ?? null,
            price,
            value,
            nominal: nominalFromValue({ ...i, price, value }),
        };
    }) as DiscountItem[],
});

// Sinkronkan value (diskon) dari nominal (harga akhir) yang diinput user
const syncValueFromNominal = (idx: number) => {
    const item = form.items[idx];
    const nominal = Number(item.nominal) || 0;
    const discountAmount = Math.max(0, item.price - nominal);

    if (item.type === 'percentage') {
        let pct = item.price > 0 ? (discountAmount / item.price) * 100 : 0;
        pct = Math.round(pct * 100) / 100;
        if (pct > 100) pct = 100;
        form.items[idx].value = pct;
    } else {
        form.items[idx].value = discountAmount;
    }
};

// Sinkronkan nominal (harga akhir) dari value (diskon) yang diinput user
const syncNominalFromValue = (idx: number) => {
    const item = form.items[idx];
    const v = Number(item.value) || 0;

    if (item.type === 'percentage') {
        form.items[idx].nominal = Math.round(item.price * (1 - v / 100));
    } else {
        form.items[idx].nominal = Math.max(0, item.price - v);
    }
};

// Saat ganti tipe, jaga nominal (harga akhir) tetap → recompute value
const onTypeChange = (idx: number, type: 'percentage' | 'fixed') => {
    form.items[idx].type = type;
    syncValueFromNominal(idx);
};

// ─── Modal Picker State & Handlers ────────────────────────────────
const isPickerOpen = ref(false);

const excludedSkuIds = computed(() =>
    form.items.map((item) => item.product_sku_id),
);

const handleApplyProducts = (payload: {
    selectedSkus: SkuOption[];
    preset: {
        type: 'percentage' | 'fixed';
        value: number;
        max_qty: number | null;
    };
}) => {
    const existingSet = new Set(form.items.map((i) => i.product_sku_id));
    const newItems: DiscountItem[] = [];

    for (const sku of payload.selectedSkus) {
        if (existingSet.has(sku.id)) continue;

        const price = parseFloat(sku.price as any) || 0;
        const type = payload.preset.type;
        const val = Number(payload.preset.value) || 0;
        let nominal = price;

        if (type === 'percentage') {
            const pct = Math.min(100, Math.max(0, val));
            nominal = Math.round(price * (1 - pct / 100));
        } else {
            nominal = Math.max(0, price - val);
        }

        newItems.push({
            product_sku_id: sku.id,
            product_name: sku.product_name,
            product_code: sku.product_code ?? null,
            sku_code: sku.sku_code ?? null,
            variant: sku.variant,
            category_name: sku.category_name ?? null,
            brand_name: sku.brand_name ?? null,
            product_image: sku.image || '/images/default.jpg',
            price: price,
            type: type,
            value: val,
            nominal: nominal,
            max_qty: payload.preset.max_qty,
        });
    }

    if (newItems.length > 0) {
        form.items = [...form.items, ...newItems];
        toast.success(
            `${newItems.length} produk berhasil ditambahkan ke daftar diskon.`,
        );
    }
};

const removeItem = (skuId: string) => {
    form.items = form.items.filter((i) => i.product_sku_id !== skuId);
};

const clearAllItems = () => {
    if (confirm('Apakah Anda yakin ingin menghapus semua produk dari daftar ini?')) {
        form.items = [];
        listSearch.value = '';
        listCategory.value = '';
        listBrand.value = '';
    }
};

// ─── Filter & Search in List Form ──────────────────────────────────
const listSearch = ref('');
const listCategory = ref('');
const listBrand = ref('');

const resetListFilters = () => {
    listSearch.value = '';
    listCategory.value = '';
    listBrand.value = '';
};

// Option category dropdown for selected items
const listCategoryOptions = computed<SelectOption[]>(() => {
    const counts: Record<string, number> = {};
    for (const item of form.items) {
        if (item.category_name) {
            counts[item.category_name] = (counts[item.category_name] || 0) + 1;
        }
    }
    return Object.keys(counts)
        .sort((a, b) => a.localeCompare(b))
        .map((cat) => ({
            label: cat,
            value: cat,
            count: counts[cat],
        }));
});

// Option brand dropdown for selected items
const listBrandOptions = computed<SelectOption[]>(() => {
    const counts: Record<string, number> = {};
    for (const item of form.items) {
        if (item.brand_name) {
            counts[item.brand_name] = (counts[item.brand_name] || 0) + 1;
        }
    }
    return Object.keys(counts)
        .sort((a, b) => a.localeCompare(b))
        .map((brand) => ({
            label: brand,
            value: brand,
            count: counts[brand],
        }));
});

const displayedItems = computed(() => {
    const q = listSearch.value.toLowerCase().trim();
    const cat = listCategory.value;
    const brand = listBrand.value;

    const mapped = form.items.map((item, originalIndex) => ({
        item,
        originalIndex,
    }));

    return mapped.filter(({ item }) => {
        const matchQuery =
            !q ||
            item.product_name.toLowerCase().includes(q) ||
            (item.variant && item.variant.toLowerCase().includes(q)) ||
            (item.category_name && item.category_name.toLowerCase().includes(q)) ||
            (item.brand_name && item.brand_name.toLowerCase().includes(q)) ||
            (item.product_code && item.product_code.toLowerCase().includes(q)) ||
            (item.sku_code && item.sku_code.toLowerCase().includes(q));

        const matchCategory = !cat || item.category_name === cat;
        const matchBrand = !brand || item.brand_name === brand;

        return matchQuery && matchCategory && matchBrand;
    });
});

// ─── Price preview ────────────────────────────────────────────────
const discountedPrice = (item: DiscountItem): number => {
    const v = Number(item.value) || 0;
    if (item.type === 'percentage') {
        return Math.round(item.price * (1 - v / 100));
    }
    return Math.max(0, item.price - v);
};

const hasValue = (item: DiscountItem) => Number(item.value) > 0;

const fmt = (n: number) => 'Rp ' + Math.round(n).toLocaleString('id-ID');

// ─── Submit ───────────────────────────────────────────────────────
const submit = () => {
    if (form.items.length === 0) {
        toast.error('Tambahkan minimal 1 produk ke daftar diskon.');
        return;
    }

    const invalid = form.items.find((i) => !i.value || Number(i.value) <= 0);
    if (invalid) {
        toast.error(
            `Nilai diskon untuk "${invalid.product_name}" belum diisi.`,
        );
        return;
    }

    if (isEdit.value) {
        form.put(route('discounts.update', props.discount!.id), {
            onSuccess: () => toast.success('Diskon berhasil diperbarui.'),
            onError: () =>
                toast.error('Gagal menyimpan. Periksa kembali isian.'),
        });
    } else {
        form.post(route('discounts.store'), {
            onSuccess: () => toast.success('Diskon berhasil dibuat.'),
            onError: () =>
                toast.error('Gagal menyimpan. Periksa kembali isian.'),
        });
    }
};

const breadcrumbs = [
    { title: 'Diskon', href: route('discounts.index') },
    { title: isEdit.value ? 'Edit Diskon' : 'Buat Diskon', href: '#' },
];
</script>

<template>
    <Head :title="isEdit ? 'Edit Diskon' : 'Buat Diskon'" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <form @submit.prevent="submit" class="space-y-6 p-6">
            <!-- Header -->
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <Link :href="route('discounts.index')">
                        <Button type="button" variant="outline" size="icon">
                            <ArrowLeft class="h-4 w-4" />
                        </Button>
                    </Link>
                    <div>
                        <h1
                            class="flex items-center gap-2 text-2xl font-bold tracking-tight"
                        >
                            <Tag class="h-5 w-5 text-primary" />
                            {{ isEdit ? 'Edit Diskon' : 'Buat Diskon Baru' }}
                        </h1>
                        <p class="text-sm text-muted-foreground">
                            Atur periode promo, pilih produk dengan modal picker, dan tentukan nilai diskon.
                        </p>
                    </div>
                </div>
                <Button
                    type="submit"
                    :disabled="form.processing"
                    class="gap-2 px-6"
                >
                    <Save class="h-4 w-4" /> Simpan Diskon
                </Button>
            </div>

            <!-- ── Row 1: Info Diskon + Status ── -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <!-- Info Diskon -->
                <Card class="lg:col-span-2" data-tour="discount-form-info">
                    <CardHeader>
                        <CardTitle class="flex items-center gap-2 text-base">
                            <Tag class="h-4 w-4 text-primary" /> Informasi
                            Diskon
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div class="space-y-2">
                            <Label
                                >Judul Diskon
                                <span class="text-destructive">*</span></Label
                            >
                            <Input
                                v-model="form.title"
                                placeholder="cth. Flash Sale Akhir Bulan"
                            />
                            <p
                                v-if="form.errors.title"
                                class="text-xs text-destructive"
                            >
                                {{ form.errors.title }}
                            </p>
                        </div>
                        <div class="space-y-2">
                            <Label>Deskripsi</Label>
                            <Textarea
                                v-model="form.description"
                                placeholder="Keterangan tambahan tentang diskon ini..."
                                rows="3"
                            />
                        </div>
                        <Separator />
                        <div class="grid grid-cols-2 gap-4">
                            <div class="space-y-2">
                                <Label class="flex items-center gap-1.5">
                                    <Calendar
                                        class="h-3.5 w-3.5 text-primary"
                                    />
                                    Tanggal Mulai
                                    <span class="text-destructive">*</span>
                                </Label>
                                <DatePicker v-model="form.start_date" />
                                <p
                                    v-if="form.errors.start_date"
                                    class="text-xs text-destructive"
                                >
                                    {{ form.errors.start_date }}
                                </p>
                            </div>
                            <div class="space-y-2">
                                <Label class="flex items-center gap-1.5">
                                    <Calendar
                                        class="h-3.5 w-3.5 text-primary"
                                    />
                                    Tanggal Berakhir
                                    <span class="text-destructive">*</span>
                                </Label>
                                <DatePicker
                                    v-model="form.end_date"
                                    :min-value="form.start_date"
                                />
                                <p
                                    v-if="form.errors.end_date"
                                    class="text-xs text-destructive"
                                >
                                    {{ form.errors.end_date }}
                                </p>
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <!-- Status -->
                <Card data-tour="discount-form-status">
                    <CardHeader>
                        <CardTitle class="text-base"
                            >Status & Ringkasan</CardTitle
                        >
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div
                            class="flex items-center justify-between rounded-lg border bg-muted/20 p-3"
                        >
                            <div>
                                <Label class="text-sm font-medium"
                                    >Status Diskon</Label
                                >
                                <p class="text-xs text-muted-foreground">
                                    Aktifkan agar diskon berlaku.
                                </p>
                            </div>
                            <Switch
                                :checked="form.is_active"
                                @update:checked="
                                    (v: boolean) => (form.is_active = v)
                                "
                            />
                        </div>
                        <div class="space-y-2 text-sm">
                            <div
                                class="flex justify-between text-muted-foreground"
                            >
                                <span>Produk dipilih</span>
                                <Badge variant="outline">{{
                                    form.items.length
                                }}</Badge>
                            </div>
                            <div
                                v-if="form.start_date && form.end_date"
                                class="flex justify-between text-muted-foreground"
                            >
                                <span>Durasi</span>
                                <span class="font-medium text-foreground">
                                    {{
                                        Math.ceil(
                                            (new Date(form.end_date).getTime() -
                                                new Date(
                                                    form.start_date,
                                                ).getTime()) /
                                                86400000,
                                        ) + 1
                                    }}
                                    hari
                                </span>
                            </div>
                        </div>
                        <p
                            v-if="form.errors.items"
                            class="text-xs text-destructive"
                        >
                            {{ form.errors.items }}
                        </p>
                    </CardContent>
                </Card>
            </div>

            <!-- ── Row 2: Produk & Setting Diskon ── -->
            <Card data-tour="discount-form-products">
                <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-4">
                    <div>
                        <CardTitle class="flex items-center gap-2 text-base">
                            <Package class="h-4 w-4 text-primary" /> Daftar Produk Diskon
                        </CardTitle>
                        <p class="text-xs text-muted-foreground mt-0.5">
                            Kelola produk yang termasuk dalam promo ini serta nilai diskonnya masing-masing.
                        </p>
                    </div>

                    <div class="flex items-center gap-2">
                        <Button
                            type="button"
                            variant="default"
                            class="gap-2 shadow-xs"
                            @click="isPickerOpen = true"
                        >
                            <Plus class="h-4 w-4" />
                            Pilih Produk
                            <Badge
                                v-if="form.items.length > 0"
                                variant="secondary"
                                class="ml-1 bg-primary-foreground/20 text-primary-foreground hover:bg-primary-foreground/30"
                            >
                                {{ form.items.length }}
                            </Badge>
                        </Button>
                    </div>
                </CardHeader>

                <CardContent class="space-y-4">
                    <!-- ── Table Toolbar (Search in list, Category & Brand Filters, and actions) ── -->
                    <div
                        v-if="form.items.length > 0"
                        class="flex flex-col gap-3 rounded-lg border bg-muted/20 p-3"
                    >
                        <div class="flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-3">
                            <!-- Search & Filter Controls -->
                            <div class="flex flex-1 flex-wrap items-center gap-2.5">
                                <!-- Search in selected list -->
                                <div class="relative min-w-[200px] max-w-xs flex-1">
                                    <Search
                                        class="absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground pointer-events-none"
                                    />
                                    <Input
                                        v-model="listSearch"
                                        placeholder="Cari produk terpilih..."
                                        class="pl-9 pr-8 bg-background h-9 text-xs sm:text-sm"
                                    />
                                    <button
                                        v-if="listSearch"
                                        type="button"
                                        class="absolute top-1/2 right-2.5 -translate-y-1/2 text-muted-foreground hover:text-foreground"
                                        @click="listSearch = ''"
                                    >
                                        <X class="h-3.5 w-3.5" />
                                    </button>
                                </div>

                                <!-- Filter Kategori -->
                                <SearchSelectDropdown
                                    v-if="listCategoryOptions.length > 0"
                                    v-model="listCategory"
                                    :options="listCategoryOptions"
                                    label-prefix="Kategori"
                                    placeholder="Semua"
                                    search-placeholder="Cari kategori..."
                                />

                                <!-- Filter Brand -->
                                <SearchSelectDropdown
                                    v-if="listBrandOptions.length > 0"
                                    v-model="listBrand"
                                    :options="listBrandOptions"
                                    label-prefix="Brand"
                                    placeholder="Semua"
                                    search-placeholder="Cari brand..."
                                />

                                <!-- Reset Filter Button -->
                                <Button
                                    v-if="listSearch || listCategory || listBrand"
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    class="h-9 text-xs text-muted-foreground hover:text-foreground gap-1 px-2.5"
                                    @click="resetListFilters"
                                    title="Reset filter"
                                >
                                    <RotateCcw class="h-3.5 w-3.5" />
                                    Reset Filter
                                </Button>
                            </div>

                            <!-- Count summary & Quick Actions -->
                            <div class="flex items-center justify-between lg:justify-end gap-3 text-xs text-muted-foreground shrink-0">
                                <span>
                                    Menampilkan
                                    <strong class="text-foreground">{{ displayedItems.length }}</strong>
                                    dari
                                    <strong class="text-foreground">{{ form.items.length }}</strong>
                                    produk
                                </span>

                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    class="h-8 text-xs text-destructive hover:bg-destructive/10 hover:text-destructive gap-1.5"
                                    @click="clearAllItems"
                                >
                                    <Trash2 class="h-3.5 w-3.5" />
                                    Hapus Semua
                                </Button>
                            </div>
                        </div>
                    </div>

                    <!-- ── Table of Selected Items (Wide Columns with Horizontal Scroll) ── -->
                    <div
                        v-if="form.items.length > 0"
                        class="overflow-hidden rounded-xl border bg-background"
                        data-tour="discount-form-sku-table"
                    >
                        <div class="overflow-x-auto">
                            <Table class="min-w-[1150px]">
                                <TableHeader>
                                    <TableRow class="bg-muted/40 hover:bg-muted/40">
                                        <TableHead class="min-w-[320px]">Produk & Keterangan</TableHead>
                                        <TableHead class="w-36 text-right">Harga Asli</TableHead>
                                        <TableHead class="w-44 text-center">Tipe Diskon</TableHead>
                                        <TableHead class="w-52 text-center">Potongan</TableHead>
                                        <TableHead class="w-56 text-center">Harga Akhir (Rp)</TableHead>
                                        <TableHead class="w-36 text-right">Estimasi Harga</TableHead>
                                        <TableHead class="w-28 text-center">Maks. Qty</TableHead>
                                        <TableHead class="w-14 text-center"></TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    <TableRow
                                        v-for="({ item, originalIndex }) in displayedItems"
                                        :key="item.product_sku_id"
                                        class="hover:bg-muted/20 transition-colors"
                                    >
                                        <!-- Produk & Keterangan (Wrap name & metadata tags) -->
                                        <TableCell class="py-3.5">
                                            <div class="flex items-start gap-3">
                                                <img
                                                    :src="item.product_image"
                                                    :alt="item.product_name"
                                                    class="h-11 w-11 shrink-0 rounded-lg border bg-muted object-cover shadow-2xs mt-0.5"
                                                    @error="
                                                        (
                                                             $event.target as HTMLImageElement
                                                        ).src = '/images/default.jpg'
                                                    "
                                                />
                                                <div class="min-w-0 max-w-[340px]">
                                                    <p
                                                        class="text-sm font-semibold text-foreground leading-snug break-words whitespace-normal"
                                                        :title="item.product_name"
                                                    >
                                                        {{ item.product_name }}
                                                    </p>
                                                    <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                                        <!-- Brand -->
                                                        <span
                                                            v-if="item.brand_name"
                                                            class="inline-flex items-center rounded-md bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 px-2 py-0.5 text-[11px] font-semibold border border-slate-200 dark:border-slate-700"
                                                        >
                                                            {{ item.brand_name }}
                                                        </span>
                                                        <!-- Varian -->
                                                        <span
                                                            v-if="item.variant"
                                                            class="inline-flex items-center rounded-md bg-muted px-2 py-0.5 text-[11px] font-medium text-foreground border border-border/50"
                                                        >
                                                            {{ item.variant }}
                                                        </span>
                                                        <!-- Kategori -->
                                                        <span
                                                            v-if="item.category_name"
                                                            class="inline-flex items-center rounded-md bg-primary/10 px-2 py-0.5 text-[11px] font-medium text-primary border border-primary/20"
                                                        >
                                                            {{ item.category_name }}
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>
                                        </TableCell>

                                        <!-- Harga asli (per SKU) -->
                                        <TableCell
                                            class="text-right text-sm font-semibold text-muted-foreground py-3.5 whitespace-nowrap"
                                        >
                                            {{ fmt(item.price) }}
                                        </TableCell>

                                        <!-- Tipe Diskon Switcher -->
                                        <TableCell class="text-center py-3.5">
                                            <div
                                                class="inline-flex w-full overflow-hidden rounded-lg border bg-muted/40 p-0.5 text-xs font-semibold"
                                            >
                                                <button
                                                    type="button"
                                                    @click="
                                                        onTypeChange(
                                                            originalIndex,
                                                            'percentage',
                                                        )
                                                    "
                                                    :class="[
                                                        'flex flex-1 items-center justify-center gap-1.5 py-1.5 px-2 rounded-md transition-all',
                                                        item.type === 'percentage'
                                                            ? 'bg-primary text-primary-foreground shadow-xs'
                                                            : 'text-muted-foreground hover:text-foreground',
                                                    ]"
                                                >
                                                    <Percent class="h-3.5 w-3.5" /> %
                                                </button>
                                                <button
                                                    type="button"
                                                    @click="
                                                        onTypeChange(
                                                            originalIndex,
                                                            'fixed',
                                                        )
                                                    "
                                                    :class="[
                                                        'flex flex-1 items-center justify-center gap-1.5 py-1.5 px-2 rounded-md transition-all',
                                                        item.type === 'fixed'
                                                            ? 'bg-primary text-primary-foreground shadow-xs'
                                                            : 'text-muted-foreground hover:text-foreground',
                                                    ]"
                                                >
                                                    <DollarSign class="h-3.5 w-3.5" /> Rp
                                                </button>
                                            </div>
                                        </TableCell>

                                        <!-- Nilai (Potongan) — Lebar & Jelas -->
                                        <TableCell class="py-3.5">
                                            <div
                                                v-if="item.type === 'percentage'"
                                                class="relative"
                                            >
                                                <Input
                                                    type="number"
                                                    v-model="form.items[originalIndex].value"
                                                    class="h-9 pr-8 text-right font-bold text-primary text-sm shadow-2xs"
                                                    placeholder="0"
                                                    step="0.01"
                                                    min="0"
                                                    max="100"
                                                    @input="
                                                        syncNominalFromValue(originalIndex)
                                                    "
                                                />
                                                <div
                                                    class="absolute top-1/2 right-3 -translate-y-1/2 text-xs font-bold text-primary pointer-events-none"
                                                >
                                                    %
                                                </div>
                                            </div>
                                            <InputCurrency
                                                v-else
                                                v-model="form.items[originalIndex].value"
                                                class="h-9 font-bold text-primary text-sm shadow-2xs"
                                                placeholder="0"
                                                @update:model-value="
                                                    syncNominalFromValue(originalIndex)
                                                "
                                            />
                                        </TableCell>

                                        <!-- Nominal (Harga Akhir) — Lebar & Jelas -->
                                        <TableCell class="py-3.5">
                                            <InputCurrency
                                                v-model="form.items[originalIndex].nominal"
                                                class="h-9 text-sm font-semibold shadow-2xs"
                                                placeholder="0"
                                                @update:model-value="
                                                    syncValueFromNominal(originalIndex)
                                                "
                                            />
                                        </TableCell>

                                        <!-- Harga setelah diskon (Preview) -->
                                        <TableCell class="text-right py-3.5 whitespace-nowrap">
                                            <div v-if="hasValue(item)">
                                                <div
                                                    class="text-xs text-muted-foreground line-through"
                                                >
                                                    {{ fmt(item.price) }}
                                                </div>
                                                <div
                                                    class="text-sm font-bold text-primary"
                                                >
                                                    {{ fmt(discountedPrice(item)) }}
                                                </div>
                                            </div>
                                            <span
                                                v-else
                                                class="text-xs text-muted-foreground font-medium"
                                                >—</span
                                            >
                                        </TableCell>

                                        <!-- Maks. Qty -->
                                        <TableCell class="text-center py-3.5">
                                            <Input
                                                type="number"
                                                v-model.number="
                                                    form.items[originalIndex].max_qty
                                                "
                                                class="h-9 w-full text-center text-sm font-medium shadow-2xs"
                                                placeholder="∞"
                                                min="1"
                                            />
                                        </TableCell>

                                        <!-- Hapus -->
                                        <TableCell class="text-center py-3.5">
                                            <button
                                                type="button"
                                                class="rounded-lg p-2 text-muted-foreground transition-colors hover:bg-destructive/10 hover:text-destructive"
                                                @click="
                                                    removeItem(item.product_sku_id)
                                                "
                                                title="Hapus dari daftar promo"
                                            >
                                                <Trash2 class="h-4 w-4" />
                                            </button>
                                        </TableCell>
                                    </TableRow>

                                    <!-- Empty search / filter in list -->
                                    <TableRow v-if="displayedItems.length === 0">
                                        <TableCell colspan="8" class="h-32 text-center">
                                            <div class="flex flex-col items-center justify-center gap-1.5 text-muted-foreground">
                                                <Search class="h-5 w-5 opacity-40" />
                                                <p class="text-sm font-medium">
                                                    Tidak ditemukan produk yang cocok dengan filter aktif
                                                </p>
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="sm"
                                                    class="h-7 text-xs text-primary gap-1"
                                                    @click="resetListFilters"
                                                >
                                                    <RotateCcw class="h-3 w-3" />
                                                    Reset Filter
                                                </Button>
                                            </div>
                                        </TableCell>
                                    </TableRow>
                                </TableBody>
                            </Table>
                        </div>
                    </div>

                    <!-- Empty state (No products selected yet) -->
                    <div
                        v-else
                        class="flex flex-col items-center justify-center rounded-xl border-2 border-dashed py-12 px-4 text-center bg-muted/5"
                    >
                        <div class="h-12 w-12 rounded-full bg-primary/10 flex items-center justify-center mb-3">
                            <Package class="h-6 w-6 text-primary" />
                        </div>
                        <p class="text-base font-semibold text-foreground">
                            Belum Ada Produk Dipilih
                        </p>
                        <p class="mt-1 text-xs text-muted-foreground max-w-sm">
                            Gunakan tombol di bawah untuk membuka modal pemilihan produk, mencari berdasarkan kategori/brand, dan mengatur diskon massal.
                        </p>
                        <Button
                            type="button"
                            class="mt-4 gap-2"
                            @click="isPickerOpen = true"
                        >
                            <Plus class="h-4 w-4" />
                            Pilih Produk Sekarang
                        </Button>
                    </div>
                </CardContent>
            </Card>

            <!-- Submit bottom -->
            <div class="flex justify-end gap-3">
                <Link :href="route('discounts.index')">
                    <Button type="button" variant="outline">Batal</Button>
                </Link>
                <Button
                    type="submit"
                    :disabled="form.processing"
                    class="gap-2 px-8"
                >
                    <Save class="h-4 w-4" />
                    {{ isEdit ? 'Perbarui Diskon' : 'Simpan Diskon' }}
                </Button>
            </div>
        </form>

        <!-- ── Modal Pemilihan Produk ── -->
        <DiscountProductPickerModal
            :open="isPickerOpen"
            :options="props.skus"
            :excluded-ids="excludedSkuIds"
            @close="isPickerOpen = false"
            @apply="handleApplyProducts"
        />
    </AppLayout>
</template>
