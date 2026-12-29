<script setup lang="ts">
import TagInput from '@/components/forms/TagInput.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';
import TiptapEditor from '@/components/ui/tiptap/TiptapEditor.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Image as ImageIcon, Save, X } from 'lucide-vue-next';
import { computed, onMounted, ref, watch } from 'vue';

interface BlogCategory {
    id: string;
    name: string;
}
interface BlogTag {
    id: string;
    name: string;
}
interface BlogPost {
    id: string;
    title: string;
    slug: string;
    excerpt: string | null;
    content: string;
    featured_image: string | null;
    is_featured: boolean;
    meta_title: string | null;
    meta_description: string | null;
    campaign_name: string | null;
    status: 'draft' | 'published';
    published_at: string | null;
    categories: BlogCategory[];
    tags: BlogTag[];
}

const props = defineProps<{
    post?: BlogPost;
    categories: BlogCategory[];
    tags: BlogTag[];
}>();

const isEdit = computed(() => !!props.post);

const form = useForm({
    title: props.post?.title ?? '',
    slug: props.post?.slug ?? '',
    excerpt: props.post?.excerpt ?? '',
    content: props.post?.content ?? '',
    featured_image: null as File | null,
    is_featured: props.post?.is_featured ?? false,
    meta_title: props.post?.meta_title ?? '',
    meta_description: props.post?.meta_description ?? '',
    campaign_name: props.post?.campaign_name ?? '',
    status: props.post?.status ?? 'draft',
    published_at: props.post?.published_at
        ? props.post.published_at.slice(0, 16)
        : '',
    categories: props.post?.categories.map((c) => c.name) ?? ([] as string[]),
    tags: props.post?.tags.map((t) => t.name) ?? ([] as string[]),
});

const categorySuggestions = computed(() => props.categories.map((c) => c.name));
const tagSuggestions = computed(() => props.tags.map((t) => t.name));

onMounted(() => {
    const prefill = localStorage.getItem('blog_prefill');
    if (prefill) {
        const data = JSON.parse(prefill);
        if (data.category_ids && !data.categories) {
            data.categories = props.categories
                .filter((c) => data.category_ids.includes(c.id))
                .map((c) => c.name);
        }
        if (data.tag_ids && !data.tags) {
            data.tags = props.tags
                .filter((t) => data.tag_ids.includes(t.id))
                .map((t) => t.name);
        }
        Object.assign(form, data);
        if (data.meta_title) metaTitleManual.value = true;
        if (data.meta_description) metaDescManual.value = true;
        localStorage.removeItem('blog_prefill');
    }
});

const imagePreview = ref<string | null>(
    props.post?.featured_image ? `/storage/${props.post.featured_image}` : null,
);

const onImageChange = (e: Event) => {
    const file = (e.target as HTMLInputElement).files?.[0];
    if (!file) return;
    form.featured_image = file;
    imagePreview.value = URL.createObjectURL(file);
};

const removeImage = () => {
    form.featured_image = null;
    imagePreview.value = null;
};

// ── Slug auto-fill ────────────────────────────────────────────────────────────
const slugFromTitle = (t: string) =>
    t
        .toLowerCase()
        .replace(/[^a-z0-9\s-]/g, '')
        .trim()
        .replace(/\s+/g, '-')
        .slice(0, 80);

watch(
    () => form.title,
    (val) => {
        if (!isEdit.value && !form.slug) form.slug = slugFromTitle(val);
    },
);

// ── SEO auto-sync ─────────────────────────────────────────────────────────────
// In edit mode, treat pre-filled values as manual (already saved by admin).
const metaTitleManual = ref(isEdit.value && !!props.post?.meta_title);
const metaDescManual = ref(isEdit.value && !!props.post?.meta_description);

watch(
    () => form.title,
    (val) => {
        if (!metaTitleManual.value) form.meta_title = val;
    },
);
watch(
    () => form.excerpt,
    (val) => {
        if (!metaDescManual.value) form.meta_description = val;
    },
);

