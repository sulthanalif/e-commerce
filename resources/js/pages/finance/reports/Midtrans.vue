<script setup lang="ts">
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
import { Head, router } from '@inertiajs/vue3';
import { Download, FileSpreadsheet, Search, X } from 'lucide-vue-next';
import { ref, watch } from 'vue';

const props = defineProps<{
    rows: any;
    summary: {
        total_tx: number;
        total_revenue: number;
        payment_types: string[];
    };
    breakdown: { type: string; tx_count: number; total: number }[];
    filters: Record<string, string>;
    baseRoute: string;
    parentCrumb: { title: string; href: string };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: props.parentCrumb.title, href: props.parentCrumb.href },
    { title: 'Laporan Midtrans', href: route(`${props.baseRoute}.midtrans`) },
];

const form = ref({ ...props.filters });
watch(
    () => props.filters,
    (v) => {
        form.value = { ...v };
    },
);

function buildParams() {
    return Object.fromEntries(
        Object.entries(form.value).filter(
            ([, v]) =>
                v !== undefined && v !== null && v !== '' && v !== '_all',
        ),
    );
}
function applyFilter() {
    router.get(route(`${props.baseRoute}.midtrans`), buildParams(), {
        preserveScroll: true,
    });
}
function clearFilter() {
    form.value = {};
    router.get(route(`${props.baseRoute}.midtrans`), {});
}
function exportUrl(format: string) {
    return (
        route(`${props.baseRoute}.export`, 'midtrans') +
        '?' +
        new URLSearchParams({ ...buildParams(), format }).toString()
    );
}
function formatRp(v: number) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(v);
}

const paymentLabels: Record<string, string> = {
    bank_transfer: 'Transfer Bank',
    gopay: 'GoPay',
    qris: 'QRIS',
    credit_card: 'Kartu Kredit',
    shopeepay: 'ShopeePay',
    bca_va: 'BCA VA',
    bni_va: 'BNI VA',
    bri_va: 'BRI VA',
    cimb_va: 'CIMB VA',
    permata_va: 'Permata VA',
    other_va: 'VA Lainnya',
    indomaret: 'Indomaret',
    alfamart: 'Alfamart',
    akulaku: 'Akulaku',
    kredivo: 'Kredivo',
};
const label = (t: string) => paymentLabels[t] ?? t;
</script>

