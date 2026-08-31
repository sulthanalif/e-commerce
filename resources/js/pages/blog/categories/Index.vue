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
import { Textarea } from '@/components/ui/textarea';
import { useDataTable } from '@/composables/useDataTable';
import AppLayout from '@/layouts/AppLayout.vue';
import { type PaginatedResponse } from '@/types';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { type ColumnDef } from '@tanstack/vue-table';
import { Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { computed, h, ref } from 'vue';

interface BlogCategory {
    id: string;
    name: string;
    slug: string;
    description: string | null;
    order: number;
}

const page = usePage();
const authPermissions = (page.props.auth as any).permissions as Record<
    string,
    boolean
>;
const canCreate = computed(() => !!authPermissions['blog-category-create']);
const canEdit = computed(() => !!authPermissions['blog-category-edit']);
const canDelete = computed(() => !!authPermissions['blog-category-delete']);

const props = defineProps<{
    categories: PaginatedResponse<BlogCategory>;
    filters?: Record<string, string>;
}>();

const { handlePageChange, handlePerPageChange, handleSearchChange } =
    useDataTable({
        routeName: 'blogs.categories.index',
        componentKey: 'categories',
    });

// Modal state
const isModalOpen = ref(false);
const editingId = ref<string | null>(null);

const form = useForm({
    name: '',
    slug: '',
    description: '',
    order: 0,
});

const openCreate = () => {
    editingId.value = null;
    form.reset();
    isModalOpen.value = true;
};

const openEdit = (cat: BlogCategory) => {
    editingId.value = cat.id;
    form.name = cat.name;
    form.slug = cat.slug;
    form.description = cat.description ?? '';
    form.order = cat.order;
    isModalOpen.value = true;
};

const submitForm = () => {
    if (editingId.value) {
        form.put(route('blogs.categories.update', editingId.value), {
            preserveScroll: true,
            onSuccess: () => {
                isModalOpen.value = false;
                form.reset();
            },
        });
    } else {
        form.post(route('blogs.categories.store'), {
            preserveScroll: true,
            onSuccess: () => {
                isModalOpen.value = false;
                form.reset();
            },
        });
    }
};

// Delete
const deleteForm = useForm({ id: '', name: '' });
const isDeleteOpen = ref(false);
const isDeleteLoading = ref(false);

const openDelete = (cat: BlogCategory) => {
    deleteForm.id = cat.id;
    deleteForm.name = cat.name;
    isDeleteOpen.value = true;
};

const onDelete = () => {
    isDeleteLoading.value = true;
    deleteForm.delete(route('blogs.categories.destroy', deleteForm.id), {
        preserveScroll: true,
        onSuccess: () => {
            isDeleteOpen.value = false;
        },
        onFinish: () => {
            isDeleteLoading.value = false;
        },
    });
};

const columns: ColumnDef<BlogCategory>[] = [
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
        accessorKey: 'description',
        header: 'Deskripsi',
        cell: ({ row }) =>
            h(
                'span',
                { class: 'text-sm text-muted-foreground' },
                row.original.description ?? '—',
            ),
    },
    {
        accessorKey: 'order',
        header: 'Urutan',
        cell: ({ row }) =>
            h(
                'span',
                { class: 'text-sm text-muted-foreground' },
                `#${row.getValue('order')}`,
            ),
    },
];

const actionList = computed<ActionItem<BlogCategory>[]>(() => [
    ...(canEdit.value
        ? [
              {
                  label: 'Edit',
                  icon: Pencil,
                  onClick: (cat: BlogCategory) => openEdit(cat),
              },
          ]
        : []),
    ...(canDelete.value
        ? [
              {
                  label: 'Hapus',
                  icon: Trash2,
                  class: 'text-destructive focus:text-destructive',
                  onClick: (cat: BlogCategory) => openDelete(cat),
              },
          ]
        : []),
]);

const breadcrumbs = [
    { title: 'Blog', href: route('blogs.posts.index') },
    { title: 'Kategori', href: route('blogs.categories.index') },
];
</script>

<template>
    <Head title="Kategori Blog" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">
                        Kategori Blog
                    </h1>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Kelola kategori untuk artikel blog.
                    </p>
                </div>
                <Button
                    v-if="canCreate"
                    class="gap-2"
                    data-tour="blog-category-add-btn"
                    @click="openCreate"
                >
                    <Plus class="h-4 w-4" /> Tambah Kategori
                </Button>
            </div>

            <div
                class="overflow-hidden rounded-xl border bg-card shadow-sm"
                data-tour="blog-category-table"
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
                    data-tour="blog-category-dialog-form"
                    @submit.prevent="submitForm"
                >
                    <div class="flex flex-col gap-1.5">
                        <Label for="cat-name"
                            >Nama <span class="text-destructive">*</span></Label
                        >
                        <Input
                            id="cat-name"
                            v-model="form.name"
                            placeholder="Nama kategori"
                        />
                        <p
                            v-if="form.errors.name"
                            class="text-xs text-destructive"
                        >
                            {{ form.errors.name }}
                        </p>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <Label for="cat-slug"
                            >Slug
                            <span class="text-xs text-muted-foreground"
                                >(kosongkan untuk otomatis)</span
                            ></Label
                        >
                        <Input
                            id="cat-slug"
                            v-model="form.slug"
                            placeholder="slug-kategori"
                            class="font-mono text-sm"
                        />
                        <p
                            v-if="form.errors.slug"
                            class="text-xs text-destructive"
                        >
                            {{ form.errors.slug }}
                        </p>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <Label for="cat-desc">Deskripsi</Label>
                        <Textarea
                            id="cat-desc"
                            v-model="form.description"
                            rows="3"
                            placeholder="Deskripsi singkat..."
                        />
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <Label for="cat-order">Urutan</Label>
                        <Input
                            id="cat-order"
                            v-model.number="form.order"
                            type="number"
                            min="0"
                        />
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            data-tour="blog-category-dialog-close"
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
            :description="`Kategori '${deleteForm.name}' akan dihapus. Lanjutkan?`"
            confirm-text="Ya, Hapus"
            variant="destructive"
            :is-loading="isDeleteLoading"
            @confirm="onDelete"
        />
    </AppLayout>
</template>