const onMetaTitleInput = () => {
    metaTitleManual.value = true;
};
const onMetaDescInput = () => {
    metaDescManual.value = true;
};

const resetMetaTitle = () => {
    metaTitleManual.value = false;
    form.meta_title = form.title;
};
const resetMetaDesc = () => {
    metaDescManual.value = false;
    form.meta_description = form.excerpt;
};

// ── SEO preview computeds ────────────────────────────────────────────────────
const seoTitle = computed(
    () => form.meta_title || form.title || 'Judul Artikel',
);
const seoDesc = computed(
    () =>
        form.meta_description ||
        form.excerpt ||
        'Deskripsi artikel akan muncul di sini sebagai ringkasan di hasil pencarian Google.',
);
const seoSlug = computed(
    () => form.slug || slugFromTitle(form.title) || 'judul-artikel',
);
const seoHostname = computed(() => window.location.hostname);
const seoFullUrl = computed(() => `${seoHostname.value}/blog/${seoSlug.value}`);

const titleLen = computed(() => (form.meta_title || form.title).length);
const descLen = computed(() => (form.meta_description || form.excerpt).length);

const titleStatus = computed(() => {
    const l = titleLen.value;
    if (l === 0) return 'empty';
    if (l <= 60) return 'good';
    return 'over';
});
const descStatus = computed(() => {
    const l = descLen.value;
    if (l === 0) return 'empty';
    if (l <= 160) return 'good';
    return 'over';
});

const truncate = (str: string, max: number) =>
    str.length <= max ? str : str.slice(0, max) + '…';

const submit = () => {
    const options = {
        preserveScroll: true,
        forceFormData: true,
    };
    if (isEdit.value) {
        form.transform((data) => ({ ...data, _method: 'PUT' })).post(
            route('blogs.posts.update', props.post!.id),
            options,
        );
    } else {
        form.post(route('blogs.posts.store'), options);
    }
};

const breadcrumbs = [
    { title: 'Blog', href: route('blogs.posts.index') },
    { title: 'Post', href: route('blogs.posts.index') },
    { title: isEdit.value ? 'Edit Post' : 'Tulis Post', href: '#' },
];
</script>

