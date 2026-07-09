<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { Pencil, Plus, Search, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface BreakdownItem {
    name?: string;
    code?: string;
    rate: number | null;
}
interface Rule {
    id: string;
    name: string;
    type: 'category' | 'brand' | 'sku';
    commission_rate: number | null;
    is_active: boolean;
    effective_status: 'active' | 'scheduled' | 'expired' | 'inactive';
    start_date: string | null;
    end_date: string | null;
    target_label: string;
    affiliates: string[];
    breakdown: {
        categories: BreakdownItem[];
        brands: BreakdownItem[];
        regular_skus: BreakdownItem[];
        excluded_count: number;
    };
}
interface Paginated {
    data: Rule[];
    current_page: number;
    last_page: number;
    total: number;
    links: any[];
}

const props = defineProps<{
    rules: Paginated;
    filters: { search?: string; type?: string };
}>();
const page = usePage();
const flash = computed(
    () => (page.props as any).flash as { success?: string; error?: string },
);
const search = ref(props.filters.search ?? '');
const typeFilter = ref(props.filters.type ?? '');

const doSearch = () =>
    router.get(
        route('affiliate-commission-rules.index'),
        { search: search.value, type: typeFilter.value },
        { preserveState: true, replace: true },
    );
const toggle = (id: string) =>
    router.patch(route('affiliate-commission-rules.toggle', id));
const destroy = (id: string, name: string) => {
    if (confirm(`Hapus rule "${name}"?`))
        router.delete(route('affiliate-commission-rules.destroy', id));
};

const typeBadge = (t: string) =>
    (({ category: 'outline', brand: 'secondary', sku: 'default' })[t] as any) ??
    'outline';
const typeLabel = (t: string) =>
    ({ category: 'Kategori', brand: 'Brand', sku: 'SKU' })[t] ?? t;

const statusLabel: Record<string, string> = {
    active: 'Aktif',
    scheduled: 'Terjadwal',
    expired: 'Berakhir',
    inactive: 'Nonaktif',
};
const statusClass: Record<string, string> = {
    active: 'bg-green-100 text-green-700',
    scheduled: 'bg-blue-100 text-blue-700',
    expired: 'bg-gray-100 text-gray-500',
    inactive: 'bg-muted text-muted-foreground',
};

const fmt = (rate: number | null, fallback: number | null) =>
    rate !== null
        ? `${parseFloat(String(rate))}%`
        : fallback !== null
          ? `${parseFloat(String(fallback))}% (default)`
          : 'Global';

const breadcrumbs = [{ title: 'Affiliate' }, { title: 'Rule Komisi Khusus' }];
</script>

<template>
    <Head title="Rule Komisi Khusus" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-4 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold">Rule Komisi Khusus</h1>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Total {{ rules.total }} rule
                    </p>
                </div>
                <Link :href="route('affiliate-commission-rules.create')">
                    <Button class="gap-1.5"
                        ><Plus class="h-4 w-4" /> Buat Rule Komisi</Button
                    >
                </Link>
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
                        placeholder="Cari nama rule..."
                        class="pl-9"
                        @keyup.enter="doSearch"
                    />
                </div>
                <select
                    v-model="typeFilter"
                    @change="doSearch"
                    class="h-9 rounded-md border border-input bg-background px-3 text-sm"
                >
                    <option value="">Semua Tipe</option>
                    <option value="category">Kategori</option>
                    <option value="brand">Brand</option>
                    <option value="sku">SKU</option>
                </select>
            </div>

            <div class="overflow-hidden rounded-xl border bg-card">
                <table class="w-full text-sm">
                    <thead class="border-b bg-muted/50">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium">
                                Nama Rule
                            </th>
                            <th class="px-4 py-3 text-left font-medium">
                                Tipe
                            </th>
                            <th class="px-4 py-3 text-left font-medium">
                                Target
                            </th>
                            <th class="px-4 py-3 text-left font-medium">
                                Affiliate
                            </th>
                            <th class="px-4 py-3 text-left font-medium">
                                Rincian Rate
                            </th>
                            <th class="px-4 py-3 text-center font-medium">
                                Status
                            </th>
                            <th class="px-4 py-3 text-right font-medium">
                                Aksi
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="r in rules.data"
                            :key="r.id"
                            class="border-b last:border-0 hover:bg-muted/30"
                        >
                            <td class="px-4 py-3 font-medium">{{ r.name }}</td>
                            <td class="px-4 py-3">
                                <Badge
                                    :variant="typeBadge(r.type)"
                                    class="capitalize"
                                    >{{ typeLabel(r.type) }}</Badge
                                >
                            </td>
                            <td
                                class="max-w-[200px] truncate px-4 py-3 text-xs text-muted-foreground"
                                :title="r.target_label"
                            >
                                {{ r.target_label }}
                            </td>
                            <td class="px-4 py-3 text-xs text-muted-foreground">
                                <template v-if="r.affiliates.length <= 2">{{
                                    r.affiliates.join(', ')
                                }}</template>
                                <template v-else
                                    >{{
                                        r.affiliates.slice(0, 2).join(', ')
                                    }}
                                    +{{ r.affiliates.length - 2 }}</template
                                >
                            </td>
                            <td class="max-w-[260px] px-4 py-3 text-xs">
                                <!-- Tipe Kategori -->
                                <template v-if="r.type === 'category'">
                                    <div
                                        v-for="c in r.breakdown.categories"
                                        :key="c.name"
                                        class="flex items-center justify-between gap-2 py-0.5"
                                    >
                                        <span
                                            class="truncate text-muted-foreground"
                                            >{{ c.name }}</span
                                        >
                                        <span class="shrink-0 font-semibold">{{
                                            fmt(c.rate, r.commission_rate)
                                        }}</span>
                                    </div>
                                    <div
                                        v-if="r.breakdown.regular_skus.length"
                                        class="mt-1 border-t pt-1"
                                    >
                                        <div
                                            v-for="s in r.breakdown
                                                .regular_skus"
                                            :key="s.code"
                                            class="flex items-center justify-between gap-2 py-0.5"
                                        >
                                            <span
                                                class="truncate font-mono text-muted-foreground"
                                                >{{ s.code }}</span
                                            >
                                            <span
                                                class="shrink-0 font-semibold"
                                                >{{
                                                    fmt(
                                                        s.rate,
                                                        r.commission_rate,
                                                    )
                                                }}</span
                                            >
                                        </div>
                                        <span
                                            class="text-muted-foreground italic"
                                            >↑ SKU tambahan</span
                                        >
                                    </div>
                                    <div
                                        v-if="r.breakdown.excluded_count"
                                        class="mt-1 text-red-500"
                                    >
                                        Kecuali
                                        {{ r.breakdown.excluded_count }} SKU
                                    </div>
                                    <div
                                        class="mt-1 flex items-center justify-between gap-2 border-t pt-1"
                                    >
                                        <span
                                            class="text-muted-foreground italic"
                                            >Lainnya</span
                                        >
                                        <span class="shrink-0 font-semibold">{{
                                            r.commission_rate !== null
                                                ? parseFloat(
                                                      String(r.commission_rate),
                                                  ) + '%'
                                                : 'Global'
                                        }}</span>
                                    </div>
                                </template>

                                <!-- Tipe Brand -->
                                <template v-else-if="r.type === 'brand'">
                                    <div
                                        v-for="b in r.breakdown.brands"
                                        :key="b.name"
                                        class="flex items-center justify-between gap-2 py-0.5"
                                    >
                                        <span
                                            class="truncate text-muted-foreground"
                                            >{{ b.name }}</span
                                        >
                                        <span class="shrink-0 font-semibold">{{
                                            fmt(b.rate, r.commission_rate)
                                        }}</span>
                                    </div>
                                    <div
                                        v-if="r.breakdown.regular_skus.length"
                                        class="mt-1 border-t pt-1"
                                    >
                                        <div
                                            v-for="s in r.breakdown
                                                .regular_skus"
                                            :key="s.code"
                                            class="flex items-center justify-between gap-2 py-0.5"
                                        >
                                            <span
                                                class="truncate font-mono text-muted-foreground"
                                                >{{ s.code }}</span
                                            >
                                            <span
                                                class="shrink-0 font-semibold"
                                                >{{
                                                    fmt(
                                                        s.rate,
                                                        r.commission_rate,
                                                    )
                                                }}</span
                                            >
                                        </div>
                                        <span
                                            class="text-muted-foreground italic"
                                            >↑ SKU tambahan</span
                                        >
                                    </div>
                                    <div
                                        v-if="r.breakdown.excluded_count"
                                        class="mt-1 text-red-500"
                                    >
                                        Kecuali
                                        {{ r.breakdown.excluded_count }} SKU
                                    </div>
                                    <div
                                        class="mt-1 flex items-center justify-between gap-2 border-t pt-1"
                                    >
                                        <span
                                            class="text-muted-foreground italic"
                                            >Lainnya</span
                                        >
                                        <span class="shrink-0 font-semibold">{{
                                            r.commission_rate !== null
                                                ? parseFloat(
                                                      String(r.commission_rate),
                                                  ) + '%'
                                                : 'Global'
                                        }}</span>
                                    </div>
                                </template>

                                <!-- Tipe SKU -->
                                <template v-else>
                                    <div
                                        v-for="s in r.breakdown.regular_skus.slice(
                                            0,
                                            6,
                                        )"
                                        :key="s.code"
                                        class="flex items-center justify-between gap-2 py-0.5"
                                    >
                                        <span
                                            class="truncate font-mono text-muted-foreground"
                                            >{{ s.code }}</span
                                        >
                                        <span class="shrink-0 font-semibold">{{
                                            fmt(s.rate, r.commission_rate)
                                        }}</span>
                                    </div>
                                    <div
                                        v-if="
                                            r.breakdown.regular_skus.length > 6
                                        "
                                        class="mt-0.5 text-muted-foreground italic"
                                    >
                                        +{{
                                            r.breakdown.regular_skus.length - 6
                                        }}
                                        SKU lainnya
                                    </div>
                                    <div
                                        v-if="r.commission_rate !== null"
                                        class="mt-1 flex items-center justify-between gap-2 border-t pt-1"
                                    >
                                        <span
                                            class="text-muted-foreground italic"
                                            >Lainnya</span
                                        >
                                        <span class="shrink-0 font-semibold"
                                            >{{
                                                parseFloat(
                                                    String(r.commission_rate),
                                                )
                                            }}%</span
                                        >
                                    </div>
                                </template>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <div class="flex flex-col items-center gap-1.5">
                                    <span
                                        class="rounded-full px-2 py-0.5 text-xs font-medium"
                                        :class="statusClass[r.effective_status]"
                                    >
                                        {{ statusLabel[r.effective_status] }}
                                    </span>
                                    <button
                                        @click="toggle(r.id)"
                                        class="relative inline-flex h-5 w-9 items-center rounded-full transition-colors focus:outline-none"
                                        :class="
                                            r.is_active
                                                ? 'bg-primary'
                                                : 'bg-muted-foreground/30'
                                        "
                                        :title="
                                            r.is_active
                                                ? 'Nonaktifkan'
                                                : 'Aktifkan'
                                        "
                                    >
                                        <span
                                            class="inline-block h-3.5 w-3.5 transform rounded-full bg-white shadow transition-transform"
                                            :class="
                                                r.is_active
                                                    ? 'translate-x-4.5'
                                                    : 'translate-x-0.5'
                                            "
                                        />
                                    </button>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex justify-end gap-1">
                                    <Link
                                        :href="
                                            route(
                                                'affiliate-commission-rules.edit',
                                                r.id,
                                            )
                                        "
                                    >
                                        <Button variant="ghost" size="sm"
                                            ><Pencil class="h-4 w-4"
                                        /></Button>
                                    </Link>
                                    <Button
                                        variant="ghost"
                                        size="sm"
                                        class="text-red-500 hover:text-red-600"
                                        @click="destroy(r.id, r.name)"
                                    >
                                        <Trash2 class="h-4 w-4" />
                                    </Button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!rules.data.length">
                            <td
                                colspan="7"
                                class="px-4 py-8 text-center text-muted-foreground"
                            >
                                Belum ada rule komisi
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="rules.last_page > 1" class="flex gap-1">
                <template v-for="link in rules.links" :key="link.label">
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
