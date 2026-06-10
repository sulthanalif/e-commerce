<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import { Button } from '@/components/ui/button'
import Input from '@/components/ui/input/Input.vue'
import Label from '@/components/ui/label/Label.vue'
import { Textarea } from '@/components/ui/textarea'
import { Switch } from '@/components/ui/switch'
import InputError from '@/components/InputError.vue'
import {
    Select, SelectContent, SelectItem, SelectTrigger, SelectValue,
} from '@/components/ui/select'
import { ArrowLeft, ArrowRight, Info, Loader2, ShieldCheck } from 'lucide-vue-next'

interface Rule {
    id: string
    name: string
    slot_a: string
    attribute_a: string
    slot_b: string
    attribute_b: string
    is_active: boolean
    notes: string | null
}

interface SpecSuggestion {
    label: string
    value: string
    attribute: string
}

const props = defineProps<{
    rule?: Rule
    specSuggestions: Record<string, SpecSuggestion[]>
}>()

const isEdit = !!props.rule

const SLOT_OPTIONS = [
    { value: 'cpu',     label: 'CPU' },
    { value: 'gpu',     label: 'GPU' },
    { value: 'mobo',    label: 'Motherboard' },
    { value: 'ram',     label: 'RAM' },
    { value: 'ssd',     label: 'Storage (SSD/HDD)' },
    { value: 'psu',     label: 'PSU' },
    { value: 'case',    label: 'PC Case' },
    { value: 'cooling', label: 'CPU Cooler' },
]

const SLOT_ICONS: Record<string, string> = {
    cpu: '🧠', gpu: '🖥️', mobo: '📋', ram: '💾',
    ssd: '💿', psu: '⚡', case: '📦', cooling: '❄️',
}

const slotLabel = (key: string) => SLOT_OPTIONS.find(s => s.value === key)?.label ?? key
const slotIcon  = (key: string) => SLOT_ICONS[key] ?? '🔩'

const suggestionsFor = (slot: string) => props.specSuggestions[slot] ?? []

const form = useForm({
    name:        props.rule?.name        ?? '',
    slot_a:      props.rule?.slot_a      ?? 'cpu',
    attribute_a: props.rule?.attribute_a ?? '',
    slot_b:      props.rule?.slot_b      ?? 'mobo',
    attribute_b: props.rule?.attribute_b ?? '',
    is_active:   props.rule?.is_active   ?? true,
    notes:       props.rule?.notes       ?? '',
})

const onSubmit = () => {
    if (isEdit) {
        form.put(route('master.pc-compatibility.update', props.rule!.id), {
            preserveScroll: true,
        })
    } else {
        form.post(route('master.pc-compatibility.store'), {
            preserveScroll: true,
        })
    }
}

const breadcrumbs = [
    { title: 'Kompatibilitas PC', href: route('master.pc-compatibility.index') },
    { title: isEdit ? 'Edit Aturan' : 'Tambah Aturan' },
]
</script>

