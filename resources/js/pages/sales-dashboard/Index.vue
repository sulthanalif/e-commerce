<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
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
import { Head, Link } from '@inertiajs/vue3';
import {
    AlertCircle,
    ArrowRight,
    Clock,
    DollarSign,
    ShoppingCart,
} from 'lucide-vue-next';

interface OrderRow {
    id: string;
    order_number: string;
    status: string;
    status_label: string;
    grand_total: number;
    payment_method: string | null;
    receiver_name: string | null;
    user: { name: string; email: string } | null;
    guest_email: string | null;
    created_at: string;
}

const props = defineProps<{
    myStats: {
        totalOrders: number;
        monthOrders: number;
        monthRevenue: number;
        lastMonthRevenue: number;
        pendingOrders: number;
    };
    myOrderCounts: Record<string, number>;
    myRecentOrders: OrderRow[];
    myReviewingOrders: OrderRow[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard Sales', href: '/sales-dashboard' },
];

const fmt = (n: number) =>
    new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(n);
const customer = (o: OrderRow) =>
    o.user?.name ?? o.guest_email ?? o.receiver_name ?? '-';

const statusVariant: Record<
    string,
    'default' | 'secondary' | 'destructive' | 'outline'
> = {
    pending: 'outline',
    reviewing: 'secondary',
    paid: 'default',
    processing: 'default',
    shipping: 'default',
    completed: 'default',
    cancelled: 'destructive',
};
const statusColors: Record<string, string> = {
    pending: 'text-yellow-600',
    reviewing: 'text-blue-600',
    paid: 'text-green-600',
    processing: 'text-purple-600',
    shipping: 'text-indigo-600',
    completed: 'text-emerald-600',
    cancelled: 'text-red-600',
};
</script>

<template>
    <Head title="Dashboard Sales" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex-1 space-y-6 p-6 pt-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-3xl font-bold tracking-tight">
                        Dashboard Sales
                    </h2>
                    <p class="mt-1 text-sm text-muted-foreground italic">
                        Pesanan yang kamu tangani.
                    </p>
                </div>
                <Link :href="route('sales-dashboard.orders.index')">
                    <Button size="sm">
                        <ShoppingCart class="mr-2 h-4 w-4" /> Semua Pesanan
                    </Button>
                </Link>
            </div>

            <!-- KPI -->
            <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                <Card>
                    <CardHeader
                        class="flex flex-row items-center justify-between pb-2"
                    >
                        <CardTitle class="text-sm font-medium"
                            >Total Order Saya</CardTitle
                        >
                        <ShoppingCart class="h-4 w-4 text-muted-foreground" />
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold">
                            {{ myStats.totalOrders }}
                        </div>
                        <p class="text-xs text-muted-foreground">
                            {{ myStats.monthOrders }} order bulan ini
                        </p>
                    </CardContent>
                </Card>
                <Card>
                    <CardHeader
                        class="flex flex-row items-center justify-between pb-2"
                    >
                        <CardTitle class="text-sm font-medium"
                            >Revenue Bulan Ini</CardTitle
                        >
                        <DollarSign class="h-4 w-4 text-muted-foreground" />
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold text-primary">
                            {{ fmt(myStats.monthRevenue) }}
                        </div>
                        <p class="text-xs text-muted-foreground">
                            vs {{ fmt(myStats.lastMonthRevenue) }} bulan lalu
                        </p>
                    </CardContent>
                </Card>
                <Card>
                    <CardHeader
                        class="flex flex-row items-center justify-between pb-2"
                    >
                        <CardTitle class="text-sm font-medium"
                            >Order Pending</CardTitle
                        >
                        <Clock class="h-4 w-4 text-yellow-500" />
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold text-yellow-600">
                            {{ myStats.pendingOrders }}
                        </div>
                        <p class="text-xs text-muted-foreground">
                            menunggu pembayaran pelanggan
                        </p>
                    </CardContent>
                </Card>
                <Card>
                    <CardHeader
                        class="flex flex-row items-center justify-between pb-2"
                    >
                        <CardTitle class="text-sm font-medium"
                            >Butuh Tindakan</CardTitle
                        >
                        <AlertCircle class="h-4 w-4 text-orange-500" />
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold text-orange-600">
                            {{ myOrderCounts['reviewing'] ?? 0 }}
                        </div>
                        <p class="text-xs text-muted-foreground">
                            bukti bayar perlu dikonfirmasi
                        </p>
                    </CardContent>
                </Card>
            </div>

            <!-- Status Breakdown -->
            <Card>
                <CardHeader>
                    <CardTitle class="text-base">Status Order Saya</CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="flex flex-wrap gap-3">
                        <div
                            v-for="(label, key) in {
                                pending: 'Menunggu Bayar',
                                reviewing: 'Ditinjau',
                                paid: 'Bayar Dikonfirmasi',
                                processing: 'Diproses',
                                shipping: 'Dikirim',
                                completed: 'Selesai',
                                cancelled: 'Dibatalkan',
                            }"
                            :key="key"
                            class="flex min-w-[130px] items-center gap-2 rounded-lg border px-3 py-2"
                        >
                            <span
                                :class="[
                                    'text-xl font-bold',
                                    statusColors[key],
                                ]"
                                >{{ myOrderCounts[key] ?? 0 }}</span
                            >
                            <span
                                class="text-xs leading-tight text-muted-foreground"
                                >{{ label }}</span
                            >
                        </div>
                    </div>
                </CardContent>
            </Card>

            <!-- Perlu Konfirmasi -->
            <Card v-if="myReviewingOrders.length">
                <CardHeader>
                    <CardTitle class="flex items-center gap-2 text-base">
                        <AlertCircle class="h-4 w-4 text-yellow-500" />
                        Perlu Konfirmasi Pembayaran
                    </CardTitle>
                    <CardDescription
                        >Bukti transfer manual yang menunggu
                        verifikasi</CardDescription
                    >
                </CardHeader>
                <CardContent class="p-0">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>No. Order</TableHead>
                                <TableHead>Pelanggan</TableHead>
                                <TableHead>Total</TableHead>
                                <TableHead>Waktu</TableHead>
                                <TableHead></TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow
                                v-for="o in myReviewingOrders"
                                :key="o.id"
                            >
                                <TableCell class="font-mono text-xs">{{
                                    o.order_number
                                }}</TableCell>
                                <TableCell>{{ customer(o) }}</TableCell>
                                <TableCell class="font-semibold text-primary">{{
                                    fmt(o.grand_total)
                                }}</TableCell>
                                <TableCell
                                    class="text-xs text-muted-foreground"
                                    >{{ o.created_at }}</TableCell
                                >
                                <TableCell>
                                    <Link
                                        :href="
                                            route(
                                                'sales-dashboard.orders.show',
                                                o.id,
                                            )
                                        "
                                    >
                                        <Button variant="outline" size="sm"
                                            >Tinjau</Button
                                        >
                                    </Link>
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                </CardContent>
            </Card>

            <!-- Order Terbaru -->
            <Card>
                <CardHeader class="flex flex-row items-center justify-between">
                    <div>
                        <CardTitle class="text-base"
                            >Order Saya Terbaru</CardTitle
                        >
                        <CardDescription
                            >10 pesanan terakhir yang kamu
                            tangani</CardDescription
                        >
                    </div>
                    <Link :href="route('sales-dashboard.orders.index')">
                        <Button variant="ghost" size="sm"
                            >Lihat Semua <ArrowRight class="ml-1 h-3 w-3"
                        /></Button>
                    </Link>
                </CardHeader>
                <CardContent class="p-0">
                    <Table v-if="myRecentOrders.length">
                        <TableHeader>
                            <TableRow>
                                <TableHead>No. Order</TableHead>
                                <TableHead>Pelanggan</TableHead>
                                <TableHead>Total</TableHead>
                                <TableHead>Status</TableHead>
                                <TableHead>Waktu</TableHead>
                                <TableHead></TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow v-for="o in myRecentOrders" :key="o.id">
                                <TableCell class="font-mono text-xs">{{
                                    o.order_number
                                }}</TableCell>
                                <TableCell>{{ customer(o) }}</TableCell>
                                <TableCell class="font-semibold">{{
                                    fmt(o.grand_total)
                                }}</TableCell>
                                <TableCell>
                                    <Badge
                                        :variant="
                                            statusVariant[o.status] ?? 'outline'
                                        "
                                        class="text-xs"
                                        >{{ o.status_label }}</Badge
                                    >
                                </TableCell>
                                <TableCell
                                    class="text-xs text-muted-foreground"
                                    >{{ o.created_at }}</TableCell
                                >
                                <TableCell>
                                    <Link
                                        :href="
                                            route(
                                                'sales-dashboard.orders.show',
                                                o.id,
                                            )
                                        "
                                    >
                                        <Button variant="outline" size="sm"
                                            >Detail</Button
                                        >
                                    </Link>
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                    <div
                        v-else
                        class="p-6 text-center text-sm text-muted-foreground"
                    >
                        Belum ada order yang kamu tangani.
                    </div>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>
