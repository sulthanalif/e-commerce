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
import { PaginatedResponse } from '@/types';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { type ColumnDef } from '@tanstack/vue-table';
import { Calendar, Package, Pencil, Plus, Tag, Trash2 } from 'lucide-vue-next';
import { computed, h, ref } from 'vue';

interface Discount {
    id: string;
    title: string;
    description: string | null;
    start_date: string;
    end_date: string;
    is_active: boolean;
    items_count: number;
}

const page = usePage();
const authPermissions = (page.props.auth as any).permissions as Record<
    string,
    boolean
>;
const canCreate = computed(() => !!authPermissions['discount-create']);
const canEdit = computed(() => !!authPermissions['discount-edit']);
const canDelete = computed(() => !!authPermissions['discount-delete']);

const props = defineProps<{ discounts: PaginatedResponse<Discount> }>();

const { handlePageChange, handlePerPageChange, handleSearchChange } =
    useDataTable({
        routeName: 'discounts.index',
        componentKey: 'discounts',
    });

const deleteForm = useForm({ id: '', title: '' });
const isDeleteOpen = ref(false);
const isDeleteLoading = ref(false);

const openDeleteAlert = (d: Discount) => {
    deleteForm.id = d.id;
    deleteForm.title = d.title;
    isDeleteOpen.value = true;
};

const onDelete = () => {
    isDeleteLoading.value = true;
    deleteForm.delete(route('discounts.destroy', deleteForm.id), {
        preserveScroll: true,
        onSuccess: () => {
            isDeleteOpen.value = false;
        },
        onFinish: () => {
            isDeleteLoading.value = false;
        },
    });
};

const fmt = (d: string) =>
    new Date(d).toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    });

const isRunning = (d: Discount) => {
    if (!d.is_active) return false;
    const today = new Date().toISOString().slice(0, 10);
    return d.start_date <= today && d.end_date >= today;
};

const columns: ColumnDef<Discount>[] = [
    {
        accessorKey: 'title',
        header: 'Judul Diskon',
        cell: ({ row }) =>
            h('div', [
                h('div', { class: 'font-semibold' }, row.original.title),
                row.original.description
                    ? h(
                          'div',
                          {
                              class: 'text-xs text-muted-foreground truncate max-w-xs mt-0.5',
                          },
                          row.original.description,
                      )
                    : null,
            ]),
    },
    {
        accessorKey: 'period',
        header: 'Periode',
        cell: ({ row }) =>
            h(
                'div',
                {
                    class: 'flex flex-col gap-0.5 text-xs text-muted-foreground',
                },
                [
                    h('div', { class: 'flex items-center gap-1.5' }, [
                        h(Calendar, { class: 'h-3 w-3 text-primary' }),
                        `${formatDateTime(row.original.start_date, false)} – ${formatDateTime(row.original.end_date, false)}`,
                    ]),
                ],
            ),
    },
    {
        accessorKey: 'items_count',
        header: 'Produk',
        cell: ({ row }) =>
            h('div', { class: 'flex items-center gap-1 text-sm' }, [
                h(Package, { class: 'h-3.5 w-3.5 text-muted-foreground' }),
                `${row.original.items_count}`,
            ]),
    },
    {
        accessorKey: 'is_active',
        header: 'Status',
        cell: ({ row }) => {
            const d = row.original;
            const running = isRunning(d);
            return h(
                Badge,
                {
                    class: running
                        ? 'bg-emerald-100 text-emerald-700 border-emerald-200'
                        : d.is_active
                          ? 'bg-amber-100 text-amber-700 border-amber-200'
                          : 'bg-slate-100 text-slate-500 border-slate-200',
                    variant: 'outline',
                },
                () =>
                    running
                        ? 'Berjalan'
                        : d.is_active
                          ? 'Terjadwal'
                          : 'Non-aktif',
            );
        },
    },
];

const actionList = computed<ActionItem<Discount>[]>(() => [
    ...(canEdit.value
        ? [
              {
                  label: 'Edit Diskon',
                  icon: Pencil,
                  onClick: (d: Discount) =>
                      router.get(route('discounts.edit', d.id)),
              },
          ]
        : []),
    ...(canDelete.value
        ? [
              {
                  label: 'Hapus Diskon',
                  icon: Trash2,
                  class: 'text-destructive focus:text-destructive',
                  onClick: (d: Discount) => openDeleteAlert(d),
              },
          ]
        : []),
]);

const breadcrumbs = [{ title: 'Diskon', href: route('discounts.index') }];
</script>

<template>
    <Head title="Diskon" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1
                        class="flex items-center gap-2 text-2xl font-bold tracking-tight"
                    >
                        <Tag class="h-6 w-6" /> Diskon
                    </h1>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Buat dan kelola diskon untuk produk.
                    </p>
                </div>
                <Link :href="route('discounts.create')">
                    <Button class="gap-2" data-tour="discount-add-btn">
                        <Plus class="h-4 w-4" /> Buat Diskon
                    </Button>
                </Link>
            </div>

            <div
                class="overflow-hidden rounded-xl border bg-card shadow-sm"
                data-tour="discount-table"
            >
                <DataTable
                    :data="props.discounts.data"
                    :columns="columns"
                    :total="props.discounts.total"
                    :per-page="props.discounts.per_page"
                    :current-page="props.discounts.current_page"
                    :actions="true"
                    :action-list="actionList"
                    search-placeholder="Cari diskon..."
                    @page-change="handlePageChange"
                    @per-page-change="handlePerPageChange"
                    @search-change="handleSearchChange"
                />
            </div>
        </div>

        <ConfirmDialog
            v-model:open="isDeleteOpen"
            title="Hapus Diskon?"
            :description="`Diskon '${deleteForm.title}' beserta semua item-nya akan dihapus permanen. Lanjutkan?`"
            confirm-text="Ya, Hapus"
            variant="destructive"
            :is-loading="isDeleteLoading"
            @confirm="onDelete"
        />
    </AppLayout>
</template>
