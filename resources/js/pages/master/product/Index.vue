<script setup lang="ts">
import { h, ref, computed } from 'vue';
import { Head, usePage, useForm, router } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import DataTable, { type ActionItem } from '@/components/ui/data-table/DataTable.vue';
import { type ColumnDef } from '@tanstack/vue-table';
import { Pencil, Trash, Image as ImageIcon, Box, Tag, ExternalLink, Plus } from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Card } from '@/components/ui/card';
import ConfirmDialog from '@/components/AlertDialog.vue';
import { useDataTable } from '@/composables/useDataTable'; 
import { PaginatedResponse } from '@/types';
import { route } from 'ziggy-js';

// --- INTERFACES ---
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

// --- PERMISSIONS ---
const page = usePage();
const authPermissions = page.props.auth.permissions;
const canCreate = computed(() => Array.isArray(authPermissions) && authPermissions.includes('product-create'));
const canEdit = computed(() => Array.isArray(authPermissions) && authPermissions.includes('product-edit'));
const canDelete = computed(() => Array.isArray(authPermissions) && authPermissions.includes('product-delete'));

// --- LOGIC ---
const { handlePageChange, handlePerPageChange, handleSearchChange } = useDataTable({ 
    routeName: 'master.products.index', 
    componentKey: 'products' 
});

const formatRupiah = (value: number) => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0
    }).format(value);
};

const deleteForm = useForm({ id: 0, name: '' });
const isDeleteOpen = ref(false);
const isDeleteLoading = ref(false);

const openDeleteAlert = (product: Product) => {
    deleteForm.id = product.id;
    deleteForm.name = product.name;
    isDeleteOpen.value = true;
};

const onDelete = () => {
    isDeleteLoading.value = true;
    deleteForm.delete(route('master.products.destroy', deleteForm.id), {
        preserveScroll: true,
        onSuccess: () => { isDeleteOpen.value = false; },
        onFinish: () => { isDeleteLoading.value = false; }
    });
};

// --- TABLE COLUMNS ---
const columns: ColumnDef<Product>[] = [
    {
        accessorKey: 'image',
        header: 'Produk',
        cell: ({ row }) => {
            const imagePath = row.original.image;
            return h('div', { class: 'flex items-center gap-4 py-1' }, [
                // Thumbnail dengan Shadow & Border Radius yang lebih halus
                imagePath 
                    ? h('img', {
                        src: `/storage/${imagePath}`, 
                        class: 'h-14 w-14 rounded-xl border object-cover shadow-sm bg-white'
                      })
                    : h('div', { class: 'flex h-14 w-14 items-center justify-center rounded-xl border border-dashed bg-muted/50' }, [
                        h(ImageIcon, { class: 'h-6 w-6 text-muted-foreground opacity-30' })
                      ]),
                // Info Produk
                h('div', { class: 'flex flex-col' }, [
                    h('span', { class: 'font-bold text-sm text-foreground' }, row.original.name),
                    h('div', { class: 'flex items-center gap-1.5' }, [
                        h(Badge, { variant: 'secondary', class: 'text-[10px] px-1.5 py-0 h-4 font-medium' }, () => row.original.brand || 'No Brand'),
                        h('span', { class: 'text-[10px] text-muted-foreground' }, `ID: ${row.original.id}`)
                    ])
                ])
            ]);
        },
    },
    {
        accessorKey: 'category',
        header: 'Kategori',
        cell: ({ row }) => h('div', { class: 'flex italic text-sm text-muted-foreground' }, row.original.category),
    },
    {
        accessorKey: 'price',
        header: 'Estimasi Harga',
        cell: ({ row }) => {
            const min = row.original.min_price;
            const max = row.original.max_price;
            const isRange = min !== max;
            
            return h('div', { class: 'flex flex-col' }, [
                h('span', { class: 'text-sm font-bold text-primary' }, formatRupiah(min)),
                isRange ? h('span', { class: 'text-[10px] text-muted-foreground' }, `Hingga ${formatRupiah(max)}`) : null
            ]);
        },
    },
    {
        accessorKey: 'total_variant',
        header: 'Varian',
        cell: ({ row }) => h('div', { class: 'text-sm font-bold text-primary' }, row.original.total_variant),
    },
    {
        accessorKey: 'total_stock',
        header: 'Inventaris',
        cell: ({ row }) => {
            const stock = row.original.total_stock;
            const isLow = stock <= 5;
            return h('div', { class: 'flex items-center gap-2' }, [
                h(Box, { class: `h-4 w-4 ${isLow ? 'text-destructive' : 'text-muted-foreground'}` }),
                h('div', { class: 'flex flex-col' }, [
                    h('span', { class: `text-sm font-medium ${isLow ? 'text-destructive font-bold' : ''}` }, `${stock} Unit`),
                    isLow ? h('span', { class: 'text-[9px] uppercase font-black text-destructive' }, 'Stok Tipis!') : null
                ])
            ]);
        },
    },
    {
        accessorKey: 'is_active',
        header: 'Status',
        cell: ({ row }) => {
            const active = row.original.is_active;
            return h(Badge, { 
                class: `font-bold text-[10px] uppercase tracking-wider ${active ? 'bg-emerald-500/10 text-emerald-600 hover:bg-emerald-500/20' : 'bg-slate-500/10 text-slate-600'}` 
            }, () => active ? 'Aktif' : 'Draft');
        },
    },
];

