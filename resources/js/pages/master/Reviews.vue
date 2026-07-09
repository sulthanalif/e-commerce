<script setup lang="ts">
import ConfirmDialog from '@/components/AlertDialog.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import DataTable, {
    type ActionItem,
} from '@/components/ui/data-table/DataTable.vue';
import { useDataTable } from '@/composables/useDataTable';
import AppLayout from '@/layouts/AppLayout.vue';
import { PaginatedResponse } from '@/types';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { type ColumnDef } from '@tanstack/vue-table';
import {
    Ban,
    CheckCheck,
    CheckCircle,
    CheckSquare,
    ChevronLeft,
    ChevronRight,
    PlayCircle,
    Star,
    Trash2,
    X,
    XCircle,
    Zap,
} from 'lucide-vue-next';
import { computed, h, ref } from 'vue';

interface ReviewMedia {
    path: string;
    type: 'image' | 'video';
    name: string;
}

interface Review {
    id: string;
    name: string;
    email: string | null;
    rating: number;
    body: string;
    media: ReviewMedia[] | null;
    is_approved: boolean;
    created_at: string;
    product: { id: string; name: string } | null;
    user: { id: string; name: string } | null;
}

// ── Lightbox ──────────────────────────────────────────────────────────────────
const lightbox = ref<{ items: ReviewMedia[]; index: number } | null>(null);

const openLightbox = (items: ReviewMedia[], index: number) => {
    lightbox.value = { items, index };
};

const closeLightbox = () => {
    lightbox.value = null;
};

const lightboxPrev = () => {
    if (!lightbox.value) return;
    lightbox.value.index =
        (lightbox.value.index - 1 + lightbox.value.items.length) %
        lightbox.value.items.length;
};

const lightboxNext = () => {
    if (!lightbox.value) return;
    lightbox.value.index =
        (lightbox.value.index + 1) % lightbox.value.items.length;
};

const currentMedia = computed(() =>
    lightbox.value ? lightbox.value.items[lightbox.value.index] : null,
);

const page = usePage();
const authPermissions = (page.props.auth as any).permissions as Record<
    string,
    boolean
>;
const canApprove = computed(() => !!authPermissions['review-approve']);
const canDelete = computed(() => !!authPermissions['review-delete']);

const props = defineProps<{
    reviews: PaginatedResponse<Review>;
    filters: Record<string, string>;
    autoApprove: boolean;
}>();

// ── Auto Approve Toggle ───────────────────────────────────────────────────────
const toggleAutoApprove = () => {
    router.patch(
        route('master.reviews.toggle-auto-approve'),
        {},
        { preserveScroll: true },
    );
};

// ── Filter ────────────────────────────────────────────────────────────────────
const { handlePageChange, handlePerPageChange, handleSearchChange } =
    useDataTable({
        routeName: 'master.reviews.index',
        componentKey: 'reviews',
    });

const filterRating = ref(props.filters.rating ?? '');
const filterStatus = ref(props.filters.status ?? '');

const applyFilters = () => {
    router.get(
        route('master.reviews.index'),
        { rating: filterRating.value, status: filterStatus.value },
        { preserveState: true, replace: true, only: ['reviews', 'filters'] },
    );
};

// ── Row Selection ─────────────────────────────────────────────────────────────
const selectedIds = ref<Set<string>>(new Set());
const currentPageIds = computed(() => props.reviews.data.map((r) => r.id));

const isAllSelected = computed(
    () =>
        currentPageIds.value.length > 0 &&
        currentPageIds.value.every((id) => selectedIds.value.has(id)),
);

const toggleAll = () => {
    if (isAllSelected.value) {
        selectedIds.value = new Set();
    } else {
        selectedIds.value = new Set(currentPageIds.value);
    }
};

const toggleRow = (id: string) => {
    const s = new Set(selectedIds.value);
    s.has(id) ? s.delete(id) : s.add(id);
    selectedIds.value = s;
};

const clearSelection = () => {
    selectedIds.value = new Set();
};

