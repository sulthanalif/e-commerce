<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import { Button } from '@/components/ui/button'
import Input from '@/components/ui/input/Input.vue'
import Label from '@/components/ui/label/Label.vue'
import InputError from '@/components/InputError.vue'
import SelectTags from '@/components/ui/select-tags/SelectTags.vue'
import {
    Select, SelectContent, SelectItem, SelectTrigger, SelectValue,
} from '@/components/ui/select'
import { ArrowLeft, Loader2, ShieldCheck, Search, Package, RefreshCw } from 'lucide-vue-next'

interface Slot {
    key: string
    label: string
    icon: string
    category: string
}

interface SlotProduct {
    id: string
    name: string
    product_code: string | null
    category_name: string
    image: string | null
}

const imgSrc = (image: string | null) => image ? `/storage/${image}` : '/images/default.jpg'
const onImgError = (e: Event) => { (e.target as HTMLImageElement).src = '/images/default.jpg' }

const props = defineProps<{
    slots: Slot[]
    slotProducts: SlotProduct[]
    anchor?: SlotProduct
    compatibleIds?: string[]
    configuredIds?: string[]
}>()

const isEdit = computed(() => !!props.anchor)

// --- Anchor product (only chosen in create mode; fixed in edit mode) ---
const selectedAnchor = ref<SlotProduct | null>(props.anchor ?? null)

const anchorSlot = computed(() =>
    props.slots.find(s => s.category === selectedAnchor.value?.category_name) ?? null
)

const otherSlots = computed(() =>
    props.slots.filter(s => s.key !== anchorSlot.value?.key)
)

// --- Anchor picker (step 1, create mode only) ---
const anchorSlotFilter = ref<string | null>(null)
const anchorQuery       = ref('')

const configuredIdSet = computed(() => new Set(props.configuredIds ?? []))

// Produk yang sudah punya kompatibilitas gak muncul di sini — harus diubah lewat "Edit" di index,
// biar gak ke-overwrite gak sengaja lewat alur "create".
const anchorMatches = computed(() => {
    const slot = props.slots.find(s => s.key === anchorSlotFilter.value)
    const q    = anchorQuery.value.trim().toLowerCase()
    return props.slotProducts.filter(p => {
        if (configuredIdSet.value.has(p.id)) return false
        if (slot && p.category_name !== slot.category) return false
        if (q && !p.name.toLowerCase().includes(q) && !(p.product_code ?? '').toLowerCase().includes(q)) return false
        return true
    })
})

// Render bertahap 10 per scroll, sama seperti SelectTags, biar list panjang gak sekaligus di-render semua
const ANCHOR_PAGE_SIZE = 10
const anchorVisibleCount = ref(ANCHOR_PAGE_SIZE)
const anchorCandidates = computed(() => anchorMatches.value.slice(0, anchorVisibleCount.value))

const onAnchorListScroll = (e: Event) => {
    const el = e.target as HTMLElement
    if (el.scrollTop + el.clientHeight >= el.scrollHeight - 32) {
        anchorVisibleCount.value = Math.min(anchorVisibleCount.value + ANCHOR_PAGE_SIZE, anchorMatches.value.length)
    }
}

watch([anchorSlotFilter, anchorQuery], () => { anchorVisibleCount.value = ANCHOR_PAGE_SIZE })

const pickAnchor = (p: SlotProduct) => {
    selectedAnchor.value = p
    selectedIds.value    = []
}

const changeAnchor = () => {
    selectedAnchor.value = null
    selectedIds.value    = []
}

// --- Compatible products per slot ---
const selectedIds = ref<string[]>(props.compatibleIds ?? [])

const optionsForSlot = (slotKey: string) => {
    const slot = props.slots.find(s => s.key === slotKey)
    if (!slot) return []
    return props.slotProducts
        .filter(p => p.category_name === slot.category)
        .map(p => ({ value: p.id, label: p.product_code ? `${p.name} (${p.product_code})` : p.name, image: p.image }))
}

const slotIdSet = (slotKey: string) => {
    const slot = props.slots.find(s => s.key === slotKey)
    if (!slot) return new Set<string>()
    return new Set(props.slotProducts.filter(p => p.category_name === slot.category).map(p => p.id))
}

const valuesForSlot = (slotKey: string): string[] => {
    const ids = slotIdSet(slotKey)
    return selectedIds.value.filter(id => ids.has(id))
}

const setValuesForSlot = (slotKey: string, values: string[]) => {
    const ids   = slotIdSet(slotKey)
    const rest  = selectedIds.value.filter(id => !ids.has(id))
    selectedIds.value = [...rest, ...values]
}

const totalSelected = computed(() => selectedIds.value.length)

// --- Form ---
const form = useForm({
    anchor_id:       props.anchor?.id ?? '',
    compatible_ids:  props.compatibleIds ?? [] as string[],
})

watch(selectedAnchor, (a) => { form.anchor_id = a?.id ?? '' })
watch(selectedIds, (v) => { form.compatible_ids = v }, { deep: true })

const onSubmit = () => {
    if (isEdit.value) {
        form.put(route('master.pc-compatibility.update', props.anchor!.id), { preserveScroll: true })
    } else {
        form.post(route('master.pc-compatibility.store'), { preserveScroll: true })
    }
}

const breadcrumbs = [
    { title: 'Kompatibilitas Produk', href: route('master.pc-compatibility.index') },
    { title: isEdit.value ? 'Edit' : 'Atur Kompatibilitas' },
]
</script>

