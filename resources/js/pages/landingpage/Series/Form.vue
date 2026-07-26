<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    ArrowLeft,
    CheckSquare,
    Image as ImageIcon,
    LayoutGrid,
    ListChecks,
    Package,
    Plus,
    Save,
    Search,
    Square,
    Trash2,
    X,
} from 'lucide-vue-next';
import { computed, reactive, ref, toRaw, watch } from 'vue';
import { toast } from 'vue-sonner';

interface ProductOption {
    id: string;
    name: string;
    brand: string;
    image: string;
    min_price: number;
}

interface FeatureBlock {
    title: string;
    description: string;
    layout: 'left' | 'right';
    image: string | null; // raw storage path (existing)
}

interface SeriesData {
    id?: string;
    name: string;
    slug: string;
    is_active: boolean;
    sort_order: number;
    tagline: string | null;
    hero_description: string | null;
    story: string | null;
    theme_color: string;
    hero_image: string | null; // /storage/... URL for preview
    config: Record<string, any>;
    feature_blocks: FeatureBlock[];
    gallery: string[]; // raw storage paths
    specs: { label: string; value: string }[];
    product_ids: string[];
}

const props = defineProps<{
    series?: SeriesData | null;
    products: ProductOption[];
}>();

const isEdit = computed(() => !!props.series?.id);

const storageUrl = (p: string) =>
    p.startsWith('/') || p.startsWith('http') ? p : `/storage/${p}`;

// ─── Config (colors + CTA) ────────────────────────────────────
const configData = reactive<Record<string, any>>({
    bg_color: '#0b0c10',
    text_color: '#ffffff',
    btn_color: '',
    btn_text_color: '#ffffff',
    cta_text: '',
    cta_link: '',
    ...(props.series?.config ?? {}),
});

// ─── Feature blocks (local editing state) ─────────────────────
interface BlockState extends FeatureBlock {
    _file: File | null;
    _preview: string | null;
}
const blocks = ref<BlockState[]>(
    (props.series?.feature_blocks ?? []).map((b) => ({
        title: b.title ?? '',
        description: b.description ?? '',
        layout: b.layout ?? 'left',
        image: b.image ?? null,
        _file: null,
        _preview: b.image ? storageUrl(b.image) : null,
    })),
);
const addBlock = () =>
    blocks.value.push({
        title: '',
        description: '',
        layout: blocks.value.length % 2 === 0 ? 'left' : 'right',
        image: null,
        _file: null,
        _preview: null,
    });
const removeBlock = (i: number) => blocks.value.splice(i, 1);
const onBlockImage = (i: number, e: Event) => {
    const file = (e.target as HTMLInputElement).files?.[0];
    if (!file) return;
    blocks.value[i]._file = file;
    blocks.value[i]._preview = URL.createObjectURL(file);
};

// ─── Gallery ──────────────────────────────────────────────────
interface GalleryItem {
    path: string | null; // existing raw path
    file: File | null;
    preview: string;
}
const gallery = ref<GalleryItem[]>(
    (props.series?.gallery ?? []).map((p) => ({
        path: p,
        file: null,
        preview: storageUrl(p),
    })),
);
const onGalleryAdd = (e: Event) => {
    const files = (e.target as HTMLInputElement).files;
    if (!files) return;
    Array.from(files).forEach((file) =>
        gallery.value.push({
            path: null,
            file,
            preview: URL.createObjectURL(file),
        }),
    );
    (e.target as HTMLInputElement).value = '';
};
const removeGallery = (i: number) => gallery.value.splice(i, 1);

// ─── Specs ────────────────────────────────────────────────────
const specs = ref<{ label: string; value: string }[]>(
    props.series?.specs?.length
        ? [...props.series.specs]
        : [],
);
const addSpec = () => specs.value.push({ label: '', value: '' });
const removeSpec = (i: number) => specs.value.splice(i, 1);

