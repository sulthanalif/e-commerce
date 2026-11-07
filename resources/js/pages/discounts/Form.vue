<script setup lang="ts">
import { discountedPrice as discountedPriceOf } from '@/lib/discount';
import ConfirmDialog from '@/components/AlertDialog.vue';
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
    Check,
    ChevronLeft,
    ChevronRight,
    ChevronsLeft,
    ChevronsRight,
    DollarSign,
    Package,
    Percent,
    Plus,
    RotateCcw,
    Save,
    Search,
    SlidersHorizontal,
    Tag,
    Trash2,
    X,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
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
    is_priority: boolean;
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
    return discountedPriceOf(item.type, Number(item.value) || 0, item.price);
};

// ─── Form ─────────────────────────────────────────────────────────
const form = useForm({
    title: props.discount?.title ?? '',
    description: props.discount?.description ?? '',
    start_date: props.discount?.start_date ?? '',
    end_date: props.discount?.end_date ?? '',
    is_active: props.discount?.is_active ?? true,
    is_priority: props.discount?.is_priority ?? false,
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

    form.items[idx].nominal = discountedPriceOf(item.type, v, item.price);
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

        nominal = discountedPriceOf(
            type,
            type === 'percentage' ? Math.min(100, Math.max(0, val)) : val,
            price,
        );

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
    selectedTableSkuIds.value = selectedTableSkuIds.value.filter(
        (id) => id !== skuId,
    );
};

// ─── Delete Confirmation Modal ─────────────────────────────────────
const confirmModal = ref({
    open: false,
    title: '',
    description: '',
    confirmText: 'Ya, Hapus',
    onConfirm: () => {},
});

const handleConfirmModal = () => {
    confirmModal.value.onConfirm();
    confirmModal.value.open = false;
};

const clearAllItems = () => {
    if (form.items.length === 0) return;
    confirmModal.value = {
        open: true,
        title: 'Hapus Semua Produk?',
        description:
            'Apakah Anda yakin ingin menghapus semua produk dari daftar diskon ini?',
        confirmText: 'Ya, Hapus Semua',
        onConfirm: () => {
            form.items = [];
            selectedTableSkuIds.value = [];
            listSearch.value = '';
            listCategory.value = '';
            listBrand.value = '';
            toast.success('Semua produk berhasil dihapus dari daftar.');
        },
    };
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

// ─── Pagination in List Form ───────────────────────────────────────
const currentPage = ref(1);
const perPage = ref<number>(25);

const totalPages = computed(() => {
    return Math.max(1, Math.ceil(displayedItems.value.length / perPage.value));
});

const paginatedItems = computed(() => {
    const size = perPage.value;
    const start = (currentPage.value - 1) * size;
    return displayedItems.value.slice(start, start + size);
});

const pageStart = computed(() => {
    if (displayedItems.value.length === 0) return 0;
    return (currentPage.value - 1) * perPage.value + 1;
});

const pageEnd = computed(() => {
    if (displayedItems.value.length === 0) return 0;
    return Math.min(
        currentPage.value * perPage.value,
        displayedItems.value.length,
    );
});

const pageNumbers = computed(() => {
    const total = totalPages.value;
    const current = currentPage.value;
    const delta = 2;
    const range: (number | string)[] = [];

    for (let i = 1; i <= total; i++) {
        if (
            i === 1 ||
            i === total ||
            (i >= current - delta && i <= current + delta)
        ) {
            range.push(i);
        } else if (range[range.length - 1] !== '...') {
            range.push('...');
        }
    }

    return range;
});

const goToPage = (page: number | string) => {
    if (typeof page === 'number' && page >= 1 && page <= totalPages.value) {
        currentPage.value = page;
    }
};

const nextPage = () => {
    if (currentPage.value < totalPages.value) {
        currentPage.value++;
    }
};

const prevPage = () => {
    if (currentPage.value > 1) {
        currentPage.value--;
    }
};

// Reset page when filters change
watch([listSearch, listCategory, listBrand, perPage], () => {
    currentPage.value = 1;
});

watch(totalPages, (max) => {
    if (currentPage.value > max) {
        currentPage.value = max;
    }
});

// ─── Table Checkbox Selection State ────────────────────────────────
const selectedTableSkuIds = ref<string[]>([]);
const selectedTableSet = computed(() => new Set(selectedTableSkuIds.value));

const isTableSkuSelected = (skuId: string) =>
    selectedTableSet.value.has(skuId);

const toggleTableSkuSelection = (skuId: string) => {
    const set = new Set(selectedTableSkuIds.value);
    if (set.has(skuId)) {
        set.delete(skuId);
    } else {
        set.add(skuId);
    }
    selectedTableSkuIds.value = Array.from(set);
};

const isAllPageSelected = computed(() => {
    if (paginatedItems.value.length === 0) return false;
    return paginatedItems.value.every(({ item }) =>
        selectedTableSet.value.has(item.product_sku_id),
    );
});

const isSomePageSelected = computed(() => {
    if (isAllPageSelected.value) return false;
    return paginatedItems.value.some(({ item }) =>
        selectedTableSet.value.has(item.product_sku_id),
    );
});

const toggleSelectAllPage = () => {
    const set = new Set(selectedTableSkuIds.value);
    if (isAllPageSelected.value) {
        // Deselect all on current page
        for (const { item } of paginatedItems.value) {
            set.delete(item.product_sku_id);
        }
    } else {
        // Select all on current page
        for (const { item } of paginatedItems.value) {
            set.add(item.product_sku_id);
        }
    }
    selectedTableSkuIds.value = Array.from(set);
};

const selectAllFilteredTable = () => {
    const set = new Set(selectedTableSkuIds.value);
    for (const { item } of displayedItems.value) {
        set.add(item.product_sku_id);
    }
    selectedTableSkuIds.value = Array.from(set);
    toast.success(`${displayedItems.value.length} produk hasil filter dicentang.`);
};

const clearTableSelection = () => {
    selectedTableSkuIds.value = [];
};

const deleteSelectedTableItems = () => {
    if (selectedTableSkuIds.value.length === 0) return;
    const count = selectedTableSkuIds.value.length;
    confirmModal.value = {
        open: true,
        title: 'Hapus Produk Terpilih?',
        description: `Apakah Anda yakin ingin menghapus ${count} produk terpilih dari daftar diskon?`,
        confirmText: 'Ya, Hapus',
        onConfirm: () => {
            const removeSet = new Set(selectedTableSkuIds.value);
            form.items = form.items.filter(
                (i) => !removeSet.has(i.product_sku_id),
            );
            selectedTableSkuIds.value = [];
            toast.success(`${count} produk terpilih berhasil dihapus dari daftar.`);
        },
    };
};

// ─── Bulk Edit (Atur Diskon Massal) ────────────────────────────────
const showBulkEdit = ref(false);
const bulkType = ref<'percentage' | 'fixed'>('percentage');
const bulkValue = ref<number | ''>(10);
const bulkMaxQty = ref<number | ''>('');
const bulkTarget = ref<'selected' | 'page' | 'filtered' | 'all'>('selected');

// Auto switch bulkTarget when selections change
watch(selectedTableSkuIds, (selected) => {
    if (selected.length > 0) {
        bulkTarget.value = 'selected';
    } else if (bulkTarget.value === 'selected') {
        bulkTarget.value = 'all';
    }
});

const applyBulkSettings = () => {
    let targets: { item: DiscountItem; originalIndex: number }[] = [];

    if (bulkTarget.value === 'selected') {
        if (selectedTableSkuIds.value.length === 0) {
            toast.error('Belum ada produk yang dicentang. Centang produk terlebih dahulu.');
            return;
        }
        const set = selectedTableSet.value;
        targets = form.items
            .map((item, originalIndex) => ({ item, originalIndex }))
            .filter(({ item }) => set.has(item.product_sku_id));
    } else if (bulkTarget.value === 'page') {
        targets = paginatedItems.value;
    } else if (bulkTarget.value === 'filtered') {
        targets = displayedItems.value;
    } else {
        targets = form.items.map((item, originalIndex) => ({
            item,
            originalIndex,
        }));
    }

    if (targets.length === 0) {
        toast.error('Tidak ada produk yang dipilih untuk diterapkan.');
        return;
    }

    const type = bulkType.value;
    const val = Number(bulkValue.value) || 0;
    const maxQty =
        bulkMaxQty.value !== '' && bulkMaxQty.value !== null
            ? Number(bulkMaxQty.value)
            : null;

    for (const { originalIndex } of targets) {
        const item = form.items[originalIndex];
        item.type = type;
        item.value = val;
        item.max_qty = maxQty;

        item.nominal = discountedPriceOf(
            type,
            type === 'percentage' ? Math.min(100, Math.max(0, val)) : val,
            item.price,
        );
    }

    toast.success(
        `Diskon berhasil disetel untuk ${targets.length} produk.`,
    );
};

// ─── Price preview ────────────────────────────────────────────────
const discountedPrice = (item: DiscountItem): number => {
    return discountedPriceOf(item.type, Number(item.value) || 0, item.price);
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

    form.transform((data) => ({
        ...data,
        items: data.items.map((i) => ({
            product_sku_id: i.product_sku_id,
            type: i.type,
            value: Number(i.value),
            max_qty: i.max_qty ? Number(i.max_qty) : null,
        })),
    }));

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
                                <Label
                                    for="is_active"
                                    class="cursor-pointer text-sm font-medium"
                                    >Status Diskon</Label
                                >
                                <p class="text-xs text-muted-foreground">
                                    Aktifkan agar diskon berlaku.
                                </p>
                            </div>
                            <div class="relative inline-flex h-5 w-9 shrink-0 items-center">
                                <input
                                    id="is_active"
                                    type="checkbox"
                                    v-model="form.is_active"
                                    class="peer h-5 w-9 cursor-pointer appearance-none rounded-full bg-slate-200 transition-colors checked:bg-primary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                                />
                                <span
                                    class="pointer-events-none absolute left-0.5 h-4 w-4 rounded-full bg-white shadow-sm transition-transform peer-checked:translate-x-4"
                                ></span>
                            </div>
                        </div>
                        <div
                            class="flex items-center justify-between gap-3 rounded-lg border bg-muted/20 p-3"
                        >
                            <div>
                                <Label
                                    for="is_priority"
                                    class="cursor-pointer text-sm font-medium"
                                    >Prioritaskan Diskon</Label
                                >
                                <p class="text-xs text-muted-foreground">
                                    Kalau produk ada di beberapa diskon, diskon ini yang dipakai. Sesama prioritas, harga termurah yang menang.
                                </p>
                            </div>
                            <div class="relative inline-flex h-5 w-9 shrink-0 items-center">
                                <input
                                    id="is_priority"
                                    type="checkbox"
                                    v-model="form.is_priority"
                                    class="peer h-5 w-9 cursor-pointer appearance-none rounded-full bg-slate-200 transition-colors checked:bg-primary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                                />
                                <span
                                    class="pointer-events-none absolute left-0.5 h-4 w-4 rounded-full bg-white shadow-sm transition-transform peer-checked:translate-x-4"
                                ></span>
                            </div>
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
                            v-if="form.items.length > 0"
                            type="button"
                            variant="outline"
                            size="sm"
                            class="h-9 gap-1.5 text-xs font-medium shadow-2xs"
                            @click="showBulkEdit = !showBulkEdit"
                        >
                            <SlidersHorizontal class="h-3.5 w-3.5 text-primary" />
                            {{ showBulkEdit ? 'Tutup Atur Massal' : 'Atur Diskon Massal' }}
                        </Button>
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
                    <!-- ── Bulk Setting Form Panel ── -->
                    <div
                        v-if="form.items.length > 0 && showBulkEdit"
                        class="rounded-xl border bg-card p-4 shadow-2xs space-y-4 animate-in fade-in"
                    >
                        <div class="flex items-center justify-between border-b pb-3">
                            <div class="flex items-center gap-2.5">
                                <div class="h-8 w-8 rounded-lg bg-primary/10 flex items-center justify-center text-primary">
                                    <SlidersHorizontal class="h-4 w-4" />
                                </div>
                                <div>
                                    <h3 class="text-sm font-semibold text-foreground">
                                        Pengaturan Diskon Massal
                                    </h3>
                                    <p class="text-xs text-muted-foreground">
                                        Terapkan tipe diskon, potongan harga, dan batas kuota sekaligus untuk produk.
                                    </p>
                                </div>
                            </div>
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                class="h-8 w-8 p-0 text-muted-foreground hover:text-foreground"
                                @click="showBulkEdit = false"
                                title="Tutup"
                            >
                                <X class="h-4 w-4" />
                            </Button>
                        </div>

                        <!-- Form Grid -->
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4 items-end">
                            <!-- Target Scope -->
                            <div class="space-y-1.5">
                                <Label class="text-xs font-medium">Terapkan Ke</Label>
                                <select
                                    v-model="bulkTarget"
                                    class="h-9 w-full rounded-md border border-input bg-background px-3 text-xs text-foreground focus:outline-none focus:ring-1 focus:ring-primary shadow-2xs"
                                >
                                    <option
                                        v-if="selectedTableSkuIds.length > 0"
                                        value="selected"
                                    >
                                        Item Dicentang ({{ selectedTableSkuIds.length }} produk)
                                    </option>
                                    <option value="page">
                                        Halaman Ini ({{ paginatedItems.length }} produk)
                                    </option>
                                    <option
                                        v-if="displayedItems.length !== form.items.length"
                                        value="filtered"
                                    >
                                        Hasil Filter ({{ displayedItems.length }} produk)
                                    </option>
                                    <option value="all">
                                        Semua Produk ({{ form.items.length }} produk)
                                    </option>
                                </select>
                            </div>

                            <!-- Tipe Diskon -->
                            <div class="space-y-1.5">
                                <Label class="text-xs font-medium">Tipe Diskon</Label>
                                <div class="grid grid-cols-2 gap-1 rounded-md border bg-muted/40 p-1 text-xs font-semibold h-9">
                                    <button
                                        type="button"
                                        class="flex items-center justify-center gap-1.5 rounded transition-all"
                                        :class="bulkType === 'percentage' ? 'bg-primary text-primary-foreground shadow-2xs' : 'text-muted-foreground hover:text-foreground'"
                                        @click="bulkType = 'percentage'"
                                    >
                                        <Percent class="h-3.5 w-3.5" /> Persen (%)
                                    </button>
                                    <button
                                        type="button"
                                        class="flex items-center justify-center gap-1.5 rounded transition-all"
                                        :class="bulkType === 'fixed' ? 'bg-primary text-primary-foreground shadow-2xs' : 'text-muted-foreground hover:text-foreground'"
                                        @click="bulkType = 'fixed'"
                                    >
                                        <DollarSign class="h-3.5 w-3.5" /> Nominal (Rp)
                                    </button>
                                </div>
                            </div>

                            <!-- Nilai Diskon -->
                            <div class="space-y-1.5">
                                <Label class="text-xs font-medium">
                                    {{ bulkType === 'percentage' ? 'Potongan Persen (%)' : 'Potongan Nominal (Rp)' }}
                                </Label>
                                <div v-if="bulkType === 'percentage'" class="relative">
                                    <Input
                                        type="number"
                                        v-model="bulkValue"
                                        class="h-9 pr-8 text-right font-semibold text-xs shadow-2xs"
                                        placeholder="10"
                                        step="0.01"
                                        min="0"
                                        max="100"
                                    />
                                    <span class="absolute top-1/2 right-3 -translate-y-1/2 text-xs font-semibold text-muted-foreground pointer-events-none">%</span>
                                </div>
                                <InputCurrency
                                    v-else
                                    v-model="bulkValue"
                                    class="h-9 font-semibold text-xs shadow-2xs"
                                    placeholder="0"
                                />
                            </div>

                            <!-- Maks Qty -->
                            <div class="space-y-1.5">
                                <Label class="text-xs font-medium">Maks. Qty</Label>
                                <Input
                                    type="number"
                                    v-model.number="bulkMaxQty"
                                    class="h-9 text-xs shadow-2xs"
                                    placeholder="Tanpa batas"
                                    min="1"
                                />
                            </div>
                        </div>

                        <!-- Action footer -->
                        <div class="flex items-center justify-end gap-2 pt-2 border-t">
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                class="h-8 text-xs"
                                @click="showBulkEdit = false"
                            >
                                Batal
                            </Button>
                            <Button
                                type="button"
                                size="sm"
                                class="h-8 gap-1.5 text-xs font-semibold px-4 shadow-2xs"
                                @click="applyBulkSettings"
                            >
                                <Check class="h-3.5 w-3.5" />
                                Terapkan Perubahan
                            </Button>
                        </div>
                    </div>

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

                    <!-- ── Selected Items Banner & Bulk Action Bar ── -->
                    <div
                        v-if="selectedTableSkuIds.length > 0"
                        class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-primary/30 bg-primary/5 px-3.5 py-2.5 text-xs animate-in fade-in"
                    >
                        <div class="flex items-center gap-2">
                            <Badge
                                variant="default"
                                class="bg-primary text-primary-foreground font-semibold px-2 py-0.5"
                            >
                                {{ selectedTableSkuIds.length }} Dipilih
                            </Badge>
                            <span class="font-medium text-foreground">
                                produk dicentang
                            </span>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                class="h-7 text-xs gap-1 bg-background shadow-2xs"
                                @click="selectAllFilteredTable"
                            >
                                Centang Semua Hasil Filter ({{ displayedItems.length }})
                            </Button>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                class="h-7 text-xs gap-1 bg-background text-primary shadow-2xs font-semibold"
                                @click="showBulkEdit = true"
                            >
                                <SlidersHorizontal class="h-3.5 w-3.5" />
                                Atur Diskon Terpilih
                            </Button>
                            <Button
                                type="button"
                                variant="destructive"
                                size="sm"
                                class="h-7 text-xs gap-1 shadow-2xs"
                                @click="deleteSelectedTableItems"
                            >
                                <Trash2 class="h-3.5 w-3.5" />
                                Hapus ({{ selectedTableSkuIds.length }})
                            </Button>
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                class="h-7 text-xs text-muted-foreground hover:text-foreground"
                                @click="clearTableSelection"
                            >
                                Batal Pilih
                            </Button>
                        </div>
                    </div>

                    <!-- ── Table of Selected Items (Wide Columns with Horizontal Scroll & Pagination) ── -->
                    <div
                        v-if="form.items.length > 0"
                        class="space-y-3"
                        data-tour="discount-form-sku-table"
                    >
                        <div class="overflow-hidden rounded-xl border bg-background">
                            <div class="overflow-x-auto">
                                <Table class="min-w-[1150px]">
                                    <TableHeader>
                                        <TableRow class="bg-muted/40 hover:bg-muted/40">
                                            <!-- Master Checkbox -->
                                            <TableHead class="w-12 text-center">
                                                <input
                                                    type="checkbox"
                                                    :checked="isAllPageSelected"
                                                    :indeterminate.prop="isSomePageSelected"
                                                    @change="toggleSelectAllPage"
                                                    class="h-4 w-4 rounded border-input text-primary accent-primary cursor-pointer align-middle"
                                                    title="Pilih semua di halaman ini"
                                                />
                                            </TableHead>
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
                                            v-for="({ item, originalIndex }) in paginatedItems"
                                            :key="item.product_sku_id"
                                            :class="[
                                                'transition-colors',
                                                isTableSkuSelected(item.product_sku_id)
                                                    ? 'bg-primary/5 hover:bg-primary/10'
                                                    : 'hover:bg-muted/20',
                                            ]"
                                        >
                                            <!-- Checkbox per item -->
                                            <TableCell class="w-12 text-center py-3.5">
                                                <input
                                                    type="checkbox"
                                                    :checked="isTableSkuSelected(item.product_sku_id)"
                                                    @change="toggleTableSkuSelection(item.product_sku_id)"
                                                    class="h-4 w-4 rounded border-input text-primary accent-primary cursor-pointer align-middle"
                                                />
                                            </TableCell>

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
                                                    placeholder="Tanpa batas"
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
                                            <TableCell colspan="9" class="h-32 text-center">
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

                        <!-- Pagination Footer -->
                        <div
                            v-if="displayedItems.length > 0"
                            class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-2 px-1 text-xs text-muted-foreground"
                        >
                            <div class="flex flex-wrap items-center gap-2">
                                <span>
                                    Menampilkan
                                    <strong class="text-foreground">{{ pageStart }}</strong>
                                    -
                                    <strong class="text-foreground">{{ pageEnd }}</strong>
                                    dari
                                    <strong class="text-foreground">{{ displayedItems.length }}</strong>
                                    produk
                                </span>
                                <span class="text-muted-foreground/40">|</span>
                                <div class="flex items-center gap-1.5">
                                    <span>Tampilkan:</span>
                                    <select
                                        v-model="perPage"
                                        class="h-7 rounded-md border border-input bg-background px-2 py-0.5 text-xs text-foreground focus:outline-none focus:ring-1 focus:ring-primary"
                                    >
                                        <option :value="10">10 / hal</option>
                                        <option :value="25">25 / hal</option>
                                        <option :value="50">50 / hal</option>
                                        <option :value="100">100 / hal</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Page navigation buttons -->
                            <div
                                v-if="totalPages > 1"
                                class="flex items-center gap-1"
                            >
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="icon"
                                    class="h-8 w-8 shadow-2xs"
                                    :disabled="currentPage === 1"
                                    @click="goToPage(1)"
                                    title="Halaman Pertama"
                                >
                                    <ChevronsLeft class="h-4 w-4" />
                                </Button>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="icon"
                                    class="h-8 w-8 shadow-2xs"
                                    :disabled="currentPage === 1"
                                    @click="prevPage"
                                    title="Halaman Sebelumnya"
                                >
                                    <ChevronLeft class="h-4 w-4" />
                                </Button>

                                <div class="flex items-center gap-1">
                                    <template v-for="(p, idx) in pageNumbers" :key="idx">
                                        <span
                                            v-if="p === '...'"
                                            class="px-1 text-muted-foreground"
                                        >
                                            ...
                                        </span>
                                        <Button
                                            v-else
                                            type="button"
                                            :variant="p === currentPage ? 'default' : 'outline'"
                                            size="icon"
                                            class="h-8 w-8 text-xs font-semibold shadow-2xs"
                                            @click="goToPage(p)"
                                        >
                                            {{ p }}
                                        </Button>
                                    </template>
                                </div>

                                <Button
                                    type="button"
                                    variant="outline"
                                    size="icon"
                                    class="h-8 w-8 shadow-2xs"
                                    :disabled="currentPage === totalPages"
                                    @click="nextPage"
                                    title="Halaman Selanjutnya"
                                >
                                    <ChevronRight class="h-4 w-4" />
                                </Button>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="icon"
                                    class="h-8 w-8 shadow-2xs"
                                    :disabled="currentPage === totalPages"
                                    @click="goToPage(totalPages)"
                                    title="Halaman Terakhir"
                                >
                                    <ChevronsRight class="h-4 w-4" />
                                </Button>
                            </div>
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

        <!-- ── Modal Konfirmasi Hapus ── -->
        <ConfirmDialog
            v-model:open="confirmModal.open"
            :title="confirmModal.title"
            :description="confirmModal.description"
            :confirm-text="confirmModal.confirmText"
            variant="destructive"
            @confirm="handleConfirmModal"
        />
    </AppLayout>
</template>
