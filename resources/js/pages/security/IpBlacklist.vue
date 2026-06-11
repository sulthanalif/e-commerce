<script setup lang="ts">
import { h, ref, computed } from 'vue'
import { Head, usePage, useForm, router } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import DataTable from '@/components/ui/data-table/DataTable.vue'
import { type ColumnDef } from '@tanstack/vue-table'
import {
    Plus, Pencil, Trash2, ShieldOff, ShieldCheck,
    ToggleLeft, ToggleRight, Clock, Infinity
} from 'lucide-vue-next'
import { Button } from '@/components/ui/button'
import { Badge } from '@/components/ui/badge'
import {
    Dialog, DialogContent, DialogHeader, DialogTitle, DialogFooter
} from '@/components/ui/dialog'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import {
    Select, SelectContent, SelectItem, SelectTrigger, SelectValue
} from '@/components/ui/select'
import ConfirmDialog from '@/components/AlertDialog.vue'
import { useDataTable } from '@/composables/useDataTable'
import { type PaginatedResponse } from '@/types'

interface IpEntry {
    id: string
    ip_address: string
    reason: string | null
    type: 'permanent' | 'temporary'
    blocked_until: string | null
    is_active: boolean
    is_expired: boolean
    created_by: string | null
    created_at: string
}

const page = usePage()
const authPermissions = page.props.auth.permissions as string[]
const canCreate = computed(() => authPermissions.includes('ip-blacklist-create'))
const canEdit   = computed(() => authPermissions.includes('ip-blacklist-edit'))
const canDelete = computed(() => authPermissions.includes('ip-blacklist-delete'))
const canToggle = computed(() => authPermissions.includes('ip-blacklist-toggle'))

const props = defineProps<{
    blacklists: PaginatedResponse<IpEntry>
    filters: Record<string, string>
}>()

const { handlePageChange, handlePerPageChange, handleSearchChange } = useDataTable({
    routeName: 'ip-blacklists.index',
    componentKey: 'blacklists',
})

// ── Form Dialog ────────────────────────────────────────────────────────────────
const isFormOpen  = ref(false)
const isEditMode  = ref(false)
const editingId   = ref<string | null>(null)

const form = useForm({
    ip_address: '',
    reason: '',
    type: 'temporary' as 'permanent' | 'temporary',
    blocked_until: '',
})

const openCreateDialog = () => {
    form.reset()
    form.clearErrors()
    isEditMode.value  = false
    editingId.value   = null
    isFormOpen.value  = true
}

const openEditDialog = (entry: IpEntry) => {
    form.ip_address    = entry.ip_address
    form.reason        = entry.reason ?? ''
    form.type          = entry.type
    form.blocked_until = entry.blocked_until
        ? new Date(entry.blocked_until).toISOString().slice(0, 16)
        : ''
    isEditMode.value  = true
    editingId.value   = entry.id
    isFormOpen.value  = true
}

const submitForm = () => {
    if (isEditMode.value && editingId.value) {
        form.put(route('ip-blacklists.update', editingId.value), {
            preserveScroll: true,
            onSuccess: () => { isFormOpen.value = false },
        })
    } else {
        form.post(route('ip-blacklists.store'), {
            preserveScroll: true,
            onSuccess: () => { isFormOpen.value = false },
        })
    }
}

// ── Delete ─────────────────────────────────────────────────────────────────────
const deleteForm      = useForm({ id: '', ip_address: '' })
const isDeleteOpen    = ref(false)
const isDeleteLoading = ref(false)

const openDeleteDialog = (entry: IpEntry) => {
    deleteForm.id         = entry.id
    deleteForm.ip_address = entry.ip_address
    isDeleteOpen.value    = true
}

const onDelete = () => {
    isDeleteLoading.value = true
    deleteForm.delete(route('ip-blacklists.destroy', deleteForm.id), {
        preserveScroll: true,
        onSuccess: () => { isDeleteOpen.value = false },
        onFinish:  () => { isDeleteLoading.value = false },
    })
}

// ── Toggle Active ──────────────────────────────────────────────────────────────
const toggleForm = useForm({})
const doToggle = (entry: IpEntry) => {
    toggleForm.patch(route('ip-blacklists.toggle-active', entry.id), {
        preserveScroll: true,
    })
}

// ── Helpers ───────────────────────────────────────────────────────────────────
const formatDate = (iso: string | null) => {
    if (!iso) return '-'
    return new Date(iso).toLocaleString('id-ID', {
        day: '2-digit', month: 'short', year: 'numeric',
        hour: '2-digit', minute: '2-digit',
    })
}

