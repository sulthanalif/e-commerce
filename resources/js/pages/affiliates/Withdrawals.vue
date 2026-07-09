<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { Eye, Search } from 'lucide-vue-next';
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
    affiliate: { name: string; code: string };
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
    filters: { search?: string; status?: string };
}>();
const page = usePage();
const flash = computed(
    () => (page.props as any).flash as { success?: string; error?: string },
);
const search = ref(props.filters.search ?? '');
const statusFilter = ref(props.filters.status ?? '');
const rejectId = ref<string | null>(null);
const rejectForm = useForm({ admin_note: '' });

const doSearch = () =>
    router.get(
        route('affiliate-withdrawals.index'),
        { search: search.value, status: statusFilter.value },
        { preserveState: true, replace: true },
    );
const approve = (id: string) =>
    router.patch(route('affiliate-withdrawals.approve', id));
const markPaid = (id: string) =>
    router.patch(route('affiliate-withdrawals.mark-paid', id));
const submitReject = () => {
    if (!rejectId.value) return;
    rejectForm.patch(route('affiliate-withdrawals.reject', rejectId.value), {
        onSuccess: () => {
            rejectId.value = null;
            rejectForm.reset();
        },
    });
};

const statusBadge = (s: string) =>
    (({
        pending: 'secondary',
        approved: 'default',
        rejected: 'destructive',
        paid: 'default',
    })[s] as any) ?? 'secondary';
const fmt = (n: number) => 'Rp ' + n.toLocaleString('id-ID');

const breadcrumbs = [{ title: 'Affiliate' }, { title: 'Penarikan' }];
</script>

<template>
    <Head title="Penarikan Affiliate" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-4 p-6">
            <div>
                <h1 class="text-2xl font-bold">Penarikan Affiliate</h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Total {{ withdrawals.total }} permintaan penarikan
                </p>
            </div>

            <div
                v-if="flash.success"
                class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700"
            >
                {{ flash.success }}
            </div>

            <div class="flex gap-2">
                <div class="relative max-w-sm flex-1">
                    <Search
                        class="absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <Input
                        v-model="search"
                        placeholder="Cari nama affiliate..."
                        class="pl-9"
                        @keyup.enter="doSearch"
                    />
                </div>
                <select
                    v-model="statusFilter"
                    @change="doSearch"
                    class="h-9 rounded-md border border-input bg-background px-3 text-sm"
                >
                    <option value="">Semua Status</option>
                    <option value="pending">Pending</option>
                    <option value="approved">Disetujui</option>
                    <option value="rejected">Ditolak</option>
                    <option value="paid">Sudah Dibayar</option>
                </select>
            </div>

            <div class="overflow-hidden rounded-xl border bg-card">
                <table class="w-full text-sm">
                    <thead class="border-b bg-muted/50">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium">
                                Affiliate
                            </th>
                            <th class="px-4 py-3 text-right font-medium">
                                Jumlah
                            </th>
                            <th class="px-4 py-3 text-left font-medium">
                                Bank
                            </th>
                            <th class="px-4 py-3 text-left font-medium">
                                Status
                            </th>
                            <th class="px-4 py-3 text-left font-medium">
                                Tanggal
                            </th>
                            <th class="px-4 py-3 text-right font-medium">
                                Aksi
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="w in withdrawals.data"
                            :key="w.id"
                            class="border-b last:border-0 hover:bg-muted/30"
                        >
                            <td class="px-4 py-3">
                                <div class="font-medium">
                                    {{ w.affiliate.name }}
                                </div>
                                <div
                                    class="font-mono text-xs text-muted-foreground"
                                >
                                    {{ w.affiliate.code }}
                                </div>
                            </td>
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
                                    >{{ w.status }}</Badge
                                >
                                <p
                                    v-if="w.admin_note"
                                    class="mt-1 text-xs text-muted-foreground"
                                >
                                    {{ w.admin_note }}
                                </p>
                            </td>
                            <td class="px-4 py-3 text-xs text-muted-foreground">
                                <div>{{ w.created_at }}</div>
                                <div v-if="w.paid_at">
                                    Dibayar: {{ w.paid_at }}
                                </div>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex justify-end gap-1">
                                    <Link
                                        :href="
                                            route(
                                                'affiliate-withdrawals.show',
                                                w.id,
                                            )
                                        "
                                    >
                                        <Button variant="ghost" size="sm"
                                            ><Eye class="h-4 w-4"
                                        /></Button>
                                    </Link>
                                    <Button
                                        v-if="w.status === 'pending'"
                                        size="sm"
                                        @click="approve(w.id)"
                                        >Setujui</Button
                                    >
                                    <Button
                                        v-if="w.status === 'pending'"
                                        variant="ghost"
                                        size="sm"
                                        @click="rejectId = w.id"
                                        class="text-red-500"
                                        >Tolak</Button
                                    >
                                    <Button
                                        v-if="w.status === 'approved'"
                                        size="sm"
                                        @click="markPaid(w.id)"
                                        >Tandai Dibayar</Button
                                    >
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!withdrawals.data.length">
                            <td
                                colspan="6"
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

        <!-- Reject Modal -->
        <div
            v-if="rejectId"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50"
            @click.self="rejectId = null"
        >
            <div class="w-full max-w-md rounded-xl bg-card p-6 shadow-xl">
                <h2 class="mb-3 font-semibold">Tolak Penarikan</h2>
                <form
                    @submit.prevent="submitReject"
                    class="flex flex-col gap-3"
                >
                    <div>
                        <Label>Alasan Penolakan</Label>
                        <Textarea
                            v-model="rejectForm.admin_note"
                            rows="3"
                            placeholder="Jelaskan alasan penolakan..."
                            class="mt-1"
                        />
                        <p
                            v-if="rejectForm.errors.admin_note"
                            class="mt-1 text-xs text-red-500"
                        >
                            {{ rejectForm.errors.admin_note }}
                        </p>
                    </div>
                    <div class="flex justify-end gap-2">
                        <Button
                            type="button"
                            variant="ghost"
                            @click="rejectId = null"
                            >Batal</Button
                        >
                        <Button
                            type="submit"
                            variant="destructive"
                            :disabled="rejectForm.processing"
                            >Tolak</Button
                        >
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
