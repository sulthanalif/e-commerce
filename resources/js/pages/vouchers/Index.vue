<script setup lang="ts">
import ConfirmDialog from '@/components/AlertDialog.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import DataTable, {
    type ActionItem,
} from '@/components/ui/data-table/DataTable.vue';
import { useDataTable } from '@/composables/useDataTable';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDateTime } from '@/lib/utils';
import { type PaginatedResponse } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { type ColumnDef } from '@tanstack/vue-table';
import {
    Pencil,
    Plus,
    Ticket,
    ToggleLeft,
    ToggleRight,
    Trash2,
} from 'lucide-vue-next';
import { computed, h, ref } from 'vue';

interface Voucher {
    id: string;
    code: string;
    name: string;
    type: 'product_discount' | 'shipping_discount';
    discount_type: 'percentage' | 'fixed';
    discount_value: number;
    max_discount: number | null;
    min_order: number | null;
    quota: number | null;
    used_count: number;
    per_user_limit: number;
    start_date: string | null;
    end_date: string | null;
    is_active: boolean;
}

const props = defineProps<{ vouchers: PaginatedResponse<Voucher> }>();

const page = usePage();
const authPermissions = (page.props.auth as any).permissions as Record<
    string,
    boolean
>;
const canCreate = computed(() => !!authPermissions['voucher-create']);
const canEdit = computed(() => !!authPermissions['voucher-edit']);
const canDelete = computed(() => !!authPermissions['voucher-delete']);

const { handlePageChange, handlePerPageChange, handleSearchChange } =
    useDataTable({
        routeName: 'transactions.vouchers.index',
        componentKey: 'vouchers',
    });

const fmt = (n: number) => 'Rp ' + n.toLocaleString('id-ID');

const discountDisplay = (v: Voucher) => {
    if (v.type === 'shipping_discount') {
        if (v.discount_type === 'percentage') {
            let s = `Diskon Ongkir ${v.discount_value}%`;
            if (v.max_discount) s += ` (maks. ${fmt(v.max_discount)})`;
            return s;
        }
        return v.discount_value > 0
            ? `Potongan Ongkir ${fmt(v.discount_value)}`
            : 'Gratis Ongkir';
    }
    if (v.discount_type === 'percentage') {
        let s = `${v.discount_value}%`;
        if (v.max_discount) s += ` (maks. ${fmt(v.max_discount)})`;
        return s;
    }
    return fmt(v.discount_value);
};

const toggleLoading = ref<string | null>(null);

const toggleActive = (v: Voucher) => {
    toggleLoading.value = v.id;
    router.patch(
        route('transactions.vouchers.toggle-active', v.id),
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                toggleLoading.value = null;
            },
        },
    );
};

const deleteTarget = ref<Voucher | null>(null);
const isDeleteOpen = ref(false);
const isDeleteLoading = ref(false);

const openDelete = (v: Voucher) => {
    deleteTarget.value = v;
    isDeleteOpen.value = true;
};

const onDelete = () => {
    if (!deleteTarget.value) return;
    isDeleteLoading.value = true;
    router.delete(
        route('transactions.vouchers.destroy', deleteTarget.value.id),
        {
            preserveScroll: true,
            onSuccess: () => {
                isDeleteOpen.value = false;
            },
            onFinish: () => {
                isDeleteLoading.value = false;
            },
        },
    );
};

