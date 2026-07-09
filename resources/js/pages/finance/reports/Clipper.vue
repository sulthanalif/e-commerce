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
    summary: {
        total_submissions: number;
        total_views: number;
        total_payment: number;
    };
    rows: any;
    filters: Record<string, string>;
    baseRoute: string;
    parentCrumb: { title: string; href: string };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: props.parentCrumb.title, href: props.parentCrumb.href },
    { title: 'Laporan Clipper', href: route(`${props.baseRoute}.clipper`) },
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
    router.get(route(`${props.baseRoute}.clipper`), buildParams(), {
        preserveState: true,
    });
}
function reset() {
    form.value = {};
    router.get(
        route(`${props.baseRoute}.clipper`),
        {},
        { preserveState: true },
    );
}
function doExport() {
    window.location.href = route(`${props.baseRoute}.export`, {
        type: 'clipper',
        ...buildParams(),
    });
}

function rupiah(n: number) {
    return 'Rp ' + Number(n ?? 0).toLocaleString('id-ID');
}
function num(n: number) {
    return Number(n ?? 0).toLocaleString('id-ID');
}
</script>

<template>
    <Head title="Laporan Clipper" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-6 p-6">
            <div class="flex items-center justify-between">
                <h1 class="text-xl font-semibold">Laporan Clipper</h1>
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
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <Card>
                    <CardHeader class="pb-1"
                        ><CardTitle class="text-sm font-medium text-gray-500"
                            >Total Submission Dibayar</CardTitle
                        ></CardHeader
                    >
                    <CardContent
                        ><p class="text-2xl font-bold">
                            {{ summary.total_submissions }}
                        </p></CardContent
                    >
                </Card>
                <Card>
                    <CardHeader class="pb-1"
                        ><CardTitle class="text-sm font-medium text-gray-500"
                            >Total Views</CardTitle
                        ></CardHeader
                    >
                    <CardContent
                        ><p class="text-2xl font-bold">
                            {{ num(summary.total_views) }}
                        </p></CardContent
                    >
                </Card>
                <Card>
                    <CardHeader class="pb-1"
                        ><CardTitle class="text-sm font-medium text-gray-500"
                            >Total Pembayaran</CardTitle
                        ></CardHeader
                    >
                    <CardContent
                        ><p class="text-2xl font-bold">
                            {{ rupiah(summary.total_payment) }}
                        </p></CardContent
                    >
                </Card>
            </div>

            <!-- Table -->
            <Card>
                <CardHeader
                    ><CardTitle class="text-base"
                        >Detail Pembayaran Clipper</CardTitle
                    ></CardHeader
                >
                <CardContent class="p-0">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Clipper</TableHead>
                                <TableHead>Video</TableHead>
                                <TableHead class="text-right">Views</TableHead>
                                <TableHead class="text-right"
                                    >Rate / 1000</TableHead
                                >
                                <TableHead class="text-right"
                                    >Pembayaran</TableHead
                                >
                                <TableHead>Status</TableHead>
                                <TableHead>Tanggal</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow
                                v-if="
                                    rows.data?.length === 0 || rows.length === 0
                                "
                            >
                                <TableCell
                                    colspan="7"
                                    class="py-8 text-center text-gray-400"
                                    >Tidak ada data</TableCell
                                >
                            </TableRow>
                            <TableRow
                                v-for="row in rows.data ?? rows"
                                :key="row.id"
                            >
                                <TableCell class="font-medium">{{
                                    row.clipper_name ??
                                    row.affiliate?.user?.name ??
                                    '-'
                                }}</TableCell>
                                <TableCell class="max-w-xs truncate text-xs">
                                    <a
                                        v-if="row.video_url"
                                        :href="row.video_url"
                                        target="_blank"
                                        class="text-blue-600 hover:underline"
                                        >{{ row.video_url }}</a
                                    >
                                    <span v-else class="text-gray-400">-</span>
                                </TableCell>
                                <TableCell class="text-right">{{
                                    num(row.view_count ?? 0)
                                }}</TableCell>
                                <TableCell class="text-right">{{
                                    rupiah(row.rate_per_thousand ?? 0)
                                }}</TableCell>
                                <TableCell class="text-right font-medium">{{
                                    rupiah(row.payment_amount ?? 0)
                                }}</TableCell>
                                <TableCell>
                                    <span
                                        :class="[
                                            'rounded-full px-2 py-0.5 text-xs font-medium',
                                            row.payment_status === 'paid'
                                                ? 'bg-green-100 text-green-700'
                                                : row.payment_status ===
                                                    'approved'
                                                  ? 'bg-blue-100 text-blue-700'
                                                  : row.payment_status ===
                                                      'pending'
                                                    ? 'bg-yellow-100 text-yellow-700'
                                                    : 'bg-gray-100 text-gray-600',
                                        ]"
                                        >{{ row.payment_status }}</span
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
                    <div v-if="rows.links" class="flex justify-end gap-1 p-4">
                        <template v-for="link in rows.links" :key="link.label">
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
