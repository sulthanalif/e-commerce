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
import { Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { computed, h, ref } from 'vue';

interface BlogTag {
    id: string;
    name: string;
    slug: string;
    order: number;
}

const page = usePage();
const authPermissions = (page.props.auth as any).permissions as Record<
    string,
    boolean
>;
const canCreate = computed(() => !!authPermissions['blog-tag-create']);
const canEdit = computed(() => !!authPermissions['blog-tag-edit']);
const canDelete = computed(() => !!authPermissions['blog-tag-delete']);

const props = defineProps<{
    tags: PaginatedResponse<BlogTag>;
    filters?: Record<string, string>;
}>();

const { handlePageChange, handlePerPageChange, handleSearchChange } =
    useDataTable({
        routeName: 'blogs.tags.index',
        componentKey: 'tags',
    });

// Modal state
const isModalOpen = ref(false);
const editingId = ref<string | null>(null);

const form = useForm({
    name: '',
    slug: '',
    order: 0,
});

const openCreate = () => {
    editingId.value = null;
    form.reset();
    isModalOpen.value = true;
};

const openEdit = (tag: BlogTag) => {
    editingId.value = tag.id;
    form.name = tag.name;
    form.slug = tag.slug;
    form.order = tag.order;
    isModalOpen.value = true;
};

const submitForm = () => {
    if (editingId.value) {
        form.put(route('blogs.tags.update', editingId.value), {
            preserveScroll: true,
            onSuccess: () => {
                isModalOpen.value = false;
                form.reset();
            },
        });
    } else {
        form.post(route('blogs.tags.store'), {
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

const openDelete = (tag: BlogTag) => {
    deleteForm.id = tag.id;
    deleteForm.name = tag.name;
    isDeleteOpen.value = true;
};

const onDelete = () => {
    isDeleteLoading.value = true;
    deleteForm.delete(route('blogs.tags.destroy', deleteForm.id), {
        preserveScroll: true,
        onSuccess: () => {
            isDeleteOpen.value = false;
        },
        onFinish: () => {
            isDeleteLoading.value = false;
        },
    });
};

const columns: ColumnDef<BlogTag>[] = [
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

const actionList = computed<ActionItem<BlogTag>[]>(() => [
    ...(canEdit.value
        ? [
              {
                  label: 'Edit',
                  icon: Pencil,
                  onClick: (tag: BlogTag) => openEdit(tag),
              },
          ]
        : []),
    ...(canDelete.value
        ? [
              {
                  label: 'Hapus',
                  icon: Trash2,
                  class: 'text-destructive focus:text-destructive',
                  onClick: (tag: BlogTag) => openDelete(tag),
              },
          ]
        : []),
]);

const breadcrumbs = [
    { title: 'Blog', href: route('blogs.posts.index') },
    { title: 'Tag', href: route('blogs.tags.index') },
];
</script>

<template>
    <Head title="Tag Blog" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Tag Blog</h1>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Kelola tag untuk artikel blog.
                    </p>
                </div>
                <Button
                    v-if="canCreate"
                    class="gap-2"
                    data-tour="blog-tag-add-btn"
                    @click="openCreate"
                >
                    <Plus class="h-4 w-4" /> Tambah Tag
                </Button>
            </div>

            <div
                class="overflow-hidden rounded-xl border bg-card shadow-sm"
                data-tour="blog-tag-table"
            >
                <DataTable
                    :data="props.tags.data"
                    :columns="columns"
                    :total="props.tags.total"
                    :per-page="props.tags.per_page"
                    :current-page="props.tags.current_page"
                    :actions="actionList.length > 0"
                    :action-list="actionList"
                    search-placeholder="Cari tag..."
                    @page-change="handlePageChange"
                    @per-page-change="handlePerPageChange"
                    @search-change="handleSearchChange"
                />
            </div>
        </div>

        <!-- Create/Edit Modal -->
        <Dialog v-model:open="isModalOpen">
            <DialogContent class="sm:max-w-sm">
                <DialogHeader>
                    <DialogTitle>{{
                        editingId ? 'Edit Tag' : 'Tambah Tag'
                    }}</DialogTitle>
                </DialogHeader>

                <form
                    class="flex flex-col gap-4"
                    data-tour="blog-tag-dialog-form"
                    @submit.prevent="submitForm"
                >
                    <div class="flex flex-col gap-1.5">
                        <Label for="tag-name"
                            >Nama <span class="text-destructive">*</span></Label
                        >
                        <Input
                            id="tag-name"
                            v-model="form.name"
                            placeholder="Nama tag"
                        />
                        <p
                            v-if="form.errors.name"
                            class="text-xs text-destructive"
                        >
                            {{ form.errors.name }}
                        </p>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <Label for="tag-slug"
                            >Slug
                            <span class="text-xs text-muted-foreground"
                                >(kosongkan untuk otomatis)</span
                            ></Label
                        >
                        <Input
                            id="tag-slug"
                            v-model="form.slug"
                            placeholder="slug-tag"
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
                        <Label for="tag-order">Urutan</Label>
                        <Input
                            id="tag-order"
                            v-model.number="form.order"
                            type="number"
                            min="0"
                        />
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            data-tour="blog-tag-dialog-close"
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
            title="Hapus Tag?"
            :description="`Tag '${deleteForm.name}' akan dihapus. Lanjutkan?`"
            confirm-text="Ya, Hapus"
            variant="destructive"
            :is-loading="isDeleteLoading"
            @confirm="onDelete"
        />
    </AppLayout>
</template>
