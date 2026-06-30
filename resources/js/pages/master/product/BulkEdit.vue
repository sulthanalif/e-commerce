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
import { ArrowLeft, Save, ChevronDown, ChevronUp, X, Upload, RefreshCw, Image as ImageIcon, Plus, Trash } from 'lucide-vue-next';
import { route } from 'ziggy-js';
import ComboBox from '@/components/ui/combo-box/ComboBox.vue';
import TagInput from '@/components/forms/TagInput.vue';
import TiptapEditor from '@/components/ui/tiptap/TiptapEditor.vue';

interface ProductImage { id: string; image_path: string; url: string | null; order: number }
interface SpecRow { label: string; value: string }
interface SpecSection { section: string; rows: SpecRow[] }
interface GameEntry { game: string; image: string; fps: { '1080p'?: number | null; '1440p'?: number | null; '4k'?: number | null } }
interface AppEntry { app: string; image: string; level: string }
interface PerformanceData { gaming: GameEntry[]; office: AppEntry[]; editing: AppEntry[] }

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
    specifications: SpecSection[]
    performance_data: PerformanceData
    attributes: { name: string; values: string[] }[]
}

const props = defineProps<{
    products: BulkProduct[]
    categories: { id: string; name: string }[]
    brands: { id: string; name: string }[]
    existingTags: string[]
}>();

const deepClone = <T>(v: T): T => JSON.parse(JSON.stringify(v));

const rows = ref<BulkProduct[]>(props.products.map(p => ({
    ...p,
    images:           [...p.images],
    tags:             [...(p.tags ?? [])],
    specifications:   deepClone(p.specifications ?? []),
    performance_data: deepClone(p.performance_data ?? { gaming: [], office: [], editing: [] }),
    attributes:       deepClone(p.attributes ?? []),
})));

// ── Accordion ─────────────────────────────────────────────
const expanded = ref<Set<string>>(new Set(props.products.map(p => p.id)));
const toggle      = (id: string) => expanded.value.has(id) ? expanded.value.delete(id) : expanded.value.add(id);
const expandAll   = () => rows.value.forEach(p => expanded.value.add(p.id));
const collapseAll = () => expanded.value.clear();

// ── Category / Brand options ───────────────────────────────
const categoryOptions = computed(() => props.categories.map(c => ({ value: c.id, label: c.name })));
const brandOptions    = computed(() => props.brands.map(b => ({ value: b.id, label: b.name })));

