<script setup lang="ts">
import { ref, computed, watch, onMounted } from 'vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { Switch } from '@/components/ui/switch';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import TiptapEditor from '@/components/ui/tiptap/TiptapEditor.vue';
import { ArrowLeft, Save, Image as ImageIcon, X } from 'lucide-vue-next';

interface BlogCategory { id: string; name: string }
interface BlogTag { id: string; name: string }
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
    title:            props.post?.title ?? '',
    slug:             props.post?.slug ?? '',
    excerpt:          props.post?.excerpt ?? '',
    content:          props.post?.content ?? '',
    featured_image:   null as File | null,
    is_featured:      props.post?.is_featured ?? false,
    meta_title:       props.post?.meta_title ?? '',
    meta_description: props.post?.meta_description ?? '',
    status:           props.post?.status ?? 'draft',
    published_at:     props.post?.published_at ? props.post.published_at.slice(0, 16) : '',
    category_ids:     props.post?.categories.map(c => c.id) ?? [] as string[],
    tag_ids:          props.post?.tags.map(t => t.id) ?? [] as string[],
});

onMounted(() => {
    const prefill = localStorage.getItem('blog_prefill');
    if (prefill) {
        const data = JSON.parse(prefill);
        Object.assign(form, data);
        if (data.meta_title) metaTitleManual.value = true;
        if (data.meta_description) metaDescManual.value = true;
        localStorage.removeItem('blog_prefill');
    }
});

