<script setup lang="ts">
import { computed, ref } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import { Button } from '@/components/ui/button'
import Input from '@/components/ui/input/Input.vue'
import Label from '@/components/ui/label/Label.vue'
import { Textarea } from '@/components/ui/textarea'
import { Switch } from '@/components/ui/switch'
import InputError from '@/components/InputError.vue'
import { ArrowLeft, Loader2, Package } from 'lucide-vue-next'
import {
    Select, SelectContent, SelectItem, SelectTrigger, SelectValue,
} from '@/components/ui/select'
import ComboBox from '@/components/ui/combo-box/ComboBox.vue'

interface SkuOption {
    id: string
    product_id: string
    name: string
    brand: string
    category: string
    price: number
    variant: string
}

interface PackageItem {
    component_slot: string
    product_sku_id: string | null
}

interface ExistingPackage {
    id: string
    name: string
    type: string
    budget_tier: string
    badge: string | null
    description: string | null
    is_active: boolean
    order: number
    items: PackageItem[]
}

const props = defineProps<{
    products: SkuOption[]
    package?: ExistingPackage
}>()

const isEdit = computed(() => !!props.package)

const SLOTS = [
    { key: 'cpu',     label: 'Processor (CPU)',     icon: '🧠', required: true },
    { key: 'gpu',     label: 'Graphics Card (GPU)', icon: '🖥️', required: true },
    { key: 'mobo',    label: 'Motherboard',          icon: '📋', required: false },
    { key: 'ram',     label: 'RAM',                  icon: '💾', required: true },
    { key: 'ssd',     label: 'Storage (SSD/HDD)',   icon: '💿', required: true },
    { key: 'psu',     label: 'Power Supply (PSU)',  icon: '⚡', required: false },
    { key: 'case',    label: 'PC Case',              icon: '📦', required: false },
    { key: 'cooling', label: 'CPU Cooler',           icon: '❄️', required: false },
]

const buildInitialItems = (): PackageItem[] => {
    return SLOTS.map(slot => {
        const existing = props.package?.items?.find(i => i.component_slot === slot.key)
        return {
            component_slot: slot.key,
            product_sku_id: existing?.product_sku_id ?? null,
        }
    })
}

const form = useForm({
    name:        props.package?.name        ?? '',
    type:        props.package?.type        ?? 'gaming',
    budget_tier: props.package?.budget_tier ?? '5-10jt',
    badge:       props.package?.badge       ?? '',
    description: props.package?.description ?? '',
    is_active:   props.package?.is_active   ?? true,
    order:       props.package?.order       ?? 0,
    items:       buildInitialItems(),
})

const fmt = (n: number) => 'Rp ' + Math.round(n).toLocaleString('id-ID')

const SLOT_CATEGORIES: Record<string, string[]> = {
    cpu:     ['CPU'],
    gpu:     ['GPU'],
    mobo:    ['MOBO'],
    ram:     ['RAM'],
    ssd:     ['STORAGE'],
    psu:     ['PSU'],
    case:    ['PC CASE'],
    cooling: ['COOLING'],
}

const skuOptionsForSlot = (slotKey: string) => {
    const cats = SLOT_CATEGORIES[slotKey] ?? []
    const list = cats.length
        ? props.products.filter(p => cats.some(c => p.category.toUpperCase() === c.toUpperCase()))
        : props.products
    return list.map(p => ({
        value: p.id,
        label: `${p.name}${p.variant ? ' [' + p.variant + ']' : ''}${p.brand ? ' — ' + p.brand : ''} · ${fmt(p.price)}`,
    }))
}

const selectedSku = (slot: string): SkuOption | undefined => {
    const item = form.items.find(i => i.component_slot === slot)
    if (!item?.product_sku_id) return undefined
    return props.products.find(p => p.id === item.product_sku_id)
}

const setSku = (slot: string, skuId: string | null) => {
    const item = form.items.find(i => i.component_slot === slot)
    if (item) item.product_sku_id = skuId ?? null
}

const totalPrice = computed(() =>
    form.items.reduce((sum, item) => {
        const p = props.products.find(pr => pr.id === item.product_sku_id)
        return sum + (p?.price ?? 0)
    }, 0)
)

const filledSlots = computed(() =>
    form.items.filter(i => i.product_sku_id).length
)

