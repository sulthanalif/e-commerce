<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { Check, Copy, ExternalLink } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface Commission {
    id: string;
    order_number: string;
    commission_amount: number;
    status: string;
    created_at: string;
}
interface AffiliateInfo {
    id: string;
    referral_code: string;
    status: string;
    approved_earnings: number;
    paid_earnings: number;
    available_balance: number;
    has_bank_accounts: boolean;
}
interface Period {
    month: number;
    year: number;
    total: number;
    count: number;
    pending_count: number;
    commissions: Commission[];
}

const props = defineProps<{
    affiliate: AffiliateInfo;
    period: Period;
    first_year: number;
    referral_url: string;
    commission_rate: number;
    min_withdrawal: number;
}>();

const page = usePage();
const flash = computed(
    () => (page.props as any).flash as { success?: string; error?: string },
);

const copied = ref(false);
const copy = async () => {
    await navigator.clipboard.writeText(props.referral_url);
    copied.value = true;
    setTimeout(() => (copied.value = false), 2000);
};

const fmt = (n: number) => 'Rp ' + n.toLocaleString('id-ID');
const statusBadge = (s: string) =>
    (({
        pending: 'secondary',
        approved: 'default',
        paid: 'default',
        cancelled: 'destructive',
    })[s] as any) ?? 'secondary';

const MONTHS = [
    'Januari',
    'Februari',
    'Maret',
    'April',
    'Mei',
    'Juni',
    'Juli',
    'Agustus',
    'September',
    'Oktober',
    'November',
    'Desember',
];

const currentYear = new Date().getFullYear();
const years = Array.from(
    { length: currentYear - props.first_year + 1 },
    (_, i) => currentYear - i,
);

const selectedMonth = ref(props.period.month);
const selectedYear = ref(props.period.year);

function applyFilter() {
    router.get(
        route('affiliate-dashboard.index'),
        {
            month: selectedMonth.value,
            year: selectedYear.value,
        },
        { preserveState: false, replace: true },
    );
}

const breadcrumbs = [{ title: 'Dashboard Affiliate' }];
</script>

