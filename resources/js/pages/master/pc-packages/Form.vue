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
import { ArrowLeft, Loader2, Package, AlertTriangle, CheckCircle2 } from 'lucide-vue-next'
import {
    Select, SelectContent, SelectItem, SelectTrigger, SelectValue,
} from '@/components/ui/select'
import ComponentSlotPicker from '@/components/pc-builder/ComponentSlotPicker.vue'

interface SpecRow {
    label: string
    value: string
}

interface SkuOption {
    id: string
    product_id: string
    name: string
    brand: string
    category: string
    price: number
    variant: string
    image_url: string | null
    specs: SpecRow[]
}

interface CompatibilityRule {
    name: string
    slot_a: string
    attribute_a: string
    slot_b: string
    attribute_b: string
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
    rules?: CompatibilityRule[]
}>()

const isEdit = computed(() => !!props.package)

const SLOTS = [
    { key: 'cpu',     label: 'Processor (CPU)',     icon: '🧠', required: true  },
    { key: 'mobo',    label: 'Motherboard',          icon: '📋', required: false },
    { key: 'ram',     label: 'RAM',                  icon: '💾', required: true  },
    { key: 'ssd',     label: 'Storage (SSD/HDD)',   icon: '💿', required: true  },
    { key: 'gpu',     label: 'Graphics Card (GPU)', icon: '🖥️', required: true  },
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

// Base options: filtered by component category
const baseOptionsForSlot = (slotKey: string): SkuOption[] => {
    const cats = SLOT_CATEGORIES[slotKey] ?? []
    return cats.length
        ? props.products.filter(p => cats.some(c => p.category.toUpperCase() === c.toUpperCase()))
        : props.products
}

// Smart options: further filtered by compatibility rules based on already-selected slots
const skuOptionsForSlot = (slotKey: string): SkuOption[] => {
    const base = baseOptionsForSlot(slotKey)
    if (!props.rules?.length) return base

    // Collect the expected attributes for THIS slot from all rules whose OTHER slot is already filled
    const applicableAttrs: string[] = []
    for (const rule of props.rules) {
        const isSlotA   = rule.slot_a === slotKey
        const isSlotB   = rule.slot_b === slotKey
        if (!isSlotA && !isSlotB) continue

        const otherSlot = isSlotA ? rule.slot_b : rule.slot_a
        const otherSku  = selectedSku(otherSlot)
        if (!otherSku) continue

        const otherAttr = isSlotA ? rule.attribute_b : rule.attribute_a
        const thisAttr  = isSlotA ? rule.attribute_a : rule.attribute_b

        // Other slot is filled AND satisfies this rule → apply filter to this slot
        if (specMatchesAttribute(otherSku.specs, otherAttr)) {
            applicableAttrs.push(thisAttr)
        }
    }

    if (!applicableAttrs.length) return base

    // Keep products that satisfy ANY applicable attribute (OR logic)
    return base.filter(sku => applicableAttrs.some(attr => specMatchesAttribute(sku.specs, attr)))
}

// Returns a hint label when a slot's options are being filtered by compatibility
const slotFilterHint = (slotKey: string): string | null => {
    if (!props.rules?.length) return null
    for (const rule of props.rules) {
        const isSlotA   = rule.slot_a === slotKey
        const isSlotB   = rule.slot_b === slotKey
        if (!isSlotA && !isSlotB) continue

        const otherSlot = isSlotA ? rule.slot_b : rule.slot_a
        const otherSku  = selectedSku(otherSlot)
        if (!otherSku) continue

        const otherAttr = isSlotA ? rule.attribute_b : rule.attribute_a
        if (specMatchesAttribute(otherSku.specs, otherAttr)) {
            const otherLabel = SLOTS.find(s => s.key === otherSlot)?.label ?? otherSlot
            return `Disesuaikan dengan ${otherLabel}: ${otherSku.name}`
        }
    }
    return null
}

const selectedSku = (slot: string): SkuOption | undefined => {
    const item = form.items.find(i => i.component_slot === slot)
    if (!item?.product_sku_id) return undefined
    return props.products.find(p => p.id === item.product_sku_id)
}

const setSku = (slot: string, skuId: string | null) => {
    const item = form.items.find(i => i.component_slot === slot)
    if (item) item.product_sku_id = skuId
}

// Compatibility warning logic
// Rule attribute format: "key: value" — matches spec label contains key AND spec value contains expected
const specMatchesAttribute = (specs: SpecRow[], attribute: string): boolean => {
    const colonIdx = attribute.indexOf(':')
    if (colonIdx === -1) {
        const expected = attribute.trim().toLowerCase()
        return specs.some(s => s.value.toLowerCase().includes(expected))
    }
    const key      = attribute.slice(0, colonIdx).trim().toLowerCase()
    const expected = attribute.slice(colonIdx + 1).trim().toLowerCase()
    return specs.some(s =>
        s.label.toLowerCase().includes(key) &&
        s.value.toLowerCase().includes(expected)
    )
}

interface CompatWarning {
    slotA: string
    labelA: string
    slotB: string
    labelB: string
    skuNameA: string
    skuNameB: string
    options: string   // human-readable list of acceptable rule options
}

const compatibilityWarnings = computed((): CompatWarning[] => {
    if (!props.rules?.length) return []

    // Group rules by (slot_a, slot_b) — one group = one slot pair check
    const groups = new Map<string, CompatibilityRule[]>()
    for (const rule of props.rules) {
        const key = `${rule.slot_a}|${rule.slot_b}`
        if (!groups.has(key)) groups.set(key, [])
        groups.get(key)!.push(rule)
    }

    const warnings: CompatWarning[] = []

    for (const [key, rules] of groups.entries()) {
        const [slotA, slotB] = key.split('|')
        const skuA = selectedSku(slotA)
        const skuB = selectedSku(slotB)
        if (!skuA || !skuB) continue

        // Compatible if ANY rule in this group is fully satisfied by both products
        const isCompatible = rules.some(rule =>
            specMatchesAttribute(skuA.specs, rule.attribute_a) &&
            specMatchesAttribute(skuB.specs, rule.attribute_b)
        )

        if (!isCompatible) {
            warnings.push({
                slotA,
                slotB,
                labelA:   SLOTS.find(s => s.key === slotA)?.label ?? slotA,
                labelB:   SLOTS.find(s => s.key === slotB)?.label ?? slotB,
                skuNameA: skuA.name,
                skuNameB: skuB.name,
                options:  rules.map(r => `${r.attribute_a} ↔ ${r.attribute_b}`).join(' | '),
            })
        }
    }
    return warnings
})

// Slots that have an active compatibility warning
const slotsWithWarning = computed(() =>
    new Set(compatibilityWarnings.value.flatMap(w => [w.slotA, w.slotB]))
)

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

                    <div data-tour="pc-package-form-info" class="rounded-xl border bg-white shadow-sm p-5 flex flex-col gap-4">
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
                    <div data-tour="pc-package-form-components" class="rounded-xl border bg-white shadow-sm p-5">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-4">
                            Pilih Komponen — klik slot untuk membuka pencarian produk
                        </p>
                        <!-- Required slots error banner (hanya muncul setelah klik submit) -->
                        <div v-if="submitAttempted && requiredFilled < requiredTotal"
                             class="mb-4 flex items-center gap-2 rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs text-red-700">
                            <AlertTriangle class="w-4 h-4 flex-shrink-0" />
                            Mohon lengkapi semua komponen wajib sebelum menyimpan paket.
                        </div>
                        <InputError :message="form.errors.items" class="mb-3" />

                        <div class="flex flex-col gap-3">
                            <ComponentSlotPicker
                                v-for="slot in SLOTS"
                                :key="slot.key"
                                :slot="slot"
                                :selected-sku="selectedSku(slot.key)"
                                :options="skuOptionsForSlot(slot.key)"
                                :has-error="false"
                                :has-warning="slotsWithWarning.has(slot.key)"
                                :filter-hint="slotFilterHint(slot.key)"
                                @select="(id) => setSku(slot.key, id)"
                            />
                        </div>

                        <!-- Compatibility Warnings -->
                        <div v-if="compatibilityWarnings.length > 0"
                             class="mt-4 flex flex-col gap-2">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-amber-600 flex items-center gap-1.5">
                                <AlertTriangle class="w-3.5 h-3.5" />
                                Peringatan Kompatibilitas ({{ compatibilityWarnings.length }})
                            </p>
                            <div v-for="(w, i) in compatibilityWarnings" :key="i"
                                 class="rounded-lg border border-amber-200 bg-amber-50 px-3.5 py-3 text-xs">
                                <p class="font-bold text-amber-800 mb-1.5 flex items-center gap-1">
                                    <AlertTriangle class="w-3 h-3 flex-shrink-0" />
                                    {{ w.labelA }} ↔ {{ w.labelB }} tidak kompatibel
                                </p>
                                <div class="flex flex-col gap-1 text-amber-700 pl-4">
                                    <span>
                                        <span class="font-semibold">{{ w.labelA }}:</span>
                                        <span class="italic"> {{ w.skuNameA }}</span>
                                    </span>
                                    <span>
                                        <span class="font-semibold">{{ w.labelB }}:</span>
                                        <span class="italic"> {{ w.skuNameB }}</span>
                                    </span>
                                    <span class="mt-1 text-amber-600">
                                        Harus memenuhi salah satu pasangan atribut:
                                        <code class="rounded bg-amber-100 px-1 font-mono">{{ w.options }}</code>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- All compatible -->
                        <div v-else-if="props.rules?.length && filledSlots >= 2"
                             class="mt-4 flex items-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs text-emerald-700">
                            <CheckCircle2 class="w-4 h-4 flex-shrink-0" />
                            Semua komponen yang dipilih lolos pengecekan kompatibilitas.
                        </div>
                    </div>
                </div>

            </form>
        </div>
    </AppLayout>
</template>
