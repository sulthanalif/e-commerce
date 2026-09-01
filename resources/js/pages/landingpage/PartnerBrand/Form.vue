<script setup lang="ts">
import CompatibilityProductPickerModal from '@/components/pc-builder/CompatibilityProductPickerModal.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import ComboBox from '@/components/ui/combo-box/ComboBox.vue';
import { DatePicker } from '@/components/ui/date-picker';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Separator } from '@/components/ui/separator';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Calendar,
    CheckSquare,
    Eye,
    EyeOff,
    Image,
    Megaphone,
    Package,
    Pin,
    Save,
    Sparkles,
    Store,
    X,
} from 'lucide-vue-next';
import { computed, onMounted, ref, watch } from 'vue';
import { toast } from 'vue-sonner';

interface Brand {
    id: string;
    name: string;
    slug: string;
}
interface Product {
    id: string;
    name: string;
    brand_id: string;
    brand: string;
    product_code: string | null;
    category: string | null;
    image: string;
    min_price: number;
    stock: number;
}

interface PartnerBrandData {
    id?: string;
    brand_id?: string | null;
    brand_ids?: string[];
    product_ids: string[];
    pinned_product_ids: string[];
    start_date: string | null;
    end_date: string | null;
    is_active: boolean;
    section_title?: string | null;
    banner_badge?: string | null;
    banner_title?: string | null;
    banner_subtitle?: string | null;
    banner_cta_text?: string | null;
    banner_cta_link?: string | null;
    banner_image?: string | null;
    banner_bg_from?: string | null;
    banner_bg_to?: string | null;
}

const props = defineProps<{
    item?: PartnerBrandData | null;
    brands: Brand[];
    products: Product[];
}>();

const page = usePage();

const initialBrandIds =
    props.item?.brand_ids && props.item.brand_ids.length > 0
        ? props.item.brand_ids
        : props.item?.brand_id
          ? [props.item.brand_id]
          : [];

const form = useForm({
    _method: props.item?.id ? 'PUT' : 'POST',
    brand_ids: initialBrandIds as string[],
    product_ids: props.item?.product_ids ?? ([] as string[]),
    pinned_product_ids: props.item?.pinned_product_ids ?? ([] as string[]),
    start_date: props.item?.start_date ?? '',
    end_date: props.item?.end_date ?? '',
    is_active: props.item?.is_active ?? true,
    section_title: props.item?.section_title ?? '',
    banner_badge: props.item?.banner_badge ?? '',
    banner_title: props.item?.banner_title ?? '',
    banner_subtitle: props.item?.banner_subtitle ?? '',
    banner_cta_text: props.item?.banner_cta_text ?? '',
    banner_cta_link: props.item?.banner_cta_link ?? '',
    banner_image: null as File | null,
    banner_bg_from: props.item?.banner_bg_from ?? '#0a0a14',
    banner_bg_to: props.item?.banner_bg_to ?? '#0d1b3e',
});

const bannerPreview = ref<string | null>(props.item?.banner_image ?? null);

onMounted(() => {
    if ((page.props.flash as any)?.error) {
        toast.error((page.props.flash as any).error);
    }
});

watch(
    () => (page.props.flash as any)?.error,
    (newError) => {
        if (newError) toast.error(newError);
    },
);

const handleBannerImage = (e: Event) => {
    const file = (e.target as HTMLInputElement).files?.[0];
    if (file) {
        form.banner_image = file;
        bannerPreview.value = URL.createObjectURL(file);
    }
};
const removeBannerImage = () => {
    form.banner_image = null;
    bannerPreview.value = null;
};

const brandOptions = computed(() =>
    [...props.brands]
        .sort((a, b) => a.name.localeCompare(b.name))
        .map((b) => ({ value: b.id, label: b.name })),
);

const selectedBrands = computed(() =>
    props.brands.filter((b) => form.brand_ids.includes(b.id)),
);

const selectedBrandNames = computed(() =>
    selectedBrands.value.map((b) => b.name),
);

const selectedBrandNamesLabel = computed(() =>
    selectedBrandNames.value.join(' × '),
);

const isCollab = computed(() => form.brand_ids.length > 1);

const removeBrand = (brandId: string) => {
    form.brand_ids = form.brand_ids.filter((id) => id !== brandId);
};

const selectAllBrands = () => {
    form.brand_ids = props.brands.map((b) => b.id);
};

const clearBrands = () => {
    form.brand_ids = [];
};

const brandProducts = computed(() =>
    form.brand_ids.length > 0
        ? props.products.filter((p) => form.brand_ids.includes(p.brand_id))
        : [],
);

watch(
    () => [...form.brand_ids],
    () => {
        const validIds = new Set(brandProducts.value.map((p) => p.id));
        form.product_ids = form.product_ids.filter((id) => validIds.has(id));
        form.pinned_product_ids = form.pinned_product_ids.filter((id) =>
            validIds.has(id),
        );
    },
    { deep: true },
);

