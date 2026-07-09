<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import DatePicker from '@/components/ui/date-picker/DatePicker.vue';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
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
import { Head, Link, router } from '@inertiajs/vue3';
import { Download, FileSpreadsheet, Search, X } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

const props = defineProps<{
    orders: {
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
        total_orders: number;
        total_revenue: number;
        avg_order_value: number;
        total_cancelled: number;
    };
    filters: Record<string, string>;
    salesList: { id: string; name: string }[];
    statuses: Record<string, string>;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Laporan', href: '#' },
    { title: 'Pesanan', href: '/reports/orders' },
];

const form = ref<Record<string, any>>({ ...props.filters });

watch(
    () => props.filters,
    (newFilters) => {
        form.value = { ...newFilters };
    },
);

const statusOptions = computed(() =>
    Object.entries(props.statuses ?? {}).map(([value, label]) => ({
        value,
        label,
    })),
);

// Strip empty / sentinel values before sending to server
function buildParams() {
    return Object.fromEntries(
        Object.entries(form.value).filter(
            ([, v]) =>
                v !== undefined && v !== null && v !== '' && v !== '_all',
        ),
    );
}

function applyFilter() {
    router.get(route('reports.orders'), buildParams(), {
        preserveScroll: true,
    });
}
function clearFilter() {
    form.value = {};
    router.get(route('reports.orders'), {});
}

function formatRp(val: number) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(val);
}

const statusColors: Record<string, string> = {
    pending: 'outline',
    reviewing: 'secondary',
    paid: 'default',
    processing: 'default',
    shipping: 'default',
    completed: 'default',
    cancelled: 'destructive',
};

function exportUrl(format: 'csv' | 'excel') {
    const params = new URLSearchParams({ ...buildParams(), format }).toString();
    return route('reports.orders.export') + '?' + params;
}
</script>

