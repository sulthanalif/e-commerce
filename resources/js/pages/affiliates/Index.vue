<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { CheckCircle, Eye, Search, XCircle } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface Affiliate {
    id: string;
    referral_code: string;
    status: string;
    rule_names: string[];
    approved_at: string | null;
    created_at: string;
    user: { name: string; email: string; avatar: string | null };
}

interface Paginated {
    data: Affiliate[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    links: { url: string | null; label: string; active: boolean }[];
}

const props = defineProps<{
    affiliates: Paginated;
    filters: { search?: string; status?: string };
}>();

const page = usePage();
const flash = computed(
    () => (page.props as any).flash as { success?: string; error?: string },
);
const authPermissions = (page.props.auth as any).permissions as Record<
    string,
    boolean
>;
const canApprove = computed(() => !!authPermissions['affiliate-approve']);
const search = ref(props.filters.search ?? '');
const statusFilter = ref(props.filters.status ?? '');

const doSearch = () => {
    router.get(
        route('affiliates.index'),
        { search: search.value, status: statusFilter.value },
        { preserveState: true, replace: true },
    );
};

const approve = (id: string) => router.patch(route('affiliates.approve', id));
const suspend = (id: string) => router.patch(route('affiliates.suspend', id));

const statusBadge = (s: string) =>
    (({
        pending: 'secondary',
        active: 'default',
        suspended: 'destructive',
    })[s] as any) ?? 'secondary';

const breadcrumbs = [
    { title: 'Affiliate', href: route('affiliates.index') },
    { title: 'Daftar Affiliate' },
];
</script>

<template>
    <Head title="Daftar Affiliate" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-4 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold">Daftar Affiliate</h1>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Total {{ affiliates.total }} affiliate terdaftar
                    </p>
                </div>
            </div>

            <div
                v-if="flash.success"
                class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700"
            >
                {{ flash.success }}
            </div>
            <div
                v-if="flash.error"
                class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-600"
            >
                {{ flash.error }}
            </div>

            <div class="flex gap-2">
                <div class="relative max-w-sm flex-1">
                    <Search
                        class="absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <Input
                        v-model="search"
                        placeholder="Cari nama atau email..."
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
                    <option value="active">Aktif</option>
                    <option value="suspended">Ditangguhkan</option>
                </select>
                <Button variant="outline" @click="doSearch">Filter</Button>
            </div>

            <div class="overflow-hidden rounded-xl border bg-card">
                <table class="w-full text-sm">
                    <thead class="border-b bg-muted/50">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium">
                                Nama
                            </th>
                            <th class="px-4 py-3 text-left font-medium">
                                Kode Referral
                            </th>
                            <th class="px-4 py-3 text-left font-medium">
                                Status
                            </th>
                            <th class="px-4 py-3 text-left font-medium">
                                Komisi
                            </th>
                            <th class="px-4 py-3 text-left font-medium">
                                Bergabung
                            </th>
                            <th class="px-4 py-3 text-right font-medium">
                                Aksi
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="a in affiliates.data"
                            :key="a.id"
                            class="border-b last:border-0 hover:bg-muted/30"
                        >
                            <td class="px-4 py-3">
                                <div class="font-medium">{{ a.user.name }}</div>
                                <div class="text-xs text-muted-foreground">
                                    {{ a.user.email }}
                                </div>
                            </td>
                            <td class="px-4 py-3 font-mono text-xs">
                                {{ a.referral_code }}
                            </td>
                            <td class="px-4 py-3">
                                <Badge
                                    :variant="statusBadge(a.status)"
                                    class="capitalize"
                                    >{{ a.status }}</Badge
                                >
                            </td>
                            <td class="px-4 py-3">
                                <template v-if="a.rule_names.length">
                                    <div class="flex flex-col gap-0.5">
                                        <span
                                            v-for="name in a.rule_names"
                                            :key="name"
                                            class="inline-block w-fit rounded-full bg-violet-100 px-2 py-0.5 text-xs font-medium text-violet-700"
                                        >
                                            {{ name }}
                                        </span>
                                    </div>
                                </template>
                                <span
                                    v-else
                                    class="text-xs text-muted-foreground"
                                    >Global</span
                                >
                            </td>
                            <td class="px-4 py-3 text-muted-foreground">
                                {{ a.created_at }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex justify-end gap-1">
                                    <Link
                                        :href="route('affiliates.show', a.id)"
                                    >
                                        <Button variant="ghost" size="sm"
                                            ><Eye class="h-4 w-4"
                                        /></Button>
                                    </Link>
                                    <Button
                                        v-if="
                                            a.status === 'pending' && canApprove
                                        "
                                        variant="ghost"
                                        size="sm"
                                        @click="approve(a.id)"
                                        class="text-green-600 hover:text-green-700"
                                    >
                                        <CheckCircle class="h-4 w-4" />
                                    </Button>
                                    <Button
                                        v-if="
                                            a.status === 'active' && canApprove
                                        "
                                        variant="ghost"
                                        size="sm"
                                        @click="suspend(a.id)"
                                        class="text-orange-500 hover:text-orange-600"
                                    >
                                        <XCircle class="h-4 w-4" />
                                    </Button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!affiliates.data.length">
                            <td
                                colspan="5"
                                class="px-4 py-8 text-center text-muted-foreground"
                            >
                                Belum ada affiliate
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div v-if="affiliates.last_page > 1" class="flex gap-1">
                <template v-for="link in affiliates.links" :key="link.label">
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
