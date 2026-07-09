<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import DatePicker from '@/components/ui/date-picker/DatePicker.vue';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, router } from '@inertiajs/vue3';
import { Download, FileSpreadsheet, Search, X } from 'lucide-vue-next';
import { ref, watch } from 'vue';

const props = defineProps<{
    rows: {
        data: any[];
        links: any[];
        current_page: number;
        last_page: number;
        per_page: number;
        from: number;
        to: number;
        total: number;
    };
    summary: {
        total_sku: number;
        total_qty: number;
        total_revenue: number;
        top_product: string;
    };
    filters: Record<string, string>;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Laporan', href: '#' },
    { title: 'Produk Terlaris', href: '/reports/products' },
];

const form = ref<Record<string, any>>({ ...props.filters });

watch(
    () => props.filters,
    (newFilters) => {
        form.value = { ...newFilters };
    },
);

function buildParams() {
    return Object.fromEntries(
        Object.entries(form.value).filter(
            ([, v]) => v !== undefined && v !== null && v !== '',
        ),
    );
}

function applyFilter() {
    router.get(route('reports.products'), buildParams(), {
        preserveScroll: true,
    });
}
function clearFilter() {
    form.value = {};
    router.get(route('reports.products'), {});
}

function formatRp(val: number) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(val);
}
function exportUrl(format: 'csv' | 'excel') {
    const params = new URLSearchParams({ ...buildParams(), format }).toString();
    return route('reports.products.export') + '?' + params;
}
</script>

<template>
    <Head title="Laporan Produk Terlaris" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex-1 space-y-6 p-6 pt-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-2xl font-bold">Laporan Produk Terlaris</h2>
                    <p class="text-sm text-muted-foreground">
                        Berdasarkan pesanan yang sudah selesai
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    <a :href="exportUrl('csv')"
                        ><Button variant="outline" size="sm"
                            ><Download class="mr-2 h-4 w-4" /> Export
                            CSV</Button
                        ></a
                    >
                    <a :href="exportUrl('excel')"
                        ><Button
                            variant="outline"
                            size="sm"
                            class="border-green-300 text-green-700 hover:bg-green-50"
                            ><FileSpreadsheet class="mr-2 h-4 w-4" /> Export
                            Excel</Button
                        ></a
                    >
                </div>
            </div>

            <Card>
                <CardContent class="pt-4">
                    <div class="grid gap-3 md:grid-cols-3 lg:grid-cols-4">
                        <div class="flex flex-col gap-1">
                            <label class="text-xs font-medium"
                                >Dari Tanggal (Selesai)</label
                            >
                            <DatePicker
                                v-model="form.date_from"
                                placeholder="Dari tanggal..."
                            />
                        </div>
                        <div class="flex flex-col gap-1">
                            <label class="text-xs font-medium"
                                >Sampai Tanggal (Selesai)</label
                            >
                            <DatePicker
                                v-model="form.date_to"
                                placeholder="Sampai tanggal..."
                            />
                        </div>
                        <div class="flex items-end gap-2">
                            <Button size="sm" @click="applyFilter"
                                ><Search class="mr-1 h-3 w-3" /> Filter</Button
                            >
                            <Button
                                size="sm"
                                variant="ghost"
                                @click="clearFilter"
                                ><X class="h-3 w-3"
                            /></Button>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                <Card
                    ><CardHeader class="pb-2"
                        ><CardTitle class="text-sm"
                            >Total Varian SKU</CardTitle
                        ></CardHeader
                    ><CardContent
                        ><div class="text-2xl font-bold">
                            {{ summary.total_sku }}
                        </div></CardContent
                    ></Card
                >
                <Card
                    ><CardHeader class="pb-2"
                        ><CardTitle class="text-sm"
                            >Total Qty Terjual</CardTitle
                        ></CardHeader
                    ><CardContent
                        ><div class="text-2xl font-bold">
                            {{ summary.total_qty }}
                        </div></CardContent
                    ></Card
                >
                <Card
                    ><CardHeader class="pb-2"
                        ><CardTitle class="text-sm"
                            >Total Revenue Produk</CardTitle
                        ></CardHeader
                    ><CardContent
                        ><div class="text-2xl font-bold text-primary">
                            {{ formatRp(summary.total_revenue) }}
                        </div></CardContent
                    ></Card
                >
                <Card
                    ><CardHeader class="pb-2"
                        ><CardTitle class="text-sm"
                            >Produk Terlaris</CardTitle
                        ></CardHeader
                    ><CardContent
                        ><div
                            class="truncate text-base font-bold"
                            :title="summary.top_product"
                        >
                            {{ summary.top_product }}
                        </div></CardContent
                    ></Card
                >
            </div>

            <Card>
                <CardContent class="p-0">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>#</TableHead>
                                <TableHead>Nama Produk</TableHead>
                                <TableHead>SKU Code</TableHead>
                                <TableHead class="text-right"
                                    >Qty Terjual</TableHead
                                >
                                <TableHead class="text-right"
                                    >Total Revenue</TableHead
                                >
                                <TableHead class="text-right"
                                    >Harga Rata-rata</TableHead
                                >
                                <TableHead class="text-right"
                                    >Jumlah Order</TableHead
                                >
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow v-if="!rows.data.length">
                                <TableCell
                                    colspan="7"
                                    class="py-8 text-center text-muted-foreground"
                                    >Tidak ada data</TableCell
                                >
                            </TableRow>
                            <TableRow
                                v-for="(r, i) in rows.data"
                                :key="r.sku_code"
                            >
                                <TableCell
                                    class="text-sm text-muted-foreground"
                                    >{{
                                        (rows.current_page - 1) *
                                            rows.per_page +
                                        i +
                                        1
                                    }}</TableCell
                                >
                                <TableCell class="font-medium">{{
                                    r.product_name
                                }}</TableCell>
                                <TableCell class="font-mono text-xs">{{
                                    r.sku_code
                                }}</TableCell>
                                <TableCell class="text-right font-bold">{{
                                    r.qty_sold
                                }}</TableCell>
                                <TableCell
                                    class="text-right font-semibold text-primary"
                                    >{{ formatRp(r.revenue) }}</TableCell
                                >
                                <TableCell class="text-right text-xs">{{
                                    formatRp(r.avg_price)
                                }}</TableCell>
                                <TableCell class="text-right text-xs">{{
                                    r.order_count
                                }}</TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                    <div
                        v-if="rows.last_page > 1"
                        class="flex items-center justify-between border-t px-4 py-3 text-sm"
                    >
                        <span class="text-muted-foreground"
                            >Menampilkan {{ rows.from ?? 0 }}–{{
                                rows.to ?? 0
                            }}
                            dari {{ rows.total }} data</span
                        >
                        <div class="flex flex-wrap gap-1">
                            <template
                                v-for="link in rows.links"
                                :key="link.label"
                            >
                                <button
                                    v-if="link.url"
                                    @click="
                                        router.get(
                                            link.url,
                                            {},
                                            { preserveScroll: true },
                                        )
                                    "
                                    :class="[
                                        'inline-flex h-8 items-center justify-center rounded-md border px-2 text-xs font-medium transition-colors',
                                        link.active
                                            ? 'border-primary bg-primary text-primary-foreground'
                                            : 'border-input bg-background hover:bg-accent',
                                    ]"
                                    v-html="link.label"
                                />
                                <span
                                    v-else
                                    class="inline-flex h-8 cursor-not-allowed items-center justify-center rounded-md border border-input px-2 text-xs font-medium opacity-50"
                                    v-html="link.label"
                                />
                            </template>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>
