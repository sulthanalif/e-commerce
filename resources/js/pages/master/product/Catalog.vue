<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import AppLayout from '@/layouts/AppLayout.vue';
import CompatibilityProductPickerModal from '@/components/pc-builder/CompatibilityProductPickerModal.vue';
import { Head, router } from '@inertiajs/vue3';
import axios from 'axios';
import { Check, Download, ExternalLink, FolderOpen, Loader2, Plus, RefreshCw, Search, X } from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import { route } from 'ziggy-js';

type CatalogProduct = {
    id: string;
    name: string;
    product_code: string | null;
    category_id: string;
    brand_id: string | null;
    is_active: boolean;
    category_name: string;
    brand_name: string | null;
    image: string | null;
};

const props = defineProps<{
    categories: { id: string; name: string; products_count: number }[];
    brands: { id: string; name: string; products_count: number }[];
    discounts: { id: string; title: string; start_date: string; end_date: string; is_active: boolean; items_count: number }[];
    storeName: string;
    storeContact: { wa: string; phone: string; email: string; address: string };
    products?: CatalogProduct[];
}>();

const form = reactive({
    theme: 'klasik' as 'klasik' | 'promo' | 'minimal',
    title: 'Katalog Produk',
    category_ids: [] as string[],
    brand_ids: [] as string[],
    discount_ids: [] as string[],
    product_ids: [] as string[],
    include_inactive: false,
    stock: 'hide' as 'hide' | 'label' | 'show',
    paper: 'a4',
    orientation: 'portrait' as 'portrait' | 'landscape',
    layout: 'grid3',
    sort: 'name',
    group_category: true,
    show_price: true,
    show_discount: true,
    show_variants: true,
    show_desc: false,
    show_code: false,
    show_qr: true,
    cover: true,
    // Isian awal kontak toko. Dikosongkan = baris itu tidak dicetak.
    contact_wa: props.storeContact.wa,
    contact_phone: props.storeContact.phone,
    contact_email: props.storeContact.email,
    contact_address: props.storeContact.address,
});

const contactFields = [
    { key: 'contact_wa', label: 'WhatsApp', type: 'tel', inputmode: 'tel', max: 30, wide: false },
    { key: 'contact_phone', label: 'Telepon', type: 'tel', inputmode: 'tel', max: 30, wide: false },
    { key: 'contact_email', label: 'Email', type: 'email', inputmode: 'email', max: 100, wide: true },
    { key: 'contact_address', label: 'Alamat', type: 'text', inputmode: 'text', max: 200, wide: true },
] as const;
const contactChanged = computed(() =>
    contactFields.some((f) => form[f.key] !== props.storeContact[f.key.replace('contact_', '') as keyof typeof props.storeContact]),
);
const resetContact = () => {
    form.contact_wa = props.storeContact.wa;
    form.contact_phone = props.storeContact.phone;
    form.contact_email = props.storeContact.email;
    form.contact_address = props.storeContact.address;
};

// Miniatur sampul tiap tema: warna sama dengan resources/views/product-catalog.blade.php
const themeOptions = [
    { value: 'klasik', label: 'Klasik Navy', hint: 'Untuk perkenalan toko', top: '#1E3A8A', bottom: '#1E3A8A', bar: '#F97316' },
    { value: 'promo', label: 'Promo Oranye', hint: 'Untuk event diskon', top: '#FFFFFF', bottom: '#EA6C0A', bar: '#EA6C0A' },
    { value: 'minimal', label: 'Hemat Tinta', hint: 'Untuk cetak di kantor', top: '#FFFFFF', bottom: '#FFFFFF', bar: '#1E3A8A' },
] as const;

