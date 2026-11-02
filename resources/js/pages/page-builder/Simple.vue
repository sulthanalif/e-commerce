<script setup lang="ts">
import type { CustomPage, PageBlock } from '@/components/page-blocks/types';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Switch } from '@/components/ui/switch';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import axios from 'axios';
import {
    ExternalLink,
    Image as ImageIcon,
    LayoutTemplate,
    X,
} from 'lucide-vue-next';
import { computed, reactive, ref } from 'vue';
import ProductPicker from './ProductPicker.vue';

// Form sederhana untuk halaman promo/koleksi: banner + daftar produk.
// Disimpan sebagai blok `hero` + `products`, jadi tetap bisa dibuka di builder lengkap.
const props = defineProps<{
    page: (CustomPage & { id: string }) | null;
    categories: { id: string; name: string }[];
    brands: { id: string; name: string }[];
}>();

const blocks = props.page?.blocks ?? [];
const oldHero = blocks.find((b) => b.type === 'hero');
const oldProducts = blocks.find((b) => (b.type as string) === 'products');

const hero = reactive({
    image: oldHero?.props.image ?? '',
    subtitle: oldHero?.props.subtitle ?? '',
    showText: !oldHero?.props.hide_text,
});

const products = reactive<Record<string, any>>(
    oldProducts?.props ?? {
        title: '',
        source: 'manual',
        category_ids: [],
        brand_ids: [],
        product_ids: [],
        exclude_ids: [],
        on_sale: false,
        in_stock: true,
        sort: 'newest',
        limit: 24,
        per_row: 4,
        more_label: '',
        more_url: '',
    },
);

const form = useForm({
    title: props.page?.title ?? '',
    slug: props.page?.slug ?? '',
    type: 'page' as const,
    redirect_to: '',
    redirect_code: props.page?.redirect_code ?? 302,
    blocks: [] as PageBlock[],
    meta_title: props.page?.meta_title ?? '',
    meta_description: props.page?.meta_description ?? '',
    layout: props.page?.layout ?? 'landing',
    status: props.page?.status ?? 'draft',
});

const slugTouched = ref(!!props.page);
const slugify = (s: string) =>
    s
        .toLowerCase()
        .normalize('NFKD')
        .replace(/[^\w\s-]/g, '')
        .trim()
        .replace(/[\s_-]+/g, '-')
        .replace(/^-|-$/g, '');
const onTitle = () => {
    if (!slugTouched.value) form.slug = slugify(form.title);
};

const buildBlocks = (): PageBlock[] => [
    {
        id: oldHero?.id ?? 'hero',
        type: 'hero',
        // Props hero lain (tombol, posisi) yang diatur dari builder lengkap tetap dipertahankan.
        props: {
            button_label: '',
            button_url: '',
            align: 'center',
            ...oldHero?.props,
            title: form.title,
            subtitle: hero.subtitle,
            image: hero.image,
            hide_text: !!hero.image && !hero.showText,
            height: hero.image ? 'md' : 'sm',
            overlay: !!hero.image,
        },
        style: {},
    },
    {
        id: oldProducts?.id ?? 'products',
        type: 'products' as any,
        props: { ...products },
        style: {},
    },
];

const submit = () => {
    form.transform((d) => ({ ...d, blocks: buildBlocks() }));
    const opts = { preserveScroll: true };
    if (props.page) form.put(route('pages.update', props.page.id), opts);
    else form.post(route('pages.store'), opts);
};

// Tab dibuka sinkron dengan klik supaya tidak diblokir popup blocker.
const previewing = ref(false);
const openPreview = async () => {
    const win = window.open('about:blank', '_blank');
    previewing.value = true;
    try {
        const { data } = await axios.post(route('pages.preview-draft'), {
            page: { ...form.data(), blocks: buildBlocks() },
        });
        if (win) win.location.href = data.url;
        else window.location.href = data.url;
    } catch (e: any) {
        win?.close();
        const errors = e.response?.data?.errors;
        alert(
            errors
                ? Object.values(errors).flat().join('\n')
                : 'Pratinjau gagal dibuka. Coba lagi.',
        );
    } finally {
        previewing.value = false;
    }
};

const uploading = ref(false);
const upload = async (e: Event) => {
    const input = e.target as HTMLInputElement;
    const file = input.files?.[0];
    if (!file) return;
    uploading.value = true;
    try {
        const fd = new FormData();
        fd.append('image', file);
        const { data } = await axios.post(route('pages.upload-image'), fd);
        hero.image = data.url;
    } catch {
        alert('Upload gagal. Pastikan file berupa gambar maks. 4 MB.');
    } finally {
        uploading.value = false;
        input.value = '';
    }
};

const breadcrumbs = computed(() => [
    { title: 'Halaman Kustom', href: route('pages.index') },
    { title: props.page ? props.page.title : 'Halaman produk baru', href: '#' },
]);
</script>