<template>
    <Head title="Laporan Pesanan" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex-1 space-y-6 p-6 pt-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-2xl font-bold">Laporan Pesanan</h2>
                    <p class="text-sm text-muted-foreground">
                        Rekap seluruh transaksi pesanan
                    </p>
                </div>
                <div class="flex items-center gap-2" data-tour="laporan-export">
                    <a :href="exportUrl('csv')">
                        <Button variant="outline" size="sm"
                            ><Download class="mr-2 h-4 w-4" /> Export
                            CSV</Button
                        >
                    </a>
                    <a :href="exportUrl('excel')">
                        <Button
                            variant="outline"
                            size="sm"
                            class="border-green-300 text-green-700 hover:bg-green-50"
                            ><FileSpreadsheet class="mr-2 h-4 w-4" /> Export
                            Excel</Button
                        >
                    </a>
                </div>
            </div>

            <Card data-tour="laporan-filter">
                <CardContent class="pt-4">
                    <div class="grid gap-3 md:grid-cols-3 lg:grid-cols-6">
                        <div class="flex flex-col gap-1">
                            <label class="text-xs font-medium"
                                >Dari Tanggal</label
                            >
                            <DatePicker
                                v-model="form.date_from"
                                placeholder="Dari tanggal..."
                            />
                        </div>
                        <div class="flex flex-col gap-1">
                            <label class="text-xs font-medium"
                                >Sampai Tanggal</label
                            >
                            <DatePicker
                                v-model="form.date_to"
                                placeholder="Sampai tanggal..."
                            />
                        </div>
                        <div class="flex flex-col gap-1">
                            <label class="text-xs font-medium">Status</label>
                            <Select
                                :model-value="form.status || '_all'"
                                @update:model-value="
                                    (v) => (form.status = v === '_all' ? '' : v)
                                "
                            >
                                <SelectTrigger class="w-full"
                                    ><SelectValue placeholder="Semua Status"
                                /></SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="_all"
                                        >Semua Status</SelectItem
                                    >
                                    <SelectItem
                                        v-for="s in statusOptions"
                                        :key="s.value"
                                        :value="s.value"
                                        >{{ s.label }}</SelectItem
                                    >
                                </SelectContent>
                            </Select>
                        </div>
                        <div class="flex flex-col gap-1">
                            <label class="text-xs font-medium"
                                >Metode Bayar</label
                            >
                            <Select
                                :model-value="form.payment_method || '_all'"
                                @update:model-value="
                                    (v) =>
                                        (form.payment_method =
                                            v === '_all' ? '' : v)
                                "
                            >
                                <SelectTrigger class="w-full"
                                    ><SelectValue placeholder="Semua Metode"
                                /></SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="_all"
                                        >Semua Metode</SelectItem
                                    >
                                    <SelectItem value="bank_transfer"
                                        >Transfer Bank</SelectItem
                                    >
                                    <SelectItem value="credit_card"
                                        >Kartu Kredit</SelectItem
                                    >
                                    <SelectItem value="gopay">GoPay</SelectItem>
                                    <SelectItem value="shopeepay"
                                        >ShopeePay</SelectItem
                                    >
                                    <SelectItem value="qris">QRIS</SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                        <div class="flex flex-col gap-1">
                            <label class="text-xs font-medium">Sales</label>
                            <Select
                                :model-value="form.sales_id || '_all'"
                                @update:model-value="
                                    (v) =>
                                        (form.sales_id = v === '_all' ? '' : v)
                                "
                            >
                                <SelectTrigger class="w-full"
                                    ><SelectValue placeholder="Semua Sales"
                                /></SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="_all"
                                        >Semua Sales</SelectItem
                                    >
                                    <SelectItem
                                        v-for="s in salesList"
                                        :key="s.id"
                                        :value="String(s.id)"
                                        >{{ s.name }}</SelectItem
                                    >
                                </SelectContent>
                            </Select>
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

            <div
                class="grid gap-4 md:grid-cols-2 lg:grid-cols-4"
                data-tour="laporan-summary-cards"
            >
                <Card
                    ><CardHeader class="pb-2"
                        ><CardTitle class="text-sm"
                            >Total Pesanan</CardTitle
                        ></CardHeader
                    ><CardContent
                        ><div class="text-2xl font-bold">
                            {{ summary.total_orders }}
                        </div></CardContent
                    ></Card
                >
                <Card
                    ><CardHeader class="pb-2"
                        ><CardTitle class="text-sm"
                            >Total Revenue</CardTitle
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
                            >Rata-rata Nilai Order</CardTitle
                        ></CardHeader
                    ><CardContent
                        ><div class="text-2xl font-bold">
                            {{ formatRp(summary.avg_order_value) }}
                        </div></CardContent
                    ></Card
                >
                <Card
                    ><CardHeader class="pb-2"
                        ><CardTitle class="text-sm"
                            >Total Dibatalkan</CardTitle
                        ></CardHeader
                    ><CardContent
                        ><div class="text-2xl font-bold text-destructive">
                            {{ summary.total_cancelled }}
                        </div></CardContent
                    ></Card
                >
            </div>

            <Card data-tour="laporan-table">
                <CardContent class="p-0">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>No. Order</TableHead>
                                <TableHead>Pelanggan</TableHead>
                                <TableHead>Status</TableHead>
                                <TableHead>Metode Bayar</TableHead>
                                <TableHead>Kurir</TableHead>
                                <TableHead class="text-right"
                                    >Subtotal</TableHead
                                >
                                <TableHead class="text-right">Ongkir</TableHead>
                                <TableHead class="text-right">Diskon</TableHead>
                                <TableHead class="text-right"
                                    >Grand Total</TableHead
                                >
                                <TableHead>Tanggal Dibuat</TableHead>
                                <TableHead>Selesai</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow v-if="!orders.data.length">
                                <TableCell
                                    colspan="11"
                                    class="py-8 text-center text-muted-foreground"
                                    >Tidak ada data</TableCell
                                >
                            </TableRow>
                            <TableRow v-for="o in orders.data" :key="o.id">
                                <TableCell class="font-mono text-xs">
                                    <Link
                                        :href="
                                            route(
                                                'transactions.orders.show',
                                                o.id,
                                            )
                                        "
                                        class="text-primary hover:underline"
                                        >{{ o.order_number }}</Link
                                    >
                                </TableCell>
                                <TableCell>{{ o.customer }}</TableCell>
                                <TableCell
                                    ><Badge
                                        :variant="
                                            (statusColors[o.status] as any) ??
                                            'outline'
                                        "
                                        class="text-xs"
                                        >{{ o.status_label }}</Badge
                                    ></TableCell
                                >
                                <TableCell class="text-xs capitalize">{{
                                    o.payment_method ?? '-'
                                }}</TableCell>
                                <TableCell class="text-xs uppercase">{{
                                    o.courier ?? '-'
                                }}</TableCell>
                                <TableCell class="text-right text-xs">{{
                                    formatRp(o.total_product_price)
                                }}</TableCell>
                                <TableCell class="text-right text-xs">{{
                                    formatRp(o.shipping_cost)
                                }}</TableCell>
                                <TableCell
                                    class="text-right text-xs text-green-600"
                                    >-{{
                                        formatRp(o.voucher_discount)
                                    }}</TableCell
                                >
                                <TableCell class="text-right font-semibold">{{
                                    formatRp(o.grand_total)
                                }}</TableCell>
                                <TableCell
                                    class="text-xs text-muted-foreground"
                                    >{{ o.created_at }}</TableCell
                                >
                                <TableCell
                                    class="text-xs text-muted-foreground"
                                    >{{ o.completed_at ?? '-' }}</TableCell
                                >
                            </TableRow>
                        </TableBody>
                    </Table>
                    <div
                        v-if="orders.last_page > 1"
                        class="flex items-center justify-between border-t px-4 py-3 text-sm"
                    >
                        <span class="text-muted-foreground"
                            >Menampilkan {{ orders.from ?? 0 }}–{{
                                orders.to ?? 0
                            }}
                            dari {{ orders.total }} data</span
                        >
                        <div class="flex flex-wrap gap-1">
                            <template
                                v-for="link in orders.links"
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