const stockOptions = [
    { value: 'hide', label: 'Sembunyikan' },
    { value: 'label', label: 'Tampilkan, beri label "Stok Habis"' },
    { value: 'show', label: 'Tampilkan tanpa label' },
];
const layoutOptions = [
    { value: 'grid2', label: '2 kolom' },
    { value: 'grid3', label: '3 kolom' },
    { value: 'grid4', label: '4 kolom' },
    { value: 'table', label: 'Tabel harga' },
];
const orientationOptions = [
    { value: 'portrait', label: 'Portrait' },
    { value: 'landscape', label: 'Landscape' },
];
const contentToggles = [
    { key: 'show_price', label: 'Harga' },
    { key: 'show_discount', label: 'Harga diskon (harga coret dan persen)' },
    { key: 'show_variants', label: 'Daftar varian' },
    { key: 'show_desc', label: 'Deskripsi singkat' },
    { key: 'show_code', label: 'Kode produk' },
    { key: 'show_qr', label: 'QR code ke halaman produk' },
    { key: 'group_category', label: 'Kelompokkan per kategori' },
    { key: 'cover', label: 'Halaman sampul' },
    { key: 'include_inactive', label: 'Ikutkan produk nonaktif' },
] as const;

const fmtDate = (d: string) =>
    new Date(d).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
const discountStatus = (d: (typeof props.discounts)[number]) => {
    const today = new Date().toISOString().slice(0, 10);
    if (!d.is_active) return 'nonaktif';
    if (d.start_date.slice(0, 10) > today) return 'belum mulai';
    if (d.end_date.slice(0, 10) < today) return 'selesai';
    return 'aktif';
};

// Filter kategori/brand/diskon dipilih lewat modal, alurnya sama dengan picker produk
// di kompatibilitas: tiap klik langsung tersimpan, jadi menutup modal tidak menghilangkan pilihan.
type PickerKey = 'category_ids' | 'brand_ids' | 'discount_ids';
type PickerItem = { id: string; name: string; meta: string };
const pickers = computed(() => [
    {
        key: 'category_ids' as PickerKey,
        label: 'Kategori',
        noun: 'kategori',
        desc: 'Hanya produk dari kategori terpilih yang masuk katalog.',
        empty: 'Semua kategori ikut.',
        items: props.categories.map((c) => ({ id: String(c.id), name: c.name, meta: `${c.products_count} produk` })),
    },
    {
        key: 'brand_ids' as PickerKey,
        label: 'Brand',
        noun: 'brand',
        desc: 'Hanya produk dari brand terpilih yang masuk katalog.',
        empty: 'Semua brand ikut.',
        items: props.brands.map((b) => ({ id: String(b.id), name: b.name, meta: `${b.products_count} produk` })),
    },
    {
        key: 'discount_ids' as PickerKey,
        label: 'Diskon',
        noun: 'diskon',
        desc: 'Hanya produk dan varian yang ikut diskon terpilih, dengan harga dari diskon itu (juga untuk diskon yang belum mulai).',
        empty: 'Semua produk, tanpa filter diskon.',
        items: props.discounts.map((d) => ({
            id: String(d.id),
            name: d.title,
            meta: `${fmtDate(d.start_date)} - ${fmtDate(d.end_date)} · ${discountStatus(d)} · ${d.items_count} item`,
        })),
    },
]);
const pickerKey = ref<PickerKey | null>(null);
const picker = computed(() => pickers.value.find((p) => p.key === pickerKey.value));
const pickerQuery = ref('');
const itemName = (key: PickerKey, id: string) => pickers.value.find((p) => p.key === key)?.items.find((i) => i.id === id)?.name ?? id;
const filteredItems = computed<PickerItem[]>(() => {
    const q = pickerQuery.value.toLowerCase().trim();
    return (picker.value?.items ?? []).filter((i) => !q || i.name.toLowerCase().includes(q));
});

// Lazy render: modal dan daftar terpilih hanya merender sebagian, bertambah saat di-scroll ke bawah
const PAGE = 30;
const pickerVisible = ref(PAGE);
watch([pickerKey, pickerQuery], () => (pickerVisible.value = PAGE));
const onPickerScroll = (e: Event) => {
    const el = e.target as HTMLElement;
    if (el.scrollTop + el.clientHeight >= el.scrollHeight - 48) pickerVisible.value += PAGE;
};

