<script setup lang="ts">
import ConfirmDialog from '@/components/AlertDialog.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import DataTable, {
    type ActionItem,
} from '@/components/ui/data-table/DataTable.vue';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useDataTable } from '@/composables/useDataTable';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDateTime } from '@/lib/utils';
import { type PaginatedResponse } from '@/types';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { type ColumnDef } from '@tanstack/vue-table';
import {
    BarChart3,
    BookOpen,
    Eye,
    Flame,
    Pencil,
    Plus,
    Search,
    Trash2,
    TrendingUp,
    X,
} from 'lucide-vue-next';
import { computed, h, ref } from 'vue';

interface BlogCategory {
    id: string;
    name: string;
}

interface BlogPost {
    id: string;
    title: string;
    slug: string;
    status: 'draft' | 'published';
    is_featured: boolean;
    views_count: number;
    published_at: string | null;
    categories: BlogCategory[];
    author: { id: string; name: string } | null;
    created_at: string;
}

interface BlogAnalytics {
    total_posts: number;
    total_published: number;
    total_views: number;
    views_today: number;
    top_post: {
        title: string;
        views: number;
        slug: string;
    } | null;
}

const page = usePage();
const authPermissions = (page.props.auth as any).permissions as Record<
    string,
    boolean
>;
const canCreate = computed(() => !!authPermissions['blog-post-create']);
const canEdit = computed(() => !!authPermissions['blog-post-edit']);
const canDelete = computed(() => !!authPermissions['blog-post-delete']);

const props = defineProps<{
    posts: PaginatedResponse<BlogPost>;
    analytics?: BlogAnalytics;
    filters: { search?: string; status?: string };
}>();

const { handlePageChange, handlePerPageChange, handleSearchChange } =
    useDataTable({
        routeName: 'blogs.posts.index',
        componentKey: 'posts',
    });

const STATUS_OPTIONS = [
    { value: '__all__', label: 'Semua Status' },
    { value: 'published', label: 'Published / Terjadwal' },
    { value: 'draft', label: 'Draft' },
];

const localSearch = ref(props.filters.search ?? '');
const statusFilter = ref(props.filters.status || '__all__');

const applyStatusFilter = (val: string) => {
    const status = val === '__all__' ? '' : val;
    const current = Object.fromEntries(
        new URLSearchParams(window.location.search),
    );
    router.get(
        route('blogs.posts.index'),
        {
            ...current,
            status: status || undefined,
            page: 1,
        },
        { preserveState: true, preserveScroll: true, only: ['posts'] },
    );
};

const onStatusSelect = (val: string) => {
    statusFilter.value = val;
    applyStatusFilter(val);
};

const clearStatus = () => {
    statusFilter.value = '__all__';
    applyStatusFilter('__all__');
};

// Delete
const deleteForm = useForm({ id: '', title: '' });
const isDeleteOpen = ref(false);
const isDeleteLoading = ref(false);

const openDelete = (post: BlogPost) => {
    deleteForm.id = post.id;
    deleteForm.title = post.title;
    isDeleteOpen.value = true;
};

const onDelete = () => {
    isDeleteLoading.value = true;
    deleteForm.delete(route('blogs.posts.destroy', deleteForm.id), {
        preserveScroll: true,
        onSuccess: () => {
            isDeleteOpen.value = false;
        },
        onFinish: () => {
            isDeleteLoading.value = false;
        },
    });
};

const formatDate = (dateStr: string | null) => {
    if (!dateStr) return '—';
    return new Date(dateStr).toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    });
};