const pickerOpen = ref(false);

// Modal picker pakai bentuk SlotProduct milik pc-builder.
const pickerOptions = computed(() =>
    brandProducts.value.map((p) => ({
        id: p.id,
        name: p.name,
        product_code: p.product_code,
        category_name: p.category ?? '-',
        brand_name: p.brand,
        image: p.image,
    })),
);

const onPickerSelect = (value: string | string[]) => {
    form.product_ids = Array.isArray(value) ? value : [value];
    const selected = new Set(form.product_ids);
    form.pinned_product_ids = form.pinned_product_ids.filter((id) =>
        selected.has(id),
    );
};

const removeProduct = (id: string) => {
    form.product_ids = form.product_ids.filter((x) => x !== id);
    form.pinned_product_ids = form.pinned_product_ids.filter((x) => x !== id);
};

const isPinned = (id: string) => form.pinned_product_ids.includes(id);
const togglePin = (id: string) => {
    form.pinned_product_ids = isPinned(id)
        ? form.pinned_product_ids.filter((x) => x !== id)
        : [...form.pinned_product_ids, id];
};

const clearProducts = () => {
    form.product_ids = [];
    form.pinned_product_ids = [];
};
const fmt = (n: number) => 'Rp ' + Math.round(n).toLocaleString('id-ID');

// Urutan tampil: yang di-pin naik ke atas, sisanya tetap urutan pilih.
const orderedProductIds = computed(() => [
    ...form.product_ids.filter(isPinned),
    ...form.product_ids.filter((id) => !isPinned(id)),
]);

const bannerGradient = computed(
    () =>
        `linear-gradient(135deg, ${form.banner_bg_from} 0%, ${form.banner_bg_to} 100%)`,
);

const defaultSectionTitle = computed(() => {
    if (form.brand_ids.length === 0) return 'Brand Collection';
    if (form.brand_ids.length === 1) return `${selectedBrandNamesLabel.value} Collection`;
    return `${selectedBrandNamesLabel.value} Collab`;
});

// Sama seperti FE: kata terakhir dapat warna aksen.
const sectionTitleParts = computed(() => {
    const raw = form.section_title.trim() || defaultSectionTitle.value;
    const i = raw.lastIndexOf(' ');
    return i === -1
        ? { head: '', accent: raw }
        : { head: raw.slice(0, i), accent: raw.slice(i + 1) };
});

// Halaman depan tampil 4 kolom × 2 baris = maks. 8 produk, dan menyembunyikan
// produk yang stoknya habis. Preview mengikuti aturan yang sama.
const PARTNER_BRAND_LIMIT = 8;

const inStockIds = computed(() =>
    orderedProductIds.value.filter((id) => (getProduct(id)?.stock ?? 0) > 0),
);
const previewProductIds = computed(() =>
    inStockIds.value.slice(0, PARTNER_BRAND_LIMIT),
);
const outOfStockCount = computed(
    () => form.product_ids.length - inStockIds.value.length,
);
// Yang tidak kebagian slot: di FE diacak tiap halaman dimuat, jadi preview ini
// cuma salah satu kemungkinan tampilan.
const rotatingCount = computed(() =>
    Math.max(0, inStockIds.value.length - PARTNER_BRAND_LIMIT),
);

const statusInfo = computed(() => {
    if (!form.is_active)
        return { label: 'Non-Aktif', variant: 'secondary' as const };
    if (form.brand_ids.length === 0)
        return { label: 'Belum ada brand', variant: 'secondary' as const };
    if (form.product_ids.length === 0)
        return { label: 'Belum ada produk', variant: 'secondary' as const };
    const today = new Date().toISOString().slice(0, 10);
    if (form.start_date && form.start_date > today)
        return { label: 'Belum dimulai', variant: 'outline' as const };
    if (form.end_date && form.end_date < today)
        return { label: 'Sudah berakhir', variant: 'destructive' as const };
    return { label: 'Aktif Sesuai Jadwal', variant: 'default' as const };
});

const hiddenReason = computed(() => {
    if (!form.is_active) return 'status non-aktif';
    if (form.brand_ids.length === 0) return 'belum ada brand dipilih';
    if (form.product_ids.length === 0) return 'belum ada produk dipilih';
    if (previewProductIds.value.length === 0)
        return 'semua produk terpilih stoknya habis';
    return null;
});

const showBanner = computed(
    () => !!(form.banner_title || form.banner_badge || bannerPreview.value),
);

const getProduct = (id: string) => props.products.find((p) => p.id === id);