// ── Bulk Actions ──────────────────────────────────────────────────────────────
const bulkForm = useForm({ ids: [] as string[], is_approved: true });

const applyBulkApprove = (approved: boolean) => {
    bulkForm.ids = Array.from(selectedIds.value);
    bulkForm.is_approved = approved;
    bulkForm.post(route('master.reviews.bulk-approve'), {
        preserveScroll: true,
        onSuccess: () => {
            clearSelection();
            bulkForm.reset();
        },
    });
};

const isBulkDeleteOpen = ref(false);
const isBulkDeleteLoading = ref(false);

const onBulkDelete = () => {
    isBulkDeleteLoading.value = true;
    router.delete(route('master.reviews.bulk-destroy'), {
        data: { ids: Array.from(selectedIds.value) },
        preserveScroll: true,
        onSuccess: () => {
            isBulkDeleteOpen.value = false;
            clearSelection();
        },
        onFinish: () => {
            isBulkDeleteLoading.value = false;
        },
    });
};

// ── Single Delete ─────────────────────────────────────────────────────────────
const deleteForm = useForm({ id: '', name: '' });
const isDeleteOpen = ref(false);
const isDeleteLoading = ref(false);

const openDeleteAlert = (review: Review) => {
    deleteForm.id = review.id;
    deleteForm.name = review.name;
    isDeleteOpen.value = true;
};

const onDelete = () => {
    isDeleteLoading.value = true;
    deleteForm.delete(route('master.reviews.destroy', deleteForm.id), {
        preserveScroll: true,
        onSuccess: () => {
            isDeleteOpen.value = false;
        },
        onFinish: () => {
            isDeleteLoading.value = false;
        },
    });
};

const toggleApprove = (review: Review) => {
    router.patch(
        route('master.reviews.approve', review.id),
        {},
        { preserveScroll: true },
    );
};

// ── Columns ───────────────────────────────────────────────────────────────────
const renderStars = (rating: number) =>
    h(
        'div',
        { class: 'flex gap-0.5' },
        Array.from({ length: 5 }, (_, i) =>
            h(Star, {
                class: `h-3.5 w-3.5 ${i < rating ? 'fill-amber-400 text-amber-400' : 'text-slate-200 fill-slate-200'}`,
            }),
        ),
    );

