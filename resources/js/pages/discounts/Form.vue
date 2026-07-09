<script setup lang="ts">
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
    ListChecks,
    Package,
    Percent,
    Plus,
    Save,
    Search,
    Tag,
    Trash2,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { toast } from 'vue-sonner';

// ─── Types ────────────────────────────────────────────────────────
interface SkuOption {
    id: string;
    product_name: string;
    variant: string;
    image: string;
    price: number;
}

interface DiscountItem {
    product_sku_id: string;
    product_name: string;
    variant: string;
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

// ─── SKU search / picker ──────────────────────────────────────────
const productSearch = ref('');

const filteredSkus = computed(() => {
    const q = productSearch.value.toLowerCase().trim();
    const ids = new Set(form.items.map((i) => i.product_sku_id));
    return props.skus.filter(
        (s) =>
            !ids.has(s.id) &&
            (!q ||
                s.product_name.toLowerCase().includes(q) ||
                s.variant.toLowerCase().includes(q)),
    );
});

const addSku = (sku: SkuOption) => {
    const price = parseFloat(sku.price as any) || 0;
    form.items = [
        ...form.items,
        {
            product_sku_id: sku.id,
            product_name: sku.product_name,
            variant: sku.variant,
            product_image: sku.image,
            price: price,
            type: 'fixed',
            value: 0,
            nominal: price,
            max_qty: null,
        },
    ];
    productSearch.value = '';
};

const selectAll = () => {
    const toAdd = filteredSkus.value;
    if (toAdd.length === 0) return;
    form.items = [
        ...form.items,
        ...toAdd.map((s) => {
            const price = parseFloat(s.price as any) || 0;
            return {
                product_sku_id: s.id,
                product_name: s.product_name,
                variant: s.variant,
                product_image: s.image,
                price: price,
                type: 'fixed' as const,
                value: 0,
                nominal: price,
                max_qty: null as number | null,
            };
        }),
    ];
    productSearch.value = '';
};

const removeItem = (skuId: string) => {
    form.items = form.items.filter((i) => i.product_sku_id !== skuId);
};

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
                            Atur periode, pilih produk, dan tentukan nilai
                            diskon.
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

            <!-- ── Row 2: Pilih Produk + Daftar Diskon ── -->
            <Card data-tour="discount-form-products">
                <CardHeader>
                    <CardTitle class="flex items-center gap-2 text-base">
                        <Package class="h-4 w-4 text-primary" /> Produk &
                        Setting Diskon
                    </CardTitle>
                </CardHeader>
                <CardContent class="space-y-4">
                    <!-- Product picker -->
                    <div class="flex gap-3">
                        <div class="relative flex-1">
                            <Search
                                class="absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground"
                            />
                            <Input
                                v-model="productSearch"
                                placeholder="Ketik nama produk untuk mencari..."
                                class="pl-9"
                            />
                        </div>
                        <Button
                            type="button"
                            variant="outline"
                            class="shrink-0 gap-2"
                            :disabled="filteredSkus.length === 0"
                            @click="selectAll"
                        >
                            <ListChecks class="h-4 w-4" />
                            Pilih Semua
                            <Badge
                                v-if="filteredSkus.length > 0"
                                variant="secondary"
                                class="ml-0.5"
                            >
                                {{ filteredSkus.length }}
                            </Badge>
                        </Button>
                    </div>

                    <!-- Dropdown hasil pencarian -->
                    <div
                        v-if="productSearch.trim() && filteredSkus.length > 0"
                        class="max-h-60 overflow-hidden overflow-y-auto rounded-xl border bg-background shadow-md"
                    >
                        <div
                            v-for="s in filteredSkus"
                            :key="s.id"
                            class="flex cursor-pointer items-center gap-3 border-b px-4 py-2.5 transition-colors last:border-0 hover:bg-muted/50"
                            @click="addSku(s)"
                        >
                            <img
                                :src="s.image"
                                :alt="s.product_name"
                                class="h-9 w-9 rounded-md border bg-muted object-cover"
                                @error="
                                    (
                                        $event.target as HTMLImageElement
                                    ).style.display = 'none'
                                "
                            />
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium">
                                    {{ s.product_name }}
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    {{ s.variant }} · {{ fmt(s.price) }}
                                </p>
                            </div>
                            <Plus class="h-4 w-4 shrink-0 text-primary" />
                        </div>
                    </div>
                    <div
                        v-else-if="
                            productSearch.trim() && filteredSkus.length === 0
                        "
                        class="rounded-xl border py-4 text-center text-sm text-muted-foreground"
                    >
                        Varian tidak ditemukan atau sudah ditambahkan.
                    </div>

