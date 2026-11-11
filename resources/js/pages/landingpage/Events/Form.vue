<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { DatePicker } from '@/components/ui/date-picker';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Separator } from '@/components/ui/separator';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Calendar,
    ChevronDown,
    Eye,
    Image,
    Save,
    Settings2,
    Sparkles,
    Tag,
    X,
} from 'lucide-vue-next';
import { computed, reactive, ref, toRaw, watch } from 'vue';
import { toast } from 'vue-sonner';

interface DiscountOption {
    id: string;
    title: string;
    start_date: string | null;
    end_date: string | null;
    is_active: boolean;
    items_count: number;
}

interface EventData {
    id?: string;
    name: string;
    slug: string;
    type: string;
    start_date: string | null;
    end_date: string | null;
    is_active: boolean;
    sort_order: number;
    headline: string | null;
    subheadline: string | null;
    theme_color: string;
    banner_image: string | null;
    config: Record<string, any>;
    discount_id: string | null;
}

const props = defineProps<{
    event?: EventData | null;
    discounts: DiscountOption[];
}>();

const isEdit = computed(() => !!props.event?.id);

const parseBool = (v: any) => v === true || v === 'true' || v === 1 || v === '1';

// Config dikelola terpisah sebagai reactive agar v-model bisa langsung ke key dinamis
const configData = reactive<Record<string, any>>({
    ...(props.event?.config ?? {}),
    show_out_of_stock: parseBool(props.event?.config?.show_out_of_stock),
});

const form = useForm({
    name: props.event?.name ?? '',
    slug: props.event?.slug ?? '',
    type: props.event?.type ?? 'flash_sale',
    start_date: props.event?.start_date ?? (null as string | null),
    end_date: props.event?.end_date ?? (null as string | null),
    is_active: props.event?.is_active ?? true,
    sort_order: props.event?.sort_order ?? 0,
    headline: props.event?.headline ?? '',
    subheadline: props.event?.subheadline ?? '',
    theme_color: props.event?.theme_color ?? '#ef4444',
    config: {} as Record<string, any>,
    discount_id: props.event?.discount_id ?? (null as string | null),
    banner_image: null as File | null,
    remove_banner_image: false,
});

const bannerPreview = ref<string | null>(props.event?.banner_image ?? null);

// Auto-generate slug from name saat create
watch(
    () => form.name,
    (val) => {
        if (!isEdit.value) {
            form.slug = val
                .toLowerCase()
                .replace(/[^a-z0-9\s-]/g, '')
                .trim()
                .replace(/\s+/g, '-');
        }
    },
);

// Reset configData saat type berubah agar tidak ada sisa config type lama
// Exclude global style & feature keys from being deleted
const globalStyleKeys = [
    'text_color',
    'bg_color',
    'btn_color',
    'btn_text_color',
    'show_out_of_stock',
];
watch(
    () => form.type,
    () => {
        const keys = Object.keys(configData);
        keys.forEach((k) => {
            if (!globalStyleKeys.includes(k)) {
                configData[k] = undefined as any;
                delete configData[k];
            }
        });
    },
);

const handleBannerImage = (e: Event) => {
    const file = (e.target as HTMLInputElement).files?.[0];
    if (!file) return;
    form.banner_image = file;
    bannerPreview.value = URL.createObjectURL(file);
};

const removeBanner = () => {
    form.banner_image = null;
    bannerPreview.value = null;
    form.remove_banner_image = true;
};

// Type options
const typeOptions = [
    {
        value: 'flash_sale',
        label: 'Flash Sale',
        color: 'bg-red-100 text-red-700 border-red-200',
    },
    {
        value: 'harbolnas',
        label: 'Harbolnas',
        color: 'bg-purple-100 text-purple-700 border-purple-200',
    },
    {
        value: 'on_sale',
        label: 'On Sale',
        color: 'bg-blue-100 text-blue-700 border-blue-200',
    },
    {
        value: 'new_arrival',
        label: 'New Arrival',
        color: 'bg-emerald-100 text-emerald-700 border-emerald-200',
    },
];