const statusBadge = (entry: IpEntry) => {
    if (!entry.is_active)  return { label: 'Nonaktif',  class: 'bg-slate-100 text-slate-500 border-slate-200' }
    if (entry.is_expired)  return { label: 'Kadaluarsa', class: 'bg-yellow-100 text-yellow-700 border-yellow-200' }
    return { label: 'Aktif', class: 'bg-emerald-100 text-emerald-700 border-emerald-200' }
}

// ── Table Columns ──────────────────────────────────────────────────────────────
const columns: ColumnDef<IpEntry>[] = [
    {
        accessorKey: 'ip_address',
        header: 'IP Address',
        cell: ({ row }) => h('div', { class: 'font-mono font-semibold text-sm' }, row.getValue('ip_address')),
    },
    {
        accessorKey: 'type',
        header: 'Tipe',
        cell: ({ row }) => {
            const type = row.original.type
            return h('div', { class: 'flex items-center gap-1.5' }, [
                h(type === 'permanent' ? Infinity : Clock, { class: 'h-3.5 w-3.5 text-muted-foreground' }),
                h('span', { class: 'text-sm capitalize' }, type === 'permanent' ? 'Permanen' : 'Sementara'),
            ])
        },
    },
    {
        accessorKey: 'blocked_until',
        header: 'Berlaku Hingga',
        cell: ({ row }) => {
            const entry = row.original
            if (entry.type === 'permanent') {
                return h('span', { class: 'text-sm text-muted-foreground italic' }, 'Selamanya')
            }
            return h('span', { class: `text-sm ${entry.is_expired ? 'text-yellow-600 line-through' : ''}` }, formatDate(entry.blocked_until))
        },
    },
    {
        accessorKey: 'reason',
        header: 'Alasan',
        cell: ({ row }) => h('span', { class: 'text-sm text-muted-foreground' }, row.original.reason || '-'),
    },
    {
        accessorKey: 'is_active',
        header: 'Status',
        cell: ({ row }) => {
            const entry = row.original
            const badge = statusBadge(entry)

            if (canToggle.value && !entry.is_expired) {
                return h(Button, {
                    variant: 'outline',
                    size: 'sm',
                    class: `h-7 gap-1.5 text-xs border ${badge.class}`,
                    onClick: () => doToggle(entry),
                }, () => [
                    h(entry.is_active ? ToggleRight : ToggleLeft, { class: 'h-3.5 w-3.5' }),
                    badge.label,
                ])
            }

            return h(Badge, { variant: 'outline', class: `text-xs ${badge.class}` }, () => badge.label)
        },
    },
    {
        accessorKey: 'created_by',
        header: 'Diblokir Oleh',
        cell: ({ row }) => h('span', { class: 'text-sm' }, row.original.created_by || 'Sistem'),
    },
    {
        accessorKey: 'created_at',
        header: 'Ditambahkan',
        cell: ({ row }) => h('span', { class: 'text-sm text-muted-foreground' }, formatDate(row.original.created_at)),
    },
]

const actionList = computed(() => [
    ...(canEdit.value ? [{
        label: 'Edit',
        icon: Pencil,
        onClick: (entry: IpEntry) => openEditDialog(entry),
    }] : []),
    ...(canDelete.value ? [{
        label: 'Hapus',
        icon: Trash2,
        class: 'text-destructive focus:text-destructive',
        onClick: (entry: IpEntry) => openDeleteDialog(entry),
    }] : []),
])

const breadcrumbs = [
    { title: 'Manajemen Akses', href: '#' },
    { title: 'IP Blacklist', href: route('ip-blacklists.index') },
]
</script>

