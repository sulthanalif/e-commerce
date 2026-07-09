<script setup lang="ts">
import ConfirmDialog from '@/components/AlertDialog.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import DataTable, {
    type ActionItem,
} from '@/components/ui/data-table/DataTable.vue';
import { useDataTable } from '@/composables/useDataTable';
import AppLayout from '@/layouts/AppLayout.vue';
import { PaginatedResponse } from '@/types';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { type ColumnDef } from '@tanstack/vue-table';
import { Pencil, Trash } from 'lucide-vue-next';
import { computed, h, ref } from 'vue';
import { toast } from 'vue-sonner';

interface Role {
    id: string;
    name: string;
    permissions: { id: string; name: string }[];
}

const props = defineProps<{ roles: PaginatedResponse<Role> }>();
const page = usePage();
const authPermissions = (page.props.auth as any).permissions as Record<
    string,
    boolean
>;

const { handlePageChange, handlePerPageChange, handleSearchChange } =
    useDataTable({
        routeName: 'roles.index',
        componentKey: 'roles',
    });

const canCreate = computed(() => !!authPermissions['role-create']);
const canEdit = computed(() => !!authPermissions['role-edit']);
const canDelete = computed(() => !!authPermissions['role-delete']);

const PROTECTED_ROLES = [
    'superadmin',
    'admin',
    'sales',
    'affiliate',
    'user',
    'finance',
];
const isProtectedRole = (role: Role) => PROTECTED_ROLES.includes(role.name);

const deleteForm = useForm({ id: '', name: '' });
const isDeleteOpen = ref(false);
const isDeleteLoading = ref(false);

const openDeleteAlert = (role: Role) => {
    deleteForm.id = role.id;
    deleteForm.name = role.name;
    isDeleteOpen.value = true;
};

const onDelete = () => {
    isDeleteLoading.value = true;
    deleteForm.delete(route('roles.destroy', deleteForm.id), {
        preserveScroll: true,
        onSuccess: () => {
            toast.success('Delete Role Success');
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

const columns: ColumnDef<Role>[] = [
    {
        accessorKey: 'name',
        header: 'Name',
        cell: ({ row }) => h('div', row.getValue('name')),
    },
    {
        accessorKey: 'permissions',
        header: 'Permissions',
        cell: ({ row }) => {
            const permissions = row.original.permissions;
            return h(
                'div',
                { class: 'flex flex-wrap gap-1' },
                permissions
                    .map((permission, idx) => {
                        if (idx < 5)
                            return h(
                                Badge,
                                { variant: 'outline' },
                                () => permission.name,
                            );
                        if (idx === 5)
                            return h(
                                'span',
                                { class: 'text-xs text-gray-500' },
                                `+${permissions.length - 5} more`,
                            );
                        return null;
                    })
                    .filter(Boolean),
            );
        },
    },
];

const actionList: ActionItem<Role>[] = [
    ...(canEdit.value
        ? [
              {
                  label: 'Edit Role',
                  icon: Pencil,
                  onClick: (role: Role) =>
                      router.visit(route('roles.edit', role.id)),
              },
          ]
        : []),
    ...(canDelete.value
        ? [
              {
                  label: 'Delete Role',
                  icon: Trash,
                  class: 'text-red-600 focus:text-red-600',
                  onClick: (role: Role) => openDeleteAlert(role),
                  hidden: (role: Role) => isProtectedRole(role),
              },
          ]
        : []),
];

const breadcrumbs = [{ title: 'Roles', href: '/roles' }];
</script>

<template>
    <Head title="Roles" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 p-4">
            <div class="flex items-center justify-between gap-4">
                <div>
                    <h2 class="text-2xl font-bold">Roles</h2>
                    <p class="text-sm text-gray-500">Kelola data roles</p>
                </div>
                <div v-if="canCreate">
                    <Button
                        class="w-32"
                        data-tour="roles-add-btn"
                        @click="router.visit(route('roles.create'))"
                    >
                        Tambah
                    </Button>
                </div>
            </div>
            <Card class="w-full px-4" data-tour="roles-table">
                <DataTable
                    :data="props.roles.data"
                    :columns="columns"
                    :total="props.roles.total"
                    :per-page="props.roles.per_page"
                    :current-page="props.roles.current_page"
                    :actions="true"
                    :action-list="actionList"
                    @page-change="handlePageChange"
                    @per-page-change="handlePerPageChange"
                    @search-change="handleSearchChange"
                />
            </Card>
        </div>

        <ConfirmDialog
            v-model:open="isDeleteOpen"
            title="Delete Role?"
            :description="`Are you sure you want to delete the role named ${deleteForm.name}? This data cannot be restored.`"
            confirm-text="Yes, Delete"
            cancel-text="Cancel"
            variant="destructive"
            :is-loading="isDeleteLoading"
            @confirm="onDelete"
        />
    </AppLayout>
</template>
