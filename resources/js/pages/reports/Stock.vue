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
import { Download, Search, X, FileSpreadsheet } from 'lucide-vue-next';

const props = defineProps<{
    rows: { data: any[]; links: any[]; current_page: number; last_page: number; per_page: number; from: number; to: number; total: number };
    summary: { total_sku: number; total_stock_value: number; low_stock_count: number; out_of_stock: number };
    filters: Record<string, any>;
    categories: { id: string; name: string }[];
    brands: { id: string; name: string }[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Laporan', href: '#' },
    { title: 'Stok Produk', href: '/reports/stock' },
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

function applyFilter() { router.get(route('reports.stock'), buildParams(), { preserveScroll: true }); }
function clearFilter() { form.value = { low_stock_threshold: 5 }; router.get(route('reports.stock'), {}); }
function formatRp(val: number) {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val);
}
function exportUrl(format: 'csv' | 'excel') {
    const params = new URLSearchParams({ ...buildParams(), format }).toString();
    return route('reports.stock.export') + '?' + params;
}

const statusVariant: Record<string, any> = {
    normal: 'default',
    rendah: 'secondary',
    habis: 'destructive',
};
const statusLabel: Record<string, string> = {
    normal: 'Normal',
    rendah: 'Stok Rendah',
    habis: 'Habis',
};
</script>

<template>
    <Head title="Laporan Stok Produk" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex-1 space-y-6 p-6 pt-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-2xl font-bold">Laporan Stok Produk</h2>
                    <p class="text-sm text-muted-foreground">Kondisi stok semua SKU aktif</p>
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
                            <label class="text-xs font-medium">Kategori</label>
                            <Select :model-value="String(form.category_id || '_all')" @update:model-value="(v) => form.category_id = v === '_all' ? '' : v">
                                <SelectTrigger class="w-full"><SelectValue placeholder="Semua Kategori" /></SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="_all">Semua Kategori</SelectItem>
                                    <SelectItem v-for="c in categories" :key="c.id" :value="String(c.id)">{{ c.name }}</SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                        <div class="flex flex-col gap-1">
                            <label class="text-xs font-medium">Brand</label>
                            <Select :model-value="String(form.brand_id || '_all')" @update:model-value="(v) => form.brand_id = v === '_all' ? '' : v">
                                <SelectTrigger class="w-full"><SelectValue placeholder="Semua Brand" /></SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="_all">Semua Brand</SelectItem>
                                    <SelectItem v-for="b in brands" :key="b.id" :value="String(b.id)">{{ b.name }}</SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                        <div class="flex flex-col gap-1">
                            <label class="text-xs font-medium">Threshold Stok Rendah</label>
                            <input type="number" v-model="form.low_stock_threshold" min="1" class="border rounded px-2 py-1.5 text-sm h-9 bg-background" />
                        </div>
                        <div class="flex items-end gap-2 col-span-2">
                            <Button size="sm" @click="applyFilter"><Search class="mr-1 h-3 w-3" /> Filter</Button>
                            <Button size="sm" variant="ghost" @click="clearFilter"><X class="h-3 w-3" /></Button>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                <Card><CardHeader class="pb-2"><CardTitle class="text-sm">Total SKU Aktif</CardTitle></CardHeader><CardContent><div class="text-2xl font-bold">{{ summary.total_sku }}</div></CardContent></Card>
                <Card><CardHeader class="pb-2"><CardTitle class="text-sm">Nilai Total Stok</CardTitle></CardHeader><CardContent><div class="text-2xl font-bold text-primary">{{ formatRp(summary.total_stock_value) }}</div></CardContent></Card>
                <Card><CardHeader class="pb-2"><CardTitle class="text-sm">Stok Rendah</CardTitle></CardHeader><CardContent><div class="text-2xl font-bold text-yellow-600">{{ summary.low_stock_count }}</div></CardContent></Card>
                <Card><CardHeader class="pb-2"><CardTitle class="text-sm">Stok Habis</CardTitle></CardHeader><CardContent><div class="text-2xl font-bold text-destructive">{{ summary.out_of_stock }}</div></CardContent></Card>
            </div>

            <Card>
                <CardContent class="p-0">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Produk</TableHead>
                                <TableHead>SKU Code</TableHead>
                                <TableHead>Kategori</TableHead>
                                <TableHead>Brand</TableHead>
                                <TableHead class="text-right">Stok</TableHead>
                                <TableHead class="text-right">Harga Jual</TableHead>
                                <TableHead class="text-right">Nilai Stok</TableHead>
                                <TableHead>Status</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow v-if="!rows.data.length">
                                <TableCell colspan="8" class="text-center py-8 text-muted-foreground">Tidak ada data</TableCell>
                            </TableRow>
                            <TableRow v-for="r in rows.data" :key="r.sku_id"
                                :class="{ 'bg-red-50/40': r.stock_status === 'habis', 'bg-yellow-50/40': r.stock_status === 'rendah' }">
                                <TableCell class="font-medium">{{ r.product_name }}</TableCell>
                                <TableCell class="font-mono text-xs">{{ r.sku_code }}</TableCell>
                                <TableCell class="text-xs">{{ r.category ?? '-' }}</TableCell>
                                <TableCell class="text-xs">{{ r.brand ?? '-' }}</TableCell>
                                <TableCell :class="['text-right font-bold', r.stock_status === 'habis' ? 'text-destructive' : r.stock_status === 'rendah' ? 'text-yellow-600' : '']">
                                    {{ r.stock }}
                                </TableCell>
                                <TableCell class="text-right text-xs">{{ formatRp(r.price) }}</TableCell>
                                <TableCell class="text-right text-xs font-semibold">{{ formatRp(r.stock_value) }}</TableCell>
                                <TableCell>
                                    <Badge :variant="statusVariant[r.stock_status]" class="text-xs">{{ statusLabel[r.stock_status] }}</Badge>
                                </TableCell>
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
