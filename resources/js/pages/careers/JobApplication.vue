<script setup lang="ts">
import ConfirmDialog from '@/components/AlertDialog.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import DataTable, {
    type ActionItem,
} from '@/components/ui/data-table/DataTable.vue';
import { DatePicker } from '@/components/ui/date-picker';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { useDataTable } from '@/composables/useDataTable';
import AppLayout from '@/layouts/AppLayout.vue';
import { type PaginatedResponse } from '@/types';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { type ColumnDef } from '@tanstack/vue-table';
import {
    CheckSquare,
    Eye,
    Search as SearchIcon,
    Trash2,
    X,
} from 'lucide-vue-next';
import { computed, h, ref } from 'vue';

interface JobPosting {
    id: string;
    title: string;
}

interface JobApplication {
    id: string;
    name: string;
    email: string;
    phone: string;
    status: 'pending' | 'reviewing' | 'accepted' | 'rejected';
    posting: JobPosting | null;
    created_at: string;
}

const page = usePage();
const authPermissions = (page.props.auth as any).permissions as Record<
    string,
    boolean
>;
const canEdit = computed(() => !!authPermissions['job-application-edit']);
const canDelete = computed(() => !!authPermissions['job-application-delete']);

const props = defineProps<{
    applications: PaginatedResponse<JobApplication>;
    postings: JobPosting[];
    filters: Record<string, string>;
}>();

const { handlePageChange, handlePerPageChange, handleSearchChange } =
    useDataTable({
        routeName: 'careers.job-applications.index',
        componentKey: 'applications',
    });

const searchInput = ref(props.filters.search || '');
const onSearchInput = (e: Event) => {
    const val = (e.target as HTMLInputElement).value;
    searchInput.value = val;
    handleSearchChange(val);
};

// ── Filters ───────────────────────────────────────────────────────────────────

const STATUS_OPTIONS = [
    { value: '__all__', label: 'Semua Status' },
    { value: 'pending', label: 'Pending' },
    { value: 'reviewing', label: 'Direview' },
    { value: 'accepted', label: 'Diterima' },
    { value: 'rejected', label: 'Ditolak' },
];

const BULK_STATUS_OPTIONS = STATUS_OPTIONS.filter((s) => s.value !== '__all__');

const postingFilter = ref(props.filters.posting_id || '__all__');
const statusFilter = ref(props.filters.status || '__all__');

const applyFilters = (extra: Record<string, string | undefined> = {}) => {
    const current = Object.fromEntries(
        new URLSearchParams(window.location.search),
    );
    router.get(
        route('careers.job-applications.index'),
        {
            ...current,
            posting_id:
                postingFilter.value !== '__all__'
                    ? postingFilter.value
                    : undefined,
            status:
                statusFilter.value !== '__all__'
                    ? statusFilter.value
                    : undefined,
            page: 1,
            ...extra,
        },
        { preserveState: true, preserveScroll: true, only: ['applications'] },
    );
};

const onPostingSelect = (val: string) => {
    postingFilter.value = val;
    applyFilters();
};
const onStatusSelect = (val: string) => {
    statusFilter.value = val;
    applyFilters();
};
const clearFilters = () => {
    postingFilter.value = '__all__';
    statusFilter.value = '__all__';
    applyFilters();
};

// ── Row Selection ─────────────────────────────────────────────────────────────

const selectedIds = ref<Set<string>>(new Set());

const currentPageIds = computed(() => props.applications.data.map((a) => a.id));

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

// ── Bulk Status ───────────────────────────────────────────────────────────────

const bulkForm = useForm({
    ids: [] as string[],
    status: '',
    interview_at: '',
    interview_location: '',
    interview_notes: '',
});

const applyBulkStatus = () => {
    if (!bulkForm.status || selectedIds.value.size === 0) return;

    bulkForm.ids = Array.from(selectedIds.value);
    bulkForm.post(route('careers.job-applications.bulk-status'), {
        preserveScroll: true,
        onSuccess: () => {
            clearSelection();
            bulkForm.reset();
        },
    });
};

// ── Delete ────────────────────────────────────────────────────────────────────

const deleteForm = useForm({ id: '', name: '' });
const isDeleteOpen = ref(false);
const isDeleteLoading = ref(false);

const openDelete = (a: JobApplication) => {
    deleteForm.id = a.id;
    deleteForm.name = a.name;
    isDeleteOpen.value = true;
};

const onDelete = () => {
    isDeleteLoading.value = true;
    deleteForm.delete(
        route('careers.job-applications.destroy', deleteForm.id),
        {
            preserveScroll: true,
            onSuccess: () => {
                isDeleteOpen.value = false;
            },
            onFinish: () => {
                isDeleteLoading.value = false;
            },
        },
    );
};

