<script setup lang="ts">
import ConfirmDialog from '@/components/AlertDialog.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import DataTable, {
    type ActionItem,
} from '@/components/ui/data-table/DataTable.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { PaginatedResponse } from '@/types';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { type ColumnDef } from '@tanstack/vue-table';
import {
    BadgeCheck,
    BadgeX,
    Pencil,
    ToggleLeft,
    ToggleRight,
    Trash,
} from 'lucide-vue-next';
import { computed, h, ref } from 'vue';

// Import Child Form
import { Card } from '@/components/ui/card';
import { useDataTable } from '@/composables/useDataTable';
import UserForm from '../../components/forms/UserForm.vue';
// Interfaces
interface User {
    id: string;
    name: string;
    email: string;
    email_verified_at: string | null;
    is_active: boolean;
    roles: { id: string; name: string }[];
}

interface Role {
    id: string;
    name: string;
}

// Page Props & Permissions
const page = usePage();
const authPermissions = (page.props.auth as any).permissions as Record<
    string,
    boolean
>;

const canCreate = computed(() => !!authPermissions['user-create']);
const canEdit = computed(() => !!authPermissions['user-edit']);
const canDelete = computed(() => !!authPermissions['user-delete']);
const canToggleActive = computed(() => !!authPermissions['user-toggle-active']);

const props = defineProps<{ users: PaginatedResponse<User>; roles: Role[] }>();

const { handlePageChange, handlePerPageChange, handleSearchChange } =
    useDataTable({
        routeName: 'users.index',
        componentKey: 'users',
    });

// Prepare Role Options for Child Component
const rolesOptions = computed(() =>
    props.roles.map((role) => ({
        value: role.name,
        label: role.name,
    })),
);

// Ref to Child Component
const userFormRef = ref<InstanceType<typeof UserForm> | null>(null);

// --- DELETE LOGIC (Parent) ---
const deleteForm = useForm({
    id: '',
    name: '',
});
const isDeleteOpen = ref(false);
const isDeleteLoading = ref(false);

const openDeleteAlert = (user: User) => {
    deleteForm.id = user.id;
    deleteForm.name = user.name;
    isDeleteOpen.value = true;
};

const onDelete = () => {
    isDeleteLoading.value = true;
    deleteForm.delete(route('users.destroy', deleteForm.id), {
        preserveScroll: true,
        onSuccess: () => {
            isDeleteOpen.value = false;
        },
        onFinish: () => {
            isDeleteLoading.value = false;
        },
    });
};

// --- TABLE CONFIG ---
const columns: ColumnDef<User>[] = [
    {
        accessorKey: 'name',
        header: 'Name',
        cell: ({ row }) =>
            h('div', { class: 'font-medium' }, row.getValue('name')),
    },
    {
        accessorKey: 'email',
        header: 'Email',
        cell: ({ row }) => h('div', row.getValue('email')),
    },
    {
        accessorKey: 'roles',
        header: 'Roles',
        cell: ({ row }) => {
            const roles = row.original.roles;
            return h(
                'div',
                { class: 'flex flex-wrap gap-1' },
                roles.map((role) =>
                    h(Badge, { variant: 'outline' }, () => role.name),
                ),
            );
        },
    },
    {
        accessorKey: 'is_active',
        header: 'Status',
        cell: ({ row }) => {
            const user = row.original;
            if (canToggleActive.value) {
                return h(
                    Button,
                    {
                        variant: user.is_active ? 'default' : 'secondary',
                        size: 'sm',
                        class: 'h-7 gap-1.5 text-xs',
                        onClick: () => doToggleActive(user),
                    },
                    () => [
                        h(user.is_active ? ToggleRight : ToggleLeft, {
                            class: 'h-3.5 w-3.5',
                        }),
                        user.is_active ? 'Aktif' : 'Non-aktif',
                    ],
                );
            }
            return h(
                Badge,
                { variant: user.is_active ? 'default' : 'secondary' },
                () => (user.is_active ? 'Aktif' : 'Non-aktif'),
            );
        },
    },
    {
        accessorKey: 'email_verified_at',
        header: 'Verif. Email',
        cell: ({ row }) => {
            const verified = !!row.original.email_verified_at;
            return h('div', { class: 'flex items-center gap-1.5' }, [
                h(verified ? BadgeCheck : BadgeX, {
                    class: verified
                        ? 'h-4 w-4 text-green-500'
                        : 'h-4 w-4 text-muted-foreground',
                }),
                h(
                    'span',
                    {
                        class: verified
                            ? 'text-sm text-green-600'
                            : 'text-sm text-muted-foreground',
                    },
                    verified ? 'Terverifikasi' : 'Belum',
                ),
            ]);
        },
    },
];

const toggleActiveForm = useForm({});

const doToggleActive = (user: User) => {
    toggleActiveForm.patch(route('users.toggle-active', user.id), {
        preserveScroll: true,
    });
};

const actionList: ActionItem<User>[] = [
    ...(canEdit.value
        ? [
              {
                  label: 'Edit User',
                  icon: Pencil,
                  onClick: (user: User) =>
                      userFormRef.value?.openEditModal(user),
              },
          ]
        : []),
    ...(canDelete.value
        ? [
              {
                  label: 'Delete User',
                  icon: Trash,
                  class: 'text-red-600 focus:text-red-600',
                  onClick: (user: User) => openDeleteAlert(user),
              },
          ]
        : []),
];

const breadcrumbs = [{ title: 'Users', href: '/users' }];
</script>

<template>
    <Head title="Users" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 p-4">
            <div class="flex items-center justify-between gap-4">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h2 class="text-2xl font-bold">Users</h2>
                        <p class="text-sm text-gray-500">Kelola data users</p>
                    </div>
                </div>
                <div class="flex items-center justify-end gap-2">
                    <div v-if="canCreate">
                        <Button
                            class="w-32"
                            data-tour="users-add-btn"
                            @click="userFormRef?.openCreateModal()"
                        >
                            Tambah
                        </Button>
                    </div>
                </div>
            </div>

            <Card class="w-full px-4" data-tour="users-table">
                <DataTable
                    :data="props.users.data"
                    :columns="columns"
                    :total="props.users.total"
                    :per-page="props.users.per_page"
                    :current-page="props.users.current_page"
                    :actions="true"
                    :action-list="actionList"
                    @page-change="handlePageChange"
                    @per-page-change="handlePerPageChange"
                    @search-change="handleSearchChange"
                />
            </Card>
        </div>

        <UserForm ref="userFormRef" :role-options="rolesOptions" />

        <ConfirmDialog
            v-model:open="isDeleteOpen"
            title="Delete User?"
            :description="`Are you sure you want to delete user ${deleteForm.name}? This action cannot be undone.`"
            confirm-text="Yes, Delete"
            cancel-text="Cancel"
            variant="destructive"
            :is-loading="isDeleteLoading"
            @confirm="onDelete"
        />
    </AppLayout>
</template>
