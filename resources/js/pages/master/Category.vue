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
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { type ColumnDef } from '@tanstack/vue-table';
import { Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { computed, h, ref } from 'vue';
import CategoryForm from '../../components/forms/CategoryForm.vue';

interface Category {
    id: string;
    name: string;
    slug: string;
    icon: string | null;
    parent: { id: string; name: string } | null;
    is_active: boolean;
}

interface Parent {
    value: string;
    label: string;
}

const page = usePage();
const authPermissions = (page.props.auth as any).permissions as Record<
    string,
    boolean
>;
const canCreate = computed(() => !!authPermissions['category-create']);
const canEdit = computed(() => !!authPermissions['category-edit']);
const canDelete = computed(() => !!authPermissions['category-delete']);

const props = defineProps<{
    categories: PaginatedResponse<Category>;
    parents: Parent[];
}>();

const { handlePageChange, handlePerPageChange, handleSearchChange } =
    useDataTable({
        routeName: 'master.categories.index',
        componentKey: 'categories',
    });

const categoryFormRef = ref<InstanceType<typeof CategoryForm> | null>(null);

const deleteForm = useForm({ id: '', name: '' });
const isDeleteOpen = ref(false);
const isDeleteLoading = ref(false);

const openDeleteAlert = (cat: Category) => {
    deleteForm.id = cat.id;
    deleteForm.name = cat.name;
    isDeleteOpen.value = true;
};

const onDelete = () => {
    isDeleteLoading.value = true;
    deleteForm.delete(route('master.categories.destroy', deleteForm.id), {
        preserveScroll: true,
        onSuccess: () => {
            isDeleteOpen.value = false;
        },
        onFinish: () => {
            isDeleteLoading.value = false;
        },
    });
};

const columns: ColumnDef<Category>[] = [
    {
        accessorKey: 'icon',
        header: 'Icon',
        cell: ({ row }) => {
            const icon = row.original.icon;
            return h(
                'div',
                {
                    class: 'flex h-9 w-9 items-center justify-center rounded-md border bg-white text-base text-primary',
                },
                [
                    icon
                        ? h('i', { class: icon })
                        : h(
                              'span',
                              { class: 'text-[10px] text-muted-foreground' },
                              '—',
                          ),
                ],
            );
        },
    },
    {
        accessorKey: 'name',
        header: 'Nama',
        cell: ({ row }) =>
            h('div', { class: 'font-medium' }, row.getValue('name')),
    },
    {
        accessorKey: 'slug',
        header: 'Slug',
        cell: ({ row }) =>
            h(
                'code',
                { class: 'text-xs text-muted-foreground' },
                row.getValue('slug'),
            ),
    },
    {
        accessorKey: 'parent',
        header: 'Induk',
        cell: ({ row }) => {
            const parent = row.original.parent;
            return parent
                ? h('span', { class: 'text-sm' }, parent.name)
                : h(
                      'span',
                      { class: 'text-xs text-muted-foreground italic' },
                      '—',
                  );
        },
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
];

const actionList = computed<ActionItem<Category>[]>(() => [
    ...(canEdit.value
        ? [
              {
                  label: 'Edit Kategori',
                  icon: Pencil,
                  onClick: (cat: Category) =>
                      categoryFormRef.value?.openEditModal(cat),
              },
          ]
        : []),
    ...(canDelete.value
        ? [
              {
                  label: 'Hapus Kategori',
                  icon: Trash2,
                  class: 'text-destructive focus:text-destructive',
                  onClick: (cat: Category) => openDeleteAlert(cat),
              },
          ]
        : []),
]);

const breadcrumbs = [
    { title: 'Kategori', href: route('master.categories.index') },
];
</script>

<template>
    <Teleport to="head">
        <link
            rel="stylesheet"
            href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"
        />
    </Teleport>
    <Head title="Kategori" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Kategori</h1>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Kelola kategori produk toko.
                    </p>
                </div>
                <Button
                    v-if="canCreate"
                    class="gap-2"
                    data-tour="category-add-btn"
                    @click="categoryFormRef?.openCreateModal()"
                >
                    <Plus class="h-4 w-4" /> Tambah Kategori
                </Button>
            </div>

            <div
                class="overflow-hidden rounded-xl border bg-card shadow-sm"
                data-tour="category-table"
            >
                <DataTable
                    :data="props.categories.data"
                    :columns="columns"
                    :total="props.categories.total"
                    :per-page="props.categories.per_page"
                    :current-page="props.categories.current_page"
                    :actions="actionList.length > 0"
                    :action-list="actionList"
                    search-placeholder="Cari kategori..."
                    @page-change="handlePageChange"
                    @per-page-change="handlePerPageChange"
                    @search-change="handleSearchChange"
                />
            </div>
        </div>

        <CategoryForm ref="categoryFormRef" :parent-options="props.parents" />

        <ConfirmDialog
            v-model:open="isDeleteOpen"
            title="Hapus Kategori?"
            :description="`Kategori '${deleteForm.name}' akan dihapus permanen. Lanjutkan?`"
            confirm-text="Ya, Hapus"
            variant="destructive"
            :is-loading="isDeleteLoading"
            @confirm="onDelete"
        />
    </AppLayout>
</template>
