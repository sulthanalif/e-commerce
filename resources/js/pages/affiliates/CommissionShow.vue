<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { ArrowLeft } from 'lucide-vue-next';
import { computed } from 'vue';

interface OrderItem {
    product_name: string;
    sku_code: string;
    quantity: number;
    price_at_purchase: number;
    subtotal: number;
}
interface CommissionItem {
    commission_rate: number;
    commission_amount: number;
    source: string | null;
}
interface Commission {
    id: string;
    status: string;
    order_total: number;
    commission_rate: number;
    commission_amount: number;
    created_at: string;
    affiliate: {
        id: string;
        name: string;
        email: string;
        referral_code: string;
        commission_rate: number | null;
    };
    commission_items: Record<string, CommissionItem>;
    order: {
        id: string;
        order_number: string;
        grand_total: number;
        status: string;
        items: OrderItem[];
    } | null;
}

const props = defineProps<{ commission: Commission }>();
const page = usePage();
const flash = computed(
    () => (page.props as any).flash as { success?: string; error?: string },
);

const approve = () =>
    router.patch(route('affiliate-commissions.approve', props.commission.id));
const markPaid = () =>
    router.patch(route('affiliate-commissions.mark-paid', props.commission.id));
const cancel = () =>
    router.patch(route('affiliate-commissions.cancel', props.commission.id));

const statusBadge = (s: string) =>
    (({
        pending: 'secondary',
        approved: 'default',
        paid: 'default',
        cancelled: 'destructive',
    })[s] as any) ?? 'secondary';
const fmt = (n: number) => 'Rp ' + n.toLocaleString('id-ID');

const breadcrumbs = [
    { title: 'Affiliate' },
    { title: 'Komisi', href: route('affiliate-commissions.index') },
    {
        title:
            '#' +
            (props.commission.order?.order_number ??
                props.commission.id.slice(0, 8)),
    },
];
</script>