// Config fields per type
const configFields = computed(() => {
    switch (form.type) {
        case 'flash_sale':
            return [
                {
                    key: 'sale_badge',
                    label: 'Badge Teks',
                    type: 'text',
                    placeholder: 'Contoh: FLASH SALE',
                },
            ];
        case 'harbolnas':
            return [
                {
                    key: 'badge_text',
                    label: 'Badge Tanggal',
                    type: 'text',
                    placeholder: 'Contoh: 6.6 atau 12.12',
                },
                {
                    key: 'celebration_subtitle',
                    label: 'Subtitle Perayaan',
                    type: 'text',
                    placeholder: 'Contoh: Hari Belanja Online',
                },
            ];
        case 'on_sale':
            return [
                {
                    key: 'promo_label',
                    label: 'Label Promo',
                    type: 'text',
                    placeholder: 'Contoh: Clearance Sale, Mid Year Sale',
                },
            ];
        case 'new_arrival':
            return [
                {
                    key: 'days_range',
                    label: 'Rentang Hari (produk baru)',
                    type: 'number',
                    placeholder: 'Contoh: 30 (30 hari terakhir)',
                },
            ];
        default:
            return [];
    }
});

const selectedDiscount = computed(
    () => props.discounts.find((d) => d.id === form.discount_id) ?? null,
);

const formatDate = (d: string | null) => {
    if (!d) return '-';
    return new Date(d).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    });
};

// Submit
const submit = () => {
    // Sync configData → form.config (toRaw agar tidak membawa proxy metadata)
    form.config = {
        ...toRaw(configData),
        show_out_of_stock: Boolean(configData.show_out_of_stock),
    };

    const url = isEdit.value
        ? route('landingpage.events.update', props.event!.id)
        : route('landingpage.events.store');

    const options = {
        forceFormData: true,
        onSuccess: () =>
            toast.success(
                isEdit.value
                    ? 'Event berhasil diperbarui.'
                    : 'Event berhasil dibuat.',
            ),
        onError: () => toast.error('Terjadi kesalahan, periksa form kembali.'),
    };

    if (isEdit.value) {
        form.transform((d) => ({ ...d, _method: 'PUT' })).post(url, options);
    } else {
        form.post(url, options);
    }
};

const breadcrumbs = [
    { title: 'Halaman Depan', href: '#' },
    { title: 'Event', href: route('landingpage.events.index') },
    { title: isEdit.value ? 'Edit Event' : 'Buat Event', href: '#' },
];
</script>

