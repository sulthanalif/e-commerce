<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import DataTable, { type ActionItem } from '@/components/ui/data-table/DataTable.vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { useDataTable } from '@/composables/useDataTable';
import AppLayout from '@/layouts/AppLayout.vue';
import { PaginatedResponse } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { type ColumnDef } from '@tanstack/vue-table';
import { Pencil } from 'lucide-vue-next';
import { h, ref } from 'vue';

type Status = 'pending' | 'processing' | 'completed' | 'rejected';

interface Redemption {
    id: string;
    reward_name: string;
    points: number;
    status: Status;
    admin_note: string | null;
    created_at: string;
    user: { name: string; email: string } | null;
}

const props = defineProps<{
    redemptions: PaginatedResponse<Redemption>;
    filters: { status?: string };
    pendingCount: number;
}>();

const { handlePageChange, handlePerPageChange, handleSearchChange, handleFilterChange } = useDataTable({
    routeName: 'point-rewards.redemptions',
    componentKey: 'redemptions',
});

const STATUS: Record<Status, { label: string; class: string }> = {
    pending: { label: 'Menunggu', class: 'border-amber-200 bg-amber-50 text-amber-800' },
    processing: { label: 'Diproses', class: 'border-blue-200 bg-blue-50 text-blue-800' },
    completed: { label: 'Selesai', class: 'border-emerald-200 bg-emerald-50 text-emerald-800' },
    rejected: { label: 'Ditolak', class: 'border-red-200 bg-red-50 text-red-800' },
};

const activeFilter = ref(props.filters.status ?? '');
const setFilter = (s: string) => {
    activeFilter.value = s;
    handleFilterChange({ status: s || null });
};

// --- Ubah status ---
const editing = ref<Redemption | null>(null);
const form = useForm({ status: 'pending' as Status, admin_note: '' });

const openEdit = (r: Redemption) => {
    form.clearErrors();
    form.status = r.status;
    form.admin_note = r.admin_note ?? '';
    editing.value = r;
};

const submit = () => {
    if (!editing.value) return;
    form.patch(route('point-rewards.redemptions.update', editing.value.id), {
        preserveScroll: true,
        onSuccess: () => (editing.value = null),
    });
};

const columns: ColumnDef<Redemption>[] = [
    {
        accessorKey: 'user',
        header: 'Member',
        cell: ({ row }) =>
            h('div', [
                h('p', { class: 'font-medium' }, row.original.user?.name ?? 'Akun dihapus'),
                h('p', { class: 'text-xs text-muted-foreground' }, row.original.user?.email ?? ''),
            ]),
    },
    {
        accessorKey: 'reward_name',
        header: 'Hadiah',
        cell: ({ row }) =>
            h('div', [
                h('p', row.original.reward_name),
                h('p', { class: 'text-xs text-muted-foreground tabular-nums' }, `${row.original.points.toLocaleString('id-ID')} poin`),
            ]),
    },
    { accessorKey: 'created_at', header: 'Diajukan' },
    {
        accessorKey: 'status',
        header: 'Status',
        cell: ({ row }) =>
            h('div', { class: 'space-y-1' }, [
                h(Badge, { variant: 'outline', class: STATUS[row.original.status].class }, () => STATUS[row.original.status].label),
                row.original.admin_note ? h('p', { class: 'max-w-[16rem] text-xs text-muted-foreground' }, row.original.admin_note) : null,
            ]),
    },
];

const actionList: ActionItem<Redemption>[] = [
    { label: 'Ubah status', icon: Pencil, onClick: openEdit, hidden: (r) => r.status === 'rejected' },
];

const filterOptions: { value: string; label: string }[] = [
    { value: '', label: 'Semua' },
    ...Object.entries(STATUS).map(([value, s]) => ({ value, label: s.label })),
];

const rewardsUrl = route('point-rewards.index');
const breadcrumbs = [{ title: 'Penukaran Poin', href: route('point-rewards.redemptions') }];
</script>

<template>
    <Head title="Penukaran Poin" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-4 sm:p-6">
            <div>
                <h1 class="text-2xl font-bold">Penukaran Poin</h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    <template v-if="pendingCount">{{ pendingCount }} permintaan menunggu diproses.</template>
                    <template v-else>Tidak ada permintaan yang menunggu.</template>
                    Daftar hadiah diatur di
                    <Link :href="rewardsUrl" class="font-medium text-primary underline">Hadiah Poin</Link>.
                </p>
            </div>

            <div class="flex flex-wrap gap-2" role="group" aria-label="Filter status">
                <Button
                    v-for="opt in filterOptions"
                    :key="opt.value"
                    size="sm"
                    :variant="activeFilter === opt.value ? 'default' : 'outline'"
                    :aria-pressed="activeFilter === opt.value"
                    @click="setFilter(opt.value)"
                >
                    {{ opt.label }}
                </Button>
            </div>

            <div class="overflow-hidden rounded-xl border bg-card">
                <DataTable
                    :data="props.redemptions.data"
                    :columns="columns"
                    :total="props.redemptions.total"
                    :per-page="props.redemptions.per_page"
                    :current-page="props.redemptions.current_page"
                    actions
                    :action-list="actionList"
                    search-placeholder="Cari member atau hadiah..."
                    @page-change="handlePageChange"
                    @per-page-change="handlePerPageChange"
                    @search-change="handleSearchChange"
                />
            </div>
        </div>

        <Dialog :open="!!editing" @update:open="(v: boolean) => !v && (editing = null)">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Ubah status penukaran</DialogTitle>
                    <DialogDescription>
                        {{ editing?.user?.name }} menukar {{ editing?.points.toLocaleString('id-ID') }} poin untuk {{ editing?.reward_name }}.
                    </DialogDescription>
                </DialogHeader>

                <form id="redemptionForm" class="grid gap-4" @submit.prevent="submit">
                    <fieldset class="grid gap-2">
                        <legend class="mb-1 text-sm font-medium">Status</legend>
                        <label v-for="(s, key) in STATUS" :key="key" class="flex cursor-pointer items-center gap-2 text-sm">
                            <input v-model="form.status" type="radio" :value="key" class="h-4 w-4 accent-primary" />
                            {{ s.label }}
                        </label>
                        <InputError :message="form.errors.status" />
                    </fieldset>

                    <p v-if="form.status === 'rejected'" class="rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800">
                        Poin dikembalikan ke member dan stok hadiah bertambah lagi. Status ini tidak bisa diubah setelah disimpan.
                    </p>

                    <div class="grid gap-1.5">
                        <Label for="note">Catatan untuk member {{ form.status === 'rejected' ? '' : '(opsional)' }}</Label>
                        <Textarea
                            id="note"
                            v-model="form.admin_note"
                            rows="3"
                            :placeholder="form.status === 'rejected' ? 'Alasan penolakan' : 'Contoh: diambil di toko, atau nomor resi'"
                        />
                        <InputError :message="form.errors.admin_note" />
                    </div>
                </form>

                <DialogFooter>
                    <Button variant="ghost" type="button" @click="editing = null">Batal</Button>
                    <Button type="submit" form="redemptionForm" :disabled="form.processing">
                        {{ form.processing ? 'Menyimpan...' : 'Simpan status' }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>
