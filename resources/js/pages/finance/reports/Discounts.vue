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
    rows: any;
    summary: {
        total_orders: number;
        total_voucher_disc: number;
        total_shipping_disc: number;
        total_discount: number;
    };
    filters: Record<string, string>;
    baseRoute: string;
    parentCrumb: { title: string; href: string };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: props.parentCrumb.title, href: props.parentCrumb.href },
    { title: 'Diskon Claim', href: route(`${props.baseRoute}.discounts`) },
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
            ([, v]) => v !== undefined && v !== null && v !== '',
        ),
    );
}
function applyFilter() {
    router.get(route(`${props.baseRoute}.discounts`), buildParams(), {
        preserveScroll: true,
    });
}
function clearFilter() {
    form.value = {};
    router.get(route(`${props.baseRoute}.discounts`), {});
}
function exportUrl(format: string) {
    return (
        route(`${props.baseRoute}.export`, 'discounts') +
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
</script>

<template>
    <Head title="Laporan Diskon Claim" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex-1 space-y-6 p-6 pt-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-2xl font-bold">Laporan Diskon Claim</h2>
                    <p class="text-sm text-muted-foreground">
                        Order yang mendapat diskon / potongan harga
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

            <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                <Card
                    ><CardHeader class="pb-2"
                        ><CardTitle class="text-sm"
                            >Total Order Diskon</CardTitle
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
                            >Diskon Voucher</CardTitle
                        ></CardHeader
                    ><CardContent
                        ><div class="text-2xl font-bold text-destructive">
                            {{ formatRp(summary.total_voucher_disc) }}
                        </div></CardContent
                    ></Card
                >
                <Card
                    ><CardHeader class="pb-2"
                        ><CardTitle class="text-sm"
                            >Diskon Ongkir</CardTitle
                        ></CardHeader
                    ><CardContent
                        ><div class="text-2xl font-bold text-destructive">
                            {{ formatRp(summary.total_shipping_disc) }}
                        </div></CardContent
                    ></Card
                >
                <Card
                    ><CardHeader class="pb-2"
                        ><CardTitle class="text-sm"
                            >Total Diskon</CardTitle
                        ></CardHeader
                    ><CardContent
                        ><div class="text-2xl font-bold text-destructive">
                            {{ formatRp(summary.total_discount) }}
                        </div></CardContent
                    ></Card
                >
            </div>

            <Card
                ><CardContent class="p-0">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>No. Order</TableHead>
                                <TableHead>Kode Voucher</TableHead>
                                <TableHead class="text-right"
                                    >Diskon Voucher</TableHead
                                >
                                <TableHead class="text-right"
                                    >Diskon Ongkir</TableHead
                                >
                                <TableHead class="text-right"
                                    >Total Diskon</TableHead
                                >
                                <TableHead class="text-right"
                                    >Grand Total</TableHead
                                >
                                <TableHead>Status</TableHead>
                                <TableHead>Tanggal</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow v-if="!rows.data.length">
                                <TableCell
                                    colspan="8"
                                    class="py-8 text-center text-muted-foreground"
                                    >Tidak ada data</TableCell
                                >
                            </TableRow>
                            <TableRow v-for="r in rows.data" :key="r.id">
                                <TableCell class="font-mono text-xs">{{
                                    r.order_number
                                }}</TableCell>
                                <TableCell
                                    class="font-mono text-xs font-semibold"
                                    >{{ r.voucher_code ?? '-' }}</TableCell
                                >
                                <TableCell
                                    class="text-right text-xs text-destructive"
                                    >{{
                                        formatRp(r.voucher_discount)
                                    }}</TableCell
                                >
                                <TableCell
                                    class="text-right text-xs text-destructive"
                                    >{{
                                        formatRp(r.shipping_voucher_discount)
                                    }}</TableCell
                                >
                                <TableCell
                                    class="text-right font-semibold text-destructive"
                                    >{{ formatRp(r.total_discount) }}</TableCell
                                >
                                <TableCell class="text-right">{{
                                    formatRp(r.grand_total)
                                }}</TableCell>
                                <TableCell class="text-xs capitalize">{{
                                    r.status
                                }}</TableCell>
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