// Pilih produk tertentu. Daftar produk baru diambil saat modal pertama kali dibuka.
const productModal = ref(false);
const productsLoading = ref(false);
const productById = computed(() => new Map((props.products ?? []).map((p) => [String(p.id), p])));
// Hanya produk yang lolos filter kategori/brand/status, supaya pilihan tidak bentrok dengan filter itu
const productOptions = computed(() =>
    (props.products ?? [])
        .filter(
            (p) =>
                (form.include_inactive || p.is_active) &&
                (!form.category_ids.length || form.category_ids.includes(String(p.category_id))) &&
                (!form.brand_ids.length || form.brand_ids.includes(String(p.brand_id))),
        )
        .map((p) => ({ ...p, id: String(p.id) })),
);
const openProductPicker = () => {
    if (props.products) return (productModal.value = true);
    productsLoading.value = true;
    router.reload({
        only: ['products'],
        onSuccess: () => (productModal.value = true),
        onFinish: () => (productsLoading.value = false),
    });
};
// Filter berubah: buang produk terpilih yang sudah tidak masuk cakupan
watch(productOptions, (opts) => {
    if (!props.products || !form.product_ids.length) return;
    const ok = new Set(opts.map((p) => p.id));
    if (form.product_ids.some((id) => !ok.has(id))) form.product_ids = form.product_ids.filter((id) => ok.has(id));
});
const selectedVisible = ref(PAGE);
const onSelectedScroll = (e: Event) => {
    const el = e.target as HTMLElement;
    if (el.scrollTop + el.clientHeight >= el.scrollHeight - 48) selectedVisible.value += PAGE;
};
const toggleItem = (key: PickerKey, id: string) => {
    const i = form[key].indexOf(id);
    if (i > -1) form[key].splice(i, 1);
    else form[key].push(id);
};
const selectAllFiltered = () => {
    if (pickerKey.value) form[pickerKey.value] = [...new Set([...form[pickerKey.value], ...filteredItems.value.map((i) => i.id)])];
};
const clearFiltered = () => {
    if (!pickerKey.value) return;
    const ids = new Set(filteredItems.value.map((i) => i.id));
    form[pickerKey.value] = form[pickerKey.value].filter((id) => !ids.has(id));
};
const pickerOpen = computed({
    get: () => pickerKey.value !== null,
    set: (v) => !v && (pickerKey.value = null),
});
const openPicker = (key: PickerKey) => {
    pickerQuery.value = '';
    pickerKey.value = key;
};

// Laravel membaca boolean dari '1'/'0'; array dikirim sebagai key[]=...
const params = () => {
    const p = new URLSearchParams();
    for (const [k, v] of Object.entries(form)) {
        if (Array.isArray(v)) v.forEach((x) => p.append(`${k}[]`, x));
        else if (typeof v === 'boolean') p.append(k, v ? '1' : '0');
        else p.append(k, String(v));
    }
    return p;
};

const previewUrl = ref<string | null>(null);
const previewState = ref<'loading' | 'ready' | 'error'>('loading');
const previewError = ref('');
const total = ref<number | null>(null); // null = belum diketahui
const shown = ref(0);
const maxProducts = ref(0); // batas produk per file dari server
const tooMany = computed(() => total.value !== null && maxProducts.value > 0 && total.value > maxProducts.value);
let controller: AbortController | null = null;

const loadPreview = async () => {
    controller?.abort();
    controller = new AbortController();
    previewState.value = 'loading';
    try {
        const res = await axios.get(route('master.products.catalog.preview'), {
            params: params(),
            responseType: 'blob',
            signal: controller.signal,
            timeout: 90_000,
        });
        total.value = Number(res.headers['x-catalog-total'] ?? 0);
        shown.value = Number(res.headers['x-catalog-shown'] ?? 0);
        maxProducts.value = Number(res.headers['x-catalog-max'] ?? 0);
        if (previewUrl.value) URL.revokeObjectURL(previewUrl.value);
        previewUrl.value = URL.createObjectURL(res.data);
        previewState.value = 'ready';
    } catch (e) {
        if (axios.isCancel(e)) return;
        previewError.value = await errorMessage(e, 'Preview');
        previewState.value = 'error';
    }
};

