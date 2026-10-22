<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import SelectTags from '@/components/ui/select-tags/SelectTags.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head } from '@inertiajs/vue3';
import axios from 'axios';
import { Download, ExternalLink, Loader2, RefreshCw } from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import { route } from 'ziggy-js';

const props = defineProps<{
    categories: { id: string; name: string }[];
    brands: { id: string; name: string }[];
    discounts: { id: string; title: string; start_date: string; end_date: string; is_active: boolean }[];
    storeName: string;
}>();

const form = reactive({
    theme: 'klasik' as 'klasik' | 'promo' | 'minimal',
    title: 'Katalog Produk',
    category_ids: [] as string[],
    brand_ids: [] as string[],
    discount_ids: [] as string[],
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
    cover: true,
});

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
    { key: 'group_category', label: 'Kelompokkan per kategori' },
    { key: 'cover', label: 'Halaman sampul' },
    { key: 'include_inactive', label: 'Ikutkan produk nonaktif' },
] as const;

const categoryOptions = computed(() =>
    props.categories.map((c) => ({ value: String(c.id), label: c.name })),
);
const fmtDate = (d: string) =>
    new Date(d).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
const discountStatus = (d: (typeof props.discounts)[number]) => {
    const today = new Date().toISOString().slice(0, 10);
    if (!d.is_active) return 'nonaktif';
    if (d.start_date.slice(0, 10) > today) return 'belum mulai';
    if (d.end_date.slice(0, 10) < today) return 'selesai';
    return 'aktif';
};
const discountOptions = computed(() =>
    props.discounts.map((d) => ({
        value: String(d.id),
        label: `${d.title} (${fmtDate(d.start_date)} - ${fmtDate(d.end_date)}, ${discountStatus(d)})`,
    })),
);
const brandOptions = computed(() =>
    props.brands.map((b) => ({ value: String(b.id), label: b.name })),
);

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
        return `${what} terlalu lama dibuat. Persempit filter kategori, brand, atau diskon lalu coba lagi.`;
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
                Persempit dengan filter kategori, brand, atau diskon{{ form.layout === 'table' ? '' : ', atau pakai tata letak Tabel harga' }}.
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
                            <div class="space-y-1.5">
                                <Label>Kategori</Label>
                                <SelectTags
                                    v-model="form.category_ids"
                                    :options="categoryOptions"
                                    placeholder="Semua kategori"
                                    empty-text="Kategori tidak ditemukan."
                                />
                            </div>
                            <div class="space-y-1.5">
                                <Label>Brand</Label>
                                <SelectTags
                                    v-model="form.brand_ids"
                                    :options="brandOptions"
                                    placeholder="Semua brand"
                                    empty-text="Brand tidak ditemukan."
                                />
                            </div>
                            <div class="space-y-1.5">
                                <Label>Diskon</Label>
                                <SelectTags
                                    v-model="form.discount_ids"
                                    :options="discountOptions"
                                    placeholder="Semua produk, tanpa filter diskon"
                                    empty-text="Belum ada diskon."
                                />
                                <p class="text-xs text-muted-foreground">
                                    Isi untuk katalog promo: hanya produk dan varian yang ikut diskon terpilih, dengan harga dari diskon itu
                                    (juga untuk diskon yang belum mulai).
                                </p>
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
    </AppLayout>
</template>