<template>
    <Head :title="isEdit ? 'Edit Post' : 'Tulis Post'" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-6">
            <!-- Header -->
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <Button
                        variant="outline"
                        size="icon"
                        @click="router.visit(route('blogs.posts.index'))"
                    >
                        <ArrowLeft class="h-4 w-4" />
                    </Button>
                    <div>
                        <h1 class="text-2xl font-bold tracking-tight">
                            {{ isEdit ? 'Edit Post' : 'Tulis Post Baru' }}
                        </h1>
                        <p class="mt-0.5 text-sm text-muted-foreground">
                            {{
                                isEdit
                                    ? 'Perbarui konten artikel.'
                                    : 'Buat artikel blog baru.'
                            }}
                        </p>
                    </div>
                </div>
                <div class="flex gap-2">
                    <Button
                        variant="outline"
                        @click="router.visit(route('blogs.posts.index'))"
                        >Batal</Button
                    >
                    <Button
                        :disabled="form.processing"
                        class="gap-2"
                        @click="submit"
                    >
                        <Save class="h-4 w-4" />
                        {{ form.processing ? 'Menyimpan...' : 'Simpan' }}
                    </Button>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <!-- Main content -->
                <div class="flex flex-col gap-6 lg:col-span-2">
                    <!-- Title & Slug -->
                    <div
                        class="flex flex-col gap-4 rounded-xl border bg-card p-6"
                        data-tour="blog-form-title"
                    >
                        <div class="flex flex-col gap-1.5">
                            <Label for="post-title"
                                >Judul
                                <span class="text-destructive">*</span></Label
                            >
                            <Input
                                id="post-title"
                                v-model="form.title"
                                placeholder="Judul artikel..."
                            />
                            <p
                                v-if="form.errors.title"
                                class="text-xs text-destructive"
                            >
                                {{ form.errors.title }}
                            </p>
                        </div>
                        <div class="flex flex-col gap-1.5">
                            <Label for="post-slug"
                                >Slug
                                <span class="text-xs text-muted-foreground"
                                    >(kosongkan untuk otomatis)</span
                                ></Label
                            >
                            <Input
                                id="post-slug"
                                v-model="form.slug"
                                placeholder="judul-artikel"
                                class="font-mono text-sm"
                            />
                            <p
                                v-if="form.errors.slug"
                                class="text-xs text-destructive"
                            >
                                {{ form.errors.slug }}
                            </p>
                        </div>
                        <div class="flex flex-col gap-1.5">
                            <Label for="post-excerpt">Ringkasan</Label>
                            <Textarea
                                id="post-excerpt"
                                v-model="form.excerpt"
                                rows="3"
                                placeholder="Ringkasan singkat artikel..."
                            />
                        </div>
                    </div>

                    <!-- Content Editor -->
                    <div
                        class="flex flex-col gap-2 rounded-xl border bg-card p-6"
                        data-tour="blog-form-content"
                    >
                        <Label
                            >Konten
                            <span class="text-destructive">*</span></Label
                        >
                        <TiptapEditor
                            v-model="form.content"
                            placeholder="Tulis konten artikel di sini..."
                            :upload-url="route('blogs.upload-image')"
                        />
                        <p
                            v-if="form.errors.content"
                            class="text-xs text-destructive"
                        >
                            {{ form.errors.content }}
                        </p>
                    </div>

                    <!-- SEO -->
                    <div
                        class="flex flex-col gap-5 rounded-xl border bg-card p-6"
                        data-tour="blog-form-seo"
                    >
                        <div class="flex items-center gap-2">
                            <svg
                                class="h-4 w-4 text-muted-foreground"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                stroke-width="2"
                            >
                                <circle cx="11" cy="11" r="8" />
                                <path d="M21 21l-4.35-4.35" />
                            </svg>
                            <h3 class="text-sm font-semibold">SEO</h3>
                            <span
                                class="ml-auto rounded-full bg-slate-100 px-2 py-0.5 text-[10px] text-muted-foreground"
                            >
                                Otomatis dari judul &amp; ringkasan — edit jika
                                perlu
                            </span>
                        </div>

                        <!-- Meta Title -->
                        <div class="flex flex-col gap-1.5">
                            <div
                                class="flex items-center justify-between gap-2"
                            >
                                <div class="flex items-center gap-1.5">
                                    <Label for="meta-title">Meta Title</Label>
                                    <span
                                        class="rounded-full px-1.5 py-0.5 text-[10px] font-semibold"
                                        :class="
                                            metaTitleManual
                                                ? 'border border-amber-200 bg-amber-50 text-amber-600'
                                                : 'border border-sky-200 bg-sky-50 text-sky-600'
                                        "
                                    >
                                        {{
                                            metaTitleManual ? 'Manual' : 'Auto'
                                        }}
                                    </span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <button
                                        v-if="metaTitleManual"
                                        type="button"
                                        class="text-[10px] text-muted-foreground underline underline-offset-2 hover:text-foreground"
                                        @click="resetMetaTitle"
                                    >
                                        Reset ke auto
                                    </button>
                                    <span
                                        class="font-mono text-xs"
                                        :class="
                                            titleStatus === 'over'
                                                ? 'text-destructive'
                                                : titleStatus === 'good'
                                                  ? 'text-emerald-600'
                                                  : 'text-muted-foreground'
                                        "
                                    >
                                        {{ titleLen }}/60
                                    </span>
                                </div>
                            </div>
                            <Input
                                id="meta-title"
                                v-model="form.meta_title"
                                placeholder="Otomatis dari judul artikel"
                                @input="onMetaTitleInput"
                            />
                            <div
                                class="h-1 overflow-hidden rounded-full bg-slate-100"
                            >
                                <div
                                    class="h-full rounded-full transition-all duration-300"
                                    :class="
                                        titleStatus === 'over'
                                            ? 'bg-destructive'
                                            : titleStatus === 'good'
                                              ? 'bg-emerald-500'
                                              : 'bg-slate-300'
                                    "
                                    :style="{
                                        width:
                                            Math.min(
                                                (titleLen / 60) * 100,
                                                100,
                                            ) + '%',
                                    }"
                                />
                            </div>
                            <p class="text-xs text-muted-foreground">
                                Ideal: maks. 60 karakter. Lebih panjang akan
                                terpotong di Google.
                            </p>
                        </div>

                        <!-- Meta Description -->
                        <div class="flex flex-col gap-1.5">
                            <div
                                class="flex items-center justify-between gap-2"
                            >
                                <div class="flex items-center gap-1.5">
                                    <Label for="meta-desc"
                                        >Meta Description</Label
                                    >
                                    <span
                                        class="rounded-full px-1.5 py-0.5 text-[10px] font-semibold"
                                        :class="
                                            metaDescManual
                                                ? 'border border-amber-200 bg-amber-50 text-amber-600'
                                                : 'border border-sky-200 bg-sky-50 text-sky-600'
                                        "
                                    >
                                        {{ metaDescManual ? 'Manual' : 'Auto' }}
                                    </span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <button
                                        v-if="metaDescManual"
                                        type="button"
                                        class="text-[10px] text-muted-foreground underline underline-offset-2 hover:text-foreground"
                                        @click="resetMetaDesc"
                                    >
                                        Reset ke auto
                                    </button>
                                    <span
                                        class="font-mono text-xs"
                                        :class="
                                            descStatus === 'over'
                                                ? 'text-destructive'
                                                : descStatus === 'good'
                                                  ? 'text-emerald-600'
                                                  : 'text-muted-foreground'
                                        "
                                    >
                                        {{ descLen }}/160
                                    </span>
                                </div>
                            </div>
                            <Textarea
                                id="meta-desc"
                                v-model="form.meta_description"
                                rows="3"
                                placeholder="Otomatis dari ringkasan artikel"
                                @input="onMetaDescInput"
                            />
                            <div
                                class="h-1 overflow-hidden rounded-full bg-slate-100"
                            >
                                <div
                                    class="h-full rounded-full transition-all duration-300"
                                    :class="
                                        descStatus === 'over'
                                            ? 'bg-destructive'
                                            : descStatus === 'good'
                                              ? 'bg-emerald-500'
                                              : 'bg-slate-300'
                                    "
                                    :style="{
                                        width:
                                            Math.min(
                                                (descLen / 160) * 100,
                                                100,
                                            ) + '%',
                                    }"
                                />
                            </div>
                            <p class="text-xs text-muted-foreground">
                                Ideal: 120–160 karakter. Deskripsi yang jelas
                                meningkatkan click-through rate.
                            </p>
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <Label for="campaign-name">Nama Campaign</Label>
                            <Input
                                id="campaign-name"
                                v-model="form.campaign_name"
                                maxlength="100"
                                placeholder="promo-rakit-pc-januari"
                            />
                            <p class="text-xs text-muted-foreground">
                                Opsional. Dipakai di GA4 untuk mengelompokkan
                                klik CTA artikel ini.
                            </p>
                            <p
                                v-if="form.errors.campaign_name"
                                class="text-xs text-destructive"
                            >
                                {{ form.errors.campaign_name }}
                            </p>
                        </div>

                        <!-- Google SERP Preview -->
                        <div class="flex flex-col gap-2">
                            <p
                                class="text-xs font-semibold tracking-wider text-muted-foreground uppercase"
                            >
                                Preview di Google
                            </p>
                            <div
                                class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm"
                            >
                                <!-- Browser chrome -->
                                <div
                                    class="mb-3 flex items-center gap-2 border-b border-slate-100 pb-3"
                                >
                                    <div class="flex gap-1">
                                        <span
                                            class="h-2.5 w-2.5 rounded-full bg-red-400"
                                        ></span>
                                        <span
                                            class="h-2.5 w-2.5 rounded-full bg-yellow-400"
                                        ></span>
                                        <span
                                            class="h-2.5 w-2.5 rounded-full bg-green-400"
                                        ></span>
                                    </div>
                                    <div
                                        class="flex-1 truncate rounded bg-slate-100 px-2 py-0.5 font-mono text-[10px] text-slate-400"
                                    >
                                        google.com/search?q={{ seoTitle }}
                                    </div>
                                </div>

                                <!-- SERP result -->
                                <div class="max-w-[560px]">
                                    <!-- Favicon + URL breadcrumb -->
                                    <div class="mb-0.5 flex items-center gap-2">
                                        <div
                                            class="flex h-4 w-4 flex-shrink-0 items-center justify-center rounded-sm bg-slate-200"
                                        >
                                            <svg
                                                viewBox="0 0 24 24"
                                                class="h-3 w-3 text-slate-500"
                                                fill="currentColor"
                                            >
                                                <path
                                                    d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 14.5v-9l6 4.5-6 4.5z"
                                                />
                                            </svg>
                                        </div>
                                        <div
                                            class="flex flex-col leading-tight"
                                        >
                                            <span
                                                class="max-w-[400px] truncate text-[11px] font-medium text-slate-800"
                                            >
                                                {{ seoHostname }}
                                            </span>
                                            <span
                                                class="max-w-[400px] truncate text-[10px] text-slate-500"
                                            >
                                                {{ seoFullUrl }}
                                            </span>
                                        </div>
                                    </div>

                                    <!-- Title -->
                                    <p
                                        class="mb-0.5 truncate text-[17px] leading-snug font-medium"
                                        style="
                                            color: #1a0dab;
                                            font-family: arial, sans-serif;
                                        "
                                    >
                                        {{ truncate(seoTitle, 60) }}
                                    </p>

                                    <!-- Description -->
                                    <p
                                        class="text-[13px] leading-snug"
                                        style="
                                            color: #4d5156;
                                            font-family: arial, sans-serif;
                                            display: -webkit-box;
                                            -webkit-line-clamp: 2;
                                            -webkit-box-orient: vertical;
                                            overflow: hidden;
                                        "
                                    >
                                        {{ truncate(seoDesc, 160) }}
                                    </p>
                                </div>
                            </div>

                            <!-- Score pill -->
                            <div class="mt-1 flex flex-wrap gap-2">
                                <span
                                    class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-semibold"
                                    :class="
                                        titleStatus === 'good'
                                            ? 'bg-emerald-50 text-emerald-700'
                                            : titleStatus === 'over'
                                              ? 'bg-red-50 text-red-600'
                                              : 'bg-slate-100 text-slate-500'
                                    "
                                >
                                    <span>{{
                                        titleStatus === 'good'
                                            ? '✓'
                                            : titleStatus === 'over'
                                              ? '✗'
                                              : '○'
                                    }}</span>
                                    Title
                                    {{
                                        titleStatus === 'good'
                                            ? 'OK'
                                            : titleStatus === 'over'
                                              ? 'terlalu panjang'
                                              : 'kosong'
                                    }}
                                </span>
                                <span
                                    class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-semibold"
                                    :class="
                                        descStatus === 'good'
                                            ? 'bg-emerald-50 text-emerald-700'
                                            : descStatus === 'over'
                                              ? 'bg-red-50 text-red-600'
                                              : 'bg-slate-100 text-slate-500'
                                    "
                                >
                                    <span>{{
                                        descStatus === 'good'
                                            ? '✓'
                                            : descStatus === 'over'
                                              ? '✗'
                                              : '○'
                                    }}</span>
                                    Description
                                    {{
                                        descStatus === 'good'
                                            ? 'OK'
                                            : descStatus === 'over'
                                              ? 'terlalu panjang'
                                              : 'kosong'
                                    }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sidebar -->
                <div class="flex flex-col gap-6" data-tour="blog-form-sidebar">
                    <!-- Publish Settings -->
                    <div
                        class="flex flex-col gap-4 rounded-xl border bg-card p-5"
                        data-tour="blog-form-publish"
                    >
                        <h3 class="text-sm font-semibold">Publikasi</h3>

                        <div class="flex flex-col gap-1.5">
                            <Label>Status</Label>
                            <Select v-model="form.status">
                                <SelectTrigger>
                                    <SelectValue placeholder="Pilih status" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="draft">Draft</SelectItem>
                                    <SelectItem value="published"
                                        >Published</SelectItem
                                    >
                                </SelectContent>
                            </Select>
                            <p
                                v-if="form.errors.status"
                                class="text-xs text-destructive"
                            >
                                {{ form.errors.status }}
                            </p>
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <Label for="published-at">Tanggal Publikasi</Label>
                            <Input
                                id="published-at"
                                v-model="form.published_at"
                                type="datetime-local"
                            />
                            <p class="text-xs text-muted-foreground">
                                Jika di masa depan, post tersimpan sebagai
                                terjadwal.
                            </p>
                            <p
                                v-if="form.errors.published_at"
                                class="text-xs text-destructive"
                            >
                                {{ form.errors.published_at }}
                            </p>
                        </div>

                        <div class="flex items-center justify-between">
                            <Label for="is-featured">Post Unggulan</Label>
                            <Switch
                                id="is-featured"
                                v-model:checked="form.is_featured"
                            />
                        </div>
                    </div>

                    <!-- Featured Image -->
                    <div
                        class="flex flex-col gap-3 rounded-xl border bg-card p-5"
                    >
                        <h3 class="text-sm font-semibold">Gambar Utama</h3>

                        <div v-if="imagePreview" class="relative">
                            <img
                                :src="imagePreview"
                                alt="Preview"
                                class="aspect-video w-full rounded-lg object-cover"
                            />
                            <button
                                type="button"
                                class="absolute top-2 right-2 rounded-full bg-black/60 p-1 text-white hover:bg-black/80"
                                @click="removeImage"
                            >
                                <X class="h-3 w-3" />
                            </button>
                        </div>

                        <label
                            v-else
                            class="flex cursor-pointer flex-col items-center justify-center gap-2 rounded-lg border-2 border-dashed border-muted-foreground/25 p-8 transition-colors hover:border-primary/50"
                        >
                            <ImageIcon
                                class="h-8 w-8 text-muted-foreground/40"
                            />
                            <span class="text-sm text-muted-foreground"
                                >Klik untuk upload gambar</span
                            >
                            <span class="text-xs text-muted-foreground"
                                >JPG, PNG, WebP, max 2MB</span
                            >
                            <input
                                type="file"
                                class="sr-only"
                                accept="image/*"
                                @change="onImageChange"
                            />
                        </label>

                        <p
                            v-if="form.errors.featured_image"
                            class="text-xs text-destructive"
                        >
                            {{ form.errors.featured_image }}
                        </p>
                    </div>

                    <!-- Categories -->
                    <div
                        class="flex flex-col gap-3 rounded-xl border bg-card p-5"
                    >
                        <Label class="text-sm font-semibold">Kategori</Label>
                        <TagInput
                            v-model="form.categories"
                            :suggestions="categorySuggestions"
                            placeholder="Pilih atau ketik kategori..."
                            preserve-case
                        />
                        <p
                            v-if="form.errors.categories"
                            class="text-xs text-destructive"
                        >
                            {{ form.errors.categories }}
                        </p>
                    </div>

                    <!-- Tags -->
                    <div
                        class="flex flex-col gap-3 rounded-xl border bg-card p-5"
                    >
                        <Label class="text-sm font-semibold">Tag</Label>
                        <TagInput
                            v-model="form.tags"
                            :suggestions="tagSuggestions"
                            placeholder="Pilih atau ketik tag..."
                            preserve-case
                        />
                        <p
                            v-if="form.errors.tags"
                            class="text-xs text-destructive"
                        >
                            {{ form.errors.tags }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
