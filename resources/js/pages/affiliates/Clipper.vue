<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    fmt,
    platformLabel,
    safetyBadge,
    safetyLabel,
    statusBadge,
    statusLabel,
} from '@/composables/useClipperFormatters';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

interface Submission {
    id: string;
    title: string;
    platform: string;
    status: string;
    safety_status: string;
    view_count: number;
    payment_amount: number | null;
    payment_status: string;
    created_at: string;
    affiliate: { name: string; code: string };
}
interface Paginated {
    data: Submission[];
    current_page: number;
    last_page: number;
    total: number;
    links: any[];
}

const props = defineProps<{
    submissions: Paginated;
    filters: { status?: string; platform?: string; search?: string };
}>();

const page = usePage();
const flash = computed(() => (page.props as any).flash as { success?: string });

const statusFilter = ref(props.filters.status ?? '');
const platformFilter = ref(props.filters.platform ?? '');
const search = ref(props.filters.search ?? '');

const doFilter = () =>
    router.get(
        route('clipper.index'),
        {
            status: statusFilter.value,
            platform: platformFilter.value,
            search: search.value,
        },
        { preserveState: true, replace: true },
    );

const breadcrumbs = [{ title: 'Admin' }, { title: 'Clipper Submissions' }];
</script>

<template>
    <Head title="Clipper Submissions" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-6">
            <div class="flex items-center justify-between">
                <h1 class="text-2xl font-bold">Clipper Submissions</h1>
                <span class="text-sm text-muted-foreground"
                    >{{ submissions.total }} submission</span
                >
            </div>

            <div
                v-if="flash.success"
                class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700"
            >
                {{ flash.success }}
            </div>

            <!-- Filters -->
            <div class="flex flex-wrap gap-2">
                <Input
                    v-model="search"
                    @keydown.enter="doFilter"
                    placeholder="Cari judul / nama affiliate..."
                    class="w-64"
                />
                <select
                    v-model="statusFilter"
                    @change="doFilter"
                    class="h-9 rounded-md border border-input bg-background px-3 text-sm"
                >
                    <option value="">Semua Status</option>
                    <option value="pending">Menunggu</option>
                    <option value="approved">Disetujui</option>
                    <option value="rejected">Ditolak</option>
                    <option value="flagged">Ditandai</option>
                </select>
                <select
                    v-model="platformFilter"
                    @change="doFilter"
                    class="h-9 rounded-md border border-input bg-background px-3 text-sm"
                >
                    <option value="">Semua Platform</option>
                    <option value="youtube">YouTube</option>
                    <option value="tiktok">TikTok</option>
                    <option value="instagram">Instagram</option>
                    <option value="facebook">Facebook</option>
                    <option value="vimeo">Vimeo</option>
                    <option value="other">Lainnya</option>
                </select>
            </div>

            <!-- Table -->
            <div class="overflow-hidden rounded-xl border bg-card">
                <table class="w-full text-sm">
                    <thead class="border-b bg-muted/50">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium">
                                Judul
                            </th>
                            <th class="px-4 py-3 text-left font-medium">
                                Affiliate
                            </th>
                            <th class="px-4 py-3 text-left font-medium">
                                Platform
                            </th>
                            <th class="px-4 py-3 text-left font-medium">
                                Status
                            </th>
                            <th class="px-4 py-3 text-right font-medium">
                                Views
                            </th>
                            <th class="px-4 py-3 text-right font-medium">
                                Payment
                            </th>
                            <th class="px-4 py-3 text-left font-medium">
                                Tanggal
                            </th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="s in submissions.data"
                            :key="s.id"
                            class="border-b last:border-0 hover:bg-muted/30"
                        >
                            <td class="px-4 py-3 font-medium">{{ s.title }}</td>
                            <td class="px-4 py-3">
                                <div>{{ s.affiliate.name }}</div>
                                <div class="text-xs text-muted-foreground">
                                    {{ s.affiliate.code }}
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="capitalize">{{
                                    platformLabel(s.platform)
                                }}</span>
                                <div>
                                    <Badge
                                        :variant="safetyBadge(s.safety_status)"
                                        class="text-xs"
                                        >{{
                                            safetyLabel(s.safety_status)
                                        }}</Badge
                                    >
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <Badge :variant="statusBadge(s.status)">{{
                                    statusLabel(s.status)
                                }}</Badge>
                            </td>
                            <td class="px-4 py-3 text-right">
                                {{ s.view_count.toLocaleString('id-ID') }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                <span v-if="s.payment_amount">{{
                                    fmt(s.payment_amount)
                                }}</span>
                                <span v-else class="text-muted-foreground"
                                    >—</span
                                >
                                <div
                                    v-if="s.payment_amount"
                                    class="text-xs"
                                    :class="
                                        s.payment_status === 'paid'
                                            ? 'text-green-600'
                                            : 'text-muted-foreground'
                                    "
                                >
                                    {{
                                        s.payment_status === 'paid'
                                            ? 'Dibayar'
                                            : 'Belum'
                                    }}
                                </div>
                            </td>
                            <td class="px-4 py-3 text-muted-foreground">
                                {{ s.created_at }}
                            </td>
                            <td class="px-4 py-3">
                                <Button as-child size="sm" variant="outline">
                                    <Link :href="route('clipper.show', s.id)"
                                        >Detail</Link
                                    >
                                </Button>
                            </td>
                        </tr>
                        <tr v-if="!submissions.data.length">
                            <td
                                colspan="8"
                                class="px-4 py-8 text-center text-muted-foreground"
                            >
                                Belum ada submission
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div v-if="submissions.last_page > 1" class="flex gap-1">
                <template v-for="link in submissions.links" :key="link.label">
                    <a
                        v-if="link.url"
                        :href="link.url"
                        class="rounded border px-3 py-1 text-sm"
                        :class="
                            link.active
                                ? 'bg-primary text-primary-foreground'
                                : 'hover:bg-muted'
                        "
                        v-html="link.label"
                    />
                    <span
                        v-else
                        class="rounded border px-3 py-1 text-sm text-muted-foreground"
                        v-html="link.label"
                    />
                </template>
            </div>
        </div>
    </AppLayout>
</template>
