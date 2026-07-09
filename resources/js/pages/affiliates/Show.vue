<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { ArrowLeft, CheckCircle, XCircle } from 'lucide-vue-next';
import { computed } from 'vue';

interface Commission {
    id: string;
    order_number: string;
    order_total: number;
    commission_rate: number;
    commission_amount: number;
    status: string;
    created_at: string;
}
interface Withdrawal {
    id: string;
    amount: number;
    status: string;
    created_at: string;
}
interface AffiliateDetail {
    id: string;
    referral_code: string;
    status: string;
    bio: string | null;
    bank_name: string | null;
    bank_account_number: string | null;
    bank_account_name: string | null;
    commission_rate: number | null;
    approved_at: string | null;
    created_at: string;
    approved_earnings: number;
    paid_earnings: number;
    available_balance: number;
    user: { name: string; email: string };
    commissions: Commission[];
    withdrawals: Withdrawal[];
}

const props = defineProps<{ affiliate: AffiliateDetail }>();
const page = usePage();
const flash = computed(
    () => (page.props as any).flash as { success?: string; error?: string },
);
const authPermissions = (page.props.auth as any).permissions as Record<
    string,
    boolean
>;
const canApprove = computed(() => !!authPermissions['affiliate-approve']);

const approve = () =>
    router.patch(route('affiliates.approve', props.affiliate.id));
const suspend = () =>
    router.patch(route('affiliates.suspend', props.affiliate.id));

const statusBadge = (s: string) =>
    (({
        pending: 'secondary',
        active: 'default',
        suspended: 'destructive',
        approved: 'default',
        paid: 'default',
        cancelled: 'destructive',
    })[s] as any) ?? 'secondary';
const fmt = (n: number) => 'Rp ' + n.toLocaleString('id-ID');

const breadcrumbs = [
    { title: 'Daftar Affiliate', href: route('affiliates.index') },
    { title: props.affiliate.user.name },
];
</script>

<template>
    <Head :title="`Affiliate: ${affiliate.user.name}`" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-6">
            <div class="flex items-center gap-3">
                <Link :href="route('affiliates.index')">
                    <Button variant="ghost" size="sm"
                        ><ArrowLeft class="mr-1 h-4 w-4" />Kembali</Button
                    >
                </Link>
                <div class="flex-1">
                    <h1 class="text-2xl font-bold">
                        {{ affiliate.user.name }}
                    </h1>
                    <p class="text-sm text-muted-foreground">
                        {{ affiliate.user.email }}
                    </p>
                </div>
                <Badge
                    :variant="statusBadge(affiliate.status)"
                    class="px-3 py-1 text-sm capitalize"
                    >{{ affiliate.status }}</Badge
                >

                <Button
                    v-if="affiliate.status === 'pending' && canApprove"
                    @click="approve"
                    class="gap-1.5"
                >
                    <CheckCircle class="h-4 w-4" /> Setujui
                </Button>
                <Button
                    v-if="affiliate.status === 'active' && canApprove"
                    variant="outline"
                    @click="suspend"
                    class="gap-1.5 border-orange-300 text-orange-600 hover:bg-orange-50"
                >
                    <XCircle class="h-4 w-4" /> Tangguhkan
                </Button>
            </div>

            <div
                v-if="flash.success"
                class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700"
            >
                {{ flash.success }}
            </div>

            <!-- Stats -->
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <div class="rounded-xl border bg-card p-4">
                    <p class="text-xs text-muted-foreground">
                        Total Komisi Disetujui
                    </p>
                    <p class="mt-1 text-xl font-bold">
                        {{ fmt(affiliate.approved_earnings) }}
                    </p>
                </div>
                <div class="rounded-xl border bg-card p-4">
                    <p class="text-xs text-muted-foreground">
                        Total Sudah Dicairkan
                    </p>
                    <p class="mt-1 text-xl font-bold">
                        {{ fmt(affiliate.paid_earnings) }}
                    </p>
                </div>
                <div class="rounded-xl border bg-card p-4">
                    <p class="text-xs text-muted-foreground">Saldo Tersedia</p>
                    <p class="mt-1 text-xl font-bold text-green-600">
                        {{ fmt(affiliate.available_balance) }}
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <!-- Info -->
                <div class="flex flex-col gap-3 rounded-xl border bg-card p-5">
                    <h2 class="font-semibold">Informasi</h2>
                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between">
                            <span class="text-muted-foreground"
                                >Kode Referral</span
                            ><span class="font-mono font-medium">{{
                                affiliate.referral_code
                            }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-muted-foreground">Bergabung</span
                            ><span>{{ affiliate.created_at }}</span>
                        </div>
                        <div
                            v-if="affiliate.approved_at"
                            class="flex justify-between"
                        >
                            <span class="text-muted-foreground">Disetujui</span
                            ><span>{{ affiliate.approved_at }}</span>
                        </div>
                        <div v-if="affiliate.bio" class="flex flex-col gap-1">
                            <span class="text-muted-foreground">Bio</span
                            ><span>{{ affiliate.bio }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-muted-foreground">Komisi</span>
                            <span
                                v-if="affiliate.commission_rate !== null"
                                class="inline-flex items-center gap-1 rounded-full bg-violet-100 px-2 py-0.5 text-xs font-medium text-violet-700"
                            >
                                Khusus
                                {{
                                    parseFloat(
                                        String(affiliate.commission_rate),
                                    )
                                }}%
                            </span>
                            <span v-else class="text-xs text-muted-foreground"
                                >Global</span
                            >
                        </div>
                    </div>
                    <h2 class="border-t pt-2 font-semibold">Bank</h2>
                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between">
                            <span class="text-muted-foreground">Bank</span
                            ><span>{{ affiliate.bank_name ?? '-' }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-muted-foreground"
                                >No. Rekening</span
                            ><span>{{
                                affiliate.bank_account_number ?? '-'
                            }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-muted-foreground">A/N</span
                            ><span>{{
                                affiliate.bank_account_name ?? '-'
                            }}</span>
                        </div>
                    </div>
                </div>

                <!-- Commissions -->
                <div class="flex flex-col gap-3 rounded-xl border bg-card p-5">
                    <h2 class="font-semibold">Komisi Terbaru</h2>
                    <div
                        v-for="c in affiliate.commissions"
                        :key="c.id"
                        class="flex items-center justify-between border-b py-1 text-sm last:border-0"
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
                        v-if="!affiliate.commissions.length"
                        class="py-4 text-center text-sm text-muted-foreground"
                    >
                        Belum ada komisi
                    </p>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
