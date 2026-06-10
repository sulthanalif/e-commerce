<script setup lang="ts">
import { h, ref, computed } from 'vue';
import { Head, usePage, useForm } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import DataTable, { type ActionItem } from '@/components/ui/data-table/DataTable.vue';
import { type ColumnDef } from '@tanstack/vue-table';
import { Plus, Pencil, Trash2, Image as ImageIcon } from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import ConfirmDialog from '@/components/AlertDialog.vue';
import { PaginatedResponse } from '@/types';
import { useDataTable } from '@/composables/useDataTable';
import BrandForm from '../../components/forms/BrandForm.vue';

interface Brand {
    id: string;
    name: string;
    slug: string;
    logo: string | null;
    description: string | null;
    order: number;
    is_active: boolean;
}

const page = usePage();
const authPermissions = page.props.auth.permissions;
const canCreate = computed(() => Array.isArray(authPermissions) && authPermissions.includes('brand-create'));
const canEdit   = computed(() => Array.isArray(authPermissions) && authPermissions.includes('brand-edit'));
const canDelete = computed(() => Array.isArray(authPermissions) && authPermissions.includes('brand-delete'));

const props = defineProps<{ brands: PaginatedResponse<Brand> }>();

const { handlePageChange, handlePerPageChange, handleSearchChange } = useDataTable({
    routeName: 'master.brands.index',
    componentKey: 'brands',
});

const brandFormRef = ref<InstanceType<typeof BrandForm> | null>(null);

const deleteForm = useForm({ id: '', name: '' });
const isDeleteOpen    = ref(false);
const isDeleteLoading = ref(false);

const openDeleteAlert = (brand: Brand) => {
    deleteForm.id   = brand.id;
    deleteForm.name = brand.name;
    isDeleteOpen.value = true;
};

const onDelete = () => {
    isDeleteLoading.value = true;
    deleteForm.delete(route('master.brands.destroy', deleteForm.id), {
        preserveScroll: true,
        onSuccess: () => { isDeleteOpen.value = false; },
        onFinish:  () => { isDeleteLoading.value = false; },
    });
};

const columns: ColumnDef<Brand>[] = [
    {
        accessorKey: 'logo',
        header: 'Logo',
        cell: ({ row }) => {
            const logo = row.original.logo;
            return logo
                ? h('img', { src: `/storage/${logo}`, alt: row.original.name, class: 'h-10 w-20 rounded-lg border object-contain bg-white p-1' })
                : h('div', { class: 'flex h-10 w-10 items-center justify-center rounded-lg border border-dashed bg-muted/50' }, [
                    h(ImageIcon, { class: 'h-4 w-4 text-muted-foreground opacity-40' }),
                  ]);
        },
    },
    {
        accessorKey: 'name',
        header: 'Nama Brand',
        cell: ({ row }) => h('div', { class: 'font-semibold' }, row.getValue('name')),
    },
    {
        accessorKey: 'order',
        header: 'Urutan',
        cell: ({ row }) => h('div', { class: 'text-sm text-muted-foreground' }, `#${row.getValue('order')}`),
    },
    {
        accessorKey: 'is_active',
        header: 'Status',
        cell: ({ row }) => {
            const active = row.original.is_active;
            return h(Badge, {
                class: active
                    ? 'bg-emerald-100 text-emerald-700 border-emerald-200'
                    : 'bg-slate-100 text-slate-500 border-slate-200',
                variant: 'outline',
            }, () => active ? 'Aktif' : 'Non-aktif');
        },
    },
];

const actionList = computed<ActionItem<Brand>[]>(() => [
    ...(canEdit.value ? [{
        label: 'Edit Brand',
        icon: Pencil,
        onClick: (brand: Brand) => brandFormRef.value?.openEditModal(brand),
    }] : []),
    ...(canDelete.value ? [{
        label: 'Hapus Brand',
        icon: Trash2,
        class: 'text-destructive focus:text-destructive',
        onClick: (brand: Brand) => openDeleteAlert(brand),
    }] : []),
]);

const breadcrumbs = [{ title: 'Brand', href: route('master.brands.index') }];
</script>

<template>
    <Head title="Brand" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-6">

            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Brand</h1>
                    <p class="text-sm text-muted-foreground mt-1">Kelola brand produk yang tersedia di toko.</p>
                </div>
                <Button v-if="canCreate" class="gap-2" data-tour="brand-add-btn" @click="brandFormRef?.openCreateModal()">
                    <Plus class="h-4 w-4" /> Tambah Brand
                </Button>
            </div>

            <div class="rounded-xl border bg-card shadow-sm overflow-hidden" data-tour="brand-table">
                <DataTable
                    :data="props.brands.data"
                    :columns="columns"
                    :total="props.brands.total"
                    :per-page="props.brands.per_page"
                    :current-page="props.brands.current_page"
                    :actions="actionList.length > 0"
                    :action-list="actionList"
                    search-placeholder="Cari brand..."
                    @page-change="handlePageChange"
                    @per-page-change="handlePerPageChange"
                    @search-change="handleSearchChange"
                />
            </div>

        </div>

        <BrandForm ref="brandFormRef" />

        <ConfirmDialog
            v-model:open="isDeleteOpen"
            title="Hapus Brand?"
            :description="`Brand '${deleteForm.name}' akan dihapus permanen. Lanjutkan?`"
            confirm-text="Ya, Hapus"
            variant="destructive"
            :is-loading="isDeleteLoading"
            @confirm="onDelete"
        />
    </AppLayout>
</template>
