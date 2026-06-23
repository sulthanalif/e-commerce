<script setup lang="ts">
import { computed, ref } from 'vue'
import { Head, useForm } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Button } from '@/components/ui/button'
import { Separator } from '@/components/ui/separator'
import { Badge } from '@/components/ui/badge'
import {
    Save, Settings, Eye, EyeOff, Layers, Globe, Layout,
    ChevronRight, ChevronDown, Wand2, SlidersHorizontal, Check,
} from 'lucide-vue-next'
import { toast } from 'vue-sonner'

interface ChildCategory { id: string; name: string; icon: string }
interface ParentCategory { id: string; name: string; icon: string; children: ChildCategory[] }
interface Brand { id: string; name: string; slug: string; logo?: string }
interface SearchingCategoryData {
    id: string; subtitle: string; title: string; button_text: string
    button_link: string; is_active: boolean; max_display: number
    category_ids: string[] | null; child_category_ids: string[] | null
    brand_ids: string[] | null
}

const props = defineProps<{
    searchingCategory: SearchingCategoryData
    parentCategories: ParentCategory[]
    brands: Brand[]
}>()

const form = useForm({
    _method:            'PUT',
    subtitle:           props.searchingCategory?.subtitle            ?? 'Jelajahi Produk',
    title:              props.searchingCategory?.title               ?? 'Kategori Utama',
    button_text:        props.searchingCategory?.button_text         ?? 'Semua Produk',
    button_link:        props.searchingCategory?.button_link         ?? '/shop',
    is_active:          props.searchingCategory?.is_active           ?? true,
    max_display:        props.searchingCategory?.max_display         ?? 16,
    category_ids:       props.searchingCategory?.category_ids       ?? null,
    child_category_ids: props.searchingCategory?.child_category_ids ?? null,
    brand_ids:          props.searchingCategory?.brand_ids          ?? null,
})

// ─── Mode ─────────────────────────────────────────────────────────
const isManual = computed(() => Array.isArray(form.category_ids))

const setAutomatic = () => {
    form.category_ids       = null
    form.child_category_ids = null
}
const setManual = () => {
    form.category_ids       = props.parentCategories.map(p => p.id)
    form.child_category_ids = null
}

const isBrandManual = computed(() => Array.isArray(form.brand_ids))
const setBrandAutomatic = () => {
    form.brand_ids = null
}
const setBrandManual = () => {
    form.brand_ids = props.brands.map(b => b.id)
}

// ─── Expand ───────────────────────────────────────────────────────
const expanded = ref<Record<string, boolean>>({})
const toggleExpand = (id: string) => {
    expanded.value = { ...expanded.value, [id]: !expanded.value[id] }
}

// ─── Parent toggle ────────────────────────────────────────────────
const isParentOn = (id: string) => {
    if (!isManual.value) return true
    return (form.category_ids as string[]).includes(id)
}
const toggleParent = (id: string) => {
    const list = [...(form.category_ids as string[])]
    const idx  = list.indexOf(id)
    if (idx === -1) list.push(id)
    else            list.splice(idx, 1)
    form.category_ids = [...list]
}

// ─── Child toggle ─────────────────────────────────────────────────
const allChildIds = computed(() =>
    props.parentCategories.flatMap(p => p.children.map(c => c.id))
)
const isChildOn = (id: string) => {
    if (!Array.isArray(form.child_category_ids)) return true
    return (form.child_category_ids as string[]).includes(id)
}
const toggleChild = (id: string) => {
    const allIds = allChildIds.value

    if (!Array.isArray(form.child_category_ids)) {
        form.child_category_ids = allIds.filter(x => x !== id)
        return
    }

    const list = [...(form.child_category_ids as string[])]
    const idx  = list.indexOf(id)
    if (idx === -1) list.push(id)
    else            list.splice(idx, 1)

    form.child_category_ids = list.length === allIds.length ? null : [...list]
}

const hiddenChildCount = (parent: ParentCategory) => {
    if (!Array.isArray(form.child_category_ids)) return 0
    const active = form.child_category_ids as string[]
    return parent.children.filter(c => !active.includes(c.id)).length
}

