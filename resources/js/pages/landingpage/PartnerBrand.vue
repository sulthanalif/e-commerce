<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { Head, useForm } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Label } from '@/components/ui/label'
import { Input } from '@/components/ui/input'
import { Button } from '@/components/ui/button'
import { Badge } from '@/components/ui/badge'
import { Separator } from '@/components/ui/separator'
import { DatePicker } from '@/components/ui/date-picker'
import { Save, Store, Calendar, Eye, EyeOff, CheckSquare, Square, ChevronDown, Image, Megaphone, ExternalLink } from 'lucide-vue-next'
import { toast } from 'vue-sonner'

interface Brand   { id: string; name: string; slug: string }
interface Product { id: string; name: string; brand_id: string; brand: string; image: string; min_price: number }

interface PartnerBrandData {
    id?: string
    brand_id: string | null
    product_ids: string[]
    start_date: string | null
    end_date: string | null
    is_active: boolean
    banner_badge?: string | null
    banner_title?: string | null
    banner_subtitle?: string | null
    banner_cta_text?: string | null
    banner_cta_link?: string | null
    banner_image?: string | null
    banner_bg_from?: string | null
    banner_bg_to?: string | null
}

const props = defineProps<{
    partnerBrand?: PartnerBrandData | null
    brands: Brand[]
    products: Product[]
}>()

const form = useForm({
    _method:          'PUT',
    brand_id:         props.partnerBrand?.brand_id    ?? null as string | null,
    product_ids:      props.partnerBrand?.product_ids ?? [] as string[],
    start_date:       props.partnerBrand?.start_date  ?? '',
    end_date:         props.partnerBrand?.end_date    ?? '',
    is_active:        props.partnerBrand?.is_active   ?? true,
    banner_badge:     props.partnerBrand?.banner_badge    ?? '',
    banner_title:     props.partnerBrand?.banner_title    ?? '',
    banner_subtitle:  props.partnerBrand?.banner_subtitle ?? '',
    banner_cta_text:  props.partnerBrand?.banner_cta_text ?? '',
    banner_cta_link:  props.partnerBrand?.banner_cta_link ?? '',
    banner_image:     null as File | null,
    banner_bg_from:   props.partnerBrand?.banner_bg_from ?? '#0a0a14',
    banner_bg_to:     props.partnerBrand?.banner_bg_to   ?? '#0d1b3e',
})

const bannerPreview = ref<string | null>(props.partnerBrand?.banner_image ?? null)

const handleBannerImage = (e: Event) => {
    const file = (e.target as HTMLInputElement).files?.[0]
    if (file) {
        form.banner_image = file
        bannerPreview.value = URL.createObjectURL(file)
    }
}
const removeBannerImage = () => {
    form.banner_image = null
    bannerPreview.value = null
}

// ── Produk yang tersedia berdasarkan brand yang dipilih ──────────
const brandProducts = computed(() =>
    form.brand_id
        ? props.products.filter(p => p.brand_id === form.brand_id)
        : []
)

watch(() => form.brand_id, () => {
    const validIds = new Set(brandProducts.value.map(p => p.id))
    form.product_ids = form.product_ids.filter(id => validIds.has(id))
})

// ── Helpers ──────────────────────────────────────────────────────
const isSelected    = (id: string) => form.product_ids.includes(id)
const toggleProduct = (id: string) => {
    if (form.product_ids.includes(id)) form.product_ids = form.product_ids.filter(x => x !== id)
    else form.product_ids = [...form.product_ids, id]
}
const selectAllProducts = () => { form.product_ids = brandProducts.value.map(p => p.id) }
const clearProducts     = () => { form.product_ids = [] }
const fmt = (n: number) => 'Rp ' + Math.round(n).toLocaleString('id-ID')

const bannerGradient = computed(() =>
    `linear-gradient(135deg, ${form.banner_bg_from} 0%, ${form.banner_bg_to} 100%)`
)

const selectedBrandName = computed(() =>
    form.brand_id ? (props.brands.find(b => b.id === form.brand_id)?.name ?? '') : ''
)
const selectedBrandSlug = computed(() =>
    form.brand_id ? (props.brands.find(b => b.id === form.brand_id)?.slug ?? '') : ''
)