const columns: ColumnDef<Voucher>[] = [
    {
        accessorKey: 'code',
        header: 'Kode',
        cell: ({ row }) =>
            h(
                'span',
                { class: 'font-mono font-bold text-primary text-sm' },
                row.original.code,
            ),
    },
    {
        accessorKey: 'name',
        header: 'Nama',
        cell: ({ row }) =>
            h('div', { class: 'font-medium text-sm' }, row.original.name),
    },
    {
        accessorKey: 'type',
        header: 'Tipe',
        cell: ({ row }) => {
            const t = row.original.type;
            return h(
                Badge,
                {
                    variant: 'outline',
                    class:
                        t === 'shipping_discount'
                            ? 'bg-blue-100 text-blue-700 border-blue-200'
                            : 'bg-purple-100 text-purple-700 border-purple-200',
                },
                () => (t === 'shipping_discount' ? 'Ongkir' : 'Diskon Produk'),
            );
        },
    },
    {
        accessorKey: 'discount_value',
        header: 'Diskon',
        cell: ({ row }) =>
            h('span', { class: 'text-sm' }, discountDisplay(row.original)),
    },
    {
        accessorKey: 'min_order',
        header: 'Min. Order',
        cell: ({ row }) =>
            h(
                'span',
                { class: 'text-sm text-muted-foreground' },
                row.original.min_order ? fmt(row.original.min_order) : '—',
            ),
    },
    {
        accessorKey: 'used_count',
        header: 'Kuota',
        cell: ({ row }) => {
            const v = row.original;
            return v.quota
                ? h('span', { class: 'text-sm' }, `${v.used_count}/${v.quota}`)
                : h('span', { class: 'text-muted-foreground' }, '∞');
        },
    },
    {
        accessorKey: 'start_date',
        header: 'Berlaku',
        cell: ({ row }) => {
            const v = row.original;
            if (!v.start_date && !v.end_date)
                return h(
                    'span',
                    { class: 'text-muted-foreground text-xs' },
                    'Tidak terbatas',
                );
            return h(
                'div',
                { class: 'text-xs text-muted-foreground space-y-0.5' },
                [
                    v.start_date
                        ? h('div', {}, `Mulai: ${formatDateTime(v.start_date)}`)
                        : null,
                    v.end_date
                        ? h('div', {}, `Sampai: ${formatDateTime(v.end_date)}`)
                        : null,
                ].filter(Boolean) as any[],
            );
        },
    },
    {
        accessorKey: 'is_active',
        header: 'Status',
        cell: ({ row }) => {
            const v = row.original;
            if (!canEdit.value) {
                return h(
                    Badge,
                    {
                        variant: 'outline',
                        class: v.is_active
                            ? 'bg-emerald-100 text-emerald-700 border-emerald-200'
                            : 'bg-slate-100 text-slate-500 border-slate-200',
                    },
                    () => (v.is_active ? 'Aktif' : 'Nonaktif'),
                );
            }
            return h(
                'button',
                {
                    type: 'button',
                    disabled: toggleLoading.value === v.id,
                    class: [
                        'flex items-center gap-1.5 text-xs font-medium transition-colors disabled:opacity-50',
                        v.is_active
                            ? 'text-emerald-600 hover:text-emerald-700'
                            : 'text-slate-400 hover:text-slate-600',
                    ],
                    onClick: () => toggleActive(v),
                },
                [
                    h(v.is_active ? ToggleRight : ToggleLeft, {
                        class: 'h-5 w-5',
                    }),
                    v.is_active ? 'Aktif' : 'Nonaktif',
                ],
            );
        },
    },
];

const actionList: ActionItem<Voucher>[] = [
    ...(canEdit.value
        ? [
              {
                  label: 'Edit Voucher',
                  icon: Pencil,
                  onClick: (v: Voucher) =>
                      router.visit(route('transactions.vouchers.edit', v.id)),
              },
          ]
        : []),
    ...(canDelete.value
        ? [
              {
                  label: 'Hapus Voucher',
                  icon: Trash2,
                  class: 'text-destructive focus:text-destructive',
                  onClick: (v: Voucher) => openDelete(v),
              },
          ]
        : []),
];

const breadcrumbs = [
    { title: 'Voucher', href: route('transactions.vouchers.index') },
];
</script>

<template>
    <Head title="Voucher" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1
                        class="flex items-center gap-2 text-2xl font-bold tracking-tight"
                    >
                        <Ticket class="h-6 w-6 text-primary" /> Voucher
                    </h1>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Kelola kode voucher diskon untuk pelanggan
                    </p>
                </div>
                <Link
                    v-if="canCreate"
                    :href="route('transactions.vouchers.create')"
                >
                    <Button data-tour="voucher-add-btn" class="gap-2"
                        ><Plus class="h-4 w-4" /> Buat Voucher</Button
                    >
                </Link>
            </div>

            <div
                data-tour="voucher-table"
                class="overflow-hidden rounded-xl border bg-card shadow-sm"
            >
                <DataTable
                    :data="props.vouchers.data"
                    :columns="columns"
                    :total="props.vouchers.total"
                    :per-page="props.vouchers.per_page"
                    :current-page="props.vouchers.current_page"
                    :actions="true"
                    :action-list="actionList"
                    search-placeholder="Cari kode atau nama voucher..."
                    @page-change="handlePageChange"
                    @per-page-change="handlePerPageChange"
                    @search-change="handleSearchChange"
                />
            </div>
        </div>

        <ConfirmDialog
            v-model:open="isDeleteOpen"
            title="Hapus Voucher?"
            :description="`Voucher '${deleteTarget?.code}' akan dihapus permanen. Lanjutkan?`"
            confirm-text="Ya, Hapus"
            variant="destructive"
            :is-loading="isDeleteLoading"
            @confirm="onDelete"
        />
    </AppLayout>
</template>