<template>
    <Head title="Laporan Midtrans" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex-1 space-y-6 p-6 pt-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-2xl font-bold">Laporan Midtrans</h2>
                    <p class="text-sm text-muted-foreground">
                        Transaksi pembayaran via Midtrans
                    </p>
                </div>
                <div class="flex gap-2">
                    <a :href="exportUrl('csv')"
                        ><Button variant="outline" size="sm"
                            ><Download class="mr-2 h-4 w-4" />CSV</Button
                        ></a
                    >
                    <a :href="exportUrl('excel')"
                        ><Button
                            variant="outline"
                            size="sm"
                            class="border-green-300 text-green-700 hover:bg-green-50"
                            ><FileSpreadsheet
                                class="mr-2 h-4 w-4"
                            />Excel</Button
                        ></a
                    >
                </div>
            </div>

            <Card
                ><CardContent class="pt-4">
                    <div class="flex flex-wrap items-end gap-3">
                        <div class="flex flex-col gap-1">
                            <label class="text-xs font-medium">Dari</label
                            ><DatePicker
                                v-model="form.date_from"
                                placeholder="Dari tanggal..."
                            />
                        </div>
                        <div class="flex flex-col gap-1">
                            <label class="text-xs font-medium">Sampai</label
                            ><DatePicker
                                v-model="form.date_to"
                                placeholder="Sampai tanggal..."
                            />
                        </div>
                        <div class="flex min-w-40 flex-col gap-1">
                            <label class="text-xs font-medium"
                                >Tipe Pembayaran</label
                            >
                            <Select
                                :model-value="form.payment_type || '_all'"
                                @update:model-value="
                                    (v) =>
                                        (form.payment_type =
                                            v === '_all' ? '' : v)
                                "
                            >
                                <SelectTrigger
                                    ><SelectValue placeholder="Semua Tipe"
                                /></SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="_all"
                                        >Semua Tipe</SelectItem
                                    >
                                    <SelectItem
                                        v-for="t in summary.payment_types"
                                        :key="t"
                                        :value="t"
                                        >{{ label(t) }}</SelectItem
                                    >
                                </SelectContent>
                            </Select>
                        </div>
                        <div class="flex items-end gap-2">
                            <Button size="sm" @click="applyFilter"
                                ><Search class="mr-1 h-3 w-3" />Filter</Button
                            >
                            <Button
                                size="sm"
                                variant="ghost"
                                @click="clearFilter"
                                ><X class="h-3 w-3"
                            /></Button>
                        </div>
                    </div> </CardContent
            ></Card>

            <div class="grid gap-4 md:grid-cols-2">
                <Card
                    ><CardHeader class="pb-2"
                        ><CardTitle class="text-sm"
                            >Total Transaksi</CardTitle
                        ></CardHeader
                    ><CardContent
                        ><div class="text-2xl font-bold">
                            {{ summary.total_tx }}
                        </div></CardContent
                    ></Card
                >
                <Card
                    ><CardHeader class="pb-2"
                        ><CardTitle class="text-sm"
                            >Total Revenue Midtrans</CardTitle
                        ></CardHeader
                    ><CardContent
                        ><div class="text-2xl font-bold text-primary">
                            {{ formatRp(summary.total_revenue) }}
                        </div></CardContent
                    ></Card
                >
            </div>

            <!-- Breakdown per tipe -->
            <Card>
                <CardHeader
                    ><CardTitle>Breakdown per Metode</CardTitle></CardHeader
                >
                <CardContent class="p-0">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Metode</TableHead>
                                <TableHead class="text-right"
                                    >Transaksi</TableHead
                                >
                                <TableHead class="text-right">Total</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow v-if="!breakdown.length">
                                <TableCell
                                    colspan="3"
                                    class="py-6 text-center text-muted-foreground"
                                    >Tidak ada data</TableCell
                                >
                            </TableRow>
                            <TableRow v-for="b in breakdown" :key="b.type">
                                <TableCell class="font-medium">{{
                                    label(b.type)
                                }}</TableCell>
                                <TableCell class="text-right">{{
                                    b.tx_count
                                }}</TableCell>
                                <TableCell class="text-right font-semibold">{{
                                    formatRp(b.total)
                                }}</TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                </CardContent>
            </Card>

            <!-- Detail transaksi -->
            <Card
                ><CardContent class="p-0">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>No. Order</TableHead>
                                <TableHead>Metode</TableHead>
                                <TableHead>Transaction ID</TableHead>
                                <TableHead class="text-right"
                                    >Grand Total</TableHead
                                >
                                <TableHead>Status</TableHead>
                                <TableHead>Tgl Bayar</TableHead>
                                <TableHead>Dibuat</TableHead>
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
                            <TableRow v-for="r in rows.data" :key="r.id">
                                <TableCell class="font-mono text-xs">{{
                                    r.order_number
                                }}</TableCell>
                                <TableCell class="text-xs">{{
                                    label(r.midtrans_payment_type)
                                }}</TableCell>
                                <TableCell
                                    class="font-mono text-xs text-muted-foreground"
                                    >{{
                                        r.midtrans_transaction_id ?? '-'
                                    }}</TableCell
                                >
                                <TableCell class="text-right font-semibold">{{
                                    formatRp(r.grand_total)
                                }}</TableCell>
                                <TableCell class="text-xs capitalize">{{
                                    r.status
                                }}</TableCell>
                                <TableCell
                                    class="text-xs text-muted-foreground"
                                    >{{ r.paid_at ?? '-' }}</TableCell
                                >
                                <TableCell
                                    class="text-xs text-muted-foreground"
                                    >{{ r.created_at }}</TableCell
                                >
                            </TableRow>
                        </TableBody>
                    </Table>
                    <div
                        v-if="rows.last_page > 1"
                        class="flex items-center justify-between border-t px-4 py-3 text-sm"
                    >
                        <span class="text-muted-foreground"
                            >{{ rows.from }}–{{ rows.to }} dari
                            {{ rows.total }}</span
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
                    </div> </CardContent
            ></Card>
        </div>
    </AppLayout>
</template>
