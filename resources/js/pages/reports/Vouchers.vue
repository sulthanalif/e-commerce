<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { ref, watch } from 'vue';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import DatePicker from '@/components/ui/date-picker/DatePicker.vue';
import { Download, Search, X, FileSpreadsheet } from 'lucide-vue-next';

const props = defineProps<{
    rows: { data: any[]; links: any[]; current_page: number; last_page: number; per_page: number; from: number; to: number; total: number };
    summary: { total_usages: number; total_discount: number; unique_vouchers: number; most_used: string };
    filters: Record<string, string>;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Laporan', href: '#' },
    { title: 'Voucher', href: '/reports/vouchers' },
];

const form = ref<Record<string, any>>({ ...props.filters });

watch(() => props.filters, (newFilters) => {
    form.value = { ...newFilters };
});

function buildParams() {
    return Object.fromEntries(
        Object.entries(form.value).filter(([, v]) => v !== undefined && v !== null && v !== '' && v !== '_all')
    );
}

function applyFilter() { router.get(route('reports.vouchers'), buildParams(), { preserveScroll: true }); }
function clearFilter() { form.value = {}; router.get(route('reports.vouchers'), {}); }
function formatRp(val: number) {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val);
}
function exportUrl(format: 'csv' | 'excel') {
    const params = new URLSearchParams({ ...buildParams(), format }).toString();
    return route('reports.vouchers.export') + '?' + params;
}
</script>

<template>
    <Head title="Laporan Voucher" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex-1 space-y-6 p-6 pt-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-2xl font-bold">Laporan Voucher</h2>
                    <p class="text-sm text-muted-foreground">Efektivitas dan penggunaan voucher</p>
                </div>
                <div class="flex items-center gap-2">
                    <a :href="exportUrl('csv')"><Button variant="outline" size="sm"><Download class="mr-2 h-4 w-4" /> Export CSV</Button></a>
                    <a :href="exportUrl('excel')"><Button variant="outline" size="sm" class="text-green-700 border-green-300 hover:bg-green-50"><FileSpreadsheet class="mr-2 h-4 w-4" /> Export Excel</Button></a>
                </div>
            </div>

            <Card>
                <CardContent class="pt-4">
                    <div class="grid gap-3 md:grid-cols-2 lg:grid-cols-5">
                        <div class="flex flex-col gap-1">
                            <label class="text-xs font-medium">Dari Tanggal</label>
                            <DatePicker v-model="form.date_from" placeholder="Dari tanggal..." />
                        </div>
                        <div class="flex flex-col gap-1">
                            <label class="text-xs font-medium">Sampai Tanggal</label>
                            <DatePicker v-model="form.date_to" placeholder="Sampai tanggal..." />
                        </div>
                        <div class="flex flex-col gap-1">
                            <label class="text-xs font-medium">Jenis Voucher</label>
                            <Select :model-value="form.type || '_all'" @update:model-value="(v) => form.type = v === '_all' ? '' : v">
                                <SelectTrigger class="w-full"><SelectValue placeholder="Semua Jenis" /></SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="_all">Semua Jenis</SelectItem>
                                    <SelectItem value="product_discount">Diskon Produk</SelectItem>
                                    <SelectItem value="shipping_discount">Diskon Ongkir</SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                        <div class="flex flex-col gap-1">
                            <label class="text-xs font-medium">Tipe Diskon</label>
                            <Select :model-value="form.discount_type || '_all'" @update:model-value="(v) => form.discount_type = v === '_all' ? '' : v">
                                <SelectTrigger class="w-full"><SelectValue placeholder="Semua Tipe" /></SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="_all">Semua Tipe</SelectItem>
                                    <SelectItem value="percentage">Persentase</SelectItem>
                                    <SelectItem value="fixed">Nominal Tetap</SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                        <div class="flex items-end gap-2">
                            <Button size="sm" @click="applyFilter"><Search class="mr-1 h-3 w-3" /> Filter</Button>
                            <Button size="sm" variant="ghost" @click="clearFilter"><X class="h-3 w-3" /></Button>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                <Card><CardHeader class="pb-2"><CardTitle class="text-sm">Total Penggunaan</CardTitle></CardHeader><CardContent><div class="text-2xl font-bold">{{ summary.total_usages }}</div></CardContent></Card>
                <Card><CardHeader class="pb-2"><CardTitle class="text-sm">Total Diskon Diberikan</CardTitle></CardHeader><CardContent><div class="text-2xl font-bold text-primary">{{ formatRp(summary.total_discount) }}</div></CardContent></Card>
                <Card><CardHeader class="pb-2"><CardTitle class="text-sm">Voucher Unik Dipakai</CardTitle></CardHeader><CardContent><div class="text-2xl font-bold">{{ summary.unique_vouchers }}</div></CardContent></Card>
                <Card><CardHeader class="pb-2"><CardTitle class="text-sm">Paling Banyak Dipakai</CardTitle></CardHeader><CardContent><div class="text-xl font-bold font-mono">{{ summary.most_used }}</div></CardContent></Card>
            </div>

            <Card>
                <CardContent class="p-0">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Kode</TableHead>
                                <TableHead>Nama Voucher</TableHead>
                                <TableHead>Jenis</TableHead>
                                <TableHead>Tipe Diskon</TableHead>
                                <TableHead>Nilai Diskon</TableHead>
                                <TableHead class="text-right">Dipakai</TableHead>
                                <TableHead class="text-right">Total Diskon</TableHead>
                                <TableHead class="text-right">Rata-rata Diskon</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow v-if="!rows.data.length">
                                <TableCell colspan="8" class="text-center py-8 text-muted-foreground">Tidak ada data</TableCell>
                            </TableRow>
                            <TableRow v-for="r in rows.data" :key="r.code">
                                <TableCell class="font-mono font-bold text-xs">{{ r.code }}</TableCell>
                                <TableCell>{{ r.name }}</TableCell>
                                <TableCell>
                                    <Badge variant="outline" class="text-xs">
                                        {{ r.type === 'product_discount' ? 'Diskon Produk' : 'Diskon Ongkir' }}
                                    </Badge>
                                </TableCell>
                                <TableCell class="text-xs capitalize">{{ r.discount_type }}</TableCell>
                                <TableCell class="text-xs">
                                    {{ r.discount_type === 'percentage' ? r.discount_value + '%' : formatRp(r.discount_value) }}
                                </TableCell>
                                <TableCell class="text-right font-bold">{{ r.usage_count }}x</TableCell>
                                <TableCell class="text-right text-primary font-semibold">{{ formatRp(r.total_discount) }}</TableCell>
                                <TableCell class="text-right text-xs">{{ formatRp(r.avg_discount) }}</TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                    <div v-if="rows.last_page > 1" class="flex items-center justify-between px-4 py-3 border-t text-sm">
                        <span class="text-muted-foreground">Menampilkan {{ rows.from ?? 0 }}–{{ rows.to ?? 0 }} dari {{ rows.total }} data</span>
                        <div class="flex gap-1 flex-wrap">
                            <template v-for="link in rows.links" :key="link.label">
                                <button v-if="link.url" @click="router.get(link.url, {}, { preserveScroll: true })"
                                    :class="['inline-flex items-center justify-center rounded-md border px-2 h-8 text-xs font-medium transition-colors', link.active ? 'bg-primary text-primary-foreground border-primary' : 'border-input bg-background hover:bg-accent']"
                                    v-html="link.label" />
                                <span v-else class="inline-flex items-center justify-center rounded-md border border-input px-2 h-8 text-xs font-medium opacity-50 cursor-not-allowed" v-html="link.label" />
                            </template>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>
