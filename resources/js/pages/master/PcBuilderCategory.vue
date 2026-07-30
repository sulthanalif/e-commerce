<script setup lang="ts">
import ConfirmDialog from '@/components/AlertDialog.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import DataTable, {
    type ActionItem,
} from '@/components/ui/data-table/DataTable.vue';
import Input from '@/components/ui/input/Input.vue';
import Label from '@/components/ui/label/Label.vue';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetFooter,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { Textarea } from '@/components/ui/textarea';
import { useDataTable } from '@/composables/useDataTable';
import AppLayout from '@/layouts/AppLayout.vue';
import { PaginatedResponse } from '@/types';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { type ColumnDef } from '@tanstack/vue-table';
import { Loader2, Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { computed, h, ref } from 'vue';

interface BuilderCategory {
    id: string;
    name: string;
    description: string | null;
    is_active: boolean;
    packages_count: number;
    components_count: number;
    components?: {
        category_id: string;
        slot_key: string;
        is_multi: boolean;
        category: { id: string; name: string } | null;
    }[];
}

interface ProductCategory {
    id: string;
    name: string;
}

const props = defineProps<{
    categories: PaginatedResponse<BuilderCategory>;
    productCategories: ProductCategory[];
}>();

const page = usePage();
const perms = (page.props.auth as any).permissions as Record<string, boolean>;
const canCreate = computed(() => !!perms['pc-builder-category-create']);
const canEdit = computed(() => !!perms['pc-builder-category-edit']);
const canDelete = computed(() => !!perms['pc-builder-category-delete']);

const { handlePageChange, handlePerPageChange, handleSearchChange } =
    useDataTable({
        routeName: 'master.pc-builder-categories.index',
        componentKey: 'categories',
    });

// ── Form (create / edit pakai satu sheet) ─────────────────
const isSheetOpen = ref(false);
const editingId = ref<string | null>(null);

const form = useForm({
    name: '',
    description: '',
    is_active: true,
    // Urutan array ini = urutan tampil slot di form paket & halaman Rakit Sendiri.
    components: [] as { category_id: string; is_multi: boolean }[],
});

const categoryName = (id: string) =>
    props.productCategories.find((c) => c.id === id)?.name ?? id;

const isPicked = (id: string) =>
    form.components.some((c) => c.category_id === id);

const togglePick = (id: string) => {
    const i = form.components.findIndex((c) => c.category_id === id);
    i === -1
        ? form.components.push({ category_id: id, is_multi: false })
        : form.components.splice(i, 1);
};

const moveComponent = (index: number, delta: number) => {
    const target = index + delta;
    if (target < 0 || target >= form.components.length) return;
    const [row] = form.components.splice(index, 1);
    form.components.splice(target, 0, row);
};

/** Komponen yang belum dipilih — supaya daftar pilihannya tidak bercampur. */
const availableCategories = computed(() =>
    props.productCategories.filter((c) => !isPicked(c.id)),
);

const categorySearch = ref('');
const filteredAvailable = computed(() => {
    const q = categorySearch.value.trim().toLowerCase();
    return q
        ? availableCategories.value.filter((c) =>
              c.name.toLowerCase().includes(q),
          )
        : availableCategories.value;
});

const openCreate = () => {
    editingId.value = null;
    form.reset();
    form.clearErrors();
    categorySearch.value = '';
    isSheetOpen.value = true;
};

const openEdit = (cat: BuilderCategory) => {
    editingId.value = cat.id;
    form.clearErrors();
    form.name = cat.name;
    form.description = cat.description ?? '';
    form.is_active = Boolean(cat.is_active);
    form.components = (cat.components ?? []).map((c) => ({
        category_id: c.category_id,
        is_multi: Boolean(c.is_multi),
    }));
    categorySearch.value = '';
    isSheetOpen.value = true;
};

const onSubmit = () => {
    const done = {
        preserveScroll: true,
        onSuccess: () => (isSheetOpen.value = false),
    };

    if (editingId.value) {
        form.put(
            route('master.pc-builder-categories.update', editingId.value),
            done,
        );
    } else {
        form.post(route('master.pc-builder-categories.store'), done);
    }
};

// ── Hapus ─────────────────────────────────────────────────
const deleteForm = useForm({});
const deleteTarget = ref<BuilderCategory | null>(null);
const isDeleteOpen = ref(false);
const isDeleteLoading = ref(false);

const openDelete = (cat: BuilderCategory) => {
    deleteTarget.value = cat;
    isDeleteOpen.value = true;
};

const onDelete = () => {
    isDeleteLoading.value = true;
    deleteForm.delete(
        route('master.pc-builder-categories.destroy', deleteTarget.value!.id),
        {
            preserveScroll: true,
            onSuccess: () => (isDeleteOpen.value = false),
            onFinish: () => (isDeleteLoading.value = false),
        },
    );
};

const columns: ColumnDef<BuilderCategory>[] = [
    {
        accessorKey: 'name',
        header: 'Nama Kategori',
        cell: ({ row }) =>
            h('div', { class: 'font-semibold' }, row.getValue('name')),
    },
    {
        accessorKey: 'description',
        header: 'Deskripsi',
        cell: ({ row }) =>
            h(
                'div',
                { class: 'max-w-md truncate text-sm text-muted-foreground' },
                row.original.description || '—',
            ),
    },
    {
        accessorKey: 'components_count',
        header: 'Komponen',
        cell: ({ row }) => {
            const n = row.original.components_count;
            // 0 bukan berarti tak bisa dirakit — kategori tanpa komponen jatuh ke 8 slot bawaan.
            return n > 0
                ? h('div', { class: 'text-sm font-medium' }, `${n} komponen`)
                : h(
                      'div',
                      { class: 'text-sm text-muted-foreground' },
                      '8 bawaan',
                  );
        },
    },
    {
        accessorKey: 'packages_count',
        header: 'Dipakai Paket',
        cell: ({ row }) =>
            h(
                'div',
                { class: 'text-sm text-muted-foreground' },
                `${row.original.packages_count} paket`,
            ),
    },
    {
        accessorKey: 'is_active',
        header: 'Status',
        cell: ({ row }) => {
            const active = row.original.is_active;
            return h(
                Badge,
                {
                    class: active
                        ? 'bg-emerald-100 text-emerald-700 border-emerald-200'
                        : 'bg-slate-100 text-slate-500 border-slate-200',
                    variant: 'outline',
                },
                () => (active ? 'Aktif' : 'Non-aktif'),
            );
        },
    },
];

const actionList = computed<ActionItem<BuilderCategory>[]>(() => [
    ...(canEdit.value
        ? [{ label: 'Edit Kategori', icon: Pencil, onClick: openEdit }]
        : []),
    ...(canDelete.value
        ? [
              {
                  label: 'Hapus Kategori',
                  icon: Trash2,
                  class: 'text-destructive focus:text-destructive',
                  onClick: openDelete,
              },
          ]
        : []),
]);

const breadcrumbs = [
    {
        title: 'Kategori Builder',
        href: route('master.pc-builder-categories.index'),
    },
];
</script>

<template>
    <Head title="Kategori Builder" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">
                        Kategori Builder
                    </h1>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Bentuk rakitan PC — mis. PC, PC Mini, PC AIO. Menentukan
                        aturan kompatibilitas mana yang berlaku dan
                        mengelompokkan paket PC Builder.
                    </p>
                </div>
                <Button
                    v-if="canCreate"
                    data-tour="pc-builder-category-add-btn"
                    class="gap-2"
                    @click="openCreate"
                >
                    <Plus class="h-4 w-4" /> Tambah Kategori
                </Button>
            </div>

            <div class="overflow-hidden rounded-xl border bg-card shadow-sm">
                <DataTable
                    :data="props.categories.data"
                    :columns="columns"
                    :total="props.categories.total"
                    :per-page="props.categories.per_page"
                    :current-page="props.categories.current_page"
                    :actions="actionList.length > 0"
                    :action-list="actionList"
                    search-placeholder="Cari kategori builder..."
                    @page-change="handlePageChange"
                    @per-page-change="handlePerPageChange"
                    @search-change="handleSearchChange"
                />
            </div>
        </div>

        <Sheet v-model:open="isSheetOpen">
            <SheetContent class="flex w-full flex-col sm:max-w-md">
                <SheetHeader>
                    <SheetTitle>{{
                        editingId
                            ? 'Edit Kategori Builder'
                            : 'Tambah Kategori Builder'
                    }}</SheetTitle>
                    <SheetDescription>
                        Contoh: PC, PC Mini, PC AIO.
                    </SheetDescription>
                </SheetHeader>

                <form
                    id="builder-category-form"
                    class="flex-1 space-y-5 overflow-y-auto px-4"
                    @submit.prevent="onSubmit"
                >
                    <div class="space-y-1.5">
                        <Label for="bc-name"
                            >Nama <span class="text-red-500">*</span></Label
                        >
                        <Input
                            id="bc-name"
                            v-model="form.name"
                            placeholder="contoh: PC Mini"
                        />
                        <InputError :message="form.errors.name" />
                    </div>

                    <div class="space-y-1.5">
                        <Label for="bc-desc">Deskripsi</Label>
                        <Textarea
                            id="bc-desc"
                            v-model="form.description"
                            rows="4"
                            placeholder="Penjelasan singkat bentuk rakitan ini..."
                        />
                        <InputError :message="form.errors.description" />
                    </div>

                    <div class="flex items-center gap-3">
                        <div class="relative inline-flex h-5 w-9 items-center">
                            <input
                                id="bc-active"
                                type="checkbox"
                                v-model="form.is_active"
                                class="peer h-5 w-9 cursor-pointer appearance-none rounded-full bg-slate-200 transition-colors checked:bg-primary"
                            />
                            <span
                                class="pointer-events-none absolute left-0.5 h-4 w-4 rounded-full bg-white shadow-sm transition-transform peer-checked:translate-x-4"
                            ></span>
                        </div>
                        <Label
                            for="bc-active"
                            class="cursor-pointer text-sm font-semibold"
                            >Aktifkan Kategori</Label
                        >
                    </div>

                    <!-- Komponen — kumpulan slot milik kategori builder ini -->
                    <div
                        data-tour="pc-builder-category-components"
                        class="space-y-3 border-t pt-4"
                    >
                        <div>
                            <Label class="text-sm font-semibold"
                                >Komponen</Label
                            >
                            <p class="mt-1 text-xs text-muted-foreground">
                                Kategori produk yang jadi slot saat merakit.
                                Kalau dikosongkan, dipakai 8 slot bawaan (CPU,
                                Motherboard, RAM, Storage, GPU, PSU, Case,
                                Cooler).
                            </p>
                        </div>

                        <!-- Terpilih, urut sesuai tampil -->
                        <div
                            v-if="form.components.length"
                            class="space-y-2 rounded-lg border bg-muted/20 p-3"
                        >
                            <div
                                v-for="(row, i) in form.components"
                                :key="row.category_id"
                                class="flex flex-wrap items-center gap-2 rounded-md border bg-background px-3 py-2"
                            >
                                <span
                                    class="w-6 text-xs font-bold text-muted-foreground"
                                    >{{ i + 1 }}.</span
                                >
                                <span class="flex-1 text-sm font-medium">{{
                                    categoryName(row.category_id)
                                }}</span>

                                <label
                                    class="flex cursor-pointer items-center gap-2 text-xs text-muted-foreground"
                                >
                                    <div
                                        class="relative inline-flex h-5 w-9 items-center"
                                    >
                                        <input
                                            type="checkbox"
                                            v-model="row.is_multi"
                                            class="peer h-5 w-9 cursor-pointer appearance-none rounded-full bg-slate-200 transition-colors checked:bg-primary"
                                        />
                                        <span
                                            class="pointer-events-none absolute left-0.5 h-4 w-4 rounded-full bg-white shadow-sm transition-transform peer-checked:translate-x-4"
                                        ></span>
                                    </div>
                                    Boleh lebih dari satu
                                </label>

                                <div class="flex gap-1">
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="icon"
                                        class="h-7 w-7"
                                        :disabled="i === 0"
                                        @click="moveComponent(i, -1)"
                                        >↑</Button
                                    >
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="icon"
                                        class="h-7 w-7"
                                        :disabled="
                                            i === form.components.length - 1
                                        "
                                        @click="moveComponent(i, 1)"
                                        >↓</Button
                                    >
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        class="h-7 w-7 text-red-500"
                                        @click="togglePick(row.category_id)"
                                        ><Trash2 class="h-3.5 w-3.5"
                                    /></Button>
                                </div>
                            </div>
                        </div>

                        <!-- Pilihan yang tersedia -->
                        <Input
                            v-model="categorySearch"
                            placeholder="Cari kategori produk..."
                        />
                        <div
                            class="flex max-h-48 flex-wrap gap-2 overflow-y-auto rounded-lg border p-3"
                        >
                            <p
                                v-if="!filteredAvailable.length"
                                class="text-xs text-muted-foreground"
                            >
                                Tidak ada kategori lain.
                            </p>
                            <Button
                                v-for="cat in filteredAvailable"
                                :key="cat.id"
                                type="button"
                                variant="outline"
                                size="sm"
                                class="gap-1 text-xs"
                                @click="togglePick(cat.id)"
                            >
                                <Plus class="h-3 w-3" />
                                {{ cat.name }}
                            </Button>
                        </div>
                        <InputError :message="form.errors.components" />
                    </div>
                </form>

                <SheetFooter>
                    <Button
                        type="submit"
                        form="builder-category-form"
                        :disabled="form.processing"
                        class="gap-2"
                    >
                        <Loader2
                            v-if="form.processing"
                            class="h-4 w-4 animate-spin"
                        />
                        {{ editingId ? 'Simpan Perubahan' : 'Tambah Kategori' }}
                    </Button>
                </SheetFooter>
            </SheetContent>
        </Sheet>

        <ConfirmDialog
            v-model:open="isDeleteOpen"
            title="Hapus Kategori Builder?"
            :description="`Kategori '${deleteTarget?.name}' dan semua aturan kompatibilitas di dalamnya akan dihapus permanen. Lanjutkan?`"
            confirm-text="Ya, Hapus"
            variant="destructive"
            :is-loading="isDeleteLoading"
            @confirm="onDelete"
        />
    </AppLayout>
</template>
