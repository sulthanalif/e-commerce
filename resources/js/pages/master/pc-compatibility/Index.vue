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
import { Head, router, usePage } from '@inertiajs/vue3';
import { type ColumnDef } from '@tanstack/vue-table';
import {
    Image as ImageIcon,
    Pencil,
    Plus,
    ShieldCheck,
    Trash2,
} from 'lucide-vue-next';
import ComboBox from '@/components/ui/combo-box/ComboBox.vue';
import { computed, h, ref, watch } from 'vue';

interface ConfiguredProduct {
    id: string;
    name: string;
    product_code: string | null;
    category_name: string;
    builder_category_id: string;
    builder_category_name: string;
    compatible_count: number;
    image: string | null;
}

const props = defineProps<{
    configuredProducts: PaginatedResponse<ConfiguredProduct>;
    builderCategories: { id: string; name: string }[];
    categories: { id: string; name: string }[];
    filters: { builder_category_id: string | null; category_id: string | null };
}>();

const page = usePage();
const flash = computed(() => (page.props as any).flash ?? {});
const authPermissions = (page.props.auth as any).permissions as Record<
    string,
    boolean
>;
const canCreate = computed(() => !!authPermissions['pc-compatibility-create']);
const canEdit = computed(() => !!authPermissions['pc-compatibility-edit']);
const canDelete = computed(() => !!authPermissions['pc-compatibility-delete']);

const { handlePageChange, handlePerPageChange, handleSearchChange, handleFilterChange } =
    useDataTable({
        routeName: 'master.pc-compatibility.index',
        componentKey: 'configuredProducts',
    });

const filterBuilderCategory = ref(props.filters.builder_category_id ?? '');
const builderCategoryOptions = computed(() => [
    { value: '', label: 'Semua Kategori Builder' },
    ...props.builderCategories.map((c) => ({ value: c.id, label: c.name })),
]);

watch(filterBuilderCategory, (v) =>
    handleFilterChange({ builder_category_id: v || null }),
);

const filterCategory = ref(props.filters.category_id ?? '');
const categoryOptions = computed(() => [
    { value: '', label: 'Semua Kategori Produk' },
    ...props.categories.map((c) => ({ value: c.id, label: c.name })),
]);

watch(filterCategory, (v) => handleFilterChange({ category_id: v || null }));

const breadcrumbs = [
    {
        title: 'Kompatibilitas Produk',
        href: route('master.pc-compatibility.index'),
    },
];

const columns: ColumnDef<ConfiguredProduct>[] = [
    {
        accessorKey: 'image',
        header: 'Gambar',
        cell: ({ row }) => {
            const img = row.original.image;
            return h('div', { class: 'relative h-10 w-10 flex-shrink-0' }, [
                h(
                    'div',
                    {
                        class: 'absolute inset-0 flex items-center justify-center rounded-lg border border-dashed bg-muted/50',
                    },
                    [
                        h(ImageIcon, {
                            class: 'h-4 w-4 text-muted-foreground opacity-30',
                        }),
                    ],
                ),
                h('img', {
                    src: img ? `/storage/${img}` : '/images/default.jpg',
                    class: 'absolute inset-0 h-10 w-10 rounded-lg border object-cover bg-white',
                    onError: (e: Event) => {
                        (e.target as HTMLImageElement).src =
                            '/images/default.jpg';
                    },
                }),
            ]);
        },
    },
    {
        accessorKey: 'name',
        header: 'Produk',
        cell: ({ row }) =>
            h('div', {}, [
                h(
                    'p',
                    { class: 'font-semibold text-foreground' },
                    row.original.name,
                ),
                row.original.product_code
                    ? h(
                          'p',
                          { class: 'text-xs text-muted-foreground mt-0.5' },
                          row.original.product_code,
                      )
                    : null,
            ]),
    },
    {
        id: 'builder_category',
        header: 'Kategori Builder',
        cell: ({ row }) =>
            h(
                Badge,
                {
                    variant: 'outline',
                    class: 'border-blue-200 bg-blue-50 text-xs font-semibold text-blue-700',
                },
                () => row.original.builder_category_name,
            ),
    },
    {
        accessorKey: 'category_name',
        header: 'Kategori Produk',
        cell: ({ row }) =>
            h(
                Badge,
                { variant: 'outline', class: 'text-xs font-semibold' },
                () => row.original.category_name,
            ),
    },
    {
        accessorKey: 'compatible_count',
        header: 'Kompatibel Dengan',
        cell: ({ row }) =>
            h(
                Badge,
                { variant: 'secondary' },
                () => `${row.original.compatible_count} produk`,
            ),
    },
];

