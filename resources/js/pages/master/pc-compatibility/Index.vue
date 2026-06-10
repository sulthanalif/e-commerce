<script setup lang="ts">
import { ref, computed } from 'vue'
import { Head, Link, usePage, router } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import { Button } from '@/components/ui/button'
import { Badge } from '@/components/ui/badge'
import ConfirmDialog from '@/components/AlertDialog.vue'
import { Plus, Pencil, Trash2, ShieldCheck, ArrowRight } from 'lucide-vue-next'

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

const props = defineProps<{
    rules: Rule[]
}>()

const page = usePage()
const flash = computed(() => (page.props as any).flash ?? {})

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

const SLOT_BADGE_VARIANT: Record<string, string> = {
    cpu:     'bg-blue-100 text-blue-700 border-blue-200',
    gpu:     'bg-purple-100 text-purple-700 border-purple-200',
    mobo:    'bg-green-100 text-green-700 border-green-200',
    ram:     'bg-yellow-100 text-yellow-700 border-yellow-200',
    ssd:     'bg-red-100 text-red-700 border-red-200',
    psu:     'bg-orange-100 text-orange-700 border-orange-200',
    case:    'bg-slate-100 text-slate-600 border-slate-200',
    cooling: 'bg-sky-100 text-sky-700 border-sky-200',
}
const slotBadgeClass = (slot: string) =>
    SLOT_BADGE_VARIANT[slot] ?? 'bg-slate-100 text-slate-600 border-slate-200'

// Delete
const deleteTarget  = ref<Rule | null>(null)
const isDeleteOpen  = ref(false)
const isDeleteLoading = ref(false)

const openDelete = (rule: Rule) => {
    deleteTarget.value = rule
    isDeleteOpen.value = true
}

const onDelete = () => {
    if (!deleteTarget.value) return
    isDeleteLoading.value = true
    router.delete(route('master.pc-compatibility.destroy', deleteTarget.value.id), {
        preserveScroll: true,
        onSuccess: () => { isDeleteOpen.value = false },
        onFinish:  () => { isDeleteLoading.value = false },
    })
}

const breadcrumbs = [{ title: 'Kompatibilitas PC', href: route('master.pc-compatibility.index') }]
</script>