<template>
    <Head title="Dashboard Affiliate" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-6">
            <!-- Header + filter -->
            <div
                class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center"
            >
                <div>
                    <h1 class="text-2xl font-bold">Dashboard Affiliate</h1>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Kode referral:
                        <span class="font-mono font-semibold">{{
                            affiliate.referral_code
                        }}</span>
                        <Badge
                            :class="
                                affiliate.status === 'active'
                                    ? 'border-green-200 bg-green-100 text-green-700'
                                    : ''
                            "
                            class="ml-2 capitalize"
                            variant="outline"
                            >{{ affiliate.status }}</Badge
                        >
                    </p>
                </div>
                <!-- Filter bulan & tahun -->
                <div class="flex shrink-0 items-center gap-2">
                    <select
                        v-model="selectedMonth"
                        @change="applyFilter"
                        class="h-9 rounded-md border border-input bg-background px-3 text-sm"
                    >
                        <option
                            v-for="(name, i) in MONTHS"
                            :key="i + 1"
                            :value="i + 1"
                        >
                            {{ name }}
                        </option>
                    </select>
                    <select
                        v-model="selectedYear"
                        @change="applyFilter"
                        class="h-9 rounded-md border border-input bg-background px-3 text-sm"
                    >
                        <option v-for="y in years" :key="y" :value="y">
                            {{ y }}
                        </option>
                    </select>
                </div>
            </div>

            <!-- Referral link -->
            <div
                class="flex flex-col items-start gap-3 rounded-xl border bg-card p-4 sm:flex-row sm:items-center"
            >
                <div class="min-w-0 flex-1">
                    <p class="mb-1 text-xs text-muted-foreground">
                        Link Referral Kamu
                    </p>
                    <p class="truncate font-mono text-sm text-primary">
                        {{ referral_url }}
                    </p>
                </div>
                <Button
                    variant="outline"
                    size="sm"
                    @click="copy"
                    class="shrink-0 gap-1.5"
                >
                    <Check v-if="copied" class="h-4 w-4 text-green-500" />
                    <Copy v-else class="h-4 w-4" />
                    {{ copied ? 'Tersalin!' : 'Salin Link' }}
                </Button>
            </div>

            <!-- Stats periode -->
            <div>
                <p
                    class="mb-2 text-xs font-medium tracking-wide text-muted-foreground uppercase"
                >
                    Periode:
                    {{
                        [
                            '',
                            'Januari',
                            'Februari',
                            'Maret',
                            'April',
                            'Mei',
                            'Juni',
                            'Juli',
                            'Agustus',
                            'September',
                            'Oktober',
                            'November',
                            'Desember',
                        ][period.month]
                    }}
                    {{ period.year }}
                </p>
                <div class="grid grid-cols-2 gap-4 md:grid-cols-3">
                    <div class="rounded-xl border bg-card p-4">
                        <p class="text-xs text-muted-foreground">
                            Total Komisi Bulan Ini
                        </p>
                        <p class="mt-1 text-xl font-bold text-green-600">
                            {{ fmt(period.total) }}
                        </p>
                    </div>
                    <div class="rounded-xl border bg-card p-4">
                        <p class="text-xs text-muted-foreground">
                            Jumlah Transaksi
                        </p>
                        <p class="mt-1 text-xl font-bold">{{ period.count }}</p>
                        <p class="mt-1 text-xs text-muted-foreground">
                            {{ period.pending_count }} menunggu review
                        </p>
                    </div>
                    <div
                        class="col-span-2 rounded-xl border bg-card p-4 md:col-span-1"
                    >
                        <p class="text-xs text-muted-foreground">
                            Saldo Tersedia
                        </p>
                        <p class="mt-1 text-xl font-bold text-green-600">
                            {{ fmt(affiliate.available_balance) }}
                        </p>
                        <p class="mt-1 text-xs text-muted-foreground">
                            Sudah Dicairkan: {{ fmt(affiliate.paid_earnings) }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- Info rate -->
            <div
                class="rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-800"
            >
                <p>
                    Komisi kamu: <strong>{{ commission_rate }}%</strong> dari
                    total order. Minimum penarikan:
                    <strong>{{ fmt(min_withdrawal) }}</strong
                    >.
                </p>
                <p v-if="!affiliate.has_bank_accounts" class="mt-1">
                    ⚠️ Tambahkan rekening di halaman
                    <Link
                        :href="route('affiliate-dashboard.bank-accounts.index')"
                        class="underline"
                        >Rekening & Dompet</Link
                    >
                    agar bisa cairkan komisi.
                </p>
            </div>

            <!-- Komisi periode -->
            <div class="flex flex-col gap-3 rounded-xl border bg-card p-5">
                <div class="flex items-center justify-between">
                    <h2 class="font-semibold">Riwayat Komisi Bulan Ini</h2>
                    <Link :href="route('affiliate-dashboard.commissions')">
                        <Button variant="ghost" size="sm" class="gap-1"
                            ><ExternalLink class="h-4 w-4" />Lihat Semua</Button
                        >
                    </Link>
                </div>
                <div
                    v-for="c in period.commissions"
                    :key="c.id"
                    class="flex items-center justify-between border-b py-2 text-sm last:border-0"
                >
                    <div>
                        <p class="font-medium">#{{ c.order_number }}</p>
                        <p class="text-xs text-muted-foreground">
                            {{ c.created_at }}
                        </p>
                    </div>
                    <div class="text-right">
                        <p class="font-semibold">
                            {{ fmt(c.commission_amount) }}
                        </p>
                        <Badge
                            :variant="statusBadge(c.status)"
                            class="text-xs capitalize"
                            >{{ c.status }}</Badge
                        >
                    </div>
                </div>
                <p
                    v-if="!period.commissions.length"
                    class="py-4 text-center text-sm text-muted-foreground"
                >
                    Tidak ada komisi di periode ini.
                </p>
            </div>
        </div>
    </AppLayout>
</template>
