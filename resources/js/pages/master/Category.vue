<script setup lang="ts">
import { h, ref, computed } from 'vue';
import { Head, usePage, useForm, router } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import DataTable, { type ActionItem } from '@/components/ui/data-table/DataTable.vue';
import { type ColumnDef } from '@tanstack/vue-table';
import { Pencil, Trash, Image as ImageIcon } from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { toast } from 'vue-sonner';
import ConfirmDialog from '@/components/AlertDialog.vue';
import { debounce } from 'lodash';
import { PaginatedResponse } from '@/types';

// Import Child Form
import CategoryForm from '../../components/forms/CategoryForm.vue';
import { Card } from '@/components/ui/card';
import { useDataTable } from '@/composables/useDataTable';
// Interfaces
interface Category {
    id: number;
    name: string;
    slug: string;
    parent: { id: number; name: string };
    image: string;
    icon: string;
    description: string;
    is_active: boolean;
}

interface Parent {
    value: number;
    label: string;
}

// Page Props & Permissions
const page = usePage();
const authPermissions = page.props.auth.permissions;

const canCreate = computed(() => Array.isArray(authPermissions) && authPermissions.includes('category-create'));
const canEdit = computed(() => Array.isArray(authPermissions) && authPermissions.includes('category-edit'));
const canDelete = computed(() => Array.isArray(authPermissions) && authPermissions.includes('category-delete'));

const props = defineProps<{ categories: PaginatedResponse<Category>, parents: Parent[]}>();

const {
    handlePageChange,
    handlePerPageChange,
    handleSearchChange
} = useDataTable({
    routeName: 'master.categories.index',
    componentKey: 'categories'
});



// Ref to Child Component
const categoryFormRef = ref<InstanceType<typeof CategoryForm> | null>(null);

// --- DELETE LOGIC (Parent) ---
const deleteForm = useForm({
    id: 0,
    name: ''
});
const isDeleteOpen = ref(false);
const isDeleteLoading = ref(false);

const openDeleteAlert = (category: Category) => {
    deleteForm.id = category.id;
    deleteForm.name = category.name;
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
        }
    });
};

// --- TABLE CONFIG ---
const columns: ColumnDef<Category>[] = [
    {
        accessorKey: 'name',
        header: 'Name',
        cell: ({ row }) => h('div', { class: 'font-medium' }, row.getValue('name')),
    },
    {
        accessorKey: 'slug',
        header: 'Slug',
        cell: ({ row }) => h('div', row.getValue('slug')),
    },
    {
        accessorKey: 'parent',
        header: 'Parent',
        cell: ({ row }) => {
            const parent = row.original.parent;
            return h('div', { class: 'font-medium' }, parent ? parent.name : 'None');
        },
    },
    {
        accessorKey: 'image',
        header: 'Image',
        cell: ({ row }) => {
            const imagePath = row.original.image;

            // Jika tidak ada gambar, tampilkan placeholder icon yang elegan
            if (!imagePath) {
                return h('div', {
                    class: 'flex h-10 w-10 items-center justify-center rounded-lg border border-dashed bg-muted/50'
                }, [
                    h(ImageIcon, { class: 'h-4 w-4 text-muted-foreground opacity-40' })
                ]);
            }

            // Tampilkan gambar asli dari folder storage
            return h('div', { class: 'flex items-center' }, [
                h('img', {
                    // Pastikan Yang Mulia sudah menjalankan 'php artisan storage:link'
                    src: `/storage/${imagePath}`,
                    alt: row.original.name,
                    class: 'h-10 w-10 rounded-lg border object-cover shadow-sm hover:scale-105 transition-transform cursor-pointer'
                })
            ]);
        },
    }
];

const actionList: ActionItem<Category>[] = [
    ...(canEdit.value ? [{
        label: 'Edit Category',
        icon: Pencil,
        onClick: (category: Category) => categoryFormRef.value?.openEditModal(category),
    }] : []),
    ...(canDelete.value ? [{
        label: 'Delete User',
        icon: Trash,
        class: 'text-red-600 focus:text-red-600',
        onClick: (category: Category) => openDeleteAlert(category),
    }] : []),
];

const breadcrumbs = [{ title: 'Categories', href: '/categories' }];
</script>

<template>
    <Head title="Categories" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 p-4">

            <div class="flex justify-between items-center gap-4">
                <div class="flex justify-between items-center gap-2">
                    <div>
                        <h2 class="text-2xl font-bold">Categories</h2>
                        <p class="text-sm text-gray-500">Kelola data categories</p>
                    </div>
                </div>
                <div class="flex justify-end items-center gap-2">
                    <div v-if="canCreate">
                        <Button
                            class="w-32"
                            @click="categoryFormRef?.openCreateModal()"
                        >
                            Tambah
                        </Button>
                    </div>
                </div>
            </div>

            <Card class="w-full px-4">
                <DataTable
                    :data="props.categories.data"
                    :columns="columns"
                    :total="props.categories.total"
                    :per-page="props.categories.per_page"
                    :current-page="props.categories.current_page"
                    :actions="true"
                    :action-list="actionList"
                    @page-change="handlePageChange"
                    @per-page-change="handlePerPageChange"
                    @search-change="handleSearchChange"
                />
            </Card>

        </div>

        <CategoryForm
            ref="categoryFormRef"
            :parent-options="props.parents"
        />

        <ConfirmDialog
            v-model:open="isDeleteOpen"
            title="Delete Category?"
            :description="`Are you sure you want to delete category ${deleteForm.name}? This action cannot be undone.`"
            confirm-text="Yes, Delete"
            cancel-text="Cancel"
            variant="destructive"
            :is-loading="isDeleteLoading"
            @confirm="onDelete"
        />
    </AppLayout>
</template>
