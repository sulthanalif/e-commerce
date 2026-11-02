<script setup lang="ts">
import type {
    BlockType,
    CustomPage,
    PageBlock,
} from '@/components/page-blocks/types';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import TiptapEditor from '@/components/ui/tiptap/TiptapEditor.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import axios from 'axios';
import {
    ArrowDown,
    ArrowUp,
    Code,
    Columns3,
    Copy,
    ExternalLink,
    GripVertical,
    Image as ImageIcon,
    LayoutTemplate,
    MousePointerClick,
    MoveVertical,
    ShoppingBag,
    Trash2,
    Type,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import ProductPicker from './ProductPicker.vue';

const props = defineProps<{
    page: (CustomPage & { id: string }) | null;
    canEditHtml: boolean;
    categories: { id: string; name: string }[];
    brands: { id: string; name: string }[];
}>();

// ── Definisi blok ────────────────────────────────────────────────────────────
type Field = {
    key: string;
    label: string;
    kind:
        | 'text'
        | 'textarea'
        | 'url'
        | 'image'
        | 'select'
        | 'bool'
        | 'richtext'
        | 'code';
    options?: [string, string][];
    hint?: string;
};

const ALIGN: [string, string][] = [
    ['left', 'Kiri'],
    ['center', 'Tengah'],
];

const DEFS: Record<
    BlockType,
    {
        label: string;
        icon: any;
        props: () => Record<string, any>;
        fields: Field[];
    }
> = {
    hero: {
        label: 'Hero / Banner',
        icon: LayoutTemplate,
        props: () => ({
            title: 'Judul besar di sini',
            subtitle: '',
            image: '',
            button_label: '',
            button_url: '',
            align: 'left',
            height: 'md',
            overlay: true,
            hide_text: false,
        }),
        fields: [
            { key: 'image', label: 'Gambar latar', kind: 'image' },
            { key: 'title', label: 'Judul', kind: 'text' },
            { key: 'subtitle', label: 'Subjudul', kind: 'textarea' },
            { key: 'button_label', label: 'Teks tombol', kind: 'text' },
            { key: 'button_url', label: 'Link tombol', kind: 'url' },
            {
                key: 'align',
                label: 'Posisi teks',
                kind: 'select',
                options: ALIGN,
            },
            {
                key: 'height',
                label: 'Tinggi',
                kind: 'select',
                options: [
                    ['sm', 'Pendek'],
                    ['md', 'Sedang'],
                    ['lg', 'Tinggi'],
                ],
            },
            {
                key: 'overlay',
                label: 'Gelapkan gambar supaya teks terbaca',
                kind: 'bool',
            },
            {
                key: 'hide_text',
                label: 'Banner sudah berisi tulisan (sembunyikan judul & tombol, gambar tampil utuh)',
                kind: 'bool',
            },
        ],
    },
    text: {
        label: 'Teks',
        icon: Type,
        props: () => ({ html: '<p>Tulis konten di sini.</p>' }),
        fields: [{ key: 'html', label: 'Isi', kind: 'richtext' }],
    },
    image: {
        label: 'Gambar',
        icon: ImageIcon,
        props: () => ({ src: '', alt: '', url: '', rounded: true }),
        fields: [
            { key: 'src', label: 'Gambar', kind: 'image' },
            {
                key: 'alt',
                label: 'Teks alternatif',
                kind: 'text',
                hint: 'Jelaskan isi gambar untuk pembaca layar dan SEO.',
            },
            { key: 'url', label: 'Link saat diklik (opsional)', kind: 'url' },
            { key: 'rounded', label: 'Sudut membulat', kind: 'bool' },
        ],
    },
    button: {
        label: 'Tombol',
        icon: MousePointerClick,
        props: () => ({
            label: 'Belanja sekarang',
            url: '/shop',
            variant: 'accent',
            align: 'left',
            new_tab: false,
        }),
        fields: [
            { key: 'label', label: 'Teks', kind: 'text' },
            { key: 'url', label: 'Link', kind: 'url' },
            {
                key: 'variant',
                label: 'Gaya',
                kind: 'select',
                options: [
                    ['accent', 'Oranye'],
                    ['primary', 'Biru'],
                    ['outline', 'Garis'],
                ],
            },
            {
                key: 'align',
                label: 'Posisi',
                kind: 'select',
                options: [...ALIGN, ['right', 'Kanan']],
            },
            { key: 'new_tab', label: 'Buka di tab baru', kind: 'bool' },
        ],
    },
    spacer: {
        label: 'Jarak',
        icon: MoveVertical,
        props: () => ({ size: 'md' }),
        fields: [
            {
                key: 'size',
                label: 'Tinggi',
                kind: 'select',
                options: [
                    ['sm', 'Kecil'],
                    ['md', 'Sedang'],
                    ['lg', 'Besar'],
                    ['xl', 'Sangat besar'],
                ],
            },
        ],
    },
    html: {
        label: 'Embed HTML',
        icon: Code,
        props: () => ({ code: '' }),
        fields: [
            {
                key: 'code',
                label: 'Kode HTML',
                kind: 'code',
                hint: 'Cocok untuk iframe (Google Maps, form). Tag <script> tidak dijalankan.',
            },
        ],
    },
    columns: {
        label: 'Kolom',
        icon: Columns3,
        props: () => ({ gap: '4', stack: 'md' }),
        fields: [
            {
                key: 'gap',
                label: 'Jarak antar kolom',
                kind: 'select',
                options: [
                    ['0', 'Tanpa'],
                    ['2', 'Kecil'],
                    ['4', 'Sedang'],
                    ['5', 'Besar'],
                ],
            },
            {
                key: 'stack',
                label: 'Kolom jadi bertumpuk di bawah lebar',
                kind: 'select',
                options: [
                    ['sm', 'HP (576px)'],
                    ['md', 'Tablet (768px)'],
                    ['lg', 'Laptop (992px)'],
                ],
            },
        ],
    },
    products: {
        label: 'Produk',
        icon: ShoppingBag,
        props: () => ({
            title: '',
            source: 'filter',
            category_ids: [],
            brand_ids: [],
            product_ids: [],
            exclude_ids: [],
            on_sale: false,
            in_stock: true,
            sort: 'newest',
            limit: 8,
            per_row: 4,
            more_label: '',
            more_url: '',
        }),
        fields: [], // diatur oleh ProductPicker.vue
    },
};

const STYLE_FIELDS: Field[] = [
    {
        key: 'py',
        label: 'Jarak atas-bawah',
        kind: 'select',
        options: [
            ['', 'Bawaan'],
            ['none', 'Tanpa'],
            ['sm', 'Kecil'],
            ['md', 'Sedang'],
            ['lg', 'Besar'],
        ],
    },
    {
        key: 'hide',
        label: 'Tampilkan di',
        kind: 'select',
        options: [
            ['', 'Semua layar'],
            ['mobile', 'Desktop saja'],
            ['desktop', 'HP saja'],
        ],
    },
];

const COLUMN_PRESETS: Record<string, string> = {
    '12': '1 kolom',
    '6-6': '½ + ½',
    '4-8': '⅓ + ⅔',
    '8-4': '⅔ + ⅓',
    '4-4-4': '⅓ × 3',
    '3-3-3-3': '¼ × 4',
};

const paletteTypes = computed(() =>
    (Object.keys(DEFS) as BlockType[]).filter(
        (t) => t !== 'html' || props.canEditHtml,
    ),
);

// ── Form ─────────────────────────────────────────────────────────────────────
const form = useForm({
    title: props.page?.title ?? '',
    slug: props.page?.slug ?? '',
    type: props.page?.type ?? 'page',
    redirect_to: props.page?.redirect_to ?? '',
    redirect_code: props.page?.redirect_code ?? 302,
    blocks: (props.page?.blocks ?? []) as PageBlock[],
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

const tab = ref<'content' | 'settings'>(
    form.type === 'redirect' ? 'settings' : 'content',
);

const submit = () => {
    const opts = { preserveScroll: true };
    if (props.page) form.put(route('pages.update', props.page.id), opts);
    else form.post(route('pages.store'), opts);
};

const blockErrors = computed(() =>
    Object.entries(form.errors).filter(([k]) => k.startsWith('blocks')),
);
const settingsHasError = computed(() =>
    [
        'title',
        'slug',
        'redirect_to',
        'redirect_code',
        'meta_title',
        'meta_description',
        'layout',
        'status',
    ].some((k) => (form.errors as any)[k]),
);

// ── Operasi blok ─────────────────────────────────────────────────────────────
const uid = () => Math.random().toString(36).slice(2, 12);

const newBlock = (type: BlockType): PageBlock => ({
    id: uid(),
    type,
    props: DEFS[type].props(),
    style: {},
    ...(type === 'columns'
        ? {
              columns: [
                  { span: 6, blocks: [] },
                  { span: 6, blocks: [] },
              ],
          }
        : {}),
});

const withNewIds = (b: PageBlock): PageBlock => ({
    ...b,
    id: uid(),
    columns: b.columns?.map((c) => ({
        ...c,
        blocks: c.blocks.map(withNewIds),
    })),
});

const selected = ref<PageBlock | null>(null);
const selectedIsNested = computed(
    () => !!selected.value && !form.blocks.includes(selected.value),
);

const add = (list: PageBlock[], type: BlockType, index = list.length) => {
    const b = newBlock(type);
    list.splice(index, 0, b);
    selected.value = list[index];
};
const move = (list: PageBlock[], i: number, dir: -1 | 1) => {
    const j = i + dir;
    if (j < 0 || j >= list.length) return;
    [list[i], list[j]] = [list[j], list[i]];
};
const duplicate = (list: PageBlock[], i: number) => {
    list.splice(i + 1, 0, withNewIds(JSON.parse(JSON.stringify(list[i]))));
};
const remove = (list: PageBlock[], i: number) => {
    const [b] = list.splice(i, 1);
    if (
        selected.value === b ||
        b.columns?.some((c) => c.blocks.includes(selected.value!))
    )
        selected.value = null;
};

const presetOf = (b: PageBlock) => b.columns!.map((c) => c.span).join('-');
const setPreset = (b: PageBlock, key: string) => {
    const spans = key.split('-').map(Number);
    const cols = b.columns!;
    // Kolom yang dibuang tidak menghapus isinya: bloknya dipindah ke kolom terakhir yang tersisa.
    while (cols.length > spans.length)
        cols[spans.length - 1].blocks.push(...cols.pop()!.blocks);
    while (cols.length < spans.length) cols.push({ span: 0, blocks: [] });
    cols.forEach((c, i) => (c.span = spans[i]));
};

// ── Pratinjau isi editor (belum perlu disimpan) ──────────────────────────────
// Isi editor dikirim lewat axios (CSRF otomatis), server menyimpannya sementara lalu
// mengembalikan URL halaman publik asli. Tab dibuka lebih dulu (sinkron dengan klik)
// supaya tidak diblokir popup blocker, baru diarahkan setelah URL siap.
const previewing = ref(false);
const openPreview = async () => {
    const win = window.open('about:blank', '_blank');
    previewing.value = true;
    try {
        const { data } = await axios.post(route('pages.preview-draft'), {
            page: form.data(),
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

const summary = (b: PageBlock) => {
    const p = b.props;
    if (b.type === 'products') {
        if (p.source === 'manual')
            return `${p.title ? p.title + ' · ' : ''}${(p.product_ids ?? []).length} produk dipilih`;
        const parts = [
            (p.category_ids ?? []).length &&
                `${p.category_ids.length} kategori`,
            (p.brand_ids ?? []).length && `${p.brand_ids.length} brand`,
            p.on_sale && 'promo',
            (p.exclude_ids ?? []).length &&
                `${p.exclude_ids.length} dikecualikan`,
        ].filter(Boolean);
        return `${p.title ? p.title + ' · ' : ''}${parts.join(', ') || 'semua produk'} · maks ${p.limit}`;
    }
    const text =
        p.title ||
        p.label ||
        p.alt ||
        (p.html ?? p.code ?? '').replace(/<[^>]+>/g, ' ') ||
        p.src ||
        '';
    return String(text).trim().slice(0, 70);
};

// ── Drag & drop (HTML5 native) ───────────────────────────────────────────────
type Drag = { type: BlockType } | { list: PageBlock[]; index: number };
const drag = ref<Drag | null>(null);
const dropAt = ref<{ list: PageBlock[]; index: number } | null>(null);

const dragType = () =>
    drag.value &&
    ('type' in drag.value
        ? drag.value.type
        : drag.value.list[drag.value.index].type);

const startDrag = (e: DragEvent, d: Drag) => {
    drag.value = d;
    e.dataTransfer!.effectAllowed = 'type' in d ? 'copy' : 'move';
    e.dataTransfer!.setData('text/plain', ''); // Firefox butuh data supaya drag jalan
};

// Kolom hanya satu tingkat: blok Kolom tidak boleh masuk ke dalam kolom.
const allowed = (nested: boolean) =>
    !!drag.value && !(nested && dragType() === 'columns');

const overBlock = (
    e: DragEvent,
    list: PageBlock[],
    index: number,
    nested: boolean,
) => {
    if (!allowed(nested)) return;
    e.preventDefault();
    const r = (e.currentTarget as HTMLElement).getBoundingClientRect();
    dropAt.value = {
        list,
        index: e.clientY < r.top + r.height / 2 ? index : index + 1,
    };
};
const overEnd = (e: DragEvent, list: PageBlock[], nested: boolean) => {
    if (!allowed(nested)) return;
    e.preventDefault();
    dropAt.value = { list, index: list.length };
};

const drop = () => {
    const d = drag.value;
    const at = dropAt.value;
    endDrag();
    if (!d || !at) return;
    if ('type' in d) return add(at.list, d.type, at.index);

    let index = at.index;
    if (d.list === at.list && d.index < index) index--;
    const [b] = d.list.splice(d.index, 1);
    at.list.splice(index, 0, b);
};
const endDrag = () => {
    drag.value = null;
    dropAt.value = null;
};
const isDropAt = (list: PageBlock[], i: number) =>
    dropAt.value?.list === list && dropAt.value.index === i;

// ── Upload gambar ────────────────────────────────────────────────────────────
const uploading = ref('');
const upload = async (e: Event, target: Record<string, any>, key: string) => {
    const input = e.target as HTMLInputElement;
    const file = input.files?.[0];
    if (!file) return;
    uploading.value = key;
    try {
        const fd = new FormData();
        fd.append('image', file);
        const { data } = await axios.post(route('pages.upload-image'), fd);
        target[key] = data.url;
    } catch {
        alert('Upload gagal. Pastikan file berupa gambar maks. 4 MB.');
    } finally {
        uploading.value = '';
        input.value = '';
    }
};

const breadcrumbs = [
    { title: 'Halaman Kustom', href: route('pages.index') },
    { title: props.page ? props.page.title : 'Halaman baru', href: '#' },
];

const fieldCls =
    'w-full rounded-md border border-input bg-background px-3 py-2 text-sm';
</script>

<template>
    <Head :title="page ? `Ubah ${page.title}` : 'Halaman baru'" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <form
            class="flex flex-1 flex-col gap-4 p-4 md:p-6"
            @submit.prevent="submit"
        >
            <!-- Bar atas -->
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="min-w-0">
                    <h1 class="truncate text-xl font-bold tracking-tight">
                        {{ form.title || 'Halaman baru' }}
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

            <p v-if="page && form.isDirty" class="text-xs text-amber-700">
                Ada perubahan yang belum disimpan.
            </p>

            <div
                v-if="blockErrors.length"
                role="alert"
                class="rounded-md border border-destructive/40 bg-destructive/5 p-3 text-sm text-destructive"
            >
                <p v-for="[k, msg] in blockErrors" :key="k">
                    {{ msg }} <span class="opacity-60">({{ k }})</span>
                </p>
            </div>

            <!-- Tab -->
            <div role="tablist" class="flex gap-1 border-b">
                <button
                    v-for="[key, label] in [
                        ['content', 'Konten'],
                        ['settings', 'Pengaturan'],
                    ] as const"
                    :key="key"
                    type="button"
                    role="tab"
                    :aria-selected="tab === key"
                    class="-mb-px border-b-2 px-4 py-2 text-sm font-medium"
                    :class="
                        tab === key
                            ? 'border-primary text-foreground'
                            : 'border-transparent text-muted-foreground hover:text-foreground'
                    "
                    @click="tab = key"
                >
                    {{ label
                    }}<span
                        v-if="key === 'settings' && settingsHasError"
                        class="ml-1 text-destructive"
                        >•</span
                    >
                </button>
            </div>

            <!-- ── Pengaturan ── -->
            <div v-show="tab === 'settings'" class="grid max-w-2xl gap-5">
                <div class="grid gap-2">
                    <Label for="title">Judul</Label>
                    <Input id="title" v-model="form.title" @input="onTitle" />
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
                    <p class="text-xs text-muted-foreground">
                        Contoh: <code>promo-ramadhan</code> atau
                        <code>promo/ramadhan</code>.
                    </p>
                    <p v-if="form.errors.slug" class="text-sm text-destructive">
                        {{ form.errors.slug }}
                    </p>
                </div>
                <div class="grid gap-2">
                    <Label for="type">Tipe</Label>
                    <select id="type" v-model="form.type" :class="fieldCls">
                        <option value="page">Halaman (susun dari blok)</option>
                        <option value="redirect">Redirect ke URL lain</option>
                    </select>
                </div>
                <template v-if="form.type === 'redirect'">
                    <div class="grid gap-2">
                        <Label for="redirect_to">Alihkan ke</Label>
                        <Input
                            id="redirect_to"
                            v-model="form.redirect_to"
                            placeholder="/shop?category=gaming atau https://…"
                        />
                        <p
                            v-if="form.errors.redirect_to"
                            class="text-sm text-destructive"
                        >
                            {{ form.errors.redirect_to }}
                        </p>
                    </div>
                    <div class="grid gap-2">
                        <Label for="redirect_code">Jenis redirect</Label>
                        <select
                            id="redirect_code"
                            v-model.number="form.redirect_code"
                            :class="fieldCls"
                        >
                            <option :value="302">Sementara (302)</option>
                            <option :value="301">
                                Permanen (301), untuk URL lama yang sudah pindah
                            </option>
                        </select>
                    </div>
                </template>
                <template v-else>
                    <div class="grid gap-2">
                        <Label for="layout">Tampilan</Label>
                        <select
                            id="layout"
                            v-model="form.layout"
                            :class="fieldCls"
                        >
                            <option value="landing">
                                Dengan navbar dan footer toko
                            </option>
                            <option value="blank">
                                Polos, tanpa navbar dan footer
                            </option>
                        </select>
                    </div>
                    <div class="grid gap-2">
                        <Label for="meta_title">Judul SEO</Label>
                        <Input
                            id="meta_title"
                            v-model="form.meta_title"
                            :placeholder="`${form.title || 'Judul'} — Jaya PC Jakarta`"
                        />
                    </div>
                    <div class="grid gap-2">
                        <Label for="meta_description">Deskripsi SEO</Label>
                        <textarea
                            id="meta_description"
                            v-model="form.meta_description"
                            rows="3"
                            maxlength="300"
                            :class="fieldCls"
                        />
                        <p class="text-xs text-muted-foreground">
                            {{ form.meta_description.length }}/300
                        </p>
                    </div>
                </template>
            </div>

            <!-- ── Konten ── -->
            <div v-show="tab === 'content'">
                <div
                    v-if="form.type === 'redirect'"
                    class="rounded-xl border bg-card p-8 text-center text-sm text-muted-foreground"
                >
                    Halaman ini bertipe redirect, jadi tidak punya konten. Ubah
                    tipenya di tab Pengaturan.
                </div>

                <div v-else class="grid items-start gap-4 lg:grid-cols-2">
                    <!-- Palet -->
                    <!-- Palet di atas, menempel saat scroll supaya blok tetap bisa diseret ke bawah -->
                    <aside
                        class="sticky top-0 z-10 rounded-xl border bg-card/95 p-2 backdrop-blur lg:col-span-2"
                    >
                        <p
                            class="mb-1.5 px-1 text-xs font-semibold text-muted-foreground"
                        >
                            Seret ke kanvas, atau klik untuk menambah di bawah
                        </p>
                        <div class="flex flex-wrap gap-2">
                            <button
                                v-for="t in paletteTypes"
                                :key="t"
                                type="button"
                                draggable="true"
                                class="flex cursor-grab items-center gap-2 rounded-md border bg-background px-3 py-1.5 text-sm hover:border-primary active:cursor-grabbing"
                                @dragstart="startDrag($event, { type: t })"
                                @dragend="endDrag"
                                @click="add(form.blocks, t)"
                            >
                                <component
                                    :is="DEFS[t].icon"
                                    class="h-4 w-4 shrink-0 text-muted-foreground"
                                />
                                {{ DEFS[t].label }}
                            </button>
                        </div>
                    </aside>

                    <!-- Kanvas -->
                    <section
                        aria-label="Kanvas"
                        class="min-h-[300px] rounded-xl border bg-muted/30 p-3"
                        @drop.prevent="drop"
                    >
                        <template v-for="(b, i) in form.blocks" :key="b.id">
                            <div
                                v-if="isDropAt(form.blocks, i)"
                                class="my-1 h-1 rounded bg-primary"
                            />
                            <div
                                class="mb-2 rounded-lg border bg-card"
                                :class="
                                    selected === b ? 'ring-2 ring-primary' : ''
                                "
                                @dragover="
                                    overBlock($event, form.blocks, i, false)
                                "
                            >
                                <!-- Header blok -->
                                <div class="flex items-center gap-2 p-2">
                                    <span
                                        draggable="true"
                                        class="cursor-grab rounded p-1 text-muted-foreground hover:bg-muted active:cursor-grabbing"
                                        title="Seret untuk memindah"
                                        @dragstart="
                                            startDrag($event, {
                                                list: form.blocks,
                                                index: i,
                                            })
                                        "
                                        @dragend="endDrag"
                                    >
                                        <GripVertical class="h-4 w-4" />
                                    </span>
                                    <button
                                        type="button"
                                        class="flex min-w-0 flex-1 items-center gap-2 text-left"
                                        @click="selected = b"
                                    >
                                        <component
                                            :is="DEFS[b.type].icon"
                                            class="h-4 w-4 shrink-0"
                                        />
                                        <span class="text-sm font-medium">{{
                                            DEFS[b.type].label
                                        }}</span>
                                        <span
                                            class="truncate text-xs text-muted-foreground"
                                            >{{ summary(b) }}</span
                                        >
                                    </button>
                                    <div class="flex shrink-0">
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            class="h-7 w-7"
                                            aria-label="Naikkan"
                                            :disabled="i === 0"
                                            @click="move(form.blocks, i, -1)"
                                            ><ArrowUp class="h-3.5 w-3.5"
                                        /></Button>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            class="h-7 w-7"
                                            aria-label="Turunkan"
                                            :disabled="
                                                i === form.blocks.length - 1
                                            "
                                            @click="move(form.blocks, i, 1)"
                                            ><ArrowDown class="h-3.5 w-3.5"
                                        /></Button>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            class="h-7 w-7"
                                            aria-label="Duplikat"
                                            :disabled="
                                                b.type === 'html' &&
                                                !canEditHtml
                                            "
                                            @click="duplicate(form.blocks, i)"
                                            ><Copy class="h-3.5 w-3.5"
                                        /></Button>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            class="h-7 w-7 text-destructive"
                                            aria-label="Hapus"
                                            @click="remove(form.blocks, i)"
                                            ><Trash2 class="h-3.5 w-3.5"
                                        /></Button>
                                    </div>
                                </div>

                                <!-- Isi kolom (satu tingkat bersarang) -->
                                <div
                                    v-if="b.type === 'columns'"
                                    class="grid gap-2 border-t p-2"
                                    :style="{
                                        gridTemplateColumns: b
                                            .columns!.map((c) => `${c.span}fr`)
                                            .join(' '),
                                    }"
                                >
                                    <div
                                        v-for="(col, ci) in b.columns"
                                        :key="ci"
                                        class="flex min-w-0 flex-col rounded-md border border-dashed bg-muted/40 p-1.5"
                                    >
                                        <template
                                            v-for="(cb, cj) in col.blocks"
                                            :key="cb.id"
                                        >
                                            <div
                                                v-if="isDropAt(col.blocks, cj)"
                                                class="my-0.5 h-1 rounded bg-primary"
                                            />
                                            <div
                                                class="mb-1.5 flex items-center gap-1 rounded border bg-card p-1"
                                                :class="
                                                    selected === cb
                                                        ? 'ring-2 ring-primary'
                                                        : ''
                                                "
                                                @dragover.stop="
                                                    overBlock(
                                                        $event,
                                                        col.blocks,
                                                        cj,
                                                        true,
                                                    )
                                                "
                                            >
                                                <span
                                                    draggable="true"
                                                    class="cursor-grab p-0.5 text-muted-foreground active:cursor-grabbing"
                                                    title="Seret untuk memindah"
                                                    @dragstart.stop="
                                                        startDrag($event, {
                                                            list: col.blocks,
                                                            index: cj,
                                                        })
                                                    "
                                                    @dragend="endDrag"
                                                >
                                                    <GripVertical
                                                        class="h-3.5 w-3.5"
                                                    />
                                                </span>
                                                <button
                                                    type="button"
                                                    class="min-w-0 flex-1 truncate text-left text-xs"
                                                    @click="selected = cb"
                                                >
                                                    <span class="font-medium">{{
                                                        DEFS[cb.type].label
                                                    }}</span>
                                                    <span
                                                        class="text-muted-foreground"
                                                    >
                                                        {{ summary(cb) }}</span
                                                    >
                                                </button>
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="icon"
                                                    class="h-6 w-6"
                                                    aria-label="Naikkan"
                                                    :disabled="cj === 0"
                                                    @click="
                                                        move(col.blocks, cj, -1)
                                                    "
                                                    ><ArrowUp class="h-3 w-3"
                                                /></Button>
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="icon"
                                                    class="h-6 w-6 text-destructive"
                                                    aria-label="Hapus"
                                                    @click="
                                                        remove(col.blocks, cj)
                                                    "
                                                    ><Trash2 class="h-3 w-3"
                                                /></Button>
                                            </div>
                                        </template>
                                        <div
                                            class="flex min-h-10 flex-1 items-center justify-center rounded text-xs text-muted-foreground"
                                            :class="
                                                isDropAt(
                                                    col.blocks,
                                                    col.blocks.length,
                                                )
                                                    ? 'bg-primary/15'
                                                    : ''
                                            "
                                            @dragover.stop="
                                                overEnd(
                                                    $event,
                                                    col.blocks,
                                                    true,
                                                )
                                            "
                                        >
                                            <select
                                                class="w-full rounded border-0 bg-transparent px-1 py-1 text-xs text-muted-foreground"
                                                :aria-label="`Tambah blok ke kolom ${ci + 1}`"
                                                @change="
                                                    (e) => {
                                                        add(
                                                            col.blocks,
                                                            (
                                                                e.target as HTMLSelectElement
                                                            )
                                                                .value as BlockType,
                                                        );
                                                        (
                                                            e.target as HTMLSelectElement
                                                        ).value = '';
                                                    }
                                                "
                                            >
                                                <option value="">
                                                    + Tambah blok
                                                </option>
                                                <option
                                                    v-for="t in paletteTypes.filter(
                                                        (t) => t !== 'columns',
                                                    )"
                                                    :key="t"
                                                    :value="t"
                                                >
                                                    {{ DEFS[t].label }}
                                                </option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <div
                            class="flex items-center justify-center rounded-lg border-2 border-dashed text-sm text-muted-foreground"
                            :class="[
                                form.blocks.length ? 'h-14' : 'h-60',
                                isDropAt(form.blocks, form.blocks.length)
                                    ? 'border-primary bg-primary/10'
                                    : '',
                            ]"
                            @dragover="overEnd($event, form.blocks, false)"
                        >
                            {{
                                form.blocks.length
                                    ? 'Lepas di sini untuk menaruh di paling bawah'
                                    : 'Seret blok dari kiri ke sini'
                            }}
                        </div>
                    </section>

                    <!-- Properti -->
                    <aside
                        class="rounded-xl border bg-card p-4 lg:sticky lg:top-24 lg:max-h-[calc(100vh-7rem)] lg:overflow-y-auto"
                    >
                        <p
                            v-if="!selected"
                            class="text-sm text-muted-foreground"
                        >
                            Klik blok di kanvas untuk mengubah isinya.
                        </p>
                        <div v-else class="grid gap-4">
                            <h2 class="flex items-center gap-2 font-semibold">
                                <component
                                    :is="DEFS[selected.type].icon"
                                    class="h-4 w-4"
                                />
                                {{ DEFS[selected.type].label }}
                            </h2>

                            <div
                                v-if="selected.type === 'columns'"
                                class="grid gap-2"
                            >
                                <Label>Susunan kolom</Label>
                                <div class="grid grid-cols-3 gap-1.5">
                                    <button
                                        v-for="(label, key) in COLUMN_PRESETS"
                                        :key="key"
                                        type="button"
                                        class="rounded-md border px-2 py-1.5 text-xs"
                                        :class="
                                            presetOf(selected) === key
                                                ? 'border-primary bg-primary/10 font-semibold'
                                                : 'hover:bg-muted'
                                        "
                                        :aria-pressed="
                                            presetOf(selected) === key
                                        "
                                        @click="setPreset(selected, key)"
                                    >
                                        {{ label }}
                                    </button>
                                </div>
                            </div>

                            <ProductPicker
                                v-if="selected.type === 'products'"
                                :key="selected.id"
                                :p="selected.props"
                                :categories="categories"
                                :brands="brands"
                            />

                            <p
                                v-if="selected.type === 'html' && !canEditHtml"
                                class="rounded-md bg-amber-50 p-2 text-xs text-amber-800"
                            >
                                Hanya superadmin yang bisa mengubah blok HTML.
                            </p>

                            <div
                                v-for="f in [
                                    ...DEFS[selected.type].fields,
                                    ...STYLE_FIELDS,
                                ]"
                                :key="f.key"
                                class="grid gap-1.5"
                            >
                                <template
                                    v-for="target in [
                                        (STYLE_FIELDS.includes(f)
                                            ? selected.style
                                            : selected.props) as Record<
                                            string,
                                            any
                                        >,
                                    ]"
                                    :key="f.key"
                                >
                                    <label
                                        v-if="f.kind === 'bool'"
                                        class="flex items-center gap-2 text-sm"
                                    >
                                        <input
                                            v-model="target[f.key]"
                                            type="checkbox"
                                            class="h-4 w-4"
                                        />
                                        {{ f.label }}
                                    </label>
                                    <template v-else>
                                        <Label :for="`f-${f.key}`">{{
                                            f.label
                                        }}</Label>
                                        <select
                                            v-if="f.kind === 'select'"
                                            :id="`f-${f.key}`"
                                            v-model="target[f.key]"
                                            :class="fieldCls"
                                        >
                                            <option
                                                v-for="[v, l] in f.options"
                                                :key="v"
                                                :value="v"
                                            >
                                                {{ l }}
                                            </option>
                                        </select>
                                        <textarea
                                            v-else-if="f.kind === 'textarea'"
                                            :id="`f-${f.key}`"
                                            v-model="target[f.key]"
                                            rows="3"
                                            :class="fieldCls"
                                        />
                                        <textarea
                                            v-else-if="f.kind === 'code'"
                                            :id="`f-${f.key}`"
                                            v-model="target[f.key]"
                                            rows="10"
                                            spellcheck="false"
                                            :readonly="!canEditHtml"
                                            :class="fieldCls"
                                            class="font-mono text-xs"
                                        />
                                        <TiptapEditor
                                            v-else-if="f.kind === 'richtext'"
                                            :key="selected.id"
                                            v-model="target[f.key]"
                                            :upload-url="
                                                route('pages.upload-image')
                                            "
                                        />
                                        <template
                                            v-else-if="f.kind === 'image'"
                                        >
                                            <img
                                                v-if="target[f.key]"
                                                :src="target[f.key]"
                                                alt=""
                                                class="max-h-32 rounded border object-cover"
                                            />
                                            <div class="flex gap-2">
                                                <Input
                                                    :id="`f-${f.key}`"
                                                    v-model="target[f.key]"
                                                    placeholder="/storage/… atau https://…"
                                                />
                                                <label
                                                    class="inline-flex shrink-0 cursor-pointer items-center rounded-md border px-3 text-sm hover:bg-muted"
                                                >
                                                    {{
                                                        uploading === f.key
                                                            ? 'Mengunggah…'
                                                            : 'Unggah'
                                                    }}
                                                    <input
                                                        type="file"
                                                        accept="image/*"
                                                        class="sr-only"
                                                        @change="
                                                            upload(
                                                                $event,
                                                                target,
                                                                f.key,
                                                            )
                                                        "
                                                    />
                                                </label>
                                            </div>
                                        </template>
                                        <Input
                                            v-else
                                            :id="`f-${f.key}`"
                                            v-model="target[f.key]"
                                            :placeholder="
                                                f.kind === 'url'
                                                    ? '/shop atau https://…'
                                                    : ''
                                            "
                                        />
                                    </template>
                                    <p
                                        v-if="f.hint"
                                        class="text-xs text-muted-foreground"
                                    >
                                        {{ f.hint }}
                                    </p>
                                </template>
                            </div>

                            <div v-if="!selectedIsNested" class="grid gap-1.5">
                                <Label for="f-bg">Warna latar</Label>
                                <div class="flex items-center gap-2">
                                    <input
                                        id="f-bg"
                                        :value="selected.style.bg || '#ffffff'"
                                        @input="
                                            selected.style.bg = (
                                                $event.target as HTMLInputElement
                                            ).value
                                        "
                                        type="color"
                                        class="h-9 w-12 cursor-pointer rounded border"
                                    />
                                    <Button
                                        v-if="selected.style.bg"
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        @click="selected.style.bg = ''"
                                        >Hapus warna</Button
                                    >
                                </div>
                                <label
                                    class="mt-2 flex items-center gap-2 text-sm"
                                >
                                    <input
                                        type="checkbox"
                                        class="h-4 w-4"
                                        :checked="
                                            selected.style.container !== false
                                        "
                                        @change="
                                            selected.style.container = (
                                                $event.target as HTMLInputElement
                                            ).checked
                                        "
                                    />
                                    Batasi lebar konten (tidak selebar layar)
                                </label>
                            </div>
                        </div>
                    </aside>
                </div>
            </div>

            <div class="flex justify-between">
                <Link
                    :href="route('pages.index')"
                    class="text-sm text-muted-foreground hover:underline"
                    >← Kembali ke daftar</Link
                >
            </div>
        </form>
    </AppLayout>
</template>
