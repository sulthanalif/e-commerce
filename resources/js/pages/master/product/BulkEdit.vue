<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import axios from 'axios';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { Label } from '@/components/ui/label';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import { ArrowLeft, Save, ChevronDown, ChevronUp, X, Upload, RefreshCw, Image as ImageIcon } from 'lucide-vue-next';
import { route } from 'ziggy-js';
import ComboBox from '@/components/ui/combo-box/ComboBox.vue';
import TagInput from '@/components/forms/TagInput.vue';

interface ProductImage { id: string; image_path: string; url: string | null; order: number }

interface BulkProduct {
    id: string
    product_code: string | null
    online_code: string | null
    name: string
    category_id: string
    brand_id: string | null
    short_description: string
    description: string
    warranty: string
    tags: string[]
    is_active: boolean
    images: ProductImage[]
}

const props = defineProps<{
    products: BulkProduct[]
    categories: { id: string; name: string }[]
    brands: { id: string; name: string }[]
    existingTags: string[]
}>();

// ── Local editable copies ──────────────────────────────────
const rows = ref<BulkProduct[]>(props.products.map(p => ({ ...p, images: [...p.images], tags: [...(p.tags ?? [])] })));

// ── Accordion state ────────────────────────────────────────
const expanded = ref<Set<string>>(new Set(props.products.map(p => p.id)));
const toggle   = (id: string) => expanded.value.has(id) ? expanded.value.delete(id) : expanded.value.add(id);
const expandAll   = () => rows.value.forEach(p => expanded.value.add(p.id));
const collapseAll = () => expanded.value.clear();

// ── Category / Brand options ───────────────────────────────
const categoryOptions = computed(() => props.categories.map(c => ({ value: c.id, label: c.name })));
const brandOptions    = computed(() => props.brands.map(b => ({ value: b.id, label: b.name })));

// ── Save all text fields ───────────────────────────────────
const saving = ref(false);
const error  = ref<string | null>(null);

const saveAll = async () => {
    saving.value = true;
    error.value  = null;
    try {
        await axios.patch(route('master.products.bulk-update'), {
            products: rows.value.map(p => ({
                id:                p.id,
                product_code:      p.product_code,
                name:              p.name,
                category_id:       p.category_id,
                brand_id:          p.brand_id || null,
                short_description: p.short_description,
                description:       p.description,
                warranty:          p.warranty,
                tags:              p.tags.join(', '),
                is_active:         p.is_active,
            })),
        });
        router.visit(route('master.products.index'), { replace: true });
    } catch (e: any) {
        error.value = e?.response?.data?.message ?? e?.response?.data?.errors
            ? Object.values(e.response.data.errors as Record<string, string[]>).flat().join(', ')
            : 'Gagal menyimpan perubahan.';
    } finally {
        saving.value = false;
    }
};

// ── Image management (immediate) ──────────────────────────
const imageUploading = ref<Record<string, boolean>>({});

const deleteImage = async (productId: string, imageId: string) => {
    if (! confirm('Hapus gambar ini?')) return;
    try {
        await axios.delete(route('master.products.images.delete', { image: imageId }));
        const row = rows.value.find(p => p.id === productId);
        if (row) row.images = row.images.filter(img => img.id !== imageId);
    } catch {
        alert('Gagal menghapus gambar.');
    }
};

const uploadImage = async (productId: string, e: Event) => {
    const input = e.target as HTMLInputElement;
    const file  = input.files?.[0];
    if (! file) return;
    input.value = '';

    imageUploading.value[productId] = true;
    try {
        const fd = new FormData();
        fd.append('image', file);
        const res = await axios.post(route('master.products.images.add', { product: productId }), fd);
        const row = rows.value.find(p => p.id === productId);
        if (row) row.images.push(res.data);
    } catch {
        alert('Gagal mengupload gambar.');
    } finally {
        imageUploading.value[productId] = false;
    }
};