const imagePreview = ref<string | null>(
    props.post?.featured_image ? `/storage/${props.post.featured_image}` : null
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

const toggleCategory = (id: string) => {
    const idx = form.category_ids.indexOf(id);
    if (idx >= 0) form.category_ids.splice(idx, 1);
    else form.category_ids.push(id);
};

const toggleTag = (id: string) => {
    const idx = form.tag_ids.indexOf(id);
    if (idx >= 0) form.tag_ids.splice(idx, 1);
    else form.tag_ids.push(id);
};

// ── Slug auto-fill ────────────────────────────────────────────────────────────
const slugFromTitle = (t: string) =>
    t.toLowerCase().replace(/[^a-z0-9\s-]/g, '').trim().replace(/\s+/g, '-').slice(0, 80)

watch(() => form.title, (val) => {
    if (!isEdit.value && !form.slug) form.slug = slugFromTitle(val)
})

// ── SEO auto-sync ─────────────────────────────────────────────────────────────
// In edit mode, treat pre-filled values as manual (already saved by admin).
const metaTitleManual = ref(isEdit.value && !!props.post?.meta_title)
const metaDescManual  = ref(isEdit.value && !!props.post?.meta_description)

watch(() => form.title, (val) => {
    if (!metaTitleManual.value) form.meta_title = val
})
watch(() => form.excerpt, (val) => {
    if (!metaDescManual.value) form.meta_description = val
})

const onMetaTitleInput = () => { metaTitleManual.value = true }
const onMetaDescInput  = () => { metaDescManual.value  = true }

const resetMetaTitle = () => {
    metaTitleManual.value = false
    form.meta_title = form.title
}
const resetMetaDesc = () => {
    metaDescManual.value = false
    form.meta_description = form.excerpt
}

// ── SEO preview computeds ────────────────────────────────────────────────────
const seoTitle = computed(() => form.meta_title || form.title || 'Judul Artikel')
const seoDesc  = computed(() =>
    form.meta_description || form.excerpt || 'Deskripsi artikel akan muncul di sini sebagai ringkasan di hasil pencarian Google.'
)
const seoSlug     = computed(() => form.slug || slugFromTitle(form.title) || 'judul-artikel')
const seoHostname = computed(() => window.location.hostname)
const seoFullUrl  = computed(() => `${seoHostname.value}/blog/${seoSlug.value}`)

const titleLen = computed(() => (form.meta_title || form.title).length)
const descLen  = computed(() => (form.meta_description || form.excerpt).length)

const titleStatus = computed(() => {
    const l = titleLen.value
    if (l === 0) return 'empty'
    if (l <= 60) return 'good'
    return 'over'
})
const descStatus = computed(() => {
    const l = descLen.value
    if (l === 0) return 'empty'
    if (l <= 160) return 'good'
    return 'over'
})

const truncate = (str: string, max: number) =>
    str.length <= max ? str : str.slice(0, max) + '…'

const submit = () => {
    const options = {
        preserveScroll: true,
        forceFormData: true,
    };
    if (isEdit.value) {
        form.transform(data => ({ ...data, _method: 'PUT' }))
            .post(route('blogs.posts.update', props.post!.id), options);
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
                    <Button variant="outline" size="icon" @click="router.visit(route('blogs.posts.index'))">
                        <ArrowLeft class="h-4 w-4" />
                    </Button>
                    <div>
                        <h1 class="text-2xl font-bold tracking-tight">{{ isEdit ? 'Edit Post' : 'Tulis Post Baru' }}</h1>
                        <p class="text-sm text-muted-foreground mt-0.5">{{ isEdit ? 'Perbarui konten artikel.' : 'Buat artikel blog baru.' }}</p>
                    </div>
                </div>
                <div class="flex gap-2">
                    <Button variant="outline" @click="router.visit(route('blogs.posts.index'))">Batal</Button>
                    <Button :disabled="form.processing" class="gap-2" @click="submit">
                        <Save class="h-4 w-4" />
                        {{ form.processing ? 'Menyimpan...' : 'Simpan' }}
                    </Button>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">

                <!-- Main content -->
                <div class="flex flex-col gap-6 lg:col-span-2">

                    <!-- Title & Slug -->
                    <div class="rounded-xl border bg-card p-6 flex flex-col gap-4" data-tour="blog-form-title">
                        <div class="flex flex-col gap-1.5">
                            <Label for="post-title">Judul <span class="text-destructive">*</span></Label>
                            <Input id="post-title" v-model="form.title" placeholder="Judul artikel..." />
                            <p v-if="form.errors.title" class="text-xs text-destructive">{{ form.errors.title }}</p>
                        </div>
                        <div class="flex flex-col gap-1.5">
                            <Label for="post-slug">Slug <span class="text-xs text-muted-foreground">(kosongkan untuk otomatis)</span></Label>
                            <Input id="post-slug" v-model="form.slug" placeholder="judul-artikel" class="font-mono text-sm" />
                            <p v-if="form.errors.slug" class="text-xs text-destructive">{{ form.errors.slug }}</p>
                        </div>
                        <div class="flex flex-col gap-1.5">
                            <Label for="post-excerpt">Ringkasan</Label>
                            <Textarea id="post-excerpt" v-model="form.excerpt" rows="3" placeholder="Ringkasan singkat artikel..." />
                        </div>
                    </div>

                    <!-- Content Editor -->
                    <div class="rounded-xl border bg-card p-6 flex flex-col gap-2" data-tour="blog-form-content">
                        <Label>Konten <span class="text-destructive">*</span></Label>
                        <TiptapEditor v-model="form.content" placeholder="Tulis konten artikel di sini..."
                            :upload-url="route('blogs.upload-image')" />
                        <p v-if="form.errors.content" class="text-xs text-destructive">{{ form.errors.content }}</p>
                    </div>

                    <!-- SEO -->
                    <div class="rounded-xl border bg-card p-6 flex flex-col gap-5" data-tour="blog-form-seo">
                        <div class="flex items-center gap-2">
                            <svg class="w-4 h-4 text-muted-foreground" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/>
                            </svg>
                            <h3 class="font-semibold text-sm">SEO</h3>
                            <span class="ml-auto text-[10px] text-muted-foreground bg-slate-100 px-2 py-0.5 rounded-full">
                                Otomatis dari judul &amp; ringkasan — edit jika perlu
                            </span>
                        </div>

                        <!-- Meta Title -->
                        <div class="flex flex-col gap-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-1.5">
                                    <Label for="meta-title">Meta Title</Label>
                                    <span class="text-[10px] px-1.5 py-0.5 rounded-full font-semibold"
                                        :class="metaTitleManual
                                            ? 'bg-amber-50 text-amber-600 border border-amber-200'
                                            : 'bg-sky-50 text-sky-600 border border-sky-200'">
                                        {{ metaTitleManual ? 'Manual' : 'Auto' }}
                                    </span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <button v-if="metaTitleManual" type="button"
                                        class="text-[10px] text-muted-foreground hover:text-foreground underline underline-offset-2"
                                        @click="resetMetaTitle">
                                        Reset ke auto
                                    </button>
                                    <span class="text-xs font-mono"
                                        :class="titleStatus === 'over' ? 'text-destructive' : titleStatus === 'good' ? 'text-emerald-600' : 'text-muted-foreground'">
                                        {{ titleLen }}/60
                                    </span>
                                </div>
                            </div>
                            <Input id="meta-title" v-model="form.meta_title"
                                placeholder="Otomatis dari judul artikel"
                                @input="onMetaTitleInput" />
                            <div class="h-1 rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-full rounded-full transition-all duration-300"
                                    :class="titleStatus === 'over' ? 'bg-destructive' : titleStatus === 'good' ? 'bg-emerald-500' : 'bg-slate-300'"
                                    :style="{ width: Math.min((titleLen / 60) * 100, 100) + '%' }" />
                            </div>
                            <p class="text-xs text-muted-foreground">Ideal: maks. 60 karakter. Lebih panjang akan terpotong di Google.</p>
                        </div>

                        <!-- Meta Description -->
                        <div class="flex flex-col gap-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-1.5">
                                    <Label for="meta-desc">Meta Description</Label>
                                    <span class="text-[10px] px-1.5 py-0.5 rounded-full font-semibold"
                                        :class="metaDescManual
                                            ? 'bg-amber-50 text-amber-600 border border-amber-200'
                                            : 'bg-sky-50 text-sky-600 border border-sky-200'">
                                        {{ metaDescManual ? 'Manual' : 'Auto' }}
                                    </span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <button v-if="metaDescManual" type="button"
                                        class="text-[10px] text-muted-foreground hover:text-foreground underline underline-offset-2"
                                        @click="resetMetaDesc">
                                        Reset ke auto
                                    </button>
                                    <span class="text-xs font-mono"
                                        :class="descStatus === 'over' ? 'text-destructive' : descStatus === 'good' ? 'text-emerald-600' : 'text-muted-foreground'">
                                        {{ descLen }}/160
                                    </span>
                                </div>
                            </div>
                            <Textarea id="meta-desc" v-model="form.meta_description" rows="3"
                                placeholder="Otomatis dari ringkasan artikel"
                                @input="onMetaDescInput" />
                            <div class="h-1 rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-full rounded-full transition-all duration-300"
                                    :class="descStatus === 'over' ? 'bg-destructive' : descStatus === 'good' ? 'bg-emerald-500' : 'bg-slate-300'"
                                    :style="{ width: Math.min((descLen / 160) * 100, 100) + '%' }" />
                            </div>
                            <p class="text-xs text-muted-foreground">Ideal: 120–160 karakter. Deskripsi yang jelas meningkatkan click-through rate.</p>
                        </div>

                        <!-- Google SERP Preview -->
                        <div class="flex flex-col gap-2">
                            <p class="text-xs font-semibold text-muted-foreground uppercase tracking-wider">Preview di Google</p>
                            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                                <!-- Browser chrome -->
                                <div class="flex items-center gap-2 mb-3 pb-3 border-b border-slate-100">
                                    <div class="flex gap-1">
                                        <span class="w-2.5 h-2.5 rounded-full bg-red-400"></span>
                                        <span class="w-2.5 h-2.5 rounded-full bg-yellow-400"></span>
                                        <span class="w-2.5 h-2.5 rounded-full bg-green-400"></span>
                                    </div>
                                    <div class="flex-1 bg-slate-100 rounded px-2 py-0.5 text-[10px] text-slate-400 font-mono truncate">
                                        google.com/search?q={{ seoTitle }}
                                    </div>
                                </div>

                                <!-- SERP result -->
                                <div class="max-w-[560px]">
                                    <!-- Favicon + URL breadcrumb -->
                                    <div class="flex items-center gap-2 mb-0.5">
                                        <div class="w-4 h-4 rounded-sm bg-slate-200 flex items-center justify-center flex-shrink-0">
                                            <svg viewBox="0 0 24 24" class="w-3 h-3 text-slate-500" fill="currentColor">
                                                <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 14.5v-9l6 4.5-6 4.5z"/>
                                            </svg>
                                        </div>
                                        <div class="flex flex-col leading-tight">
                                            <span class="text-[11px] text-slate-800 font-medium truncate max-w-[400px]">
                                                {{ seoHostname }}
                                            </span>
                                            <span class="text-[10px] text-slate-500 truncate max-w-[400px]">
                                                {{ seoFullUrl }}
                                            </span>
                                        </div>
                                    </div>

                                    <!-- Title -->
                                    <p class="text-[17px] font-medium leading-snug mb-0.5 truncate"
                                        style="color: #1a0dab; font-family: arial, sans-serif;">
                                        {{ truncate(seoTitle, 60) }}
                                    </p>

                                    <!-- Description -->
                                    <p class="text-[13px] leading-snug"
                                        style="color: #4d5156; font-family: arial, sans-serif; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                        {{ truncate(seoDesc, 160) }}
                                    </p>
                                </div>
                            </div>

                            <!-- Score pill -->
                            <div class="flex gap-2 flex-wrap mt-1">
                                <span class="inline-flex items-center gap-1 text-[11px] font-semibold px-2 py-0.5 rounded-full"
                                    :class="titleStatus === 'good' ? 'bg-emerald-50 text-emerald-700' : titleStatus === 'over' ? 'bg-red-50 text-red-600' : 'bg-slate-100 text-slate-500'">
                                    <span>{{ titleStatus === 'good' ? '✓' : titleStatus === 'over' ? '✗' : '○' }}</span>
                                    Title {{ titleStatus === 'good' ? 'OK' : titleStatus === 'over' ? 'terlalu panjang' : 'kosong' }}
                                </span>
                                <span class="inline-flex items-center gap-1 text-[11px] font-semibold px-2 py-0.5 rounded-full"
                                    :class="descStatus === 'good' ? 'bg-emerald-50 text-emerald-700' : descStatus === 'over' ? 'bg-red-50 text-red-600' : 'bg-slate-100 text-slate-500'">
                                    <span>{{ descStatus === 'good' ? '✓' : descStatus === 'over' ? '✗' : '○' }}</span>
                                    Description {{ descStatus === 'good' ? 'OK' : descStatus === 'over' ? 'terlalu panjang' : 'kosong' }}
                                </span>
                            </div>
                        </div>
                    </div>

                </div>

                <!-- Sidebar -->
                <div class="flex flex-col gap-6" data-tour="blog-form-sidebar">

                    <!-- Publish Settings -->
                    <div class="rounded-xl border bg-card p-5 flex flex-col gap-4" data-tour="blog-form-publish">
                        <h3 class="font-semibold text-sm">Publikasi</h3>

                        <div class="flex flex-col gap-1.5">
                            <Label>Status</Label>
                            <Select v-model="form.status">
                                <SelectTrigger>
                                    <SelectValue placeholder="Pilih status" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="draft">Draft</SelectItem>
                                    <SelectItem value="published">Published</SelectItem>
                                </SelectContent>
                            </Select>
                            <p v-if="form.errors.status" class="text-xs text-destructive">{{ form.errors.status }}</p>
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <Label for="published-at">Tanggal Publikasi</Label>
                            <Input id="published-at" v-model="form.published_at" type="datetime-local" />
                            <p class="text-xs text-muted-foreground">Jika di masa depan, post tersimpan sebagai terjadwal.</p>
                            <p v-if="form.errors.published_at" class="text-xs text-destructive">{{ form.errors.published_at }}</p>
                        </div>

                        <div class="flex items-center justify-between">
                            <Label for="is-featured">Post Unggulan</Label>
                            <Switch id="is-featured" v-model:checked="form.is_featured" />
                        </div>
                    </div>

                    <!-- Featured Image -->
                    <div class="rounded-xl border bg-card p-5 flex flex-col gap-3">
                        <h3 class="font-semibold text-sm">Gambar Utama</h3>

                        <div v-if="imagePreview" class="relative">
                            <img :src="imagePreview" alt="Preview" class="w-full rounded-lg object-cover aspect-video" />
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
                            class="flex flex-col items-center justify-center gap-2 rounded-lg border-2 border-dashed border-muted-foreground/25 p-8 cursor-pointer hover:border-primary/50 transition-colors"
                        >
                            <ImageIcon class="h-8 w-8 text-muted-foreground/40" />
                            <span class="text-sm text-muted-foreground">Klik untuk upload gambar</span>
                            <span class="text-xs text-muted-foreground">JPG, PNG, WebP, max 2MB</span>
                            <input type="file" class="sr-only" accept="image/*" @change="onImageChange" />
                        </label>

                        <p v-if="form.errors.featured_image" class="text-xs text-destructive">{{ form.errors.featured_image }}</p>
                    </div>

                    <!-- Categories -->
                    <div class="rounded-xl border bg-card p-5 flex flex-col gap-3">
                        <h3 class="font-semibold text-sm">Kategori</h3>
                        <div class="flex flex-wrap gap-2">
                            <button
                                v-for="cat in props.categories"
                                :key="cat.id"
                                type="button"
                                class="px-3 py-1 text-sm rounded-full border transition-colors"
                                :class="form.category_ids.includes(cat.id)
                                    ? 'bg-primary text-primary-foreground border-primary'
                                    : 'border-input hover:bg-accent'"
                                @click="toggleCategory(cat.id)"
                            >
                                {{ cat.name }}
                            </button>
                        </div>
                        <p v-if="!props.categories.length" class="text-xs text-muted-foreground">Belum ada kategori.</p>
                    </div>

                    <!-- Tags -->
                    <div class="rounded-xl border bg-card p-5 flex flex-col gap-3">
                        <h3 class="font-semibold text-sm">Tag</h3>
                        <div class="flex flex-wrap gap-2">
                            <button
                                v-for="tag in props.tags"
                                :key="tag.id"
                                type="button"
                                class="px-3 py-1 text-sm rounded-full border transition-colors"
                                :class="form.tag_ids.includes(tag.id)
                                    ? 'bg-primary text-primary-foreground border-primary'
                                    : 'border-input hover:bg-accent'"
                                @click="toggleTag(tag.id)"
                            >
                                {{ tag.name }}
                            </button>
                        </div>
                        <p v-if="!props.tags.length" class="text-xs text-muted-foreground">Belum ada tag.</p>
                    </div>

                </div>
            </div>

        </div>
    </AppLayout>
</template>