const columns: ColumnDef<BlogPost>[] = [
    {
        accessorKey: 'title',
        header: 'Judul',
        cell: ({ row }) =>
            h('div', { class: 'max-w-xs' }, [
                h(
                    'div',
                    {
                        class: 'font-medium line-clamp-2 cursor-pointer hover:underline text-primary',
                        onClick: () =>
                            router.visit(
                                route('blogs.posts.show', row.original.id),
                            ),
                    },
                    row.getValue('title'),
                ),
                row.original.categories.length > 0
                    ? h(
                          'div',
                          { class: 'flex gap-1 mt-1 flex-wrap' },
                          row.original.categories.map((c) =>
                              h(
                                  'span',
                                  { class: 'text-xs text-muted-foreground' },
                                  c.name,
                              ),
                          ),
                      )
                    : null,
            ]),
    },
    {
        accessorKey: 'author',
        header: 'Penulis',
        cell: ({ row }) =>
            h(
                'span',
                { class: 'text-sm text-muted-foreground' },
                row.original.author?.name ?? '—',
            ),
    },
    {
        accessorKey: 'status',
        header: 'Status',
        cell: ({ row }) => {
            const status = row.original.status;
            const isLive =
                status === 'published' &&
                row.original.published_at &&
                new Date(row.original.published_at) <= new Date();

            return h(
                Badge,
                {
                    variant: 'outline',
                    class: isLive
                        ? 'bg-emerald-100 text-emerald-700 border-emerald-200'
                        : status === 'published'
                          ? 'bg-yellow-100 text-yellow-700 border-yellow-200'
                          : 'bg-slate-100 text-slate-500 border-slate-200',
                },
                () =>
                    isLive
                        ? 'Published'
                        : status === 'published'
                          ? 'Terjadwal'
                          : 'Draft',
            );
        },
    },
    {
        accessorKey: 'views_count',
        header: 'Pembaca',
        cell: ({ row }) =>
            h(
                'div',
                { class: 'flex items-center gap-1.5 text-sm font-medium' },
                [
                    h(Eye, { class: 'h-3.5 w-3.5 text-muted-foreground' }),
                    h(
                        'span',
                        (row.original.views_count ?? 0).toLocaleString('id-ID'),
                    ),
                ],
            ),
    },
    {
        accessorKey: 'published_at',
        header: 'Tanggal Post',
        cell: ({ row }) =>
            h(
                'span',
                { class: 'text-sm text-muted-foreground whitespace-nowrap' },
                formatDateTime(row.original.published_at),
            ),
    },
    {
        accessorKey: 'is_featured',
        header: 'Unggulan',
        cell: ({ row }) =>
            row.original.is_featured
                ? h(
                      Badge,
                      {
                          variant: 'outline',
                          class: 'bg-blue-100 text-blue-700 border-blue-200',
                      },
                      () => 'Ya',
                  )
                : h('span', { class: 'text-muted-foreground text-sm' }, '—'),
    },
];

const actionList = computed<ActionItem<BlogPost>[]>(() => [
    {
        label: 'Detail & Analisis',
        icon: BarChart3,
        onClick: (post: BlogPost) =>
            router.visit(route('blogs.posts.show', post.id)),
    },
    ...(canEdit.value
        ? [
              {
                  label: 'Edit Post',
                  icon: Pencil,
                  onClick: (post: BlogPost) =>
                      router.visit(route('blogs.posts.edit', post.id)),
              },
          ]
        : []),
    {
        label: 'Lihat di FE',
        icon: Eye,
        onClick: (post: BlogPost) =>
            window.open(route('blog.detail', post.slug), '_blank'),
    },
    ...(canDelete.value
        ? [
              {
                  label: 'Hapus Post',
                  icon: Trash2,
                  class: 'text-destructive focus:text-destructive',
                  onClick: (post: BlogPost) => openDelete(post),
              },
          ]
        : []),
]);

const breadcrumbs = [
    { title: 'Blog', href: route('blogs.posts.index') },
    { title: 'Post', href: route('blogs.posts.index') },
];
</script>