<template>
    <Head :title="isEdit ? 'Edit Event' : 'Buat Event'" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-6">
            <div class="flex items-center gap-4">
                <Link :href="route('landingpage.events.index')">
                    <Button variant="ghost" size="sm" class="gap-2">
                        <ArrowLeft class="h-4 w-4" /> Kembali
                    </Button>
                </Link>
                <div>
                    <h1
                        class="flex items-center gap-2 text-2xl font-bold tracking-tight"
                    >
                        <Sparkles class="h-6 w-6" />
                        {{ isEdit ? 'Edit Event' : 'Buat Event Baru' }}
                    </h1>
                </div>
            </div>

            <form
                @submit.prevent="submit"
                class="grid grid-cols-1 gap-6 lg:grid-cols-3"
            >
                <!-- Kiri: Info Utama -->
                <div class="flex flex-col gap-6 lg:col-span-2">
                    <!-- Informasi Dasar -->
                    <Card data-tour="lp-events-form-info">
                        <CardHeader>
                            <CardTitle
                                class="flex items-center gap-2 text-base"
                            >
                                <Sparkles class="h-4 w-4" /> Informasi Event
                            </CardTitle>
                        </CardHeader>
                        <CardContent class="flex flex-col gap-4">
                            <div class="grid grid-cols-2 gap-4">
                                <div class="col-span-2 flex flex-col gap-1.5">
                                    <Label
                                        >Nama Event
                                        <span class="text-destructive"
                                            >*</span
                                        ></Label
                                    >
                                    <Input
                                        v-model="form.name"
                                        placeholder="Contoh: Flash Sale Juni 2025"
                                    />
                                    <p
                                        v-if="form.errors.name"
                                        class="text-xs text-destructive"
                                    >
                                        {{ form.errors.name }}
                                    </p>
                                </div>

                                <div class="col-span-2 flex flex-col gap-1.5">
                                    <Label
                                        >Slug URL
                                        <span class="text-destructive"
                                            >*</span
                                        ></Label
                                    >
                                    <div class="flex items-center">
                                        <span
                                            class="flex h-9 items-center rounded-l-md border border-r-0 bg-muted px-3 text-sm whitespace-nowrap text-muted-foreground"
                                            >/event/</span
                                        >
                                        <Input
                                            v-model="form.slug"
                                            class="rounded-l-none"
                                            placeholder="flash-sale-juni-2025"
                                        />
                                    </div>
                                    <p
                                        v-if="form.errors.slug"
                                        class="text-xs text-destructive"
                                    >
                                        {{ form.errors.slug }}
                                    </p>
                                </div>

                                <div class="flex flex-col gap-1.5">
                                    <Label>Headline</Label>
                                    <Input
                                        v-model="form.headline"
                                        placeholder="Judul besar event"
                                    />
                                </div>
                                <div class="flex flex-col gap-1.5">
                                    <Label>Subheadline</Label>
                                    <Input
                                        v-model="form.subheadline"
                                        placeholder="Kalimat pendukung"
                                    />
                                </div>
                            </div>

                            <!-- Type selection -->
                            <div class="flex flex-col gap-1.5">
                                <Label
                                    >Type Event
                                    <span class="text-destructive"
                                        >*</span
                                    ></Label
                                >
                                <div
                                    class="grid grid-cols-2 gap-2 sm:grid-cols-4"
                                >
                                    <button
                                        v-for="opt in typeOptions"
                                        :key="opt.value"
                                        type="button"
                                        class="relative rounded-lg border-2 p-3 text-center transition-all"
                                        :class="
                                            form.type === opt.value
                                                ? 'border-primary bg-primary/5 shadow-sm'
                                                : 'border-border hover:border-muted-foreground/40'
                                        "
                                        @click="form.type = opt.value"
                                    >
                                        <Badge
                                            variant="outline"
                                            :class="opt.color"
                                            class="pointer-events-none text-xs"
                                            >{{ opt.label }}</Badge
                                        >
                                    </button>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Config spesifik per type -->
                    <Card
                        v-if="configFields.length"
                        data-tour="lp-events-form-config"
                    >
                        <CardHeader>
                            <CardTitle
                                class="flex items-center gap-2 text-base"
                            >
                                <Settings2 class="h-4 w-4" />
                                Konfigurasi
                                {{
                                    typeOptions.find(
                                        (t) => t.value === form.type,
                                    )?.label
                                }}
                            </CardTitle>
                        </CardHeader>
                        <CardContent class="grid grid-cols-2 gap-4">
                            <div
                                v-for="field in configFields"
                                :key="field.key"
                                class="flex flex-col gap-1.5"
                            >
                                <Label>{{ field.label }}</Label>
                                <!-- v-model langsung ke configData[key] — fully reactive -->
                                <Input
                                    v-model="configData[field.key]"
                                    :type="field.type"
                                    :placeholder="field.placeholder"
                                />
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Custom Style Global -->
                    <Card data-tour="lp-events-form-style">
                        <CardHeader>
                            <CardTitle
                                class="flex items-center gap-2 text-base"
                            >
                                <Settings2 class="h-4 w-4" /> Custom Style
                                (Opsional)
                            </CardTitle>
                        </CardHeader>
                        <CardContent class="grid grid-cols-2 gap-4">
                            <div class="flex flex-col gap-1.5">
                                <Label>Warna Teks Header</Label>
                                <div class="flex items-center gap-2">
                                    <input
                                        type="color"
                                        v-model="configData.text_color"
                                        class="h-9 w-12 cursor-pointer rounded-md border p-1"
                                    />
                                    <Input
                                        v-model="configData.text_color"
                                        placeholder="#ffffff"
                                        class="font-mono text-sm"
                                    />
                                </div>
                            </div>
                            <div class="flex flex-col gap-1.5">
                                <Label>Warna Background Hero</Label>
                                <div class="flex items-center gap-2">
                                    <input
                                        type="color"
                                        v-model="configData.bg_color"
                                        class="h-9 w-12 cursor-pointer rounded-md border p-1"
                                    />
                                    <Input
                                        v-model="configData.bg_color"
                                        placeholder="#000000"
                                        class="font-mono text-sm"
                                    />
                                </div>
                            </div>
                            <div class="flex flex-col gap-1.5">
                                <Label>Warna Tombol</Label>
                                <div class="flex items-center gap-2">
                                    <input
                                        type="color"
                                        v-model="configData.btn_color"
                                        class="h-9 w-12 cursor-pointer rounded-md border p-1"
                                    />
                                    <Input
                                        v-model="configData.btn_color"
                                        placeholder="#ef4444"
                                        class="font-mono text-sm"
                                    />
                                </div>
                            </div>
                            <div class="flex flex-col gap-1.5">
                                <Label>Warna Teks Tombol</Label>
                                <div class="flex items-center gap-2">
                                    <input
                                        type="color"
                                        v-model="configData.btn_text_color"
                                        class="h-9 w-12 cursor-pointer rounded-md border p-1"
                                    />
                                    <Input
                                        v-model="configData.btn_text_color"
                                        placeholder="#ffffff"
                                        class="font-mono text-sm"
                                    />
                                </div>
                            </div>
                            <p
                                class="col-span-2 text-[11px] text-muted-foreground italic"
                            >
                                * Biarkan kosong untuk menggunakan warna default
                                tema.
                            </p>
                        </CardContent>
                    </Card>

                    <!-- Pilih Diskon -->
                    <Card data-tour="lp-events-form-products">
                        <CardHeader>
                            <CardTitle
                                class="flex items-center gap-2 text-base"
                            >
                                <Tag class="h-4 w-4" /> Diskon Event
                            </CardTitle>
                        </CardHeader>
                        <CardContent class="flex flex-col gap-3">
                            <p class="text-xs text-muted-foreground">
                                Pilih diskon yang sudah dibuat sebelumnya.
                                Produk yang ditampilkan di halaman event diambil
                                dari SKU dalam diskon yang dipilih.
                            </p>

                            <!-- Select diskon -->
                            <div class="relative">
                                <select
                                    v-model="form.discount_id"
                                    class="h-9 w-full appearance-none rounded-md border border-input bg-background px-3 pr-8 text-sm shadow-sm focus:ring-1 focus:ring-ring focus:outline-none"
                                >
                                    <option :value="null">
                                        -- Tidak ada diskon --
                                    </option>
                                    <option
                                        v-for="d in discounts"
                                        :key="d.id"
                                        :value="d.id"
                                    >
                                        {{ d.title }} ({{ d.items_count }} SKU)
                                    </option>
                                </select>
                                <ChevronDown
                                    class="pointer-events-none absolute top-1/2 right-2.5 h-4 w-4 -translate-y-1/2 text-muted-foreground"
                                />
                            </div>
                            <p
                                v-if="form.errors.discount_id"
                                class="text-xs text-destructive"
                            >
                                {{ form.errors.discount_id }}
                            </p>

                            <!-- Info diskon terpilih -->
                            <div
                                v-if="selectedDiscount"
                                class="flex flex-col gap-1.5 rounded-lg border bg-muted/40 p-3"
                            >
                                <div class="flex items-center justify-between">
                                    <span class="text-sm font-medium">{{
                                        selectedDiscount.title
                                    }}</span>
                                    <Badge
                                        :variant="
                                            selectedDiscount.is_active
                                                ? 'default'
                                                : 'secondary'
                                        "
                                        class="text-xs"
                                    >
                                        {{
                                            selectedDiscount.is_active
                                                ? 'Aktif'
                                                : 'Nonaktif'
                                        }}
                                    </Badge>
                                </div>
                                <p class="text-xs text-muted-foreground">
                                    {{
                                        formatDate(selectedDiscount.start_date)
                                    }}
                                    –
                                    {{ formatDate(selectedDiscount.end_date) }}
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    <span class="font-medium text-foreground">{{
                                        selectedDiscount.items_count
                                    }}</span>
                                    SKU terdaftar
                                </p>
                            </div>

                            <Separator class="my-1" />

                            <div class="flex items-center justify-between gap-3 pt-1">
                                <div class="space-y-0.5">
                                    <Label for="show_out_of_stock" class="text-xs font-semibold cursor-pointer">
                                        Tampilkan Produk Stok Habis
                                    </Label>
                                    <p class="text-[11px] leading-tight text-muted-foreground">
                                        Tampilkan produk diskon di halaman event meski semua stok SKU-nya 0 (default: nonaktif).
                                    </p>
                                </div>
                                <div
                                    class="relative inline-flex h-5 w-9 items-center"
                                >
                                    <input
                                        id="show_out_of_stock"
                                        type="checkbox"
                                        v-model="configData.show_out_of_stock"
                                        class="peer h-5 w-9 cursor-pointer appearance-none rounded-full bg-slate-200 transition-colors checked:bg-primary"
                                    />
                                    <span
                                        class="pointer-events-none absolute left-0.5 h-4 w-4 rounded-full bg-white shadow-sm transition-transform peer-checked:translate-x-4"
                                    ></span>
                                </div>
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <!-- Kanan: Settings & Banner -->
                <div class="flex flex-col gap-6">
                    <!-- Publish -->
                    <Card data-tour="lp-events-form-schedule">
                        <CardHeader>
                            <CardTitle
                                class="flex items-center gap-2 text-base"
                            >
                                <Calendar class="h-4 w-4" /> Jadwal & Status
                            </CardTitle>
                        </CardHeader>
                        <CardContent class="flex flex-col gap-4">
                            <div class="flex items-center justify-between">
                                <Label>Aktifkan Event</Label>
                                <div
                                    class="relative inline-flex h-5 w-9 items-center"
                                >
                                    <input
                                        id="is_active"
                                        type="checkbox"
                                        v-model="form.is_active"
                                        class="peer h-5 w-9 cursor-pointer appearance-none rounded-full bg-slate-200 transition-colors checked:bg-primary"
                                    />
                                    <span
                                        class="pointer-events-none absolute left-0.5 h-4 w-4 rounded-full bg-white shadow-sm transition-transform peer-checked:translate-x-4"
                                    ></span>
                                </div>
                            </div>

                            <div class="flex flex-col gap-1.5">
                                <Label for="sort_order">Urutan di Slider</Label>
                                <Input
                                    id="sort_order"
                                    v-model.number="form.sort_order"
                                    type="number"
                                    min="0"
                                    max="999"
                                    inputmode="numeric"
                                />
                                <p class="text-xs text-muted-foreground">
                                    Dipakai kalau ada beberapa event aktif bersamaan.
                                    Angka lebih kecil tampil lebih dulu.
                                </p>
                                <p
                                    v-if="form.errors.sort_order"
                                    class="text-xs text-destructive"
                                >
                                    {{ form.errors.sort_order }}
                                </p>
                            </div>

                            <Separator />

                            <div class="flex flex-col gap-1.5">
                                <Label>Tanggal & Waktu Mulai</Label>
                                <DatePicker
                                    v-model="form.start_date"
                                    include-time
                                    placeholder="Pilih tanggal mulai..."
                                />
                                <p
                                    v-if="form.errors.start_date"
                                    class="text-xs text-destructive"
                                >
                                    {{ form.errors.start_date }}
                                </p>
                            </div>

                            <div class="flex flex-col gap-1.5">
                                <Label>Tanggal & Waktu Berakhir</Label>
                                <DatePicker
                                    v-model="form.end_date"
                                    include-time
                                    :min-value="form.start_date || undefined"
                                    placeholder="Pilih tanggal berakhir..."
                                />
                                <p
                                    v-if="form.errors.end_date"
                                    class="text-xs text-destructive"
                                >
                                    {{ form.errors.end_date }}
                                </p>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Tema -->
                    <Card data-tour="lp-events-form-banner">
                        <CardHeader>
                            <CardTitle
                                class="flex items-center gap-2 text-base"
                            >
                                <Image class="h-4 w-4" /> Tema & Banner
                            </CardTitle>
                        </CardHeader>
                        <CardContent class="flex flex-col gap-4">
                            <div class="flex flex-col gap-1.5">
                                <Label>Warna Tema</Label>
                                <div class="flex items-center gap-2">
                                    <input
                                        type="color"
                                        v-model="form.theme_color"
                                        class="h-9 w-14 cursor-pointer rounded-md border p-1"
                                    />
                                    <Input
                                        v-model="form.theme_color"
                                        class="flex-1 font-mono text-sm"
                                        placeholder="#ef4444"
                                    />
                                </div>
                            </div>

                            <div class="flex flex-col gap-1.5">
                                <Label>Banner Image</Label>
                                <div
                                    v-if="bannerPreview"
                                    class="relative aspect-[1600/532] overflow-hidden rounded-lg border bg-muted"
                                >
                                    <img
                                        :src="bannerPreview"
                                        alt="Banner"
                                        class="h-full w-full object-cover"
                                    />
                                    <button
                                        type="button"
                                        class="absolute top-2 right-2 rounded-full bg-black/60 p-1 text-white hover:bg-black/80"
                                        @click="removeBanner"
                                    >
                                        <X class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                                <label
                                    v-else
                                    class="flex aspect-[1600/532] cursor-pointer flex-col items-center justify-center gap-2 rounded-lg border-2 border-dashed p-4 transition-colors hover:bg-muted/50"
                                >
                                    <Image
                                        class="h-7 w-7 text-muted-foreground"
                                    />
                                    <span class="text-xs text-muted-foreground"
                                        >Klik untuk upload gambar banner</span
                                    >
                                    <input
                                        type="file"
                                        accept="image/jpeg,image/png,image/webp"
                                        class="hidden"
                                        @change="handleBannerImage"
                                    />
                                </label>
                                <div
                                    class="space-y-0.5 text-[9px] leading-relaxed text-muted-foreground"
                                >
                                    <p>
                                        <span
                                            class="font-semibold text-foreground"
                                            >Format:</span
                                        >
                                        JPG, PNG, WEBP · Maks.
                                        <span class="font-semibold">3 MB</span>
                                    </p>
                                    <p>
                                        <span
                                            class="font-semibold text-foreground"
                                            >Rekomendasi:</span
                                        >
                                        <span class="font-semibold"
                                            >1600×532px</span
                                        > (Hero Banner Widescreen, Rasio ~3:1)
                                    </p>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Simpan -->
                    <Button
                        type="submit"
                        class="w-full gap-2"
                        :disabled="form.processing"
                    >
                        <Save class="h-4 w-4" />
                        {{
                            form.processing
                                ? 'Menyimpan...'
                                : isEdit
                                  ? 'Simpan Perubahan'
                                  : 'Buat Event'
                        }}
                    </Button>
                </div>
            </form>

            <!-- ── Preview Realtime ── -->
            <div class="overflow-hidden rounded-2xl border">
                <div
                    class="flex items-center gap-2 border-b bg-muted/30 px-4 py-3"
                >
                    <Eye class="h-4 w-4 text-primary" />
                    <span class="text-sm font-semibold"
                        >Preview Tampilan Banner</span
                    >
                </div>
                <div
                    style="
                        background: #f8fafc;
                        padding: 32px 40px;
                        font-family: 'Inter', sans-serif;
                    "
                >
                    <div
                        :style="
                            bannerPreview
                                ? `background-image:url('${bannerPreview}');background-size:cover;background-position:center;`
                                : `background:linear-gradient(135deg,${form.theme_color}dd 0%,${form.theme_color}88 100%);`
                        "
                        style="
                            position: relative;
                            border-radius: 16px;
                            overflow: hidden;
                            height: 160px;
                            display: flex;
                            align-items: stretch;
                        "
                    >
                        <div
                            v-if="bannerPreview"
                            style="
                                position: absolute;
                                inset: 0;
                                background: linear-gradient(
                                    90deg,
                                    rgba(0, 0, 0, 0.65) 0%,
                                    rgba(0, 0, 0, 0.25) 60%,
                                    rgba(0, 0, 0, 0.1) 100%
                                );
                                z-index: 1;
                            "
                        ></div>
                        <div
                            style="
                                position: relative;
                                z-index: 2;
                                display: flex;
                                align-items: center;
                                justify-content: space-between;
                                gap: 24px;
                                padding: 24px 32px;
                                width: 100%;
                            "
                        >
                            <div
                                style="
                                    display: flex;
                                    flex-direction: column;
                                    gap: 6px;
                                "
                            >
                                <div
                                    style="
                                        display: inline-flex;
                                        align-items: center;
                                        gap: 6px;
                                        background: rgba(255, 255, 255, 0.15);
                                        backdrop-filter: blur(4px);
                                        border: 1px solid
                                            rgba(255, 255, 255, 0.3);
                                        border-radius: 999px;
                                        padding: 3px 12px;
                                        font-size: 11px;
                                        font-weight: 700;
                                        color: #fff;
                                        width: fit-content;
                                    "
                                >
                                    {{
                                        {
                                            flash_sale: '⚡',
                                            harbolnas: '🎁',
                                            on_sale: '🏷️',
                                            new_arrival: '✨',
                                        }[form.type] ?? '⚡'
                                    }}
                                    {{
                                        {
                                            flash_sale: 'Flash Sale',
                                            harbolnas: 'Harbolnas',
                                            on_sale: 'On Sale',
                                            new_arrival: 'New Arrival',
                                        }[form.type] ?? form.type
                                    }}
                                </div>
                                <div
                                    style="
                                        font-size: 1.5rem;
                                        font-weight: 800;
                                        color: #fff;
                                        line-height: 1.2;
                                    "
                                >
                                    {{
                                        form.headline ||
                                        form.name ||
                                        'Judul Event'
                                    }}
                                </div>
                                <div
                                    v-if="form.subheadline"
                                    style="
                                        font-size: 0.85rem;
                                        color: rgba(255, 255, 255, 0.85);
                                    "
                                >
                                    {{ form.subheadline }}
                                </div>
                            </div>
                            <div
                                style="
                                    display: flex;
                                    flex-direction: column;
                                    align-items: flex-end;
                                    gap: 10px;
                                    flex-shrink: 0;
                                "
                            >
                                <div
                                    style="
                                        display: inline-flex;
                                        background: #f97316;
                                        color: #fff;
                                        padding: 8px 18px;
                                        border-radius: 8px;
                                        font-size: 13px;
                                        font-weight: 600;
                                        letter-spacing: 0.04em;
                                    "
                                >
                                    Lihat Event →
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
