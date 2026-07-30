<script setup lang="ts">
import ConfirmDialog from '@/components/AlertDialog.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import DataTable, {
    type ActionItem,
} from '@/components/ui/data-table/DataTable.vue';
import { useDataTable } from '@/composables/useDataTable';
import AppLayout from '@/layouts/AppLayout.vue';
import { PaginatedResponse } from '@/types';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { type ColumnDef } from '@tanstack/vue-table';
import {
    Briefcase,
    Gamepad2,
    Monitor,
    Pencil,
    Plus,
    Server,
    ShieldCheck,
    ShieldOff,
    Sparkles,
    Trash2,
} from 'lucide-vue-next';
import { computed, h, ref } from 'vue';

interface PcPackage {
    id: string;
    name: string;
    code: string | null;
    type: string;
    budget_tier: string;
    badge: string | null;
    is_active: boolean;
    enforce_compatibility: boolean;
    order: number;
    items_count: number;
    builder_category: { id: string; name: string } | null;
}

const page = usePage();
const authPermissions = (page.props.auth as any).permissions as Record<
    string,
    boolean
>;
const canCreate = computed(() => !!authPermissions['pc-package-create']);
const canEdit = computed(() => !!authPermissions['pc-package-edit']);
const canDelete = computed(() => !!authPermissions['pc-package-delete']);

const props = defineProps<{
    packages: PaginatedResponse<PcPackage>;
    budgetTiers: { key: string; title: string }[];
    packageTypes: { key: string; title: string }[];
}>();

const { handlePageChange, handlePerPageChange, handleSearchChange } =
    useDataTable({
        routeName: 'master.pc-packages.index',
        componentKey: 'packages',
    });

const deleteForm = useForm({ id: '', name: '' });
const isDeleteOpen = ref(false);
const isDeleteLoading = ref(false);

const openDeleteAlert = (pkg: PcPackage) => {
    deleteForm.id = pkg.id;
    deleteForm.name = pkg.name;
    isDeleteOpen.value = true;
};

const onDelete = () => {
    isDeleteLoading.value = true;
    deleteForm.delete(route('master.pc-packages.destroy', deleteForm.id), {
        preserveScroll: true,
        onSuccess: () => {
            isDeleteOpen.value = false;
        },
        onFinish: () => {
            isDeleteLoading.value = false;
        },
    });
};

const typeLabel = computed<Record<string, string>>(() =>
    Object.fromEntries(props.packageTypes.map((t) => [t.key, t.title])),
);

// Ikon lucide tetap dipeta per kunci lama; tipe baru dari admin pakai Sparkles.
const typeIconMap: Record<string, any> = {
    gaming: Gamepad2,
    kreator: Monitor,
    office: Briefcase,
    workstation: Server,
    bebas: Sparkles,
};

const budgetLabel = computed<Record<string, string>>(() =>
    Object.fromEntries(props.budgetTiers.map((t) => [t.key, t.title])),
);

