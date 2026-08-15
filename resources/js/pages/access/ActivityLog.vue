<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import DatePicker from '@/components/ui/date-picker/DatePicker.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem, type PaginatedResponse } from '@/types';
import { Head, router } from '@inertiajs/vue3';
import { ChevronDown, ChevronRight, Search, X } from 'lucide-vue-next';
import { ref } from 'vue';

interface LogChange {
    label: string;
    before: string;
    after: string;
}

interface LogItem {
    label: string;
    changes?: LogChange[];
}

interface LogProperties {
    changes?: LogChange[];
    items?: LogItem[];
    total?: number;
    truncated?: boolean;
}

interface LogEntry {
    id: string;
    actor_label: string;
    module: string;
    action: string;
    description: string;
    subject_label: string | null;
    properties: LogProperties | null;
    ip_address: string | null;
    created_at: string;
}

const props = defineProps<{
    logs: PaginatedResponse<LogEntry>;
    filters: Record<string, string>;
    adminUsers: { id: string; name: string }[];
    modules: Record<string, string>;
    actions: Record<string, string>;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Manajemen Akses', href: '#' },
    { title: 'Log Aktivitas', href: route('activity-logs.index') },
];

const form = ref<Record<string, string>>({ ...props.filters });

function cleanParams() {
    return Object.fromEntries(
        Object.entries(form.value).filter(([, v]) => v && v !== '_all'),
    );
}

function applyFilter() {
    router.get(
        route('activity-logs.index'),
        { ...cleanParams(), page: 1 },
        { preserveScroll: true },
    );
}

function clearFilter() {
    form.value = {};
    router.get(route('activity-logs.index'), {}, { preserveScroll: true });
}

function goToPage(page: number) {
    router.get(
        route('activity-logs.index'),
        { ...cleanParams(), page },
        { preserveScroll: true },
    );
}

const expanded = ref<Set<string>>(new Set());

function hasDetail(log: LogEntry) {
    return Boolean(
        log.properties?.changes?.length || log.properties?.items?.length,
    );
}

function toggleDetail(id: string) {
    const next = new Set(expanded.value);
    next.has(id) ? next.delete(id) : next.add(id);
    expanded.value = next;
}

const actionVariant: Record<
    string,
    'default' | 'secondary' | 'destructive' | 'outline'
> = {
    login: 'default',
    logout: 'secondary',
    login_failed: 'destructive',
    create: 'default',
    update: 'secondary',
    delete: 'destructive',
    approve_payment: 'default',
    process_order: 'default',
    request_pickup: 'default',
    bulk_pickup: 'outline',
    cancel_order: 'destructive',
    bulk_update: 'secondary',
    bulk_delete: 'destructive',
    import: 'default',
};
</script>

