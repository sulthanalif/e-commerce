<script setup lang="ts">
import ConfirmDialog from '@/components/AlertDialog.vue';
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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { useDataTable } from '@/composables/useDataTable';
import AppLayout from '@/layouts/AppLayout.vue';
import { PaginatedResponse } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { type ColumnDef } from '@tanstack/vue-table';
import { Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { h, ref } from 'vue';

interface Reward {
    id: string;
    name: string;
    description: string | null;
    image: string | null;
    points_cost: number;
    stock: number | null;
    is_active: boolean;
    order: number;
}

const props = defineProps<{ rewards: PaginatedResponse<Reward> }>();

const { handlePageChange, handlePerPageChange, handleSearchChange } = useDataTable({
    routeName: 'point-rewards.index',
    componentKey: 'rewards',
});

const fmt = (n: number) => n.toLocaleString('id-ID');

// --- Form tambah / edit ---
const isOpen = ref(false);
const editingId = ref<string | null>(null);
const preview = ref<string | null>(null);
const form = useForm({
    name: '',
    description: '',
    image: null as File | null,
    points_cost: 100,
    stock: null as number | null,
    is_active: true,
    order: 0,
});

const openCreate = () => {
    form.reset();
    form.clearErrors();
    editingId.value = null;
    preview.value = null;
    isOpen.value = true;
};

const openEdit = (r: Reward) => {
    form.clearErrors();
    editingId.value = r.id;
    form.name = r.name;
    form.description = r.description ?? '';
    form.image = null;
    form.points_cost = r.points_cost;
    form.stock = r.stock;
    form.is_active = r.is_active;
    form.order = r.order;
    preview.value = r.image ? `/storage/${r.image}` : null;
    isOpen.value = true;
};

const onImage = (e: Event) => {
    const file = (e.target as HTMLInputElement).files?.[0] ?? null;
    form.image = file;
    if (file) preview.value = URL.createObjectURL(file);
};

const submit = () => {
    const opts = { preserveScroll: true, forceFormData: true, onSuccess: () => (isOpen.value = false) };
    // Stok kosong berarti tanpa batas; kirim string kosong supaya validator membacanya sebagai null.
    if (editingId.value) {
        form.transform((d) => ({ ...d, stock: d.stock ?? '', _method: 'put' })).post(
            route('point-rewards.update', editingId.value),
            opts,
        );
    } else {
        form.transform((d) => ({ ...d, stock: d.stock ?? '' })).post(route('point-rewards.store'), opts);
    }
};

// --- Hapus ---
const toDelete = ref<Reward | null>(null);
const deleting = ref(false);
const destroy = () => {
    if (!toDelete.value) return;
    deleting.value = true;
    useForm({}).delete(route('point-rewards.destroy', toDelete.value.id), {
        preserveScroll: true,
        onSuccess: () => (toDelete.value = null),
        onFinish: () => (deleting.value = false),
    });
};

const columns: ColumnDef<Reward>[] = [
    {
        accessorKey: 'name',
        header: 'Hadiah',
        cell: ({ row }) =>
            h('div', { class: 'flex items-center gap-3' }, [
                row.original.image
                    ? h('img', {
                          src: `/storage/${row.original.image}`,
                          alt: '',
                          class: 'h-10 w-10 rounded-md border object-cover',
                      })
                    : h('div', { class: 'h-10 w-10 rounded-md border border-dashed bg-muted/40' }),
                h('span', { class: 'font-medium' }, row.original.name),
            ]),
    },
    {
        accessorKey: 'points_cost',
        header: 'Harga',
        cell: ({ row }) => h('span', { class: 'tabular-nums' }, `${fmt(row.original.points_cost)} poin`),
    },
    {
        accessorKey: 'stock',
        header: 'Stok',
        cell: ({ row }) => {
            const s = row.original.stock;
            if (s === null) return h('span', { class: 'text-muted-foreground' }, 'Tanpa batas');
            return h('span', { class: s === 0 ? 'font-medium text-red-700' : 'tabular-nums' }, s === 0 ? 'Habis' : fmt(s));
        },
    },
    {
        accessorKey: 'is_active',
        header: 'Status',
        cell: ({ row }) =>
            h(
                Badge,
                {
                    variant: 'outline',
                    class: row.original.is_active
                        ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
                        : 'border-slate-200 bg-slate-50 text-slate-600',
                },
                () => (row.original.is_active ? 'Tampil' : 'Disembunyikan'),
            ),
    },
];

const actionList: ActionItem<Reward>[] = [
    { label: 'Edit', icon: Pencil, onClick: openEdit },
    { label: 'Hapus', icon: Trash2, class: 'text-destructive focus:text-destructive', onClick: (r) => (toDelete.value = r) },
];

const redemptionsUrl = route('point-rewards.redemptions');
const breadcrumbs = [{ title: 'Hadiah Poin', href: route('point-rewards.index') }];
</script>

<template>
    <Head title="Hadiah Poin" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-4 sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold">Hadiah Poin</h1>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Hadiah yang bisa ditukar member di halaman Tukar Poin. Permintaan yang masuk diproses di
                        <Link :href="redemptionsUrl" class="font-medium text-primary underline">Penukaran Poin</Link>.
                    </p>
                </div>
                <Button class="gap-2" @click="openCreate"><Plus class="h-4 w-4" /> Tambah hadiah</Button>
            </div>

            <div class="overflow-hidden rounded-xl border bg-card">
                <DataTable
                    :data="props.rewards.data"
                    :columns="columns"
                    :total="props.rewards.total"
                    :per-page="props.rewards.per_page"
                    :current-page="props.rewards.current_page"
                    actions
                    :action-list="actionList"
                    search-placeholder="Cari hadiah..."
                    @page-change="handlePageChange"
                    @per-page-change="handlePerPageChange"
                    @search-change="handleSearchChange"
                />
            </div>
        </div>

        <Dialog v-model:open="isOpen">
            <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>{{ editingId ? 'Edit hadiah' : 'Tambah hadiah' }}</DialogTitle>
                    <DialogDescription>Member melihat nama, gambar, deskripsi, dan harga poin di halaman Tukar Poin.</DialogDescription>
                </DialogHeader>

                <form id="rewardForm" class="grid gap-4" @submit.prevent="submit">
                    <div class="grid gap-1.5">
                        <Label for="r-name">Nama hadiah</Label>
                        <Input id="r-name" v-model="form.name" required placeholder="Contoh: Mousepad Jaya PC XL" />
                        <InputError :message="form.errors.name" />
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div class="grid gap-1.5">
                            <Label for="r-cost">Harga (poin)</Label>
                            <Input id="r-cost" v-model.number="form.points_cost" type="number" min="1" required />
                            <InputError :message="form.errors.points_cost" />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="r-stock">Stok</Label>
                            <Input
                                id="r-stock"
                                :model-value="form.stock ?? ''"
                                type="number"
                                min="0"
                                placeholder="Kosong = tanpa batas"
                                @update:model-value="(v) => (form.stock = v === '' || v === null ? null : Number(v))"
                            />
                            <InputError :message="form.errors.stock" />
                        </div>
                    </div>

                    <div class="grid gap-1.5">
                        <Label for="r-image">Gambar</Label>
                        <div class="flex items-center gap-3">
                            <img v-if="preview" :src="preview" alt="" class="h-16 w-16 rounded-md border object-cover" />
                            <Input id="r-image" type="file" accept="image/jpeg,image/png,image/webp" @change="onImage" />
                        </div>
                        <p class="text-xs text-muted-foreground">JPG, PNG, atau WEBP, maksimal 2 MB. Rasio persegi tampil paling rapi.</p>
                        <InputError :message="form.errors.image" />
                    </div>

                    <div class="grid gap-1.5">
                        <Label for="r-desc">Deskripsi (opsional)</Label>
                        <Textarea id="r-desc" v-model="form.description" rows="3" placeholder="Ukuran, warna, atau cara pengambilan hadiah." />
                        <InputError :message="form.errors.description" />
                    </div>

                    <div class="grid grid-cols-2 items-end gap-4">
                        <div class="grid gap-1.5">
                            <Label for="r-order">Urutan tampil</Label>
                            <Input id="r-order" v-model.number="form.order" type="number" min="0" />
                        </div>
                        <label class="flex h-9 cursor-pointer items-center gap-2 text-sm">
                            <input v-model="form.is_active" type="checkbox" class="h-4 w-4 accent-primary" />
                            Tampilkan ke member
                        </label>
                    </div>
                </form>

                <DialogFooter>
                    <Button variant="ghost" type="button" @click="isOpen = false">Batal</Button>
                    <Button type="submit" form="rewardForm" :disabled="form.processing">
                        {{ form.processing ? 'Menyimpan...' : 'Simpan hadiah' }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <ConfirmDialog
            :open="!!toDelete"
            title="Hapus hadiah?"
            :description="`'${toDelete?.name}' tidak akan tampil lagi. Riwayat penukaran yang sudah ada tetap tersimpan.`"
            confirm-text="Hapus"
            variant="destructive"
            :is-loading="deleting"
            @update:open="(v: boolean) => !v && (toDelete = null)"
            @confirm="destroy"
        />
    </AppLayout>
</template>