const columns: ColumnDef<PcPackage>[] = [
    {
        accessorKey: 'code',
        header: 'Kode',
        cell: ({ row }) =>
            row.original.code
                ? h(
                      'code',
                      {
                          class: 'text-xs font-mono bg-muted px-1.5 py-0.5 rounded',
                      },
                      row.original.code,
                  )
                : h('span', { class: 'text-muted-foreground text-xs' }, '—'),
    },
    {
        accessorKey: 'name',
        header: 'Nama Paket',
        cell: ({ row }) =>
            h('div', { class: 'font-semibold' }, row.getValue('name')),
    },
    {
        id: 'builder_category',
        header: 'Kategori Builder',
        cell: ({ row }) =>
            h(
                'div',
                { class: 'text-sm text-muted-foreground' },
                row.original.builder_category?.name ?? '—',
            ),
    },
    {
        accessorKey: 'type',
        header: 'Tipe',
        cell: ({ row }) => {
            const type = row.original.type;
            const Icon = typeIconMap[type] ?? Sparkles;
            return h(
                'div',
                {
                    class: 'flex items-center gap-1.5 text-sm text-muted-foreground',
                },
                [
                    Icon ? h(Icon, { class: 'h-3.5 w-3.5' }) : null,
                    typeLabel.value[type] ?? type,
                ],
            );
        },
    },
    {
        accessorKey: 'budget_tier',
        header: 'Budget',
        cell: ({ row }) =>
            h(
                'span',
                { class: 'text-sm text-muted-foreground' },
                budgetLabel.value[row.original.budget_tier] ??
                    row.original.budget_tier,
            ),
    },
    {
        accessorKey: 'items_count',
        header: 'Komponen',
        cell: ({ row }) =>
            h(
                'span',
                {
                    class: 'inline-flex items-center justify-center w-6 h-6 rounded-full bg-blue-100 text-blue-700 text-xs font-bold',
                },
                `${row.original.items_count}`,
            ),
    },
    {
        accessorKey: 'badge',
        header: 'Badge',
        cell: ({ row }) =>
            row.original.badge
                ? h(
                      Badge,
                      { variant: 'secondary', class: 'text-xs' },
                      () => row.original.badge!,
                  )
                : h('span', { class: 'text-muted-foreground text-xs' }, '—'),
    },
    {
        accessorKey: 'is_active',
        header: 'Status',
        cell: ({ row }) => {
            const active = row.original.is_active;
            return h(
                Badge,
                {
                    class: active
                        ? 'bg-emerald-100 text-emerald-700 border-emerald-200'
                        : 'bg-slate-100 text-slate-500 border-slate-200',
                    variant: 'outline',
                },
                () => (active ? 'Aktif' : 'Non-aktif'),
            );
        },
    },
    {
        accessorKey: 'enforce_compatibility',
        header: 'Kompatibilitas',
        cell: ({ row }) => {
            const enforced = row.original.enforce_compatibility;
            return h(
                Badge,
                {
                    class: enforced
                        ? 'bg-blue-100 text-blue-700 border-blue-200 gap-1'
                        : 'bg-slate-100 text-slate-500 border-slate-200 gap-1',
                    variant: 'outline',
                },
                () => [
                    h(enforced ? ShieldCheck : ShieldOff, { class: 'h-3 w-3' }),
                    enforced ? 'Dicek' : 'Bebas',
                ],
            );
        },
    },
    {
        accessorKey: 'order',
        header: 'Urutan',
        cell: ({ row }) =>
            h(
                'span',
                { class: 'text-sm text-muted-foreground' },
                `#${row.original.order}`,
            ),
    },
];

const actionList = computed<ActionItem<PcPackage>[]>(() => [
    ...(canEdit.value
        ? [
              {
                  label: 'Edit Paket',
                  icon: Pencil,
                  onClick: (pkg: PcPackage) =>
                      router.get(route('master.pc-packages.edit', pkg.id)),
              },
          ]
        : []),
    ...(canDelete.value
        ? [
              {
                  label: 'Hapus Paket',
                  icon: Trash2,
                  class: 'text-destructive focus:text-destructive',
                  onClick: (pkg: PcPackage) => openDeleteAlert(pkg),
              },
          ]
        : []),
]);

const breadcrumbs = [
    { title: 'Paket PC Builder', href: route('master.pc-packages.index') },
];
</script>

<template>
    <Head title="Paket PC Builder" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">
                        Paket PC Builder
                    </h1>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Kelola paket rekomendasi komponen PC berdasarkan budget
                        dan kebutuhan.
                    </p>
                </div>
                <Button
                    v-if="canCreate"
                    data-tour="pc-package-add-btn"
                    class="gap-2"
                    @click="router.get(route('master.pc-packages.create'))"
                >
                    <Plus class="h-4 w-4" /> Tambah Paket
                </Button>
            </div>

            <div
                data-tour="pc-package-table"
                class="overflow-hidden rounded-xl border bg-card shadow-sm"
            >
                <DataTable
                    :data="props.packages.data"
                    :columns="columns"
                    :total="props.packages.total"
                    :per-page="props.packages.per_page"
                    :current-page="props.packages.current_page"
                    :actions="actionList.length > 0"
                    :action-list="actionList"
                    search-placeholder="Cari paket..."
                    @page-change="handlePageChange"
                    @per-page-change="handlePerPageChange"
                    @search-change="handleSearchChange"
                />
            </div>
        </div>

        <ConfirmDialog
            v-model:open="isDeleteOpen"
            title="Hapus Paket PC?"
            :description="`Paket '${deleteForm.name}' beserta semua komponen di dalamnya akan dihapus permanen. Lanjutkan?`"
            confirm-text="Ya, Hapus"
            variant="destructive"
            :is-loading="isDeleteLoading"
            @confirm="onDelete"
        />
    </AppLayout>
</template>