const requiredTotal  = SLOTS.filter(s => s.required).length
const requiredFilled = computed(() =>
    SLOTS.filter(s => s.required && form.items.find(i => i.component_slot === s.key && i.product_sku_id)).length
)

const submitAttempted = ref(false)

const slotHasError = (slotKey: string): boolean => {
    if (!submitAttempted.value) return false
    const slot = SLOTS.find(s => s.key === slotKey)
    if (!slot?.required) return false
    return !form.items.find(i => i.component_slot === slotKey && i.product_sku_id)
}

const onSubmit = () => {
    submitAttempted.value = true

    const missingRequired = SLOTS.filter(
        s => s.required && !form.items.find(i => i.component_slot === s.key && i.product_sku_id)
    )
    if (missingRequired.length > 0) return

    const payload = {
        ...form.data(),
        items: form.items.filter(i => i.product_sku_id !== null),
    }

    if (isEdit.value) {
        form.transform(() => payload).put(route('master.pc-packages.update', props.package!.id), {
            preserveScroll: true,
        })
    } else {
        form.transform(() => payload).post(route('master.pc-packages.store'), {
            preserveScroll: true,
        })
    }
}
</script>

<template>
    <AppLayout>
        <Head :title="isEdit ? 'Edit Paket PC' : 'Tambah Paket PC'" />

        <div class="max-w-5xl mx-auto p-6 flex flex-col gap-6">

            <!-- Back + Title -->
            <div class="flex items-center gap-3">
                <Link :href="route('master.pc-packages.index')">
                    <Button variant="ghost" size="sm" class="gap-1.5 text-muted-foreground">
                        <ArrowLeft class="w-4 h-4" /> Kembali
                    </Button>
                </Link>
                <div class="h-5 w-px bg-slate-200" />
                <h1 class="text-xl font-bold text-primary flex items-center gap-2">
                    <Package class="w-5 h-5" />
                    {{ isEdit ? 'Edit Paket PC' : 'Tambah Paket PC' }}
                </h1>
            </div>

            <form @submit.prevent="onSubmit" class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                <!-- Left: Metadata -->
                <div class="lg:col-span-1 flex flex-col gap-4">

                    <div class="rounded-xl border bg-white shadow-sm p-5 flex flex-col gap-4">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Informasi Paket</p>

                        <div class="grid gap-1.5">
                            <Label class="text-xs font-semibold">Nama Paket</Label>
                            <Input v-model="form.name" placeholder="Gaming Mid-Range — Rp 5–10 Juta" />
                            <InputError :message="form.errors.name" />
                        </div>

                        <div class="grid gap-1.5">
                            <Label class="text-xs font-semibold">Tipe Penggunaan</Label>
                            <Select v-model="form.type">
                                <SelectTrigger>
                                    <SelectValue placeholder="Pilih tipe..." />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="gaming">Gaming</SelectItem>
                                    <SelectItem value="kreator">Kreator Konten</SelectItem>
                                    <SelectItem value="office">Office & Kerja</SelectItem>
                                    <SelectItem value="workstation">Workstation</SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError :message="form.errors.type" />
                        </div>

                        <div class="grid gap-1.5">
                            <Label class="text-xs font-semibold">Rentang Budget</Label>
                            <Select v-model="form.budget_tier">
                                <SelectTrigger>
                                    <SelectValue placeholder="Pilih budget..." />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="3-5jt">Rp 3–5 Juta</SelectItem>
                                    <SelectItem value="5-10jt">Rp 5–10 Juta</SelectItem>
                                    <SelectItem value="10-20jt">Rp 10–20 Juta</SelectItem>
                                    <SelectItem value="20jt+">Rp 20 Juta+</SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError :message="form.errors.budget_tier" />
                        </div>

                        <div class="grid gap-1.5">
                            <Label class="text-xs font-semibold">Badge <span class="text-muted-foreground font-normal">(Opsional)</span></Label>
                            <Input v-model="form.badge" placeholder="BEST SELLER, FLAGSHIP..." />
                            <InputError :message="form.errors.badge" />
                        </div>

                        <div class="grid gap-1.5">
                            <Label class="text-xs font-semibold">Deskripsi <span class="text-muted-foreground font-normal">(Opsional)</span></Label>
                            <Textarea v-model="form.description" rows="3" placeholder="Deskripsi singkat paket..." class="text-xs" />
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div class="grid gap-1.5">
                                <Label class="text-xs font-semibold">Urutan</Label>
                                <Input type="number" v-model="form.order" min="0" />
                            </div>
                            <div class="grid gap-1.5">
                                <Label class="text-xs font-semibold">Status</Label>
                                <div class="flex items-center h-9 gap-2">
                                    <Switch :checked="form.is_active"
                                            @update:checked="(v: boolean) => form.is_active = v" />
                                    <span class="text-xs text-slate-500">{{ form.is_active ? 'Aktif' : 'Non-aktif' }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Summary -->
                    <div class="rounded-xl border bg-blue-50 border-blue-200 p-4 flex flex-col gap-2">
                        <p class="text-xs font-bold uppercase tracking-wider text-blue-500">Ringkasan</p>
                        <div class="flex justify-between text-sm">
                            <span class="text-slate-600">Komponen wajib</span>
                            <span class="font-bold"
                                  :class="requiredFilled === requiredTotal ? 'text-emerald-600' : 'text-destructive'">
                                {{ requiredFilled }} / {{ requiredTotal }}
                            </span>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="text-slate-600">Total komponen</span>
                            <span class="font-bold text-slate-800">{{ filledSlots }} / {{ SLOTS.length }}</span>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="text-slate-600">Estimasi total</span>
                            <span class="font-bold text-blue-700">{{ fmt(totalPrice) }}</span>
                        </div>
                    </div>

                    <Button type="submit" :disabled="form.processing"
                            class="bg-blue-600 hover:bg-blue-700 font-bold uppercase tracking-widest text-xs gap-2">
                        <Loader2 v-if="form.processing" class="w-4 h-4 animate-spin" />
                        {{ isEdit ? 'Simpan Perubahan' : 'Buat Paket' }}
                    </Button>
                </div>

                <!-- Right: Component Slots -->
                <div class="lg:col-span-2 flex flex-col gap-3">
                    <div class="rounded-xl border bg-white shadow-sm p-5">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-4">Pilih Komponen (per SKU/Varian)</p>

                        <div class="flex flex-col gap-4">
                            <div v-for="slot in SLOTS" :key="slot.key"
                                 class="rounded-lg border p-3 transition-colors"
                                 :class="slotHasError(slot.key)
                                     ? 'border-destructive bg-destructive/5'
                                     : selectedSku(slot.key)
                                         ? 'border-blue-300 bg-blue-50/40'
                                         : 'border-slate-200 bg-slate-50/30'">

                                <div class="flex items-center gap-2 mb-2">
                                    <span class="text-base">{{ slot.icon }}</span>
                                    <span class="text-xs font-bold uppercase tracking-wider"
                                          :class="slotHasError(slot.key) ? 'text-destructive' : 'text-slate-600'">
                                        {{ slot.label }}
                                        <span v-if="slot.required" class="text-destructive ml-0.5">*</span>
                                    </span>
                                    <span v-if="!selectedSku(slot.key) && !slot.required"
                                          class="ml-auto text-[10px] text-slate-400 italic">Opsional</span>
                                </div>

                                <ComboBox
                                    :model-value="form.items.find(i => i.component_slot === slot.key)?.product_sku_id ?? null"
                                    :options="skuOptionsForSlot(slot.key)"
                                    placeholder="— Tidak dipilih —"
                                    search-placeholder="Cari produk / varian..."
                                    empty-text="Produk tidak ditemukan."
                                    @update:model-value="(val) => setSku(slot.key, val ?? null)"
                                />

                                <p v-if="slotHasError(slot.key)"
                                   class="text-xs text-destructive mt-1.5 flex items-center gap-1">
                                    <span>⚠</span> Komponen ini wajib dipilih.
                                </p>

                                <!-- Selected SKU preview -->
                                <div v-if="selectedSku(slot.key)"
                                     class="mt-2 flex items-center justify-between text-xs text-slate-600">
                                    <span class="font-medium text-blue-700">
                                        ✓ {{ selectedSku(slot.key)!.category }}
                                        <span v-if="selectedSku(slot.key)!.variant" class="text-slate-500">
                                            — {{ selectedSku(slot.key)!.variant }}
                                        </span>
                                    </span>
                                    <span class="font-bold text-slate-800">
                                        {{ fmt(selectedSku(slot.key)!.price) }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </form>
        </div>
    </AppLayout>
</template>
