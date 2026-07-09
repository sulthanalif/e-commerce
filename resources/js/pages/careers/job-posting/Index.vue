<script setup lang="ts">
import ConfirmDialog from '@/components/AlertDialog.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import DataTable, {
    type ActionItem,
} from '@/components/ui/data-table/DataTable.vue';
import { useDataTable } from '@/composables/useDataTable';
import AppLayout from '@/layouts/AppLayout.vue';
import { type PaginatedResponse } from '@/types';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { type ColumnDef } from '@tanstack/vue-table';
import {
    CheckCircle,
    Eye,
    Pencil,
    Plus,
    Trash2,
    XCircle,
} from 'lucide-vue-next';
import { computed, h, ref } from 'vue';

interface JobCategory {
    id: string;
    name: string;
}

interface JobPosting {
    id: string;
    title: string;
    slug: string;
    employment_type: string;
    location_type: string;
    location: string | null;
    is_active: boolean;
    published_at: string | null;
    expired_at: string | null;
    category: JobCategory | null;
    created_at: string;
}

const page = usePage();
const authPermissions = (page.props.auth as any).permissions as Record<
    string,
    boolean
>;
const canCreate = computed(() => !!authPermissions['job-posting-create']);
const canEdit = computed(() => !!authPermissions['job-posting-edit']);
const canDelete = computed(() => !!authPermissions['job-posting-delete']);

const props = defineProps<{
    postings: PaginatedResponse<JobPosting>;
    filters: Record<string, string>;
}>();

const { handlePageChange, handlePerPageChange, handleSearchChange } =
    useDataTable({
        routeName: 'careers.job-postings.index',
        componentKey: 'postings',
    });

const deleteForm = useForm({ id: '', title: '' });
const isDeleteOpen = ref(false);
const isDeleteLoading = ref(false);

const openDelete = (p: JobPosting) => {
    deleteForm.id = p.id;
    deleteForm.title = p.title;
    isDeleteOpen.value = true;
};

const onDelete = () => {
    isDeleteLoading.value = true;
    deleteForm.delete(route('careers.job-postings.destroy', deleteForm.id), {
        preserveScroll: true,
        onSuccess: () => {
            isDeleteOpen.value = false;
        },
        onFinish: () => {
            isDeleteLoading.value = false;
        },
    });
};

const employmentLabel: Record<string, string> = {
    'full-time': 'Full-time',
    'part-time': 'Part-time',
    internship: 'Magang',
    freelance: 'Freelance',
    contract: 'Kontrak',
};

const locationLabel: Record<string, string> = {
    'on-site': 'On-site',
    remote: 'Remote',
    hybrid: 'Hybrid',
};

const formatDate = (dateStr: string | null) => {
    if (!dateStr) return '—';
    return new Date(dateStr).toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    });
};

const isExpired = (posting: JobPosting) => {
    if (!posting.expired_at) return false;
    return new Date(posting.expired_at) < new Date();
};

const columns: ColumnDef<JobPosting>[] = [
    {
        accessorKey: 'title',
        header: 'Lowongan',
        cell: ({ row }) =>
            h('div', { class: 'max-w-xs' }, [
                h('div', { class: 'font-medium' }, row.getValue('title')),
                row.original.category
                    ? h(
                          'span',
                          { class: 'text-xs text-muted-foreground' },
                          row.original.category.name,
                      )
                    : null,
            ]),
    },
    {
        accessorKey: 'employment_type',
        header: 'Tipe',
        cell: ({ row }) =>
            h(
                Badge,
                { variant: 'outline', class: 'text-xs' },
                () =>
                    employmentLabel[
                        row.getValue('employment_type') as string
                    ] ?? row.getValue('employment_type'),
            ),
    },
    {
        accessorKey: 'location_type',
        header: 'Lokasi',
        cell: ({ row }) =>
            h('div', {}, [
                h(
                    'span',
                    { class: 'text-sm' },
                    locationLabel[row.getValue('location_type') as string] ??
                        '',
                ),
                row.original.location
                    ? h(
                          'span',
                          { class: 'text-xs text-muted-foreground block' },
                          row.original.location,
                      )
                    : null,
            ]),
    },
    {
        accessorKey: 'expired_at',
        header: 'Deadline',
        cell: ({ row }) =>
            h(
                'span',
                {
                    class: `text-sm ${isExpired(row.original) ? 'text-destructive' : 'text-muted-foreground'}`,
                },
                formatDate(row.original.expired_at),
            ),
    },
    {
        accessorKey: 'is_active',
        header: 'Status',
        cell: ({ row }) => {
            const posting = row.original;
            const expired = isExpired(posting);
            const inactive = !posting.is_active;
            if (expired) {
                return h(
                    'span',
                    {
                        class: 'inline-flex items-center gap-1 text-xs font-medium px-2 py-0.5 rounded-full bg-orange-100 text-orange-600',
                    },
                    'Kadaluarsa',
                );
            }
            return h(
                'span',
                {
                    class: `inline-flex items-center gap-1 text-xs font-medium px-2 py-0.5 rounded-full ${!inactive ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-600'}`,
                },
                [
                    h(!inactive ? CheckCircle : XCircle, { class: 'h-3 w-3' }),
                    !inactive ? 'Aktif' : 'Nonaktif',
                ],
            );
        },
    },
];

const actionList = computed<ActionItem<JobPosting>[]>(() => [
    ...(canEdit.value
        ? [
              {
                  label: 'Edit',
                  icon: Pencil,
                  onClick: (p: JobPosting) =>
                      router.visit(route('careers.job-postings.edit', p.id)),
              },
          ]
        : []),
    {
        label: 'Lihat',
        icon: Eye,
        onClick: (p: JobPosting) =>
            window.open(route('careers.show', p.slug), '_blank'),
    },
    ...(canDelete.value
        ? [
              {
                  label: 'Hapus',
                  icon: Trash2,
                  class: 'text-destructive focus:text-destructive',
                  onClick: (p: JobPosting) => openDelete(p),
              },
          ]
        : []),
]);

const breadcrumbs = [
    { title: 'Karir', href: route('careers.job-postings.index') },
    { title: 'Lowongan Kerja', href: route('careers.job-postings.index') },
];
</script>

<template>
    <Head title="Lowongan Kerja" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">
                        Lowongan Kerja
                    </h1>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Kelola dan publikasikan lowongan kerja.
                    </p>
                </div>
                <Button
                    v-if="canCreate"
                    class="gap-2"
                    data-tour="job-add-btn"
                    @click="router.visit(route('careers.job-postings.create'))"
                >
                    <Plus class="h-4 w-4" /> Tambah Lowongan
                </Button>
            </div>

            <div
                class="overflow-hidden rounded-xl border bg-card shadow-sm"
                data-tour="job-table"
            >
                <DataTable
                    :data="props.postings.data"
                    :columns="columns"
                    :total="props.postings.total"
                    :per-page="props.postings.per_page"
                    :current-page="props.postings.current_page"
                    :actions="actionList.length > 0"
                    :action-list="actionList"
                    search-placeholder="Cari lowongan..."
                    @page-change="handlePageChange"
                    @per-page-change="handlePerPageChange"
                    @search-change="handleSearchChange"
                />
            </div>
        </div>

        <ConfirmDialog
            v-model:open="isDeleteOpen"
            title="Hapus Lowongan?"
            :description="`Lowongan '${deleteForm.title}' beserta semua lamarannya akan dihapus. Lanjutkan?`"
            confirm-text="Ya, Hapus"
            variant="destructive"
            :is-loading="isDeleteLoading"
            @confirm="onDelete"
        />
    </AppLayout>
</template>
