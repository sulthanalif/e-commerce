<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

interface Commission {
    id: string;
    order_number: string;
    order_total: number;
    commission_rate: number;
    commission_amount: number;
    status: string;
    created_at: string;
}
interface Paginated {
    data: Commission[];
    current_page: number;
    last_page: number;
    total: number;
    links: any[];
}

const props = defineProps<{
    commissions: Paginated;
    filters: { status?: string };
}>();
const statusFilter = ref(props.filters.status ?? '');

const doFilter = () =>
    router.get(
        route('affiliate-dashboard.commissions'),
        { status: statusFilter.value },
        { preserveState: true, replace: true },
    );

const statusBadge = (s: string) =>
    (({
        pending: 'secondary',
        approved: 'default',
        paid: 'default',
        cancelled: 'destructive',
    })[s] as any) ?? 'secondary';
const statusLabel = (s: string) =>
    ({
        pending: 'Menunggu',
        approved: 'Disetujui',
        paid: 'Dibayar',
        cancelled: 'Dibatalkan',
    })[s] ?? s;
const fmt = (n: number) => 'Rp ' + n.toLocaleString('id-ID');

const breadcrumbs = [
    { title: 'Dashboard Affiliate', href: route('affiliate-dashboard.index') },
    { title: 'Komisi' },
];
</script>

<template>
    <Head title="Komisi Saya" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-4 p-6">
            <div>
                <h1 class="text-2xl font-bold">Komisi Saya</h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Total {{ commissions.total }} komisi
                </p>
            </div>

            <div class="flex gap-2">
                <select
                    v-model="statusFilter"
                    @change="doFilter"
                    class="h-9 rounded-md border border-input bg-background px-3 text-sm"
                >
                    <option value="">Semua Status</option>
                    <option value="pending">Menunggu Review</option>
                    <option value="approved">Disetujui</option>
                    <option value="paid">Dibayar</option>
                    <option value="cancelled">Dibatalkan</option>
                </select>
            </div>

            <div class="overflow-hidden rounded-xl border bg-card">
                <table class="w-full text-sm">
                    <thead class="border-b bg-muted/50">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium">
                                Order
                            </th>
                            <th class="px-4 py-3 text-right font-medium">
                                Total Order
                            </th>
                            <th class="px-4 py-3 text-right font-medium">
                                Rate
                            </th>
                            <th class="px-4 py-3 text-right font-medium">
                                Komisi
                            </th>
                            <th class="px-4 py-3 text-left font-medium">
                                Status
                            </th>
                            <th class="px-4 py-3 text-left font-medium">
                                Tanggal
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="c in commissions.data"
                            :key="c.id"
                            class="border-b last:border-0 hover:bg-muted/30"
                        >
                            <td class="px-4 py-3 font-medium">
                                #{{ c.order_number }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                {{ fmt(c.order_total) }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                {{ c.commission_rate }}%
                            </td>
                            <td
                                class="px-4 py-3 text-right font-semibold text-green-600"
                            >
                                {{ fmt(c.commission_amount) }}
                            </td>
                            <td class="px-4 py-3">
                                <Badge
                                    :variant="statusBadge(c.status)"
                                    class="capitalize"
                                    >{{ statusLabel(c.status) }}</Badge
                                >
                            </td>
                            <td class="px-4 py-3 text-muted-foreground">
                                {{ c.created_at }}
                            </td>
                        </tr>
                        <tr v-if="!commissions.data.length">
                            <td
                                colspan="6"
                                class="px-4 py-8 text-center text-muted-foreground"
                            >
                                Belum ada komisi
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="commissions.last_page > 1" class="flex gap-1">
                <template v-for="link in commissions.links" :key="link.label">
                    <Link v-if="link.url" :href="link.url" preserve-scroll>
                        <Button
                            variant="outline"
                            size="sm"
                            :class="{
                                'bg-primary text-primary-foreground':
                                    link.active,
                            }"
                            v-html="link.label"
                        />
                    </Link>
                    <Button
                        v-else
                        variant="ghost"
                        size="sm"
                        disabled
                        v-html="link.label"
                    />
                </template>
            </div>
        </div>
    </AppLayout>
</template>