const columns = computed<ColumnDef<Review>[]>(() => [
    {
        id: 'select',
        enableHiding: false,
        header: () =>
            h('input', {
                type: 'checkbox',
                checked: isAllSelected.value,
                onChange: toggleAll,
                class: 'cursor-pointer w-4 h-4 accent-primary',
            }),
        cell: ({ row }) =>
            h('input', {
                type: 'checkbox',
                checked: selectedIds.value.has(row.original.id),
                onChange: () => toggleRow(row.original.id),
                onClick: (e: Event) => e.stopPropagation(),
                class: 'cursor-pointer w-4 h-4 accent-primary',
            }),
    },
    {
        accessorKey: 'product',
        header: 'Produk',
        cell: ({ row }) => {
            const p = row.original.product;
            return h('div', { class: 'max-w-[180px]' }, [
                h(
                    'p',
                    {
                        class: 'font-semibold text-xs leading-tight line-clamp-2',
                    },
                    p?.name ?? '—',
                ),
            ]);
        },
    },
    {
        accessorKey: 'name',
        header: 'Reviewer',
        cell: ({ row }) =>
            h('div', [
                h('p', { class: 'font-medium text-sm' }, row.original.name),
                row.original.email
                    ? h(
                          'p',
                          { class: 'text-xs text-muted-foreground' },
                          row.original.email,
                      )
                    : null,
            ]),
    },
    {
        accessorKey: 'rating',
        header: 'Rating',
        cell: ({ row }) => renderStars(row.original.rating),
    },
    {
        accessorKey: 'body',
        header: 'Ulasan',
        size: 280,
        cell: ({ row }) =>
            h(
                'p',
                {
                    class: 'text-xs text-muted-foreground line-clamp-3 break-words whitespace-normal w-[260px]',
                },
                row.original.body,
            ),
    },
    {
        accessorKey: 'media',
        header: 'Media',
        cell: ({ row }) => {
            const media = row.original.media;
            if (!media || media.length === 0) {
                return h(
                    'span',
                    { class: 'text-xs text-muted-foreground' },
                    '—',
                );
            }
            const first = media[0];
            const extra = media.length - 1;
            return h(
                'button',
                {
                    type: 'button',
                    class: 'relative w-10 h-10 rounded-lg overflow-hidden border border-slate-200 hover:border-primary hover:ring-1 hover:ring-primary transition-all shrink-0',
                    onClick: () => openLightbox(media, 0),
                },
                [
                    first.type === 'image'
                        ? h('img', {
                              src: `/storage/${first.path}`,
                              class: 'w-full h-full object-cover',
                          })
                        : h(
                              'div',
                              {
                                  class: 'w-full h-full bg-slate-100 flex items-center justify-center',
                              },
                              [
                                  h(PlayCircle, {
                                      class: 'h-5 w-5 text-slate-400',
                                  }),
                              ],
                          ),
                    extra > 0
                        ? h(
                              'div',
                              {
                                  class: 'absolute inset-0 bg-black/50 flex items-center justify-center',
                              },
                              [
                                  h(
                                      'span',
                                      {
                                          class: 'text-white text-xs font-bold leading-none',
                                      },
                                      `+${extra}`,
                                  ),
                              ],
                          )
                        : null,
                ],
            );
        },
    },
    {
        accessorKey: 'is_approved',
        header: 'Status',
        cell: ({ row }) => {
            const approved = row.original.is_approved;
            return h(
                Badge,
                {
                    class: approved
                        ? 'bg-emerald-100 text-emerald-700 border-emerald-200'
                        : 'bg-amber-100 text-amber-700 border-amber-200',
                    variant: 'outline',
                },
                () => (approved ? 'Disetujui' : 'Menunggu'),
            );
        },
    },
    {
        accessorKey: 'created_at',
        header: 'Tanggal',
        cell: ({ row }) =>
            h(
                'p',
                { class: 'text-xs text-muted-foreground whitespace-nowrap' },
                new Date(row.original.created_at).toLocaleDateString('id-ID', {
                    day: '2-digit',
                    month: 'short',
                    year: 'numeric',
                }),
            ),
    },
]);

const actionList = computed<ActionItem<Review>[]>(() => [
    ...(canApprove.value
        ? [
              {
                  label: 'Setujui / Tolak',
                  icon: CheckCircle,
                  onClick: (review: Review) => toggleApprove(review),
              },
          ]
        : []),
    ...(canDelete.value
        ? [
              {
                  label: 'Hapus Ulasan',
                  icon: Trash2,
                  class: 'text-destructive focus:text-destructive',
                  onClick: (review: Review) => openDeleteAlert(review),
              },
          ]
        : []),
]);

const breadcrumbs = [
    { title: 'Katalog', href: '#' },
    { title: 'Ulasan Produk', href: route('master.reviews.index') },
];
</script>