// Delete
const deleteTarget = ref<ConfiguredProduct | null>(null);
const isDeleteOpen = ref(false);
const isDeleteLoading = ref(false);

const openDelete = (p: ConfiguredProduct) => {
    deleteTarget.value = p;
    isDeleteOpen.value = true;
};

const onDelete = () => {
    if (!deleteTarget.value) return;
    isDeleteLoading.value = true;
    router.delete(
        route('master.pc-compatibility.destroy', deleteTarget.value.id),
        {
            data: {
                builder_category_id: deleteTarget.value.builder_category_id,
            },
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

const actionList = computed<ActionItem<ConfiguredProduct>[]>(() => [
    ...(canEdit.value
        ? [
              {
                  label: 'Edit Kompatibilitas',
                  icon: Pencil,
                  onClick: (p: ConfiguredProduct) =>
                      router.get(
                          route('master.pc-compatibility.edit', p.id),
                          { builder_category_id: p.builder_category_id },
                      ),
              },
          ]
        : []),
    ...(canDelete.value
        ? [
              {
                  label: 'Hapus Kompatibilitas',
                  icon: Trash2,
                  class: 'text-destructive focus:text-destructive',
                  onClick: (p: ConfiguredProduct) => openDelete(p),
              },
          ]
        : []),
]);
</script>

<template>
    <Head title="Kompatibilitas Produk" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-6">
            <!-- Page Header -->
            <div class="flex items-start justify-between">
                <div>
                    <h1
                        class="flex items-center gap-2 text-2xl font-bold tracking-tight"
                    >
                        <ShieldCheck class="h-6 w-6 text-primary" />
                        Kompatibilitas Produk
                    </h1>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Tandai produk mana yang cocok satu sama lain, misal
                        Motherboard tertentu cocok dengan beberapa CPU.
                    </p>
                </div>
                <Button
                    v-if="canCreate"
                    data-tour="pc-compatibility-add-btn"
                    class="gap-2"
                    @click="router.get(route('master.pc-compatibility.create'))"
                >
                    <Plus class="h-4 w-4" />
                    Atur Kompatibilitas
                </Button>
            </div>

            <!-- Flash -->
            <div
                v-if="flash.success"
                class="flex items-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700"
            >
                <ShieldCheck class="h-4 w-4 flex-shrink-0" />
                {{ flash.success }}
            </div>

            <div
                data-tour="pc-compatibility-table"
                class="overflow-hidden rounded-xl border bg-card shadow-sm"
            >
                <DataTable
                    :data="props.configuredProducts.data"
                    :columns="columns"
                    :total="props.configuredProducts.total"
                    :per-page="props.configuredProducts.per_page"
                    :current-page="props.configuredProducts.current_page"
                    :actions="actionList.length > 0"
                    :action-list="actionList"
                    search-placeholder="Cari produk..."
                    @page-change="handlePageChange"
                    @per-page-change="handlePerPageChange"
                    @search-change="handleSearchChange"
                >
                    <template #filters>
                        <div class="w-56">
                            <ComboBox
                                v-model="filterBuilderCategory"
                                :options="builderCategoryOptions"
                                placeholder="Semua Kategori Builder"
                                search-placeholder="Cari kategori..."
                            />
                        </div>
                        <div class="w-56">
                            <ComboBox
                                v-model="filterCategory"
                                :options="categoryOptions"
                                placeholder="Semua Kategori Produk"
                                search-placeholder="Cari kategori produk..."
                            />
                        </div>
                    </template>
                </DataTable>
            </div>
        </div>

        <!-- Delete Confirm -->
        <ConfirmDialog
            v-model:open="isDeleteOpen"
            title="Hapus Kompatibilitas Produk?"
            :description="`Pasangan kompatibilitas '${deleteTarget?.name}' di kategori builder '${deleteTarget?.builder_category_name}' akan dihapus permanen. Kategori builder lain tidak terpengaruh. Lanjutkan?`"
            confirm-text="Ya, Hapus"
            variant="destructive"
            :is-loading="isDeleteLoading"
            @confirm="onDelete"
        />
    </AppLayout>
</template>
