<script setup lang="ts">
import { h, ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import DataTable, { type ActionItem } from '@/components/ui/data-table/DataTable.vue'
import { type ColumnDef } from '@tanstack/vue-table'
import { type PaginatedResponse } from '@/types'
import { useDataTable } from '@/composables/useDataTable'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import {
    Select, SelectContent, SelectItem,
    SelectTrigger, SelectValue,
} from '@/components/ui/select'
import { ClipboardList, Eye, Plus, Search, X } from 'lucide-vue-next'
import { formatDateTime } from '@/lib/utils'

interface Order {
    id: string
    order_number: string
    user: { name: string; email: string } | null
    sales: { name: string } | null
    receiver_name: string
    receiver_phone: string
    status: string
    status_label: string
    grand_total: number
    payment_method: string
    courier: string | null
    courier_service: string | null
    created_at: string
    paid_at: string | null
}

const props = defineProps<{
    orders: PaginatedResponse<Order>
    filters: { search?: string; status?: string }
}>()

const { handlePageChange, handlePerPageChange, handleSearchChange } = useDataTable({
    routeName: 'transactions.orders.index',
    componentKey: 'orders',
})

const fmt = (n: number) => 'Rp ' + n.toLocaleString('id-ID')

const STATUS_OPTIONS = [
    { value: '__all__', label: 'Semua Status' },
    { value: 'pending',     label: 'Menunggu Bayar' },
    { value: 'reviewing',   label: 'Sedang Ditinjau' },
    { value: 'paid',        label: 'Sudah Bayar' },
    { value: 'processing',  label: 'Diproses' },
    { value: 'shipping',    label: 'Dikirim' },
    { value: 'completed',   label: 'Selesai' },
    { value: 'cancelled',   label: 'Dibatalkan' },
]

const STATUS_COLORS: Record<string, string> = {
    pending:    'bg-yellow-100 text-yellow-700 border-yellow-200',
    paid:       'bg-blue-100 text-blue-700 border-blue-200',
    processing: 'bg-purple-100 text-purple-700 border-purple-200',
    shipping:   'bg-cyan-100 text-cyan-700 border-cyan-200',
    completed:  'bg-emerald-100 text-emerald-700 border-emerald-200',
    cancelled:  'bg-red-100 text-red-600 border-red-200',
}

const localSearch  = ref(props.filters.search ?? '')
const statusFilter = ref(props.filters.status || '__all__')

const applyStatusFilter = (val: string) => {
    const status = val === '__all__' ? '' : val
    const current = Object.fromEntries(new URLSearchParams(window.location.search))
    router.get(route('transactions.orders.index'), {
        ...current,
        status: status || undefined,
        page: 1,
    }, { preserveState: true, preserveScroll: true, only: ['orders'] })
}

const onStatusSelect = (val: string) => {
    statusFilter.value = val
    applyStatusFilter(val)
}

const clearStatus = () => {
    statusFilter.value = '__all__'
    applyStatusFilter('__all__')
}

const columns: ColumnDef<Order>[] = [
    {
        accessorKey: 'order_number',
        header: 'No. Pesanan',
        cell: ({ row }) => h('span', { class: 'font-mono font-bold text-primary text-xs' }, row.original.order_number),
    },
    {
        accessorKey: 'user',
        header: 'Pelanggan',
        cell: ({ row }) => {
            const o = row.original
            return h('div', {}, [
                h('p', { class: 'font-medium text-sm' }, o.user?.name ?? o.receiver_name),
                h('p', { class: 'text-xs text-muted-foreground' }, o.user?.email ?? o.receiver_phone),
            ])
        },
    },
    {
        accessorKey: 'sales',
        header: 'Sales',
        cell: ({ row }) => {
            const s = row.original.sales
            return s
                ? h('span', { class: 'text-sm' }, s.name)
                : h('span', { class: 'text-muted-foreground' }, '—')
        },
    },
    {
        accessorKey: 'grand_total',
        header: 'Total',
        cell: ({ row }) => h('span', { class: 'font-semibold text-sm' }, fmt(row.original.grand_total)),
    },
    {
        accessorKey: 'payment_method',
        header: 'Pembayaran',
        cell: ({ row }) => h('span', { class: 'text-xs text-muted-foreground' }, row.original.payment_method),
    },
    {
        accessorKey: 'courier',
        header: 'Kurir',
        cell: ({ row }) => {
            const o = row.original
            return o.courier
                ? h('span', { class: 'text-xs' }, `${o.courier} ${o.courier_service ?? ''}`.trim())
                : h('span', { class: 'text-muted-foreground text-xs' }, '—')
        },
    },
    {
        accessorKey: 'status',
        header: 'Status',
        cell: ({ row }) => {
            const o = row.original
            return h(Badge, {
                variant: 'outline',
                class: STATUS_COLORS[o.status] ?? 'bg-slate-100 text-slate-500 border-slate-200',
            }, () => o.status_label)
        },
    },
    {
        accessorKey: 'created_at',
        header: 'Tanggal',
        cell: ({ row }) => h('span', { class: 'text-xs text-muted-foreground' }, formatDateTime(row.original.created_at)),
    },
]

const actionList: ActionItem<Order>[] = [
    {
        label: 'Lihat Detail',
        icon: Eye,
        onClick: (o) => router.visit(route('transactions.orders.show', o.id)),
    },
]

const breadcrumbs = [{ title: 'Pesanan', href: route('transactions.orders.index') }]
</script>

<template>
    <Head title="Manajemen Pesanan" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-6">

            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight flex items-center gap-2">
                        <ClipboardList class="w-6 h-6 text-primary" /> Pesanan
                    </h1>
                    <p class="text-sm text-muted-foreground mt-1">Kelola dan pantau semua pesanan pelanggan</p>
                </div>
                <Link :href="route('transactions.orders.create')">
                    <Button class="gap-2"><Plus class="h-4 w-4" /> Buat Pesanan</Button>
                </Link>
            </div>

            <div class="rounded-xl border bg-card shadow-sm overflow-hidden">
                <DataTable
                    :data="props.orders.data"
                    :columns="columns"
                    :total="props.orders.total"
                    :per-page="props.orders.per_page"
                    :current-page="props.orders.current_page"
                    :actions="true"
                    :action-list="actionList"
                    @page-change="handlePageChange"
                    @per-page-change="handlePerPageChange"
                >
                    <template #toolbar>
                        <div class="relative flex-1 max-w-xs">
                            <Search class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-muted-foreground pointer-events-none" />
                            <Input
                                v-model="localSearch"
                                @update:model-value="handleSearchChange"
                                placeholder="Cari no. pesanan, nama, email..."
                                class="pl-9 h-9"
                            />
                        </div>
                        <Select :model-value="statusFilter" @update:model-value="onStatusSelect">
                            <SelectTrigger class="h-9 w-44">
                                <SelectValue placeholder="Semua Status" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="opt in STATUS_OPTIONS" :key="opt.value" :value="opt.value">
                                    {{ opt.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <Button
                            v-if="statusFilter !== '__all__'"
                            variant="ghost" size="sm" class="h-9 px-2"
                            @click="clearStatus"
                        >
                            <X class="h-4 w-4" />
                        </Button>
                    </template>
                </DataTable>
            </div>

        </div>
    </AppLayout>
</template>
