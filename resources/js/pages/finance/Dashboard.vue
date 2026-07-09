<script setup lang="ts">
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/vue3';
import {
    BadgeDollarSign,
    Banknote,
    Receipt,
    Tag,
    TrendingUp,
    Truck,
} from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{
    kpis: {
        revenue_today: number;
        revenue_month: number;
        revenue_year: number;
        shipping_month: number;
        tax_month: number;
        service_fee_month: number;
        voucher_disc_month: number;
        commission_paid: number;
    };
    monthlyRevenue: { month: number; total: number }[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard Keuangan', href: '/finance' },
];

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

const chartMax = computed(() =>
    Math.max(...props.monthlyRevenue.map((m) => m.total), 1),
);
function barHeight(total: number): string {
    return Math.max((total / chartMax.value) * 100, 2).toFixed(1) + '%';
}

const currentMonth = new Date().getMonth();
</script>

<template>
    <Head title="Dashboard Keuangan" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex-1 space-y-6 p-6 pt-4">
            <div>
                <h2 class="text-2xl font-bold">Dashboard Keuangan</h2>
                <p class="text-sm text-muted-foreground">
                    Ringkasan pemasukan dan biaya bulan ini
                </p>
            </div>

            <!-- KPI Cards -->
            <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                <Card>
                    <CardHeader
                        class="flex flex-row items-center justify-between pb-2"
                    >
                        <CardTitle class="text-sm font-medium"
                            >Pendapatan Hari Ini</CardTitle
                        >
                        <TrendingUp class="h-4 w-4 text-muted-foreground" />
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold text-primary">
                            {{ formatRp(kpis.revenue_today) }}
                        </div>
                        <p class="text-xs text-muted-foreground">
                            Order selesai hari ini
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
                        <BadgeDollarSign
                            class="h-4 w-4 text-muted-foreground"
                        />
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold text-primary">
                            {{ formatRp(kpis.revenue_month) }}
                        </div>
                        <p class="text-xs text-muted-foreground">
                            Total grand total order selesai
                        </p>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader
                        class="flex flex-row items-center justify-between pb-2"
                    >
                        <CardTitle class="text-sm font-medium"
                            >Ongkos Kirim Dikumpulkan</CardTitle
                        >
                        <Truck class="h-4 w-4 text-muted-foreground" />
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold">
                            {{ formatRp(kpis.shipping_month) }}
                        </div>
                        <p class="text-xs text-muted-foreground">Bulan ini</p>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader
                        class="flex flex-row items-center justify-between pb-2"
                    >
                        <CardTitle class="text-sm font-medium"
                            >Pajak Dikumpulkan</CardTitle
                        >
                        <Receipt class="h-4 w-4 text-muted-foreground" />
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold">
                            {{ formatRp(kpis.tax_month) }}
                        </div>
                        <p class="text-xs text-muted-foreground">Bulan ini</p>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader
                        class="flex flex-row items-center justify-between pb-2"
                    >
                        <CardTitle class="text-sm font-medium"
                            >Service Fee Dikumpulkan</CardTitle
                        >
                        <Receipt class="h-4 w-4 text-muted-foreground" />
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold">
                            {{ formatRp(kpis.service_fee_month) }}
                        </div>
                        <p class="text-xs text-muted-foreground">Bulan ini</p>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader
                        class="flex flex-row items-center justify-between pb-2"
                    >
                        <CardTitle class="text-sm font-medium"
                            >Diskon Voucher Diberikan</CardTitle
                        >
                        <Tag class="h-4 w-4 text-muted-foreground" />
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold text-destructive">
                            -{{ formatRp(kpis.voucher_disc_month) }}
                        </div>
                        <p class="text-xs text-muted-foreground">Bulan ini</p>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader
                        class="flex flex-row items-center justify-between pb-2"
                    >
                        <CardTitle class="text-sm font-medium"
                            >Komisi Affiliate Dibayar</CardTitle
                        >
                        <Banknote class="h-4 w-4 text-muted-foreground" />
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold text-destructive">
                            -{{ formatRp(kpis.commission_paid) }}
                        </div>
                        <p class="text-xs text-muted-foreground">Bulan ini</p>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader
                        class="flex flex-row items-center justify-between pb-2"
                    >
                        <CardTitle class="text-sm font-medium"
                            >Pendapatan Tahun Ini</CardTitle
                        >
                        <TrendingUp class="h-4 w-4 text-muted-foreground" />
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold text-primary">
                            {{ formatRp(kpis.revenue_year) }}
                        </div>
                        <p class="text-xs text-muted-foreground">
                            Akumulasi tahun ini
                        </p>
                    </CardContent>
                </Card>
            </div>

            <!-- Monthly Revenue Chart -->
            <Card>
                <CardHeader>
                    <CardTitle
                        >Pendapatan per Bulan ({{
                            new Date().getFullYear()
                        }})</CardTitle
                    >
                </CardHeader>
                <CardContent>
                    <div class="flex h-40 items-end gap-1">
                        <div
                            v-for="m in monthlyRevenue"
                            :key="m.month"
                            class="flex flex-1 flex-col items-center gap-1"
                        >
                            <span class="text-xs text-muted-foreground">
                                {{
                                    m.total > 0
                                        ? m.total >= 1_000_000
                                            ? (m.total / 1_000_000).toFixed(0) +
                                              'jt'
                                            : (m.total / 1000).toFixed(0) + 'rb'
                                        : ''
                                }}
                            </span>
                            <div
                                class="w-full rounded-t transition-all"
                                :class="
                                    m.month - 1 === currentMonth
                                        ? 'bg-primary'
                                        : 'bg-primary/30'
                                "
                                :style="{ height: barHeight(m.total) }"
                                :title="formatRp(m.total)"
                            />
                            <span class="text-xs text-muted-foreground">{{
                                monthNames[m.month - 1]
                            }}</span>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>