// ── Table columns ─────────────────────────────────────────────────────────────

const statusConfig: Record<string, { label: string; class: string }> = {
    pending: {
        label: 'Pending',
        class: 'bg-yellow-100 text-yellow-700 border-yellow-200',
    },
    reviewing: {
        label: 'Direview',
        class: 'bg-blue-100 text-blue-700 border-blue-200',
    },
    accepted: {
        label: 'Diterima',
        class: 'bg-green-100 text-green-700 border-green-200',
    },
    rejected: {
        label: 'Ditolak',
        class: 'bg-red-100 text-red-600 border-red-200',
    },
};

const formatDate = (dateStr: string) =>
    new Date(dateStr).toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    });

const columns = computed<ColumnDef<JobApplication>[]>(() => [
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
        accessorKey: 'name',
        header: 'Pelamar',
        cell: ({ row }) =>
            h('div', {}, [
                h('div', { class: 'font-medium' }, row.getValue('name')),
                h(
                    'div',
                    { class: 'text-xs text-muted-foreground' },
                    row.original.email,
                ),
            ]),
    },
    {
        accessorKey: 'posting',
        header: 'Posisi',
        cell: ({ row }) =>
            h('span', { class: 'text-sm' }, row.original.posting?.title ?? '—'),
    },
    {
        accessorKey: 'phone',
        header: 'Telepon',
        cell: ({ row }) =>
            h(
                'span',
                { class: 'text-sm text-muted-foreground' },
                row.getValue('phone'),
            ),
    },
    {
        accessorKey: 'status',
        header: 'Status',
        cell: ({ row }) => {
            const s = row.getValue('status') as string;
            const cfg = statusConfig[s] ?? { label: s, class: '' };
            return h(
                Badge,
                { variant: 'outline', class: cfg.class },
                () => cfg.label,
            );
        },
    },
    {
        accessorKey: 'created_at',
        header: 'Tanggal Melamar',
        cell: ({ row }) =>
            h(
                'span',
                { class: 'text-sm text-muted-foreground whitespace-nowrap' },
                formatDate(row.getValue('created_at')),
            ),
    },
]);

const actionList = computed<ActionItem<JobApplication>[]>(() => [
    {
        label: 'Lihat Detail',
        icon: Eye,
        onClick: (a: JobApplication) =>
            router.visit(route('careers.job-applications.show', a.id)),
    },
    ...(canDelete.value
        ? [
              {
                  label: 'Hapus',
                  icon: Trash2,
                  class: 'text-destructive focus:text-destructive',
                  onClick: (a: JobApplication) => openDelete(a),
              },
          ]
        : []),
]);

const breadcrumbs = [
    { title: 'Karir', href: route('careers.job-postings.index') },
    { title: 'Lamaran Masuk', href: route('careers.job-applications.index') },
];
</script>