// ─── Brand toggle ─────────────────────────────────────────────────
const isBrandOn = (id: string) => {
    if (!isBrandManual.value) return true
    return (form.brand_ids as string[]).includes(id)
}
const toggleBrand = (id: string) => {
    const allIds = props.brands.map(b => b.id)

    if (!Array.isArray(form.brand_ids)) {
        form.brand_ids = allIds.filter(x => x !== id)
        return
    }

    const list = [...(form.brand_ids as string[])]
    const idx  = list.indexOf(id)
    if (idx === -1) list.push(id)
    else            list.splice(idx, 1)

    form.brand_ids = list.length === allIds.length ? null : [...list]
}

// ─── Preview ──────────────────────────────────────────────────────
const previewCategories = computed(() => {
    let parents = props.parentCategories
    if (Array.isArray(form.category_ids)) {
        const pIds = form.category_ids as string[]
        parents = parents.filter(p => pIds.includes(p.id))
    }
    return parents.map(p => ({
        ...p,
        children: Array.isArray(form.child_category_ids)
            ? p.children.filter(c => (form.child_category_ids as string[]).includes(c.id))
            : p.children,
    }))
})

const previewBrands = computed(() => {
    if (!Array.isArray(form.brand_ids)) return props.brands
    return props.brands.filter(b => (form.brand_ids as string[]).includes(b.id))
})

// ─── Icon map ─────────────────────────────────────────────────────
const iconMap: Record<string, string> = {
    Gpu: 'fa-solid fa-microchip', Cpu: 'fa-solid fa-cpu',
    CircuitBoard: 'fa-solid fa-memory', HardDrive: 'fa-solid fa-hard-drive',
    Microchip: 'fa-solid fa-server', Zap: 'fa-solid fa-bolt',
    Box: 'fa-solid fa-box', PcCase: 'fa-solid fa-desktop',
    Monitor: 'fa-solid fa-desktop', BoxSelect: 'fa-solid fa-cube',
    Tv: 'fa-solid fa-tv', Keyboard: 'fa-solid fa-keyboard',
    Wifi: 'fa-solid fa-wifi', Camera: 'fa-solid fa-camera',
    FileCode: 'fa-solid fa-file-code', Database: 'fa-solid fa-database',
    Briefcase: 'fa-solid fa-briefcase',
}
const faIcon = (icon: string) => {
    if (!icon) return 'fa-solid fa-tag'
    if (icon.startsWith('fa-')) return icon
    return iconMap[icon] ?? 'fa-solid fa-tag'
}
const catColors = ['#1d4ed8', '#2563eb']

const submit = () => {
    form.post(route('landingpage.searching-category.update', props.searchingCategory.id), {
        preserveScroll: true,
        onSuccess: () => toast.success('Pengaturan Kategori Utama berhasil diperbarui!'),
    })
}

const breadcrumbs = [{ title: 'Searching Category Settings', href: '#' }]
</script>