<template>
    <Head title="IP Blacklist" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-6">

            <!-- Header -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">IP Blacklist</h1>
                    <p class="text-sm text-muted-foreground mt-1">
                        Kelola daftar IP yang diblokir dari mengakses sistem.
                    </p>
                </div>
                <Button v-if="canCreate" class="gap-2" @click="openCreateDialog">
                    <Plus class="h-4 w-4" />
                    Blokir IP
                </Button>
            </div>

            <!-- Stats -->
            <div class="grid grid-cols-3 gap-4">
                <div class="rounded-xl border bg-card p-4 flex items-center gap-3">
                    <div class="p-2 rounded-lg bg-red-100">
                        <ShieldOff class="h-5 w-5 text-red-600" />
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground">Total Diblokir</p>
                        <p class="text-xl font-bold">{{ blacklists.total }}</p>
                    </div>
                </div>
                <div class="rounded-xl border bg-card p-4 flex items-center gap-3">
                    <div class="p-2 rounded-lg bg-emerald-100">
                        <ShieldCheck class="h-5 w-5 text-emerald-600" />
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground">Aktif</p>
                        <p class="text-xl font-bold">
                            {{ blacklists.data.filter(e => e.is_active && !e.is_expired).length }}
                        </p>
                    </div>
                </div>
                <div class="rounded-xl border bg-card p-4 flex items-center gap-3">
                    <div class="p-2 rounded-lg bg-violet-100">
                        <Infinity class="h-5 w-5 text-violet-600" />
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground">Permanen</p>
                        <p class="text-xl font-bold">
                            {{ blacklists.data.filter(e => e.type === 'permanent' && e.is_active).length }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- Table -->
            <div class="rounded-xl border bg-card shadow-sm overflow-hidden">
                <DataTable
                    :data="blacklists.data"
                    :columns="columns"
                    :total="blacklists.total"
                    :per-page="blacklists.per_page"
                    :current-page="blacklists.current_page"
                    :actions="actionList.length > 0"
                    :action-list="actionList"
                    search-placeholder="Cari IP atau alasan..."
                    @page-change="handlePageChange"
                    @per-page-change="handlePerPageChange"
                    @search-change="handleSearchChange"
                />
            </div>
        </div>

        <!-- Form Dialog -->
        <Dialog v-model:open="isFormOpen">
            <DialogContent class="max-w-md">
                <DialogHeader>
                    <DialogTitle class="flex items-center gap-2">
                        <ShieldOff class="h-5 w-5 text-destructive" />
                        {{ isEditMode ? 'Edit Blacklist IP' : 'Blokir IP Baru' }}
                    </DialogTitle>
                </DialogHeader>

                <form class="space-y-4" @submit.prevent="submitForm">
                    <div class="space-y-1.5">
                        <Label for="ip_address">IP Address <span class="text-destructive">*</span></Label>
                        <Input
                            id="ip_address"
                            v-model="form.ip_address"
                            placeholder="Contoh: 192.168.1.1"
                            :class="{ 'border-destructive': form.errors.ip_address }"
                        />
                        <p v-if="form.errors.ip_address" class="text-xs text-destructive">
                            {{ form.errors.ip_address }}
                        </p>
                    </div>

                    <div class="space-y-1.5">
                        <Label for="type">Tipe Blokir <span class="text-destructive">*</span></Label>
                        <Select v-model="form.type">
                            <SelectTrigger>
                                <SelectValue placeholder="Pilih tipe" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="temporary">
                                    <div class="flex items-center gap-2">
                                        <Clock class="h-4 w-4" /> Sementara
                                    </div>
                                </SelectItem>
                                <SelectItem value="permanent">
                                    <div class="flex items-center gap-2">
                                        <Infinity class="h-4 w-4" /> Permanen
                                    </div>
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div v-if="form.type === 'temporary'" class="space-y-1.5">
                        <Label for="blocked_until">Berlaku Hingga <span class="text-destructive">*</span></Label>
                        <Input
                            id="blocked_until"
                            v-model="form.blocked_until"
                            type="datetime-local"
                            :min="new Date().toISOString().slice(0, 16)"
                            :class="{ 'border-destructive': form.errors.blocked_until }"
                        />
                        <p v-if="form.errors.blocked_until" class="text-xs text-destructive">
                            {{ form.errors.blocked_until }}
                        </p>
                    </div>

                    <div class="space-y-1.5">
                        <Label for="reason">Alasan</Label>
                        <Input
                            id="reason"
                            v-model="form.reason"
                            placeholder="Opsional — misal: brute force login"
                            :class="{ 'border-destructive': form.errors.reason }"
                        />
                        <p v-if="form.errors.reason" class="text-xs text-destructive">
                            {{ form.errors.reason }}
                        </p>
                    </div>

                    <DialogFooter>
                        <Button type="button" variant="outline" @click="isFormOpen = false">
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            :variant="isEditMode ? 'default' : 'destructive'"
                            :disabled="form.processing"
                        >
                            {{ isEditMode ? 'Simpan Perubahan' : 'Blokir IP' }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Delete Confirmation -->
        <ConfirmDialog
            v-model:open="isDeleteOpen"
            title="Hapus Blacklist IP?"
            :description="`IP '${deleteForm.ip_address}' akan dihapus dari daftar blacklist. IP tersebut akan bisa mengakses sistem kembali.`"
            confirm-text="Ya, Hapus"
            variant="destructive"
            :is-loading="isDeleteLoading"
            @confirm="onDelete"
        />
    </AppLayout>
</template>
