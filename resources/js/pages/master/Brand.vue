<script setup lang="ts">
import { h, ref, computed } from 'vue';
import { Head, usePage, useForm } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import DataTable, { type ActionItem } from '@/components/ui/data-table/DataTable.vue';
import { type ColumnDef } from '@tanstack/vue-table';
import { Pencil, Trash, Image as ImageIcon, Hash } from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import ConfirmDialog from '@/components/AlertDialog.vue';
import { PaginatedResponse } from '@/types';
import { Card } from '@/components/ui/card';
import { useDataTable } from '@/composables/useDataTable';

// Import Child Form
import BrandForm from '../../components/forms/BrandForm.vue';

// --- Interfaces ---
interface Brand {
    id: number;
    name: string;
    slug: string;
    logo: string | null;
    description: string;
    order: number;
    is_active: boolean;
}

// Page Props & Permissions
const page = usePage();
const authPermissions = page.props.auth.permissions;

const canCreate = computed(() => Array.isArray(authPermissions) && authPermissions.includes('brand-create'));
const canEdit = computed(() => Array.isArray(authPermissions) && authPermissions.includes('brand-edit'));
const canDelete = computed(() => Array.isArray(authPermissions) && authPermissions.includes('brand-delete'));

const props = defineProps<{ brands: PaginatedResponse<Brand> }>();

const {
    handlePageChange,
    handlePerPageChange,
    handleSearchChange
} = useDataTable({
    routeName: 'master.brands.index',
    componentKey: 'brands'
});

// Ref to Child Component
const brandFormRef = ref<InstanceType<typeof BrandForm> | null>(null);

// --- DELETE LOGIC ---
const deleteForm = useForm({ id: 0, name: '' });
const isDeleteOpen = ref(false);
const isDeleteLoading = ref(false);

const openDeleteAlert = (brand: Brand) => {
    deleteForm.id = brand.id;
    deleteForm.name = brand.name;
    isDeleteOpen.value = true;
};

const onDelete = () => {
    isDeleteLoading.value = true;
    deleteForm.delete(route('master.brands.destroy', deleteForm.id), {
        preserveScroll: true,
        onSuccess: () => { isDeleteOpen.value = false; },
        onFinish: () => { isDeleteLoading.value = false; }
    });
};

// --- TABLE CONFIG ---
const columns: ColumnDef<Brand>[] = [
    {
        accessorKey: 'logo',
        header: 'Logo',
        cell: ({ row }) => {
            const logoPath = row.original.logo;
            if (!logoPath) {
                return h('div', { class: 'flex h-10 w-10 items-center justify-center rounded-lg border border-dashed bg-muted/50' }, [
                    h(ImageIcon, { class: 'h-4 w-4 text-muted-foreground opacity-40' })
                ]);
            }
            return h('div', { class: 'flex items-center' }, [
                h('img', {
                    src: `/storage/${logoPath}`,
                    alt: row.original.name,
                    class: 'h-10 w-20 rounded-lg border object-contain bg-white p-1 shadow-sm hover:scale-105 transition-transform cursor-pointer'
                })
            ]);
        },
    },
    {
        accessorKey: 'name',
        header: 'Brand Name',
        cell: ({ row }) => h('div', { class: 'font-bold' }, row.getValue('name')),
    },
    {
        accessorKey: 'order',
        header: 'Order',
        cell: ({ row }) => h('div', { class: 'flex items-center gap-1 text-muted-foreground' }, [
            h(Hash, { class: 'w-3 h-3' }),
            h('span', row.getValue('order'))
        ]),
    },
    {
        accessorKey: 'is_active',
        header: 'Status',
        cell: ({ row }) => {
            const active = row.original.is_active;
            return h(Badge, {
                variant: active ? 'default' : 'secondary',
                class: active ? 'bg-green-500 hover:bg-green-600' : ''
            }, () => active ? 'Aktif' : 'Non-Aktif');
        },
    }
];

const actionList: ActionItem<Brand>[] = [
    ...(canEdit.value ? [{
        label: 'Edit Brand',
        icon: Pencil,
        onClick: (brand: Brand) => brandFormRef.value?.openEditModal(brand),
    }] : []),
    ...(canDelete.value ? [{
        label: 'Delete Brand',
        icon: Trash,
        class: 'text-red-600 focus:text-red-600',
        onClick: (brand: Brand) => openDeleteAlert(brand),
    }] : []),
];

const breadcrumbs = [{ title: 'Master Brand', href: '/admin/brands' }];
</script>

<template>
    <Head title="Brand Partners" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 p-4">
            <div class="flex justify-between items-center gap-4">
                <div>
                    <h2 class="text-2xl font-bold">Brand Partners</h2>
                    <p class="text-sm text-gray-500 italic text-muted-foreground">Kelola pahlawan komponen Jaya PC.</p>
                </div>
                <div v-if="canCreate">
                    <Button class="w-32 shadow-lg shadow-primary/20" @click="brandFormRef?.openCreateModal()">
                        Tambah Brand
                    </Button>
                </div>
            </div>

            <Card class="w-full px-4 border-none shadow-sm bg-white/50 backdrop-blur">
                <DataTable
                    :data="props.brands.data"
                    :columns="columns"
                    :total="props.brands.total"
                    :per-page="props.brands.per_page"
                    :current-page="props.brands.current_page"
                    :actions="true"
                    :action-list="actionList"
                    @page-change="handlePageChange"
                    @per-page-change="handlePerPageChange"
                    @search-change="handleSearchChange"
                />
            </Card>
        </div>

        <BrandForm ref="brandFormRef" />

        <ConfirmDialog
            v-model:open="isDeleteOpen"
            title="Hapus Brand Partner?"
            :description="`Apakah Yang Mulia yakin ingin menghapus brand ${deleteForm.name}? Pahlawan ini akan hilang dari barisan Footer.`"
            confirm-text="Ya, Hapus"
            variant="destructive"
            :is-loading="isDeleteLoading"
            @confirm="onDelete"
        />
    </AppLayout>
</template>