<template>
    <Head title="Ulasan Produk" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-6">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">
                        Ulasan Produk
                    </h1>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Moderasi ulasan pelanggan — setujui atau hapus ulasan
                        yang tidak sesuai.
                    </p>
                </div>

                <div
                    v-if="canApprove"
                    data-tour="reviews-auto-approve"
                    class="flex shrink-0 items-center gap-3 rounded-xl border bg-card px-4 py-3 shadow-sm"
                >
                    <div class="flex items-center gap-2">
                        <Zap
                            class="h-4 w-4"
                            :class="
                                autoApprove
                                    ? 'text-emerald-500'
                                    : 'text-muted-foreground'
                            "
                        />
                        <div>
                            <p class="text-sm leading-none font-semibold">
                                Persetujuan Otomatis
                            </p>
                            <p class="mt-0.5 text-xs text-muted-foreground">
                                {{
                                    autoApprove
                                        ? 'Ulasan langsung tampil publik'
                                        : 'Ulasan perlu disetujui manual'
                                }}
                            </p>
                        </div>
                    </div>
                    <button
                        type="button"
                        class="relative inline-flex h-5 w-9 items-center rounded-full transition-colors focus:outline-none"
                        :class="autoApprove ? 'bg-emerald-500' : 'bg-slate-300'"
                        @click="toggleAutoApprove"
                    >
                        <span
                            class="inline-block h-4 w-4 rounded-full bg-white shadow-sm transition-transform"
                            :class="
                                autoApprove
                                    ? 'translate-x-4'
                                    : 'translate-x-0.5'
                            "
                        />
                    </button>
                </div>
            </div>

            <!-- Filter bar -->
            <div
                class="flex flex-wrap items-center gap-3"
                data-tour="reviews-filter"
            >
                <select
                    v-model="filterRating"
                    class="h-9 rounded-md border bg-background px-3 text-sm shadow-sm focus:ring-1 focus:ring-ring focus:outline-none"
                    @change="applyFilters"
                >
                    <option value="">Semua Rating</option>
                    <option value="5">⭐⭐⭐⭐⭐ (5)</option>
                    <option value="4">⭐⭐⭐⭐ (4)</option>
                    <option value="3">⭐⭐⭐ (3)</option>
                    <option value="2">⭐⭐ (2)</option>
                    <option value="1">⭐ (1)</option>
                </select>

                <select
                    v-model="filterStatus"
                    class="h-9 rounded-md border bg-background px-3 text-sm shadow-sm focus:ring-1 focus:ring-ring focus:outline-none"
                    @change="applyFilters"
                >
                    <option value="">Semua Status</option>
                    <option value="1">Disetujui</option>
                    <option value="0">Menunggu</option>
                </select>

                <Button
                    v-if="filterRating || filterStatus"
                    variant="ghost"
                    size="sm"
                    class="gap-1 text-muted-foreground"
                    @click="
                        filterRating = '';
                        filterStatus = '';
                        applyFilters();
                    "
                >
                    <XCircle class="h-3.5 w-3.5" /> Reset
                </Button>
            </div>

            <!-- Bulk Action Bar -->
            <div
                v-show="selectedIds.size > 0"
                data-tour="reviews-bulk"
                class="flex flex-col gap-3 rounded-xl border border-primary/30 bg-primary/5 px-4 py-3 sm:flex-row sm:items-center"
            >
                <div class="flex items-center gap-3">
                    <CheckSquare class="h-5 w-5 shrink-0 text-primary" />
                    <span class="text-sm font-semibold text-primary">
                        {{ selectedIds.size }} ulasan dipilih
                    </span>
                </div>

                <div class="ml-auto flex flex-1 flex-wrap items-center gap-2">
                    <Button
                        v-if="canApprove"
                        size="sm"
                        class="h-8 gap-1.5 bg-emerald-600 hover:bg-emerald-700"
                        :disabled="bulkForm.processing"
                        @click="applyBulkApprove(true)"
                    >
                        <CheckCheck class="h-3.5 w-3.5" /> Setujui Semua
                    </Button>

                    <Button
                        v-if="canApprove"
                        size="sm"
                        variant="outline"
                        class="h-8 gap-1.5 border-amber-300 text-amber-700 hover:bg-amber-50"
                        :disabled="bulkForm.processing"
                        @click="applyBulkApprove(false)"
                    >
                        <Ban class="h-3.5 w-3.5" /> Tolak Semua
                    </Button>

                    <Button
                        v-if="canDelete"
                        size="sm"
                        variant="outline"
                        class="h-8 gap-1.5 border-red-200 text-red-600 hover:bg-red-50"
                        :disabled="bulkForm.processing"
                        @click="isBulkDeleteOpen = true"
                    >
                        <Trash2 class="h-3.5 w-3.5" /> Hapus Semua
                    </Button>
                </div>

                <Button
                    variant="ghost"
                    size="sm"
                    class="h-8 w-8 p-0"
                    @click="clearSelection"
                >
                    <X class="h-4 w-4" />
                </Button>
            </div>

            <div
                class="overflow-hidden rounded-xl border bg-card shadow-sm"
                data-tour="reviews-table"
            >
                <DataTable
                    :data="props.reviews.data"
                    :columns="columns"
                    :total="props.reviews.total"
                    :per-page="props.reviews.per_page"
                    :current-page="props.reviews.current_page"
                    :actions="actionList.length > 0"
                    :action-list="actionList"
                    search-placeholder="Cari nama, produk, atau isi ulasan..."
                    @page-change="handlePageChange"
                    @per-page-change="handlePerPageChange"
                    @search-change="handleSearchChange"
                />
            </div>
        </div>

        <!-- Bulk Delete Confirm -->
        <ConfirmDialog
            v-model:open="isBulkDeleteOpen"
            title="Hapus Ulasan Terpilih?"
            :description="`${selectedIds.size} ulasan akan dihapus permanen. Tindakan ini tidak dapat dibatalkan.`"
            confirm-text="Ya, Hapus Semua"
            variant="destructive"
            :is-loading="isBulkDeleteLoading"
            @confirm="onBulkDelete"
        />

        <!-- Single Delete Confirm -->
        <ConfirmDialog
            v-model:open="isDeleteOpen"
            title="Hapus Ulasan?"
            :description="`Ulasan dari '${deleteForm.name}' akan dihapus permanen. Lanjutkan?`"
            confirm-text="Ya, Hapus"
            variant="destructive"
            :is-loading="isDeleteLoading"
            @confirm="onDelete"
        />

        <!-- Lightbox -->
        <Teleport to="body">
            <div
                v-if="lightbox"
                class="fixed inset-0 z-50 flex items-center justify-center"
                @click.self="closeLightbox"
            >
                <!-- Backdrop -->
                <div
                    class="absolute inset-0 bg-black/80 backdrop-blur-sm"
                    @click="closeLightbox"
                />

                <!-- Content -->
                <div
                    class="relative z-10 flex w-full max-w-4xl flex-col items-center gap-3 px-4"
                >
                    <!-- Media -->
                    <div
                        class="relative flex max-h-[80vh] items-center justify-center"
                    >
                        <img
                            v-if="currentMedia?.type === 'image'"
                            :src="`/storage/${currentMedia.path}`"
                            class="max-h-[78vh] max-w-full rounded-xl object-contain shadow-2xl"
                        />
                        <video
                            v-else-if="currentMedia?.type === 'video'"
                            :src="`/storage/${currentMedia.path}`"
                            controls
                            class="max-h-[78vh] max-w-full rounded-xl shadow-2xl"
                        />
                    </div>

                    <!-- Caption -->
                    <p class="text-xs text-white/70">
                        {{ currentMedia?.name }}
                    </p>

                    <!-- Counter -->
                    <p
                        v-if="lightbox.items.length > 1"
                        class="text-sm font-semibold text-white"
                    >
                        {{ lightbox.index + 1 }} / {{ lightbox.items.length }}
                    </p>
                </div>

                <!-- Prev / Next -->
                <button
                    v-if="lightbox.items.length > 1"
                    class="absolute top-1/2 left-4 z-20 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full bg-black/50 transition-colors hover:bg-black/70"
                    @click="lightboxPrev"
                >
                    <ChevronLeft class="h-5 w-5 text-white" />
                </button>
                <button
                    v-if="lightbox.items.length > 1"
                    class="absolute top-1/2 right-4 z-20 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full bg-black/50 transition-colors hover:bg-black/70"
                    @click="lightboxNext"
                >
                    <ChevronRight class="h-5 w-5 text-white" />
                </button>

                <!-- Close -->
                <button
                    class="absolute top-4 right-4 z-20 flex h-9 w-9 items-center justify-center rounded-full bg-black/50 transition-colors hover:bg-black/70"
                    @click="closeLightbox"
                >
                    <X class="h-5 w-5 text-white" />
                </button>
            </div>
        </Teleport>
    </AppLayout>
</template>
