<script setup lang="ts">
import TagInput from '@/components/forms/TagInput.vue';
import InputError from '@/components/InputError.vue';
import {
    AlertDialog,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@/components/ui/alert-dialog';
import Badge from '@/components/ui/badge/Badge.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import ComboBox from '@/components/ui/combo-box/ComboBox.vue';
import SelectTags from '@/components/ui/select-tags/SelectTags.vue';
import { Input } from '@/components/ui/input';
import InputCurrency from '@/components/ui/input/InputCurrency.vue';
import { Label } from '@/components/ui/label';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import { Textarea } from '@/components/ui/textarea';
import TiptapEditor from '@/components/ui/tiptap/TiptapEditor.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { goBack } from '@/lib/utils';
import { Head, useForm } from '@inertiajs/vue3';
import axios from 'axios';
import {
    ArrowLeft,
    Image as ImageIcon,
    Play,
    Plus,
    RotateCcw,
    Save,
    Trash,
    Upload,
    X,
} from 'lucide-vue-next';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { route } from 'ziggy-js';

interface Category {
    id: string;
    name: string;
    parent?: { id: string; name: string } | null;
}

interface Brand {
    id: string;
    name: string;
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

interface Product {
    id: string;
    product_code: string;
    online_code: string | null;
    name: string;
    brand_id: string | null;
    category_id: string;
    extra_category_ids?: string[];
    extra_brand_ids?: string[];
    description: string;
    specifications: SpecSection[] | null;
    performance_data: PerformanceData | null;
    short_description: string | null;
    warranty: string | null;
    installment_note: string | null;
    tags: string[] | null;
    is_active: boolean;
    images: { id: string; image_path: string }[];
    attributes: { name: string; values: string[] }[];
    skus: any[];
}

interface ProductForm {
    id: string;
    product_code: string;
    name: string;
    brand_id: string;
    category_id: string;
    extra_category_ids: string[];
    extra_brand_ids: string[];
    description: string;
    specifications: SpecSection[];
    performance_data: PerformanceData;
    short_description: string;
    warranty: string;
    installment_note: string;
    tags: string[];
    is_active: boolean;
    images: File[];
    existing_image_order: string[];
    attributes: any[];
    skus: any[];
    code_change_action: '' | 'keep' | 'cascade';
    _method: 'PUT' | 'POST';
}

const props = defineProps<{
    categories: Category[];
    brands: Brand[];
    existingTags: string[];
    product?: Product;
}>();

const isEdit = computed(() => !!props.product);
const STORAGE_KEY = 'product_draft_ecommerce';

// --- FORM STATE ---
// Data seeder lama menyimpan spesifikasi sebagai { label: value }; ubah ke format section agar lolos validasi.
const toSpecSections = (specs: unknown): SpecSection[] => {
    if (Array.isArray(specs)) return specs as SpecSection[];
    if (!specs || typeof specs !== 'object') return [];
    const rows = Object.entries(specs as Record<string, unknown>).map(([label, value]) => ({ label, value: String(value ?? '') }));
    return rows.length ? [{ section: 'Spesifikasi', rows }] : [];
};

const form = useForm<ProductForm>({
    _method: isEdit.value ? 'PUT' : 'POST',
    id: props.product?.id ?? '',
    product_code: props.product?.product_code ?? '',
    name: props.product?.name ?? '',
    brand_id: props.product?.brand_id?.toString() ?? '',
    category_id: props.product?.category_id?.toString() ?? '',
    extra_category_ids: props.product?.extra_category_ids ?? [],
    extra_brand_ids: props.product?.extra_brand_ids ?? [],
    description: props.product?.description ?? '',
    specifications: toSpecSections(props.product?.specifications),
    performance_data: (props.product?.performance_data ?? {
        gaming: [],
        office: [],
        editing: [],
    }) as PerformanceData,
    short_description: props.product?.short_description ?? '',
    warranty: props.product?.warranty ?? '',
    installment_note: props.product?.installment_note ?? '',
    tags: (props.product?.tags ?? []) as string[],
    is_active: props.product ? !!props.product.is_active : true,
    images: [] as File[],
    existing_image_order: [] as string[],
    attributes: props.product?.attributes ?? [],
    code_change_action: '',
    skus:
        props.product?.skus?.map((sku) => {
            const variant_values: Record<string, string> = sku.attribute_values
                ? Object.fromEntries(
                      sku.attribute_values.map((av: any) => [
                          av.attribute?.name,
                          av.value,
                      ]),
                  )
                : (sku.variant_values ?? {});
            const name =
                Object.values(variant_values).join(' / ') || sku.sku_code;
            return {
                ...sku,
                warehouse_sku: sku.warehouse_sku ?? '',
                name,
                variant_values,
                price: parseFloat(sku.price) || 0,
                weight: Math.round(sku.weight ?? 500),
                length: Math.round(sku.length ?? 1),
                width: Math.round(sku.width ?? 1),
                height: Math.round(sku.height ?? 1),
            };
        }) ?? [],
});

interface MediaItem {
    key: string;
    type: 'image' | 'video';
    isExisting: boolean;
    id?: string;
    src: string;
    file?: File;
    objectUrl?: string;
}

// image_key = MediaItem.key (berlaku untuk new & existing), dipakai di UI saja
// Saat submit: existing → image_id, new → image_index

const mediaList = ref<MediaItem[]>([]);
const dragIndex = ref<number | null>(null);
const isDragging = ref(false);

const isVideoPath = (path: string) => /\.(mp4|webm|mov|avi|ogv)$/i.test(path);

// --- DRAFT (anti-refresh) ---
const saveToDraft = () => {
    if (isEdit.value) return;
    localStorage.setItem(
        STORAGE_KEY,
        JSON.stringify({
            product_code: form.product_code,
            name: form.name,
            brand_id: form.brand_id,
            category_id: form.category_id,
            extra_category_ids: form.extra_category_ids,
            extra_brand_ids: form.extra_brand_ids,
            description: form.description,
            specifications: form.specifications,
            performance_data: form.performance_data,
            short_description: form.short_description,
            warranty: form.warranty,
            installment_note: form.installment_note,
            tags: form.tags,
            attributes: form.attributes,
        }),
    );
};

// --- SPECIFICATIONS ---
const addSpecSection = () => {
    form.specifications.push({ section: '', rows: [{ label: '', value: '' }] });
};
const removeSpecSection = (si: number) => form.specifications.splice(si, 1);
const addSpecRow = (si: number) =>
    form.specifications[si].rows.push({ label: '', value: '' });
const removeSpecRow = (si: number, ri: number) =>
    form.specifications[si].rows.splice(ri, 1);

// --- PERFORMANCE DATA ---
const activePerformanceAdminTab = ref<'gaming' | 'office' | 'editing'>(
    'gaming',
);
const PERFORMANCE_LEVELS = ['Sangat Lancar', 'Lancar', 'Cukup', 'Berat'];

const addGameEntry = () =>
    form.performance_data.gaming.push({
        game: '',
        image: '',
        fps: { '1080p': null, '1440p': null, '4k': null },
    });
const removeGameEntry = (i: number) =>
    form.performance_data.gaming.splice(i, 1);

const addOfficeEntry = () =>
    form.performance_data.office.push({ app: '', image: '', level: 'Lancar' });
const removeOfficeEntry = (i: number) =>
    form.performance_data.office.splice(i, 1);

const addEditingEntry = () =>
    form.performance_data.editing.push({ app: '', image: '', level: 'Lancar' });
const removeEditingEntry = (i: number) =>
    form.performance_data.editing.splice(i, 1);

const handlePerformanceImageUpload = (
    e: Event,
    type: 'gaming' | 'office' | 'editing',
    index: number,
) => {
    const input = e.target as HTMLInputElement;
    const file = input.files?.[0];
    if (!file) return;

    const fd = new FormData();
    fd.append('image', file);
    axios
        .post(route('master.products.description-image'), fd)
        .then((res) => (form.performance_data[type][index].image = res.data.url))
        .catch(() => alert('Upload gambar gagal. Coba lagi.'))
        .finally(() => (input.value = ''));
};

const loadFromDraft = () => {
    if (isEdit.value) return;
    const saved = localStorage.getItem(STORAGE_KEY);
    if (!saved) return;
    try {
        const { skus: _skus, ...data } = JSON.parse(saved);
        Object.assign(form, data);
    } catch (e) {
        console.error('Gagal muat draft', e);
    }
};

const clearDraft = () => localStorage.removeItem(STORAGE_KEY);

// --- SKU helpers ---
const defaultSku = () => ({
    name: '',
    variant_values: {},
    image_id: null as string | null,
    image_key: null as string | null, // key MediaItem, dipakai UI saja
    warehouse_sku: '',
    price: 0,
    stock: 0,
    weight: 500,
    length: 1,
    width: 1,
    height: 1,
});

const hasVariants = computed(() =>
    form.skus.some((s) => Object.keys(s.variant_values ?? {}).length > 0),
);

// --- ATRIBUT & SKU ---
const addAttribute = () => {
    form.attributes.push({ name: '', values: [] });
};

const removeAttribute = (index: number) => {
    form.attributes.splice(index, 1);
};

const generateSkus = () => {
    const active = form.attributes.filter(
        (a) => a.name !== '' && a.values.length > 0,
    );

    if (active.length === 0) {
        const alreadyDefault =
            form.skus.length === 1 &&
            Object.keys(form.skus[0]?.variant_values ?? {}).length === 0;
        if (!alreadyDefault) form.skus = [defaultSku()];
        return;
    }

    const combinations = active.reduce<Record<string, string>[]>(
        (acc, attr) => {
            return acc.flatMap((d) =>
                attr.values.map((v) => ({ ...d, [attr.name]: v })),
            );
        },
        [{}],
    );

    form.skus = combinations.map((combo) => {
        const name = Object.values(combo).join(' / ');
        // Cari existing SKU berdasarkan nama kombinasi ATAU variant_values yang sama
        const existing = form.skus.find(
            (s) =>
                s.name === name ||
                JSON.stringify(s.variant_values) === JSON.stringify(combo),
        );
        return {
            id: existing?.id ?? undefined,
            name,
            variant_values: combo,
            image_id: existing?.image_id ?? null,
            image_key: existing?.image_key ?? null,
            warehouse_sku: existing?.warehouse_sku ?? '',
            price: parseFloat(existing?.price) || 0,
            stock: existing?.stock ?? 0,
            weight: Math.round(existing?.weight ?? 500),
            length: Math.round(existing?.length ?? 1),
            width: Math.round(existing?.width ?? 1),
            height: Math.round(existing?.height ?? 1),
        };
    });
};

// --- MEDIA (gambar & video) ---
const handleImageUpload = (e: Event) => {
    const input = e.target as HTMLInputElement;
    if (!input.files) return;
    for (const file of input.files) {
        const objectUrl = URL.createObjectURL(file);
        mediaList.value.push({
            key: `new-${Date.now()}-${Math.random()}`,
            type: file.type.startsWith('video/') ? 'video' : 'image',
            isExisting: false,
            src: objectUrl,
            file,
            objectUrl,
        });
    }
    input.value = '';
};

const removeMedia = (index: number) => {
    const item = mediaList.value[index];
    if (item.objectUrl) URL.revokeObjectURL(item.objectUrl);
    mediaList.value.splice(index, 1);
};

// Drag-and-drop reorder
const onDragStart = (index: number, e: DragEvent) => {
    dragIndex.value = index;
    isDragging.value = true;
    if (e.dataTransfer) {
        e.dataTransfer.effectAllowed = 'move';
        e.dataTransfer.setData('text/plain', String(index));
    }
};

const onDragOver = (index: number, e: DragEvent) => {
    e.preventDefault();
    if (e.dataTransfer) e.dataTransfer.dropEffect = 'move';
    if (dragIndex.value === null || dragIndex.value === index) return;
    const items = [...mediaList.value];
    const [moved] = items.splice(dragIndex.value, 1);
    items.splice(index, 0, moved);
    mediaList.value = items;
    dragIndex.value = index;
};

const onDragEnd = () => {
    dragIndex.value = null;
    isDragging.value = false;
};

// Sync mediaList → form fields before submit
const syncMediaToForm = () => {
    const newImages = mediaList.value.filter((m) => !m.isExisting);
    form.images = newImages.map((m) => m.file!);
    form.existing_image_order = mediaList.value
        .filter((m) => m.isExisting)
        .map((m) => m.id!);

    // Resolve image_key → image_id (existing) atau image_index (new)
    const keyToNewIndex = new Map(newImages.map((m, i) => [m.key, i]));
    form.skus = form.skus.map((sku: any) => {
        const key = sku.image_key;
        if (!key) return { ...sku, image_id: null, image_index: null };
        const media = mediaList.value.find((m) => m.key === key);
        if (!media) return { ...sku, image_id: null, image_index: null };
        if (media.isExisting)
            return { ...sku, image_id: media.id, image_index: null };
        return {
            ...sku,
            image_id: null,
            image_index: keyToNewIndex.get(key) ?? null,
        };
    });
};

onUnmounted(() =>
    mediaList.value.forEach((m) => {
        if (m.objectUrl) URL.revokeObjectURL(m.objectUrl);
    }),
);

// --- WATCHERS ---
watch(
    () => form.attributes,
    () => generateSkus(),
    { deep: true },
);
watch(
    () => [
        form.product_code,
        form.name,
        form.brand_id,
        form.category_id,
        form.description,
        form.specifications,
        form.short_description,
        form.warranty,
        form.installment_note,
        form.tags,
        form.attributes,
    ],
    () => saveToDraft(),
    { deep: true },
);

const initMediaList = () => {
    mediaList.value = (props.product?.images ?? []).map((img) => ({
        key: `existing-${img.id}`,
        type: isVideoPath(img.image_path) ? 'video' : 'image',
        isExisting: true,
        id: img.id,
        src: `/storage/${img.image_path}`,
    }));

    // Set image_key di setiap SKU berdasarkan image_id yang sudah ada
    if (props.product) {
        const idToKey = new Map(mediaList.value.map((m) => [m.id, m.key]));
        form.skus = form.skus.map((sku: any) => ({
            ...sku,
            image_key: sku.image_id
                ? (idToKey.get(sku.image_id) ?? null)
                : null,
        }));
    }
};

const resetForm = () => {
    clearDraft();
    mediaList.value.forEach((m) => {
        if (m.objectUrl) URL.revokeObjectURL(m.objectUrl);
    });
    mediaList.value = [];
    form.reset();
    form.skus = [defaultSku()];
};

onMounted(() => {
    initMediaList();
    loadFromDraft();
    if (!isEdit.value && form.skus.length === 0) {
        form.skus = [defaultSku()];
    }
});

// --- OPTIONS ---
const categoryOptions = computed(() =>
    props.categories
        .map((cat) => ({
            value: cat.id.toString(),
            label: cat.parent ? `${cat.parent.name} > ${cat.name}` : cat.name,
        }))
        .sort((a, b) => a.label.localeCompare(b.label)),
);

const brandOptions = computed(() =>
    [...props.brands]
        .sort((a, b) => a.name.localeCompare(b.name))
        .map((b) => ({ value: b.id.toString(), label: b.name })),
);

// Kategori/brand utama tidak boleh dipilih lagi sebagai tambahan.
const extraCategoryOptions = computed(() =>
    categoryOptions.value.filter((o) => o.value !== form.category_id),
);
const extraBrandOptions = computed(() =>
    brandOptions.value.filter((o) => o.value !== form.brand_id),
);
watch(
    () => form.category_id,
    (id) => (form.extra_category_ids = form.extra_category_ids.filter((x) => x !== id)),
);
watch(
    () => form.brand_id,
    (id) => (form.extra_brand_ids = form.extra_brand_ids.filter((x) => x !== id)),
);

// --- SKU CODE PREVIEW ---
const slugifyPart = (s: string) =>
    s
        .trim()
        .toUpperCase()
        .replace(/[^A-Z0-9]+/g, '-')
        .replace(/^-|-$/g, '');

const previewSkuCode = (sku: any): string => {
    if (isEdit.value) return sku.sku_code ?? '—';
    const brand = props.brands.find((b) => b.id.toString() === form.brand_id);
    const category = props.categories.find(
        (c) => c.id.toString() === form.category_id,
    );
    const parts: string[] = ['PRD'];
    if (brand) parts.push(slugifyPart(brand.name));
    if (category) parts.push(slugifyPart(category.name));
    if (form.name) parts.push(slugifyPart(form.name));
    if (sku.variant_values) {
        Object.values(sku.variant_values).forEach((v: any) => {
            if (v) parts.push(slugifyPart(String(v)));
        });
    }
    return parts.filter(Boolean).join('-') || '—';
};

const getError = (key: string) => (form.errors as Record<string, any>)[key];

// --- KONFIRMASI PERUBAHAN KODE ONLINE (saat brand/category diganti) ---
const codeChangeDialog = ref(false);
const codeChangeInfo = ref<{
    old_code: string;
    new_code: string;
    affected_skus: number;
    affected_rules: number;
} | null>(null);

const doSubmit = () => {
    syncMediaToForm();
    const url = isEdit.value
        ? route('master.products.update', props.product!.id)
        : route('master.products.store');

    form.post(url, {
        onSuccess: () => {
            if (!isEdit.value) clearDraft();
        },
        onError: () => {
            document
                .querySelector('.text-red-500')
                ?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        },
    });
};

const submit = async () => {
    const brandOrCategoryChanged =
        isEdit.value &&
        (form.brand_id !== (props.product?.brand_id ?? '') ||
            form.category_id !== props.product?.category_id);

    if (brandOrCategoryChanged) {
        const { data } = await axios.post(
            route('master.products.preview-code-change', props.product!.id),
            {
                brand_id: form.brand_id || null,
                category_id: form.category_id,
            },
        );

        if (data.changed && data.affected_rules > 0) {
            codeChangeInfo.value = data;
            codeChangeDialog.value = true;
            return;
        }

        form.code_change_action = data.changed ? 'cascade' : '';
    }

    doSubmit();
};

const confirmCodeChange = (action: 'keep' | 'cascade') => {
    form.code_change_action = action;
    codeChangeDialog.value = false;
    doSubmit();
};

const breadcrumbs = [
    { title: 'Master Produk', href: route('master.products.index') },
    { title: isEdit.value ? 'Edit Produk' : 'Tambah Baru', href: '#' },
];
</script>

<template>
    <Head :title="isEdit ? `Edit: ${product?.name}` : 'Tambah Produk Baru'" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <form @submit.prevent="submit" class="w-full space-y-6 p-6">
            <!-- Sticky header -->
            <div
                class="sticky top-0 z-10 flex items-center justify-between rounded-xl border bg-white/80 p-4 shadow-sm backdrop-blur-md"
            >
                <div>
                    <h2 class="text-2xl font-bold tracking-tight">
                        {{ isEdit ? 'Perbarui Produk' : 'Buat Produk Baru' }}
                    </h2>
                    <p class="text-sm text-muted-foreground">
                        {{
                            isEdit
                                ? 'Sesuaikan detail katalog dan stok varian.'
                                : 'Isi detail katalog dan kelola inventaris SKU baru.'
                        }}
                    </p>
                </div>
                <div class="flex gap-3">
                    <Button
                        v-if="!isEdit"
                        variant="ghost"
                        type="button"
                        @click="resetForm"
                    >
                        <RotateCcw class="mr-2 h-4 w-4" /> Reset Form
                    </Button>
                    <Button
                        variant="outline"
                        type="button"
                        @click="goBack(route('master.products.index'))"
                    >
                        <ArrowLeft class="mr-2 h-4 w-4" /> Kembali
                    </Button>
                    <Button
                        type="submit"
                        :disabled="form.processing"
                        class="shadow-lg shadow-primary/20"
                        data-tour="product-form-submit"
                    >
                        <Save class="mr-2 h-4 w-4" />
                        {{ isEdit ? 'Simpan Perubahan' : 'Simpan Produk' }}
                    </Button>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
                <div class="space-y-6 xl:col-span-2">
                    <!-- Galeri Produk (Foto & Video) -->
                    <Card
                        class="border-none shadow-sm ring-1 ring-muted"
                        data-tour="product-form-gallery"
                    >
                        <CardHeader>
                            <CardTitle class="flex items-center gap-2">
                                <ImageIcon class="h-5 w-5" /> Galeri Produk
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <!-- Info urutan -->
                            <p
                                v-if="mediaList.length > 1"
                                class="mb-3 flex items-center gap-1 text-[10px] text-muted-foreground"
                            >
                                <span class="inline-block h-3 w-3 opacity-60"
                                    >⠿</span
                                >
                                Seret untuk mengatur urutan tampil. Posisi
                                paling kiri = urutan pertama.
                            </p>

                            <div
                                class="grid grid-cols-2 gap-4 md:grid-cols-4 lg:grid-cols-5"
                            >
                                <!-- Item galeri (draggable) -->
                                <div
                                    v-for="(media, i) in mediaList"
                                    :key="media.key"
                                    class="group relative aspect-square overflow-hidden rounded-xl shadow-sm select-none"
                                    :class="[
                                        media.isExisting
                                            ? 'border border-muted bg-muted/20'
                                            : 'border-2 border-primary/20 bg-black',
                                        dragIndex === i
                                            ? 'scale-95 opacity-40'
                                            : 'scale-100 opacity-100',
                                        'cursor-grab transition-all duration-150 active:cursor-grabbing',
                                    ]"
                                    draggable="true"
                                    @dragstart="onDragStart(i, $event)"
                                    @dragover="onDragOver(i, $event)"
                                    @dragend="onDragEnd"
                                >
                                    <!-- Badge urutan -->
                                    <div
                                        class="absolute top-1 left-1 z-10 rounded bg-black/60 px-1.5 py-0.5 text-[9px] leading-none font-bold text-white"
                                    >
                                        {{ i + 1 }}
                                    </div>

                                    <!-- Media content -->
                                    <video
                                        v-if="media.type === 'video'"
                                        :src="media.src"
                                        class="h-full w-full object-cover"
                                        :class="{
                                            'opacity-80': !media.isExisting,
                                        }"
                                        muted
                                        preload="metadata"
                                    />
                                    <img
                                        v-else
                                        :src="media.src"
                                        class="h-full w-full object-cover"
                                    />

                                    <!-- Video play overlay -->
                                    <div
                                        v-if="media.type === 'video'"
                                        class="pointer-events-none absolute inset-0 flex items-center justify-center"
                                    >
                                        <Play
                                            class="h-7 w-7 text-white/80 drop-shadow"
                                        />
                                    </div>

                                    <!-- Hover overlay: drag handle + delete -->
                                    <div
                                        class="absolute inset-0 flex items-start justify-end bg-black/30 p-1 opacity-0 transition-opacity group-hover:opacity-100"
                                    >
                                        <button
                                            type="button"
                                            @click.stop="removeMedia(i)"
                                            class="rounded-full bg-red-500 p-1 text-white shadow-lg transition-colors hover:bg-red-600"
                                        >
                                            <X class="h-3 w-3" />
                                        </button>
                                    </div>
                                </div>

                                <!-- Tombol upload -->
                                <label
                                    class="flex aspect-square cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-muted-foreground/20 transition-all hover:border-primary/50 hover:bg-muted/50"
                                >
                                    <Upload
                                        class="h-6 w-6 text-muted-foreground"
                                    />
                                    <span
                                        class="mt-2 text-[10px] font-bold text-muted-foreground uppercase"
                                        >Tambah</span
                                    >
                                    <span
                                        class="mt-0.5 text-[9px] text-muted-foreground/60"
                                        >Foto / Video</span
                                    >
                                    <input
                                        type="file"
                                        multiple
                                        class="hidden"
                                        @change="handleImageUpload"
                                        accept="image/jpeg,image/png,image/gif,image/webp,video/mp4,video/webm,video/quicktime,video/x-msvideo"
                                    />
                                </label>
                            </div>

                            <div
                                class="mt-3 grid grid-cols-2 gap-2 text-[10px] text-muted-foreground"
                            >
                                <div
                                    class="flex items-start gap-1.5 rounded-lg border bg-muted/30 p-2"
                                >
                                    <ImageIcon
                                        class="mt-0.5 h-3 w-3 shrink-0 text-primary"
                                    />
                                    <div>
                                        <span
                                            class="font-semibold text-foreground"
                                            >Foto:</span
                                        >
                                        JPG, PNG, GIF, WEBP<br />
                                        Maks.
                                        <span class="font-semibold"
                                            >100 MB</span
                                        >
                                        per file<br />
                                        Tampil di galeri dengan rasio
                                        <span class="font-semibold">1:1</span>
                                        (<code>object-fit: contain</code>)<br />
                                        Rekomendasi terbaik:
                                        <span class="font-semibold"
                                            >1200×1200 px</span
                                        >, min.
                                        <span class="font-semibold"
                                            >800×800 px</span
                                        >
                                    </div>
                                </div>
                                <div
                                    class="flex items-start gap-1.5 rounded-lg border bg-muted/30 p-2"
                                >
                                    <Play
                                        class="mt-0.5 h-3 w-3 shrink-0 text-primary"
                                    />
                                    <div>
                                        <span
                                            class="font-semibold text-foreground"
                                            >Video:</span
                                        >
                                        MP4, MOV, WEBM, AVI<br />
                                        Maks.
                                        <span class="font-semibold"
                                            >100 MB</span
                                        >
                                        per file<br />
                                        Tampil di galeri dengan rasio
                                        <span class="font-semibold">1:1</span>
                                        (<code>object-fit: contain</code>)<br />
                                        Rekomendasi terbaik:
                                        <span class="font-semibold"
                                            >1080×1080 px</span
                                        >
                                        (square)
                                    </div>
                                </div>
                            </div>

                            <InputError
                                :message="form.errors.images"
                                class="mt-2"
                            />
                            <div v-for="(error, key) in form.errors" :key="key">
                                <InputError
                                    v-if="key.startsWith('images.')"
                                    :message="error"
                                />
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Informasi Utama -->
                    <Card
                        class="border-none shadow-sm ring-1 ring-muted"
                        data-tour="product-form-info"
                    >
                        <CardHeader
                            ><CardTitle>Informasi Utama</CardTitle></CardHeader
                        >
                        <CardContent class="grid grid-cols-2 gap-6">
                            <!-- Kode Toko -->
                            <div class="space-y-2">
                                <Label>Kode Toko</Label>
                                <div
                                    v-if="isEdit"
                                    class="flex h-9 items-center"
                                >
                                    <span
                                        class="rounded border border-primary/20 bg-primary/5 px-3 py-1.5 font-mono text-sm font-bold tracking-widest text-primary"
                                    >
                                        {{ form.product_code || '—' }}
                                    </span>
                                </div>
                                <div v-else class="space-y-1">
                                    <Input
                                        v-model="form.product_code"
                                        placeholder="Contoh: GPU-001, ASUS-MB-01"
                                        class="font-mono uppercase"
                                        maxlength="30"
                                    />
                                    <p
                                        class="text-[10px] text-muted-foreground"
                                    >
                                        Kode unik toko fisik. Opsional, tapi
                                        harus unik jika diisi.
                                    </p>
                                </div>
                                <InputError
                                    :message="form.errors.product_code"
                                />
                            </div>

                            <!-- Kode Online -->
                            <div class="space-y-2">
                                <Label>Kode Online</Label>
                                <div class="flex h-9 items-center gap-2">
                                    <span
                                        v-if="isEdit && product?.online_code"
                                        class="rounded border border-emerald-200 bg-emerald-50 px-3 py-1.5 font-mono text-sm font-bold tracking-widest text-emerald-700"
                                    >
                                        {{ product.online_code }}
                                    </span>
                                    <span
                                        v-else
                                        class="text-sm text-muted-foreground italic"
                                        >Akan di-generate otomatis saat
                                        simpan</span
                                    >
                                </div>
                                <InputError
                                    :message="form.errors.online_code"
                                />
                                <p class="text-[10px] text-muted-foreground">
                                    Kode katalog online, di-generate otomatis
                                    oleh sistem.
                                </p>
                            </div>

                            <!-- Kategori -->
                            <div class="space-y-2">
                                <Label
                                    >Kategori
                                    <span class="font-bold text-red-500"
                                        >*</span
                                    ></Label
                                >
                                <ComboBox
                                    v-model="form.category_id"
                                    :options="categoryOptions"
                                    placeholder="Pilih Kategori..."
                                />
                                <InputError
                                    :message="form.errors.category_id"
                                />
                            </div>
                            <!-- Brand -->
                            <div class="space-y-2">
                                <Label
                                    >Brand
                                    <span
                                        class="text-xs font-normal text-muted-foreground"
                                        >(Opsional)</span
                                    ></Label
                                >
                                <ComboBox
                                    v-model="form.brand_id"
                                    :options="brandOptions"
                                    placeholder="Pilih Brand..."
                                />
                                <InputError :message="form.errors.brand_id" />
                            </div>

                            <!-- Kategori & Brand tambahan -->
                            <div class="space-y-2">
                                <Label
                                    >Kategori tambahan
                                    <span
                                        class="text-xs font-normal text-muted-foreground"
                                        >(Opsional)</span
                                    ></Label
                                >
                                <SelectTags
                                    v-model="form.extra_category_ids"
                                    :options="extraCategoryOptions"
                                    placeholder="Cari kategori..."
                                    empty-text="Kategori tidak ditemukan."
                                />
                                <InputError
                                    :message="form.errors.extra_category_ids"
                                />
                            </div>
                            <div class="space-y-2">
                                <Label
                                    >Brand tambahan
                                    <span
                                        class="text-xs font-normal text-muted-foreground"
                                        >(Opsional)</span
                                    ></Label
                                >
                                <SelectTags
                                    v-model="form.extra_brand_ids"
                                    :options="extraBrandOptions"
                                    placeholder="Cari brand..."
                                    empty-text="Brand tidak ditemukan."
                                />
                                <InputError :message="form.errors.extra_brand_ids" />
                            </div>
                            <p class="col-span-2 -mt-2 text-xs text-muted-foreground">
                                Tambahan cuma dipakai untuk filter dan pencarian di toko. Kode produk, laporan, komisi affiliate, dan diskon tetap memakai kategori dan brand utama.
                            </p>

                            <!-- Status Produk -->
                            <div class="col-span-2 mt-2 border-t py-2">
                                <div class="flex items-center gap-3">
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
                                    <div>
                                        <Label
                                            for="is_active"
                                            class="cursor-pointer text-sm font-bold"
                                            >Status Aktif</Label
                                        >
                                        <p
                                            class="text-[10px] text-muted-foreground"
                                        >
                                            Jika dinonaktifkan, produk tidak
                                            akan tampil di website publik.
                                        </p>
                                    </div>
                                </div>
                                <InputError :message="form.errors.is_active" />
                            </div>

                            <div class="col-span-2 space-y-2">
                                <Label
                                    >Nama Produk
                                    <span class="font-bold text-red-500"
                                        >*</span
                                    ></Label
                                >
                                <Input
                                    v-model="form.name"
                                    placeholder="Nama lengkap produk..."
                                />
                                <InputError :message="form.errors.name" />
                            </div>

                            <!-- Deskripsi Singkat -->
                            <div class="col-span-2 space-y-2">
                                <Label
                                    >Deskripsi Singkat
                                    <span
                                        class="text-xs font-normal text-muted-foreground"
                                        >(Opsional)</span
                                    ></Label
                                >
                                <Textarea
                                    v-model="form.short_description"
                                    rows="2"
                                    placeholder="Ringkasan 1–2 kalimat untuk card produk..."
                                />
                                <InputError
                                    :message="form.errors.short_description"
                                />
                            </div>

                            <!-- Deskripsi Lengkap -->
                            <div
                                class="col-span-2 space-y-2"
                                data-tour="product-form-description"
                            >
                                <Label
                                    >Deskripsi Lengkap
                                    <span class="font-bold text-red-500"
                                        >*</span
                                    ></Label
                                >
                                <TiptapEditor
                                    v-model="form.description"
                                    :upload-url="route('master.products.description-image')"
                                    placeholder="Tuliskan deskripsi lengkap produk..."
                                />
                                <InputError
                                    :message="form.errors.description"
                                />
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Spesifikasi Teknis -->
                    <Card
                        class="border-none shadow-sm ring-1 ring-muted"
                        data-tour="product-form-specs"
                    >
                        <CardHeader
                            class="flex flex-row items-center justify-between border-b pb-3"
                        >
                            <div>
                                <CardTitle>Spesifikasi Teknis</CardTitle>
                                <p class="mt-0.5 text-xs text-muted-foreground">
                                    Tambah tabel spesifikasi per section
                                    (opsional)
                                </p>
                            </div>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                @click="addSpecSection"
                            >
                                <Plus class="mr-1 h-3.5 w-3.5" /> Tambah Section
                            </Button>
                        </CardHeader>
                        <CardContent class="space-y-4 pt-4">
                            <div
                                v-if="form.specifications.length === 0"
                                class="rounded-xl border-2 border-dashed py-8 text-center text-sm text-muted-foreground"
                            >
                                Belum ada section spesifikasi.<br />
                                <span class="text-xs"
                                    >Klik
                                    <span class="font-semibold text-primary"
                                        >+ Tambah Section</span
                                    >
                                    untuk memulai.</span
                                >
                            </div>

                            <div
                                v-for="(section, si) in form.specifications"
                                :key="si"
                                class="space-y-3 rounded-xl border bg-muted/10 p-4"
                            >
                                <!-- Section header -->
                                <div class="flex items-center gap-2">
                                    <div class="flex-1">
                                        <Input
                                            v-model="section.section"
                                            placeholder="Nama section (contoh: 💾 Memory, ⚡ Power...)"
                                            class="bg-white font-semibold"
                                        />
                                        <InputError
                                            :message="
                                                getError(
                                                    `specifications.${si}.section`,
                                                )
                                            "
                                        />
                                    </div>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        class="h-8 w-8 shrink-0 text-destructive"
                                        @click="removeSpecSection(si)"
                                    >
                                        <Trash class="h-3.5 w-3.5" />
                                    </Button>
                                </div>

                                <!-- Rows -->
                                <div class="space-y-2">
                                    <div
                                        v-for="(row, ri) in section.rows"
                                        :key="ri"
                                        class="flex items-center gap-2"
                                    >
                                        <div class="flex-1">
                                            <Input
                                                v-model="row.label"
                                                placeholder="Label (contoh: VRAM)"
                                                class="bg-white"
                                            />
                                            <InputError
                                                :message="
                                                    getError(
                                                        `specifications.${si}.rows.${ri}.label`,
                                                    )
                                                "
                                            />
                                        </div>
                                        <div class="flex-1">
                                            <Input
                                                v-model="row.value"
                                                placeholder="Nilai (contoh: 24GB GDDR6X)"
                                                class="bg-white"
                                            />
                                            <InputError
                                                :message="
                                                    getError(
                                                        `specifications.${si}.rows.${ri}.value`,
                                                    )
                                                "
                                            />
                                        </div>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            class="h-8 w-8 shrink-0 text-muted-foreground"
                                            :disabled="section.rows.length <= 1"
                                            @click="removeSpecRow(si, ri)"
                                        >
                                            <X class="h-3.5 w-3.5" />
                                        </Button>
                                    </div>
                                </div>

                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    class="text-xs text-primary"
                                    @click="addSpecRow(si)"
                                >
                                    <Plus class="mr-1 h-3 w-3" /> Tambah Baris
                                </Button>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Performance Data -->
                    <Card
                        class="border-none shadow-sm ring-1 ring-muted"
                        data-tour="product-form-performance"
                    >
                        <CardHeader class="border-b pb-3">
                            <div>
                                <CardTitle>Performance Data</CardTitle>
                                <p class="mt-0.5 text-xs text-muted-foreground">
                                    Data performa produk untuk ditampilkan di
                                    halaman detail (opsional)
                                </p>
                            </div>
                        </CardHeader>
                        <CardContent class="space-y-4 pt-4">
                            <!-- Tab switcher -->
                            <div
                                class="flex w-fit gap-1 rounded-lg border bg-muted/30 p-1"
                            >
                                <button
                                    type="button"
                                    v-for="tab in [
                                        { key: 'gaming', label: '🎮 Gaming' },
                                        { key: 'office', label: '💼 Office' },
                                        { key: 'editing', label: '🎬 Editing' },
                                    ]"
                                    :key="tab.key"
                                    @click="
                                        activePerformanceAdminTab =
                                            tab.key as any
                                    "
                                    :class="[
                                        'rounded-md px-4 py-1.5 text-sm font-medium transition-colors',
                                        activePerformanceAdminTab === tab.key
                                            ? 'bg-white text-foreground shadow-sm'
                                            : 'text-muted-foreground hover:text-foreground',
                                    ]"
                                >
                                    {{ tab.label }}
                                </button>
                            </div>

                            <!-- Gaming Tab -->
                            <div
                                v-if="activePerformanceAdminTab === 'gaming'"
                                class="space-y-3"
                            >
                                <div
                                    v-if="
                                        form.performance_data.gaming.length ===
                                        0
                                    "
                                    class="rounded-xl border-2 border-dashed py-6 text-center text-sm text-muted-foreground"
                                >
                                    Belum ada data gaming.<br />
                                    <span class="text-xs"
                                        >Klik
                                        <span class="font-semibold text-primary"
                                            >+ Tambah Game</span
                                        >
                                        untuk memulai.</span
                                    >
                                </div>
                                <div
                                    v-for="(entry, i) in form.performance_data
                                        .gaming"
                                    :key="i"
                                    class="space-y-3 rounded-xl border bg-muted/10 p-4"
                                >
                                    <div class="flex items-center gap-2">
                                        <div class="flex-1 space-y-1">
                                            <Label
                                                class="text-xs text-muted-foreground"
                                                >Nama Game</Label
                                            >
                                            <Input
                                                v-model="entry.game"
                                                placeholder="Contoh: GTA V"
                                                class="bg-white"
                                            />
                                            <InputError
                                                :message="
                                                    getError(
                                                        `performance_data.gaming.${i}.game`,
                                                    )
                                                "
                                            />
                                        </div>
                                        <div class="flex-1 space-y-1">
                                            <Label
                                                class="text-xs text-muted-foreground"
                                                >URL/Upload Gambar Cover</Label
                                            >
                                            <div class="flex gap-2">
                                                <Input
                                                    v-model="entry.image"
                                                    placeholder="https://... atau upload ->"
                                                    class="flex-1 bg-white"
                                                />
                                                <div class="relative">
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        size="icon"
                                                        class="h-9 w-9"
                                                        @click="
                                                            (
                                                                $refs[
                                                                    `gameImg_${i}`
                                                                ] as any
                                                            )[0].click()
                                                        "
                                                    >
                                                        <Upload
                                                            class="h-4 w-4"
                                                        />
                                                    </Button>
                                                    <input
                                                        :ref="`gameImg_${i}`"
                                                        type="file"
                                                        class="hidden"
                                                        accept="image/*"
                                                        @change="
                                                            handlePerformanceImageUpload(
                                                                $event,
                                                                'gaming',
                                                                i,
                                                            )
                                                        "
                                                    />
                                                </div>
                                            </div>
                                            <InputError
                                                :message="
                                                    getError(
                                                        `performance_data.gaming.${i}.image`,
                                                    )
                                                "
                                            />
                                            <div
                                                v-if="
                                                    entry.image &&
                                                    entry.image.startsWith(
                                                        'data:',
                                                    )
                                                "
                                                class="mt-1 text-[10px] font-medium text-primary"
                                            >
                                                ✓ File siap diupload
                                            </div>
                                            <div
                                                v-else-if="
                                                    entry.image &&
                                                    !entry.image.startsWith(
                                                        'http',
                                                    )
                                                "
                                                class="mt-1 max-w-[200px] truncate text-[10px] text-muted-foreground"
                                            >
                                                Path: {{ entry.image }}
                                            </div>
                                        </div>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            class="mt-5 h-8 w-8 shrink-0 text-destructive"
                                            @click="removeGameEntry(i)"
                                        >
                                            <Trash class="h-3.5 w-3.5" />
                                        </Button>
                                    </div>
                                    <div class="grid grid-cols-3 gap-3">
                                        <div class="space-y-1">
                                            <Label
                                                class="text-xs text-muted-foreground"
                                                >FPS 1080p</Label
                                            >
                                            <Input
                                                type="number"
                                                v-model.number="
                                                    entry.fps['1080p']
                                                "
                                                placeholder="153"
                                                class="bg-white"
                                            />
                                            <InputError
                                                :message="
                                                    getError(
                                                        `performance_data.gaming.${i}.fps.1080p`,
                                                    )
                                                "
                                            />
                                        </div>
                                        <div class="space-y-1">
                                            <Label
                                                class="text-xs text-muted-foreground"
                                                >FPS 1440p</Label
                                            >
                                            <Input
                                                type="number"
                                                v-model.number="
                                                    entry.fps['1440p']
                                                "
                                                placeholder="97"
                                                class="bg-white"
                                            />
                                            <InputError
                                                :message="
                                                    getError(
                                                        `performance_data.gaming.${i}.fps.1440p`,
                                                    )
                                                "
                                            />
                                        </div>
                                        <div class="space-y-1">
                                            <Label
                                                class="text-xs text-muted-foreground"
                                                >FPS 4K</Label
                                            >
                                            <Input
                                                type="number"
                                                v-model.number="entry.fps['4k']"
                                                placeholder="45"
                                                class="bg-white"
                                            />
                                            <InputError
                                                :message="
                                                    getError(
                                                        `performance_data.gaming.${i}.fps.4k`,
                                                    )
                                                "
                                            />
                                        </div>
                                    </div>
                                </div>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    @click="addGameEntry"
                                >
                                    <Plus class="mr-1 h-3.5 w-3.5" /> Tambah
                                    Game
                                </Button>
                            </div>

                            <!-- Office Tab -->
                            <div
                                v-if="activePerformanceAdminTab === 'office'"
                                class="space-y-3"
                            >
                                <div
                                    v-if="
                                        form.performance_data.office.length ===
                                        0
                                    "
                                    class="rounded-xl border-2 border-dashed py-6 text-center text-sm text-muted-foreground"
                                >
                                    Belum ada data office.<br />
                                    <span class="text-xs"
                                        >Klik
                                        <span class="font-semibold text-primary"
                                            >+ Tambah Aplikasi</span
                                        >
                                        untuk memulai.</span
                                    >
                                </div>
                                <div
                                    v-for="(entry, i) in form.performance_data
                                        .office"
                                    :key="i"
                                    class="rounded-xl border bg-muted/10 p-4"
                                >
                                    <div class="flex items-end gap-2">
                                        <div class="flex-1 space-y-1">
                                            <Label
                                                class="text-xs text-muted-foreground"
                                                >Nama Aplikasi</Label
                                            >
                                            <Input
                                                v-model="entry.app"
                                                placeholder="Contoh: Microsoft Word"
                                                class="bg-white"
                                            />
                                            <InputError
                                                :message="
                                                    getError(
                                                        `performance_data.office.${i}.app`,
                                                    )
                                                "
                                            />
                                        </div>
                                        <div class="flex-1 space-y-1">
                                            <Label
                                                class="text-xs text-muted-foreground"
                                                >URL/Upload Gambar Logo</Label
                                            >
                                            <div class="flex gap-2">
                                                <Input
                                                    v-model="entry.image"
                                                    placeholder="https://..."
                                                    class="flex-1 bg-white"
                                                />
                                                <div class="relative">
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        size="icon"
                                                        class="h-9 w-9"
                                                        @click="
                                                            (
                                                                $refs[
                                                                    `offImg_${i}`
                                                                ] as any
                                                            )[0].click()
                                                        "
                                                    >
                                                        <Upload
                                                            class="h-4 w-4"
                                                        />
                                                    </Button>
                                                    <input
                                                        :ref="`offImg_${i}`"
                                                        type="file"
                                                        class="hidden"
                                                        accept="image/*"
                                                        @change="
                                                            handlePerformanceImageUpload(
                                                                $event,
                                                                'office',
                                                                i,
                                                            )
                                                        "
                                                    />
                                                </div>
                                            </div>
                                            <InputError
                                                :message="
                                                    getError(
                                                        `performance_data.office.${i}.image`,
                                                    )
                                                "
                                            />
                                            <div
                                                v-if="
                                                    entry.image &&
                                                    entry.image.startsWith(
                                                        'data:',
                                                    )
                                                "
                                                class="mt-1 text-[10px] font-medium text-primary"
                                            >
                                                ✓ File siap diupload
                                            </div>
                                            <div
                                                v-else-if="
                                                    entry.image &&
                                                    !entry.image.startsWith(
                                                        'http',
                                                    )
                                                "
                                                class="mt-1 max-w-[200px] truncate text-[10px] text-muted-foreground"
                                            >
                                                Path: {{ entry.image }}
                                            </div>
                                        </div>
                                        <div class="w-40 space-y-1">
                                            <Label
                                                class="text-xs text-muted-foreground"
                                                >Level Performa</Label
                                            >
                                            <select
                                                v-model="entry.level"
                                                class="h-9 w-full rounded-md border bg-white px-3 text-sm"
                                            >
                                                <option
                                                    v-for="lvl in PERFORMANCE_LEVELS"
                                                    :key="lvl"
                                                    :value="lvl"
                                                >
                                                    {{ lvl }}
                                                </option>
                                            </select>
                                            <InputError
                                                :message="
                                                    getError(
                                                        `performance_data.office.${i}.level`,
                                                    )
                                                "
                                            />
                                        </div>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            class="h-9 w-9 shrink-0 text-destructive"
                                            @click="removeOfficeEntry(i)"
                                        >
                                            <Trash class="h-3.5 w-3.5" />
                                        </Button>
                                    </div>
                                </div>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    @click="addOfficeEntry"
                                >
                                    <Plus class="mr-1 h-3.5 w-3.5" /> Tambah
                                    Aplikasi
                                </Button>
                            </div>

                            <!-- Editing Tab -->
                            <div
                                v-if="activePerformanceAdminTab === 'editing'"
                                class="space-y-3"
                            >
                                <div
                                    v-if="
                                        form.performance_data.editing.length ===
                                        0
                                    "
                                    class="rounded-xl border-2 border-dashed py-6 text-center text-sm text-muted-foreground"
                                >
                                    Belum ada data editing.<br />
                                    <span class="text-xs"
                                        >Klik
                                        <span class="font-semibold text-primary"
                                            >+ Tambah Aplikasi</span
                                        >
                                        untuk memulai.</span
                                    >
                                </div>
                                <div
                                    v-for="(entry, i) in form.performance_data
                                        .editing"
                                    :key="i"
                                    class="rounded-xl border bg-muted/10 p-4"
                                >
                                    <div class="flex items-end gap-2">
                                        <div class="flex-1 space-y-1">
                                            <Label
                                                class="text-xs text-muted-foreground"
                                                >Nama Aplikasi</Label
                                            >
                                            <Input
                                                v-model="entry.app"
                                                placeholder="Contoh: Adobe Premiere Pro"
                                                class="bg-white"
                                            />
                                            <InputError
                                                :message="
                                                    getError(
                                                        `performance_data.editing.${i}.app`,
                                                    )
                                                "
                                            />
                                        </div>
                                        <div class="flex-1 space-y-1">
                                            <Label
                                                class="text-xs text-muted-foreground"
                                                >URL/Upload Gambar Logo</Label
                                            >
                                            <div class="flex gap-2">
                                                <Input
                                                    v-model="entry.image"
                                                    placeholder="https://..."
                                                    class="flex-1 bg-white"
                                                />
                                                <div class="relative">
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        size="icon"
                                                        class="h-9 w-9"
                                                        @click="
                                                            (
                                                                $refs[
                                                                    `editImg_${i}`
                                                                ] as any
                                                            )[0].click()
                                                        "
                                                    >
                                                        <Upload
                                                            class="h-4 w-4"
                                                        />
                                                    </Button>
                                                    <input
                                                        :ref="`editImg_${i}`"
                                                        type="file"
                                                        class="hidden"
                                                        accept="image/*"
                                                        @change="
                                                            handlePerformanceImageUpload(
                                                                $event,
                                                                'editing',
                                                                i,
                                                            )
                                                        "
                                                    />
                                                </div>
                                            </div>
                                            <InputError
                                                :message="
                                                    getError(
                                                        `performance_data.editing.${i}.image`,
                                                    )
                                                "
                                            />
                                            <div
                                                v-if="
                                                    entry.image &&
                                                    entry.image.startsWith(
                                                        'data:',
                                                    )
                                                "
                                                class="mt-1 text-[10px] font-medium text-primary"
                                            >
                                                ✓ File siap diupload
                                            </div>
                                            <div
                                                v-else-if="
                                                    entry.image &&
                                                    !entry.image.startsWith(
                                                        'http',
                                                    )
                                                "
                                                class="mt-1 max-w-[200px] truncate text-[10px] text-muted-foreground"
                                            >
                                                Path: {{ entry.image }}
                                            </div>
                                        </div>
                                        <div class="w-40 space-y-1">
                                            <Label
                                                class="text-xs text-muted-foreground"
                                                >Level Performa</Label
                                            >
                                            <select
                                                v-model="entry.level"
                                                class="h-9 w-full rounded-md border bg-white px-3 text-sm"
                                            >
                                                <option
                                                    v-for="lvl in PERFORMANCE_LEVELS"
                                                    :key="lvl"
                                                    :value="lvl"
                                                >
                                                    {{ lvl }}
                                                </option>
                                            </select>
                                            <InputError
                                                :message="
                                                    getError(
                                                        `performance_data.editing.${i}.level`,
                                                    )
                                                "
                                            />
                                        </div>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            class="h-9 w-9 shrink-0 text-destructive"
                                            @click="removeEditingEntry(i)"
                                        >
                                            <Trash class="h-3.5 w-3.5" />
                                        </Button>
                                    </div>
                                </div>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    @click="addEditingEntry"
                                >
                                    <Plus class="mr-1 h-3.5 w-3.5" /> Tambah
                                    Aplikasi
                                </Button>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Detail Tambahan -->
                    <Card
                        class="border-none shadow-sm ring-1 ring-muted"
                        data-tour="product-form-tags"
                    >
                        <CardHeader
                            ><CardTitle>Detail Tambahan</CardTitle></CardHeader
                        >
                        <CardContent class="grid grid-cols-2 gap-6">
                            <div class="space-y-2">
                                <Label
                                    >Garansi
                                    <span
                                        class="text-xs font-normal text-muted-foreground"
                                        >(Opsional)</span
                                    ></Label
                                >
                                <Input
                                    v-model="form.warranty"
                                    placeholder="Contoh: 12 Bulan Resmi"
                                />
                                <InputError :message="form.errors.warranty" />
                            </div>
                            <div class="space-y-2">
                                <Label
                                    >Tags
                                    <span
                                        class="text-xs font-normal text-muted-foreground"
                                        >(Opsional)</span
                                    ></Label
                                >
                                <TagInput
                                    v-model="form.tags"
                                    :suggestions="existingTags"
                                    placeholder="gaming, amd, budget..."
                                />
                                <InputError :message="form.errors.tags" />
                            </div>
                            <div class="col-span-2 space-y-2">
                                <Label
                                    >Catatan Cicilan
                                    <span
                                        class="text-xs font-normal text-muted-foreground"
                                        >(Opsional)</span
                                    ></Label
                                >
                                <Input
                                    v-model="form.installment_note"
                                    placeholder="Contoh: Cicilan 0% mulai Rp 937.500/bulan (24 bulan via BCA/Mandiri/BNI)"
                                />
                                <p class="text-xs text-muted-foreground">
                                    Tampil di bawah harga pada halaman detail
                                    produk. Kosongkan kalau produk ini tidak
                                    ada cicilan — barisnya ikut hilang.
                                </p>
                                <InputError
                                    :message="form.errors.installment_note"
                                />
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Tabel SKU -->
                    <Card
                        class="overflow-hidden border-none shadow-sm ring-1 ring-muted"
                        data-tour="product-form-sku-table"
                    >
                        <CardHeader
                            class="flex flex-row items-center justify-between border-b bg-muted/30"
                        >
                            <CardTitle>
                                {{
                                    hasVariants
                                        ? 'Daftar Harga, Stok & Dimensi Varian'
                                        : 'Harga, Stok & Dimensi'
                                }}
                            </CardTitle>
                            <Badge variant="outline" class="font-bold"
                                >{{ form.skus.length }} SKU</Badge
                            >
                        </CardHeader>
                        <CardContent class="p-0">
                            <div
                                class="border-b bg-red-50/50 px-4 py-2"
                                v-if="form.errors.skus"
                            >
                                <InputError :message="form.errors.skus" />
                            </div>
                            <div class="overflow-x-auto">
                                <table class="w-full text-sm">
                                    <thead class="border-b bg-muted/50">
                                        <tr
                                            class="text-[11px] font-black tracking-wider text-muted-foreground uppercase"
                                        >
                                            <th
                                                v-if="hasVariants"
                                                class="p-3 text-left"
                                            >
                                                Varian
                                            </th>
                                            <th class="p-3 text-left">
                                                SKU Sistem
                                            </th>
                                            <th class="p-3 text-left">
                                                SKU Gudang
                                            </th>
                                            <th class="p-3 text-left">
                                                Harga Jual (Rp) *
                                            </th>
                                            <th class="p-3 text-left">
                                                Stok *
                                            </th>
                                            <th class="p-3 text-left">
                                                Berat (gr) *
                                            </th>
                                            <th class="p-3 text-left">
                                                P × L × T (cm)
                                            </th>
                                            <th
                                                v-if="hasVariants"
                                                class="p-3 text-left"
                                            >
                                                Gambar
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y">
                                        <tr
                                            v-for="(sku, idx) in form.skus"
                                            :key="idx"
                                            class="transition-colors hover:bg-muted/10"
                                        >
                                            <td v-if="hasVariants" class="p-3">
                                                <span
                                                    class="font-bold text-primary"
                                                    >{{ sku.name }}</span
                                                >
                                            </td>
                                            <td class="p-3">
                                                <span
                                                    class="inline-block max-w-[160px] truncate rounded bg-slate-100 px-2 py-1 font-mono text-[10px] text-slate-600"
                                                    :title="previewSkuCode(sku)"
                                                >
                                                    {{ previewSkuCode(sku) }}
                                                </span>
                                            </td>
                                            <td class="p-3">
                                                <Input
                                                    v-model="sku.warehouse_sku"
                                                    class="w-28 bg-white"
                                                    placeholder="—"
                                                />
                                                <InputError
                                                    :message="
                                                        getError(
                                                            `skus.${idx}.warehouse_sku`,
                                                        )
                                                    "
                                                />
                                            </td>
                                            <td class="p-3">
                                                <!-- Lebar di pembungkus: class InputCurrency cuma kena <input>, jadi label "Rp" ikut lebar sel kalau w-36 dipasang langsung. -->
                                                <div class="w-36">
                                                    <InputCurrency
                                                        v-model="sku.price"
                                                        class="bg-white"
                                                    />
                                                </div>
                                                <InputError
                                                    :message="
                                                        getError(
                                                            `skus.${idx}.price`,
                                                        )
                                                    "
                                                />
                                            </td>
                                            <td class="p-3">
                                                <Input
                                                    type="number"
                                                    v-model="sku.stock"
                                                    class="w-20 bg-white"
                                                />
                                                <InputError
                                                    :message="
                                                        getError(
                                                            `skus.${idx}.stock`,
                                                        )
                                                    "
                                                />
                                            </td>
                                            <td class="p-3">
                                                <Input
                                                    type="number"
                                                    v-model="sku.weight"
                                                    class="w-20 bg-white"
                                                    step="1"
                                                    min="0"
                                                />
                                                <InputError
                                                    :message="
                                                        getError(
                                                            `skus.${idx}.weight`,
                                                        )
                                                    "
                                                />
                                            </td>
                                            <td class="p-3">
                                                <div
                                                    class="flex items-center gap-1"
                                                >
                                                    <Input
                                                        type="number"
                                                        v-model="sku.length"
                                                        class="w-16 bg-white"
                                                        placeholder="P"
                                                        min="0"
                                                        step="1"
                                                    />
                                                    <span
                                                        class="text-xs text-muted-foreground"
                                                        >×</span
                                                    >
                                                    <Input
                                                        type="number"
                                                        v-model="sku.width"
                                                        class="w-16 bg-white"
                                                        placeholder="L"
                                                        min="0"
                                                        step="1"
                                                    />
                                                    <span
                                                        class="text-xs text-muted-foreground"
                                                        >×</span
                                                    >
                                                    <Input
                                                        type="number"
                                                        v-model="sku.height"
                                                        class="w-16 bg-white"
                                                        placeholder="T"
                                                        min="0"
                                                        step="1"
                                                    />
                                                </div>
                                                <InputError
                                                    :message="
                                                        getError(
                                                            `skus.${idx}.length`,
                                                        ) ||
                                                        getError(
                                                            `skus.${idx}.width`,
                                                        ) ||
                                                        getError(
                                                            `skus.${idx}.height`,
                                                        )
                                                    "
                                                />
                                            </td>
                                            <!-- Gambar per SKU (hanya jika produk punya varian) -->
                                            <td v-if="hasVariants" class="p-3">
                                                <Popover>
                                                    <PopoverTrigger as-child>
                                                        <button
                                                            type="button"
                                                            class="group flex min-w-[96px] items-center gap-2 rounded-lg border border-dashed border-muted-foreground/40 bg-muted/30 px-2 py-1.5 transition-all hover:border-primary/50 hover:bg-muted/60"
                                                        >
                                                            <template
                                                                v-if="
                                                                    sku.image_key &&
                                                                    mediaList.find(
                                                                        (m) =>
                                                                            m.key ===
                                                                            sku.image_key,
                                                                    )
                                                                "
                                                            >
                                                                <img
                                                                    :src="
                                                                        mediaList.find(
                                                                            (
                                                                                m,
                                                                            ) =>
                                                                                m.key ===
                                                                                sku.image_key,
                                                                        )?.src
                                                                    "
                                                                    class="h-8 w-8 flex-shrink-0 rounded object-cover ring-1 ring-primary/30"
                                                                    alt="preview"
                                                                />
                                                                <span
                                                                    class="text-[11px] leading-tight text-muted-foreground"
                                                                >
                                                                    Gambar
                                                                    {{
                                                                        mediaList
                                                                            .filter(
                                                                                (
                                                                                    x,
                                                                                ) =>
                                                                                    x.type ===
                                                                                    'image',
                                                                            )
                                                                            .findIndex(
                                                                                (
                                                                                    x,
                                                                                ) =>
                                                                                    x.key ===
                                                                                    sku.image_key,
                                                                            ) +
                                                                        1
                                                                    }}
                                                                </span>
                                                            </template>
                                                            <template v-else>
                                                                <div
                                                                    class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded bg-muted"
                                                                >
                                                                    <svg
                                                                        class="h-4 w-4 text-muted-foreground"
                                                                        fill="none"
                                                                        stroke="currentColor"
                                                                        viewBox="0 0 24 24"
                                                                    >
                                                                        <path
                                                                            stroke-linecap="round"
                                                                            stroke-linejoin="round"
                                                                            stroke-width="2"
                                                                            d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"
                                                                        />
                                                                    </svg>
                                                                </div>
                                                                <span
                                                                    class="text-[11px] text-muted-foreground"
                                                                    >Pilih
                                                                    foto</span
                                                                >
                                                            </template>
                                                        </button>
                                                    </PopoverTrigger>
                                                    <PopoverContent
                                                        class="w-64 p-2"
                                                        align="start"
                                                    >
                                                        <p
                                                            class="mb-2 px-1 text-[11px] font-semibold tracking-wide text-muted-foreground uppercase"
                                                        >
                                                            Pilih Gambar untuk
                                                            Varian
                                                        </p>
                                                        <div
                                                            class="grid grid-cols-4 gap-1.5"
                                                        >
                                                            <!-- Opsi hapus pilihan -->
                                                            <button
                                                                type="button"
                                                                class="relative flex aspect-square items-center justify-center rounded-md border-2 bg-muted/40 transition-colors hover:bg-muted"
                                                                :class="
                                                                    !sku.image_key
                                                                        ? 'border-primary ring-1 ring-primary/30'
                                                                        : 'border-transparent'
                                                                "
                                                                @click="
                                                                    sku.image_key =
                                                                        null
                                                                "
                                                            >
                                                                <svg
                                                                    class="h-4 w-4 text-muted-foreground"
                                                                    fill="none"
                                                                    stroke="currentColor"
                                                                    viewBox="0 0 24 24"
                                                                >
                                                                    <path
                                                                        stroke-linecap="round"
                                                                        stroke-linejoin="round"
                                                                        stroke-width="2"
                                                                        d="M6 18L18 6M6 6l12 12"
                                                                    />
                                                                </svg>
                                                            </button>
                                                            <!-- Thumbnail semua gambar (new & existing) -->
                                                            <button
                                                                v-for="(
                                                                    m, mi
                                                                ) in mediaList.filter(
                                                                    (x) =>
                                                                        x.type ===
                                                                        'image',
                                                                )"
                                                                :key="m.key"
                                                                type="button"
                                                                class="relative aspect-square overflow-hidden rounded-md border-2 transition-all hover:opacity-90"
                                                                :class="
                                                                    sku.image_key ===
                                                                    m.key
                                                                        ? 'border-primary ring-1 ring-primary/30'
                                                                        : 'border-transparent'
                                                                "
                                                                :title="`Gambar ${mi + 1}${!m.isExisting ? ' (belum disimpan)' : ''}`"
                                                                @click="
                                                                    sku.image_key =
                                                                        m.key
                                                                "
                                                            >
                                                                <img
                                                                    :src="m.src"
                                                                    :alt="`Gambar ${mi + 1}`"
                                                                    class="h-full w-full object-cover"
                                                                />
                                                                <!-- Badge biru untuk gambar baru -->
                                                                <div
                                                                    v-if="
                                                                        !m.isExisting
                                                                    "
                                                                    class="absolute top-0.5 left-0.5 rounded bg-blue-500 px-0.5 text-[7px] leading-tight font-bold text-white"
                                                                >
                                                                    NEW
                                                                </div>
                                                                <div
                                                                    v-if="
                                                                        sku.image_key ===
                                                                        m.key
                                                                    "
                                                                    class="absolute inset-0 flex items-center justify-center bg-primary/10"
                                                                >
                                                                    <svg
                                                                        class="h-4 w-4 text-primary drop-shadow"
                                                                        fill="currentColor"
                                                                        viewBox="0 0 20 20"
                                                                    >
                                                                        <path
                                                                            fill-rule="evenodd"
                                                                            d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"
                                                                            clip-rule="evenodd"
                                                                        />
                                                                    </svg>
                                                                </div>
                                                            </button>
                                                        </div>
                                                        <p
                                                            v-if="
                                                                mediaList.filter(
                                                                    (x) =>
                                                                        x.type ===
                                                                        'image',
                                                                ).length === 0
                                                            "
                                                            class="py-3 text-center text-[11px] text-muted-foreground"
                                                        >
                                                            Belum ada gambar di
                                                            galeri produk.
                                                        </p>
                                                    </PopoverContent>
                                                </Popover>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <!-- Sidebar: Konfigurasi Varian -->
                <div class="space-y-6">
                    <Card
                        class="sticky top-24 border-none shadow-sm ring-1 ring-muted"
                        data-tour="product-form-variants"
                    >
                        <CardHeader
                            class="flex flex-row items-center justify-between border-b pb-4"
                        >
                            <div>
                                <CardTitle class="text-lg"
                                    >Konfigurasi Varian</CardTitle
                                >
                                <p
                                    class="mt-1 text-[11px] text-muted-foreground"
                                >
                                    Atur Warna, Ukuran, dll.
                                </p>
                            </div>
                            <Button
                                variant="outline"
                                size="sm"
                                type="button"
                                @click="addAttribute"
                                class="h-8"
                            >
                                <Plus class="mr-1 h-3 w-3" /> Atribut
                            </Button>
                        </CardHeader>
                        <CardContent class="space-y-6 pt-6">
                            <div
                                v-if="form.attributes.length === 0"
                                class="rounded-xl border-2 border-dashed py-8 text-center text-sm text-muted-foreground"
                            >
                                Produk tanpa varian — 1 SKU otomatis
                                tersedia.<br />
                                <span class="text-xs"
                                    >Klik
                                    <span class="font-semibold text-primary"
                                        >+ Atribut</span
                                    >
                                    jika produk punya varian.</span
                                >
                            </div>

                            <div
                                v-for="(attr, idx) in form.attributes"
                                :key="idx"
                                class="relative rounded-xl border bg-muted/20 p-4"
                            >
                                <Button
                                    v-if="form.attributes.length > 1"
                                    variant="ghost"
                                    size="icon"
                                    class="absolute -top-2 -right-2 h-6 w-6 rounded-full bg-red-500 text-white shadow-md hover:bg-red-600"
                                    @click="removeAttribute(idx)"
                                >
                                    <Trash class="h-3 w-3" />
                                </Button>

                                <div class="space-y-4">
                                    <div class="space-y-2">
                                        <Label
                                            class="text-[10px] font-black tracking-widest text-muted-foreground uppercase"
                                            >Nama Atribut</Label
                                        >
                                        <Input
                                            v-model="attr.name"
                                            placeholder="Misal: Warna"
                                            class="bg-white"
                                        />
                                        <InputError
                                            :message="
                                                form.errors[
                                                    `attributes.${idx}.name`
                                                ]
                                            "
                                        />
                                    </div>
                                    <div class="space-y-2">
                                        <Label
                                            class="text-[10px] font-black tracking-widest text-muted-foreground uppercase"
                                            >Nilai (Pisahkan Koma)</Label
                                        >
                                        <Textarea
                                            placeholder="Merah, Hitam, Putih"
                                            class="min-h-[80px] resize-none bg-white"
                                            :model-value="
                                                attr.values.join(', ')
                                            "
                                            @input="
                                                (e: any) =>
                                                    (attr.values =
                                                        e.target.value
                                                            .split(',')
                                                            .filter(
                                                                (v: string) =>
                                                                    v.trim() !==
                                                                    '',
                                                            )
                                                            .map((v: string) =>
                                                                v.trim(),
                                                            ))
                                            "
                                        />
                                        <InputError
                                            :message="
                                                form.errors[
                                                    `attributes.${idx}.values`
                                                ]
                                            "
                                        />
                                    </div>
                                </div>
                            </div>

                            <div
                                v-if="isEdit && form.attributes.length > 0"
                                class="flex gap-3 rounded-lg border border-blue-100 bg-blue-50 p-3"
                            >
                                <div class="text-sm text-blue-500">ℹ️</div>
                                <p
                                    class="text-[11px] leading-tight text-blue-800"
                                >
                                    Menambah nilai varian baru akan generate SKU
                                    baru. SKU lama tetap tersimpan.
                                </p>
                            </div>
                            <div
                                v-else-if="form.attributes.length > 0"
                                class="rounded-lg border border-primary/10 bg-primary/5 p-3"
                            >
                                <p
                                    class="text-[11px] leading-relaxed text-primary/80 italic"
                                >
                                    * Nilai atribut yang diisi akan otomatis
                                    men-generate tabel SKU secara real-time.
                                </p>
                            </div>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </form>

        <AlertDialog
            :open="codeChangeDialog"
            @update:open="(val) => (codeChangeDialog = val)"
        >
            <AlertDialogContent>
                <AlertDialogHeader>
                    <AlertDialogTitle
                        >Kode Online Akan Berubah</AlertDialogTitle
                    >
                    <AlertDialogDescription>
                        Brand/kategori diganti — kode online berubah dari
                        <span class="font-mono font-bold">{{
                            codeChangeInfo?.old_code
                        }}</span>
                        menjadi
                        <span class="font-mono font-bold">{{
                            codeChangeInfo?.new_code
                        }}</span
                        >. Ada {{ codeChangeInfo?.affected_rules }} aturan
                        komisi affiliate yang memakai kode SKU lama produk ini.
                        Pilih: biarkan kode lama tetap berlaku untuk aturan
                        tersebut, atau ubah semua kode SKU & aturan affiliate ke
                        kode baru.
                    </AlertDialogDescription>
                </AlertDialogHeader>
                <AlertDialogFooter>
                    <AlertDialogCancel>Batal</AlertDialogCancel>
                    <Button variant="outline" @click="confirmCodeChange('keep')"
                        >Tetap Pakai Kode Lama</Button
                    >
                    <Button @click="confirmCodeChange('cascade')"
                        >Ubah Semua Kode Terkait</Button
                    >
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>
    </AppLayout>
</template>