// Respons error berupa blob karena responseType 'blob'; ambil pesan validasinya.
const errorMessage = async (e: unknown, what: 'Preview' | 'PDF') => {
    const data = axios.isAxiosError(e) ? e.response?.data : null;
    if (data instanceof Blob) {
        try {
            const json = JSON.parse(await data.text());
            return json.message ?? `${what} gagal dibuat.`;
        } catch {
            /* bukan JSON */
        }
    }
    if (axios.isAxiosError(e) && e.code === 'ECONNABORTED') {
        return `${what} terlalu lama dibuat. Persempit filter atau pilih produk tertentu lalu coba lagi.`;
    }
    if (axios.isAxiosError(e) && (e.response?.status ?? 0) >= 500) {
        return `${what} gagal dibuat di server. Coba persempit filter, lalu ulangi.`;
    }
    return `${what} gagal dibuat. Periksa koneksi lalu coba lagi.`;
};

let timer: ReturnType<typeof setTimeout>;
watch(
    form,
    () => {
        clearTimeout(timer);
        timer = setTimeout(loadPreview, 600);
    },
    { deep: true },
);
onMounted(loadPreview);
onBeforeUnmount(() => {
    clearTimeout(timer);
    controller?.abort();
    if (previewUrl.value) URL.revokeObjectURL(previewUrl.value);
});

const downloading = ref(false);
const downloadError = ref('');
const download = async () => {
    downloading.value = true;
    downloadError.value = '';
    try {
        const res = await axios.get(route('master.products.catalog.download'), {
            params: params(),
            responseType: 'blob',
            timeout: 330_000,
        });
        const name =
            /filename="?([^";]+)"?/.exec(res.headers['content-disposition'] ?? '')?.[1] ??
            'Katalog.pdf';
        const url = URL.createObjectURL(res.data);
        const a = document.createElement('a');
        a.href = url;
        a.download = name;
        a.click();
        URL.revokeObjectURL(url);
    } catch (e) {
        downloadError.value = await errorMessage(e, 'PDF');
    } finally {
        downloading.value = false;
    }
};

const breadcrumbs = [
    { title: 'Master Produk', href: route('master.products.index') },
    { title: 'Generate Katalog', href: '#' },
];
</script>