<template>
    <Head :title="page ? `Ubah ${page.title}` : 'Halaman produk baru'" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <form
            class="flex flex-1 flex-col gap-6 p-4 md:p-6"
            @submit.prevent="submit"
        >
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="min-w-0">
                    <h1 class="truncate text-xl font-bold tracking-tight">
                        {{ form.title || 'Halaman produk baru' }}
                    </h1>
                    <p class="text-sm text-muted-foreground">
                        /{{ form.slug || '…' }}
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <select
                        v-model="form.status"
                        class="h-9 rounded-md border border-input bg-background px-3 text-sm"
                        aria-label="Status"
                    >
                        <option value="draft">Draft</option>
                        <option value="published">Tayang</option>
                    </select>
                    <Button
                        type="button"
                        variant="outline"
                        class="gap-2"
                        :disabled="previewing"
                        @click="openPreview"
                    >
                        <ExternalLink class="h-4 w-4" />
                        {{ previewing ? 'Membuka…' : 'Pratinjau' }}
                    </Button>
                    <Button type="submit" :disabled="form.processing">{{
                        form.processing ? 'Menyimpan…' : 'Simpan'
                    }}</Button>
                </div>
            </div>

            <p
                v-if="form.errors.blocks"
                role="alert"
                class="text-sm text-destructive"
            >
                {{ form.errors.blocks }}
            </p>

            <div
                class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,2fr)_minmax(0,3fr)]"
            >
                <section class="grid grid-cols-1 content-start gap-5">
                    <h2 class="text-sm font-semibold">1. Info halaman</h2>
                    <div class="grid gap-2">
                        <Label for="title">Judul</Label>
                        <Input
                            id="title"
                            v-model="form.title"
                            placeholder="Mis. Promo GPU Akhir Tahun"
                            @input="onTitle"
                        />
                        <p
                            v-if="form.errors.title"
                            class="text-sm text-destructive"
                        >
                            {{ form.errors.title }}
                        </p>
                    </div>
                    <div class="grid gap-2">
                        <Label for="slug">URL</Label>
                        <div
                            class="flex items-center rounded-md border border-input focus-within:ring-2 focus-within:ring-ring"
                        >
                            <span class="pl-3 text-sm text-muted-foreground"
                                >/</span
                            >
                            <input
                                id="slug"
                                v-model="form.slug"
                                class="w-full bg-transparent px-1 py-2 text-sm outline-none"
                                @input="slugTouched = true"
                            />
                        </div>
                        <p
                            v-if="form.errors.slug"
                            class="text-sm text-destructive"
                        >
                            {{ form.errors.slug }}
                        </p>
                    </div>
                    <div class="grid gap-2">
                        <Label for="subtitle">Deskripsi singkat (opsional)</Label>
                        <textarea
                            id="subtitle"
                            v-model="hero.subtitle"
                            rows="3"
                            class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                            placeholder="Mis. Diskon s/d 20% sampai 31 Desember."
                        ></textarea>
                    </div>
                    <div class="grid gap-2">
                        <Label>Banner (opsional)</Label>
                        <div
                            v-if="hero.image"
                            class="relative aspect-[1600/532] overflow-hidden rounded-lg border bg-muted"
                        >
                            <img
                                :src="hero.image"
                                alt="Banner"
                                class="h-full w-full object-cover"
                            />
                            <button
                                type="button"
                                class="absolute top-2 right-2 rounded-full bg-black/60 p-1 text-white hover:bg-black/80"
                                aria-label="Hapus banner"
                                @click="hero.image = ''"
                            >
                                <X class="h-3.5 w-3.5" />
                            </button>
                        </div>
                        <label
                            v-else
                            class="flex aspect-[1600/532] cursor-pointer flex-col items-center justify-center gap-2 rounded-lg border-2 border-dashed p-4 transition-colors hover:bg-muted/50"
                            :class="{ 'pointer-events-none opacity-60': uploading }"
                        >
                            <ImageIcon class="h-7 w-7 text-muted-foreground" />
                            <span class="text-xs text-muted-foreground">{{
                                uploading
                                    ? 'Mengunggah…'
                                    : 'Klik untuk upload gambar banner'
                            }}</span>
                            <input
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                class="hidden"
                                @change="upload"
                            />
                        </label>
                        <div
                            v-if="hero.image"
                            class="flex items-start justify-between gap-3 rounded-md border p-3"
                        >
                            <div class="grid gap-0.5">
                                <Label for="show-text"
                                    >Tampilkan judul & deskripsi di atas
                                    banner</Label
                                >
                                <p class="text-xs text-muted-foreground">
                                    Matikan kalau gambar banner sudah berisi
                                    tulisan. Banner akan tampil utuh tanpa
                                    terpotong.
                                </p>
                            </div>
                            <Switch id="show-text" v-model="hero.showText" />
                        </div>
                        <div
                            class="space-y-0.5 text-[9px] leading-relaxed text-muted-foreground"
                        >
                            <p>
                                <span class="font-semibold text-foreground"
                                    >Format:</span
                                >
                                JPG, PNG, WEBP · Maks.
                                <span class="font-semibold">4 MB</span>
                            </p>
                            <p>
                                <span class="font-semibold text-foreground"
                                    >Rekomendasi:&nbsp;</span
                                >
                                <span class="font-semibold">1600×532px</span>
                                (rasio ~3:1)
                            </p>
                            <p>
                                Tanpa banner, judul dan deskripsi tampil di
                                atas daftar produk.
                            </p>
                        </div>
                    </div>
                </section>

                <section class="grid grid-cols-1 content-start gap-4">
                    <h2 class="text-sm font-semibold">2. Pilih produk</h2>
                    <ProductPicker
                        :p="products"
                        :categories="categories"
                        :brands="brands"
                    />
                </section>
            </div>

            <p class="border-t pt-4 text-sm text-muted-foreground">
                Butuh susunan lain, seperti kolom, teks panjang, atau tombol?
                <Link
                    v-if="page"
                    :href="route('pages.edit', { page: page.id, builder: 1 })"
                    class="inline-flex items-center gap-1 font-medium text-primary hover:underline"
                    ><LayoutTemplate class="h-4 w-4" /> Buka di builder
                    lengkap</Link
                >
                <Link
                    v-else
                    :href="route('pages.create')"
                    class="inline-flex items-center gap-1 font-medium text-primary hover:underline"
                    ><LayoutTemplate class="h-4 w-4" /> Pakai builder
                    lengkap</Link
                >
            </p>
        </form>
    </AppLayout>
</template>
