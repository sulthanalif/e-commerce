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
import { Download } from 'lucide-vue-next';
import { ref, watch } from 'vue';

const props = defineProps<{
    commSummary: {
        total_commissions: number;
        total_commission_amount: number;
        total_paid: number;
        total_paid_amount: number;
    };
    commRows: any;
    withdrawSummary: {
        total_withdrawals: number;
        total_amount: number;
        total_paid: number;
        total_paid_amount: number;
    };
    withdrawRows: any;
    filters: Record<string, string>;
    baseRoute: string;
    parentCrumb: { title: string; href: string };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: props.parentCrumb.title, href: props.parentCrumb.href },
    {
        title: 'Laporan Komisi Affiliate',
        href: route(`${props.baseRoute}.affiliate`),
    },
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
    router.get(route(`${props.baseRoute}.affiliate`), buildParams(), {
        preserveState: true,
    });
}
function reset() {
    form.value = {};
    router.get(
        route(`${props.baseRoute}.affiliate`),
        {},
        { preserveState: true },
    );
}
function doExport() {
    window.location.href = route(`${props.baseRoute}.export`, {
        type: 'affiliate',
        ...buildParams(),
    });
}

function rupiah(n: number) {
    return 'Rp ' + Number(n ?? 0).toLocaleString('id-ID');
}
</script>