<template>
    <Head title="Kompatibilitas PC" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-6">

            <!-- Page Header -->
            <div class="flex items-start justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Kompatibilitas PC</h1>
                    <p class="text-sm text-muted-foreground mt-1">
                        Definisikan aturan kompatibilitas antar komponen — socket CPU/Mobo, tipe RAM, form factor, dan lainnya.
                    </p>
                </div>
                <Link :href="route('master.pc-compatibility.create')">
                    <Button data-tour="pc-compatibility-add-btn" class="gap-2">
                        <Plus class="h-4 w-4" />
                        Tambah Aturan
                    </Button>
                </Link>
            </div>

            <!-- Flash -->
            <div v-if="flash.success"
                 class="flex items-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
                <ShieldCheck class="h-4 w-4 flex-shrink-0" />
                {{ flash.success }}
            </div>

            <!-- Table card -->
            <div data-tour="pc-compatibility-table" class="rounded-xl border bg-card shadow-sm overflow-hidden">

                <!-- Empty state -->
                <div v-if="rules.length === 0" class="flex flex-col items-center justify-center py-16 text-center">
                    <ShieldCheck class="h-12 w-12 text-muted-foreground/30 mb-3" />
                    <p class="text-sm font-semibold text-muted-foreground">Belum ada aturan kompatibilitas</p>
                    <p class="text-xs text-muted-foreground mt-1 mb-4">Tambahkan aturan pertama untuk mulai memvalidasi komponen.</p>
                    <Link :href="route('master.pc-compatibility.create')">
                        <Button variant="outline" class="gap-2">
                            <Plus class="h-4 w-4" /> Tambah Aturan
                        </Button>
                    </Link>
                </div>

                <!-- Table -->
                <div v-else class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b bg-muted/40">
                                <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-muted-foreground">
                                    Nama Aturan
                                </th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-muted-foreground">
                                    Kompatibilitas
                                </th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-muted-foreground">
                                    Status
                                </th>
                                <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-muted-foreground">
                                    Aksi
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            <tr v-for="rule in rules" :key="rule.id"
                                class="transition-colors hover:bg-muted/30">

                                <!-- Name + notes -->
                                <td class="px-5 py-3.5">
                                    <p class="font-semibold text-foreground">{{ rule.name }}</p>
                                    <p v-if="rule.notes" class="text-xs text-muted-foreground mt-0.5">{{ rule.notes }}</p>
                                </td>

                                <!-- Compatibility visual -->
                                <td class="px-4 py-3.5">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <!-- Slot A -->
                                        <div class="flex items-center gap-1.5">
                                            <span class="text-sm">{{ slotIcon(rule.slot_a) }}</span>
                                            <Badge variant="outline" :class="['text-xs font-semibold', slotBadgeClass(rule.slot_a)]">
                                                {{ slotLabel(rule.slot_a) }}
                                            </Badge>
                                            <code class="rounded bg-muted px-1.5 py-0.5 text-xs font-mono text-foreground/80">
                                                {{ rule.attribute_a }}
                                            </code>
                                        </div>

                                        <ArrowRight class="h-3.5 w-3.5 text-muted-foreground flex-shrink-0" />

                                        <!-- Slot B -->
                                        <div class="flex items-center gap-1.5">
                                            <span class="text-sm">{{ slotIcon(rule.slot_b) }}</span>
                                            <Badge variant="outline" :class="['text-xs font-semibold', slotBadgeClass(rule.slot_b)]">
                                                {{ slotLabel(rule.slot_b) }}
                                            </Badge>
                                            <code class="rounded bg-muted px-1.5 py-0.5 text-xs font-mono text-foreground/80">
                                                {{ rule.attribute_b }}
                                            </code>
                                        </div>
                                    </div>
                                </td>

                                <!-- Status -->
                                <td class="px-4 py-3.5">
                                    <Badge variant="outline"
                                           :class="rule.is_active
                                               ? 'bg-emerald-100 text-emerald-700 border-emerald-200'
                                               : 'bg-slate-100 text-slate-500 border-slate-200'">
                                        {{ rule.is_active ? 'Aktif' : 'Non-aktif' }}
                                    </Badge>
                                </td>

                                <!-- Actions -->
                                <td class="px-5 py-3.5 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <Link :href="route('master.pc-compatibility.edit', rule.id)">
                                            <Button variant="ghost" size="sm" class="gap-1.5 h-8 px-3 text-xs">
                                                <Pencil class="h-3.5 w-3.5" /> Edit
                                            </Button>
                                        </Link>
                                        <Button variant="ghost" size="sm"
                                                class="gap-1.5 h-8 px-3 text-xs text-destructive hover:text-destructive hover:bg-destructive/10"
                                                @click="openDelete(rule)">
                                            <Trash2 class="h-3.5 w-3.5" /> Hapus
                                        </Button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Footer count -->
                <div v-if="rules.length > 0"
                     class="border-t bg-muted/20 px-5 py-2.5 text-xs text-muted-foreground">
                    {{ rules.length }} aturan kompatibilitas
                </div>
            </div>

        </div>

        <!-- Delete Confirm -->
        <ConfirmDialog
            v-model:open="isDeleteOpen"
            title="Hapus Aturan Kompatibilitas?"
            :description="`Aturan '${deleteTarget?.name}' akan dihapus permanen. Lanjutkan?`"
            confirm-text="Ya, Hapus"
            variant="destructive"
            :is-loading="isDeleteLoading"
            @confirm="onDelete"
        />

    </AppLayout>
</template>

