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
        total: number;
        status_counts: Record<string, number>;
        top_position: string;
    };
    filters: Record<string, string>;
    jobPostings: { id: string; title: string }[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Laporan', href: '#' },
    { title: 'Lamaran Kerja', href: '/reports/applications' },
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
            ([, v]) =>
                v !== undefined && v !== null && v !== '' && v !== '_all',
        ),
    );
}

function applyFilter() {
    router.get(route('reports.applications'), buildParams(), {
        preserveScroll: true,
    });
}
function clearFilter() {
    form.value = {};
    router.get(route('reports.applications'), {});
}
function exportUrl(format: 'csv' | 'excel') {
    const params = new URLSearchParams({ ...buildParams(), format }).toString();
    return route('reports.applications.export') + '?' + params;
}

const statusColors: Record<string, any> = {
    pending: 'outline',
    reviewed: 'secondary',
    interview: 'default',
    accepted: 'default',
    rejected: 'destructive',
};
</script>

<template>
    <Head title="Laporan Lamaran Kerja" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex-1 space-y-6 p-6 pt-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-2xl font-bold">Laporan Lamaran Kerja</h2>
                    <p class="text-sm text-muted-foreground">
                        Rekap pelamar berdasarkan posisi dan status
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
                    <div class="grid gap-3 md:grid-cols-2 lg:grid-cols-5">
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
                                    <SelectItem value="pending"
                                        >Pending</SelectItem
                                    >
                                    <SelectItem value="reviewed"
                                        >Ditinjau</SelectItem
                                    >
                                    <SelectItem value="interview"
                                        >Interview</SelectItem
                                    >
                                    <SelectItem value="accepted"
                                        >Diterima</SelectItem
                                    >
                                    <SelectItem value="rejected"
                                        >Ditolak</SelectItem
                                    >
                                </SelectContent>
                            </Select>
                        </div>
                        <div class="flex flex-col gap-1">
                            <label class="text-xs font-medium">Posisi</label>
                            <Select
                                :model-value="
                                    String(form.job_posting_id || '_all')
                                "
                                @update:model-value="
                                    (v) =>
                                        (form.job_posting_id =
                                            v === '_all' ? '' : v)
                                "
                            >
                                <SelectTrigger class="w-full"
                                    ><SelectValue placeholder="Semua Posisi"
                                /></SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="_all"
                                        >Semua Posisi</SelectItem
                                    >
                                    <SelectItem
                                        v-for="j in jobPostings"
                                        :key="j.id"
                                        :value="String(j.id)"
                                        >{{ j.title }}</SelectItem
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

            <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                <Card
                    ><CardHeader class="pb-2"
                        ><CardTitle class="text-sm"
                            >Total Pelamar</CardTitle
                        ></CardHeader
                    ><CardContent
                        ><div class="text-2xl font-bold">
                            {{ summary.total }}
                        </div></CardContent
                    ></Card
                >
                <Card
                    ><CardHeader class="pb-2"
                        ><CardTitle class="text-sm"
                            >Posisi Terbanyak</CardTitle
                        ></CardHeader
                    ><CardContent
                        ><div class="truncate text-base font-bold">
                            {{ summary.top_position }}
                        </div></CardContent
                    ></Card
                >
                <Card>
                    <CardHeader class="pb-2"
                        ><CardTitle class="text-sm"
                            >Per Status</CardTitle
                        ></CardHeader
                    >
                    <CardContent>
                        <div class="flex flex-wrap gap-1">
                            <Badge
                                v-for="(count, status) in summary.status_counts"
                                :key="status"
                                variant="outline"
                                class="text-xs"
                            >
                                {{ status }}: {{ count }}
                            </Badge>
                        </div>
                    </CardContent>
                </Card>
                <Card
                    ><CardHeader class="pb-2"
                        ><CardTitle class="text-sm"
                            >Diterima</CardTitle
                        ></CardHeader
                    ><CardContent
                        ><div class="text-2xl font-bold text-green-600">
                            {{ summary.status_counts['accepted'] ?? 0 }}
                        </div></CardContent
                    ></Card
                >
            </div>

            <Card>
                <CardContent class="p-0">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Nama</TableHead>
                                <TableHead>Email</TableHead>
                                <TableHead>Telepon</TableHead>
                                <TableHead>Posisi</TableHead>
                                <TableHead>Kategori</TableHead>
                                <TableHead>Status</TableHead>
                                <TableHead>Tanggal Daftar</TableHead>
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
                                <TableCell class="font-medium">{{
                                    r.name
                                }}</TableCell>
                                <TableCell
                                    class="text-xs text-muted-foreground"
                                    >{{ r.email }}</TableCell
                                >
                                <TableCell class="text-xs">{{
                                    r.phone ?? '-'
                                }}</TableCell>
                                <TableCell class="text-sm">{{
                                    r.position
                                }}</TableCell>
                                <TableCell
                                    class="text-xs text-muted-foreground"
                                    >{{ r.category ?? '-' }}</TableCell
                                >
                                <TableCell
                                    ><Badge
                                        :variant="
                                            statusColors[r.status] ?? 'outline'
                                        "
                                        class="text-xs capitalize"
                                        >{{ r.status }}</Badge
                                    ></TableCell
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
