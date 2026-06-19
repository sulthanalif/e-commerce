<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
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
    total_commissions: number; pending_commissions: number; bank_name: string | null;
}

const props = defineProps<{
    affiliate: AffiliateInfo;
    referral_url: string;
    recent_commissions: Commission[];
    commission_rate: number;
    min_withdrawal: number;
}>();

const copied = ref(false);
const copy = async () => {
    await navigator.clipboard.writeText(props.referral_url);
    copied.value = true;
    setTimeout(() => copied.value = false, 2000);
};

const fmt = (n: number) => 'Rp ' + n.toLocaleString('id-ID');
const statusBadge = (s: string) => ({ pending: 'secondary', approved: 'default', paid: 'default', cancelled: 'destructive' }[s] as any ?? 'secondary');

const breadcrumbs = [{ title: 'Dashboard Affiliate' }];
</script>

<template>
    <Head title="Dashboard Affiliate" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-6">

            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold">Dashboard Affiliate</h1>
                    <p class="text-sm text-muted-foreground mt-1">
                        Kode referral kamu: <span class="font-mono font-semibold">{{ affiliate.referral_code }}</span>
                        <Badge :class="affiliate.status === 'active' ? 'bg-green-100 text-green-700 border-green-200' : ''" class="ml-2 capitalize" variant="outline">{{ affiliate.status }}</Badge>
                    </p>
                </div>
            </div>

            <!-- Referral link box -->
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

            <!-- Stats -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="rounded-xl border bg-card p-4">
                    <p class="text-xs text-muted-foreground">Komisi Disetujui</p>
                    <p class="text-xl font-bold mt-1">{{ fmt(affiliate.approved_earnings) }}</p>
                </div>
                <div class="rounded-xl border bg-card p-4">
                    <p class="text-xs text-muted-foreground">Sudah Dicairkan</p>
                    <p class="text-xl font-bold mt-1">{{ fmt(affiliate.paid_earnings) }}</p>
                </div>
                <div class="rounded-xl border bg-card p-4">
                    <p class="text-xs text-muted-foreground">Saldo Tersedia</p>
                    <p class="text-xl font-bold mt-1 text-green-600">{{ fmt(affiliate.available_balance) }}</p>
                </div>
                <div class="rounded-xl border bg-card p-4">
                    <p class="text-xs text-muted-foreground">Total Komisi</p>
                    <p class="text-xl font-bold mt-1">{{ affiliate.total_commissions }}</p>
                    <p class="text-xs text-muted-foreground mt-1">{{ affiliate.pending_commissions }} menunggu review</p>
                </div>
            </div>

            <!-- Info box -->
            <div class="rounded-xl border bg-blue-50 border-blue-200 p-4 text-sm text-blue-800">
                <p>Komisi kamu: <strong>{{ commission_rate }}%</strong> dari total order. Minimum penarikan: <strong>{{ fmt(min_withdrawal) }}</strong>.</p>
                <p v-if="!affiliate.bank_name" class="mt-1">⚠️ Lengkapi data bank kamu di halaman <Link :href="route('affiliate-dashboard.withdrawals')" class="underline">Penarikan</Link> agar bisa cairkan komisi.</p>
            </div>

            <!-- Recent commissions -->
            <div class="rounded-xl border bg-card p-5 flex flex-col gap-3">
                <div class="flex items-center justify-between">
                    <h2 class="font-semibold">Komisi Terbaru</h2>
                    <Link :href="route('affiliate-dashboard.commissions')">
                        <Button variant="ghost" size="sm" class="gap-1"><ExternalLink class="h-4 w-4" />Lihat Semua</Button>
                    </Link>
                </div>
                <div v-for="c in recent_commissions" :key="c.id" class="flex items-center justify-between py-2 border-b last:border-0 text-sm">
                    <div>
                        <p class="font-medium">#{{ c.order_number }}</p>
                        <p class="text-xs text-muted-foreground">{{ c.created_at }}</p>
                    </div>
                    <div class="text-right">
                        <p class="font-semibold">{{ fmt(c.commission_amount) }}</p>
                        <Badge :variant="statusBadge(c.status)" class="text-xs capitalize">{{ c.status }}</Badge>
                    </div>
                </div>
                <p v-if="!recent_commissions.length" class="text-sm text-muted-foreground text-center py-4">
                    Belum ada komisi. Bagikan link referralmu!
                </p>
            </div>

        </div>
    </AppLayout>
</template>