<template>
    <Head title="Post Blog" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Post Blog</h1>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Kelola artikel dan publikasi blog.
                    </p>
                </div>
                <Button
                    v-if="canCreate"
                    class="gap-2"
                    data-tour="blog-add-btn"
                    @click="router.visit(route('blogs.posts.create'))"
                >
                    <Plus class="h-4 w-4" /> Tulis Post
                </Button>
            </div>

            <!-- Analytics Summary Cards -->
            <div
                v-if="props.analytics"
                class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4"
            >
                <Card class="border shadow-sm">
                    <CardContent class="flex items-center gap-4 p-5">
                        <div
                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600 dark:bg-blue-950/50 dark:text-blue-400"
                        >
                            <Eye class="h-6 w-6" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-medium text-muted-foreground">
                                Total Pembaca
                            </p>
                            <h3 class="text-xl font-bold tracking-tight">
                                {{
                                    (
                                        props.analytics.total_views ?? 0
                                    ).toLocaleString('id-ID')
                                }}
                            </h3>
                            <p class="text-xs text-muted-foreground truncate">
                                Total tayangan artikel
                            </p>
                        </div>
                    </CardContent>
                </Card>

                <Card class="border shadow-sm">
                    <CardContent class="flex items-center gap-4 p-5">
                        <div
                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-950/50 dark:text-emerald-400"
                        >
                            <TrendingUp class="h-6 w-6" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-medium text-muted-foreground">
                                Pembaca Hari Ini
                            </p>
                            <h3 class="text-xl font-bold tracking-tight">
                                {{
                                    (
                                        props.analytics.views_today ?? 0
                                    ).toLocaleString('id-ID')
                                }}
                            </h3>
                            <p class="text-xs text-muted-foreground truncate">
                                Kunjungan unik hari ini
                            </p>
                        </div>
                    </CardContent>
                </Card>

                <Card class="border shadow-sm">
                    <CardContent class="flex items-center gap-4 p-5">
                        <div
                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-950/50 dark:text-amber-400"
                        >
                            <Flame class="h-6 w-6" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-medium text-muted-foreground">
                                Artikel Terpopuler
                            </p>
                            <h3 class="text-xl font-bold tracking-tight">
                                {{
                                    props.analytics.top_post
                                        ? (
                                              props.analytics.top_post.views ??
                                              0
                                          ).toLocaleString('id-ID') + ' views'
                                        : '—'
                                }}
                            </h3>
                            <p
                                class="text-xs text-muted-foreground truncate"
                                :title="props.analytics.top_post?.title"
                            >
                                {{
                                    props.analytics.top_post?.title ??
                                    'Belum ada data'
                                }}
                            </p>
                        </div>
                    </CardContent>
                </Card>

                <Card class="border shadow-sm">
                    <CardContent class="flex items-center gap-4 p-5">
                        <div
                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-purple-50 text-purple-600 dark:bg-purple-950/50 dark:text-purple-400"
                        >
                            <BookOpen class="h-6 w-6" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-medium text-muted-foreground">
                                Status Publikasi
                            </p>
                            <h3 class="text-xl font-bold tracking-tight">
                                {{ props.analytics.total_published }}
                                <span
                                    class="text-sm font-normal text-muted-foreground"
                                >
                                    / {{ props.analytics.total_posts }}
                                </span>
                            </h3>
                            <p class="text-xs text-muted-foreground truncate">
                                Terbit dari total post
                            </p>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <div
                class="overflow-hidden rounded-xl border bg-card shadow-sm"
                data-tour="blog-table"
            >
                <DataTable
                    :data="props.posts.data"
                    :columns="columns"
                    :total="props.posts.total"
                    :per-page="props.posts.per_page"
                    :current-page="props.posts.current_page"
                    :actions="actionList.length > 0"
                    :action-list="actionList"
                    @page-change="handlePageChange"
                    @per-page-change="handlePerPageChange"
                >
                    <template #toolbar>
                        <div class="relative max-w-xs flex-1">
                            <Search
                                class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground"
                            />
                            <Input
                                v-model="localSearch"
                                @update:model-value="handleSearchChange"
                                placeholder="Cari post..."
                                class="h-9 pl-9"
                            />
                        </div>
                        <Select
                            :model-value="statusFilter"
                            @update:model-value="onStatusSelect"
                        >
                            <SelectTrigger class="h-9 w-48">
                                <SelectValue placeholder="Semua Status" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="opt in STATUS_OPTIONS"
                                    :key="opt.value"
                                    :value="opt.value"
                                >
                                    {{ opt.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <Button
                            v-if="statusFilter !== '__all__'"
                            variant="ghost"
                            size="sm"
                            class="h-9 px-2"
                            @click="clearStatus"
                        >
                            <X class="h-4 w-4" />
                        </Button>
                    </template>
                </DataTable>
            </div>
        </div>

        <ConfirmDialog
            v-model:open="isDeleteOpen"
            title="Hapus Post?"
            :description="`Post '${deleteForm.title}' akan dihapus. Lanjutkan?`"
            confirm-text="Ya, Hapus"
            variant="destructive"
            :is-loading="isDeleteLoading"
            @confirm="onDelete"
        />
    </AppLayout>
</template>
