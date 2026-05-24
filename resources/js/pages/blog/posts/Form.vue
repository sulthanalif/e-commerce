<script setup lang="ts">
import { ref, computed } from 'vue';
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
                    <div class="rounded-xl border bg-card p-6 flex flex-col gap-4">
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
                    <div class="rounded-xl border bg-card p-6 flex flex-col gap-2">
                        <Label>Konten <span class="text-destructive">*</span></Label>
                        <TiptapEditor v-model="form.content" placeholder="Tulis konten artikel di sini..."
                            :upload-url="route('blogs.upload-image')" />
                        <p v-if="form.errors.content" class="text-xs text-destructive">{{ form.errors.content }}</p>
                    </div>

                    <!-- SEO -->
                    <div class="rounded-xl border bg-card p-6 flex flex-col gap-4">
                        <h3 class="font-semibold text-sm">SEO</h3>
                        <div class="flex flex-col gap-1.5">
                            <Label for="meta-title">Meta Title</Label>
                            <Input id="meta-title" v-model="form.meta_title" placeholder="Judul untuk mesin pencari..." />
                        </div>
                        <div class="flex flex-col gap-1.5">
                            <Label for="meta-desc">Meta Description</Label>
                            <Textarea id="meta-desc" v-model="form.meta_description" rows="3" placeholder="Deskripsi untuk mesin pencari..." />
                        </div>
                    </div>

                </div>

                <!-- Sidebar -->
                <div class="flex flex-col gap-6">

                    <!-- Publish Settings -->
                    <div class="rounded-xl border bg-card p-5 flex flex-col gap-4">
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
