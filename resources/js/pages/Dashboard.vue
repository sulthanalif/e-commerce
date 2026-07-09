<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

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

import {
    AlertCircle,
    ArrowRight,
    CheckCircle2,
    Clock,
    DollarSign,
    Package,
    ShoppingCart,
    TrendingUp,
    Truck,
    Users,
} from 'lucide-vue-next';

// ── Props ──────────────────────────────────────────────────────────────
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
    shipper_order_id?: string | null;
    shipper_awb?: string | null;
    courier?: string | null;
    courier_service?: string | null;
    has_shipper?: boolean;
    deadline?: string;
    last_event?: { description: string; timestamp: string | null } | null;
}

interface MonthlyRevenue {
    month: number;
    total: number;
}

interface SalesPerf {
    id: string;
    name: string;
    email: string;
    order_count: number;
    month_revenue: number;
}

const props = defineProps<{
    role: string;
    // superadmin / admin
    revenue?: {
        today: number;
        thisMonth: number;
        thisYear: number;
        activeOrders: number;
    };
    orderCounts?: Record<string, number>;
    reviewingOrders?: OrderRow[];
    processingOrders?: OrderRow[];
    shippingOrders?: OrderRow[];
    expiringOrders?: OrderRow[];
    monthlyRevenue?: MonthlyRevenue[];
    salesPerformance?: SalesPerf[];
    recentOrders?: OrderRow[];
    // sales
    myStats?: {
        totalOrders: number;
        monthOrders: number;
        monthRevenue: number;
        lastMonthRevenue: number;
        pendingOrders: number;
    };
    myOrderCounts?: Record<string, number>;
    myRecentOrders?: OrderRow[];
    myReviewingOrders?: OrderRow[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
];

const isSuperadmin = computed(() => props.role === 'superadmin');
const isAdmin = computed(
    () => props.role !== 'superadmin' && props.role !== 'sales',
);
const isSales = computed(() => props.role === 'sales');

const page = usePage();
const authPermissions = computed(
    () =>
        ((page.props as any).auth?.permissions ?? {}) as Record<
            string,
            boolean
        >,
);
const canViewOrders = computed(
    () => isSuperadmin.value || !!authPermissions.value['order-page'],
);

// ── Helpers ────────────────────────────────────────────────────────────
const monthNames = [
    'Jan',
    'Feb',
    'Mar',
    'Apr',
    'Mei',
    'Jun',
    'Jul',
    'Agu',
    'Sep',
    'Okt',
    'Nov',
    'Des',
];

function formatRp(val: number): string {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(val);
}

function customerName(o: OrderRow): string {
    return o.user?.name ?? o.guest_email ?? o.receiver_name ?? '-';
}

const chartMax = computed(() => {
    if (!props.monthlyRevenue?.length) return 1;
    return Math.max(...props.monthlyRevenue.map((m) => m.total), 1);
});

function barHeight(total: number): string {
    return Math.max((total / chartMax.value) * 100, 2).toFixed(1) + '%';
}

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
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex-1 space-y-6 p-6 pt-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-3xl font-bold tracking-tight">Dashboard</h2>
                    <p class="mt-1 text-sm text-muted-foreground italic">
                        <span v-if="isSuperadmin"
                            >Ringkasan bisnis &amp; operasional seluruh
                            tim.</span
                        >
                        <span v-else-if="isAdmin"
                            >Tindakan operasional harian.</span
                        >
                        <span v-else-if="isSales"
                            >Pesanan yang kamu tangani.</span
                        >
                    </p>
                </div>
                <Link
                    v-if="canViewOrders"
                    :href="route('transactions.orders.index')"
                >
                    <Button size="sm">
                        <ShoppingCart class="mr-2 h-4 w-4" /> Semua Pesanan
                    </Button>
                </Link>
            </div>

            <!-- ═══════════════════════════════════════════════════════════ -->
            <!--  SUPERADMIN & ADMIN                                        -->
            <!-- ═══════════════════════════════════════════════════════════ -->
            <template v-if="isSuperadmin || isAdmin">
                <template v-if="canViewOrders">
                    <!-- KPI Cards -->
                    <div
                        class="grid gap-4 md:grid-cols-2 lg:grid-cols-4"
                        data-tour="dashboard-kpi"
                    >
                        <Card>
                            <CardHeader
                                class="flex flex-row items-center justify-between pb-2"
                            >
                                <CardTitle class="text-sm font-medium"
                                    >Pendapatan Hari Ini</CardTitle
                                >
                                <DollarSign
                                    class="h-4 w-4 text-muted-foreground"
                                />
                            </CardHeader>
                            <CardContent>
                                <div class="text-2xl font-bold text-primary">
                                    {{ formatRp(revenue?.today ?? 0) }}
                                </div>
                                <p class="text-xs text-muted-foreground">
                                    dari pesanan selesai
                                </p>
                            </CardContent>
                        </Card>
                        <Card>
                            <CardHeader
                                class="flex flex-row items-center justify-between pb-2"
                            >
                                <CardTitle class="text-sm font-medium"
                                    >Pendapatan Bulan Ini</CardTitle
                                >
                                <TrendingUp
                                    class="h-4 w-4 text-muted-foreground"
                                />
                            </CardHeader>
                            <CardContent>
                                <div class="text-2xl font-bold">
                                    {{ formatRp(revenue?.thisMonth ?? 0) }}
                                </div>
                                <p class="text-xs text-muted-foreground">
                                    akumulasi pesanan selesai
                                </p>
                            </CardContent>
                        </Card>
                        <Card>
                            <CardHeader
                                class="flex flex-row items-center justify-between pb-2"
                            >
                                <CardTitle class="text-sm font-medium"
                                    >Order Aktif</CardTitle
                                >
                                <Package
                                    class="h-4 w-4 text-muted-foreground"
                                />
                            </CardHeader>
                            <CardContent>
                                <div class="text-2xl font-bold">
                                    {{ revenue?.activeOrders ?? 0 }}
                                </div>
                                <p class="text-xs text-muted-foreground">
                                    belum selesai / dibatalkan
                                </p>
                            </CardContent>
                        </Card>
                        <Card>
                            <CardHeader
                                class="flex flex-row items-center justify-between pb-2"
                            >
                                <CardTitle class="text-sm font-medium"
                                    >Butuh Konfirmasi</CardTitle
                                >
                                <AlertCircle class="h-4 w-4 text-yellow-500" />
                            </CardHeader>
                            <CardContent>
                                <div class="text-2xl font-bold text-yellow-600">
                                    {{ orderCounts?.['reviewing'] ?? 0 }}
                                </div>
                                <p class="text-xs text-muted-foreground">
                                    bukti bayar menunggu verifikasi
                                </p>
                            </CardContent>
                        </Card>
                    </div>

                    <!-- Status Summary -->
                    <Card data-tour="dashboard-status-summary">
                        <CardHeader>
                            <CardTitle class="text-base"
                                >Ringkasan Status Pesanan</CardTitle
                            >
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
                                        >{{ orderCounts?.[key] ?? 0 }}</span
                                    >
                                    <span
                                        class="text-xs leading-tight text-muted-foreground"
                                        >{{ label }}</span
                                    >
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Perlu Konfirmasi Pembayaran -->
                    <Card
                        v-if="reviewingOrders && reviewingOrders.length"
                        data-tour="dashboard-reviewing-orders"
                    >
                        <CardHeader
                            class="flex flex-row items-center justify-between"
                        >
                            <div>
                                <CardTitle
                                    class="flex items-center gap-2 text-base"
                                >
                                    <AlertCircle
                                        class="h-4 w-4 text-yellow-500"
                                    />
                                    Perlu Konfirmasi Pembayaran
                                </CardTitle>
                                <CardDescription
                                    >Bukti transfer manual yang menunggu
                                    verifikasi admin</CardDescription
                                >
                            </div>
                            <Link
                                :href="
                                    route('transactions.orders.index', {
                                        status: 'reviewing',
                                    })
                                "
                            >
                                <Button variant="outline" size="sm"
                                    >Lihat Semua
                                    <ArrowRight class="ml-1 h-3 w-3"
                                /></Button>
                            </Link>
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
                                        v-for="o in reviewingOrders"
                                        :key="o.id"
                                    >
                                        <TableCell class="font-mono text-xs">{{
                                            o.order_number
                                        }}</TableCell>
                                        <TableCell>{{
                                            customerName(o)
                                        }}</TableCell>
                                        <TableCell
                                            class="font-semibold text-primary"
                                            >{{
                                                formatRp(o.grand_total)
                                            }}</TableCell
                                        >
                                        <TableCell
                                            class="text-xs text-muted-foreground"
                                            >{{ o.created_at }}</TableCell
                                        >
                                        <TableCell>
                                            <Link
                                                :href="
                                                    route(
                                                        'transactions.orders.show',
                                                        o.id,
                                                    )
                                                "
                                            >
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    >Tinjau</Button
                                                >
                                            </Link>
                                        </TableCell>
                                    </TableRow>
                                </TableBody>
                            </Table>
                        </CardContent>
                    </Card>

                    <!-- Segera Dijemput Shipper -->
                    <Card
                        v-if="processingOrders && processingOrders.length"
                        data-tour="dashboard-processing-orders"
                    >
                        <CardHeader
                            class="flex flex-row items-center justify-between"
                        >
                            <div>
                                <CardTitle
                                    class="flex items-center gap-2 text-base"
                                >
                                    <Truck class="h-4 w-4 text-purple-500" />
                                    Segera Dijemput Shipper
                                </CardTitle>
                                <CardDescription
                                    >Order berstatus "Diproses" — Shipper akan
                                    segera menjemput paket</CardDescription
                                >
                            </div>
                            <Link
                                :href="
                                    route('transactions.orders.index', {
                                        status: 'processing',
                                    })
                                "
                            >
                                <Button variant="outline" size="sm"
                                    >Lihat Semua
                                    <ArrowRight class="ml-1 h-3 w-3"
                                /></Button>
                            </Link>
                        </CardHeader>
                        <CardContent class="p-0">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>No. Order</TableHead>
                                        <TableHead>Penerima</TableHead>
                                        <TableHead>Kurir</TableHead>
                                        <TableHead>AWB</TableHead>
                                        <TableHead>Waktu</TableHead>
                                        <TableHead></TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    <TableRow
                                        v-for="o in processingOrders"
                                        :key="o.id"
                                    >
                                        <TableCell class="font-mono text-xs">{{
                                            o.order_number
                                        }}</TableCell>
                                        <TableCell>{{
                                            o.receiver_name ?? customerName(o)
                                        }}</TableCell>
                                        <TableCell>
                                            <span
                                                v-if="o.courier"
                                                class="text-xs font-medium uppercase"
                                                >{{ o.courier }}</span
                                            >
                                            <span
                                                v-if="o.courier_service"
                                                class="ml-1 text-xs text-muted-foreground"
                                                >({{ o.courier_service }})</span
                                            >
                                            <span
                                                v-if="!o.courier"
                                                class="text-xs text-muted-foreground"
                                                >-</span
                                            >
                                        </TableCell>
                                        <TableCell class="font-mono text-xs">
                                            <span v-if="o.shipper_awb">{{
                                                o.shipper_awb
                                            }}</span>
                                            <Badge
                                                v-else
                                                variant="outline"
                                                class="text-xs"
                                                >Belum ada AWB</Badge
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
                                                        'transactions.orders.show',
                                                        o.id,
                                                    )
                                                "
                                            >
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    >Detail</Button
                                                >
                                            </Link>
                                        </TableCell>
                                    </TableRow>
                                </TableBody>
                            </Table>
                        </CardContent>
                    </Card>

                    <!-- Dalam Pengiriman (superadmin only) -->
                    <Card
                        v-if="
                            isSuperadmin &&
                            shippingOrders &&
                            shippingOrders.length
                        "
                        data-tour="dashboard-shipping-orders"
                    >
                        <CardHeader
                            class="flex flex-row items-center justify-between"
                        >
                            <div>
                                <CardTitle
                                    class="flex items-center gap-2 text-base"
                                >
                                    <Truck class="h-4 w-4 text-indigo-500" />
                                    Dalam Pengiriman
                                </CardTitle>
                                <CardDescription
                                    >Order sedang dalam perjalanan ke
                                    pelanggan</CardDescription
                                >
                            </div>
                            <Link
                                :href="
                                    route('transactions.orders.index', {
                                        status: 'shipping',
                                    })
                                "
                            >
                                <Button variant="outline" size="sm"
                                    >Lihat Semua
                                    <ArrowRight class="ml-1 h-3 w-3"
                                /></Button>
                            </Link>
                        </CardHeader>
                        <CardContent class="p-0">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>No. Order</TableHead>
                                        <TableHead>Penerima</TableHead>
                                        <TableHead>Kurir / AWB</TableHead>
                                        <TableHead>Tracking Terbaru</TableHead>
                                        <TableHead></TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    <TableRow
                                        v-for="o in shippingOrders"
                                        :key="o.id"
                                    >
                                        <TableCell class="font-mono text-xs">{{
                                            o.order_number
                                        }}</TableCell>
                                        <TableCell>{{
                                            o.receiver_name ?? customerName(o)
                                        }}</TableCell>
                                        <TableCell>
                                            <div
                                                class="text-xs font-medium uppercase"
                                            >
                                                {{ o.courier ?? '-' }}
                                            </div>
                                            <div
                                                class="font-mono text-xs text-muted-foreground"
                                            >
                                                {{
                                                    o.shipper_awb ??
                                                    o.tracking_number ??
                                                    '-'
                                                }}
                                            </div>
                                        </TableCell>
                                        <TableCell
                                            class="max-w-[200px] text-xs"
                                        >
                                            <span
                                                v-if="o.last_event"
                                                class="line-clamp-2"
                                                >{{
                                                    o.last_event.description
                                                }}</span
                                            >
                                            <span
                                                v-else
                                                class="text-muted-foreground"
                                                >Menunggu update tracking</span
                                            >
                                        </TableCell>
                                        <TableCell>
                                            <Link
                                                :href="
                                                    route(
                                                        'transactions.orders.show',
                                                        o.id,
                                                    )
                                                "
                                            >
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    >Detail</Button
                                                >
                                            </Link>
                                        </TableCell>
                                    </TableRow>
                                </TableBody>
                            </Table>
                        </CardContent>
                    </Card>

                    <!-- Hampir Expired -->
                    <Card
                        v-if="expiringOrders && expiringOrders.length"
                        data-tour="dashboard-expiring-orders"
                    >
                        <CardHeader
                            class="flex flex-row items-center justify-between"
                        >
                            <div>
                                <CardTitle
                                    class="flex items-center gap-2 text-base"
                                >
                                    <Clock class="h-4 w-4 text-orange-500" />
                                    Pesanan Hampir Expired
                                </CardTitle>
                                <CardDescription
                                    >Order pending yang mendekati batas 24 jam
                                    (akan dibatalkan otomatis)</CardDescription
                                >
                            </div>
                            <Link
                                :href="
                                    route('transactions.orders.index', {
                                        status: 'pending',
                                    })
                                "
                            >
                                <Button variant="outline" size="sm"
                                    >Lihat Semua
                                    <ArrowRight class="ml-1 h-3 w-3"
                                /></Button>
                            </Link>
                        </CardHeader>
                        <CardContent class="p-0">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>No. Order</TableHead>
                                        <TableHead>Pelanggan</TableHead>
                                        <TableHead>Total</TableHead>
                                        <TableHead>Metode Bayar</TableHead>
                                        <TableHead>Dibuat</TableHead>
                                        <TableHead></TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    <TableRow
                                        v-for="o in expiringOrders"
                                        :key="o.id"
                                        class="bg-orange-50/30"
                                    >
                                        <TableCell class="font-mono text-xs">{{
                                            o.order_number
                                        }}</TableCell>
                                        <TableCell>{{
                                            customerName(o)
                                        }}</TableCell>
                                        <TableCell class="font-semibold">{{
                                            formatRp(o.grand_total)
                                        }}</TableCell>
                                        <TableCell class="text-xs capitalize">{{
                                            o.payment_method ?? '-'
                                        }}</TableCell>
                                        <TableCell
                                            class="text-xs text-muted-foreground"
                                            >{{ o.created_at }}</TableCell
                                        >
                                        <TableCell>
                                            <Link
                                                :href="
                                                    route(
                                                        'transactions.orders.show',
                                                        o.id,
                                                    )
                                                "
                                            >
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    >Detail</Button
                                                >
                                            </Link>
                                        </TableCell>
                                    </TableRow>
                                </TableBody>
                            </Table>
                        </CardContent>
                    </Card>

                    <!-- Revenue Chart + Performa Sales (superadmin) -->
                    <div
                        v-if="isSuperadmin"
                        class="grid gap-4 md:grid-cols-2 lg:grid-cols-7"
                    >
                        <!-- Monthly Revenue Chart -->
                        <Card
                            class="col-span-4"
                            data-tour="dashboard-revenue-chart"
                        >
                            <CardHeader>
                                <CardTitle class="text-base"
                                    >Grafik Pendapatan
                                    {{ new Date().getFullYear() }}</CardTitle
                                >
                                <CardDescription
                                    >Akumulasi pesanan selesai per
                                    bulan</CardDescription
                                >
                            </CardHeader>
                            <CardContent class="pl-2">
                                <div
                                    class="flex h-[280px] w-full items-end justify-around gap-1 px-4"
                                >
                                    <div
                                        v-for="m in monthlyRevenue"
                                        :key="m.month"
                                        class="group flex flex-1 cursor-default flex-col items-center gap-1"
                                    >
                                        <div class="relative w-full">
                                            <div
                                                class="w-full rounded-t-sm bg-primary/15 transition-all group-hover:bg-primary"
                                                :style="{
                                                    height: barHeight(m.total),
                                                }"
                                                :title="formatRp(m.total)"
                                            ></div>
                                        </div>
                                        <span
                                            class="text-[10px] text-muted-foreground"
                                            >{{ monthNames[m.month - 1] }}</span
                                        >
                                    </div>
                                </div>
                                <p
                                    v-if="
                                        !monthlyRevenue?.some(
                                            (m) => m.total > 0,
                                        )
                                    "
                                    class="py-4 text-center text-sm text-muted-foreground"
                                >
                                    Belum ada data pendapatan tahun ini
                                </p>
                            </CardContent>
                        </Card>

                        <!-- Sales Performance -->
                        <Card
                            class="col-span-3"
                            data-tour="dashboard-sales-performance"
                        >
                            <CardHeader>
                                <CardTitle
                                    class="flex items-center gap-2 text-base"
                                >
                                    <Users class="h-4 w-4" /> Performa Sales
                                    Bulan Ini
                                </CardTitle>
                                <CardDescription
                                    >Ranking berdasarkan
                                    revenue</CardDescription
                                >
                            </CardHeader>
                            <CardContent>
                                <div
                                    v-if="salesPerformance?.length"
                                    class="space-y-4"
                                >
                                    <div
                                        v-for="(s, i) in salesPerformance"
                                        :key="s.id"
                                        class="flex items-center gap-3"
                                    >
                                        <span
                                            class="w-4 text-sm font-bold text-muted-foreground"
                                            >{{ i + 1 }}</span
                                        >
                                        <div class="min-w-0 flex-1">
                                            <p
                                                class="truncate text-sm font-medium"
                                            >
                                                {{ s.name }}
                                            </p>
                                            <p
                                                class="text-xs text-muted-foreground"
                                            >
                                                {{ s.order_count }} order
                                            </p>
                                        </div>
                                        <span
                                            class="shrink-0 text-sm font-bold text-primary"
                                            >{{
                                                formatRp(s.month_revenue)
                                            }}</span
                                        >
                                    </div>
                                </div>
                                <p
                                    v-else
                                    class="py-4 text-center text-sm text-muted-foreground"
                                >
                                    Belum ada data sales bulan ini
                                </p>
                            </CardContent>
                        </Card>
                    </div>

                    <!-- Transaksi Terbaru -->
                    <Card data-tour="dashboard-recent-orders">
                        <CardHeader
                            class="flex flex-row items-center justify-between"
                        >
                            <div>
                                <CardTitle class="text-base"
                                    >Transaksi Terbaru</CardTitle
                                >
                                <CardDescription
                                    >10 pesanan paling baru dari semua
                                    status</CardDescription
                                >
                            </div>
                            <Link :href="route('transactions.orders.index')">
                                <Button variant="ghost" size="sm"
                                    >Lihat Semua
                                    <ArrowRight class="ml-1 h-3 w-3"
                                /></Button>
                            </Link>
                        </CardHeader>
                        <CardContent class="p-0">
                            <Table>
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
                                    <TableRow
                                        v-for="o in recentOrders"
                                        :key="o.id"
                                    >
                                        <TableCell class="font-mono text-xs">{{
                                            o.order_number
                                        }}</TableCell>
                                        <TableCell>{{
                                            customerName(o)
                                        }}</TableCell>
                                        <TableCell class="font-semibold">{{
                                            formatRp(o.grand_total)
                                        }}</TableCell>
                                        <TableCell>
                                            <Badge
                                                :variant="
                                                    statusVariant[o.status] ??
                                                    'outline'
                                                "
                                                class="text-xs"
                                            >
                                                {{ o.status_label }}
                                            </Badge>
                                        </TableCell>
                                        <TableCell
                                            class="text-xs text-muted-foreground"
                                            >{{ o.created_at }}</TableCell
                                        >
                                        <TableCell>
                                            <Link
                                                :href="
                                                    route(
                                                        'transactions.orders.show',
                                                        o.id,
                                                    )
                                                "
                                            >
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    >Detail</Button
                                                >
                                            </Link>
                                        </TableCell>
                                    </TableRow>
                                </TableBody>
                            </Table>
                        </CardContent>
                    </Card>
                </template>
                <template v-else>
                    <Card>
                        <CardContent
                            class="flex flex-col items-center gap-3 py-12"
                        >
                            <CheckCircle2
                                class="h-12 w-12 text-muted-foreground"
                            />
                            <p class="text-muted-foreground">
                                Selamat datang di Panel Admin. Silakan pilih
                                menu di samping untuk mulai bekerja.
                            </p>
                        </CardContent>
                    </Card>
                </template>
            </template>

            <!-- ═══════════════════════════════════════════════════════════ -->
            <!--  SALES                                                     -->
            <!-- ═══════════════════════════════════════════════════════════ -->
            <template v-if="isSales">
                <!-- KPI Cards -->
                <div
                    class="grid gap-4 md:grid-cols-2 lg:grid-cols-4"
                    data-tour="dashboard-sales-kpi"
                >
                    <Card>
                        <CardHeader
                            class="flex flex-row items-center justify-between pb-2"
                        >
                            <CardTitle class="text-sm font-medium"
                                >Total Order Saya</CardTitle
                            >
                            <ShoppingCart
                                class="h-4 w-4 text-muted-foreground"
                            />
                        </CardHeader>
                        <CardContent>
                            <div class="text-2xl font-bold">
                                {{ myStats?.totalOrders ?? 0 }}
                            </div>
                            <p class="text-xs text-muted-foreground">
                                {{ myStats?.monthOrders ?? 0 }} order bulan ini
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
                                {{ formatRp(myStats?.monthRevenue ?? 0) }}
                            </div>
                            <p class="text-xs text-muted-foreground">
                                vs
                                {{
                                    formatRp(myStats?.lastMonthRevenue ?? 0)
                                }}
                                bulan lalu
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
                                {{ myStats?.pendingOrders ?? 0 }}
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
                                {{ myOrderCounts?.['reviewing'] ?? 0 }}
                            </div>
                            <p class="text-xs text-muted-foreground">
                                bukti bayar perlu dikonfirmasi
                            </p>
                        </CardContent>
                    </Card>
                </div>

                <!-- Status Breakdown -->
                <Card data-tour="dashboard-sales-status">
                    <CardHeader>
                        <CardTitle class="text-base"
                            >Status Order Saya</CardTitle
                        >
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
                                    >{{ myOrderCounts?.[key] ?? 0 }}</span
                                >
                                <span
                                    class="text-xs leading-tight text-muted-foreground"
                                    >{{ label }}</span
                                >
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <!-- Order saya yang perlu ditinjau -->
                <Card
                    v-if="myReviewingOrders && myReviewingOrders.length"
                    data-tour="dashboard-sales-reviewing"
                >
                    <CardHeader>
                        <CardTitle class="flex items-center gap-2 text-base">
                            <AlertCircle class="h-4 w-4 text-yellow-500" />
                            Order Saya — Perlu Konfirmasi Pembayaran
                        </CardTitle>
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
                                    <TableCell>{{ customerName(o) }}</TableCell>
                                    <TableCell
                                        class="font-semibold text-primary"
                                        >{{
                                            formatRp(o.grand_total)
                                        }}</TableCell
                                    >
                                    <TableCell
                                        class="text-xs text-muted-foreground"
                                        >{{ o.created_at }}</TableCell
                                    >
                                    <TableCell>
                                        <Link
                                            :href="
                                                route(
                                                    'transactions.orders.show',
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
                    </CardContent>
                </Card>

                <!-- Order Terbaru Saya -->
                <Card data-tour="dashboard-sales-recent">
                    <CardHeader
                        class="flex flex-row items-center justify-between"
                    >
                        <div>
                            <CardTitle class="text-base"
                                >Order Saya Terbaru</CardTitle
                            >
                            <CardDescription
                                >10 pesanan terakhir yang kamu
                                tangani</CardDescription
                            >
                        </div>
                        <Link :href="route('transactions.orders.index')">
                            <Button variant="ghost" size="sm"
                                >Lihat Semua <ArrowRight class="ml-1 h-3 w-3"
                            /></Button>
                        </Link>
                    </CardHeader>
                    <CardContent class="p-0">
                        <div v-if="myRecentOrders?.length">
                            <Table>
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
                                    <TableRow
                                        v-for="o in myRecentOrders"
                                        :key="o.id"
                                    >
                                        <TableCell class="font-mono text-xs">{{
                                            o.order_number
                                        }}</TableCell>
                                        <TableCell>{{
                                            customerName(o)
                                        }}</TableCell>
                                        <TableCell class="font-semibold">{{
                                            formatRp(o.grand_total)
                                        }}</TableCell>
                                        <TableCell>
                                            <Badge
                                                :variant="
                                                    statusVariant[o.status] ??
                                                    'outline'
                                                "
                                                class="text-xs"
                                            >
                                                {{ o.status_label }}
                                            </Badge>
                                        </TableCell>
                                        <TableCell
                                            class="text-xs text-muted-foreground"
                                            >{{ o.created_at }}</TableCell
                                        >
                                        <TableCell>
                                            <Link
                                                :href="
                                                    route(
                                                        'transactions.orders.show',
                                                        o.id,
                                                    )
                                                "
                                            >
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    >Detail</Button
                                                >
                                            </Link>
                                        </TableCell>
                                    </TableRow>
                                </TableBody>
                            </Table>
                        </div>
                        <div
                            v-else
                            class="p-6 text-center text-sm text-muted-foreground"
                        >
                            Belum ada order yang kamu tangani.
                        </div>
                    </CardContent>
                </Card>
            </template>

            <!-- Fallback role tidak dikenal -->
            <template v-if="!isSuperadmin && !isAdmin && !isSales">
                <Card>
                    <CardContent class="flex flex-col items-center gap-3 py-12">
                        <CheckCircle2 class="h-12 w-12 text-muted-foreground" />
                        <p class="text-muted-foreground">
                            Dashboard belum tersedia untuk role ini.
                        </p>
                    </CardContent>
                </Card>
            </template>
        </div>
    </AppLayout>
</template>
