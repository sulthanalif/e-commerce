<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

interface Withdrawal {
    id: string;
    amount: number;
    bank_name: string;
    bank_account_number: string;
    bank_account_name: string;
    status: string;
    admin_note: string | null;
    paid_at: string | null;
    created_at: string;
}
interface BankAccount {
    id: string;
    display_name: string;
    bank_account_number: string;
    bank_account_name: string;
    is_default: boolean;
}
interface Paginated {
    data: Withdrawal[];
    current_page: number;
    last_page: number;
    total: number;
    links: any[];
}

const props = defineProps<{
    withdrawals: Paginated;
    filters: { status?: string };
    min_withdrawal: number;
    available_balance: number;
    bank_accounts: BankAccount[];
}>();

const page = usePage();
const flash = computed(
    () => (page.props as any).flash as { success?: string; error?: string },
);
const showForm = ref(false);
const statusFilter = ref(props.filters.status ?? '');

const defaultAccount =
    props.bank_accounts.find((a) => a.is_default) ??
    props.bank_accounts[0] ??
    null;

const form = useForm({
    amount: props.min_withdrawal,
    bank_account_id: defaultAccount?.id ?? '',
});

const selectedAccount = computed(
    () =>
        props.bank_accounts.find((a) => a.id === form.bank_account_id) ?? null,
);

const doFilter = () =>
    router.get(
        route('affiliate-dashboard.withdrawals'),
        { status: statusFilter.value },
        { preserveState: true, replace: true },
    );
const submit = () =>
    form.post(route('affiliate-dashboard.withdrawals.store'), {
        onSuccess: () => {
            showForm.value = false;
            form.reset('amount');
        },
    });

const fmt = (n: number) => 'Rp ' + n.toLocaleString('id-ID');
const statusBadge = (s: string) =>
    (({
        pending: 'secondary',
        approved: 'default',
        rejected: 'destructive',
        paid: 'default',
    })[s] as any) ?? 'secondary';
const statusLabel = (s: string) =>
    ({
        pending: 'Menunggu',
        approved: 'Disetujui',
        rejected: 'Ditolak',
        paid: 'Dibayar',
    })[s] ?? s;

const breadcrumbs = [
    { title: 'Dashboard Affiliate', href: route('affiliate-dashboard.index') },
    { title: 'Penarikan' },
];
</script>