const actionList: ActionItem<Product>[] = [
    {
        label: 'Lihat Detail',
        icon: ExternalLink,
        onClick: (product: Product) => router.get(route('master.products.show', product.id)),
    },
    ...(canEdit.value ? [{
        label: 'Edit Produk',
        icon: Pencil,
        onClick: (product: Product) => router.get(route('master.products.edit', product.id)),
    }] : []),
    ...(canDelete.value ? [{
        label: 'Hapus Produk',
        icon: Trash,
        class: 'text-red-600 focus:text-red-600',
        onClick: (product: Product) => openDeleteAlert(product),
    }] : []),
];

const breadcrumbs = [
    { title: 'Master Produk', href: '#' }
];
</script>

<template>
    <Head title="Katalog Produk" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-6">

            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                <div>
                    <h2 class="text-3xl font-black tracking-tight text-foreground">Katalog Produk</h2>
                    <p class="text-sm text-muted-foreground mt-1">Kelola inventaris, varian harga, dan status display toko Anda.</p>
                </div>
                <div v-if="canCreate" class="flex gap-2">
                    <Button
                        variant="default"
                        class="gap-2 shadow-lg shadow-primary/20"
                        @click="router.get(route('master.products.create'))"
                    >
                        <Plus class="h-4 w-4" />
                        Produk Baru
                    </Button>
                </div>
            </div>

            <Card class="w-full px-4">
                <div class="p-2">
                    <DataTable
                        :data="props.products.data" 
                        :columns="columns"
                        :total="props.products.total"
                        :per-page="props.products.per_page"
                        :current-page="props.products.current_page"
                        :actions="true"
                        :action-list="actionList"
                        @page-change="handlePageChange"
                        @per-page-change="handlePerPageChange"
                        @search-change="handleSearchChange"
                    />
                </div>
            </Card>

        </div>

        <ConfirmDialog
            v-model:open="isDeleteOpen"
            title="Hapus Produk Permanen?"
            :description="`Tindakan ini akan menghapus produk '${deleteForm.name}' beserta seluruh varian SKU dan riwayat inventarisnya dari database. Lanjutkan, Yang Mulia?`"
            confirm-text="Ya, Hapus Sekarang"
            cancel-text="Batalkan"
            variant="destructive"
            :is-loading="isDeleteLoading"
            @confirm="onDelete"
        />
    </AppLayout>
</template>

<style scoped>
/* Transisi halus untuk hover baris tabel jika didukung DataTable */
:deep(tr:hover) {
    background-color: rgba(var(--primary), 0.02);
}
</style>