<template>
    <Head title="Searching Category Settings" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <form @submit.prevent="submit" class="p-6 space-y-6">

            <!-- Header -->
            <div class="flex justify-between items-center">
                <div>
                    <h2 class="text-3xl font-bold tracking-tight">Pengaturan Kategori</h2>
                    <p class="text-muted-foreground">Atur teks, status, dan kategori yang tampil di halaman depan.</p>
                </div>
                <Button type="submit" :disabled="form.processing" class="px-8 shadow-lg shadow-primary/20">
                    <Save class="w-4 h-4 mr-2" /> Simpan Perubahan
                </Button>
            </div>

            <!-- Row 1: Settings + Teks -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                <Card data-tour="lp-searching-category-form" :class="form.is_active ? 'border-primary/50' : 'border-destructive/50'">
                    <CardHeader>
                        <CardTitle class="flex items-center gap-2 text-base">
                            <Settings class="w-4 h-4 text-primary" /> Konfigurasi Umum
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-5">
                        <div class="flex items-center justify-between p-3 rounded-lg border bg-muted/10">
                            <div>
                                <Label class="text-sm font-medium">Status Section</Label>
                                <p class="text-xs text-muted-foreground">Tampil di landing page?</p>
                            </div>
                            <Button type="button" @click="form.is_active = !form.is_active"
                                :variant="form.is_active ? 'default' : 'destructive'" size="sm" class="gap-2">
                                <component :is="form.is_active ? Eye : EyeOff" class="w-3.5 h-3.5" />
                                {{ form.is_active ? 'Aktif' : 'Non-Aktif' }}
                            </Button>
                        </div>
                        <div class="space-y-2">
                            <Label class="flex items-center gap-2 text-sm">
                                <Layers class="w-3.5 h-3.5 text-primary" /> Maks. Tampilan
                            </Label>
                            <Input type="number" v-model="form.max_display" min="1" max="50" />
                            <p class="text-[10px] text-muted-foreground italic">Rekomendasi: 16.</p>
                        </div>
                    </CardContent>
                </Card>

                <Card data-tour="lp-searching-category-items" class="lg:col-span-2">
                    <CardHeader>
                        <CardTitle class="flex items-center gap-2 text-base">
                            <Layout class="w-4 h-4 text-primary" /> Konten Teks & Navigasi
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-5">
                        <div class="grid grid-cols-2 gap-4">
                            <div class="space-y-2">
                                <Label class="text-sm">Subtitle</Label>
                                <Input v-model="form.subtitle" placeholder="Jelajahi Produk" />
                            </div>
                            <div class="space-y-2">
                                <Label class="text-sm">Title</Label>
                                <Input v-model="form.title" placeholder="Kategori Utama" />
                            </div>
                        </div>
                        <Separator />
                        <div class="grid grid-cols-2 gap-4">
                            <div class="space-y-2">
                                <Label class="flex items-center gap-2 text-sm">
                                    <Globe class="w-3.5 h-3.5 text-primary" /> Label Tombol
                                </Label>
                                <Input v-model="form.button_text" placeholder="Semua Produk" />
                            </div>
                            <div class="space-y-2">
                                <Label class="text-sm">Link Tombol</Label>
                                <Input v-model="form.button_link" placeholder="/shop" />
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <!-- Row 2: Pilih Kategori + Pilih Brand + Preview -->
            <div class="grid grid-cols-1 lg:grid-cols-5 gap-6 items-start">

                <div class="lg:col-span-2 space-y-6">
                    <!-- Pilih Kategori -->
                    <Card data-tour="lp-searching-category-categories">
                        <CardHeader>
                            <CardTitle class="flex items-center gap-2 text-base">
                                <Layers class="w-4 h-4 text-primary" /> Pilih Kategori yang Tampil
                            </CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-4">

                            <!-- Mode selector -->
                            <div class="grid grid-cols-2 gap-2 p-1 bg-muted rounded-xl">
                                <button type="button" @click="setAutomatic"
                                    :class="['flex items-center justify-center gap-2 py-2.5 rounded-lg text-sm font-semibold transition-all',
                                             !isManual ? 'bg-background text-primary shadow-sm' : 'text-muted-foreground hover:text-foreground']">
                                    <Wand2 class="w-4 h-4" /> Otomatis
                                </button>
                                <button type="button" @click="setManual"
                                    :class="['flex items-center justify-center gap-2 py-2.5 rounded-lg text-sm font-semibold transition-all',
                                             isManual ? 'bg-background text-primary shadow-sm' : 'text-muted-foreground hover:text-foreground']">
                                    <SlidersHorizontal class="w-4 h-4" /> Manual
                                </button>
                            </div>

                            <!-- OTOMATIS -->
                            <template v-if="!isManual">
                                <div class="rounded-xl bg-muted/40 border border-dashed p-4 text-center space-y-1.5">
                                    <Wand2 class="w-5 h-5 text-primary mx-auto opacity-60" />
                                    <p class="text-sm font-medium">Semua kategori aktif ditampilkan</p>
                                    <p class="text-xs text-muted-foreground">
                                        Kelola kategori lewat <strong>Master → Kategori</strong>.
                                    </p>
                                </div>
                                <div class="space-y-2">
                                    <div v-for="parent in parentCategories" :key="parent.id"
                                         class="rounded-xl border bg-muted/20 p-3">
                                        <p class="text-sm font-semibold mb-1.5">{{ parent.name }}</p>
                                        <div class="flex flex-wrap gap-1">
                                            <span v-for="child in parent.children" :key="child.id"
                                                  class="text-[10px] bg-primary/10 text-primary px-2 py-0.5 rounded-full font-medium">
                                                {{ child.name }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </template>

                            <!-- MANUAL -->
                            <template v-else>
                                <p class="text-xs text-muted-foreground">
                                    Klik <strong>toggle</strong> untuk sembunyikan grup, klik nama grup untuk atur sub-kategori.
                                </p>
                                <div class="space-y-2">
                                    <div v-for="parent in parentCategories" :key="parent.id"
                                         class="rounded-xl border-2 overflow-hidden transition-colors"
                                         :class="isParentOn(parent.id) ? 'border-primary/40' : 'border-muted'">

                                        <!-- Parent header -->
                                        <div class="flex items-center gap-3 px-3 py-2.5"
                                             :class="isParentOn(parent.id) ? 'bg-primary/5' : 'bg-muted/30'">

                                            <!-- ── Native toggle switch ── -->
                                            <button
                                                type="button"
                                                role="switch"
                                                :aria-checked="isParentOn(parent.id)"
                                                class="relative inline-flex h-5 w-9 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                                                :class="isParentOn(parent.id) ? 'bg-primary' : 'bg-input'"
                                                @click.stop="toggleParent(parent.id)"
                                            >
                                                <span
                                                    class="pointer-events-none block h-4 w-4 rounded-full bg-white shadow-lg ring-0 transition-transform"
                                                    :class="isParentOn(parent.id) ? 'translate-x-4' : 'translate-x-0'"
                                                />
                                            </button>

                                            <!-- Label + expand -->
                                            <div class="flex-1 min-w-0 cursor-pointer select-none"
                                                 @click="toggleExpand(parent.id)">
                                                <p class="text-sm font-semibold truncate"
                                                   :class="isParentOn(parent.id) ? 'text-foreground' : 'text-muted-foreground'">
                                                    {{ parent.name }}
                                                </p>
                                                <p class="text-[11px] text-muted-foreground">
                                                    {{ parent.children.length }} sub-kategori
                                                    <span v-if="hiddenChildCount(parent) > 0" class="text-destructive font-semibold">
                                                        · {{ hiddenChildCount(parent) }} disembunyikan
                                                    </span>
                                                </p>
                                            </div>
                                            <button type="button" class="p-1 rounded hover:bg-muted transition-colors"
                                                    @click="toggleExpand(parent.id)">
                                                <ChevronDown class="w-4 h-4 text-muted-foreground transition-transform"
                                                             :class="expanded[parent.id] ? 'rotate-180' : ''" />
                                            </button>
                                        </div>

                                        <!-- Children expanded -->
                                        <div v-if="expanded[parent.id]" class="border-t divide-y bg-background">
                                            <div v-for="child in parent.children" :key="child.id"
                                                 class="flex items-center gap-3 px-4 py-2.5 hover:bg-muted/30 transition-colors cursor-pointer"
                                                 @click="toggleChild(child.id)">

                                                <!-- ── Native checkbox ── -->
                                                <button
                                                    type="button"
                                                    role="checkbox"
                                                    :aria-checked="isChildOn(child.id)"
                                                    class="shrink-0 h-4 w-4 rounded border-2 flex items-center justify-center transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                                    :class="isChildOn(child.id) ? 'bg-primary border-primary' : 'border-input bg-background'"
                                                    @click.stop="toggleChild(child.id)"
                                                >
                                                    <Check v-if="isChildOn(child.id)" class="w-2.5 h-2.5 text-white" />
                                                </button>

                                                <i :class="[faIcon(child.icon), 'text-xs w-4 text-center shrink-0',
                                                            isChildOn(child.id) ? 'text-primary' : 'text-muted-foreground']"></i>
                                                <span class="text-sm flex-1"
                                                      :class="isChildOn(child.id) ? 'text-foreground' : 'line-through text-muted-foreground'">
                                                    {{ child.name }}
                                                </span>
                                                <Badge :variant="isChildOn(child.id) ? 'default' : 'destructive'"
                                                       class="text-[10px] shrink-0 pointer-events-none">
                                                    {{ isChildOn(child.id) ? 'Tampil' : 'Sembunyikan' }}
                                                </Badge>
                                            </div>
                                        </div>

                                        <!-- Children collapsed chips -->
                                        <div v-else class="px-3 py-2 flex flex-wrap gap-1 cursor-pointer"
                                             @click="toggleExpand(parent.id)">
                                            <span v-for="child in parent.children" :key="child.id"
                                                  class="text-[10px] px-1.5 py-0.5 rounded-full font-medium"
                                                  :class="isChildOn(child.id)
                                                      ? 'bg-primary/10 text-primary'
                                                      : 'bg-destructive/10 text-destructive line-through'">
                                                {{ child.name }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </template>

                        </CardContent>
                    </Card>

                    <!-- Pilih Brand -->
                    <Card data-tour="lp-searching-category-brands">
                        <CardHeader>
                            <CardTitle class="flex items-center gap-2 text-base">
                                <Globe class="w-4 h-4 text-primary" /> Pilih Brand yang Tampil
                            </CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <!-- Mode selector -->
                            <div class="grid grid-cols-2 gap-2 p-1 bg-muted rounded-xl">
                                <button type="button" @click="setBrandAutomatic"
                                    :class="['flex items-center justify-center gap-2 py-2.5 rounded-lg text-sm font-semibold transition-all',
                                             !isBrandManual ? 'bg-background text-primary shadow-sm' : 'text-muted-foreground hover:text-foreground']">
                                    <Wand2 class="w-4 h-4" /> Otomatis
                                </button>
                                <button type="button" @click="setBrandManual"
                                    :class="['flex items-center justify-center gap-2 py-2.5 rounded-lg text-sm font-semibold transition-all',
                                             isBrandManual ? 'bg-background text-primary shadow-sm' : 'text-muted-foreground hover:text-foreground']">
                                    <SlidersHorizontal class="w-4 h-4" /> Manual
                                </button>
                            </div>

                            <!-- OTOMATIS -->
                            <template v-if="!isBrandManual">
                                <div class="rounded-xl bg-muted/40 border border-dashed p-4 text-center space-y-1.5">
                                    <Wand2 class="w-5 h-5 text-primary mx-auto opacity-60" />
                                    <p class="text-sm font-medium">Semua brand aktif ditampilkan</p>
                                    <p class="text-xs text-muted-foreground">
                                        Kelola brand lewat <strong>Master → Brand</strong>.
                                    </p>
                                </div>
                                <div class="flex flex-wrap gap-1">
                                    <span v-for="brand in brands" :key="brand.id"
                                          class="text-[10px] bg-primary/10 text-primary px-2 py-0.5 rounded-full font-medium">
                                        {{ brand.name }}
                                    </span>
                                </div>
                            </template>

                            <!-- MANUAL -->
                            <template v-else>
                                <div class="flex items-center justify-between mb-1">
                                    <p class="text-xs text-muted-foreground">Tandai brand yang ingin Anda tampilkan.</p>
                                    <div class="flex gap-2">
                                        <button type="button" @click="setBrandAutomatic" class="text-[10px] text-primary hover:underline font-semibold">Semua</button>
                                        <button type="button" @click="form.brand_ids = []" class="text-[10px] text-destructive hover:underline font-semibold">Kosongkan</button>
                                    </div>
                                </div>
                                <div class="grid grid-cols-2 gap-2">
                                    <div v-for="brand in brands" :key="brand.id"
                                         class="flex items-center gap-3 px-3 py-2 rounded-xl border-2 transition-colors cursor-pointer"
                                         :class="isBrandOn(brand.id) ? 'border-primary/40 bg-primary/5' : 'border-muted bg-background'"
                                         @click="toggleBrand(brand.id)">

                                        <!-- Switch style toggle -->
                                        <button
                                            type="button"
                                            role="switch"
                                            :aria-checked="isBrandOn(brand.id)"
                                            class="relative inline-flex h-4 w-7 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                                            :class="isBrandOn(brand.id) ? 'bg-primary' : 'bg-input'"
                                            @click.stop="toggleBrand(brand.id)"
                                        >
                                            <span
                                                class="pointer-events-none block h-3 w-3 rounded-full bg-white shadow-lg ring-0 transition-transform"
                                                :class="isBrandOn(brand.id) ? 'translate-x-3' : 'translate-x-0'"
                                            />
                                        </button>

                                        <span class="text-xs font-semibold truncate" :class="isBrandOn(brand.id) ? 'text-foreground' : 'text-muted-foreground'">
                                            {{ brand.name }}
                                        </span>
                                    </div>
                                </div>
                            </template>
                        </CardContent>
                    </Card>
                </div>

                <!-- Preview -->
                <div class="lg:col-span-3 rounded-2xl overflow-hidden border border-slate-200 shadow-sm sticky top-6">
                    <div class="bg-slate-100 px-4 py-2.5 flex items-center gap-2 border-b border-slate-200">
                        <div class="flex gap-1.5">
                            <span class="w-3 h-3 rounded-full bg-red-400"></span>
                            <span class="w-3 h-3 rounded-full bg-yellow-400"></span>
                            <span class="w-3 h-3 rounded-full bg-green-400"></span>
                        </div>
                        <span class="text-xs font-mono text-slate-400 mx-auto">preview — tampilan di halaman publik</span>
                    </div>
                    <div class="pointer-events-none select-none" style="background:#f4f6fa;padding:1.5rem 1.25rem;min-height:300px;">
                        <div style="display:flex;justify-content:space-between;align-items:flex-end;margin-bottom:1rem;">
                            <div>
                                <div style="display:inline-flex;align-items:center;border:1px solid #dbeafe;background:#eff6ff;border-radius:999px;padding:.15rem .65rem;font-size:.55rem;font-weight:700;color:#1d4ed8;letter-spacing:.1em;text-transform:uppercase;margin-bottom:.3rem;">
                                    {{ form.subtitle || 'Jelajahi Produk' }}
                                </div>
                                <div style="font-size:1rem;font-weight:900;color:#111827;">{{ form.title || 'Kategori Utama' }}</div>
                            </div>
                            <span style="font-size:.6rem;font-weight:600;color:#2563eb;display:flex;align-items:center;gap:.2rem;white-space:nowrap;">
                                {{ form.button_text || 'Semua Produk' }}
                                <ChevronRight style="width:.7rem;height:.7rem;" />
                            </span>
                        </div>
                        <template v-if="previewCategories.length > 0 || previewBrands.length > 0">
                            <!-- Category Preview -->
                            <template v-for="(group, gi) in previewCategories" :key="group.id">
                                <div :style="gi > 0 ? 'margin-top:.85rem;' : ''"
                                     style="display:flex;align-items:center;gap:.4rem;margin-bottom:.4rem;">
                                    <span style="width:6px;height:6px;border-radius:50%;flex-shrink:0;"
                                          :style="{ background: catColors[gi] ?? catColors[0] }"></span>
                                    <span style="font-size:.52rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:#6b7280;">{{ group.name }}</span>
                                </div>
                                <div style="display:grid;grid-template-columns:repeat(8,1fr);gap:.3rem;">
                                    <div v-for="child in group.children" :key="child.id"
                                         style="background:#fff;border:1px solid #e5e7eb;border-radius:.45rem;padding:.45rem .2rem;display:flex;flex-direction:column;align-items:center;gap:.2rem;">
                                        <div style="width:26px;height:26px;border-radius:.3rem;display:flex;align-items:center;justify-content:center;background:#eff6ff;">
                                            <i :class="faIcon(child.icon)" style="font-size:.65rem;"
                                               :style="{ color: catColors[gi] ?? catColors[0] }"></i>
                                        </div>
                                        <span style="font-size:.46rem;font-weight:700;color:#374151;text-align:center;line-height:1.2;word-break:break-word;">{{ child.name }}</span>
                                    </div>
                                </div>
                            </template>

                            <!-- Brand Preview -->
                            <template v-if="previewBrands.length > 0">
                                <div style="display:flex;align-items:center;gap:.4rem;margin-top:.85rem;margin-bottom:.4rem;">
                                    <span style="width:6px;height:6px;border-radius:50%;flex-shrink:0;background:#1d4ed8;"></span>
                                    <span style="font-size:.52rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:#6b7280;">Brand</span>
                                </div>
                                <div style="display:grid;grid-template-columns:repeat(8,1fr);gap:.3rem;">
                                    <div v-for="brand in previewBrands" :key="brand.id"
                                         style="background:#fff;border:1px solid #e5e7eb;border-radius:.45rem;padding:.45rem .2rem;display:flex;flex-direction:column;align-items:center;gap:.2rem;">
                                        <div style="width:26px;height:26px;border-radius:.3rem;display:flex;align-items:center;justify-content:center;background:#eff6ff;">
                                            <img v-if="brand.logo" :src="`/storage/${brand.logo}`" :alt="brand.name" style="max-width:80%;max-height:80%;object-fit:contain;" />
                                            <i v-else class="fa-solid fa-tag" style="font-size:.65rem;color:#1d4ed8;"></i>
                                        </div>
                                        <span style="font-size:.46rem;font-weight:700;color:#374151;text-align:center;line-height:1.2;word-break:break-word;">{{ brand.name }}</span>
                                    </div>
                                </div>
                            </template>
                        </template>
                        <div v-else style="display:flex;align-items:center;justify-content:center;height:160px;color:#94a3b8;font-size:.7rem;">
                            Tidak ada kategori atau brand yang dipilih.
                        </div>
                    </div>
                </div>

            </div>
        </form>
    </AppLayout>
</template>