<template>
    <Head :title="isEdit ? 'Edit Kompatibilitas' : 'Atur Kompatibilitas'" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-6 max-w-3xl mx-auto w-full">

            <!-- Back + Title -->
            <div class="flex items-center gap-3">
                <Link :href="route('master.pc-compatibility.index')">
                    <Button variant="ghost" size="sm" class="gap-1.5 text-muted-foreground">
                        <ArrowLeft class="w-4 h-4" /> Kembali
                    </Button>
                </Link>
                <div class="h-5 w-px bg-slate-200" />
                <h1 class="text-xl font-bold text-primary flex items-center gap-2">
                    <ShieldCheck class="w-5 h-5" />
                    {{ isEdit ? 'Edit Kompatibilitas' : 'Atur Kompatibilitas' }}
                </h1>
            </div>

            <!-- Step 1: pilih anchor (create mode only, belum pilih) -->
            <div v-if="!selectedAnchor" data-tour="pc-compatibility-anchor-picker" class="rounded-xl border bg-white shadow-sm p-5 flex flex-col gap-4">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Pilih Produk</p>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="grid gap-1.5">
                        <Label class="text-xs font-semibold">Komponen</Label>
                        <Select v-model="anchorSlotFilter">
                            <SelectTrigger>
                                <SelectValue placeholder="Semua komponen" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="s in slots" :key="s.key" :value="s.key">
                                    {{ s.icon }} {{ s.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                    <div class="grid gap-1.5">
                        <Label class="text-xs font-semibold">Cari Produk</Label>
                        <div class="relative">
                            <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-muted-foreground" />
                            <Input v-model="anchorQuery" placeholder="Cari nama atau kode produk..." class="pl-9" />
                        </div>
                    </div>
                </div>

                <div class="border rounded-lg divide-y max-h-72 overflow-y-auto" @scroll="onAnchorListScroll">
                    <button v-for="p in anchorCandidates" :key="p.id" type="button"
                            class="w-full text-left px-3 py-2.5 hover:bg-muted/50 transition-colors flex items-center gap-3"
                            @click="pickAnchor(p)">
                        <div class="relative h-9 w-9 shrink-0">
                            <div class="absolute inset-0 flex items-center justify-center rounded-md border border-dashed bg-muted/50">
                                <Package class="w-4 h-4 text-muted-foreground opacity-30" />
                            </div>
                            <img :src="imgSrc(p.image)" @error="onImgError"
                                 class="absolute inset-0 h-9 w-9 rounded-md border object-cover bg-white" />
                        </div>
                        <div class="min-w-0">
                            <div class="text-sm font-medium truncate">{{ p.name }}</div>
                            <div class="text-xs text-muted-foreground">{{ p.product_code }} &bull; {{ p.category_name }}</div>
                        </div>
                    </button>
                    <p v-if="!anchorCandidates.length" class="px-3 py-6 text-center text-xs text-muted-foreground">
                        Tidak ada produk ditemukan.
                    </p>
                    <p v-else-if="anchorCandidates.length < anchorMatches.length" class="py-1.5 text-center text-xs text-muted-foreground">
                        Scroll untuk memuat lebih banyak... ({{ anchorCandidates.length }}/{{ anchorMatches.length }})
                    </p>
                </div>
            </div>

            <!-- Step 2: atur kompatibilitas per komponen lain -->
            <form v-else @submit.prevent="onSubmit" class="flex flex-col gap-5">

                <div class="rounded-xl border bg-white shadow-sm p-5 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="relative h-11 w-11 shrink-0">
                            <div class="absolute inset-0 flex items-center justify-center rounded-md border border-dashed bg-muted/50">
                                <Package class="w-4 h-4 text-muted-foreground opacity-30" />
                            </div>
                            <img :src="imgSrc(selectedAnchor.image)" @error="onImgError"
                                 class="absolute inset-0 h-11 w-11 rounded-md border object-cover bg-white" />
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Produk Terpilih</p>
                            <p class="font-semibold flex items-center gap-1.5 truncate">
                                {{ anchorSlot?.icon }} {{ selectedAnchor.name }}
                            </p>
                            <p class="text-xs text-muted-foreground">{{ selectedAnchor.product_code }} &bull; {{ selectedAnchor.category_name }}</p>
                        </div>
                    </div>
                    <Button v-if="!isEdit" type="button" variant="outline" size="sm" class="gap-1.5 shrink-0" @click="changeAnchor">
                        <RefreshCw class="w-3.5 h-3.5" /> Ganti Produk
                    </Button>
                </div>
                <InputError :message="form.errors.anchor_id" />

                <div data-tour="pc-compatibility-slots" class="rounded-xl border bg-white shadow-sm p-5 flex flex-col gap-4">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-400">
                        Kompatibel Dengan ({{ totalSelected }} produk dipilih)
                    </p>

                    <div v-for="slot in otherSlots" :key="slot.key" class="grid gap-1.5">
                        <Label class="text-xs font-semibold flex items-center gap-1.5">
                            {{ slot.icon }} {{ slot.label }}
                        </Label>
                        <SelectTags
                            :model-value="valuesForSlot(slot.key)"
                            @update:model-value="(v) => setValuesForSlot(slot.key, v)"
                            :options="optionsForSlot(slot.key)"
                            :placeholder="`Pilih produk ${slot.label}...`"
                            :empty-text="`Belum ada produk di kategori ${slot.category}.`"
                        />
                    </div>
                </div>

                <!-- Actions -->
                <div class="flex items-center justify-end gap-3">
                    <Link :href="route('master.pc-compatibility.index')">
                        <Button type="button" variant="outline">Batal</Button>
                    </Link>
                    <Button type="submit" :disabled="form.processing" class="gap-2 bg-blue-600 hover:bg-blue-700 font-bold uppercase tracking-widest text-xs">
                        <Loader2 v-if="form.processing" class="h-3.5 w-3.5 animate-spin" />
                        {{ isEdit ? 'Simpan Perubahan' : 'Simpan Kompatibilitas' }}
                    </Button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