<template>
    <Head title="Lamaran Masuk" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">
                        Lamaran Masuk
                    </h1>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Kelola dan tinjau lamaran yang masuk.
                    </p>
                </div>
            </div>

            <!-- Bulk action bar — muncul saat ada yang dipilih -->
            <div
                v-show="selectedIds.size > 0"
                class="flex items-center gap-3 rounded-xl border border-primary/30 bg-primary/5 px-4 py-2.5"
                data-tour="application-bulk"
            >
                <CheckSquare class="h-4 w-4 shrink-0 text-primary" />
                <span class="text-sm font-medium text-primary">
                    {{ selectedIds.size }} lamaran dipilih
                </span>

                <template v-if="canEdit">
                    <div class="ml-auto flex flex-col gap-3">
                        <div class="flex items-center justify-end gap-2">
                            <Select v-model="bulkForm.status">
                                <SelectTrigger class="h-8 w-40 text-sm">
                                    <SelectValue
                                        placeholder="Ganti status..."
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="s in BULK_STATUS_OPTIONS"
                                        :key="s.value"
                                        :value="s.value"
                                    >
                                        {{ s.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>

                            <Button
                                size="sm"
                                class="h-8"
                                :disabled="
                                    !bulkForm.status || bulkForm.processing
                                "
                                @click="applyBulkStatus"
                            >
                                {{
                                    bulkForm.processing
                                        ? 'Memproses...'
                                        : 'Terapkan'
                                }}
                            </Button>
                        </div>

                        <!-- Interview fields when accepted -->
                        <div
                            v-if="bulkForm.status === 'accepted'"
                            class="flex w-full max-w-2xl flex-col gap-3 rounded-lg border border-primary/20 bg-background/50 p-3"
                        >
                            <p
                                class="text-[11px] font-bold tracking-wider text-primary uppercase"
                            >
                                Informasi Wawancara Massal
                            </p>
                            <div class="grid grid-cols-2 gap-3">
                                <div class="flex flex-col gap-1.5">
                                    <label
                                        class="text-[11px] font-semibold text-muted-foreground uppercase"
                                        >Tgl & Waktu Wawancara
                                        <span class="text-destructive"
                                            >*</span
                                        ></label
                                    >
                                    <DatePicker
                                        v-model="bulkForm.interview_at"
                                        :include-time="true"
                                        placeholder="Pilih jadwal..."
                                        class="h-9"
                                    />
                                </div>
                                <div class="flex flex-col gap-1.5">
                                    <label
                                        class="text-[11px] font-semibold text-muted-foreground uppercase"
                                        >Tempat / Link
                                        <span class="text-destructive"
                                            >*</span
                                        ></label
                                    >
                                    <Input
                                        v-model="bulkForm.interview_location"
                                        class="h-9 text-sm"
                                        placeholder="Lokasi atau Link Zoom"
                                    />
                                </div>
                            </div>
                            <div class="flex flex-col gap-1.5">
                                <label
                                    class="text-[11px] font-semibold text-muted-foreground uppercase"
                                    >Catatan Tambahan</label
                                >
                                <Textarea
                                    v-model="bulkForm.interview_notes"
                                    rows="2"
                                    class="min-h-[60px] text-sm"
                                    placeholder="Instruksi untuk pelamar..."
                                />
                            </div>
                        </div>
                        <div
                            v-if="
                                bulkForm.status === 'accepted' &&
                                (bulkForm.errors.interview_at ||
                                    bulkForm.errors.interview_location)
                            "
                            class="text-right"
                        >
                            <p class="text-[10px] font-medium text-destructive">
                                {{
                                    bulkForm.errors.interview_at ||
                                    bulkForm.errors.interview_location
                                }}
                            </p>
                        </div>
                    </div>
                </template>

                <Button
                    variant="ghost"
                    size="sm"
                    :class="canEdit ? 'h-8 px-2' : 'ml-auto h-8 px-2'"
                    @click="clearSelection"
                >
                    <X class="h-4 w-4" />
                </Button>
            </div>

            <div
                data-tour="application-table"
                class="overflow-hidden rounded-xl border bg-card shadow-sm"
            >
                <DataTable
                    :data="props.applications.data"
                    :columns="columns"
                    :total="props.applications.total"
                    :per-page="props.applications.per_page"
                    :current-page="props.applications.current_page"
                    :actions="actionList.length > 0"
                    :action-list="actionList"
                    search-placeholder="Cari nama/email..."
                    @page-change="handlePageChange"
                    @per-page-change="handlePerPageChange"
                    @search-change="handleSearchChange"
                >
                    <template #toolbar>
                        <div
                            class="relative max-w-xs flex-1"
                            data-tour="application-filter"
                        >
                            <SearchIcon
                                class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground"
                            />
                            <Input
                                :model-value="searchInput"
                                placeholder="Cari nama/email..."
                                class="h-9 pl-9"
                                @input="onSearchInput"
                            />
                        </div>

                        <Select
                            :model-value="postingFilter"
                            @update:model-value="onPostingSelect"
                        >
                            <SelectTrigger class="h-9 w-52">
                                <SelectValue placeholder="Semua Posisi" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="__all__"
                                    >Semua Posisi</SelectItem
                                >
                                <SelectItem
                                    v-for="p in props.postings"
                                    :key="p.id"
                                    :value="p.id"
                                >
                                    {{ p.title }}
                                </SelectItem>
                            </SelectContent>
                        </Select>

                        <Select
                            :model-value="statusFilter"
                            @update:model-value="onStatusSelect"
                        >
                            <SelectTrigger class="h-9 w-40">
                                <SelectValue placeholder="Semua Status" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="s in STATUS_OPTIONS"
                                    :key="s.value"
                                    :value="s.value"
                                >
                                    {{ s.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>

                        <Button
                            v-if="
                                postingFilter !== '__all__' ||
                                statusFilter !== '__all__'
                            "
                            variant="ghost"
                            size="sm"
                            class="h-9 px-2"
                            @click="clearFilters"
                        >
                            <X class="mr-1 h-4 w-4" /> Reset
                        </Button>
                    </template>
                </DataTable>
            </div>
        </div>

        <ConfirmDialog
            v-model:open="isDeleteOpen"
            title="Hapus Lamaran?"
            :description="`Lamaran dari '${deleteForm.name}' akan dihapus beserta CV-nya. Lanjutkan?`"
            confirm-text="Ya, Hapus"
            variant="destructive"
            :is-loading="isDeleteLoading"
            @confirm="onDelete"
        />
    </AppLayout>
</template>