<template>
    <Head title="Generate Katalog" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="space-y-4 p-4 sm:p-6">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="text-2xl font-bold tracking-tight">Generate Katalog</h2>
                    <p class="text-sm text-muted-foreground">
                        Atur isi katalog PDF {{ storeName }}. Preview diperbarui otomatis setiap pengaturan berubah.
                    </p>
                </div>
                <Button
                    class="min-h-11 gap-2"
                    :disabled="downloading || !total || tooMany"
                    @click="download"
                >
                    <Loader2 v-if="downloading" class="h-4 w-4 animate-spin" />
                    <Download v-else class="h-4 w-4" />
                    {{ downloading ? 'Membuat PDF...' : total === null ? 'Download PDF' : `Download PDF (${total} produk)` }}
                </Button>
            </div>
            <p v-if="tooMany" role="status" class="rounded-md border border-amber-300 bg-amber-50 px-3 py-2 text-sm text-amber-900">
                Katalog ini berisi {{ total }} produk, maksimal {{ maxProducts }} produk per file
                {{ form.layout === 'table' ? 'untuk tabel harga' : 'untuk tata letak bergambar' }}.
                Persempit dengan filter kategori, brand, diskon, atau pilih produk tertentu{{ form.layout === 'table' ? '' : ', atau pakai tata letak Tabel harga' }}.
            </p>
            <p v-if="downloadError" role="alert" class="text-sm text-destructive">
                {{ downloadError }}
            </p>

            <div class="grid gap-4 lg:grid-cols-[minmax(0,380px)_minmax(0,1fr)]">
                <!-- Pengaturan -->
                <div class="space-y-4">
                    <Card>
                        <CardHeader class="pb-3"><CardTitle class="text-base">Tema</CardTitle></CardHeader>
                        <CardContent>
                            <fieldset class="grid grid-cols-3 gap-2">
                                <legend class="sr-only">Tema katalog</legend>
                                <label
                                    v-for="t in themeOptions"
                                    :key="t.value"
                                    class="flex min-w-0 cursor-pointer flex-col gap-2 rounded-md border p-2 text-xs [overflow-wrap:anywhere] has-[:checked]:border-primary has-[:checked]:bg-primary/5 has-[:checked]:ring-1 has-[:checked]:ring-primary has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-ring"
                                >
                                    <input v-model="form.theme" type="radio" name="theme" :value="t.value" class="sr-only" />
                                    <span
                                        aria-hidden="true"
                                        class="relative block aspect-[3/4] overflow-hidden rounded border"
                                        :style="{ background: `linear-gradient(${t.top} 50%, ${t.bottom} 50%)` }"
                                    >
                                        <span class="absolute left-[14%] top-[30%] h-[4%] w-[30%] rounded-full" :style="{ background: t.bar }" />
                                        <span
                                            class="absolute left-[14%] top-[38%] h-[7%] w-[60%] rounded-sm"
                                            :style="{ background: t.value === 'klasik' ? '#FFFFFF' : '#1E3A8A' }"
                                        />
                                    </span>
                                    <span class="font-medium leading-tight">{{ t.label }}</span>
                                    <span class="leading-tight text-muted-foreground">{{ t.hint }}</span>
                                </label>
                            </fieldset>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader class="pb-3"><CardTitle class="text-base">Produk</CardTitle></CardHeader>
                        <CardContent class="space-y-4">
                            <div v-for="p in pickers" :key="p.key" class="space-y-1.5">
                                <Label>{{ p.label }}</Label>
                                <div v-if="form[p.key].length" class="flex flex-wrap gap-1.5">
                                    <span
                                        v-for="id in form[p.key]"
                                        :key="id"
                                        class="inline-flex items-center gap-1 rounded-md border bg-muted/50 py-0.5 pr-0.5 pl-2 text-xs"
                                    >
                                        {{ itemName(p.key, id) }}
                                        <button
                                            type="button"
                                            class="inline-flex size-6 items-center justify-center rounded text-muted-foreground hover:bg-destructive/10 hover:text-destructive"
                                            :aria-label="`Hapus ${itemName(p.key, id)}`"
                                            @click="toggleItem(p.key, id)"
                                        >
                                            <X class="h-3.5 w-3.5" />
                                        </button>
                                    </span>
                                </div>
                                <p v-else class="text-xs text-muted-foreground">{{ p.empty }}</p>
                                <Button
                                    type="button"
                                    variant="outline"
                                    class="min-h-11 w-full gap-2 border-dashed"
                                    :disabled="!p.items.length"
                                    @click="openPicker(p.key)"
                                >
                                    <Plus class="h-4 w-4" />
                                    {{ !p.items.length ? `Belum ada ${p.noun}` : form[p.key].length ? `Ubah ${p.noun}` : `Pilih ${p.noun}` }}
                                </Button>
                            </div>
                            <fieldset class="space-y-2">
                                <legend class="mb-1.5 text-sm font-medium">Produk dengan stok kosong</legend>
                                <label
                                    v-for="o in stockOptions"
                                    :key="o.value"
                                    class="flex min-h-11 cursor-pointer items-center gap-3 rounded-md border px-3 text-sm has-[:checked]:border-primary has-[:checked]:bg-primary/5 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-ring"
                                >
                                    <input
                                        v-model="form.stock"
                                        type="radio"
                                        name="stock"
                                        :value="o.value"
                                        class="accent-[var(--primary)]"
                                    />
                                    {{ o.label }}
                                </label>
                            </fieldset>
                            <div class="space-y-1.5">
                                <Label>Produk terpilih</Label>
                                <template v-if="form.product_ids.length">
                                    <ul
                                        class="max-h-64 divide-y overflow-y-auto rounded-md border"
                                        @scroll="onSelectedScroll"
                                    >
                                        <li
                                            v-for="id in form.product_ids.slice(0, selectedVisible)"
                                            :key="id"
                                            class="flex items-center gap-2 py-1 pr-1 pl-3 text-sm"
                                        >
                                            <span class="min-w-0 flex-1">
                                                <span class="block truncate">{{ productById.get(id)?.name ?? id }}</span>
                                                <span class="block truncate text-xs text-muted-foreground">
                                                    {{ productById.get(id)?.product_code || '-' }} · {{ productById.get(id)?.category_name }}
                                                </span>
                                            </span>
                                            <button
                                                type="button"
                                                class="inline-flex size-9 shrink-0 items-center justify-center rounded text-muted-foreground hover:bg-destructive/10 hover:text-destructive"
                                                :aria-label="`Hapus ${productById.get(id)?.name ?? 'produk'}`"
                                                @click="form.product_ids.splice(form.product_ids.indexOf(id), 1)"
                                            >
                                                <X class="h-4 w-4" />
                                            </button>
                                        </li>
                                    </ul>
                                    <p class="text-xs text-muted-foreground">{{ form.product_ids.length }} produk dipilih.</p>
                                </template>
                                <p v-else class="text-xs text-muted-foreground">
                                    Semua produk yang cocok dengan filter di atas ikut. Pilih produk untuk membuat katalog khusus.
                                </p>
                                <Button
                                    type="button"
                                    variant="outline"
                                    class="min-h-11 w-full gap-2 border-dashed"
                                    :disabled="productsLoading"
                                    @click="openProductPicker"
                                >
                                    <Loader2 v-if="productsLoading" class="h-4 w-4 animate-spin" />
                                    <Plus v-else class="h-4 w-4" />
                                    {{ form.product_ids.length ? 'Ubah produk' : 'Pilih produk' }}
                                </Button>
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader class="pb-3"><CardTitle class="text-base">Kertas & tata letak</CardTitle></CardHeader>
                        <CardContent class="space-y-4">
                            <div class="grid grid-cols-2 gap-3">
                                <div class="space-y-1.5">
                                    <Label for="paper">Ukuran kertas</Label>
                                    <Select v-model="form.paper">
                                        <SelectTrigger id="paper" class="min-h-11 w-full"><SelectValue /></SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="a4">A4</SelectItem>
                                            <SelectItem value="folio">F4 / Folio</SelectItem>
                                            <SelectItem value="letter">Letter</SelectItem>
                                            <SelectItem value="a5">A5</SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>
                                <div class="space-y-1.5">
                                    <Label for="sort">Urutkan</Label>
                                    <Select v-model="form.sort">
                                        <SelectTrigger id="sort" class="min-h-11 w-full"><SelectValue /></SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="name">Nama A-Z</SelectItem>
                                            <SelectItem value="price_asc">Harga termurah</SelectItem>
                                            <SelectItem value="price_desc">Harga termahal</SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>
                            </div>
                            <fieldset>
                                <legend class="mb-1.5 text-sm font-medium">Orientasi</legend>
                                <div class="grid grid-cols-2 gap-2">
                                    <label
                                        v-for="o in orientationOptions"
                                        :key="o.value"
                                        class="flex min-h-11 cursor-pointer items-center justify-center rounded-md border text-sm has-[:checked]:border-primary has-[:checked]:bg-primary/5 has-[:checked]:font-medium has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-ring"
                                    >
                                        <input v-model="form.orientation" type="radio" name="orientation" :value="o.value" class="sr-only" />
                                        {{ o.label }}
                                    </label>
                                </div>
                            </fieldset>
                            <fieldset>
                                <legend class="mb-1.5 text-sm font-medium">Tata letak</legend>
                                <div class="grid grid-cols-2 gap-2">
                                    <label
                                        v-for="o in layoutOptions"
                                        :key="o.value"
                                        class="flex min-h-11 cursor-pointer items-center justify-center rounded-md border text-sm has-[:checked]:border-primary has-[:checked]:bg-primary/5 has-[:checked]:font-medium has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-ring"
                                    >
                                        <input v-model="form.layout" type="radio" name="layout" :value="o.value" class="sr-only" />
                                        {{ o.label }}
                                    </label>
                                </div>
                                <p v-if="form.layout === 'table'" class="mt-1.5 text-xs text-muted-foreground">
                                    Tabel harga tidak memuat foto, cocok untuk daftar harga cepat.
                                </p>
                            </fieldset>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader class="pb-3"><CardTitle class="text-base">Isi katalog</CardTitle></CardHeader>
                        <CardContent class="space-y-3">
                            <div class="space-y-1.5">
                                <Label for="title">Judul</Label>
                                <Input id="title" v-model="form.title" maxlength="80" class="min-h-11" />
                            </div>
                            <Label
                                v-for="t in contentToggles"
                                :key="t.key"
                                class="flex min-h-11 cursor-pointer items-center gap-3 font-normal"
                            >
                                <Checkbox
                                    v-model="form[t.key]"
                                    :disabled="t.key === 'show_discount' && !form.show_price"
                                />
                                {{ t.label }}
                            </Label>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader class="pb-3">
                            <CardTitle class="text-base">Kontak di katalog</CardTitle>
                            <p class="text-xs text-muted-foreground">
                                Dicetak di sampul, halaman penutup, dan footer. Ganti dengan kontak sales atau cabang kalau perlu. Kolom yang dikosongkan tidak dicetak.
                            </p>
                        </CardHeader>
                        <CardContent class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div v-for="f in contactFields" :key="f.key" class="min-w-0 space-y-1.5" :class="{ 'sm:col-span-2': f.wide }">
                                <Label :for="f.key">{{ f.label }}</Label>
                                <Input
                                    :id="f.key"
                                    v-model="form[f.key]"
                                    :type="f.type"
                                    :inputmode="f.inputmode"
                                    :maxlength="f.max"
                                    class="min-h-11"
                                />
                            </div>
                            <Button v-if="contactChanged" type="button" variant="outline" class="min-h-11 w-full sm:col-span-2" @click="resetContact">
                                Pakai kontak toko lagi
                            </Button>
                        </CardContent>
                    </Card>
                </div>

                <!-- Preview -->
                <Card class="flex min-h-[70vh] flex-col overflow-hidden lg:sticky lg:top-4 lg:h-[calc(100vh-2rem)]">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b px-4 py-3 text-sm">
                        <span v-if="previewState === 'ready' && total" class="text-muted-foreground">
                            Preview {{ shown }} dari {{ total }} produk. File download berisi semua produk.
                        </span>
                        <span v-else-if="previewState === 'loading'" class="text-muted-foreground">Memuat preview...</span>
                        <span v-else class="text-muted-foreground">Preview</span>
                        <div class="flex items-center gap-1">
                            <!-- Chrome Android tidak bisa menampilkan PDF di iframe -->
                            <Button v-if="previewUrl && previewState === 'ready'" as-child variant="ghost" size="sm" class="min-h-11 gap-2">
                                <a :href="previewUrl" target="_blank" rel="noopener">
                                    <ExternalLink class="h-4 w-4" /> Buka di tab baru
                                </a>
                            </Button>
                            <Button variant="ghost" size="sm" class="min-h-11 gap-2" :disabled="previewState === 'loading'" @click="loadPreview">
                                <RefreshCw class="h-4 w-4" /> Muat ulang
                            </Button>
                        </div>
                    </div>

                    <div class="relative flex-1 bg-muted/40">
                        <div
                            v-if="previewState === 'error'"
                            role="alert"
                            class="flex h-full flex-col items-center justify-center gap-3 p-6 text-center text-sm"
                        >
                            <p class="text-destructive">{{ previewError }}</p>
                            <Button variant="outline" class="min-h-11" @click="loadPreview">Coba lagi</Button>
                        </div>
                        <div
                            v-else-if="previewState === 'ready' && total === 0"
                            class="flex h-full flex-col items-center justify-center gap-1 p-6 text-center text-sm"
                        >
                            <p class="font-medium">Tidak ada produk yang cocok.</p>
                            <p class="text-muted-foreground">Kosongkan filter kategori/brand atau tampilkan produk dengan stok kosong.</p>
                        </div>
                        <template v-else>
                            <iframe
                                v-if="previewUrl"
                                :src="previewUrl"
                                title="Preview katalog PDF"
                                class="absolute inset-0 h-full w-full"
                            />
                            <div
                                v-if="previewState === 'loading'"
                                class="absolute inset-0 flex items-center justify-center bg-background/60"
                            >
                                <Loader2 class="h-6 w-6 animate-spin text-muted-foreground" />
                            </div>
                        </template>
                    </div>
                </Card>
            </div>
        </div>

        <Dialog v-model:open="pickerOpen">
            <DialogContent v-if="picker" class="flex max-h-[88vh] flex-col gap-0 p-0 sm:max-w-3xl">
                <DialogHeader class="border-b px-5 py-4 pr-12 text-left">
                    <DialogTitle>Pilih {{ picker.noun }}</DialogTitle>
                    <DialogDescription>{{ picker.desc }}</DialogDescription>
                </DialogHeader>
                <div class="border-b px-5 py-3">
                    <div class="relative">
                        <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                        <Input v-model="pickerQuery" :placeholder="`Cari ${picker.noun}...`" class="min-h-11 pl-9" :aria-label="`Cari ${picker.noun}`" />
                    </div>
                </div>
                <div class="min-h-0 flex-1 overflow-y-auto p-4" @scroll="onPickerScroll">
                    <div v-if="!filteredItems.length" class="flex flex-col items-center gap-2 py-12 text-sm text-muted-foreground">
                        <FolderOpen class="h-8 w-8 opacity-50" />
                        Tidak ada {{ picker.noun }} yang cocok.
                    </div>
                    <div v-else class="grid grid-cols-1 gap-2 sm:grid-cols-2 md:grid-cols-3">
                        <button
                            v-for="item in filteredItems.slice(0, pickerVisible)"
                            :key="item.id"
                            type="button"
                            :aria-pressed="form[picker.key].includes(item.id)"
                            class="flex min-h-14 items-center gap-3 rounded-lg border px-3 py-2 text-left transition-colors hover:border-primary focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                            :class="form[picker.key].includes(item.id) ? 'border-primary bg-primary/5' : 'bg-background'"
                            @click="toggleItem(picker.key, item.id)"
                        >
                            <span
                                class="flex size-5 shrink-0 items-center justify-center rounded border"
                                :class="form[picker.key].includes(item.id) ? 'border-primary bg-primary text-primary-foreground' : 'border-input'"
                            >
                                <Check v-if="form[picker.key].includes(item.id)" class="h-3.5 w-3.5" />
                            </span>
                            <span class="min-w-0">
                                <span class="block truncate text-sm font-medium">{{ item.name }}</span>
                                <span class="block text-xs text-muted-foreground">{{ item.meta }}</span>
                            </span>
                        </button>
                    </div>
                </div>
                <DialogFooter class="flex-row flex-wrap items-center justify-between gap-2 border-t px-5 py-3 sm:justify-between">
                    <div class="flex flex-wrap items-center gap-2 text-sm">
                        <span class="text-muted-foreground"><b class="text-foreground">{{ form[picker.key].length }}</b> dipilih</span>
                        <Button type="button" variant="ghost" size="sm" class="min-h-11" @click="selectAllFiltered">
                            Pilih semua ({{ filteredItems.length }})
                        </Button>
                        <Button type="button" variant="ghost" size="sm" class="min-h-11 text-destructive" @click="clearFiltered">
                            Hapus semua
                        </Button>
                    </div>
                    <Button type="button" class="min-h-11" @click="pickerOpen = false">Selesai</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <CompatibilityProductPickerModal
            :open="productModal"
            title-label="Katalog"
            slot-label="Pilih produk"
            slot-icon=""
            :options="productOptions"
            multiple
            :model-value="form.product_ids"
            @select="(ids) => (form.product_ids = Array.isArray(ids) ? ids : [ids])"
            @close="productModal = false"
        />
    </AppLayout>
</template>
