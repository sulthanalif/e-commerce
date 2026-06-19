<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Copy, Check, ExternalLink } from 'lucide-vue-next';

interface Commission {
    id: string; order_number: string; commission_amount: number; status: string; created_at: string;
}
interface AffiliateInfo {
    id: string; referral_code: string; status: string;
    approved_earnings: number; paid_earnings: number; available_balance: number;
    has_bank_accounts: boolean;
}
interface Period {
    month: number; year: number;
    total: number; count: number; pending_count: number;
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

const page  = usePage();
const flash = computed(() => (page.props as any).flash as { success?: string; error?: string });

const copied = ref(false);
const copy = async () => {
    await navigator.clipboard.writeText(props.referral_url);
    copied.value = true;
    setTimeout(() => copied.value = false, 2000);
};

const fmt = (n: number) => 'Rp ' + n.toLocaleString('id-ID');
const statusBadge = (s: string) => ({ pending: 'secondary', approved: 'default', paid: 'default', cancelled: 'destructive' }[s] as any ?? 'secondary');

const MONTHS = [
    'Januari','Februari','Maret','April','Mei','Juni',
    'Juli','Agustus','September','Oktober','November','Desember',
];

const currentYear = new Date().getFullYear();
const years = Array.from({ length: currentYear - props.first_year + 1 }, (_, i) => currentYear - i);

const selectedMonth = ref(props.period.month);
const selectedYear  = ref(props.period.year);

function applyFilter() {
    router.get(route('affiliate-dashboard.index'), {
        month: selectedMonth.value,
        year:  selectedYear.value,
    }, { preserveState: false, replace: true });
}

const breadcrumbs = [{ title: 'Dashboard Affiliate' }];
</script>

<template>
    <Head title="Dashboard Affiliate" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-6">

            <!-- Header + filter -->
            <div class="flex flex-col sm:flex-row sm:items-center gap-3 justify-between">
                <div>
                    <h1 class="text-2xl font-bold">Dashboard Affiliate</h1>
                    <p class="text-sm text-muted-foreground mt-1">
                        Kode referral: <span class="font-mono font-semibold">{{ affiliate.referral_code }}</span>
                        <Badge :class="affiliate.status === 'active' ? 'bg-green-100 text-green-700 border-green-200' : ''" class="ml-2 capitalize" variant="outline">{{ affiliate.status }}</Badge>
                    </p>
                </div>
                <!-- Filter bulan & tahun -->
                <div class="flex items-center gap-2 shrink-0">
                    <select v-model="selectedMonth" @change="applyFilter"
                        class="h-9 rounded-md border border-input bg-background px-3 text-sm">
                        <option v-for="(name, i) in MONTHS" :key="i+1" :value="i+1">{{ name }}</option>
                    </select>
                    <select v-model="selectedYear" @change="applyFilter"
                        class="h-9 rounded-md border border-input bg-background px-3 text-sm">
                        <option v-for="y in years" :key="y" :value="y">{{ y }}</option>
                    </select>
                </div>
            </div>

            <!-- Referral link -->
            <div class="rounded-xl border bg-card p-4 flex flex-col sm:flex-row items-start sm:items-center gap-3">
                <div class="flex-1 min-w-0">
                    <p class="text-xs text-muted-foreground mb-1">Link Referral Kamu</p>
                    <p class="text-sm font-mono truncate text-primary">{{ referral_url }}</p>
                </div>
                <Button variant="outline" size="sm" @click="copy" class="gap-1.5 shrink-0">
                    <Check v-if="copied" class="h-4 w-4 text-green-500" />
                    <Copy v-else class="h-4 w-4" />
                    {{ copied ? 'Tersalin!' : 'Salin Link' }}
                </Button>
            </div>

            <!-- Stats periode -->
            <div>
                <p class="text-xs text-muted-foreground mb-2 font-medium uppercase tracking-wide">
                    Periode: {{ ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'][period.month] }} {{ period.year }}
                </p>
                <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
                    <div class="rounded-xl border bg-card p-4">
                        <p class="text-xs text-muted-foreground">Total Komisi Bulan Ini</p>
                        <p class="text-xl font-bold mt-1 text-green-600">{{ fmt(period.total) }}</p>
                    </div>
                    <div class="rounded-xl border bg-card p-4">
                        <p class="text-xs text-muted-foreground">Jumlah Transaksi</p>
                        <p class="text-xl font-bold mt-1">{{ period.count }}</p>
                        <p class="text-xs text-muted-foreground mt-1">{{ period.pending_count }} menunggu review</p>
                    </div>
                    <div class="rounded-xl border bg-card p-4 col-span-2 md:col-span-1">
                        <p class="text-xs text-muted-foreground">Saldo Tersedia</p>
                        <p class="text-xl font-bold mt-1 text-green-600">{{ fmt(affiliate.available_balance) }}</p>
                        <p class="text-xs text-muted-foreground mt-1">Sudah Dicairkan: {{ fmt(affiliate.paid_earnings) }}</p>
                    </div>
                </div>
            </div>

            <!-- Info rate -->
            <div class="rounded-xl border bg-blue-50 border-blue-200 p-4 text-sm text-blue-800">
                <p>Komisi kamu: <strong>{{ commission_rate }}%</strong> dari total order. Minimum penarikan: <strong>{{ fmt(min_withdrawal) }}</strong>.</p>
                <p v-if="!affiliate.has_bank_accounts" class="mt-1">
                    ⚠️ Tambahkan rekening di halaman
                    <Link :href="route('affiliate-dashboard.bank-accounts.index')" class="underline">Rekening & Dompet</Link>
                    agar bisa cairkan komisi.
                </p>
            </div>

            <!-- Komisi periode -->
            <div class="rounded-xl border bg-card p-5 flex flex-col gap-3">
                <div class="flex items-center justify-between">
                    <h2 class="font-semibold">Riwayat Komisi Bulan Ini</h2>
                    <Link :href="route('affiliate-dashboard.commissions')">
                        <Button variant="ghost" size="sm" class="gap-1"><ExternalLink class="h-4 w-4" />Lihat Semua</Button>
                    </Link>
                </div>
                <div v-for="c in period.commissions" :key="c.id" class="flex items-center justify-between py-2 border-b last:border-0 text-sm">
                    <div>
                        <p class="font-medium">#{{ c.order_number }}</p>
                        <p class="text-xs text-muted-foreground">{{ c.created_at }}</p>
                    </div>
                    <div class="text-right">
                        <p class="font-semibold">{{ fmt(c.commission_amount) }}</p>
                        <Badge :variant="statusBadge(c.status)" class="text-xs capitalize">{{ c.status }}</Badge>
                    </div>
                </div>
                <p v-if="!period.commissions.length" class="text-sm text-muted-foreground text-center py-4">
                    Tidak ada komisi di periode ini.
                </p>
            </div>

        </div>
    </AppLayout>
</template>