// ─── Product picker ───────────────────────────────────────────
const productSearch = ref('');
const filteredProducts = computed(() => {
    const q = productSearch.value.trim().toLowerCase();
    if (!q) return props.products;
    return props.products.filter(
        (p) =>
            p.name.toLowerCase().includes(q) ||
            p.brand.toLowerCase().includes(q),
    );
});
const isSelected = (id: string) => form.product_ids.includes(id);
const toggleProduct = (id: string) => {
    if (form.product_ids.includes(id))
        form.product_ids = form.product_ids.filter((x) => x !== id);
    else form.product_ids = [...form.product_ids, id];
};
const clearProducts = () => (form.product_ids = []);
const fmt = (n: number) => 'Rp ' + Math.round(n).toLocaleString('id-ID');

// ─── Hero image ───────────────────────────────────────────────
const heroPreview = ref<string | null>(props.series?.hero_image ?? null);
const onHeroImage = (e: Event) => {
    const file = (e.target as HTMLInputElement).files?.[0];
    if (!file) return;
    form.hero_image = file;
    form.remove_hero_image = false;
    heroPreview.value = URL.createObjectURL(file);
};
const removeHero = () => {
    form.hero_image = null;
    heroPreview.value = null;
    form.remove_hero_image = true;
};

// ─── Form ─────────────────────────────────────────────────────
const form = useForm({
    name: props.series?.name ?? '',
    slug: props.series?.slug ?? '',
    is_active: props.series?.is_active ?? true,
    sort_order: props.series?.sort_order ?? 0,
    tagline: props.series?.tagline ?? '',
    hero_description: props.series?.hero_description ?? '',
    story: props.series?.story ?? '',
    theme_color: props.series?.theme_color ?? '#2563eb',
    config: {} as Record<string, any>,
    feature_blocks: [] as FeatureBlock[],
    feature_block_files: [] as (File | null)[],
    gallery: [] as string[],
    gallery_files: [] as File[],
    specs: [] as { label: string; value: string }[],
    product_ids: props.series?.product_ids ?? ([] as string[]),
    hero_image: null as File | null,
    remove_hero_image: false,
});

// Auto slug from name on create
watch(
    () => form.name,
    (val) => {
        if (!isEdit.value)
            form.slug = val
                .toLowerCase()
                .replace(/[^a-z0-9\s-]/g, '')
                .trim()
                .replace(/\s+/g, '-');
    },
);

const submit = () => {
    // Sync nested editors into the form payload.
    form.config = { ...toRaw(configData) };
    form.feature_blocks = blocks.value.map((b) => ({
        title: b.title,
        description: b.description,
        layout: b.layout,
        image: b.image, // raw path kept; replaced server-side if a file exists
    }));
    form.feature_block_files = blocks.value.map((b) => b._file);
    form.gallery = gallery.value
        .filter((g) => g.path)
        .map((g) => g.path as string);
    form.gallery_files = gallery.value
        .filter((g) => g.file)
        .map((g) => g.file as File);
    form.specs = specs.value.filter((s) => s.label || s.value);

    const url = isEdit.value
        ? route('landingpage.series.update', props.series!.id)
        : route('landingpage.series.store');

    const options = {
        forceFormData: true,
        onSuccess: () =>
            toast.success(
                isEdit.value
                    ? 'Series berhasil diperbarui.'
                    : 'Series berhasil dibuat.',
            ),
        onError: (err: Record<string, string>) =>
            toast.error(
                Object.values(err)[0] ?? 'Terjadi kesalahan, periksa form.',
            ),
    };

    if (isEdit.value) {
        form.transform((d) => ({ ...d, _method: 'PUT' })).post(url, options);
    } else {
        form.post(url, options);
    }
};

const breadcrumbs = [
    { title: 'Halaman Depan', href: '#' },
    { title: 'Series / Portfolio', href: route('landingpage.series.index') },
    { title: isEdit.value ? 'Edit Series' : 'Buat Series', href: '#' },
];
</script>