<template>
    <Head :title="isEdit ? 'Edit Aturan Kompatibilitas' : 'Tambah Aturan Kompatibilitas'" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-6 max-w-3xl mx-auto w-full">

            <!-- Page Header -->
            <div class="flex items-center gap-3">
                <Link :href="route('master.pc-compatibility.index')">
                    <Button variant="ghost" size="sm" class="gap-1.5 text-muted-foreground">
                        <ArrowLeft class="w-4 h-4" /> Kembali
                    </Button>
                </Link>
                <div class="h-5 w-px bg-slate-200" />
                <h1 class="text-xl font-bold text-primary flex items-center gap-2">
                    <ShieldCheck class="w-5 h-5" />
                    {{ isEdit ? 'Edit Aturan Kompatibilitas' : 'Tambah Aturan Kompatibilitas' }}
                </h1>
            </div>

            <form @submit.prevent="onSubmit" class="flex flex-col gap-5">

                <!-- Card: Nama & Status -->
                <div data-tour="pc-compatibility-form" class="rounded-xl border bg-white shadow-sm p-5 flex flex-col gap-4">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Informasi Aturan</p>

                    <div class="grid gap-1.5">
                        <Label class="text-xs font-semibold">Nama Aturan</Label>
                        <Input v-model="form.name" placeholder="Contoh: AM5 CPU ↔ AM5 Motherboard" />
                        <InputError :message="form.errors.name" />
                    </div>

                    <div class="grid gap-1.5">
                        <Label class="text-xs font-semibold">
                            Catatan <span class="font-normal text-muted-foreground">(Opsional)</span>
                        </Label>
                        <Textarea v-model="form.notes" rows="2"
                                  placeholder="Keterangan tambahan mengenai aturan ini..." class="text-xs" />
                        <InputError :message="form.errors.notes" />
                    </div>

                    <div class="flex items-center gap-3 rounded-lg border bg-muted/20 px-3 py-2.5">
                        <Switch :checked="form.is_active"
                                @update:checked="(v: boolean) => form.is_active = v" />
                        <div>
                            <p class="text-xs font-semibold">{{ form.is_active ? 'Aktif' : 'Non-aktif' }}</p>
                            <p class="text-[11px] text-muted-foreground">
                                {{ form.is_active ? 'Aturan ini digunakan untuk validasi kompatibilitas.' : 'Aturan ini diabaikan saat validasi.' }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Info box -->
                <div class="flex items-start gap-2 rounded-lg border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-700">
                    <Info class="h-4 w-4 flex-shrink-0 mt-0.5" />
                    <span>
                        Pilih tipe komponen terlebih dahulu, lalu klik salah satu
                        <strong>chip spesifikasi</strong> di bawah untuk mengisi atribut secara otomatis.
                        Sistem akan mencocokkan produk berdasarkan atribut ini.
                    </span>
                </div>

                <!-- Card: Komponen A -->
                <div class="rounded-xl border bg-white shadow-sm p-5 flex flex-col gap-4">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Komponen A</p>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="grid gap-1.5">
                            <Label class="text-xs font-semibold">Tipe Komponen</Label>
                            <Select v-model="form.slot_a">
                                <SelectTrigger>
                                    <SelectValue placeholder="Pilih tipe..." />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem v-for="s in SLOT_OPTIONS" :key="s.value" :value="s.value">
                                        {{ slotIcon(s.value) }} {{ s.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError :message="form.errors.slot_a" />
                        </div>
                        <div class="grid gap-1.5">
                            <Label class="text-xs font-semibold">Atribut / Nilai</Label>
                            <Input v-model="form.attribute_a"
                                   :placeholder="suggestionsFor(form.slot_a)[0]?.attribute ?? 'Pilih dari chip di bawah...'" />
                            <InputError :message="form.errors.attribute_a" />
                        </div>
                    </div>

                    <!-- Suggestion chips slot A -->
                    <div v-if="suggestionsFor(form.slot_a).length" class="flex flex-col gap-2">
                        <p class="text-xs text-muted-foreground font-medium flex items-center gap-1">
                            <Info class="h-3.5 w-3.5" />
                            Spesifikasi dari produk {{ slotLabel(form.slot_a) }} yang tersedia di database:
                        </p>
                        <div class="flex flex-wrap gap-1.5">
                            <button
                                v-for="s in suggestionsFor(form.slot_a)"
                                :key="s.attribute"
                                type="button"
                                class="spec-chip"
                                :class="form.attribute_a === s.attribute ? 'spec-chip-active' : ''"
                                @click="form.attribute_a = s.attribute"
                            >
                                <span class="spec-chip-label">{{ s.label }}</span>
                                <span class="spec-chip-sep">:</span>
                                <span class="spec-chip-value">{{ s.value }}</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Arrow divider -->
                <div class="flex items-center justify-center gap-3 text-sm text-muted-foreground font-medium">
                    <div class="h-px flex-1 bg-border" />
                    <div class="flex items-center gap-2 px-3 py-1.5 rounded-full border bg-muted/30">
                        <ArrowRight class="h-4 w-4" />
                        <span>harus cocok dengan</span>
                        <ArrowRight class="h-4 w-4" />
                    </div>
                    <div class="h-px flex-1 bg-border" />
                </div>

                <!-- Card: Komponen B -->
                <div class="rounded-xl border bg-white shadow-sm p-5 flex flex-col gap-4">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Komponen B</p>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="grid gap-1.5">
                            <Label class="text-xs font-semibold">Tipe Komponen</Label>
                            <Select v-model="form.slot_b">
                                <SelectTrigger>
                                    <SelectValue placeholder="Pilih tipe..." />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem v-for="s in SLOT_OPTIONS" :key="s.value" :value="s.value">
                                        {{ slotIcon(s.value) }} {{ s.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError :message="form.errors.slot_b" />
                        </div>
                        <div class="grid gap-1.5">
                            <Label class="text-xs font-semibold">Atribut / Nilai</Label>
                            <Input v-model="form.attribute_b"
                                   :placeholder="suggestionsFor(form.slot_b)[0]?.attribute ?? 'Pilih dari chip di bawah...'" />
                            <InputError :message="form.errors.attribute_b" />
                        </div>
                    </div>

                    <!-- Suggestion chips slot B -->
                    <div v-if="suggestionsFor(form.slot_b).length" class="flex flex-col gap-2">
                        <p class="text-xs text-muted-foreground font-medium flex items-center gap-1">
                            <Info class="h-3.5 w-3.5" />
                            Spesifikasi dari produk {{ slotLabel(form.slot_b) }} yang tersedia di database:
                        </p>
                        <div class="flex flex-wrap gap-1.5">
                            <button
                                v-for="s in suggestionsFor(form.slot_b)"
                                :key="s.attribute"
                                type="button"
                                class="spec-chip"
                                :class="form.attribute_b === s.attribute ? 'spec-chip-active' : ''"
                                @click="form.attribute_b = s.attribute"
                            >
                                <span class="spec-chip-label">{{ s.label }}</span>
                                <span class="spec-chip-sep">:</span>
                                <span class="spec-chip-value">{{ s.value }}</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Actions -->
                <div class="flex items-center justify-end gap-3">
                    <Link :href="route('master.pc-compatibility.index')">
                        <Button type="button" variant="outline">Batal</Button>
                    </Link>
                    <Button type="submit" :disabled="form.processing" class="gap-2 bg-blue-600 hover:bg-blue-700 font-bold uppercase tracking-widest text-xs">
                        <Loader2 v-if="form.processing" class="h-3.5 w-3.5 animate-spin" />
                        {{ isEdit ? 'Simpan Perubahan' : 'Tambah Aturan' }}
                    </Button>
                </div>

            </form>
        </div>
    </AppLayout>
</template>

<style scoped>
.spec-chip {
    display: inline-flex;
    align-items: center;
    gap: 0.2rem;
    padding: 0.3125rem 0.625rem;
    border-radius: 6px;
    border: 1.5px solid #e2e8f0;
    background: #fff;
    cursor: pointer;
    font-size: 0.75rem;
    line-height: 1.4;
    transition: border-color 0.12s, background 0.12s;
    text-align: left;
}

.spec-chip:hover {
    border-color: #93c5fd;
    background: #eff6ff;
}

.spec-chip-active {
    border-color: #3b82f6 !important;
    background: #dbeafe !important;
}

.spec-chip-label {
    font-weight: 700;
    color: #475569;
    flex-shrink: 0;
}

.spec-chip-sep {
    color: #94a3b8;
    flex-shrink: 0;
}

.spec-chip-value {
    color: #1e293b;
}
</style>
