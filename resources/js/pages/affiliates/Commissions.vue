<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Input } from '@/components/ui/input';
import { Search, Eye } from 'lucide-vue-next';

interface Commission {
    id: string; order_number: string; order_total: number;
    commission_rate: number; commission_amount: number;
    status: string; created_at: string;
    affiliate: { name: string; code: string };
}
interface Paginated { data: Commission[]; current_page: number; last_page: number; total: number; links: any[] }

const props = defineProps<{ commissions: Paginated; filters: { search?: string; status?: string } }>();
const page  = usePage();
const flash = computed(() => (page.props as any).flash as { success?: string; error?: string });
const authPermissions = (page.props.auth as any).permissions as Record<string, boolean>;
const canApprove = computed(() => !!authPermissions['affiliate-commission-approve']);
const search = ref(props.filters.search ?? '');
const statusFilter = ref(props.filters.status ?? '');

const selected = ref<Set<string>>(new Set());

const pendingIds = computed(() => props.commissions.data.filter(c => c.status === 'pending').map(c => c.id));
const allPendingSelected = computed(() =>
    pendingIds.value.length > 0 && pendingIds.value.every(id => selected.value.has(id))
);

const toggleAll = () => {
    if (allPendingSelected.value) selected.value = new Set();
    else selected.value = new Set(pendingIds.value);
};

const toggleOne = (id: string) => {
    const s = new Set(selected.value);
    if (s.has(id)) s.delete(id);
    else s.add(id);
    selected.value = s;
};

const doSearch = () => {
    selected.value = new Set();
    router.get(route('affiliate-commissions.index'), { search: search.value, status: statusFilter.value }, { preserveState: true, replace: true });
};

const approve  = (id: string) => router.patch(route('affiliate-commissions.approve', id));
const cancel   = (id: string) => router.patch(route('affiliate-commissions.cancel', id));
const bulkApprove = () => {
    if (!selected.value.size) return;
    router.post(route('affiliate-commissions.bulk-approve'), { ids: [...selected.value] }, {
        onSuccess: () => { selected.value = new Set(); },
    });
};

const statusBadge = (s: string) => ({ pending: 'secondary', approved: 'default', paid: 'default', cancelled: 'destructive' }[s] as any ?? 'secondary');
const fmt = (n: number) => 'Rp ' + n.toLocaleString('id-ID');

const breadcrumbs = [{ title: 'Affiliate' }, { title: 'Komisi' }];
</script>

<template>
    <Head title="Komisi Affiliate" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-4 p-6">
            <div>
                <h1 class="text-2xl font-bold">Komisi Affiliate</h1>
                <p class="text-sm text-muted-foreground mt-1">Total {{ commissions.total }} komisi</p>
            </div>

            <div v-if="flash.success" class="rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm px-4 py-3">{{ flash.success }}</div>

            <div class="flex items-center gap-2 flex-wrap">
                <div class="relative flex-1 max-w-sm">
                    <Search class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-muted-foreground" />
                    <Input v-model="search" placeholder="Cari nama affiliate..." class="pl-9" @keyup.enter="doSearch" />
                </div>
                <select v-model="statusFilter" @change="doSearch" class="h-9 rounded-md border border-input bg-background px-3 text-sm">
                    <option value="">Semua Status</option>
                    <option value="pending">Pending</option>
                    <option value="approved">Disetujui</option>
                    <option value="paid">Dibayar</option>
                    <option value="cancelled">Dibatalkan</option>
                </select>
                <Button
                    v-if="canApprove"
                    v-show="selected.size > 0"
                    @click="bulkApprove"
                    size="sm"
                    class="ml-auto"
                >
                    Setujui Terpilih ({{ selected.size }})
                </Button>
            </div>

            <div class="rounded-xl border bg-card overflow-hidden">
                <table class="w-full text-sm">
                    <thead class="border-b bg-muted/50">
                        <tr>
                            <th v-if="canApprove" class="px-4 py-3 w-10">
                                <input
                                    type="checkbox"
                                    :checked="allPendingSelected"
                                    :disabled="pendingIds.length === 0"
                                    @change="toggleAll"
                                    class="cursor-pointer w-4 h-4 accent-primary disabled:opacity-40"
                                />
                            </th>
                            <th class="px-4 py-3 text-left font-medium">Affiliate</th>
                            <th class="px-4 py-3 text-left font-medium">Order</th>
                            <th class="px-4 py-3 text-right font-medium">Total Order</th>
                            <th class="px-4 py-3 text-right font-medium">Rate</th>
                            <th class="px-4 py-3 text-right font-medium">Komisi</th>
                            <th class="px-4 py-3 text-left font-medium">Status</th>
                            <th class="px-4 py-3 text-right font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="c in commissions.data" :key="c.id" class="border-b last:border-0 hover:bg-muted/30">
                            <td v-if="canApprove" class="px-4 py-3">
                                <input
                                    v-if="c.status === 'pending'"
                                    type="checkbox"
                                    :checked="selected.has(c.id)"
                                    @change="toggleOne(c.id)"
                                    class="cursor-pointer w-4 h-4 accent-primary"
                                />
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium">{{ c.affiliate.name }}</div>
                                <div class="text-xs text-muted-foreground font-mono">{{ c.affiliate.code }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium">#{{ c.order_number }}</div>
                                <div class="text-xs text-muted-foreground">{{ c.created_at }}</div>
                            </td>
                            <td class="px-4 py-3 text-right">{{ fmt(c.order_total) }}</td>
                            <td class="px-4 py-3 text-right">{{ c.commission_rate }}%</td>
                            <td class="px-4 py-3 text-right font-semibold">{{ fmt(c.commission_amount) }}</td>
                            <td class="px-4 py-3"><Badge :variant="statusBadge(c.status)" class="capitalize">{{ c.status }}</Badge></td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex justify-end gap-1">
                                    <Link :href="route('affiliate-commissions.show', c.id)">
                                        <Button variant="ghost" size="sm"><Eye class="h-4 w-4" /></Button>
                                    </Link>
                                    <Button v-if="c.status === 'pending' && canApprove" size="sm" @click="approve(c.id)">Setujui</Button>
                                    <Button v-if="c.status === 'pending' && canApprove" variant="ghost" size="sm" @click="cancel(c.id)" class="text-red-500">Batalkan</Button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!commissions.data.length">
                            <td colspan="8" class="px-4 py-8 text-center text-muted-foreground">Belum ada komisi</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="commissions.last_page > 1" class="flex gap-1">
                <template v-for="link in commissions.links" :key="link.label">
                    <Link v-if="link.url" :href="link.url" preserve-scroll>
                        <Button variant="outline" size="sm" :class="{ 'bg-primary text-primary-foreground': link.active }" v-html="link.label" />
                    </Link>
                    <Button v-else variant="ghost" size="sm" disabled v-html="link.label" />
                </template>
            </div>
        </div>
    </AppLayout>
</template>