// ── Status preview ───────────────────────────────────────────────
const statusInfo = computed(() => {
    if (!form.is_active)               return { label: 'Non-Aktif',          variant: 'secondary'   as const }
    if (!form.brand_id)                return { label: 'Belum ada brand',    variant: 'secondary'   as const }
    if (form.product_ids.length === 0) return { label: 'Belum ada produk',   variant: 'secondary'   as const }
    const today = new Date().toISOString().slice(0, 10)
    if (form.start_date && form.start_date > today) return { label: 'Belum dimulai',   variant: 'outline'     as const }
    if (form.end_date   && form.end_date   < today) return { label: 'Sudah berakhir',  variant: 'destructive' as const }
    return { label: 'Tampil di halaman depan', variant: 'default' as const }
})

const hiddenReason = computed(() => {
    if (!form.is_active)               return 'status non-aktif'
    if (!form.brand_id)                return 'belum ada brand dipilih'
    if (form.product_ids.length === 0) return 'belum ada produk dipilih'
    return null
})

const showBanner = computed(() =>
    !!(form.banner_title || form.banner_badge || bannerPreview.value)
)

// product lookup helper
const getProduct = (id: string) => props.products.find(p => p.id === id)

const submit = () => {
    form.post(route('landingpage.partner-brand.update', 1), {
        onSuccess: () => toast.success('Pengaturan Partner Brand berhasil disimpan.'),
        onError:   () => toast.error('Gagal menyimpan. Periksa kembali isian.'),
    })
}

const breadcrumbs = [
    { title: 'Landingpage', href: '#' },
    { title: 'Partner Brand', href: route('landingpage.partner-brand.index') },
]
</script>