const breadcrumbs = [
    { title: 'Master Produk', href: route('master.products.index') },
    { title: 'Edit Massal', href: '#' },
];
</script>

<template>
    <Head title="Edit Massal Produk" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="p-6 space-y-5">

            <!-- Sticky header -->
            <div class="sticky top-0 z-20 flex items-center justify-between bg-white/90 backdrop-blur-md border rounded-xl shadow-sm px-5 py-3">
                <div>
                    <h2 class="text-lg font-bold">Edit Massal Produk</h2>
                    <p class="text-xs text-muted-foreground">{{ rows.length }} produk dipilih</p>
                </div>
                <div class="flex gap-2 items-center">
                    <button type="button" class="text-xs text-muted-foreground underline" @click="expandAll">Buka Semua</button>
                    <span class="text-muted-foreground">·</span>
                    <button type="button" class="text-xs text-muted-foreground underline" @click="collapseAll">Tutup Semua</button>
                    <Button variant="outline" size="sm" @click="router.get(route('master.products.index'))">
                        <ArrowLeft class="w-4 h-4 mr-1" /> Kembali
                    </Button>
                    <Button size="sm" :disabled="saving" @click="saveAll" class="gap-1.5">
                        <RefreshCw v-if="saving" class="w-3.5 h-3.5 animate-spin" />
                        <Save v-else class="w-3.5 h-3.5" />
                        {{ saving ? 'Menyimpan...' : 'Simpan Semua' }}
                    </Button>
                </div>
            </div>

            <!-- Error banner -->
            <div v-if="error" class="p-3 bg-red-50 border border-red-200 text-red-700 rounded-lg text-sm">{{ error }}</div>

            <!-- Product cards -->
            <Card v-for="row in rows" :key="row.id" class="border shadow-sm overflow-hidden">
                <!-- Card header / accordion toggle -->
                <CardHeader
                    class="flex flex-row items-center justify-between py-3 px-5 cursor-pointer hover:bg-muted/30 transition-colors border-b"
                    @click="toggle(row.id)"
                >
                    <div class="flex items-center gap-3 min-w-0">
                        <div :class="['w-2 h-2 rounded-full shrink-0', row.is_active ? 'bg-green-500' : 'bg-gray-300']" />
                        <div class="min-w-0">
                            <p class="font-semibold text-sm truncate">{{ row.name }}</p>
                            <p class="text-[11px] text-muted-foreground font-mono">
                                {{ row.online_code ?? '—' }}
                                <span v-if="row.product_code" class="ml-2 text-muted-foreground/60">· {{ row.product_code }}</span>
                            </p>
                        </div>
                    </div>
                    <ChevronDown v-if="!expanded.has(row.id)" class="w-4 h-4 text-muted-foreground shrink-0" />
                    <ChevronUp   v-else                        class="w-4 h-4 text-muted-foreground shrink-0" />
                </CardHeader>

                <CardContent v-if="expanded.has(row.id)" class="p-5 space-y-5">

                    <!-- Row 1: Name + Status -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="md:col-span-2 space-y-1.5">
                            <Label class="text-xs font-semibold">Nama Produk <span class="text-red-500">*</span></Label>
                            <Input v-model="row.name" placeholder="Nama produk..." />
                        </div>
                        <div class="space-y-1.5">
                            <Label class="text-xs font-semibold">Status</Label>
                            <div class="flex items-center gap-2 h-9">
                                <button
                                    type="button"
                                    @click="row.is_active = !row.is_active"
                                    :class="['relative inline-flex h-5 w-9 items-center rounded-full transition-colors', row.is_active ? 'bg-primary' : 'bg-slate-200']"
                                >
                                    <span :class="['absolute h-4 w-4 rounded-full bg-white shadow-sm transition-transform', row.is_active ? 'translate-x-4' : 'translate-x-0.5']" />
                                </button>
                                <span class="text-sm">{{ row.is_active ? 'Aktif' : 'Nonaktif' }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Row 2: Category + Brand + Warranty -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="space-y-1.5">
                            <Label class="text-xs font-semibold">Kategori <span class="text-red-500">*</span></Label>
                            <ComboBox v-model="row.category_id" :options="categoryOptions" placeholder="Pilih kategori..." />
                        </div>
                        <div class="space-y-1.5">
                            <Label class="text-xs font-semibold">Brand</Label>
                            <ComboBox v-model="row.brand_id" :options="brandOptions" placeholder="Pilih brand..." />
                        </div>
                        <div class="space-y-1.5">
                            <Label class="text-xs font-semibold">Garansi</Label>
                            <Input v-model="row.warranty" placeholder="Contoh: 12 Bulan Resmi" />
                        </div>
                    </div>

                    <!-- Tags -->
                    <div class="space-y-1.5">
                        <Label class="text-xs font-semibold">Tags</Label>
                        <TagInput v-model="row.tags" :suggestions="existingTags" placeholder="gaming, amd, budget..." />
                    </div>

                    <!-- Short description -->
                    <div class="space-y-1.5">
                        <Label class="text-xs font-semibold">Deskripsi Singkat</Label>
                        <Textarea v-model="row.short_description" rows="2" placeholder="Ringkasan 1–2 kalimat..." class="resize-none" />
                    </div>

                    <!-- Description -->
                    <div class="space-y-1.5">
                        <Label class="text-xs font-semibold">Deskripsi Lengkap</Label>
                        <Textarea v-model="row.description" rows="5" placeholder="Deskripsi lengkap produk..." class="resize-y font-mono text-xs" />
                        <p class="text-[11px] text-muted-foreground">HTML diperbolehkan. Untuk edit visual gunakan halaman Edit Produk individual.</p>
                    </div>

                    <!-- Images -->
                    <div class="space-y-2">
                        <Label class="text-xs font-semibold flex items-center gap-1.5">
                            <ImageIcon class="w-3.5 h-3.5" /> Gambar
                            <span class="text-muted-foreground font-normal">(hapus/tambah langsung tersimpan)</span>
                        </Label>
                        <div class="flex flex-wrap gap-3">
                            <!-- Existing images -->
                            <div
                                v-for="img in row.images"
                                :key="img.id"
                                class="relative w-20 h-20 rounded-lg overflow-hidden border bg-muted/20 group"
                            >
                                <img
                                    v-if="img.url"
                                    :src="img.url"
                                    class="w-full h-full object-cover"
                                    :alt="img.image_path"
                                />
                                <div v-else class="w-full h-full flex items-center justify-center">
                                    <ImageIcon class="w-6 h-6 text-muted-foreground/40" />
                                </div>
                                <button
                                    type="button"
                                    @click="deleteImage(row.id, img.id)"
                                    class="absolute top-1 right-1 bg-red-500 text-white rounded-full p-0.5 opacity-0 group-hover:opacity-100 transition-opacity shadow"
                                >
                                    <X class="w-3 h-3" />
                                </button>
                            </div>

                            <!-- Upload button -->
                            <label class="w-20 h-20 flex flex-col items-center justify-center border-2 border-dashed border-muted-foreground/25 rounded-lg cursor-pointer hover:bg-muted/30 hover:border-primary/40 transition-all">
                                <RefreshCw v-if="imageUploading[row.id]" class="w-5 h-5 text-muted-foreground animate-spin" />
                                <Upload v-else class="w-5 h-5 text-muted-foreground" />
                                <span class="text-[9px] mt-1 font-semibold text-muted-foreground uppercase">Tambah</span>
                                <input type="file" class="hidden" accept="image/jpeg,image/png,image/gif,image/webp" @change="uploadImage(row.id, $event)" />
                            </label>
                        </div>
                    </div>

                </CardContent>
            </Card>

        </div>
    </AppLayout>
</template>
