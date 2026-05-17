<script setup lang="ts">
import { h, ref, computed } from 'vue';
import { Head, usePage, useForm, router } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import DataTable, { type ActionItem } from '@/components/ui/data-table/DataTable.vue';
import { type ColumnDef } from '@tanstack/vue-table';
import { Plus, Pencil, Trash2, Image as ImageIcon, Box, ExternalLink } from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import ConfirmDialog from '@/components/AlertDialog.vue';
import { useDataTable } from '@/composables/useDataTable';
import { PaginatedResponse } from '@/types';

interface Product {
    id: number;
    name: string;
    slug: string;
    category: string;
    image: string | null;
    min_price: number;
    max_price: number;
    total_stock: number;
    total_variant: number;
    is_active: boolean;
    brand?: string;
}

const props = defineProps<{ products: PaginatedResponse<Product> }>();

const page = usePage();
const authPermissions = page.props.auth.permissions;
const canCreate = computed(() => Array.isArray(authPermissions) && authPermissions.includes('product-create'));
const canEdit   = computed(() => Array.isArray(authPermissions) && authPermissions.includes('product-edit'));
const canDelete = computed(() => Array.isArray(authPermissions) && authPermissions.includes('product-delete'));

const { handlePageChange, handlePerPageChange, handleSearchChange } = useDataTable({
    routeName: 'master.products.index',
    componentKey: 'products',
});

const fmt = (n: number) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(n);

const deleteForm = useForm({ id: 0, name: '' });
const isDeleteOpen    = ref(false);
const isDeleteLoading = ref(false);

const openDeleteAlert = (product: Product) => {
    deleteForm.id   = product.id;
    deleteForm.name = product.name;
    isDeleteOpen.value = true;
};

const onDelete = () => {
    isDeleteLoading.value = true;
    deleteForm.delete(route('master.products.destroy', deleteForm.id), {
        preserveScroll: true,
        onSuccess: () => { isDeleteOpen.value = false; },
        onFinish:  () => { isDeleteLoading.value = false; },
    });
};

const columns: ColumnDef<Product>[] = [
    {
        accessorKey: 'image',
        header: 'Produk',
        cell: ({ row }) => {
            const img = row.original.image;
            return h('div', { class: 'flex items-center gap-3 py-1' }, [
                img
                    ? h('img', { src: `/storage/${img}`, class: 'h-12 w-12 rounded-lg border object-cover bg-white' })
                    : h('div', { class: 'flex h-12 w-12 items-center justify-center rounded-lg border border-dashed bg-muted/50' }, [
                        h(ImageIcon, { class: 'h-5 w-5 text-muted-foreground opacity-30' }),
                      ]),
                h('div', { class: 'flex flex-col gap-0.5' }, [
                    h('span', { class: 'font-semibold text-sm' }, row.original.name),
                    h('div', { class: 'flex items-center gap-1.5' }, [
                        h(Badge, { variant: 'secondary', class: 'text-[10px] px-1.5 py-0 h-4' }, () => row.original.brand || '—'),
                        h('span', { class: 'text-[10px] text-muted-foreground' }, row.original.category),
                    ]),
                ]),
            ]);
        },
    },
    {
        accessorKey: 'price',
        header: 'Harga',
        cell: ({ row }) => {
            const min = row.original.min_price;
            const max = row.original.max_price;
            return h('div', { class: 'flex flex-col' }, [
                h('span', { class: 'text-sm font-bold text-primary' }, fmt(min)),
                min !== max ? h('span', { class: 'text-[10px] text-muted-foreground' }, `s/d ${fmt(max)}`) : null,
            ]);
        },
    },
    {
        accessorKey: 'total_variant',
        header: 'Varian',
        cell: ({ row }) => h('span', { class: 'text-sm font-medium' }, `${row.original.total_variant} varian`),
    },
    {
        accessorKey: 'total_stock',
        header: 'Stok',
        cell: ({ row }) => {
            const stock = row.original.total_stock;
            const low = stock <= 5;
            return h('div', { class: 'flex items-center gap-1.5' }, [
                h(Box, { class: `h-4 w-4 ${low ? 'text-destructive' : 'text-muted-foreground'}` }),
                h('div', { class: 'flex flex-col' }, [
                    h('span', { class: `text-sm font-medium ${low ? 'text-destructive font-bold' : ''}` }, `${stock} unit`),
                    low ? h('span', { class: 'text-[9px] uppercase font-black text-destructive tracking-wide' }, 'Stok Tipis!') : null,
                ]),
            ]);
        },
    },
    {
        accessorKey: 'is_active',
        header: 'Status',
        cell: ({ row }) => {
            const active = row.original.is_active;
            return h(Badge, {
                class: active
                    ? 'bg-emerald-100 text-emerald-700 border-emerald-200'
                    : 'bg-slate-100 text-slate-500 border-slate-200',
                variant: 'outline',
            }, () => active ? 'Aktif' : 'Draft');
        },
    },
];

const actionList = computed<ActionItem<Product>[]>(() => [
    {
        label: 'Lihat Detail',
        icon: ExternalLink,
        onClick: (p: Product) => router.get(route('master.products.show', p.id)),
    },
    ...(canEdit.value ? [{
        label: 'Edit Produk',
        icon: Pencil,
        onClick: (p: Product) => router.get(route('master.products.edit', p.id)),
    }] : []),
    ...(canDelete.value ? [{
        label: 'Hapus Produk',
        icon: Trash2,
        class: 'text-destructive focus:text-destructive',
        onClick: (p: Product) => openDeleteAlert(p),
    }] : []),
]);

const breadcrumbs = [{ title: 'Produk', href: route('master.products.index') }];
</script>

<template>
    <Head title="Produk" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-6">

            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Produk</h1>
                    <p class="text-sm text-muted-foreground mt-1">Kelola katalog produk, varian harga, dan stok.</p>
                </div>
                <Button v-if="canCreate" class="gap-2" @click="router.get(route('master.products.create'))">
                    <Plus class="h-4 w-4" /> Tambah Produk
                </Button>
            </div>

            <div class="rounded-xl border bg-card shadow-sm overflow-hidden">
                <DataTable
                    :data="props.products.data"
                    :columns="columns"
                    :total="props.products.total"
                    :per-page="props.products.per_page"
                    :current-page="props.products.current_page"
                    :actions="true"
                    :action-list="actionList"
                    search-placeholder="Cari produk..."
                    @page-change="handlePageChange"
                    @per-page-change="handlePerPageChange"
                    @search-change="handleSearchChange"
                />
            </div>

        </div>

        <ConfirmDialog
            v-model:open="isDeleteOpen"
            title="Hapus Produk?"
            :description="`Produk '${deleteForm.name}' beserta semua varian dan datanya akan dihapus permanen. Lanjutkan?`"
            confirm-text="Ya, Hapus"
            variant="destructive"
            :is-loading="isDeleteLoading"
            @confirm="onDelete"
        />
    </AppLayout>
</template>
