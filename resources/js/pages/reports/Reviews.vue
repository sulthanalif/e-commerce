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
import { Download, FileSpreadsheet, Search, Star, X } from 'lucide-vue-next';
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
        avg_rating: number;
        approved: number;
        rating_dist: Record<string, number>;
    };
    filters: Record<string, string>;
    products: { id: string; name: string }[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Laporan', href: '#' },
    { title: 'Ulasan Produk', href: '/reports/reviews' },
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
    router.get(route('reports.reviews'), buildParams(), {
        preserveScroll: true,
    });
}
function clearFilter() {
    form.value = {};
    router.get(route('reports.reviews'), {});
}
function exportUrl(format: 'csv' | 'excel') {
    const params = new URLSearchParams({ ...buildParams(), format }).toString();
    return route('reports.reviews.export') + '?' + params;
}
</script>

<template>
    <Head title="Laporan Ulasan Produk" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex-1 space-y-6 p-6 pt-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-2xl font-bold">Laporan Ulasan Produk</h2>
                    <p class="text-sm text-muted-foreground">
                        Rating dan review dari pelanggan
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
                            <label class="text-xs font-medium">Rating</label>
                            <Select
                                :model-value="form.rating || '_all'"
                                @update:model-value="
                                    (v) => (form.rating = v === '_all' ? '' : v)
                                "
                            >
                                <SelectTrigger class="w-full"
                                    ><SelectValue placeholder="Semua Rating"
                                /></SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="_all"
                                        >Semua Rating</SelectItem
                                    >
                                    <SelectItem
                                        v-for="r in [5, 4, 3, 2, 1]"
                                        :key="r"
                                        :value="String(r)"
                                        >{{ r }} Bintang</SelectItem
                                    >
                                </SelectContent>
                            </Select>
                        </div>
                        <div class="flex flex-col gap-1">
                            <label class="text-xs font-medium">Produk</label>
                            <Select
                                :model-value="String(form.product_id || '_all')"
                                @update:model-value="
                                    (v) =>
                                        (form.product_id =
                                            v === '_all' ? '' : v)
                                "
                            >
                                <SelectTrigger class="w-full"
                                    ><SelectValue placeholder="Semua Produk"
                                /></SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="_all"
                                        >Semua Produk</SelectItem
                                    >
                                    <SelectItem
                                        v-for="p in products"
                                        :key="p.id"
                                        :value="String(p.id)"
                                        >{{ p.name }}</SelectItem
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
                            >Total Ulasan</CardTitle
                        ></CardHeader
                    ><CardContent
                        ><div class="text-2xl font-bold">
                            {{ summary.total }}
                        </div></CardContent
                    ></Card
                >
                <Card>
                    <CardHeader class="pb-2"
                        ><CardTitle class="text-sm"
                            >Rata-rata Rating</CardTitle
                        ></CardHeader
                    >
                    <CardContent>
                        <div class="flex items-center gap-2">
                            <div class="text-2xl font-bold">
                                {{ summary.avg_rating }}
                            </div>
                            <Star
                                class="h-5 w-5 fill-yellow-400 text-yellow-400"
                            />
                        </div>
                    </CardContent>
                </Card>
                <Card>
                    <CardHeader class="pb-2"
                        ><CardTitle class="text-sm"
                            >Distribusi Bintang</CardTitle
                        ></CardHeader
                    >
                    <CardContent>
                        <div class="flex gap-1">
                            <div
                                v-for="star in [5, 4, 3, 2, 1]"
                                :key="star"
                                class="flex flex-col items-center text-xs"
                            >
                                <span class="font-bold">{{
                                    summary.rating_dist[star] ?? 0
                                }}</span>
                                <span class="text-yellow-500">★{{ star }}</span>
                            </div>
                        </div>
                    </CardContent>
                </Card>
                <Card
                    ><CardHeader class="pb-2"
                        ><CardTitle class="text-sm"
                            >Disetujui</CardTitle
                        ></CardHeader
                    ><CardContent
                        ><div class="text-2xl font-bold text-green-600">
                            {{ summary.approved }}
                        </div></CardContent
                    ></Card
                >
            </div>

            <Card>
                <CardContent class="p-0">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Produk</TableHead>
                                <TableHead>Pengulas</TableHead>
                                <TableHead>Email</TableHead>
                                <TableHead>Rating</TableHead>
                                <TableHead>Ulasan</TableHead>
                                <TableHead>Disetujui</TableHead>
                                <TableHead>Tanggal</TableHead>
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
                                <TableCell class="text-sm font-medium">{{
                                    r.product_name
                                }}</TableCell>
                                <TableCell>{{ r.reviewer }}</TableCell>
                                <TableCell
                                    class="text-xs text-muted-foreground"
                                    >{{ r.email }}</TableCell
                                >
                                <TableCell>
                                    <div class="flex items-center gap-0.5">
                                        <Star
                                            v-for="s in r.rating"
                                            :key="s"
                                            class="h-3.5 w-3.5 fill-yellow-400 text-yellow-400"
                                        />
                                        <Star
                                            v-for="s in 5 - r.rating"
                                            :key="'e' + s"
                                            class="h-3.5 w-3.5 text-muted-foreground/30"
                                        />
                                    </div>
                                </TableCell>
                                <TableCell class="max-w-[200px] text-xs">
                                    <p class="line-clamp-2">{{ r.body }}</p>
                                </TableCell>
                                <TableCell>
                                    <Badge
                                        :variant="
                                            r.is_approved
                                                ? 'default'
                                                : 'outline'
                                        "
                                        class="text-xs"
                                        >{{
                                            r.is_approved ? 'Ya' : 'Belum'
                                        }}</Badge
                                    >
                                </TableCell>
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
