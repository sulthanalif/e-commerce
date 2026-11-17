<script setup lang="ts">
import TagInput from '@/components/forms/TagInput.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import SelectTags from '@/components/ui/select-tags/SelectTags.vue';
import ComboBox from '@/components/ui/combo-box/ComboBox.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import TiptapEditor from '@/components/ui/tiptap/TiptapEditor.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import axios from 'axios';
import {
    ArrowLeft,
    ChevronDown,
    ChevronUp,
    Image as ImageIcon,
    Plus,
    RefreshCw,
    Save,
    Trash,
    Upload,
    X,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { route } from 'ziggy-js';

interface ProductImage {
    id: string;
    image_path: string;
    url: string | null;
    order: number;
}
interface SpecRow {
    label: string;
    value: string;
}
interface SpecSection {
    section: string;
    rows: SpecRow[];
}
interface GameEntry {
    game: string;
    image: string;
    fps: {
        '1080p'?: number | null;
        '1440p'?: number | null;
        '4k'?: number | null;
    };
}
interface AppEntry {
    app: string;
    image: string;
    level: string;
}
interface PerformanceData {
    gaming: GameEntry[];
    office: AppEntry[];
    editing: AppEntry[];
}

interface BulkProduct {
    id: string;
    product_code: string | null;
    online_code: string | null;
    name: string;
    category_id: string;
    brand_id: string | null;
    extra_category_ids: string[];
    extra_brand_ids: string[];
    short_description: string;
    description: string;
    warranty: string;
    tags: string[];
    is_active: boolean;
    images: ProductImage[];
    specifications: SpecSection[];
    performance_data: PerformanceData;
    attributes: { name: string; values: string[] }[];
}

const props = defineProps<{
    products: BulkProduct[];
    categories: { id: string; name: string }[];
    brands: { id: string; name: string }[];
    existingTags: string[];
    fields?: string[];
    uniform?: boolean;
}>();

const hasField = (fieldKey: string): boolean => {
    if (!props.fields || props.fields.length === 0) return true;
    return props.fields.includes(fieldKey);
};

const hasInfoDasar = computed(() => {
    return (
        hasField('name') ||
        hasField('product_code') ||
        hasField('category_id') ||
        hasField('brand_id') ||
        hasField('warranty') ||
        hasField('tags') ||
        hasField('short_description') ||
        hasField('description') ||
        hasField('is_active')
    );
});

const gridColsClass = (fields: boolean[]) => {
    const count = fields.filter(Boolean).length;
    if (count === 3) return 'md:grid-cols-3';
    if (count === 2) return 'md:grid-cols-2';
    return 'md:grid-cols-1';
};

const deepClone = <T,>(v: T): T => JSON.parse(JSON.stringify(v));

const rows = ref<BulkProduct[]>(
    props.products.map((p) => ({
        ...p,
        images: [...p.images],
        tags: [...(p.tags ?? [])],
        extra_category_ids: [...(p.extra_category_ids ?? [])],
        extra_brand_ids: [...(p.extra_brand_ids ?? [])],
        specifications: deepClone(p.specifications ?? []),
        performance_data: deepClone(
            p.performance_data ?? { gaming: [], office: [], editing: [] },
        ),
        attributes: deepClone(p.attributes ?? []),
    })),
);

// ── Mode "samakan" ────────────────────────────────────────
// Satu baris virtual dengan bentuk yang sama seperti produk, supaya template
// kartu di bawah bisa dipakai ulang apa adanya.
const UNIFORM_ID = '__uniform__';
const uniformRow = ref<BulkProduct>({
    id: UNIFORM_ID,
    product_code: null,
    online_code: null,
    name: '',
    category_id: '',
    brand_id: null,
    extra_category_ids: [],
    extra_brand_ids: [],
    short_description: '',
    description: '',
    warranty: '',
    tags: [],
    is_active: true,
    images: [],
    specifications: [],
    performance_data: { gaming: [], office: [], editing: [] },
    attributes: [],
});
const cards = computed(() => (props.uniform ? [uniformRow.value] : rows.value));
// Kategori not-null di DB, jadi kalau kolomnya dipilih harus terisi.
const uniformReady = computed(
    () => !hasField('category_id') || !!uniformRow.value.category_id,
);

// ── Accordion ─────────────────────────────────────────────
const expanded = ref<Set<string>>(
    new Set([UNIFORM_ID, ...props.products.map((p) => p.id)]),
);
const toggle = (id: string) =>
    expanded.value.has(id) ? expanded.value.delete(id) : expanded.value.add(id);
const expandAll = () => rows.value.forEach((p) => expanded.value.add(p.id));
const collapseAll = () => expanded.value.clear();

// ── Category / Brand options ───────────────────────────────
const categoryOptions = computed(() =>
    [...props.categories]
        .sort((a, b) => a.name.localeCompare(b.name))
        .map((c) => ({ value: c.id, label: c.name })),
);
const brandOptions = computed(() =>
    [...props.brands]
        .sort((a, b) => a.name.localeCompare(b.name))
        .map((b) => ({ value: b.id, label: b.name })),
);
const without = (opts: { value: string; label: string }[], id: string | null) =>
    opts.filter((o) => o.value !== id);
const categoryName = (id: string) =>
    props.categories.find((c) => c.id === id)?.name ?? '—';
const brandName = (id: string | null) =>
    props.brands.find((b) => b.id === id)?.name ?? '—';

// ── Save all ──────────────────────────────────────────────
const saving = ref(false);
const error = ref<string | null>(null);

const saveAll = async () => {
    saving.value = true;
    error.value = null;
    try {
        if (props.uniform) {
            const u = uniformRow.value;
            await axios.patch(route('master.products.bulk-set-uniform'), {
                ids: rows.value.map((p) => p.id),
                fields: props.fields ?? [],
                // Backend hanya memakai key yang ada di `fields`.
                values: {
                    category_id: u.category_id,
                    brand_id: u.brand_id || null,
                    extra_category_ids: u.extra_category_ids,
                    extra_brand_ids: u.extra_brand_ids,
                    warranty: u.warranty,
                    tags: u.tags,
                    is_active: u.is_active,
                    short_description: u.short_description,
                    description: u.description,
                    specifications: u.specifications,
                    performance_data: u.performance_data,
                },
            });
            router.visit(route('master.products.index'), { replace: true });
            return;
        }
        await axios.patch(route('master.products.bulk-update'), {
            products: rows.value.map((p) => ({
                id: p.id,
                product_code: p.product_code,
                name: p.name,
                category_id: p.category_id,
                brand_id: p.brand_id || null,
                // Hanya dikirim kalau kolomnya diedit, supaya daftar lama tidak tertimpa.
                ...(hasField('category_id') ? { extra_category_ids: p.extra_category_ids } : {}),
                ...(hasField('brand_id') ? { extra_brand_ids: p.extra_brand_ids } : {}),
                short_description: p.short_description,
                description: p.description,
                warranty: p.warranty,
                tags: p.tags.join(', '),
                is_active: p.is_active,
                specifications: p.specifications,
                performance_data: p.performance_data,
                attribute_names: p.attributes
                    .map((a) => a.name)
                    .filter(Boolean),
            })),
        });
        router.visit(route('master.products.index'), { replace: true });
    } catch (e: any) {
        error.value =
            e?.response?.data?.message ??
            (e?.response?.data?.errors
                ? Object.values(
                      e.response.data.errors as Record<string, string[]>,
                  )
                      .flat()
                      .join(', ')
                : 'Gagal menyimpan perubahan.');
    } finally {
        saving.value = false;
    }
};

// ── Image management (immediate) ──────────────────────────
const imageUploading = ref<Record<string, boolean>>({});

const deleteImage = async (productId: string, imageId: string) => {
    if (!confirm('Hapus gambar ini?')) return;
    try {
        await axios.delete(
            route('master.products.images.delete', { image: imageId }),
        );
        const row = rows.value.find((p) => p.id === productId);
        if (row) row.images = row.images.filter((img) => img.id !== imageId);
    } catch {
        alert('Gagal menghapus gambar.');
    }
};

const uploadImage = async (productId: string, e: Event) => {
    const input = e.target as HTMLInputElement;
    const file = input.files?.[0];
    if (!file) return;
    input.value = '';

    imageUploading.value[productId] = true;
    try {
        const fd = new FormData();
        fd.append('image', file);
        const res = await axios.post(
            route('master.products.images.add', { product: productId }),
            fd,
        );
        const row = rows.value.find((p) => p.id === productId);
        if (row) row.images.push(res.data);
    } catch {
        alert('Gagal mengupload gambar.');
    } finally {
        imageUploading.value[productId] = false;
    }
};

// ── Specifications helpers ─────────────────────────────────
const addSpecSection = (row: BulkProduct) =>
    row.specifications.push({ section: '', rows: [{ label: '', value: '' }] });
const removeSpecSection = (row: BulkProduct, si: number) =>
    row.specifications.splice(si, 1);
const addSpecRow = (row: BulkProduct, si: number) =>
    row.specifications[si].rows.push({ label: '', value: '' });
const removeSpecRow = (row: BulkProduct, si: number, ri: number) =>
    row.specifications[si].rows.splice(ri, 1);

// ── Performance helpers ────────────────────────────────────
const PERF_LEVELS = ['Sangat Lancar', 'Lancar', 'Cukup', 'Berat'];
const perfTab = ref<Record<string, 'gaming' | 'office' | 'editing'>>({});
const getPerfTab = (id: string) => perfTab.value[id] ?? 'gaming';
const setPerfTab = (id: string, tab: 'gaming' | 'office' | 'editing') => {
    perfTab.value[id] = tab;
};

const addGameEntry = (row: BulkProduct) =>
    row.performance_data.gaming.push({
        game: '',
        image: '',
        fps: { '1080p': null, '1440p': null, '4k': null },
    });
const removeGameEntry = (row: BulkProduct, i: number) =>
    row.performance_data.gaming.splice(i, 1);
const addOfficeEntry = (row: BulkProduct) =>
    row.performance_data.office.push({ app: '', image: '', level: 'Lancar' });
const removeOfficeEntry = (row: BulkProduct, i: number) =>
    row.performance_data.office.splice(i, 1);
const addEditingEntry = (row: BulkProduct) =>
    row.performance_data.editing.push({ app: '', image: '', level: 'Lancar' });
const removeEditingEntry = (row: BulkProduct, i: number) =>
    row.performance_data.editing.splice(i, 1);

// ── Attribute helpers ──────────────────────────────────────
const addAttribute = (row: BulkProduct) =>
    row.attributes.push({ name: '', values: [] });
const removeAttribute = (row: BulkProduct, i: number) =>
    row.attributes.splice(i, 1);

const breadcrumbs = [
    { title: 'Master Produk', href: route('master.products.index') },
    { title: 'Edit Massal', href: '#' },
];
</script>

<template>
    <Head title="Edit Massal Produk" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="space-y-5 p-6">
            <!-- Sticky header -->
            <div
                class="sticky top-0 z-20 flex items-center justify-between rounded-xl border bg-white/90 px-5 py-3 shadow-sm backdrop-blur-md"
            >
                <div>
                    <h2 class="text-lg font-bold">
                        {{
                            uniform
                                ? 'Samakan Semua Produk'
                                : 'Edit Massal Produk'
                        }}
                    </h2>
                    <p class="text-xs text-muted-foreground">
                        {{ rows.length }} produk dipilih
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    <template v-if="!uniform">
                        <button
                            type="button"
                            class="text-xs text-muted-foreground underline"
                            @click="expandAll"
                        >
                            Buka Semua
                        </button>
                        <span class="text-muted-foreground">·</span>
                        <button
                            type="button"
                            class="text-xs text-muted-foreground underline"
                            @click="collapseAll"
                        >
                            Tutup Semua
                        </button>
                    </template>
                    <Button
                        variant="outline"
                        size="sm"
                        @click="router.get(route('master.products.index'))"
                    >
                        <ArrowLeft class="mr-1 h-4 w-4" /> Kembali
                    </Button>
                    <Button
                        size="sm"
                        :disabled="saving || (uniform && !uniformReady)"
                        @click="saveAll"
                        class="gap-1.5"
                    >
                        <RefreshCw
                            v-if="saving"
                            class="h-3.5 w-3.5 animate-spin"
                        />
                        <Save v-else class="h-3.5 w-3.5" />
                        {{ saving ? 'Menyimpan...' : 'Simpan Semua' }}
                    </Button>
                </div>
            </div>

            <!-- Error banner -->
            <div
                v-if="error"
                class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700"
            >
                {{ error }}
            </div>

            <!-- Kartu edit: satu per produk, atau satu kartu bersama di mode samakan -->
            <Card
                v-for="row in cards"
                :key="row.id"
                class="overflow-hidden border shadow-sm"
            >
                <!-- Accordion toggle -->
                <CardHeader
                    class="flex flex-row items-center justify-between border-b px-5 py-3 transition-colors"
                    :class="
                        uniform ? '' : 'cursor-pointer hover:bg-muted/30'
                    "
                    @click="uniform || toggle(row.id)"
                >
                    <div v-if="uniform" class="min-w-0">
                        <p class="text-sm font-semibold">
                            Nilai untuk Semua Produk
                        </p>
                        <p class="text-[11px] text-muted-foreground">
                            Diterapkan ke {{ rows.length }} produk terpilih —
                            nilai lama akan ditimpa
                        </p>
                    </div>
                    <div v-else class="flex min-w-0 items-center gap-3">
                        <div
                            :class="[
                                'h-2 w-2 shrink-0 rounded-full',
                                row.is_active ? 'bg-green-500' : 'bg-gray-300',
                            ]"
                        />
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold">
                                {{ row.name }}
                            </p>
                            <p
                                class="font-mono text-[11px] text-muted-foreground"
                            >
                                {{ row.online_code ?? '—' }}
                                <span
                                    v-if="row.product_code"
                                    class="ml-2 text-muted-foreground/60"
                                    >· {{ row.product_code }}</span
                                >
                            </p>
                        </div>
                    </div>
                    <ChevronDown
                        v-if="!uniform && !expanded.has(row.id)"
                        class="h-4 w-4 shrink-0 text-muted-foreground"
                    />
                    <ChevronUp
                        v-else-if="!uniform"
                        class="h-4 w-4 shrink-0 text-muted-foreground"
                    />
                </CardHeader>
                <CardContent v-if="expanded.has(row.id)" class="space-y-6 p-5">
                    <!-- ── Info Dasar ── -->
                    <div v-if="hasInfoDasar" class="space-y-4">
                        <p
                            class="border-b pb-1 text-[10px] font-black tracking-widest text-muted-foreground uppercase"
                        >
                            Info Dasar
                        </p>

                        <!-- Name + Status + Kode Toko -->
                        <div v-if="hasField('name') || hasField('is_active') || hasField('product_code')" class="grid grid-cols-1 gap-4 md:grid-cols-4">
                            <div v-if="hasField('name')" :class="[hasField('is_active') && hasField('product_code') ? 'md:col-span-2' : (hasField('is_active') || hasField('product_code') ? 'md:col-span-3' : 'md:col-span-4')]" class="space-y-1.5">
                                <Label class="text-xs font-semibold"
                                    >Nama Produk
                                    <span class="text-red-500">*</span></Label
                                >
                                <Input
                                    v-model="row.name"
                                    placeholder="Nama produk..."
                                />
                            </div>
                            <div v-if="hasField('product_code')" class="space-y-1.5">
                                <Label class="text-xs font-semibold"
                                    >Kode Toko</Label
                                >
                                <Input
                                    v-model="row.product_code"
                                    placeholder="Kode toko..."
                                />
                            </div>
                            <div v-if="hasField('is_active')" class="space-y-1.5">
                                <Label class="text-xs font-semibold"
                                    >Status</Label
                                >
                                <div class="flex h-9 items-center gap-2">
                                    <button
                                        type="button"
                                        @click="row.is_active = !row.is_active"
                                        :class="[
                                            'relative inline-flex h-5 w-9 items-center rounded-full transition-colors',
                                            row.is_active
                                                ? 'bg-primary'
                                                : 'bg-slate-200',
                                        ]"
                                    >
                                        <span
                                            :class="[
                                                'absolute h-4 w-4 rounded-full bg-white shadow-sm transition-transform',
                                                row.is_active
                                                    ? 'translate-x-4'
                                                    : 'translate-x-0.5',
                                            ]"
                                        />
                                    </button>
                                    <span class="text-sm">{{
                                        row.is_active ? 'Aktif' : 'Nonaktif'
                                    }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Category + Brand + Warranty -->
                        <div v-if="hasField('category_id') || hasField('brand_id') || hasField('warranty')" class="grid grid-cols-1 gap-4" :class="gridColsClass([hasField('category_id'), hasField('brand_id'), hasField('warranty')])">
                            <div v-if="hasField('category_id')" class="space-y-1.5">
                                <Label class="text-xs font-semibold"
                                    >Kategori
                                    <span class="text-red-500">*</span></Label
                                >
                                <ComboBox
                                    v-model="row.category_id"
                                    :options="categoryOptions"
                                    placeholder="Pilih kategori..."
                                />
                            </div>
                            <div v-if="hasField('brand_id')" class="space-y-1.5">
                                <Label class="text-xs font-semibold"
                                    >Brand</Label
                                >
                                <ComboBox
                                    v-model="row.brand_id"
                                    :options="brandOptions"
                                    placeholder="Pilih brand..."
                                />
                            </div>
                            <div v-if="hasField('warranty')" class="space-y-1.5">
                                <Label class="text-xs font-semibold"
                                    >Garansi</Label
                                >
                                <Input
                                    v-model="row.warranty"
                                    placeholder="Contoh: 12 Bulan Resmi"
                                />
                            </div>
                        </div>

                        <!-- Kategori + Brand tambahan (khusus filter toko) -->
                        <div v-if="hasField('category_id') || hasField('brand_id')" class="grid grid-cols-1 gap-4" :class="gridColsClass([hasField('category_id'), hasField('brand_id')])">
                            <div v-if="hasField('category_id')" class="space-y-1.5">
                                <Label class="text-xs font-semibold">Kategori tambahan</Label>
                                <SelectTags
                                    v-model="row.extra_category_ids"
                                    :options="without(categoryOptions, row.category_id)"
                                    placeholder="Cari kategori..."
                                    empty-text="Kategori tidak ditemukan."
                                />
                            </div>
                            <div v-if="hasField('brand_id')" class="space-y-1.5">
                                <Label class="text-xs font-semibold">Brand tambahan</Label>
                                <SelectTags
                                    v-model="row.extra_brand_ids"
                                    :options="without(brandOptions, row.brand_id)"
                                    placeholder="Cari brand..."
                                    empty-text="Brand tidak ditemukan."
                                />
                            </div>
                            <p class="text-[11px] text-muted-foreground col-span-full">
                                Tambahan cuma dipakai untuk filter dan pencarian di toko.<template v-if="uniform"> Daftar ini menggantikan tambahan lama di semua produk terpilih.</template>
                            </p>
                        </div>

                        <!-- Tags -->
                        <div v-if="hasField('tags')" class="space-y-1.5">
                            <Label class="text-xs font-semibold">Tags</Label>
                            <TagInput
                                v-model="row.tags"
                                :suggestions="existingTags"
                                placeholder="gaming, amd, budget..."
                            />
                        </div>

                        <!-- Short description -->
                        <div v-if="hasField('short_description')" class="space-y-1.5">
                            <Label class="text-xs font-semibold"
                                >Deskripsi Singkat</Label
                            >
                            <Textarea
                                v-model="row.short_description"
                                rows="2"
                                placeholder="Ringkasan 1–2 kalimat..."
                                class="resize-none"
                            />
                        </div>

                        <!-- Description -->
                        <div v-if="hasField('description')" class="space-y-1.5">
                            <Label class="text-xs font-semibold"
                                >Deskripsi Lengkap</Label
                            >
                            <TiptapEditor
                                v-model="row.description"
                                :upload-url="route('master.products.description-image')"
                                placeholder="Deskripsi lengkap produk..."
                            />
                        </div>
                    </div>

                    <!-- ── Gambar ── -->
                    <div v-if="hasField('images')" class="space-y-2">
                        <p
                            class="border-b pb-1 text-[10px] font-black tracking-widest text-muted-foreground uppercase"
                        >
                            Gambar
                        </p>
                        <p class="text-[11px] text-muted-foreground">
                            Hapus / tambah gambar langsung tersimpan.
                        </p>
                        <div class="flex flex-wrap gap-3">
                            <div
                                v-for="img in row.images"
                                :key="img.id"
                                class="group relative h-20 w-20 overflow-hidden rounded-lg border bg-muted/20"
                            >
                                <img
                                    v-if="img.url"
                                    :src="img.url"
                                    class="h-full w-full object-cover"
                                    :alt="img.image_path"
                                />
                                <div
                                    v-else
                                    class="flex h-full w-full items-center justify-center"
                                >
                                    <ImageIcon
                                        class="h-6 w-6 text-muted-foreground/40"
                                    />
                                </div>
                                <button
                                    type="button"
                                    @click="deleteImage(row.id, img.id)"
                                    class="absolute top-1 right-1 rounded-full bg-red-500 p-0.5 text-white opacity-0 shadow transition-opacity group-hover:opacity-100"
                                >
                                    <X class="h-3 w-3" />
                                </button>
                            </div>
                            <label
                                class="flex h-20 w-20 cursor-pointer flex-col items-center justify-center rounded-lg border-2 border-dashed border-muted-foreground/25 transition-all hover:border-primary/40 hover:bg-muted/30"
                            >
                                <RefreshCw
                                    v-if="imageUploading[row.id]"
                                    class="h-5 w-5 animate-spin text-muted-foreground"
                                />
                                <Upload
                                    v-else
                                    class="h-5 w-5 text-muted-foreground"
                                />
                                <span
                                    class="mt-1 text-[9px] font-semibold text-muted-foreground uppercase"
                                    >Tambah</span
                                >
                                <input
                                    type="file"
                                    class="hidden"
                                    accept="image/jpeg,image/png,image/gif,image/webp"
                                    @change="uploadImage(row.id, $event)"
                                />
                            </label>
                        </div>
                    </div>

                    <!-- ── Varian / Atribut ── -->
                    <div v-if="hasField('attributes')" class="space-y-3">
                        <div
                            class="flex items-center justify-between border-b pb-1"
                        >
                            <p
                                class="text-[10px] font-black tracking-widest text-muted-foreground uppercase"
                            >
                                Varian / Atribut
                            </p>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                class="h-7 text-xs"
                                @click="addAttribute(row)"
                            >
                                <Plus class="mr-1 h-3 w-3" /> Tambah Atribut
                            </Button>
                        </div>

                        <div
                            v-if="row.attributes.length === 0"
                            class="rounded-xl border-2 border-dashed py-4 text-center text-xs text-muted-foreground"
                        >
                            Tidak ada atribut varian.
                        </div>

                        <div
                            v-for="(attr, ai) in row.attributes"
                            :key="ai"
                            class="space-y-2 rounded-xl border bg-muted/10 p-3"
                        >
                            <div class="flex items-center gap-2">
                                <div class="flex-1 space-y-1">
                                    <Label
                                        class="text-[10px] font-black tracking-widest text-muted-foreground uppercase"
                                        >Nama Atribut</Label
                                    >
                                    <Input
                                        v-model="attr.name"
                                        placeholder="Contoh: Warna"
                                        class="h-8 bg-white text-sm"
                                    />
                                </div>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon"
                                    class="mt-5 h-8 w-8 shrink-0 text-destructive"
                                    @click="removeAttribute(row, ai)"
                                >
                                    <Trash class="h-3.5 w-3.5" />
                                </Button>
                            </div>
                            <div class="space-y-1">
                                <Label
                                    class="text-[10px] font-black tracking-widest text-muted-foreground uppercase"
                                    >Nilai (pisahkan koma)</Label
                                >
                                <Textarea
                                    placeholder="Merah, Hitam, Putih"
                                    class="min-h-[60px] resize-none bg-white text-sm"
                                    :model-value="attr.values.join(', ')"
                                    @input="
                                        (e: any) =>
                                            (attr.values = e.target.value
                                                .split(',')
                                                .filter(
                                                    (v: string) =>
                                                        v.trim() !== '',
                                                )
                                                .map((v: string) => v.trim()))
                                    "
                                />
                            </div>
                            <!-- Existing values badge display -->
                            <div
                                v-if="attr.values.length"
                                class="flex flex-wrap gap-1"
                            >
                                <span
                                    v-for="v in attr.values"
                                    :key="v"
                                    class="rounded bg-primary/10 px-2 py-0.5 text-[10px] font-medium text-primary"
                                    >{{ v }}</span
                                >
                            </div>
                        </div>
                    </div>

                    <!-- ── Spesifikasi Teknis ── -->
                    <div v-if="hasField('specifications')" class="space-y-3">
                        <div
                            class="flex items-center justify-between border-b pb-1"
                        >
                            <p
                                class="text-[10px] font-black tracking-widest text-muted-foreground uppercase"
                            >
                                Spesifikasi Teknis
                            </p>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                class="h-7 text-xs"
                                @click="addSpecSection(row)"
                            >
                                <Plus class="mr-1 h-3 w-3" /> Tambah Section
                            </Button>
                        </div>

                        <div
                            v-if="row.specifications.length === 0"
                            class="rounded-xl border-2 border-dashed py-4 text-center text-xs text-muted-foreground"
                        >
                            Belum ada spesifikasi. Klik
                            <span class="font-semibold text-primary"
                                >+ Tambah Section</span
                            >
                            untuk memulai.
                        </div>

                        <div
                            v-for="(section, si) in row.specifications"
                            :key="si"
                            class="space-y-2 rounded-xl border bg-muted/10 p-3"
                        >
                            <div class="flex items-center gap-2">
                                <Input
                                    v-model="section.section"
                                    placeholder="Nama section (contoh: 💾 Memory)"
                                    class="flex-1 bg-white text-sm font-semibold"
                                />
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon"
                                    class="h-8 w-8 shrink-0 text-destructive"
                                    @click="removeSpecSection(row, si)"
                                >
                                    <Trash class="h-3.5 w-3.5" />
                                </Button>
                            </div>
                            <div class="space-y-1.5">
                                <div
                                    v-for="(srow, ri) in section.rows"
                                    :key="ri"
                                    class="flex items-center gap-2"
                                >
                                    <Input
                                        v-model="srow.label"
                                        placeholder="Label (contoh: VRAM)"
                                        class="h-8 flex-1 bg-white text-sm"
                                    />
                                    <Input
                                        v-model="srow.value"
                                        placeholder="Nilai (contoh: 24GB)"
                                        class="h-8 flex-1 bg-white text-sm"
                                    />
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        class="h-8 w-8 shrink-0 text-muted-foreground"
                                        :disabled="section.rows.length <= 1"
                                        @click="removeSpecRow(row, si, ri)"
                                    >
                                        <X class="h-3 w-3" />
                                    </Button>
                                </div>
                            </div>
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                class="h-7 text-xs text-primary"
                                @click="addSpecRow(row, si)"
                            >
                                <Plus class="mr-1 h-3 w-3" /> Tambah Baris
                            </Button>
                        </div>
                    </div>

                    <!-- ── Performance Data ── -->
                    <div v-if="hasField('performance')" class="space-y-3">
                        <p
                            class="border-b pb-1 text-[10px] font-black tracking-widest text-muted-foreground uppercase"
                        >
                            Performance Data
                        </p>

                        <!-- Tab switcher -->
                        <div
                            class="flex w-fit gap-1 rounded-lg border bg-muted/30 p-1"
                        >
                            <button
                                v-for="tab in [
                                    { key: 'gaming', label: '🎮 Gaming' },
                                    { key: 'office', label: '💼 Office' },
                                    { key: 'editing', label: '🎬 Editing' },
                                ]"
                                :key="tab.key"
                                type="button"
                                @click="setPerfTab(row.id, tab.key as any)"
                                :class="[
                                    'rounded-md px-3 py-1 text-xs font-medium transition-colors',
                                    getPerfTab(row.id) === tab.key
                                        ? 'bg-white text-foreground shadow-sm'
                                        : 'text-muted-foreground hover:text-foreground',
                                ]"
                            >
                                {{ tab.label }}
                            </button>
                        </div>

                        <!-- Gaming tab -->
                        <div
                            v-if="getPerfTab(row.id) === 'gaming'"
                            class="space-y-2"
                        >
                            <div
                                v-if="row.performance_data.gaming.length === 0"
                                class="rounded-xl border-2 border-dashed py-4 text-center text-xs text-muted-foreground"
                            >
                                Belum ada data gaming.
                            </div>
                            <div
                                v-for="(entry, i) in row.performance_data
                                    .gaming"
                                :key="i"
                                class="space-y-2 rounded-xl border bg-muted/10 p-3"
                            >
                                <div class="flex items-end gap-2">
                                    <div class="flex-1 space-y-1">
                                        <Label
                                            class="text-[10px] text-muted-foreground"
                                            >Nama Game</Label
                                        >
                                        <Input
                                            v-model="entry.game"
                                            placeholder="Contoh: GTA V"
                                            class="h-8 bg-white text-sm"
                                        />
                                    </div>
                                    <div class="flex-1 space-y-1">
                                        <Label
                                            class="text-[10px] text-muted-foreground"
                                            >URL Gambar Cover</Label
                                        >
                                        <Input
                                            v-model="entry.image"
                                            placeholder="https://..."
                                            class="h-8 bg-white text-sm"
                                        />
                                    </div>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        class="h-8 w-8 shrink-0 text-destructive"
                                        @click="removeGameEntry(row, i)"
                                    >
                                        <Trash class="h-3.5 w-3.5" />
                                    </Button>
                                </div>
                                <div class="grid grid-cols-3 gap-2">
                                    <div class="space-y-1">
                                        <Label
                                            class="text-[10px] text-muted-foreground"
                                            >FPS 1080p</Label
                                        >
                                        <Input
                                            type="number"
                                            v-model.number="entry.fps['1080p']"
                                            placeholder="153"
                                            class="h-8 bg-white text-sm"
                                        />
                                    </div>
                                    <div class="space-y-1">
                                        <Label
                                            class="text-[10px] text-muted-foreground"
                                            >FPS 1440p</Label
                                        >
                                        <Input
                                            type="number"
                                            v-model.number="entry.fps['1440p']"
                                            placeholder="97"
                                            class="h-8 bg-white text-sm"
                                        />
                                    </div>
                                    <div class="space-y-1">
                                        <Label
                                            class="text-[10px] text-muted-foreground"
                                            >FPS 4K</Label
                                        >
                                        <Input
                                            type="number"
                                            v-model.number="entry.fps['4k']"
                                            placeholder="45"
                                            class="h-8 bg-white text-sm"
                                        />
                                    </div>
                                </div>
                            </div>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                class="h-7 text-xs"
                                @click="addGameEntry(row)"
                            >
                                <Plus class="mr-1 h-3 w-3" /> Tambah Game
                            </Button>
                        </div>

                        <!-- Office tab -->
                        <div
                            v-if="getPerfTab(row.id) === 'office'"
                            class="space-y-2"
                        >
                            <div
                                v-if="row.performance_data.office.length === 0"
                                class="rounded-xl border-2 border-dashed py-4 text-center text-xs text-muted-foreground"
                            >
                                Belum ada data office.
                            </div>
                            <div
                                v-for="(entry, i) in row.performance_data
                                    .office"
                                :key="i"
                                class="rounded-xl border bg-muted/10 p-3"
                            >
                                <div class="flex items-end gap-2">
                                    <div class="flex-1 space-y-1">
                                        <Label
                                            class="text-[10px] text-muted-foreground"
                                            >Nama Aplikasi</Label
                                        >
                                        <Input
                                            v-model="entry.app"
                                            placeholder="Contoh: Microsoft Word"
                                            class="h-8 bg-white text-sm"
                                        />
                                    </div>
                                    <div class="flex-1 space-y-1">
                                        <Label
                                            class="text-[10px] text-muted-foreground"
                                            >URL Gambar Logo</Label
                                        >
                                        <Input
                                            v-model="entry.image"
                                            placeholder="https://..."
                                            class="h-8 bg-white text-sm"
                                        />
                                    </div>
                                    <div class="w-36 space-y-1">
                                        <Label
                                            class="text-[10px] text-muted-foreground"
                                            >Level Performa</Label
                                        >
                                        <select
                                            v-model="entry.level"
                                            class="h-8 w-full rounded-md border bg-white px-2 text-sm"
                                        >
                                            <option
                                                v-for="lvl in PERF_LEVELS"
                                                :key="lvl"
                                                :value="lvl"
                                            >
                                                {{ lvl }}
                                            </option>
                                        </select>
                                    </div>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        class="h-8 w-8 shrink-0 text-destructive"
                                        @click="removeOfficeEntry(row, i)"
                                    >
                                        <Trash class="h-3.5 w-3.5" />
                                    </Button>
                                </div>
                            </div>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                class="h-7 text-xs"
                                @click="addOfficeEntry(row)"
                            >
                                <Plus class="mr-1 h-3 w-3" /> Tambah Aplikasi
                            </Button>
                        </div>

                        <!-- Editing tab -->
                        <div
                            v-if="getPerfTab(row.id) === 'editing'"
                            class="space-y-2"
                        >
                            <div
                                v-if="row.performance_data.editing.length === 0"
                                class="rounded-xl border-2 border-dashed py-4 text-center text-xs text-muted-foreground"
                            >
                                Belum ada data editing.
                            </div>
                            <div
                                v-for="(entry, i) in row.performance_data
                                    .editing"
                                :key="i"
                                class="rounded-xl border bg-muted/10 p-3"
                            >
                                <div class="flex items-end gap-2">
                                    <div class="flex-1 space-y-1">
                                        <Label
                                            class="text-[10px] text-muted-foreground"
                                            >Nama Aplikasi</Label
                                        >
                                        <Input
                                            v-model="entry.app"
                                            placeholder="Contoh: Adobe Premiere"
                                            class="h-8 bg-white text-sm"
                                        />
                                    </div>
                                    <div class="flex-1 space-y-1">
                                        <Label
                                            class="text-[10px] text-muted-foreground"
                                            >URL Gambar Logo</Label
                                        >
                                        <Input
                                            v-model="entry.image"
                                            placeholder="https://..."
                                            class="h-8 bg-white text-sm"
                                        />
                                    </div>
                                    <div class="w-36 space-y-1">
                                        <Label
                                            class="text-[10px] text-muted-foreground"
                                            >Level Performa</Label
                                        >
                                        <select
                                            v-model="entry.level"
                                            class="h-8 w-full rounded-md border bg-white px-2 text-sm"
                                        >
                                            <option
                                                v-for="lvl in PERF_LEVELS"
                                                :key="lvl"
                                                :value="lvl"
                                            >
                                                {{ lvl }}
                                            </option>
                                        </select>
                                    </div>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        class="h-8 w-8 shrink-0 text-destructive"
                                        @click="removeEditingEntry(row, i)"
                                    >
                                        <Trash class="h-3.5 w-3.5" />
                                    </Button>
                                </div>
                            </div>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                class="h-7 text-xs"
                                @click="addEditingEntry(row)"
                            >
                                <Plus class="mr-1 h-3 w-3" /> Tambah Aplikasi
                            </Button>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <!-- Daftar produk yang kena dampak (mode samakan) -->
            <Card v-if="uniform" class="border shadow-sm">
                <CardHeader class="border-b px-5 py-3">
                    <p class="text-sm font-semibold">
                        Produk Terpilih ({{ rows.length }})
                    </p>
                </CardHeader>
                <CardContent class="p-0">
                    <div class="divide-y">
                        <div
                            v-for="row in rows"
                            :key="row.id"
                            class="flex items-center justify-between gap-3 px-5 py-2.5"
                        >
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium">
                                    {{ row.name }}
                                </p>
                                <p
                                    class="font-mono text-[11px] text-muted-foreground"
                                >
                                    {{ row.online_code ?? row.product_code ?? '—' }}
                                </p>
                            </div>
                            <span
                                class="shrink-0 text-xs text-muted-foreground"
                            >
                                <template v-if="hasField('category_id')">{{
                                    categoryName(row.category_id)
                                }}</template>
                                <template
                                    v-if="
                                        hasField('category_id') &&
                                        hasField('brand_id')
                                    "
                                >
                                    ·
                                </template>
                                <template v-if="hasField('brand_id')">{{
                                    brandName(row.brand_id)
                                }}</template>
                            </span>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>