<template>
    <Head title="Log Aktivitas" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex-1 space-y-4 p-6">
            <div>
                <h2 class="text-2xl font-bold tracking-tight">Log Aktivitas</h2>
                <p class="text-sm text-muted-foreground">
                    Rekam jejak seluruh aksi admin dan sistem
                </p>
            </div>

            <!-- Filter Bar -->
            <Card data-tour="log-filter">
                <CardContent class="pt-5">
                    <div
                        class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4"
                    >
                        <div class="space-y-1">
                            <Label>Cari</Label>
                            <Input
                                v-model="form.search"
                                class="w-full"
                                placeholder="Deskripsi, aktor, IP..."
                                @keyup.enter="applyFilter"
                            />
                        </div>

                        <div class="space-y-1">
                            <Label>Modul</Label>
                            <Select v-model="form.module">
                                <SelectTrigger class="w-full">
                                    <SelectValue placeholder="Semua Modul" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="_all"
                                        >Semua Modul</SelectItem
                                    >
                                    <SelectItem
                                        v-for="(label, key) in props.modules"
                                        :key="key"
                                        :value="key"
                                    >
                                        {{ label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        <div class="space-y-1">
                            <Label>Aksi</Label>
                            <Select v-model="form.action">
                                <SelectTrigger class="w-full">
                                    <SelectValue placeholder="Semua Aksi" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="_all"
                                        >Semua Aksi</SelectItem
                                    >
                                    <SelectItem
                                        v-for="(label, key) in props.actions"
                                        :key="key"
                                        :value="key"
                                    >
                                        {{ label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        <div class="space-y-1">
                            <Label>Pengguna</Label>
                            <Select v-model="form.user_id">
                                <SelectTrigger class="w-full">
                                    <SelectValue placeholder="Semua Pengguna" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="_all"
                                        >Semua Pengguna</SelectItem
                                    >
                                    <SelectItem
                                        v-for="u in props.adminUsers"
                                        :key="u.id"
                                        :value="u.id"
                                    >
                                        {{ u.name }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        <div class="space-y-1">
                            <Label>Dari Tanggal</Label>
                            <DatePicker
                                v-model="form.date_from"
                                placeholder="Dari tanggal"
                            />
                        </div>

                        <div class="space-y-1">
                            <Label>Sampai Tanggal</Label>
                            <DatePicker
                                v-model="form.date_to"
                                placeholder="Sampai tanggal"
                            />
                        </div>

                        <div class="flex items-end gap-2">
                            <Button class="flex-1" @click="applyFilter">
                                <Search class="mr-2 h-4 w-4" />
                                Filter
                            </Button>
                            <Button variant="outline" @click="clearFilter">
                                <X class="h-4 w-4" />
                            </Button>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <!-- Table -->
            <Card data-tour="log-table">
                <div class="overflow-x-auto rounded-md">
                    <Table>
                        <colgroup>
                            <col class="w-10" />
                            <!-- Toggle detail -->
                            <col class="w-40" />
                            <!-- Waktu -->
                            <col class="w-40" />
                            <!-- Aktor -->
                            <col class="w-28" />
                            <!-- Modul -->
                            <col class="w-36" />
                            <!-- Aksi -->
                            <col />
                            <!-- Deskripsi (sisa ruang) -->
                            <col class="w-36" />
                            <!-- IP Address -->
                        </colgroup>
                        <TableHeader>
                            <TableRow>
                                <TableHead />
                                <TableHead class="whitespace-nowrap"
                                    >Waktu</TableHead
                                >
                                <TableHead>Aktor</TableHead>
                                <TableHead>Modul</TableHead>
                                <TableHead>Aksi</TableHead>
                                <TableHead>Deskripsi</TableHead>
                                <TableHead class="whitespace-nowrap"
                                    >IP Address</TableHead
                                >
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <template
                                v-for="log in props.logs.data"
                                :key="log.id"
                            >
                            <TableRow>
                                <TableCell class="align-top">
                                    <button
                                        v-if="hasDetail(log)"
                                        type="button"
                                        class="rounded p-1 text-muted-foreground hover:bg-muted"
                                        :aria-expanded="expanded.has(log.id)"
                                        :aria-label="
                                            expanded.has(log.id)
                                                ? 'Sembunyikan detail'
                                                : 'Lihat detail perubahan'
                                        "
                                        @click="toggleDetail(log.id)"
                                    >
                                        <ChevronDown
                                            v-if="expanded.has(log.id)"
                                            class="h-4 w-4"
                                        />
                                        <ChevronRight v-else class="h-4 w-4" />
                                    </button>
                                </TableCell>
                                <TableCell
                                    class="text-xs whitespace-nowrap text-muted-foreground"
                                >
                                    {{ log.created_at }}
                                </TableCell>
                                <TableCell
                                    class="font-medium whitespace-nowrap"
                                >
                                    {{ log.actor_label }}
                                </TableCell>
                                <TableCell class="text-sm whitespace-nowrap">
                                    {{
                                        props.modules[log.module] ?? log.module
                                    }}
                                </TableCell>
                                <TableCell>
                                    <Badge
                                        :variant="
                                            actionVariant[log.action] ??
                                            'outline'
                                        "
                                        class="whitespace-nowrap"
                                    >
                                        {{
                                            props.actions[log.action] ??
                                            log.action
                                        }}
                                    </Badge>
                                </TableCell>
                                <TableCell class="break-words">
                                    <div class="text-sm">
                                        {{ log.description }}
                                    </div>
                                    <div
                                        v-if="log.subject_label"
                                        class="text-xs text-muted-foreground"
                                    >
                                        {{ log.subject_label }}
                                    </div>
                                </TableCell>
                                <TableCell
                                    class="font-mono text-xs whitespace-nowrap text-muted-foreground"
                                >
                                    {{ log.ip_address ?? '-' }}
                                </TableCell>
                            </TableRow>

                            <!-- Detail perubahan -->
                            <TableRow
                                v-if="expanded.has(log.id) && log.properties"
                                class="bg-muted/40 hover:bg-muted/40"
                            >
                                <TableCell />
                                <TableCell colspan="5" class="space-y-4 py-4">
                                    <!-- Perubahan pada subjek utama -->
                                    <div
                                        v-if="log.properties.changes?.length"
                                        class="overflow-x-auto"
                                    >
                                        <table class="w-full text-xs">
                                            <thead
                                                class="text-muted-foreground"
                                            >
                                                <tr class="text-left">
                                                    <th class="py-1 pr-4 font-medium">Field</th>
                                                    <th class="py-1 pr-4 font-medium">Sebelum</th>
                                                    <th class="py-1 font-medium">Sesudah</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr
                                                    v-for="(c, i) in log.properties.changes"
                                                    :key="i"
                                                    class="border-t border-border/50"
                                                >
                                                    <td class="py-1 pr-4 font-medium">{{ c.label }}</td>
                                                    <td class="py-1 pr-4 text-muted-foreground line-through">{{ c.before }}</td>
                                                    <td class="py-1 font-medium">{{ c.after }}</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>

                                    <!-- Daftar item terdampak (bulk / SKU) -->
                                    <div
                                        v-if="log.properties.items?.length"
                                        class="space-y-2"
                                    >
                                        <div
                                            v-for="(item, i) in log.properties.items"
                                            :key="i"
                                            class="rounded border border-border/50 bg-background px-3 py-2"
                                        >
                                            <div class="text-xs font-semibold">
                                                {{ item.label }}
                                            </div>
                                            <div
                                                v-for="(c, j) in item.changes ?? []"
                                                :key="j"
                                                class="text-xs text-muted-foreground"
                                            >
                                                {{ c.label }}:
                                                <span class="line-through">{{ c.before }}</span>
                                                →
                                                <span class="font-medium text-foreground">{{ c.after }}</span>
                                            </div>
                                        </div>

                                        <p
                                            v-if="log.properties.truncated"
                                            class="text-xs text-muted-foreground"
                                        >
                                            Menampilkan
                                            {{ log.properties.items.length }} dari
                                            {{ log.properties.total }} item.
                                        </p>
                                    </div>
                                </TableCell>
                            </TableRow>
                            </template>

                            <TableRow v-if="props.logs.data.length === 0">
                                <TableCell
                                    colspan="7"
                                    class="py-10 text-center text-muted-foreground"
                                >
                                    Tidak ada log yang ditemukan
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                </div>

                <!-- Pagination -->
                <div
                    class="flex items-center justify-between border-t px-4 py-3"
                >
                    <p class="text-sm text-muted-foreground">
                        Menampilkan {{ props.logs.from ?? 0 }}–{{
                            props.logs.to ?? 0
                        }}
                        dari {{ props.logs.total }} log
                    </p>
                    <div class="flex gap-1">
                        <Button
                            variant="outline"
                            size="sm"
                            :disabled="props.logs.current_page <= 1"
                            @click="goToPage(props.logs.current_page - 1)"
                        >
                            Sebelumnya
                        </Button>
                        <Button
                            variant="outline"
                            size="sm"
                            :disabled="
                                props.logs.current_page >= props.logs.last_page
                            "
                            @click="goToPage(props.logs.current_page + 1)"
                        >
                            Berikutnya
                        </Button>
                    </div>
                </div>
            </Card>
        </div>
    </AppLayout>
</template>