<template>
    <Head title="Penarikan" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold">Penarikan</h1>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Saldo tersedia:
                        <strong class="text-green-600">{{
                            fmt(available_balance)
                        }}</strong>
                    </p>
                </div>
                <Button
                    @click="showForm = !showForm"
                    :disabled="
                        available_balance < min_withdrawal ||
                        !bank_accounts.length
                    "
                >
                    {{ showForm ? 'Batal' : 'Ajukan Penarikan' }}
                </Button>
            </div>

            <div
                v-if="flash.success"
                class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700"
            >
                {{ flash.success }}
            </div>

            <div
                v-if="!bank_accounts.length"
                class="rounded-lg border border-yellow-200 bg-yellow-50 px-4 py-3 text-sm text-yellow-800"
            >
                Kamu belum punya rekening tersimpan.
                <Link
                    :href="route('affiliate-dashboard.bank-accounts.index')"
                    class="font-medium underline"
                    >Tambah rekening</Link
                >
                terlebih dahulu sebelum mengajukan penarikan.
            </div>
            <div
                v-else-if="available_balance < min_withdrawal"
                class="rounded-lg border border-yellow-200 bg-yellow-50 px-4 py-3 text-sm text-yellow-700"
            >
                Saldo minimal penarikan adalah {{ fmt(min_withdrawal) }}.
            </div>

            <!-- Form penarikan -->
            <form
                v-if="showForm && bank_accounts.length"
                @submit.prevent="submit"
                class="flex flex-col gap-4 rounded-xl border bg-card p-5"
            >
                <h2 class="border-b pb-2 font-semibold">Form Penarikan</h2>
                <div class="flex flex-col gap-1.5">
                    <Label>Jumlah (Rp)</Label>
                    <Input
                        type="number"
                        :min="min_withdrawal"
                        :max="available_balance"
                        v-model="form.amount"
                    />
                    <p class="text-xs text-muted-foreground">
                        Min: {{ fmt(min_withdrawal) }} | Tersedia:
                        {{ fmt(available_balance) }}
                    </p>
                    <p v-if="form.errors.amount" class="text-xs text-red-500">
                        {{ form.errors.amount }}
                    </p>
                </div>
                <div class="flex flex-col gap-1.5">
                    <Label>Tujuan Rekening</Label>
                    <select
                        v-model="form.bank_account_id"
                        class="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                    >
                        <option
                            v-for="a in bank_accounts"
                            :key="a.id"
                            :value="a.id"
                        >
                            {{ a.display_name }} —
                            {{ a.bank_account_number }} ({{
                                a.bank_account_name
                            }}){{ a.is_default ? ' ★' : '' }}
                        </option>
                    </select>
                    <p
                        v-if="form.errors.bank_account_id"
                        class="text-xs text-red-500"
                    >
                        {{ form.errors.bank_account_id }}
                    </p>
                    <div
                        v-if="selectedAccount"
                        class="rounded-md border bg-muted/50 px-3 py-2 text-xs text-muted-foreground"
                    >
                        {{ selectedAccount.display_name }} &bull;
                        {{ selectedAccount.bank_account_number }} &bull;
                        {{ selectedAccount.bank_account_name }}
                    </div>
                    <Link
                        :href="route('affiliate-dashboard.bank-accounts.index')"
                        class="text-xs text-primary underline"
                        >Kelola rekening</Link
                    >
                </div>
                <div class="flex gap-2">
                    <Button type="submit" :disabled="form.processing">{{
                        form.processing ? 'Mengirim...' : 'Ajukan'
                    }}</Button>
                    <Button
                        type="button"
                        variant="ghost"
                        @click="showForm = false"
                        >Batal</Button
                    >
                </div>
            </form>

            <!-- Filter -->
            <div class="flex gap-2">
                <select
                    v-model="statusFilter"
                    @change="doFilter"
                    class="h-9 rounded-md border border-input bg-background px-3 text-sm"
                >
                    <option value="">Semua Status</option>
                    <option value="pending">Menunggu</option>
                    <option value="approved">Disetujui</option>
                    <option value="rejected">Ditolak</option>
                    <option value="paid">Dibayar</option>
                </select>
            </div>

            <!-- Table -->
            <div class="overflow-hidden rounded-xl border bg-card">
                <table class="w-full text-sm">
                    <thead class="border-b bg-muted/50">
                        <tr>
                            <th class="px-4 py-3 text-right font-medium">
                                Jumlah
                            </th>
                            <th class="px-4 py-3 text-left font-medium">
                                Rekening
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
                            v-for="w in withdrawals.data"
                            :key="w.id"
                            class="border-b last:border-0 hover:bg-muted/30"
                        >
                            <td class="px-4 py-3 text-right font-semibold">
                                {{ fmt(w.amount) }}
                            </td>
                            <td class="px-4 py-3">
                                <div>{{ w.bank_name }}</div>
                                <div class="text-xs text-muted-foreground">
                                    {{ w.bank_account_number }} —
                                    {{ w.bank_account_name }}
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <Badge
                                    :variant="statusBadge(w.status)"
                                    class="capitalize"
                                    >{{ statusLabel(w.status) }}</Badge
                                >
                                <p
                                    v-if="w.admin_note"
                                    class="mt-1 text-xs text-muted-foreground"
                                >
                                    {{ w.admin_note }}
                                </p>
                            </td>
                            <td class="px-4 py-3 text-muted-foreground">
                                <div>{{ w.created_at }}</div>
                                <div v-if="w.paid_at" class="text-xs">
                                    Dibayar: {{ w.paid_at }}
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!withdrawals.data.length">
                            <td
                                colspan="4"
                                class="px-4 py-8 text-center text-muted-foreground"
                            >
                                Belum ada permintaan penarikan
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="withdrawals.last_page > 1" class="flex gap-1">
                <template v-for="link in withdrawals.links" :key="link.label">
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
