<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

interface Withdrawal {
    id: string; amount: number; bank_name: string;
    bank_account_number: string; bank_account_name: string;
    status: string; admin_note: string | null; paid_at: string | null; created_at: string;
}
interface Bank { bank_name: string | null; bank_account_number: string | null; bank_account_name: string | null }
interface Paginated { data: Withdrawal[]; current_page: number; last_page: number; total: number; links: any[] }

const props = defineProps<{
    withdrawals: Paginated;
    filters: { status?: string };
    min_withdrawal: number;
    available_balance: number;
    bank: Bank;
}>();

const page  = usePage();
const flash = computed(() => (page.props as any).flash as { success?: string; error?: string });
const showForm = ref(false);
const statusFilter = ref(props.filters.status ?? '');

const form = useForm({
    amount: props.min_withdrawal,
    bank_name:           props.bank.bank_name ?? '',
    bank_account_number: props.bank.bank_account_number ?? '',
    bank_account_name:   props.bank.bank_account_name ?? '',
});

const doFilter = () => router.get(route('affiliate-dashboard.withdrawals'), { status: statusFilter.value }, { preserveState: true, replace: true });
const submit = () => form.post(route('affiliate-dashboard.withdrawals.store'), {
    onSuccess: () => { showForm.value = false; form.reset('amount'); },
});

const fmt = (n: number) => 'Rp ' + n.toLocaleString('id-ID');
const statusBadge = (s: string) => ({ pending: 'secondary', approved: 'default', rejected: 'destructive', paid: 'default' }[s] as any ?? 'secondary');
const statusLabel = (s: string) => ({ pending: 'Menunggu', approved: 'Disetujui', rejected: 'Ditolak', paid: 'Dibayar' }[s] ?? s);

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
                    <p class="text-sm text-muted-foreground mt-1">Saldo tersedia: <strong class="text-green-600">{{ fmt(available_balance) }}</strong></p>
                </div>
                <Button @click="showForm = !showForm" :disabled="available_balance < min_withdrawal">
                    {{ showForm ? 'Batal' : 'Ajukan Penarikan' }}
                </Button>
            </div>

            <div v-if="flash.success" class="rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm px-4 py-3">{{ flash.success }}</div>
            <div v-if="available_balance < min_withdrawal && !withdrawals.data.length" class="rounded-lg bg-yellow-50 border border-yellow-200 text-yellow-700 text-sm px-4 py-3">
                Saldo minimal penarikan adalah {{ fmt(min_withdrawal) }}.
            </div>

            <!-- Form penarikan -->
            <form v-if="showForm" @submit.prevent="submit" class="rounded-xl border bg-card p-5 flex flex-col gap-4">
                <h2 class="font-semibold border-b pb-2">Form Penarikan</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="flex flex-col gap-1.5 md:col-span-2">
                        <Label>Jumlah (Rp)</Label>
                        <Input type="number" :min="min_withdrawal" :max="available_balance" v-model="form.amount" />
                        <p class="text-xs text-muted-foreground">Min: {{ fmt(min_withdrawal) }} | Tersedia: {{ fmt(available_balance) }}</p>
                        <p v-if="form.errors.amount" class="text-xs text-red-500">{{ form.errors.amount }}</p>
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <Label>Nama Bank</Label>
                        <Input v-model="form.bank_name" placeholder="BCA, Mandiri, BNI..." />
                        <p v-if="form.errors.bank_name" class="text-xs text-red-500">{{ form.errors.bank_name }}</p>
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <Label>Nomor Rekening</Label>
                        <Input v-model="form.bank_account_number" placeholder="1234567890" />
                        <p v-if="form.errors.bank_account_number" class="text-xs text-red-500">{{ form.errors.bank_account_number }}</p>
                    </div>
                    <div class="flex flex-col gap-1.5 md:col-span-2">
                        <Label>Nama Pemilik Rekening</Label>
                        <Input v-model="form.bank_account_name" placeholder="Nama sesuai buku tabungan" />
                        <p v-if="form.errors.bank_account_name" class="text-xs text-red-500">{{ form.errors.bank_account_name }}</p>
                    </div>
                </div>
                <div class="flex gap-2">
                    <Button type="submit" :disabled="form.processing">{{ form.processing ? 'Mengirim...' : 'Ajukan' }}</Button>
                    <Button type="button" variant="ghost" @click="showForm = false">Batal</Button>
                </div>
            </form>

            <!-- Filter -->
            <div class="flex gap-2">
                <select v-model="statusFilter" @change="doFilter" class="h-9 rounded-md border border-input bg-background px-3 text-sm">
                    <option value="">Semua Status</option>
                    <option value="pending">Menunggu</option>
                    <option value="approved">Disetujui</option>
                    <option value="rejected">Ditolak</option>
                    <option value="paid">Dibayar</option>
                </select>
            </div>

            <!-- Table -->
            <div class="rounded-xl border bg-card overflow-hidden">
                <table class="w-full text-sm">
                    <thead class="border-b bg-muted/50">
                        <tr>
                            <th class="px-4 py-3 text-right font-medium">Jumlah</th>
                            <th class="px-4 py-3 text-left font-medium">Bank</th>
                            <th class="px-4 py-3 text-left font-medium">Status</th>
                            <th class="px-4 py-3 text-left font-medium">Tanggal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="w in withdrawals.data" :key="w.id" class="border-b last:border-0 hover:bg-muted/30">
                            <td class="px-4 py-3 text-right font-semibold">{{ fmt(w.amount) }}</td>
                            <td class="px-4 py-3">
                                <div>{{ w.bank_name }}</div>
                                <div class="text-xs text-muted-foreground">{{ w.bank_account_number }} — {{ w.bank_account_name }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <Badge :variant="statusBadge(w.status)" class="capitalize">{{ statusLabel(w.status) }}</Badge>
                                <p v-if="w.admin_note" class="text-xs text-muted-foreground mt-1">{{ w.admin_note }}</p>
                            </td>
                            <td class="px-4 py-3 text-muted-foreground">
                                <div>{{ w.created_at }}</div>
                                <div v-if="w.paid_at" class="text-xs">Dibayar: {{ w.paid_at }}</div>
                            </td>
                        </tr>
                        <tr v-if="!withdrawals.data.length">
                            <td colspan="4" class="px-4 py-8 text-center text-muted-foreground">Belum ada permintaan penarikan</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="withdrawals.last_page > 1" class="flex gap-1">
                <template v-for="link in withdrawals.links" :key="link.label">
                    <Link v-if="link.url" :href="link.url" preserve-scroll>
                        <Button variant="outline" size="sm" :class="{ 'bg-primary text-primary-foreground': link.active }" v-html="link.label" />
                    </Link>
                    <Button v-else variant="ghost" size="sm" disabled v-html="link.label" />
                </template>
            </div>
        </div>
    </AppLayout>
</template>