                    <!-- Daftar varian yang dipilih -->
                    <div
                        v-if="form.items.length > 0"
                        class="overflow-hidden rounded-xl border"
                        data-tour="discount-form-sku-table"
                    >
                        <Table>
                            <TableHeader>
                                <TableRow class="bg-muted/30">
                                    <TableHead>Produk / Varian</TableHead>
                                    <TableHead class="w-32 text-right"
                                        >Harga Asli</TableHead
                                    >
                                    <TableHead class="w-32 text-center"
                                        >Tipe Diskon</TableHead
                                    >
                                    <TableHead class="w-44 text-center"
                                        >Potongan</TableHead
                                    >
                                    <TableHead class="w-40"
                                        >Harga Akhir (Rp)</TableHead
                                    >
                                    <TableHead class="w-32 text-right"
                                        >Estimasi Harga</TableHead
                                    >
                                    <TableHead class="w-32 text-center"
                                        >Maks. Qty</TableHead
                                    >
                                    <TableHead class="w-12"></TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                <TableRow
                                    v-for="(item, idx) in form.items"
                                    :key="item.product_sku_id"
                                    class="hover:bg-muted/20"
                                >
                                    <!-- Produk / Varian -->
                                    <TableCell>
                                        <div class="flex items-center gap-3">
                                            <img
                                                :src="item.product_image"
                                                :alt="item.product_name"
                                                class="h-10 w-10 shrink-0 rounded-lg border bg-muted object-cover"
                                            />
                                            <div class="min-w-0">
                                                <p
                                                    class="line-clamp-1 text-sm font-medium"
                                                >
                                                    {{ item.product_name }}
                                                </p>
                                                <p
                                                    class="text-xs text-muted-foreground"
                                                >
                                                    {{ item.variant }}
                                                </p>
                                            </div>
                                        </div>
                                    </TableCell>

                                    <!-- Harga asli (per SKU) -->
                                    <TableCell
                                        class="text-right text-sm text-muted-foreground"
                                    >
                                        {{ fmt(item.price) }}
                                    </TableCell>

                                    <!-- Tipe -->
                                    <TableCell class="text-center">
                                        <div
                                            class="flex overflow-hidden rounded-lg border text-xs font-semibold"
                                        >
                                            <button
                                                type="button"
                                                @click="
                                                    onTypeChange(
                                                        idx,
                                                        'percentage',
                                                    )
                                                "
                                                :class="[
                                                    'flex flex-1 items-center justify-center gap-1 py-1.5 transition-colors',
                                                    item.type === 'percentage'
                                                        ? 'bg-primary text-primary-foreground'
                                                        : 'bg-background text-muted-foreground hover:bg-muted',
                                                ]"
                                            >
                                                <Percent class="h-3 w-3" /> %
                                            </button>
                                            <button
                                                type="button"
                                                @click="
                                                    onTypeChange(idx, 'fixed')
                                                "
                                                :class="[
                                                    'flex flex-1 items-center justify-center gap-1 py-1.5 transition-colors',
                                                    item.type === 'fixed'
                                                        ? 'bg-primary text-primary-foreground'
                                                        : 'bg-background text-muted-foreground hover:bg-muted',
                                                ]"
                                            >
                                                <DollarSign class="h-3 w-3" />
                                                Rp
                                            </button>
                                        </div>
                                    </TableCell>

                                    <!-- Nilai (Potongan) — input manual atau auto dari nominal -->
                                    <TableCell>
                                        <div
                                            v-if="item.type === 'percentage'"
                                            class="relative"
                                        >
                                            <Input
                                                type="number"
                                                v-model="form.items[idx].value"
                                                class="h-8 pr-7 text-right font-bold text-primary"
                                                placeholder="0"
                                                step="0.01"
                                                min="0"
                                                max="100"
                                                @input="
                                                    syncNominalFromValue(idx)
                                                "
                                            />
                                            <div
                                                class="absolute top-1/2 right-2.5 -translate-y-1/2 text-xs font-bold text-primary"
                                            >
                                                %
                                            </div>
                                        </div>
                                        <InputCurrency
                                            v-else
                                            v-model="form.items[idx].value"
                                            class="h-8 font-bold text-primary"
                                            placeholder="0"
                                            @update:model-value="
                                                syncNominalFromValue(idx)
                                            "
                                        />
                                    </TableCell>

                                    <!-- Nominal (Harga Akhir) — input utama -->
                                    <TableCell>
                                        <InputCurrency
                                            v-model="form.items[idx].nominal"
                                            class="h-8"
                                            placeholder="0"
                                            @update:model-value="
                                                syncValueFromNominal(idx)
                                            "
                                        />
                                    </TableCell>

                                    <!-- Harga setelah diskon (Preview) -->
                                    <TableCell class="text-right">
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
                                            class="text-xs text-muted-foreground"
                                            >—</span
                                        >
                                    </TableCell>

                                    <!-- Maks. Qty -->
                                    <TableCell class="text-center">
                                        <Input
                                            type="number"
                                            v-model.number="
                                                form.items[idx].max_qty
                                            "
                                            class="h-8 w-full text-center"
                                            placeholder="∞"
                                            min="1"
                                        />
                                    </TableCell>

                                    <!-- Hapus -->
                                    <TableCell>
                                        <button
                                            type="button"
                                            class="rounded-lg p-1.5 text-muted-foreground transition-colors hover:bg-destructive/10 hover:text-destructive"
                                            @click="
                                                removeItem(item.product_sku_id)
                                            "
                                        >
                                            <Trash2 class="h-4 w-4" />
                                        </button>
                                    </TableCell>
                                </TableRow>
                            </TableBody>
                        </Table>
                    </div>

                    <!-- Empty state -->
                    <div
                        v-else
                        class="flex flex-col items-center justify-center rounded-xl border-2 border-dashed py-12 text-center"
                    >
                        <Package
                            class="mb-3 h-10 w-10 text-muted-foreground/40"
                        />
                        <p class="text-sm font-medium text-muted-foreground">
                            Belum ada produk dipilih
                        </p>
                        <p class="mt-1 text-xs text-muted-foreground">
                            Cari dan pilih produk di atas untuk menambahkan ke
                            daftar diskon.
                        </p>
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
    </AppLayout>
</template>
