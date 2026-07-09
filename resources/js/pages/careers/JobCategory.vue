<script setup lang="ts">
import ConfirmDialog from '@/components/AlertDialog.vue';
import { Button } from '@/components/ui/button';
import DataTable, {
    type ActionItem,
} from '@/components/ui/data-table/DataTable.vue';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useDataTable } from '@/composables/useDataTable';
import AppLayout from '@/layouts/AppLayout.vue';
import { type PaginatedResponse } from '@/types';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { type ColumnDef } from '@tanstack/vue-table';
import { CheckCircle, Pencil, Plus, Trash2, XCircle } from 'lucide-vue-next';
import { computed, h, ref } from 'vue';

interface JobCategory {
    id: string;
    name: string;
    slug: string;
    is_active: boolean;
}

const page = usePage();
const authPermissions = (page.props.auth as any).permissions as Record<
    string,
    boolean
>;
const canCreate = computed(() => !!authPermissions['job-category-create']);
const canEdit = computed(() => !!authPermissions['job-category-edit']);
const canDelete = computed(() => !!authPermissions['job-category-delete']);

const props = defineProps<{
    categories: PaginatedResponse<JobCategory>;
    filters: Record<string, string>;
}>();

const { handlePageChange, handlePerPageChange, handleSearchChange } =
    useDataTable({
        routeName: 'careers.job-categories.index',
        componentKey: 'categories',
    });

const isModalOpen = ref(false);
const editingId = ref<string | null>(null);

const form = useForm({
    name: '',
    is_active: true as boolean,
});

const openCreate = () => {
    editingId.value = null;
    form.reset();
    form.is_active = true;
    isModalOpen.value = true;
};

const openEdit = (cat: JobCategory) => {
    editingId.value = cat.id;
    form.name = cat.name;
    form.is_active = cat.is_active;
    isModalOpen.value = true;
};

const submitForm = () => {
    if (editingId.value) {
        form.put(route('careers.job-categories.update', editingId.value), {
            preserveScroll: true,
            onSuccess: () => {
                isModalOpen.value = false;
                form.reset();
            },
        });
    } else {
        form.post(route('careers.job-categories.store'), {
            preserveScroll: true,
            onSuccess: () => {
                isModalOpen.value = false;
                form.reset();
            },
        });
    }
};

const deleteForm = useForm({ id: '', name: '' });
const isDeleteOpen = ref(false);
const isDeleteLoading = ref(false);

const openDelete = (cat: JobCategory) => {
    deleteForm.id = cat.id;
    deleteForm.name = cat.name;
    isDeleteOpen.value = true;
};

const onDelete = () => {
    isDeleteLoading.value = true;
    deleteForm.delete(route('careers.job-categories.destroy', deleteForm.id), {
        preserveScroll: true,
        onSuccess: () => {
            isDeleteOpen.value = false;
        },
        onFinish: () => {
            isDeleteLoading.value = false;
        },
    });
};

const columns: ColumnDef<JobCategory>[] = [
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
                'span',
                { class: 'text-sm text-muted-foreground font-mono' },
                row.getValue('slug'),
            ),
    },
    {
        accessorKey: 'is_active',
        header: 'Status',
        cell: ({ row }) => {
            const active = row.getValue('is_active') as boolean;
            return h(
                'span',
                {
                    class: `inline-flex items-center gap-1 text-xs font-medium px-2 py-0.5 rounded-full ${active ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-600'}`,
                },
                [
                    h(active ? CheckCircle : XCircle, { class: 'h-3 w-3' }),
                    active ? 'Aktif' : 'Nonaktif',
                ],
            );
        },
    },
];

const actionList = computed<ActionItem<JobCategory>[]>(() => [
    ...(canEdit.value
        ? [
              {
                  label: 'Edit',
                  icon: Pencil,
                  onClick: (cat: JobCategory) => openEdit(cat),
              },
          ]
        : []),
    ...(canDelete.value
        ? [
              {
                  label: 'Hapus',
                  icon: Trash2,
                  class: 'text-destructive focus:text-destructive',
                  onClick: (cat: JobCategory) => openDelete(cat),
              },
          ]
        : []),
]);

const breadcrumbs = [
    { title: 'Karir', href: route('careers.job-categories.index') },
    { title: 'Kategori Lowongan', href: route('careers.job-categories.index') },
];
</script>

<template>
    <Head title="Kategori Lowongan" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">
                        Kategori Lowongan
                    </h1>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Kelola kategori untuk lowongan kerja.
                    </p>
                </div>
                <Button
                    v-if="canCreate"
                    class="gap-2"
                    data-tour="job-category-add-btn"
                    @click="openCreate"
                >
                    <Plus class="h-4 w-4" /> Tambah Kategori
                </Button>
            </div>

            <div
                class="overflow-hidden rounded-xl border bg-card shadow-sm"
                data-tour="job-category-table"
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

        <!-- Create/Edit Modal -->
        <Dialog v-model:open="isModalOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>{{
                        editingId ? 'Edit Kategori' : 'Tambah Kategori'
                    }}</DialogTitle>
                </DialogHeader>

                <form
                    class="flex flex-col gap-4"
                    data-tour="job-category-dialog-form"
                    @submit.prevent="submitForm"
                >
                    <div class="flex flex-col gap-1.5">
                        <Label for="cat-name"
                            >Nama <span class="text-destructive">*</span></Label
                        >
                        <Input
                            id="cat-name"
                            v-model="form.name"
                            placeholder="Contoh: Engineering, Marketing..."
                        />
                        <p
                            v-if="form.errors.name"
                            class="text-xs text-destructive"
                        >
                            {{ form.errors.name }}
                        </p>
                    </div>

                    <div
                        class="flex items-center justify-between rounded-lg border p-3"
                    >
                        <div>
                            <Label>Status Aktif</Label>
                            <p class="mt-0.5 text-xs text-muted-foreground">
                                Tampilkan kategori ini di website
                            </p>
                        </div>
                        <div class="relative inline-flex h-5 w-9 items-center">
                            <input
                                id="is_active"
                                type="checkbox"
                                v-model="form.is_active"
                                class="peer h-5 w-9 cursor-pointer appearance-none rounded-full bg-slate-200 transition-colors checked:bg-primary"
                            />
                            <span
                                class="pointer-events-none absolute left-0.5 h-4 w-4 rounded-full bg-white shadow-sm transition-transform peer-checked:translate-x-4"
                            ></span>
                        </div>
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            data-tour="job-category-dialog-close"
                            @click="isModalOpen = false"
                            >Batal</Button
                        >
                        <Button type="submit" :disabled="form.processing">
                            {{ form.processing ? 'Menyimpan...' : 'Simpan' }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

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
