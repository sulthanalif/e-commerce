<script setup lang="ts">
import ConfirmDialog from '@/components/AlertDialog.vue';
import { Button } from '@/components/ui/button';
import DataTable, {
    type ActionItem,
} from '@/components/ui/data-table/DataTable.vue';
import { useDataTable } from '@/composables/useDataTable';
import AppLayout from '@/layouts/AppLayout.vue';
import { PaginatedResponse } from '@/types';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { type ColumnDef } from '@tanstack/vue-table';
import { Pencil, Trash } from 'lucide-vue-next';
import { computed, h, ref } from 'vue';
import { toast } from 'vue-sonner';

// Import Child Form
import { Card } from '@/components/ui/card';
import PermissionForm from '../../components/forms/PermissionForm.vue';

interface Permission {
    id: string;
    name: string;
}

const page = usePage();
const authPermissions = computed(
    () =>
        ((page.props.auth as any).permissions as Record<string, boolean>) || {},
);

const canCreate = computed(() => !!authPermissions.value['permission-create']);
const canEdit = computed(() => !!authPermissions.value['permission-edit']);
const canDelete = computed(() => !!authPermissions.value['permission-delete']);

const props = defineProps<{ permissions: PaginatedResponse<Permission> }>();

const { handlePageChange, handlePerPageChange, handleSearchChange } =
    useDataTable({
        routeName: 'permissions.index',
        componentKey: 'permissions',
    });

// Ref ke Child Component
const permissionFormRef = ref<InstanceType<typeof PermissionForm> | null>(null);

// --- DELETE LOGIC (Di Parent) ---
const deleteForm = useForm({
    id: '',
    name: '',
});
const isDeleteOpen = ref(false);
const isDeleteLoading = ref(false);

const openDeleteAlert = (permission: Permission) => {
    deleteForm.id = permission.id;
    deleteForm.name = permission.name;
    isDeleteOpen.value = true;
};

const onDelete = () => {
    isDeleteLoading.value = true;
    deleteForm.delete(route('permissions.destroy', deleteForm.id), {
        preserveScroll: true,
        onSuccess: () => {
            toast.success('Delete Permission Success');
            isDeleteOpen.value = false;
        },
        onError: (errors) => {
            if (errors.message) toast.error(errors.message);
        },
        onFinish: () => {
            isDeleteLoading.value = false;
        },
    });
};

// --- TABLE CONFIG ---
const columns: ColumnDef<Permission>[] = [
    {
        accessorKey: 'name',
        header: 'Name',
        cell: ({ row }) =>
            h('div', { class: 'font-medium' }, row.getValue('name')),
    },
];

const actionList: ActionItem<Permission>[] = [
    ...(canEdit.value
        ? [
              {
                  label: 'Edit Permission',
                  icon: Pencil,
                  // Panggil Child
                  onClick: (permission: Permission) =>
                      permissionFormRef.value?.openEditModal(permission),
              },
          ]
        : []),
    ...(canDelete.value
        ? [
              {
                  label: 'Delete Permission',
                  icon: Trash,
                  class: 'text-red-600 focus:text-red-600',
                  onClick: (permission: Permission) =>
                      openDeleteAlert(permission),
              },
          ]
        : []),
];

const breadcrumbs = [{ title: 'Permissions', href: '/permissions' }];
</script>

<template>
    <Head title="Permissions" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 p-4">
            <div class="flex items-center justify-between gap-4">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h2 class="text-2xl font-bold">Permissions</h2>
                        <p class="text-sm text-gray-500">
                            Kelola data permissions
                        </p>
                    </div>
                </div>
                <div class="flex items-center justify-end gap-2">
                    <div v-if="canCreate">
                        <Button
                            class="w-32"
                            data-tour="permissions-add-btn"
                            @click="permissionFormRef?.openCreateModal()"
                        >
                            Tambah
                        </Button>
                    </div>
                </div>
            </div>

            <Card class="w-full px-4" data-tour="permissions-table">
                <DataTable
                    :data="props.permissions.data"
                    :columns="columns"
                    :total="props.permissions.total"
                    :per-page="props.permissions.per_page"
                    :current-page="props.permissions.current_page"
                    :actions="true"
                    :action-list="actionList"
                    @page-change="handlePageChange"
                    @per-page-change="handlePerPageChange"
                    @search-change="handleSearchChange"
                />
            </Card>
        </div>

        <PermissionForm ref="permissionFormRef" />

        <ConfirmDialog
            v-model:open="isDeleteOpen"
            title="Delete Permission?"
            :description="`Are you sure you want to delete the permission '${deleteForm.name}'? This cannot be undone.`"
            confirm-text="Yes, Delete"
            cancel-text="Cancel"
            variant="destructive"
            :is-loading="isDeleteLoading"
            @confirm="onDelete"
        />
    </AppLayout>
</template>