<template>
    <Head title="Laporan Komisi Affiliate" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-6 p-6">
            <div class="flex items-center justify-between">
                <h1 class="text-xl font-semibold">Laporan Komisi Affiliate</h1>
                <Button
                    variant="outline"
                    size="sm"
                    @click="doExport"
                    class="gap-1.5"
                >
                    <Download class="h-4 w-4" /> Export Excel
                </Button>
            </div>

            <!-- Filter -->
            <div class="flex flex-wrap items-end gap-3">
                <div class="flex flex-col gap-1">
                    <span class="text-xs text-gray-500">Dari Tanggal</span>
                    <DatePicker v-model="form.date_from" />
                </div>
                <div class="flex flex-col gap-1">
                    <span class="text-xs text-gray-500">Sampai Tanggal</span>
                    <DatePicker v-model="form.date_to" />
                </div>
                <Button size="sm" @click="applyFilter">Terapkan</Button>
                <Button size="sm" variant="ghost" @click="reset">Reset</Button>
            </div>

            <!-- KPI -->
            <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
                <Card>
                    <CardHeader class="pb-1"
                        ><CardTitle class="text-sm font-medium text-gray-500"
                            >Total Komisi</CardTitle
                        ></CardHeader
                    >
                    <CardContent
                        ><p class="text-2xl font-bold">
                            {{ commSummary.total_commissions }}
                        </p>
                        <p class="text-xs text-gray-400">
                            transaksi
                        </p></CardContent
                    >
                </Card>
                <Card>
                    <CardHeader class="pb-1"
                        ><CardTitle class="text-sm font-medium text-gray-500"
                            >Total Nilai Komisi</CardTitle
                        ></CardHeader
                    >
                    <CardContent
                        ><p class="text-2xl font-bold">
                            {{ rupiah(commSummary.total_commission_amount) }}
                        </p></CardContent
                    >
                </Card>
                <Card>
                    <CardHeader class="pb-1"
                        ><CardTitle class="text-sm font-medium text-gray-500"
                            >Total Penarikan</CardTitle
                        ></CardHeader
                    >
                    <CardContent
                        ><p class="text-2xl font-bold">
                            {{ withdrawSummary.total_withdrawals }}
                        </p>
                        <p class="text-xs text-gray-400">
                            penarikan
                        </p></CardContent
                    >
                </Card>
                <Card>
                    <CardHeader class="pb-1"
                        ><CardTitle class="text-sm font-medium text-gray-500"
                            >Total Dibayarkan</CardTitle
                        ></CardHeader
                    >
                    <CardContent
                        ><p class="text-2xl font-bold">
                            {{ rupiah(withdrawSummary.total_paid_amount) }}
                        </p></CardContent
                    >
                </Card>
            </div>

            <!-- Komisi Table -->
            <Card>
                <CardHeader
                    ><CardTitle class="text-base"
                        >Detail Komisi</CardTitle
                    ></CardHeader
                >
                <CardContent class="p-0">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Affiliate</TableHead>
                                <TableHead>Order</TableHead>
                                <TableHead>Produk</TableHead>
                                <TableHead class="text-right"
                                    >Nilai Order</TableHead
                                >
                                <TableHead class="text-right">Komisi</TableHead>
                                <TableHead>Status</TableHead>
                                <TableHead>Tanggal</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow
                                v-if="
                                    commRows.data?.length === 0 ||
                                    commRows.length === 0
                                "
                            >
                                <TableCell
                                    colspan="7"
                                    class="py-8 text-center text-gray-400"
                                    >Tidak ada data</TableCell
                                >
                            </TableRow>
                            <TableRow
                                v-for="row in commRows.data ?? commRows"
                                :key="row.id"
                            >
                                <TableCell class="font-medium">{{
                                    row.affiliate_name ??
                                    row.affiliate?.user?.name ??
                                    '-'
                                }}</TableCell>
                                <TableCell class="font-mono text-xs">{{
                                    row.order_id ?? '-'
                                }}</TableCell>
                                <TableCell class="text-xs">{{
                                    row.product_name ?? '-'
                                }}</TableCell>
                                <TableCell class="text-right">{{
                                    rupiah(row.order_amount ?? 0)
                                }}</TableCell>
                                <TableCell class="text-right font-medium">{{
                                    rupiah(row.commission_amount ?? 0)
                                }}</TableCell>
                                <TableCell>
                                    <span
                                        :class="[
                                            'rounded-full px-2 py-0.5 text-xs font-medium',
                                            row.status === 'approved'
                                                ? 'bg-green-100 text-green-700'
                                                : row.status === 'pending'
                                                  ? 'bg-yellow-100 text-yellow-700'
                                                  : 'bg-gray-100 text-gray-600',
                                        ]"
                                        >{{ row.status }}</span
                                    >
                                </TableCell>
                                <TableCell class="text-xs text-gray-500">{{
                                    row.created_at
                                        ? new Date(
                                              row.created_at,
                                          ).toLocaleDateString('id-ID')
                                        : '-'
                                }}</TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                    <!-- Pagination -->
                    <div
                        v-if="commRows.links"
                        class="flex justify-end gap-1 p-4"
                    >
                        <template
                            v-for="link in commRows.links"
                            :key="link.label"
                        >
                            <Button
                                v-if="link.url"
                                size="sm"
                                variant="outline"
                                :class="
                                    link.active ? 'bg-primary text-white' : ''
                                "
                                @click="
                                    router.get(link.url, buildParams(), {
                                        preserveState: true,
                                    })
                                "
                                v-html="link.label"
                            />
                            <Button
                                v-else
                                size="sm"
                                variant="ghost"
                                disabled
                                v-html="link.label"
                            />
                        </template>
                    </div>
                </CardContent>
            </Card>

            <!-- Penarikan Table -->
            <Card>
                <CardHeader
                    ><CardTitle class="text-base"
                        >Penarikan Affiliate</CardTitle
                    ></CardHeader
                >
                <CardContent class="p-0">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Affiliate</TableHead>
                                <TableHead class="text-right">Jumlah</TableHead>
                                <TableHead>Bank</TableHead>
                                <TableHead>No. Rekening</TableHead>
                                <TableHead>Status</TableHead>
                                <TableHead>Tanggal</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow
                                v-if="
                                    withdrawRows.data?.length === 0 ||
                                    withdrawRows.length === 0
                                "
                            >
                                <TableCell
                                    colspan="6"
                                    class="py-8 text-center text-gray-400"
                                    >Tidak ada data</TableCell
                                >
                            </TableRow>
                            <TableRow
                                v-for="row in withdrawRows.data ?? withdrawRows"
                                :key="row.id"
                            >
                                <TableCell class="font-medium">{{
                                    row.affiliate_name ??
                                    row.affiliate?.user?.name ??
                                    '-'
                                }}</TableCell>
                                <TableCell class="text-right font-medium">{{
                                    rupiah(row.amount ?? 0)
                                }}</TableCell>
                                <TableCell class="text-xs">{{
                                    row.bank_name ?? '-'
                                }}</TableCell>
                                <TableCell class="font-mono text-xs">{{
                                    row.account_number ?? '-'
                                }}</TableCell>
                                <TableCell>
                                    <span
                                        :class="[
                                            'rounded-full px-2 py-0.5 text-xs font-medium',
                                            row.status === 'paid'
                                                ? 'bg-green-100 text-green-700'
                                                : row.status === 'approved'
                                                  ? 'bg-blue-100 text-blue-700'
                                                  : row.status === 'pending'
                                                    ? 'bg-yellow-100 text-yellow-700'
                                                    : 'bg-gray-100 text-gray-600',
                                        ]"
                                        >{{ row.status }}</span
                                    >
                                </TableCell>
                                <TableCell class="text-xs text-gray-500">{{
                                    row.created_at
                                        ? new Date(
                                              row.created_at,
                                          ).toLocaleDateString('id-ID')
                                        : '-'
                                }}</TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                    <div
                        v-if="withdrawRows.links"
                        class="flex justify-end gap-1 p-4"
                    >
                        <template
                            v-for="link in withdrawRows.links"
                            :key="link.label"
                        >
                            <Button
                                v-if="link.url"
                                size="sm"
                                variant="outline"
                                :class="
                                    link.active ? 'bg-primary text-white' : ''
                                "
                                @click="
                                    router.get(link.url, buildParams(), {
                                        preserveState: true,
                                    })
                                "
                                v-html="link.label"
                            />
                            <Button
                                v-else
                                size="sm"
                                variant="ghost"
                                disabled
                                v-html="link.label"
                            />
                        </template>
                    </div>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>