<template>
    <Head :title="isEdit ? 'Edit Series' : 'Buat Series'" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <form @submit.prevent="submit" class="mx-auto max-w-7xl space-y-6 p-6">
            <!-- Header -->
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-4">
                    <Link :href="route('landingpage.series.index')">
                        <Button type="button" variant="outline" size="icon">
                            <ArrowLeft class="h-4 w-4" />
                        </Button>
                    </Link>
                    <h1
                        class="flex items-center gap-2 text-2xl font-bold tracking-tight"
                    >
                        <LayoutGrid class="h-5 w-5 text-primary" />
                        {{ isEdit ? 'Edit Series' : 'Buat Series' }}
                    </h1>
                </div>
                <Button type="submit" :disabled="form.processing" class="gap-2 px-6">
                    <Save class="h-4 w-4" />
                    {{ form.processing ? 'Menyimpan...' : 'Simpan' }}
                </Button>
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <!-- Kiri: konten -->
                <div class="space-y-6 lg:col-span-2">
                    <!-- Info dasar -->
                    <Card>
                        <CardHeader>
                            <CardTitle class="flex items-center gap-2 text-base">
                                <LayoutGrid class="h-4 w-4" /> Informasi Series
                            </CardTitle>
                        </CardHeader>
                        <CardContent class="flex flex-col gap-4">
                            <div class="flex flex-col gap-1.5">
                                <Label
                                    >Nama Series
                                    <span class="text-destructive">*</span></Label
                                >
                                <Input
                                    v-model="form.name"
                                    placeholder="Contoh: Minecraft x Jaya PC"
                                />
                                <p
                                    v-if="form.errors.name"
                                    class="text-xs text-destructive"
                                >
                                    {{ form.errors.name }}
                                </p>
                            </div>
                            <div class="flex flex-col gap-1.5">
                                <Label
                                    >Slug URL
                                    <span class="text-destructive">*</span></Label
                                >
                                <div class="flex items-center">
                                    <span
                                        class="flex h-9 items-center rounded-l-md border border-r-0 bg-muted px-3 text-sm whitespace-nowrap text-muted-foreground"
                                        >/series/</span
                                    >
                                    <Input
                                        v-model="form.slug"
                                        class="rounded-l-none"
                                        placeholder="minecraft-x-jaya-pc"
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
                                <Label>Tagline</Label>
                                <Input
                                    v-model="form.tagline"
                                    placeholder="Craft, Mine, Customise!"
                                />
                            </div>
                            <div class="flex flex-col gap-1.5">
                                <Label>Deskripsi Hero</Label>
                                <Textarea
                                    v-model="form.hero_description"
                                    rows="2"
                                    placeholder="Kalimat pendukung di bawah judul hero."
                                />
                            </div>
                            <div class="flex flex-col gap-1.5">
                                <Label>Cerita / Intro (opsional)</Label>
                                <Textarea
                                    v-model="form.story"
                                    rows="4"
                                    placeholder="Narasi tentang series / portfolio ini."
                                />
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Feature blocks -->
                    <Card>
                        <CardHeader>
                            <div class="flex items-center justify-between">
                                <CardTitle
                                    class="flex items-center gap-2 text-base"
                                >
                                    <ListChecks class="h-4 w-4" /> Feature Blocks
                                </CardTitle>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    class="gap-1.5"
                                    @click="addBlock"
                                >
                                    <Plus class="h-3.5 w-3.5" /> Tambah Blok
                                </Button>
                            </div>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <p class="rounded-md bg-muted/40 px-3 py-2 text-[11px] leading-relaxed text-muted-foreground">
                                <span class="font-semibold text-foreground">Ukuran gambar blok:</span>
                                tampil rasio 4:3 di halaman. Rekomendasi
                                <span class="font-semibold">1200×900px</span> agar tajam. JPG/PNG/WEBP, maks. 3 MB.
                            </p>
                            <p
                                v-if="blocks.length === 0"
                                class="py-4 text-center text-sm text-muted-foreground"
                            >
                                Belum ada blok. Tambahkan blok berisi gambar +
                                teks yang tampil bergantian.
                            </p>
                            <div
                                v-for="(block, i) in blocks"
                                :key="i"
                                class="rounded-lg border p-4"
                            >
                                <div class="mb-3 flex items-center justify-between">
                                    <span
                                        class="text-xs font-semibold text-muted-foreground"
                                        >Blok #{{ i + 1 }}</span
                                    >
                                    <div class="flex items-center gap-2">
                                        <div class="flex rounded-md border p-0.5">
                                            <button
                                                type="button"
                                                class="rounded px-2 py-0.5 text-xs"
                                                :class="
                                                    block.layout === 'left'
                                                        ? 'bg-primary text-primary-foreground'
                                                        : 'text-muted-foreground'
                                                "
                                                @click="block.layout = 'left'"
                                            >
                                                Gambar kiri
                                            </button>
                                            <button
                                                type="button"
                                                class="rounded px-2 py-0.5 text-xs"
                                                :class="
                                                    block.layout === 'right'
                                                        ? 'bg-primary text-primary-foreground'
                                                        : 'text-muted-foreground'
                                                "
                                                @click="block.layout = 'right'"
                                            >
                                                Gambar kanan
                                            </button>
                                        </div>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            class="h-7 w-7 p-0 text-destructive"
                                            @click="removeBlock(i)"
                                        >
                                            <Trash2 class="h-3.5 w-3.5" />
                                        </Button>
                                    </div>
                                </div>
                                <div class="grid gap-3 sm:grid-cols-[120px_1fr]">
                                    <div>
                                        <label
                                            class="relative flex aspect-square cursor-pointer items-center justify-center overflow-hidden rounded-lg border-2 border-dashed bg-muted/30 hover:bg-muted/50"
                                        >
                                            <img
                                                v-if="block._preview"
                                                :src="block._preview"
                                                class="h-full w-full object-cover"
                                            />
                                            <ImageIcon
                                                v-else
                                                class="h-6 w-6 text-muted-foreground"
                                            />
                                            <input
                                                type="file"
                                                accept="image/jpeg,image/png,image/webp"
                                                class="hidden"
                                                @change="onBlockImage(i, $event)"
                                            />
                                        </label>
                                    </div>
                                    <div class="space-y-2">
                                        <Input
                                            v-model="block.title"
                                            placeholder="Judul blok"
                                        />
                                        <Textarea
                                            v-model="block.description"
                                            rows="3"
                                            placeholder="Deskripsi blok"
                                        />
                                    </div>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Gallery -->
                    <Card>
                        <CardHeader>
                            <CardTitle class="flex items-center gap-2 text-base">
                                <ImageIcon class="h-4 w-4" /> Galeri
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <p class="mb-3 rounded-md bg-muted/40 px-3 py-2 text-[11px] leading-relaxed text-muted-foreground">
                                <span class="font-semibold text-foreground">Ukuran galeri:</span>
                                rasio bebas (tampil masonry). Rekomendasi sisi terpanjang
                                <span class="font-semibold">min. 1200px</span> (mis. 1200×1200px atau 1600×1200px). JPG/PNG/WEBP, maks. 3 MB.
                            </p>
                            <div class="grid grid-cols-3 gap-3 sm:grid-cols-4">
                                <div
                                    v-for="(g, i) in gallery"
                                    :key="i"
                                    class="relative aspect-square overflow-hidden rounded-lg border"
                                >
                                    <img
                                        :src="g.preview"
                                        class="h-full w-full object-cover"
                                    />
                                    <button
                                        type="button"
                                        class="absolute top-1 right-1 rounded-full bg-black/60 p-1 text-white hover:bg-black/80"
                                        @click="removeGallery(i)"
                                    >
                                        <X class="h-3 w-3" />
                                    </button>
                                </div>
                                <label
                                    class="flex aspect-square cursor-pointer flex-col items-center justify-center gap-1 rounded-lg border-2 border-dashed bg-muted/30 hover:bg-muted/50"
                                >
                                    <Plus class="h-5 w-5 text-muted-foreground" />
                                    <span class="text-[10px] text-muted-foreground"
                                        >Tambah</span
                                    >
                                    <input
                                        type="file"
                                        accept="image/jpeg,image/png,image/webp"
                                        multiple
                                        class="hidden"
                                        @change="onGalleryAdd"
                                    />
                                </label>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Specs -->
                    <Card>
                        <CardHeader>
                            <div class="flex items-center justify-between">
                                <CardTitle
                                    class="flex items-center gap-2 text-base"
                                >
                                    <ListChecks class="h-4 w-4" /> Spesifikasi
                                </CardTitle>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    class="gap-1.5"
                                    @click="addSpec"
                                >
                                    <Plus class="h-3.5 w-3.5" /> Tambah
                                </Button>
                            </div>
                        </CardHeader>
                        <CardContent class="space-y-2">
                            <p
                                v-if="specs.length === 0"
                                class="py-2 text-center text-sm text-muted-foreground"
                            >
                                Belum ada baris spesifikasi.
                            </p>
                            <div
                                v-for="(spec, i) in specs"
                                :key="i"
                                class="flex items-center gap-2"
                            >
                                <Input
                                    v-model="spec.label"
                                    placeholder="Label (mis. Chassis)"
                                    class="flex-1"
                                />
                                <Input
                                    v-model="spec.value"
                                    placeholder="Nilai (mis. DeepCool MACUBE 110)"
                                    class="flex-1"
                                />
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    class="h-8 w-8 shrink-0 p-0 text-destructive"
                                    @click="removeSpec(i)"
                                >
                                    <Trash2 class="h-3.5 w-3.5" />
                                </Button>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Produk -->
                    <Card>
                        <CardHeader>
                            <div class="flex items-center justify-between">
                                <CardTitle
                                    class="flex items-center gap-2 text-base"
                                >
                                    <Package class="h-4 w-4" /> Produk
                                    <Badge variant="outline" class="ml-1"
                                        >{{ form.product_ids.length }}
                                        dipilih</Badge
                                    >
                                </CardTitle>
                                <Button
                                    v-if="form.product_ids.length"
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    @click="clearProducts"
                                    >Hapus Semua</Button
                                >
                            </div>
                        </CardHeader>
                        <CardContent class="space-y-3">
                            <div class="relative">
                                <Search
                                    class="pointer-events-none absolute top-1/2 left-2.5 h-4 w-4 -translate-y-1/2 text-muted-foreground"
                                />
                                <Input
                                    v-model="productSearch"
                                    class="pl-8"
                                    placeholder="Cari produk / brand..."
                                />
                            </div>
                            <div
                                class="grid max-h-96 grid-cols-1 gap-2 overflow-y-auto sm:grid-cols-2"
                            >
                                <button
                                    v-for="p in filteredProducts"
                                    :key="p.id"
                                    type="button"
                                    @click="toggleProduct(p.id)"
                                    :class="[
                                        'flex items-center gap-3 rounded-lg border p-2.5 text-left transition-all',
                                        isSelected(p.id)
                                            ? 'border-primary bg-primary/5'
                                            : 'border-border bg-background hover:bg-muted',
                                    ]"
                                >
                                    <img
                                        :src="p.image"
                                        :alt="p.name"
                                        class="h-10 w-10 shrink-0 rounded-md border bg-muted object-cover"
                                    />
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-medium">
                                            {{ p.name }}
                                        </p>
                                        <p class="text-xs text-muted-foreground">
                                            {{ p.brand }} · {{ fmt(p.min_price) }}
                                        </p>
                                    </div>
                                    <component
                                        :is="isSelected(p.id) ? CheckSquare : Square"
                                        :class="[
                                            'h-4 w-4 shrink-0',
                                            isSelected(p.id)
                                                ? 'text-primary'
                                                : 'text-muted-foreground',
                                        ]"
                                    />
                                </button>
                            </div>
                            <p
                                v-if="form.errors.product_ids"
                                class="text-xs text-destructive"
                            >
                                {{ form.errors.product_ids }}
                            </p>
                        </CardContent>
                    </Card>
                </div>

                <!-- Kanan: pengaturan -->
                <div class="space-y-6">
                    <Card>
                        <CardHeader>
                            <CardTitle class="text-base">Status</CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <div class="flex items-center justify-between">
                                <Label>Aktifkan Series</Label>
                                <button
                                    type="button"
                                    role="switch"
                                    :aria-checked="form.is_active"
                                    @click="form.is_active = !form.is_active"
                                    class="relative inline-flex h-5 w-9 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors"
                                    :class="form.is_active ? 'bg-primary' : 'bg-input'"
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
                            <div class="flex flex-col gap-1.5">
                                <Label>Urutan (sort order)</Label>
                                <Input
                                    v-model.number="form.sort_order"
                                    type="number"
                                    min="0"
                                />
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle
                                class="flex items-center gap-2 text-base"
                            >
                                <ImageIcon class="h-4 w-4" /> Tema & Hero
                            </CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-4">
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
                                    />
                                </div>
                            </div>
                            <div class="flex flex-col gap-1.5">
                                <Label>Gambar Hero</Label>
                                <div
                                    v-if="heroPreview"
                                    class="relative aspect-video overflow-hidden rounded-lg border bg-muted"
                                >
                                    <img
                                        :src="heroPreview"
                                        class="h-full w-full object-cover"
                                    />
                                    <button
                                        type="button"
                                        class="absolute top-2 right-2 rounded-full bg-black/60 p-1 text-white hover:bg-black/80"
                                        @click="removeHero"
                                    >
                                        <X class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                                <label
                                    v-else
                                    class="flex aspect-video cursor-pointer flex-col items-center justify-center gap-2 rounded-lg border-2 border-dashed p-6 hover:bg-muted/50"
                                >
                                    <ImageIcon
                                        class="h-8 w-8 text-muted-foreground"
                                    />
                                    <span class="text-sm text-muted-foreground"
                                        >Upload gambar hero</span
                                    >
                                    <input
                                        type="file"
                                        accept="image/jpeg,image/png,image/webp"
                                        class="hidden"
                                        @change="onHeroImage"
                                    />
                                </label>
                                <div class="space-y-0.5 text-[10px] leading-relaxed text-muted-foreground">
                                    <p>
                                        <span class="font-semibold text-foreground">Rekomendasi:</span>
                                        1600×1200px (rasio 4:3) · min. 1200×900px
                                    </p>
                                    <p>JPG, PNG, WEBP · Maks. 3 MB</p>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle class="text-base"
                                >Custom Style & CTA</CardTitle
                            >
                        </CardHeader>
                        <CardContent class="space-y-3">
                            <div class="grid grid-cols-2 gap-3">
                                <div class="flex flex-col gap-1.5">
                                    <Label class="text-xs">Background Hero</Label>
                                    <input
                                        type="color"
                                        v-model="configData.bg_color"
                                        class="h-9 w-full cursor-pointer rounded-md border p-1"
                                    />
                                </div>
                                <div class="flex flex-col gap-1.5">
                                    <Label class="text-xs">Warna Teks</Label>
                                    <input
                                        type="color"
                                        v-model="configData.text_color"
                                        class="h-9 w-full cursor-pointer rounded-md border p-1"
                                    />
                                </div>
                                <div class="flex flex-col gap-1.5">
                                    <Label class="text-xs">Warna Tombol</Label>
                                    <input
                                        type="color"
                                        v-model="configData.btn_color"
                                        class="h-9 w-full cursor-pointer rounded-md border p-1"
                                    />
                                </div>
                                <div class="flex flex-col gap-1.5">
                                    <Label class="text-xs">Teks Tombol</Label>
                                    <input
                                        type="color"
                                        v-model="configData.btn_text_color"
                                        class="h-9 w-full cursor-pointer rounded-md border p-1"
                                    />
                                </div>
                            </div>
                            <div class="flex flex-col gap-1.5">
                                <Label class="text-xs"
                                    >Teks CTA (opsional)</Label
                                >
                                <Input
                                    v-model="configData.cta_text"
                                    placeholder="mis. Konsultasi Build"
                                />
                            </div>
                            <div class="flex flex-col gap-1.5">
                                <Label class="text-xs"
                                    >Link CTA (opsional)</Label
                                >
                                <Input
                                    v-model="configData.cta_link"
                                    placeholder="mis. /pc-builder"
                                />
                                <p class="text-[10px] text-muted-foreground">
                                    Kosongkan link agar CTA memakai tombol Order
                                    via WhatsApp.
                                </p>
                            </div>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </form>
    </AppLayout>
</template>