<template>
    <Head
        :title="`Komisi #${commission.order?.order_number ?? commission.id.slice(0, 8)}`"
    />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-6">
            <!-- Header -->
            <div class="flex items-center gap-3">
                <Link :href="route('affiliate-commissions.index')">
                    <Button variant="ghost" size="sm"
                        ><ArrowLeft class="mr-1 h-4 w-4" />Kembali</Button
                    >
                </Link>
                <div class="flex-1">
                    <h1 class="text-2xl font-bold">Detail Komisi</h1>
                    <p class="text-sm text-muted-foreground">
                        {{ commission.created_at }}
                    </p>
                </div>
                <Badge
                    :variant="statusBadge(commission.status)"
                    class="px-3 py-1 text-sm capitalize"
                >
                    {{ commission.status }}
                </Badge>
            </div>

            <div
                v-if="flash.success"
                class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700"
            >
                {{ flash.success }}
            </div>
            <div
                v-if="(page.props as any).errors?.general"
                class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-600"
            >
                {{ (page.props as any).errors.general }}
            </div>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <!-- Affiliate Info -->
                <div class="flex flex-col gap-3 rounded-xl border bg-card p-5">
                    <h2 class="font-semibold">Informasi Affiliate</h2>
                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between">
                            <span class="text-muted-foreground">Nama</span>
                            <Link
                                :href="
                                    route(
                                        'affiliates.show',
                                        commission.affiliate.id,
                                    )
                                "
                                class="font-medium hover:underline"
                            >
                                {{ commission.affiliate.name }}
                            </Link>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-muted-foreground">Email</span>
                            <span>{{ commission.affiliate.email }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-muted-foreground"
                                >Kode Referral</span
                            >
                            <span class="font-mono font-medium">{{
                                commission.affiliate.referral_code
                            }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-muted-foreground"
                                >Tipe Komisi</span
                            >
                            <span
                                v-if="
                                    commission.affiliate.commission_rate !==
                                    null
                                "
                                class="inline-flex items-center rounded-full bg-violet-100 px-2 py-0.5 text-xs font-medium text-violet-700"
                            >
                                Track B — Khusus
                                {{
                                    parseFloat(
                                        String(
                                            commission.affiliate
                                                .commission_rate,
                                        ),
                                    )
                                }}%
                            </span>
                            <span v-else class="text-xs text-muted-foreground"
                                >Track A — Global</span
                            >
                        </div>
                    </div>
                </div>

                <!-- Commission Summary -->
                <div class="flex flex-col gap-3 rounded-xl border bg-card p-5">
                    <h2 class="font-semibold">Ringkasan Komisi</h2>
                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between">
                            <span class="text-muted-foreground"
                                >Total Order</span
                            >
                            <span>{{ fmt(commission.order_total) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-muted-foreground"
                                >Rate Efektif</span
                            >
                            <span>{{ commission.commission_rate }}%</span>
                        </div>
                        <div class="flex justify-between border-t pt-2">
                            <span class="font-medium">Total Komisi</span>
                            <span class="text-base font-bold text-green-600">{{
                                fmt(commission.commission_amount)
                            }}</span>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div
                        v-if="
                            commission.status === 'pending' ||
                            commission.status === 'approved'
                        "
                        class="mt-1 flex flex-col gap-2 border-t pt-3"
                    >
                        <Button
                            v-if="commission.status === 'pending'"
                            @click="approve"
                            class="w-full"
                            >Setujui Komisi</Button
                        >
                        <Button
                            v-if="commission.status === 'approved'"
                            @click="markPaid"
                            class="w-full"
                            >Tandai Dibayar</Button
                        >
                        <Button
                            v-if="
                                commission.status === 'pending' ||
                                commission.status === 'approved'
                            "
                            variant="outline"
                            @click="cancel"
                            class="w-full border-red-300 text-red-600 hover:bg-red-50"
                        >
                            Batalkan Komisi
                        </Button>
                    </div>
                </div>
            </div>

            <!-- Order Items -->
            <div
                v-if="commission.order"
                class="flex flex-col gap-3 rounded-xl border bg-card p-5"
            >
                <div class="flex items-center justify-between">
                    <h2 class="font-semibold">Item Order</h2>
                    <div class="flex items-center gap-2">
                        <span class="text-xs text-muted-foreground"
                            >#{{ commission.order.order_number }}</span
                        >
                        <Badge
                            :variant="statusBadge(commission.order.status)"
                            class="text-xs capitalize"
                        >
                            {{ commission.order.status }}
                        </Badge>
                    </div>
                </div>
                <div class="overflow-hidden rounded-lg border">
                    <table class="w-full text-sm">
                        <thead class="border-b bg-muted/50">
                            <tr>
                                <th class="px-4 py-2 text-left font-medium">
                                    SKU
                                </th>
                                <th class="px-4 py-2 text-center font-medium">
                                    Qty
                                </th>
                                <th class="px-4 py-2 text-right font-medium">
                                    Harga
                                </th>
                                <th class="px-4 py-2 text-right font-medium">
                                    Subtotal
                                </th>
                                <th class="px-4 py-2 text-right font-medium">
                                    Rate
                                </th>
                                <th class="px-4 py-2 text-right font-medium">
                                    Komisi
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="item in commission.order.items"
                                :key="item.sku_code"
                                class="border-b last:border-0"
                            >
                                <td
                                    class="px-4 py-3 font-mono text-xs text-muted-foreground"
                                >
                                    {{ item.sku_code }}
                                </td>
                                <td class="px-4 py-3 text-center">
                                    {{ item.quantity }}
                                </td>
                                <td class="px-4 py-3 text-right">
                                    {{ fmt(item.price_at_purchase) }}
                                </td>
                                <td class="px-4 py-3 text-right font-medium">
                                    {{ fmt(item.subtotal) }}
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <template
                                        v-if="
                                            commission.commission_items[
                                                item.sku_code
                                            ]
                                        "
                                    >
                                        <span class="font-medium"
                                            >{{
                                                commission.commission_items[
                                                    item.sku_code
                                                ].commission_rate.toFixed(2)
                                            }}%</span
                                        >
                                        <span
                                            class="block text-xs text-muted-foreground"
                                            >{{
                                                commission.commission_items[
                                                    item.sku_code
                                                ].source ?? 'Rate Global'
                                            }}</span
                                        >
                                    </template>
                                    <span v-else class="text-muted-foreground"
                                        >—</span
                                    >
                                </td>
                                <td
                                    class="px-4 py-3 text-right font-medium text-green-600"
                                >
                                    {{
                                        commission.commission_items[
                                            item.sku_code
                                        ]
                                            ? fmt(
                                                  commission.commission_items[
                                                      item.sku_code
                                                  ].commission_amount,
                                              )
                                            : '—'
                                    }}
                                </td>
                            </tr>
                        </tbody>
                        <tfoot class="border-t bg-muted/30 text-sm">
                            <tr class="text-muted-foreground">
                                <td colspan="3" class="px-4 py-2 text-right">
                                    Grand Total Order
                                </td>
                                <td
                                    class="px-4 py-2 text-right font-medium text-foreground"
                                >
                                    {{ fmt(commission.order.grand_total) }}
                                </td>
                                <td class="px-4 py-2 text-right text-xs">
                                    {{ commission.commission_rate }}% efektif
                                </td>
                                <td
                                    class="px-4 py-2 text-right font-bold text-green-600"
                                >
                                    {{ fmt(commission.commission_amount) }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
