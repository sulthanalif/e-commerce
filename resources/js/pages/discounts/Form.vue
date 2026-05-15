<script setup lang="ts">
import { computed, ref } from 'vue'
import { Head, Link, useForm, usePage } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Textarea } from '@/components/ui/textarea'
import { Badge } from '@/components/ui/badge'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Separator } from '@/components/ui/separator'
import {
    Table, TableBody, TableCell, TableHead, TableHeader, TableRow,
} from '@/components/ui/table'
import {
    Save, ArrowLeft, Tag, Calendar, Package, Plus, Trash2,
    Percent, DollarSign, Search, ImageOff,
} from 'lucide-vue-next'
import { toast } from 'vue-sonner'

// ─── Types ────────────────────────────────────────────────────────
interface ProductOption {
    id: number
    name: string
    image: string
    min_price: number
}

interface DiscountItem {
    product_id: number
    product_name: string
    product_image: string
    min_price: number
    type: 'percentage' | 'fixed'
    value: number | string
}

interface DiscountData {
    id: number
    title: string
    description: string | null
    start_date: string
    end_date: string
    is_active: boolean
    items: DiscountItem[]
}

const props = defineProps<{
    discount?: DiscountData
    products: ProductOption[]
}>()

const isEdit = computed(() => !!props.discount?.id)

// ─── Form ─────────────────────────────────────────────────────────
const form = useForm({
    title:       props.discount?.title       ?? '',
    description: props.discount?.description ?? '',
    start_date:  props.discount?.start_date  ?? '',
    end_date:    props.discount?.end_date    ?? '',
    is_active:   props.discount?.is_active   ?? true,
    items:       (props.discount?.items ?? []) as DiscountItem[],
})

// ─── Product search / picker ──────────────────────────────────────
const productSearch = ref('')

const filteredProducts = computed(() => {
    const q   = productSearch.value.toLowerCase().trim()
    const ids = new Set(form.items.map(i => i.product_id))
    return props.products.filter(p =>
        !ids.has(p.id) && (!q || p.name.toLowerCase().includes(q))
    )
})

const addProduct = (product: ProductOption) => {
    form.items = [
        ...form.items,
        {
            product_id:    product.id,
            product_name:  product.name,
            product_image: product.image,
            min_price:     product.min_price,
            type:          'percentage',
            value:         0,
        },
    ]
    productSearch.value = ''
}

const removeItem = (productId: number) => {
    form.items = form.items.filter(i => i.product_id !== productId)
}

// ─── Price preview ────────────────────────────────────────────────
const discountedPrice = (item: DiscountItem): number => {
    const v = Number(item.value) || 0
    if (item.type === 'percentage') {
        return Math.round(item.min_price * (1 - v / 100))
    }
    return Math.max(0, item.min_price - v)
}

const hasValue = (item: DiscountItem) => Number(item.value) > 0

const fmt = (n: number) => 'Rp ' + Math.round(n).toLocaleString('id-ID')

// ─── Submit ───────────────────────────────────────────────────────
const submit = () => {
    if (form.items.length === 0) {
        toast.error('Tambahkan minimal 1 produk ke daftar diskon.')
        return
    }

    const invalid = form.items.find(i => !i.value || Number(i.value) <= 0)
    if (invalid) {
        toast.error(`Nilai diskon untuk "${invalid.product_name}" belum diisi.`)
        return
    }

    if (isEdit.value) {
        form.put(route('discounts.update', props.discount!.id), {
            onSuccess: () => toast.success('Diskon berhasil diperbarui.'),
            onError:   () => toast.error('Gagal menyimpan. Periksa kembali isian.'),
        })
    } else {
        form.post(route('discounts.store'), {
            onSuccess: () => toast.success('Diskon berhasil dibuat.'),
            onError:   () => toast.error('Gagal menyimpan. Periksa kembali isian.'),
        })
    }
}