<template>
    <Head title="Partner Brand" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <form @submit.prevent="submit" class="p-6 space-y-6">

            <!-- ── Header ── -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight flex items-center gap-2">
                        <Store class="w-5 h-5 text-primary" /> Partner Brand
                    </h1>
                    <p class="text-muted-foreground text-sm mt-1">
                        Pilih satu brand dan produk-produknya untuk ditampilkan di section Partner Brand halaman depan.
                    </p>
                </div>
                <Button type="submit" :disabled="form.processing" class="gap-2 px-6">
                    <Save class="w-4 h-4" /> Simpan
                </Button>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                <!-- ── Kiri: Pilih Brand + Produk + Banner ── -->
                <div class="lg:col-span-2 space-y-4">

                    <!-- 1. Pilih Brand -->
                    <Card>
                        <CardHeader>
                            <CardTitle class="text-base flex items-center gap-2">
                                <Store class="w-4 h-4 text-primary" /> 1. Pilih Brand
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <div class="relative">
                                <select
                                    v-model="form.brand_id"
                                    class="flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-sm transition-colors focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring appearance-none pr-8"
                                >
                                    <option :value="null">-- Pilih brand --</option>
                                    <option v-for="b in brands" :key="b.id" :value="b.id">{{ b.name }}</option>
                                </select>
                                <ChevronDown class="absolute right-2.5 top-1/2 -translate-y-1/2 w-4 h-4 text-muted-foreground pointer-events-none" />
                            </div>
                            <p v-if="form.errors.brand_id" class="text-xs text-destructive mt-1">{{ form.errors.brand_id }}</p>
                        </CardContent>
                    </Card>

                    <!-- 2. Pilih Produk -->
                    <Card>
                        <CardHeader>
                            <div class="flex items-center justify-between">
                                <CardTitle class="text-base flex items-center gap-2">
                                    <CheckSquare class="w-4 h-4 text-primary" /> 2. Pilih Produk
                                    <Badge variant="outline" class="ml-1">{{ form.product_ids.length }} dipilih</Badge>
                                </CardTitle>
                                <div v-if="brandProducts.length > 0" class="flex gap-2">
                                    <Button type="button" variant="outline" size="sm" @click="selectAllProducts">Pilih Semua</Button>
                                    <Button type="button" variant="ghost" size="sm" @click="clearProducts">Hapus Semua</Button>
                                </div>
                            </div>
                        </CardHeader>
                        <CardContent>
                            <div v-if="!form.brand_id" class="text-center py-8 text-muted-foreground text-sm">
                                Pilih brand terlebih dahulu untuk melihat produk yang tersedia.
                            </div>
                            <div v-else-if="brandProducts.length === 0" class="text-center py-8 text-muted-foreground text-sm">
                                Tidak ada produk aktif dari brand ini.
                            </div>
                            <div v-else class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                <button
                                    v-for="p in brandProducts" :key="p.id"
                                    type="button" @click="toggleProduct(p.id)"
                                    :class="[
                                        'flex items-center gap-3 p-2.5 rounded-lg border text-left transition-all',
                                        isSelected(p.id) ? 'bg-primary/5 border-primary' : 'bg-background hover:bg-muted border-border'
                                    ]"
                                >
                                    <img :src="p.image" :alt="p.name" class="w-10 h-10 rounded-md object-cover border bg-muted shrink-0" />
                                    <div class="min-w-0 flex-1">
                                        <p class="text-sm font-medium truncate">{{ p.name }}</p>
                                        <p class="text-xs text-muted-foreground">{{ fmt(p.min_price) }}</p>
                                    </div>
                                    <component :is="isSelected(p.id) ? CheckSquare : Square"
                                               :class="['w-4 h-4 shrink-0', isSelected(p.id) ? 'text-primary' : 'text-muted-foreground']" />
                                </button>
                            </div>
                            <p v-if="form.errors.product_ids" class="text-xs text-destructive mt-2">{{ form.errors.product_ids }}</p>
                        </CardContent>
                    </Card>

                    <!-- 3. Banner -->
                    <Card>
                        <CardHeader>
                            <CardTitle class="text-base flex items-center gap-2">
                                <Megaphone class="w-4 h-4 text-primary" /> 3. Banner Brand
                            </CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <p class="text-xs text-muted-foreground">
                                Banner ditampilkan di atas grid produk. Semua field opsional — jika kosong, banner tidak ditampilkan.
                            </p>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div class="space-y-1.5">
                                    <Label class="text-xs text-muted-foreground">Badge Teks</Label>
                                    <Input v-model="form.banner_badge" placeholder="mis. Koleksi Terbaru 2025" />
                                    <p v-if="form.errors.banner_badge" class="text-xs text-destructive">{{ form.errors.banner_badge }}</p>
                                </div>
                                <div class="space-y-1.5">
                                    <Label class="text-xs text-muted-foreground">Sub-judul Seksi</Label>
                                    <Input v-model="form.banner_subtitle" placeholder="mis. Republic of Gamers — For Those Who Dare" />
                                    <p v-if="form.errors.banner_subtitle" class="text-xs text-destructive">{{ form.errors.banner_subtitle }}</p>
                                </div>
                            </div>

                            <div class="space-y-1.5">
                                <Label class="text-xs text-muted-foreground">Judul Banner</Label>
                                <Input v-model="form.banner_title" placeholder="mis. ASUS ROG STRIX Series Gaming" />
                                <p v-if="form.errors.banner_title" class="text-xs text-destructive">{{ form.errors.banner_title }}</p>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div class="space-y-1.5">
                                    <Label class="text-xs text-muted-foreground">Teks Tombol</Label>
                                    <Input v-model="form.banner_cta_text" placeholder="mis. Eksplorasi Koleksi" />
                                </div>
                                <div class="space-y-1.5">
                                    <Label class="text-xs text-muted-foreground">Link Tombol</Label>
                                    <Input v-model="form.banner_cta_link" placeholder="mis. /shop?brand=asus-rog" />
                                </div>
                            </div>

                            <!-- Gradient Colors -->
                            <div class="grid grid-cols-2 gap-3">
                                <div class="space-y-1.5">
                                    <Label class="text-xs text-muted-foreground">Warna Awal Gradient</Label>
                                    <div class="flex items-center gap-2">
                                        <input type="color" v-model="form.banner_bg_from"
                                               class="h-9 w-12 rounded-md border border-input cursor-pointer p-0.5" />
                                        <Input v-model="form.banner_bg_from" class="font-mono text-xs" />
                                    </div>
                                </div>
                                <div class="space-y-1.5">
                                    <Label class="text-xs text-muted-foreground">Warna Akhir Gradient</Label>
                                    <div class="flex items-center gap-2">
                                        <input type="color" v-model="form.banner_bg_to"
                                               class="h-9 w-12 rounded-md border border-input cursor-pointer p-0.5" />
                                        <Input v-model="form.banner_bg_to" class="font-mono text-xs" />
                                    </div>
                                </div>
                            </div>
                            <div class="h-4 rounded-md" :style="{ background: bannerGradient }"></div>

                            <!-- Gambar Banner -->
                            <div class="space-y-1.5">
                                <Label class="text-xs text-muted-foreground">Gambar Banner</Label>
                                <div class="rounded-lg border bg-muted/20 overflow-hidden">
                                    <template v-if="bannerPreview">
                                        <div class="relative">
                                            <img :src="bannerPreview" alt="Banner preview"
                                                 class="w-full h-40 object-contain bg-muted" />
                                            <Button type="button" variant="secondary" size="sm"
                                                    class="absolute top-2 right-2" @click="removeBannerImage">
                                                Ganti
                                            </Button>
                                        </div>
                                    </template>
                                    <template v-else>
                                        <label for="banner-image-upload"
                                               class="flex flex-col items-center justify-center h-32 cursor-pointer hover:bg-muted/40 transition-colors gap-2">
                                            <Image class="w-8 h-8 text-muted-foreground" />
                                            <span class="text-xs text-muted-foreground">Klik untuk upload gambar</span>
                                            <input id="banner-image-upload" type="file" class="hidden"
                                                   @change="handleBannerImage" accept="image/*" />
                                        </label>
                                    </template>
                                </div>
                                <p v-if="form.errors.banner_image" class="text-xs text-destructive">{{ form.errors.banner_image }}</p>
                            </div>
                        </CardContent>
                    </Card>

                </div>

                <!-- ── Kanan: Status & Waktu ── -->
                <div class="space-y-4">

                    <Card>
                        <CardHeader>
                            <CardTitle class="text-base">Status</CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <div class="flex items-center justify-between p-3 rounded-lg border bg-muted/20">
                                <div>
                                    <Label class="text-sm font-medium">Tampilkan Seksi</Label>
                                    <p class="text-xs text-muted-foreground mt-0.5">Aktifkan agar section muncul di FE.</p>
                                </div>
                                <button
                                    type="button" role="switch" :aria-checked="form.is_active"
                                    @click="form.is_active = !form.is_active"
                                    class="relative inline-flex h-5 w-9 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors"
                                    :class="form.is_active ? 'bg-primary' : 'bg-input'"
                                >
                                    <span class="pointer-events-none block h-4 w-4 rounded-full bg-white shadow-lg transition-transform"
                                          :class="form.is_active ? 'translate-x-4' : 'translate-x-0'" />
                                </button>
                            </div>

                            <div class="flex items-center justify-between text-sm">
                                <span class="text-muted-foreground">Kondisi saat ini</span>
                                <Badge :variant="statusInfo.variant">{{ statusInfo.label }}</Badge>
                            </div>

                            <Separator />

                            <div class="space-y-1 text-sm text-muted-foreground">
                                <div class="flex justify-between">
                                    <span>Brand</span>
                                    <span class="font-medium text-foreground">{{ selectedBrandName || '-' }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span>Produk dipilih</span>
                                    <span class="font-medium text-foreground">{{ form.product_ids.length }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span>Banner</span>
                                    <span class="font-medium text-foreground">{{ showBanner ? 'Ada' : 'Tidak ada' }}</span>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle class="text-base flex items-center gap-2">
                                <Calendar class="w-4 h-4 text-primary" /> Rentang Waktu
                            </CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-3">
                            <p class="text-xs text-muted-foreground">
                                Opsional. Kosongkan jika tidak ada batas waktu tampil.
                            </p>
                            <div class="space-y-1.5">
                                <Label class="text-xs text-muted-foreground">Mulai Tampil</Label>
                                <DatePicker v-model="form.start_date" />
                                <p v-if="form.errors.start_date" class="text-xs text-destructive">{{ form.errors.start_date }}</p>
                            </div>
                            <div class="space-y-1.5">
                                <Label class="text-xs text-muted-foreground">Berakhir</Label>
                                <DatePicker v-model="form.end_date" :min-value="form.start_date" />
                                <p v-if="form.errors.end_date" class="text-xs text-destructive">{{ form.errors.end_date }}</p>
                            </div>
                        </CardContent>
                    </Card>

                </div>
            </div>

            <!-- ══════════════════════════════════════
                 LIVE PREVIEW — Tampilan Halaman Depan
            ══════════════════════════════════════ -->
            <div class="rounded-2xl border overflow-hidden">

                <!-- Header bar -->
                <div class="flex items-center justify-between px-4 py-3 border-b bg-muted/30">
                    <div class="flex items-center gap-2">
                        <Eye class="w-4 h-4 text-primary" />
                        <span class="text-sm font-semibold">Preview Tampilan Halaman Depan</span>
                        <span class="text-xs text-muted-foreground">(real-time, meniru tampilan FE)</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <div v-if="hiddenReason"
                             class="flex items-center gap-1.5 text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded-full px-2.5 py-1">
                            <EyeOff class="w-3 h-3" />
                            Tersembunyi: {{ hiddenReason }}
                        </div>
                        <Badge v-else variant="default" class="text-xs">Aktif</Badge>
                    </div>
                </div>

                <!-- Simulated frontend section -->
                <div class="fe-preview" style="background:#ffffff; padding:48px 40px; font-family:'Inter',sans-serif;">

                    <!-- Empty state -->
                    <div v-if="!form.brand_id || form.product_ids.length === 0"
                         style="text-align:center; padding:48px 0; color:#64748B; font-size:14px;">
                        <div style="font-size:32px; margin-bottom:12px; opacity:.4;">🏪</div>
                        Pilih brand dan produk untuk melihat preview tampilan halaman depan.
                    </div>

                    <template v-else>

                        <!-- Section Header -->
                        <div style="display:flex; align-items:flex-end; justify-content:space-between; gap:24px; margin-bottom:40px;">
                            <div>
                                <!-- Label kecil -->
                                <div style="display:inline-flex; align-items:center; gap:8px; font-size:11px; font-weight:700; letter-spacing:0.2em; text-transform:uppercase; color:#1E3A8A; margin-bottom:12px;">
                                    <span style="width:6px; height:6px; background:#F97316; border-radius:50%; flex-shrink:0; display:inline-block;"></span>
                                    Partner Brand
                                </div>
                                <!-- Judul -->
                                <h2 style="font-size:2rem; font-weight:800; color:#0F172A; line-height:1.25; text-transform:uppercase; letter-spacing:-0.025em; margin:0 0 16px;">
                                    {{ selectedBrandName }} <span style="color:#1E3A8A;">Collection</span>
                                </h2>
                                <!-- Sub-judul seksi -->
                                <p v-if="form.banner_subtitle"
                                   style="font-size:1rem; color:#64748B; line-height:1.625; max-width:560px; margin:0;">
                                    {{ form.banner_subtitle }}
                                </p>
                            </div>
                            <!-- "See all" link -->
                            <div style="flex-shrink:0; display:flex; align-items:center; gap:6px; font-size:13px; font-weight:600; color:#1E3A8A; white-space:nowrap;">
                                Lihat Semua Produk {{ selectedBrandName }}
                                <span style="font-size:11px;">→</span>
                            </div>
                        </div>

                        <!-- Banner brand -->
                        <div v-if="showBanner"
                             :style="{
                                 background: bannerGradient,
                                 borderRadius: '24px',
                                 padding: '32px 40px',
                                 display: 'flex',
                                 alignItems: 'center',
                                 justifyContent: 'space-between',
                                 gap: '32px',
                                 overflow: 'hidden',
                                 marginBottom: '32px',
                             }">
                            <div style="position:relative; z-index:2;">
                                <!-- Badge -->
                                <div v-if="form.banner_badge"
                                     style="display:inline-flex; align-items:center; padding:3px 8px; border-radius:4px; font-size:10px; font-weight:700; letter-spacing:0.1em; text-transform:uppercase; color:#fff; background:#16A34A; margin-bottom:12px;">
                                    {{ form.banner_badge }}
                                </div>
                                <!-- Judul banner -->
                                <h3 v-if="form.banner_title"
                                    style="font-size:2.25rem; font-weight:800; color:#fff; text-transform:uppercase; line-height:1.2; margin:0 0 20px; white-space:pre-line;">
                                    {{ form.banner_title }}
                                </h3>
                                <!-- CTA button -->
                                <div v-if="form.banner_cta_text"
                                     style="display:inline-flex; align-items:center; gap:8px; background:#F97316; color:#fff; padding:10px 20px; border-radius:8px; font-size:14px; font-weight:600; letter-spacing:0.05em; text-transform:uppercase; cursor:pointer;">
                                    {{ form.banner_cta_text }}
                                    <span style="font-size:12px;">→</span>
                                </div>
                            </div>
                            <!-- Gambar brand -->
                            <div v-if="bannerPreview" style="position:relative; z-index:2; flex-shrink:0;">
                                <img :src="bannerPreview" :alt="selectedBrandName"
                                     style="height:200px; width:auto; object-fit:contain;" />
                            </div>
                        </div>

                        <!-- Product Grid (4-column) -->
                        <div style="display:grid; grid-template-columns:repeat(4,1fr); gap:20px;">
                            <div v-for="id in form.product_ids" :key="id">
                                <div style="background:#fff; border:1px solid #E2E8F0; border-radius:12px; box-shadow:0 2px 8px rgba(30,58,138,.08); overflow:hidden; display:flex; flex-direction:column; height:100%;">
                                    <!-- Image -->
                                    <div style="position:relative; background:#F8FAFC; border-bottom:1px solid #E2E8F0;">
                                        <img :src="getProduct(id)?.image ?? '/images/default.jpg'"
                                             :alt="getProduct(id)?.name"
                                             style="width:100%; aspect-ratio:4/3; object-fit:contain; padding:16px;" />
                                    </div>
                                    <!-- Body -->
                                    <div style="padding:16px; flex:1; display:flex; flex-direction:column; gap:8px;">
                                        <div style="font-size:11px; font-weight:700; color:#1E3A8A; text-transform:uppercase; letter-spacing:0.1em;">
                                            {{ selectedBrandName }}
                                        </div>
                                        <div style="font-size:14px; font-weight:600; color:#0F172A; line-height:1.375; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden;">
                                            {{ getProduct(id)?.name }}
                                        </div>
                                        <!-- Price -->
                                        <div style="margin-top:auto; padding-top:12px; border-top:1px solid #E2E8F0;">
                                            <div style="font-size:18px; font-weight:700; color:#0F172A; line-height:1;">
                                                {{ fmt(getProduct(id)?.min_price ?? 0) }}
                                            </div>
                                        </div>
                                    </div>
                                    <!-- Footer / Add to cart -->
                                    <div style="padding:12px 16px; border-top:1px solid #E2E8F0; background:#F8FAFC; display:flex; align-items:center; justify-content:space-between;">
                                        <div style="display:inline-flex; align-items:center; gap:6px; background:#1E3A8A; color:#fff; padding:8px 16px; border-radius:6px; font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:0.05em; cursor:pointer;">
                                            🛒 Beli
                                        </div>
                                        <div style="width:32px; height:32px; border-radius:50%; background:#fff; border:1px solid #E2E8F0; display:flex; align-items:center; justify-content:center; font-size:14px; color:#94A3B8; cursor:pointer;">
                                            ♡
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </template>
                </div>
            </div>

        </form>
    </AppLayout>
</template>