const submit = () => {
    const url = props.item?.id
        ? route('landingpage.partner-brand.update', props.item.id)
        : route('landingpage.partner-brand.store');

    form.post(url, {
        onSuccess: () => {
            toast.success('Pengaturan Partner Brand berhasil disimpan.');
        },
        onError: (err) => {
            console.error('Validation errors:', err);
            const firstError = Object.values(err)[0];
            toast.error(
                firstError || 'Gagal menyimpan. Periksa kembali isian.',
            );
        },
    });
};

const breadcrumbs = [
    { title: 'Landingpage', href: '#' },
    { title: 'Partner Brand', href: route('landingpage.partner-brand.index') },
    { title: props.item?.id ? 'Edit' : 'Tambah', href: '#' },
];
</script>

<template>
    <Head
        :title="props.item?.id ? 'Edit Partner Brand' : 'Tambah Partner Brand'"
    />
    <AppLayout :breadcrumbs="breadcrumbs">
        <form @submit.prevent="submit" class="mx-auto max-w-7xl space-y-6 p-6">
            <!-- ── Header ── -->
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-4">
                    <Link :href="route('landingpage.partner-brand.index')">
                        <Button type="button" variant="outline" size="icon">
                            <ArrowLeft class="h-4 w-4" />
                        </Button>
                    </Link>
                    <div>
                        <h1
                            class="flex items-center gap-2 text-2xl font-bold tracking-tight"
                        >
                            <Store class="h-5 w-5 text-primary" />
                            {{ props.item?.id ? 'Edit' : 'Tambah' }} Partner
                            Brand
                        </h1>
                        <p class="mt-1 text-sm text-muted-foreground">
                            Atur jadwal dan tampilan brand unggulan di halaman
                            utama.
                        </p>
                    </div>
                </div>
                <Button
                    type="submit"
                    :disabled="form.processing"
                    class="gap-2 px-6"
                >
                    <Save class="h-4 w-4" /> Simpan Jadwal
                </Button>
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <!-- ── Kiri: Pilih Brand + Produk + Banner ── -->
                <div class="space-y-4 lg:col-span-2">
                    <!-- 1. Pilih Brand -->
                    <Card data-tour="lp-partner-brand-form-brand">
                        <CardHeader>
                            <CardTitle
                                class="flex items-center gap-2 text-base"
                            >
                                <Store class="h-4 w-4 text-primary" /> 1. Brand &
                                Judul Section
                            </CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <div class="space-y-2">
                                <div class="flex items-center justify-between">
                                    <Label class="text-xs text-muted-foreground"
                                        >Brand Mitra / Kolaborasi</Label
                                    >
                                    <div
                                        v-if="brandOptions.length > 0"
                                        class="flex gap-2 text-[11px]"
                                    >
                                        <button
                                            type="button"
                                            @click="selectAllBrands"
                                            class="font-medium text-primary hover:underline"
                                        >
                                            Pilih Semua
                                        </button>
                                        <button
                                            v-if="form.brand_ids.length > 0"
                                            type="button"
                                            @click="clearBrands"
                                            class="font-medium text-destructive hover:underline"
                                        >
                                            Kosongkan
                                        </button>
                                    </div>
                                </div>

                                <ComboBox
                                    v-model="form.brand_ids"
                                    :options="brandOptions"
                                    placeholder="-- Pilih brand --"
                                    search-placeholder="Cari brand..."
                                    empty-text="Brand tidak ditemukan."
                                    multiple
                                />

                                <!-- Selected Brands Badges -->
                                <div
                                    v-if="selectedBrands.length > 0"
                                    class="flex flex-wrap gap-1.5 pt-1"
                                >
                                    <Badge
                                        v-for="b in selectedBrands"
                                        :key="b.id"
                                        variant="secondary"
                                        class="flex items-center gap-1.5 px-2.5 py-1 text-xs"
                                    >
                                        <span>{{ b.name }}</span>
                                        <button
                                            type="button"
                                            @click="removeBrand(b.id)"
                                            class="text-muted-foreground hover:text-destructive transition-colors ml-0.5"
                                            title="Hapus brand"
                                        >
                                            <X class="h-3 w-3" />
                                        </button>
                                    </Badge>
                                </div>

                                <p class="text-[11px] text-muted-foreground">
                                    Bisa memilih lebih dari satu brand untuk event kolaborasi / co-branding.
                                </p>
                                <p
                                    v-if="form.errors.brand_ids"
                                    class="text-xs text-destructive"
                                >
                                    {{ form.errors.brand_ids }}
                                </p>
                            </div>

                            <div class="space-y-1.5">
                                <Label class="text-xs text-muted-foreground"
                                    >Judul Section</Label
                                >
                                <Input
                                    v-model="form.section_title"
                                    :placeholder="
                                        selectedBrandNamesLabel
                                            ? defaultSectionTitle
                                            : 'mis. ASUS Collection atau ASUS × ROG Collab'
                                    "
                                />
                                <p class="text-[11px] text-muted-foreground">
                                    Kosongkan untuk memakai default
                                    <span class="font-medium"
                                        >“{{ defaultSectionTitle }}”</span
                                    >. Kata terakhir otomatis diberi warna
                                    aksen.
                                </p>
                                <p
                                    v-if="form.errors.section_title"
                                    class="text-xs text-destructive"
                                >
                                    {{ form.errors.section_title }}
                                </p>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- 2. Pilih Produk -->
                    <Card data-tour="lp-partner-brand-form-products">
                        <CardHeader>
                            <div class="flex items-center justify-between">
                                <CardTitle
                                    class="flex items-center gap-2 text-base"
                                >
                                    <CheckSquare class="h-4 w-4 text-primary" />
                                    2. Pilih Produk
                                    <Badge variant="outline" class="ml-1"
                                        >{{
                                            form.product_ids.length
                                        }}
                                        dipilih</Badge
                                    >
                                </CardTitle>
                                <div class="flex gap-2">
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        :disabled="form.brand_ids.length === 0"
                                        @click="pickerOpen = true"
                                    >
                                        <Package class="mr-1.5 h-3.5 w-3.5" />
                                        Pilih Produk
                                    </Button>
                                    <Button
                                        v-if="form.product_ids.length > 0"
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        @click="clearProducts"
                                        >Hapus Semua</Button
                                    >
                                </div>
                            </div>
                        </CardHeader>
                        <CardContent>
                            <div
                                v-if="form.brand_ids.length === 0"
                                class="py-8 text-center text-sm text-muted-foreground"
                            >
                                Pilih minimal satu brand terlebih dahulu untuk melihat produk
                                yang tersedia.
                            </div>
                            <div
                                v-else-if="brandProducts.length === 0"
                                class="py-8 text-center text-sm text-muted-foreground"
                            >
                                Tidak ada produk aktif dari brand terpilih.
                            </div>
                            <div
                                v-else-if="form.product_ids.length === 0"
                                class="rounded-lg border border-dashed py-8 text-center text-sm text-muted-foreground"
                            >
                                Belum ada produk dipilih — klik
                                <span class="font-medium">Pilih Produk</span>
                                untuk membuka daftar.
                            </div>
                            <div v-else class="space-y-2">
                                <div
                                    v-for="id in orderedProductIds"
                                    :key="id"
                                    :class="[
                                        'flex items-center gap-3 rounded-lg border p-2.5',
                                        isPinned(id)
                                            ? 'border-amber-300 bg-amber-50/60'
                                            : 'border-border bg-background',
                                    ]"
                                >
                                    <img
                                        :src="getProduct(id)?.image"
                                        :alt="getProduct(id)?.name"
                                        class="h-10 w-10 shrink-0 rounded-md border bg-muted object-cover"
                                    />
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-medium">
                                            {{ getProduct(id)?.name }}
                                        </p>
                                        <p
                                            class="flex items-center gap-1.5 text-xs text-muted-foreground"
                                        >
                                            <Badge
                                                variant="outline"
                                                class="px-1.5 py-0 text-[10px]"
                                            >
                                                {{ getProduct(id)?.brand }}
                                            </Badge>
                                            {{
                                                fmt(
                                                    getProduct(id)?.min_price ??
                                                        0,
                                                )
                                            }}
                                            <Badge
                                                v-if="
                                                    (getProduct(id)?.stock ??
                                                        0) <= 0
                                                "
                                                variant="destructive"
                                                class="px-1.5 py-0 text-[10px]"
                                                >Stok habis — tidak
                                                tampil</Badge
                                            >
                                        </p>
                                    </div>
                                    <button
                                        type="button"
                                        @click="togglePin(id)"
                                        :title="
                                            isPinned(id)
                                                ? 'Batal pin'
                                                : 'Pin produk ini di posisi paling atas'
                                        "
                                        :class="[
                                            'shrink-0 rounded-md p-1.5 transition-colors',
                                            isPinned(id)
                                                ? 'text-amber-500 hover:bg-amber-100'
                                                : 'text-muted-foreground hover:bg-muted',
                                        ]"
                                    >
                                        <Pin
                                            class="h-4 w-4"
                                            :fill="
                                                isPinned(id)
                                                    ? 'currentColor'
                                                    : 'none'
                                            "
                                        />
                                    </button>
                                    <button
                                        type="button"
                                        @click="removeProduct(id)"
                                        title="Hapus dari pilihan"
                                        class="shrink-0 rounded-md p-1.5 text-muted-foreground transition-colors hover:bg-destructive/10 hover:text-destructive"
                                    >
                                        <X class="h-4 w-4" />
                                    </button>
                                </div>
                                <p
                                    v-if="form.pinned_product_ids.length > 0"
                                    class="text-xs text-amber-600"
                                >
                                    {{ form.pinned_product_ids.length }} produk
                                    di-pin — tampil paling depan di halaman
                                    utama.
                                </p>
                            </div>
                            <p
                                v-if="form.errors.product_ids"
                                class="mt-2 text-xs text-destructive"
                            >
                                {{ form.errors.product_ids }}
                            </p>
                        </CardContent>
                    </Card>

                    <CompatibilityProductPickerModal
                        :open="pickerOpen"
                        title-label="Pilih Produk"
                        :slot-label="selectedBrandNamesLabel || 'Produk'"
                        slot-icon="🏪"
                        :options="pickerOptions"
                        multiple
                        :model-value="form.product_ids"
                        @select="onPickerSelect"
                        @close="pickerOpen = false"
                    />

                    <!-- 3. Banner -->
                    <Card data-tour="lp-partner-brand-form-banner">
                        <CardHeader>
                            <CardTitle
                                class="flex items-center gap-2 text-base"
                            >
                                <Megaphone class="h-4 w-4 text-primary" /> 3.
                                Banner Brand
                            </CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <p class="text-xs text-muted-foreground">
                                Banner ditampilkan di atas grid produk. Semua
                                field opsional — jika kosong, banner tidak
                                ditampilkan.
                            </p>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div class="space-y-1.5">
                                    <Label class="text-xs text-muted-foreground"
                                        >Badge Teks</Label
                                    >
                                    <Input
                                        v-model="form.banner_badge"
                                        placeholder="mis. Koleksi Terbaru 2025"
                                    />
                                    <p
                                        v-if="form.errors.banner_badge"
                                        class="text-xs text-destructive"
                                    >
                                        {{ form.errors.banner_badge }}
                                    </p>
                                </div>
                                <div class="space-y-1.5">
                                    <Label class="text-xs text-muted-foreground"
                                        >Sub-judul Section</Label
                                    >
                                    <Input
                                        v-model="form.banner_subtitle"
                                        placeholder="mis. Republic of Gamers — For Those Who Dare"
                                    />
                                    <p
                                        v-if="form.errors.banner_subtitle"
                                        class="text-xs text-destructive"
                                    >
                                        {{ form.errors.banner_subtitle }}
                                    </p>
                                </div>
                            </div>

                            <div class="space-y-1.5">
                                <Label class="text-xs text-muted-foreground"
                                    >Judul Banner</Label
                                >
                                <Input
                                    v-model="form.banner_title"
                                    placeholder="mis. ASUS ROG STRIX Series Gaming"
                                />
                                <p
                                    v-if="form.errors.banner_title"
                                    class="text-xs text-destructive"
                                >
                                    {{ form.errors.banner_title }}
                                </p>
                            </div>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div class="space-y-1.5">
                                    <Label class="text-xs text-muted-foreground"
                                        >Teks Tombol</Label
                                    >
                                    <Input
                                        v-model="form.banner_cta_text"
                                        placeholder="mis. Eksplorasi Koleksi"
                                    />
                                </div>
                                <div class="space-y-1.5">
                                    <Label class="text-xs text-muted-foreground"
                                        >Link Tombol</Label
                                    >
                                    <Input
                                        v-model="form.banner_cta_link"
                                        placeholder="mis. /shop?brand=asus"
                                    />
                                </div>
                            </div>

                            <!-- Gradient Colors -->
                            <div class="grid grid-cols-2 gap-3">
                                <div class="space-y-1.5">
                                    <Label class="text-xs text-muted-foreground"
                                        >Warna Awal Gradient</Label
                                    >
                                    <div class="flex items-center gap-2">
                                        <input
                                            type="color"
                                            v-model="form.banner_bg_from"
                                            class="h-9 w-12 cursor-pointer rounded-md border border-input p-0.5"
                                        />
                                        <Input
                                            v-model="form.banner_bg_from"
                                            class="font-mono text-xs"
                                        />
                                    </div>
                                </div>
                                <div class="space-y-1.5">
                                    <Label class="text-xs text-muted-foreground"
                                        >Warna Akhir Gradient</Label
                                    >
                                    <div class="flex items-center gap-2">
                                        <input
                                            type="color"
                                            v-model="form.banner_bg_to"
                                            class="h-9 w-12 cursor-pointer rounded-md border border-input p-0.5"
                                        />
                                        <Input
                                            v-model="form.banner_bg_to"
                                            class="font-mono text-xs"
                                        />
                                    </div>
                                </div>
                            </div>
                            <div
                                class="h-4 rounded-md"
                                :style="{ background: bannerGradient }"
                            ></div>

                            <!-- Gambar Banner -->
                            <div class="space-y-1.5">
                                <Label class="text-xs text-muted-foreground"
                                    >Gambar Banner</Label
                                >
                                <div
                                    class="relative overflow-hidden rounded-lg border"
                                    style="min-height: 128px"
                                >
                                    <template v-if="bannerPreview">
                                        <div
                                            class="relative h-40 w-full overflow-hidden"
                                        >
                                            <img
                                                :src="bannerPreview"
                                                alt="Banner preview"
                                                class="absolute inset-0 h-full w-full object-cover"
                                            />
                                            <div
                                                class="absolute inset-0"
                                                style="
                                                    background: linear-gradient(
                                                        to right,
                                                        rgba(10, 20, 60, 0.75)
                                                            0%,
                                                        rgba(10, 20, 60, 0.4)
                                                            60%,
                                                        transparent 100%
                                                    );
                                                "
                                            ></div>
                                            <Button
                                                type="button"
                                                variant="secondary"
                                                size="sm"
                                                class="absolute top-2 right-2 z-10"
                                                @click="removeBannerImage"
                                            >
                                                Ganti
                                            </Button>
                                        </div>
                                    </template>
                                    <template v-else>
                                        <label
                                            for="banner-image-upload"
                                            class="flex h-32 cursor-pointer flex-col items-center justify-center gap-2 bg-muted/20 transition-colors hover:bg-muted/40"
                                        >
                                            <Image
                                                class="h-8 w-8 text-muted-foreground"
                                            />
                                            <span
                                                class="text-xs text-muted-foreground"
                                                >Klik untuk upload gambar</span
                                            >
                                            <input
                                                id="banner-image-upload"
                                                type="file"
                                                class="hidden"
                                                @change="handleBannerImage"
                                                accept="image/jpeg,image/png,image/webp"
                                            />
                                        </label>
                                    </template>
                                </div>
                                <div
                                    class="space-y-0.5 text-[9px] leading-relaxed text-muted-foreground"
                                >
                                    <p>
                                        <span
                                            class="font-semibold text-foreground"
                                            >Format:</span
                                        >
                                        JPG, PNG, WEBP · Maks.
                                        <span class="font-semibold">5 MB</span>
                                    </p>
                                    <p>
                                        <span
                                            class="font-semibold text-foreground"
                                            >Rekomendasi:</span
                                        >
                                        <span class="font-semibold"
                                            >1200×400px</span
                                        >
                                        · min.
                                        <span class="font-semibold"
                                            >800×260px</span
                                        >
                                    </p>
                                </div>
                                <p
                                    v-if="form.errors.banner_image"
                                    class="text-xs text-destructive"
                                >
                                    {{ form.errors.banner_image }}
                                </p>
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <!-- ── Kanan: Status & Waktu ── -->
                <div class="space-y-4">
                    <Card data-tour="lp-partner-brand-form-status">
                        <CardHeader>
                            <CardTitle class="text-base"
                                >Status & Jadwal</CardTitle
                            >
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <div
                                class="flex items-center justify-between rounded-lg border bg-muted/20 p-3"
                            >
                                <div>
                                    <Label class="text-sm font-medium"
                                        >Aktifkan Jadwal</Label
                                    >
                                    <p
                                        class="mt-0.5 text-xs text-muted-foreground"
                                    >
                                        Hanya yang aktif yang akan tampil.
                                    </p>
                                </div>
                                <button
                                    type="button"
                                    role="switch"
                                    :aria-checked="form.is_active"
                                    @click="form.is_active = !form.is_active"
                                    class="relative inline-flex h-5 w-9 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors"
                                    :class="
                                        form.is_active
                                            ? 'bg-primary'
                                            : 'bg-input'
                                    "
                                >
                                    <span
                                        class="pointer-events-none block h-4 w-4 rounded-full bg-white shadow-lg transition-transform"
                                        :class="
                                            form.is_active
                                                ? 'translate-x-4'
                                                : 'translate-x-0'
                                        "
                                    />
                                </button>
                            </div>

                            <div
                                class="flex items-center justify-between text-sm"
                            >
                                <span class="text-muted-foreground"
                                    >Kondisi saat ini</span
                                >
                                <Badge :variant="statusInfo.variant">{{
                                    statusInfo.label
                                }}</Badge>
                            </div>

                            <Separator />

                            <div class="space-y-3">
                                <div class="space-y-1.5">
                                    <Label
                                        class="flex items-center gap-1.5 text-xs font-semibold text-primary"
                                    >
                                        <Calendar class="h-3.5 w-3.5" /> Mulai
                                        Tampil
                                    </Label>
                                    <DatePicker v-model="form.start_date" />
                                    <p
                                        v-if="form.errors.start_date"
                                        class="text-xs text-destructive"
                                    >
                                        {{ form.errors.start_date }}
                                    </p>
                                </div>
                                <div class="space-y-1.5">
                                    <Label
                                        class="flex items-center gap-1.5 text-xs font-semibold text-primary"
                                    >
                                        <Calendar class="h-3.5 w-3.5" />
                                        Berakhir Pada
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

                    <Card>
                        <CardHeader>
                            <CardTitle class="text-base">Ringkasan</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <div
                                class="space-y-2 text-sm text-muted-foreground"
                            >
                                <div class="flex justify-between items-start gap-2">
                                    <span class="shrink-0">Brand</span>
                                    <div class="text-right">
                                        <span class="font-medium text-foreground block">{{
                                            selectedBrandNamesLabel || '-'
                                        }}</span>
                                        <span v-if="isCollab" class="text-[11px] text-primary font-medium">
                                            Event Kolaborasi ({{ form.brand_ids.length }} Brand)
                                        </span>
                                    </div>
                                </div>
                                <div class="flex justify-between">
                                    <span>Produk dipilih</span>
                                    <span class="font-medium text-foreground">{{
                                        form.product_ids.length
                                    }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span>Banner</span>
                                    <span class="font-medium text-foreground">{{
                                        showBanner ? 'Ada' : 'Tidak ada'
                                    }}</span>
                                </div>
                            </div>
                        </CardContent>
                    </Card>
                </div>
            </div>

            <!-- ── Preview Tampilan FE ── -->
            <div class="overflow-hidden rounded-2xl border">
                <div
                    class="flex items-center justify-between border-b bg-muted/30 px-4 py-3"
                >
                    <div class="flex items-center gap-2">
                        <Eye class="h-4 w-4 text-primary" />
                        <span class="text-sm font-semibold"
                            >Preview Tampilan Halaman Depan</span
                        >
                    </div>
                    <div
                        v-if="hiddenReason"
                        class="flex items-center gap-1.5 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-1 text-xs text-amber-700"
                    >
                        <EyeOff class="h-3 w-3" />
                        Tersembunyi: {{ hiddenReason }}
                    </div>
                </div>

                <div
                    class="fe-preview"
                    style="
                        background: #ffffff;
                        padding: 48px 40px;
                        font-family: 'Inter', sans-serif;
                    "
                >
                    <div
                        v-if="form.brand_ids.length === 0"
                        style="
                            text-align: center;
                            padding: 48px 0;
                            color: #64748b;
                            font-size: 14px;
                        "
                    >
                        <div
                            style="
                                font-size: 32px;
                                margin-bottom: 12px;
                                opacity: 0.4;
                            "
                        >
                            🏪
                        </div>
                        Pilih minimal satu brand untuk melihat preview.
                    </div>

                    <template v-else>
                        <!-- Section header -->
                        <div
                            style="
                                display: flex;
                                align-items: flex-end;
                                justify-content: space-between;
                                gap: 24px;
                                margin-bottom: 40px;
                            "
                        >
                            <div>
                                <div
                                    style="
                                        display: inline-flex;
                                        align-items: center;
                                        gap: 8px;
                                        font-size: 11px;
                                        font-weight: 700;
                                        letter-spacing: 0.2em;
                                        text-transform: uppercase;
                                        color: #1e3a8a;
                                        margin-bottom: 12px;
                                    "
                                >
                                    <span
                                        style="
                                            width: 6px;
                                            height: 6px;
                                            background: #f97316;
                                            border-radius: 50%;
                                            flex-shrink: 0;
                                            display: inline-block;
                                        "
                                    ></span>
                                    {{ isCollab ? 'Event Kolaborasi' : 'Partner Brand' }}
                                </div>
                                <h2
                                    style="
                                        font-size: 2rem;
                                        font-weight: 800;
                                        color: #0f172a;
                                        line-height: 1.25;
                                        text-transform: uppercase;
                                        letter-spacing: -0.025em;
                                        margin: 0 0 16px;
                                    "
                                >
                                    {{ sectionTitleParts.head }}
                                    <span style="color: #1e3a8a">{{
                                        sectionTitleParts.accent
                                    }}</span>
                                </h2>
                                <p
                                    v-if="form.banner_subtitle"
                                    style="
                                        font-size: 1rem;
                                        color: #64748b;
                                        line-height: 1.625;
                                        max-width: 560px;
                                        margin: 0;
                                    "
                                >
                                    {{ form.banner_subtitle }}
                                </p>
                            </div>
                            <div
                                style="
                                    font-size: 13px;
                                    color: #1e3a8a;
                                    font-weight: 600;
                                    white-space: nowrap;
                                "
                            >
                                Lihat Semua Produk {{ selectedBrandNamesLabel }} →
                            </div>
                        </div>

                        <!-- Banner (gambar jika ada, fallback gradient) -->
                        <div
                            v-if="showBanner"
                            :style="
                                bannerPreview
                                    ? {
                                          backgroundImage: `url('${bannerPreview}')`,
                                          backgroundSize: 'cover',
                                          backgroundPosition: 'center',
                                          borderRadius: '24px',
                                          padding: '32px 40px',
                                          display: 'flex',
                                          alignItems: 'center',
                                          overflow: 'hidden',
                                          marginBottom: '32px',
                                          minHeight: '300px',
                                          position: 'relative',
                                      }
                                    : {
                                          background: bannerGradient,
                                          borderRadius: '24px',
                                          padding: '32px 40px',
                                          display: 'flex',
                                          alignItems: 'center',
                                          overflow: 'hidden',
                                          marginBottom: '32px',
                                          minHeight: '180px',
                                          position: 'relative',
                                      }
                            "
                        >
                            <div style="position: relative; z-index: 1">
                                <div
                                    v-if="form.banner_badge"
                                    style="
                                        display: inline-flex;
                                        padding: 3px 8px;
                                        border-radius: 4px;
                                        font-size: 10px;
                                        font-weight: 700;
                                        letter-spacing: 0.1em;
                                        text-transform: uppercase;
                                        color: #fff;
                                        background: #16a34a;
                                        margin-bottom: 12px;
                                    "
                                >
                                    {{ form.banner_badge }}
                                </div>
                                <h3
                                    v-if="form.banner_title"
                                    style="
                                        font-size: 2.25rem;
                                        font-weight: 800;
                                        color: #fff;
                                        text-transform: uppercase;
                                        line-height: 1.2;
                                        margin: 0 0 20px;
                                    "
                                >
                                    {{ form.banner_title }}
                                </h3>
                                <div
                                    v-if="form.banner_cta_text"
                                    style="
                                        display: inline-flex;
                                        background: #f97316;
                                        color: #fff;
                                        padding: 10px 20px;
                                        border-radius: 8px;
                                        font-size: 14px;
                                        font-weight: 600;
                                        text-transform: uppercase;
                                        letter-spacing: 0.05em;
                                    "
                                >
                                    {{ form.banner_cta_text }} →
                                </div>
                            </div>
                        </div>

                        <!-- Product grid — 4 kolom × 2 baris, sama seperti FE -->
                        <div
                            v-if="previewProductIds.length > 0"
                            style="
                                display: grid;
                                grid-template-columns: repeat(4, 1fr);
                                gap: 20px;
                            "
                        >
                            <div v-for="id in previewProductIds" :key="id">
                                <div
                                    style="
                                        background: #fff;
                                        border: 1px solid #e2e8f0;
                                        border-radius: 12px;
                                        overflow: hidden;
                                    "
                                >
                                    <img
                                        :src="
                                            getProduct(id)?.image ??
                                            '/images/default.jpg'
                                        "
                                        style="
                                            width: 100%;
                                            aspect-ratio: 4/3;
                                            object-fit: contain;
                                            padding: 16px;
                                            background: #f8fafc;
                                        "
                                    />
                                    <div style="padding: 16px">
                                        <div
                                            style="
                                                font-size: 11px;
                                                font-weight: 700;
                                                color: #1e3a8a;
                                                text-transform: uppercase;
                                            "
                                        >
                                            {{ getProduct(id)?.brand || selectedBrandNamesLabel }}
                                        </div>
                                        <div
                                            style="
                                                font-size: 14px;
                                                font-weight: 600;
                                                margin-top: 4px;
                                            "
                                        >
                                            {{ getProduct(id)?.name }}
                                        </div>
                                        <div
                                            style="
                                                font-size: 18px;
                                                font-weight: 700;
                                                margin-top: 12px;
                                            "
                                        >
                                            {{
                                                fmt(
                                                    getProduct(id)?.min_price ??
                                                        0,
                                                )
                                            }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div
                            v-else
                            style="
                                text-align: center;
                                padding: 32px 0;
                                color: #94a3b8;
                                font-size: 13px;
                                border: 2px dashed #e2e8f0;
                                border-radius: 12px;
                            "
                        >
                            {{
                                form.product_ids.length > 0
                                    ? 'Semua produk yang dipilih stoknya habis — section ini tidak akan tampil.'
                                    : 'Belum ada produk dipilih — grid produk akan tampil di sini'
                            }}
                        </div>
                        <div
                            v-if="previewProductIds.length > 0"
                            style="margin: 12px 0 0; font-size: 12px"
                        >
                            <p v-if="outOfStockCount > 0" style="color: #b45309; margin: 0">
                                {{ outOfStockCount }} produk disembunyikan
                                karena stok habis.
                            </p>
                            <p
                                v-if="rotatingCount > 0"
                                style="color: #64748b; margin: 4px 0 0"
                            >
                                Halaman depan hanya memuat 8 produk.
                                {{ rotatingCount }} produk sisanya bergantian
                                tampil secara acak setiap halaman dimuat —
                                produk yang di-pin selalu dapat tempat.
                            </p>
                        </div>
                    </template>
                </div>
            </div>
        </form>
    </AppLayout>
</template>