const breadcrumbs = [
    { title: 'Diskon', href: route('discounts.index') },
    { title: isEdit.value ? 'Edit Diskon' : 'Buat Diskon', href: '#' },
]
</script>

<template>
    <Head :title="isEdit ? 'Edit Diskon' : 'Buat Diskon'" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <form @submit.prevent="submit" class="p-6 space-y-6">

            <!-- Header -->
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <Link :href="route('discounts.index')">
                        <Button type="button" variant="outline" size="icon">
                            <ArrowLeft class="w-4 h-4" />
                        </Button>
                    </Link>
                    <div>
                        <h1 class="text-2xl font-bold tracking-tight flex items-center gap-2">
                            <Tag class="w-5 h-5 text-primary" />
                            {{ isEdit ? 'Edit Diskon' : 'Buat Diskon Baru' }}
                        </h1>
                        <p class="text-muted-foreground text-sm">Atur periode, pilih produk, dan tentukan nilai diskon.</p>
                    </div>
                </div>
                <Button type="submit" :disabled="form.processing" class="gap-2 px-6">
                    <Save class="w-4 h-4" /> Simpan Diskon
                </Button>
            </div>

            <!-- ── Row 1: Info Diskon + Status ── -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                <!-- Info Diskon -->
                <Card class="lg:col-span-2">
                    <CardHeader>
                        <CardTitle class="text-base flex items-center gap-2">
                            <Tag class="w-4 h-4 text-primary" /> Informasi Diskon
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div class="space-y-2">
                            <Label>Judul Diskon <span class="text-destructive">*</span></Label>
                            <Input v-model="form.title" placeholder="cth. Flash Sale Akhir Bulan" />
                            <p v-if="form.errors.title" class="text-xs text-destructive">{{ form.errors.title }}</p>
                        </div>
                        <div class="space-y-2">
                            <Label>Deskripsi</Label>
                            <Textarea v-model="form.description" placeholder="Keterangan tambahan tentang diskon ini..."
                                      rows="3" />
                        </div>
                        <Separator />
                        <div class="grid grid-cols-2 gap-4">
                            <div class="space-y-2">
                                <Label class="flex items-center gap-1.5">
                                    <Calendar class="w-3.5 h-3.5 text-primary" /> Tanggal Mulai <span class="text-destructive">*</span>
                                </Label>
                                <Input type="date" v-model="form.start_date" />
                                <p v-if="form.errors.start_date" class="text-xs text-destructive">{{ form.errors.start_date }}</p>
                            </div>
                            <div class="space-y-2">
                                <Label class="flex items-center gap-1.5">
                                    <Calendar class="w-3.5 h-3.5 text-primary" /> Tanggal Berakhir <span class="text-destructive">*</span>
                                </Label>
                                <Input type="date" v-model="form.end_date" />
                                <p v-if="form.errors.end_date" class="text-xs text-destructive">{{ form.errors.end_date }}</p>
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <!-- Status -->
                <Card>
                    <CardHeader>
                        <CardTitle class="text-base">Status & Ringkasan</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div class="flex items-center justify-between p-3 rounded-lg border bg-muted/20">
                            <div>
                                <Label class="text-sm font-medium">Status Diskon</Label>
                                <p class="text-xs text-muted-foreground">Aktifkan agar diskon berlaku.</p>
                            </div>
                            <button
                                type="button"
                                role="switch"
                                :aria-checked="form.is_active"
                                @click="form.is_active = !form.is_active"
                                class="relative inline-flex h-5 w-9 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors"
                                :class="form.is_active ? 'bg-primary' : 'bg-input'"
                            >
                                <span class="pointer-events-none block h-4 w-4 rounded-full bg-white shadow-lg transition-transform"
                                      :class="form.is_active ? 'translate-x-4' : 'translate-x-0'" />
                            </button>
                        </div>
                        <div class="space-y-2 text-sm">
                            <div class="flex justify-between text-muted-foreground">
                                <span>Produk dipilih</span>
                                <Badge variant="outline">{{ form.items.length }}</Badge>
                            </div>
                            <div v-if="form.start_date && form.end_date" class="flex justify-between text-muted-foreground">
                                <span>Durasi</span>
                                <span class="font-medium text-foreground">
                                    {{
                                        Math.ceil((new Date(form.end_date).getTime() - new Date(form.start_date).getTime()) / 86400000) + 1
                                    }} hari
                                </span>
                            </div>
                        </div>
                        <p v-if="form.errors.items" class="text-xs text-destructive">{{ form.errors.items }}</p>
                    </CardContent>
                </Card>
            </div>

            <!-- ── Row 2: Pilih Produk + Daftar Diskon ── -->
            <Card>
                <CardHeader>
                    <CardTitle class="text-base flex items-center gap-2">
                        <Package class="w-4 h-4 text-primary" /> Produk & Setting Diskon
                    </CardTitle>
                </CardHeader>
                <CardContent class="space-y-4">

                    <!-- Product picker -->
                    <div class="flex gap-3">
                        <div class="relative flex-1">
                            <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-muted-foreground" />
                            <Input
                                v-model="productSearch"
                                placeholder="Ketik nama produk untuk mencari..."
                                class="pl-9"
                            />
                        </div>
                    </div>

                    <!-- Dropdown hasil pencarian -->
                    <div v-if="productSearch.trim() && filteredProducts.length > 0"
                         class="border rounded-xl overflow-hidden shadow-md bg-background max-h-60 overflow-y-auto">
                        <div v-for="p in filteredProducts" :key="p.id"
                             class="flex items-center gap-3 px-4 py-2.5 hover:bg-muted/50 cursor-pointer transition-colors border-b last:border-0"
                             @click="addProduct(p)">
                            <img :src="p.image" :alt="p.name"
                                 class="w-9 h-9 rounded-md object-cover border bg-muted"
                                 @error="($event.target as HTMLImageElement).style.display='none'" />
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-medium truncate">{{ p.name }}</p>
                                <p class="text-xs text-muted-foreground">{{ fmt(p.min_price) }}</p>
                            </div>
                            <Plus class="w-4 h-4 text-primary shrink-0" />
                        </div>
                    </div>
                    <div v-else-if="productSearch.trim() && filteredProducts.length === 0"
                         class="text-center text-sm text-muted-foreground py-4 border rounded-xl">
                        Produk tidak ditemukan atau sudah ditambahkan.
                    </div>

                    <!-- Daftar produk yang dipilih -->
                    <div v-if="form.items.length > 0" class="rounded-xl border overflow-hidden">
                        <Table>
                            <TableHeader>
                                <TableRow class="bg-muted/30">
                                    <TableHead>Produk</TableHead>
                                    <TableHead class="text-right w-36">Harga Asli</TableHead>
                                    <TableHead class="w-36 text-center">Tipe Diskon</TableHead>
                                    <TableHead class="w-40">Nilai Diskon</TableHead>
                                    <TableHead class="text-right w-36">Harga Diskon</TableHead>
                                    <TableHead class="w-12"></TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                <TableRow v-for="(item, idx) in form.items" :key="item.product_id" class="hover:bg-muted/20">
                                    <!-- Produk -->
                                    <TableCell>
                                        <div class="flex items-center gap-3">
                                            <img :src="item.product_image" :alt="item.product_name"
                                                 class="w-10 h-10 rounded-lg object-cover border bg-muted shrink-0" />
                                            <span class="text-sm font-medium line-clamp-2">{{ item.product_name }}</span>
                                        </div>
                                    </TableCell>

                                    <!-- Harga asli -->
                                    <TableCell class="text-right text-sm text-muted-foreground">
                                        {{ fmt(item.min_price) }}
                                    </TableCell>

                                    <!-- Tipe -->
                                    <TableCell class="text-center">
                                        <div class="flex rounded-lg border overflow-hidden text-xs font-semibold">
                                            <button
                                                type="button"
                                                @click="form.items[idx].type = 'percentage'"
                                                :class="['flex-1 flex items-center justify-center gap-1 py-1.5 transition-colors',
                                                         item.type === 'percentage'
                                                             ? 'bg-primary text-primary-foreground'
                                                             : 'bg-background hover:bg-muted text-muted-foreground']"
                                            >
                                                <Percent class="w-3 h-3" /> %
                                            </button>
                                            <button
                                                type="button"
                                                @click="form.items[idx].type = 'fixed'"
                                                :class="['flex-1 flex items-center justify-center gap-1 py-1.5 transition-colors',
                                                         item.type === 'fixed'
                                                             ? 'bg-primary text-primary-foreground'
                                                             : 'bg-background hover:bg-muted text-muted-foreground']"
                                            >
                                                <DollarSign class="w-3 h-3" /> Rp
                                            </button>
                                        </div>
                                    </TableCell>

                                    <!-- Nilai diskon -->
                                    <TableCell>
                                        <div class="flex items-center gap-1">
                                            <span class="text-xs text-muted-foreground shrink-0">
                                                {{ item.type === 'percentage' ? '%' : 'Rp' }}
                                            </span>
                                            <input
                                                type="number"
                                                v-model="form.items[idx].value"
                                                :min="0"
                                                :max="item.type === 'percentage' ? 100 : undefined"
                                                class="flex h-8 w-full rounded-md border border-input bg-background px-2 py-1 text-sm shadow-sm transition-colors placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
                                                placeholder="0"
                                            />
                                        </div>
                                    </TableCell>

                                    <!-- Harga setelah diskon -->
                                    <TableCell class="text-right">
                                        <div v-if="hasValue(item)">
                                            <div class="text-xs line-through text-muted-foreground">{{ fmt(item.min_price) }}</div>
                                            <div class="text-sm font-bold text-primary">{{ fmt(discountedPrice(item)) }}</div>
                                            <Badge v-if="item.type === 'percentage'" variant="destructive" class="text-[10px] mt-0.5">
                                                {{ item.value }}% OFF
                                            </Badge>
                                            <Badge v-else variant="destructive" class="text-[10px] mt-0.5">
                                                - {{ fmt(Number(item.value)) }}
                                            </Badge>
                                        </div>
                                        <span v-else class="text-xs text-muted-foreground">—</span>
                                    </TableCell>

                                    <!-- Hapus -->
                                    <TableCell>
                                        <button
                                            type="button"
                                            class="p-1.5 rounded-lg hover:bg-destructive/10 text-muted-foreground hover:text-destructive transition-colors"
                                            @click="removeItem(item.product_id)"
                                        >
                                            <Trash2 class="w-4 h-4" />
                                        </button>
                                    </TableCell>
                                </TableRow>
                            </TableBody>
                        </Table>
                    </div>

                    <!-- Empty state -->
                    <div v-else class="flex flex-col items-center justify-center py-12 text-center border-2 border-dashed rounded-xl">
                        <Package class="w-10 h-10 text-muted-foreground/40 mb-3" />
                        <p class="text-sm font-medium text-muted-foreground">Belum ada produk dipilih</p>
                        <p class="text-xs text-muted-foreground mt-1">Cari dan pilih produk di atas untuk menambahkan ke daftar diskon.</p>
                    </div>

                </CardContent>
            </Card>

            <!-- Submit bottom -->
            <div class="flex justify-end gap-3">
                <Link :href="route('discounts.index')">
                    <Button type="button" variant="outline">Batal</Button>
                </Link>
                <Button type="submit" :disabled="form.processing" class="gap-2 px-8">
                    <Save class="w-4 h-4" /> {{ isEdit ? 'Perbarui Diskon' : 'Simpan Diskon' }}
                </Button>
            </div>

        </form>
    </AppLayout>
</template>