// ── Save all ──────────────────────────────────────────────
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
                specifications:    p.specifications,
                performance_data:  p.performance_data,
                attribute_names:   p.attributes.map(a => a.name).filter(Boolean),
            })),
        });
        router.visit(route('master.products.index'), { replace: true });
    } catch (e: any) {
        error.value = e?.response?.data?.message ?? (
            e?.response?.data?.errors
                ? Object.values(e.response.data.errors as Record<string, string[]>).flat().join(', ')
                : 'Gagal menyimpan perubahan.'
        );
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

// ── Specifications helpers ─────────────────────────────────
const addSpecSection  = (row: BulkProduct) => row.specifications.push({ section: '', rows: [{ label: '', value: '' }] });
const removeSpecSection = (row: BulkProduct, si: number) => row.specifications.splice(si, 1);
const addSpecRow      = (row: BulkProduct, si: number) => row.specifications[si].rows.push({ label: '', value: '' });
const removeSpecRow   = (row: BulkProduct, si: number, ri: number) => row.specifications[si].rows.splice(ri, 1);

// ── Performance helpers ────────────────────────────────────
const PERF_LEVELS = ['Sangat Lancar', 'Lancar', 'Cukup', 'Berat'];
const perfTab = ref<Record<string, 'gaming' | 'office' | 'editing'>>({});
const getPerfTab = (id: string) => perfTab.value[id] ?? 'gaming';
const setPerfTab = (id: string, tab: 'gaming' | 'office' | 'editing') => { perfTab.value[id] = tab; };

const addGameEntry    = (row: BulkProduct) => row.performance_data.gaming.push({ game: '', image: '', fps: { '1080p': null, '1440p': null, '4k': null } });
const removeGameEntry = (row: BulkProduct, i: number) => row.performance_data.gaming.splice(i, 1);
const addOfficeEntry    = (row: BulkProduct) => row.performance_data.office.push({ app: '', image: '', level: 'Lancar' });
const removeOfficeEntry = (row: BulkProduct, i: number) => row.performance_data.office.splice(i, 1);
const addEditingEntry    = (row: BulkProduct) => row.performance_data.editing.push({ app: '', image: '', level: 'Lancar' });
const removeEditingEntry = (row: BulkProduct, i: number) => row.performance_data.editing.splice(i, 1);

// ── Attribute helpers ──────────────────────────────────────
const addAttribute    = (row: BulkProduct) => row.attributes.push({ name: '', values: [] });
const removeAttribute = (row: BulkProduct, i: number) => row.attributes.splice(i, 1);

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
                <!-- Accordion toggle -->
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

                <CardContent v-if="expanded.has(row.id)" class="p-5 space-y-6">

                    <!-- ── Info Dasar ── -->
                    <div class="space-y-4">
                        <p class="text-[10px] font-black uppercase tracking-widest text-muted-foreground border-b pb-1">Info Dasar</p>

                        <!-- Name + Status -->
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

                        <!-- Category + Brand + Warranty -->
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
                            <TiptapEditor v-model="row.description" placeholder="Deskripsi lengkap produk..." />
                        </div>
                    </div>

                    <!-- ── Gambar ── -->
                    <div class="space-y-2">
                        <p class="text-[10px] font-black uppercase tracking-widest text-muted-foreground border-b pb-1">Gambar</p>
                        <p class="text-[11px] text-muted-foreground">Hapus / tambah gambar langsung tersimpan.</p>
                        <div class="flex flex-wrap gap-3">
                            <div
                                v-for="img in row.images"
                                :key="img.id"
                                class="relative w-20 h-20 rounded-lg overflow-hidden border bg-muted/20 group"
                            >
                                <img v-if="img.url" :src="img.url" class="w-full h-full object-cover" :alt="img.image_path" />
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
                            <label class="w-20 h-20 flex flex-col items-center justify-center border-2 border-dashed border-muted-foreground/25 rounded-lg cursor-pointer hover:bg-muted/30 hover:border-primary/40 transition-all">
                                <RefreshCw v-if="imageUploading[row.id]" class="w-5 h-5 text-muted-foreground animate-spin" />
                                <Upload v-else class="w-5 h-5 text-muted-foreground" />
                                <span class="text-[9px] mt-1 font-semibold text-muted-foreground uppercase">Tambah</span>
                                <input type="file" class="hidden" accept="image/jpeg,image/png,image/gif,image/webp" @change="uploadImage(row.id, $event)" />
                            </label>
                        </div>
                    </div>

                    <!-- ── Varian / Atribut ── -->
                    <div class="space-y-3">
                        <div class="flex items-center justify-between border-b pb-1">
                            <p class="text-[10px] font-black uppercase tracking-widest text-muted-foreground">Varian / Atribut</p>
                            <Button type="button" variant="outline" size="sm" class="h-7 text-xs" @click="addAttribute(row)">
                                <Plus class="w-3 h-3 mr-1" /> Tambah Atribut
                            </Button>
                        </div>

                        <div v-if="row.attributes.length === 0" class="py-4 text-center text-muted-foreground text-xs border-2 border-dashed rounded-xl">
                            Tidak ada atribut varian.
                        </div>

                        <div v-for="(attr, ai) in row.attributes" :key="ai" class="rounded-xl border bg-muted/10 p-3 space-y-2">
                            <div class="flex items-center gap-2">
                                <div class="flex-1 space-y-1">
                                    <Label class="text-[10px] uppercase font-black text-muted-foreground tracking-widest">Nama Atribut</Label>
                                    <Input v-model="attr.name" placeholder="Contoh: Warna" class="bg-white h-8 text-sm" />
                                </div>
                                <Button type="button" variant="ghost" size="icon" class="h-8 w-8 text-destructive mt-5 shrink-0" @click="removeAttribute(row, ai)">
                                    <Trash class="w-3.5 h-3.5" />
                                </Button>
                            </div>
                            <div class="space-y-1">
                                <Label class="text-[10px] uppercase font-black text-muted-foreground tracking-widest">Nilai (pisahkan koma)</Label>
                                <Textarea
                                    placeholder="Merah, Hitam, Putih"
                                    class="min-h-[60px] resize-none bg-white text-sm"
                                    :model-value="attr.values.join(', ')"
                                    @input="(e: any) => attr.values = e.target.value.split(',').filter((v: string) => v.trim() !== '').map((v: string) => v.trim())"
                                />
                            </div>
                            <!-- Existing values badge display -->
                            <div v-if="attr.values.length" class="flex flex-wrap gap-1">
                                <span v-for="v in attr.values" :key="v" class="text-[10px] bg-primary/10 text-primary rounded px-2 py-0.5 font-medium">{{ v }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- ── Spesifikasi Teknis ── -->
                    <div class="space-y-3">
                        <div class="flex items-center justify-between border-b pb-1">
                            <p class="text-[10px] font-black uppercase tracking-widest text-muted-foreground">Spesifikasi Teknis</p>
                            <Button type="button" variant="outline" size="sm" class="h-7 text-xs" @click="addSpecSection(row)">
                                <Plus class="w-3 h-3 mr-1" /> Tambah Section
                            </Button>
                        </div>

                        <div v-if="row.specifications.length === 0" class="py-4 text-center text-muted-foreground text-xs border-2 border-dashed rounded-xl">
                            Belum ada spesifikasi. Klik <span class="font-semibold text-primary">+ Tambah Section</span> untuk memulai.
                        </div>

                        <div v-for="(section, si) in row.specifications" :key="si" class="rounded-xl border bg-muted/10 p-3 space-y-2">
                            <div class="flex items-center gap-2">
                                <Input v-model="section.section" placeholder="Nama section (contoh: 💾 Memory)" class="bg-white flex-1 text-sm font-semibold" />
                                <Button type="button" variant="ghost" size="icon" class="h-8 w-8 text-destructive shrink-0" @click="removeSpecSection(row, si)">
                                    <Trash class="w-3.5 h-3.5" />
                                </Button>
                            </div>
                            <div class="space-y-1.5">
                                <div v-for="(srow, ri) in section.rows" :key="ri" class="flex items-center gap-2">
                                    <Input v-model="srow.label" placeholder="Label (contoh: VRAM)" class="bg-white flex-1 h-8 text-sm" />
                                    <Input v-model="srow.value" placeholder="Nilai (contoh: 24GB)" class="bg-white flex-1 h-8 text-sm" />
                                    <Button type="button" variant="ghost" size="icon" class="h-8 w-8 text-muted-foreground shrink-0"
                                        :disabled="section.rows.length <= 1"
                                        @click="removeSpecRow(row, si, ri)">
                                        <X class="w-3 h-3" />
                                    </Button>
                                </div>
                            </div>
                            <Button type="button" variant="ghost" size="sm" class="text-primary text-xs h-7" @click="addSpecRow(row, si)">
                                <Plus class="w-3 h-3 mr-1" /> Tambah Baris
                            </Button>
                        </div>
                    </div>

                    <!-- ── Performance Data ── -->
                    <div class="space-y-3">
                        <p class="text-[10px] font-black uppercase tracking-widest text-muted-foreground border-b pb-1">Performance Data</p>

                        <!-- Tab switcher -->
                        <div class="flex gap-1 border rounded-lg p-1 bg-muted/30 w-fit">
                            <button
                                v-for="tab in [{ key: 'gaming', label: '🎮 Gaming' }, { key: 'office', label: '💼 Office' }, { key: 'editing', label: '🎬 Editing' }]"
                                :key="tab.key"
                                type="button"
                                @click="setPerfTab(row.id, tab.key as any)"
                                :class="['px-3 py-1 rounded-md text-xs font-medium transition-colors', getPerfTab(row.id) === tab.key ? 'bg-white shadow-sm text-foreground' : 'text-muted-foreground hover:text-foreground']"
                            >
                                {{ tab.label }}
                            </button>
                        </div>

                        <!-- Gaming tab -->
                        <div v-if="getPerfTab(row.id) === 'gaming'" class="space-y-2">
                            <div v-if="row.performance_data.gaming.length === 0" class="py-4 text-center text-muted-foreground text-xs border-2 border-dashed rounded-xl">
                                Belum ada data gaming.
                            </div>
                            <div v-for="(entry, i) in row.performance_data.gaming" :key="i" class="rounded-xl border bg-muted/10 p-3 space-y-2">
                                <div class="flex items-end gap-2">
                                    <div class="flex-1 space-y-1">
                                        <Label class="text-[10px] text-muted-foreground">Nama Game</Label>
                                        <Input v-model="entry.game" placeholder="Contoh: GTA V" class="bg-white h-8 text-sm" />
                                    </div>
                                    <div class="flex-1 space-y-1">
                                        <Label class="text-[10px] text-muted-foreground">URL Gambar Cover</Label>
                                        <Input v-model="entry.image" placeholder="https://..." class="bg-white h-8 text-sm" />
                                    </div>
                                    <Button type="button" variant="ghost" size="icon" class="h-8 w-8 text-destructive shrink-0" @click="removeGameEntry(row, i)">
                                        <Trash class="w-3.5 h-3.5" />
                                    </Button>
                                </div>
                                <div class="grid grid-cols-3 gap-2">
                                    <div class="space-y-1">
                                        <Label class="text-[10px] text-muted-foreground">FPS 1080p</Label>
                                        <Input type="number" v-model.number="entry.fps['1080p']" placeholder="153" class="bg-white h-8 text-sm" />
                                    </div>
                                    <div class="space-y-1">
                                        <Label class="text-[10px] text-muted-foreground">FPS 1440p</Label>
                                        <Input type="number" v-model.number="entry.fps['1440p']" placeholder="97" class="bg-white h-8 text-sm" />
                                    </div>
                                    <div class="space-y-1">
                                        <Label class="text-[10px] text-muted-foreground">FPS 4K</Label>
                                        <Input type="number" v-model.number="entry.fps['4k']" placeholder="45" class="bg-white h-8 text-sm" />
                                    </div>
                                </div>
                            </div>
                            <Button type="button" variant="outline" size="sm" class="text-xs h-7" @click="addGameEntry(row)">
                                <Plus class="w-3 h-3 mr-1" /> Tambah Game
                            </Button>
                        </div>

                        <!-- Office tab -->
                        <div v-if="getPerfTab(row.id) === 'office'" class="space-y-2">
                            <div v-if="row.performance_data.office.length === 0" class="py-4 text-center text-muted-foreground text-xs border-2 border-dashed rounded-xl">
                                Belum ada data office.
                            </div>
                            <div v-for="(entry, i) in row.performance_data.office" :key="i" class="rounded-xl border bg-muted/10 p-3">
                                <div class="flex items-end gap-2">
                                    <div class="flex-1 space-y-1">
                                        <Label class="text-[10px] text-muted-foreground">Nama Aplikasi</Label>
                                        <Input v-model="entry.app" placeholder="Contoh: Microsoft Word" class="bg-white h-8 text-sm" />
                                    </div>
                                    <div class="flex-1 space-y-1">
                                        <Label class="text-[10px] text-muted-foreground">URL Gambar Logo</Label>
                                        <Input v-model="entry.image" placeholder="https://..." class="bg-white h-8 text-sm" />
                                    </div>
                                    <div class="w-36 space-y-1">
                                        <Label class="text-[10px] text-muted-foreground">Level Performa</Label>
                                        <select v-model="entry.level" class="w-full h-8 rounded-md border bg-white px-2 text-sm">
                                            <option v-for="lvl in PERF_LEVELS" :key="lvl" :value="lvl">{{ lvl }}</option>
                                        </select>
                                    </div>
                                    <Button type="button" variant="ghost" size="icon" class="h-8 w-8 text-destructive shrink-0" @click="removeOfficeEntry(row, i)">
                                        <Trash class="w-3.5 h-3.5" />
                                    </Button>
                                </div>
                            </div>
                            <Button type="button" variant="outline" size="sm" class="text-xs h-7" @click="addOfficeEntry(row)">
                                <Plus class="w-3 h-3 mr-1" /> Tambah Aplikasi
                            </Button>
                        </div>

                        <!-- Editing tab -->
                        <div v-if="getPerfTab(row.id) === 'editing'" class="space-y-2">
                            <div v-if="row.performance_data.editing.length === 0" class="py-4 text-center text-muted-foreground text-xs border-2 border-dashed rounded-xl">
                                Belum ada data editing.
                            </div>
                            <div v-for="(entry, i) in row.performance_data.editing" :key="i" class="rounded-xl border bg-muted/10 p-3">
                                <div class="flex items-end gap-2">
                                    <div class="flex-1 space-y-1">
                                        <Label class="text-[10px] text-muted-foreground">Nama Aplikasi</Label>
                                        <Input v-model="entry.app" placeholder="Contoh: Adobe Premiere" class="bg-white h-8 text-sm" />
                                    </div>
                                    <div class="flex-1 space-y-1">
                                        <Label class="text-[10px] text-muted-foreground">URL Gambar Logo</Label>
                                        <Input v-model="entry.image" placeholder="https://..." class="bg-white h-8 text-sm" />
                                    </div>
                                    <div class="w-36 space-y-1">
                                        <Label class="text-[10px] text-muted-foreground">Level Performa</Label>
                                        <select v-model="entry.level" class="w-full h-8 rounded-md border bg-white px-2 text-sm">
                                            <option v-for="lvl in PERF_LEVELS" :key="lvl" :value="lvl">{{ lvl }}</option>
                                        </select>
                                    </div>
                                    <Button type="button" variant="ghost" size="icon" class="h-8 w-8 text-destructive shrink-0" @click="removeEditingEntry(row, i)">
                                        <Trash class="w-3.5 h-3.5" />
                                    </Button>
                                </div>
                            </div>
                            <Button type="button" variant="outline" size="sm" class="text-xs h-7" @click="addEditingEntry(row)">
                                <Plus class="w-3 h-3 mr-1" /> Tambah Aplikasi
                            </Button>
                        </div>
                    </div>

                </CardContent>
            </Card>

        </div>
    </AppLayout>
</template>
