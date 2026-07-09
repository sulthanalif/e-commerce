<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, router } from '@inertiajs/vue3';
import {
    AlertCircle,
    AlertTriangle,
    ChevronDown,
    ChevronRight,
    FileText,
    Info,
    Search,
    X,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface LogEntry {
    datetime: string;
    level: string;
    message: string;
    trace: string;
}

const props = defineProps<{
    files: string[];
    selectedFile: string;
    entries: LogEntry[];
    total: number;
    page: number;
    perPage: number;
    filters: { file?: string; level?: string; search?: string };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Manajemen Akses', href: '#' },
    { title: 'Log Error', href: route('error-logs.index') },
];

const LEVELS = [
    'ERROR',
    'WARNING',
    'INFO',
    'DEBUG',
    'CRITICAL',
    'ALERT',
    'EMERGENCY',
    'NOTICE',
];

const search = ref(props.filters.search ?? '');
const level = ref(props.filters.level ?? '');
const expanded = ref<Set<number>>(new Set());

const totalPages = computed(() => Math.ceil(props.total / props.perPage));

function applyFilter(overrides: Record<string, string | number> = {}) {
    router.get(
        route('error-logs.index'),
        {
            file: props.selectedFile,
            level: level.value,
            search: search.value,
            page: 1,
            ...overrides,
        },
        { preserveScroll: true, preserveState: true },
    );
}

function clearSearch() {
    search.value = '';
    applyFilter();
}

function goPage(p: number) {
    router.get(
        route('error-logs.index'),
        {
            file: props.selectedFile,
            level: level.value,
            search: search.value,
            page: p,
        },
        { preserveScroll: true, preserveState: true },
    );
}

function selectFile(file: string) {
    router.get(
        route('error-logs.index'),
        { file, level: level.value, search: search.value, page: 1 },
        { preserveScroll: true },
    );
}

function toggleRow(i: number) {
    if (expanded.value.has(i)) {
        expanded.value.delete(i);
    } else {
        expanded.value.add(i);
    }
}

function levelColor(l: string): string {
    switch (l) {
        case 'ERROR':
        case 'CRITICAL':
        case 'ALERT':
        case 'EMERGENCY':
            return 'destructive';
        case 'WARNING':
            return 'secondary';
        default:
            return 'outline';
    }
}

function levelIcon(l: string) {
    switch (l) {
        case 'ERROR':
        case 'CRITICAL':
        case 'ALERT':
        case 'EMERGENCY':
            return AlertCircle;
        case 'WARNING':
            return AlertTriangle;
        default:
            return Info;
    }
}

function fileLabel(f: string): string {
    return f.replace('laravel-', '').replace('.log', '');
}
</script>

<template>
    <Head title="Log Error" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-col gap-4 p-4">
            <div class="flex items-center justify-between">
                <h1 class="text-xl font-semibold">Log Error</h1>
                <span class="text-sm text-muted-foreground"
                    >{{ total }} entri ditemukan</span
                >
            </div>

            <div class="flex gap-4">
                <!-- File list -->
                <Card class="w-48 shrink-0">
                    <CardContent class="p-2">
                        <p
                            class="mb-2 px-2 text-xs font-medium tracking-wide text-muted-foreground uppercase"
                        >
                            File Log
                        </p>
                        <button
                            v-for="file in files"
                            :key="file"
                            class="flex w-full items-center gap-2 rounded px-2 py-1.5 text-left text-sm transition-colors"
                            :class="
                                file === selectedFile
                                    ? 'bg-primary text-primary-foreground'
                                    : 'hover:bg-muted'
                            "
                            @click="selectFile(file)"
                        >
                            <FileText class="h-3.5 w-3.5 shrink-0" />
                            {{ fileLabel(file) }}
                        </button>
                    </CardContent>
                </Card>

                <!-- Main content -->
                <div class="flex min-w-0 flex-1 flex-col gap-3">
                    <!-- Filters -->
                    <div class="flex flex-wrap gap-2">
                        <div class="relative flex-1">
                            <Search
                                class="absolute top-2.5 left-2.5 h-4 w-4 text-muted-foreground"
                            />
                            <Input
                                v-model="search"
                                placeholder="Cari pesan error..."
                                class="pr-8 pl-8"
                                @keyup.enter="applyFilter()"
                            />
                            <button
                                v-if="search"
                                class="absolute top-2.5 right-2.5"
                                @click="clearSearch"
                            >
                                <X class="h-4 w-4 text-muted-foreground" />
                            </button>
                        </div>

                        <Select
                            v-model="level"
                            @update:modelValue="applyFilter()"
                        >
                            <SelectTrigger class="w-36">
                                <SelectValue placeholder="Semua Level" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="">Semua Level</SelectItem>
                                <SelectItem
                                    v-for="l in LEVELS"
                                    :key="l"
                                    :value="l"
                                    >{{ l }}</SelectItem
                                >
                            </SelectContent>
                        </Select>

                        <Button
                            variant="default"
                            size="sm"
                            @click="applyFilter()"
                            >Cari</Button
                        >
                    </div>

                    <!-- Log entries -->
                    <Card>
                        <CardContent class="p-0">
                            <div
                                v-if="entries.length === 0"
                                class="py-16 text-center text-sm text-muted-foreground"
                            >
                                Tidak ada log ditemukan.
                            </div>

                            <div
                                v-for="(entry, i) in entries"
                                :key="i"
                                class="border-b last:border-b-0"
                            >
                                <button
                                    class="flex w-full items-start gap-3 px-4 py-3 text-left transition-colors hover:bg-muted/50"
                                    @click="toggleRow(i)"
                                >
                                    <component
                                        :is="levelIcon(entry.level)"
                                        class="mt-0.5 h-4 w-4 shrink-0"
                                        :class="
                                            [
                                                'ERROR',
                                                'CRITICAL',
                                                'ALERT',
                                                'EMERGENCY',
                                            ].includes(entry.level)
                                                ? 'text-destructive'
                                                : entry.level === 'WARNING'
                                                  ? 'text-yellow-500'
                                                  : 'text-muted-foreground'
                                        "
                                    />
                                    <div class="min-w-0 flex-1">
                                        <div
                                            class="flex flex-wrap items-center gap-2"
                                        >
                                            <Badge
                                                :variant="
                                                    levelColor(entry.level)
                                                "
                                                class="shrink-0 text-xs"
                                            >
                                                {{ entry.level }}
                                            </Badge>
                                            <span
                                                class="text-xs text-muted-foreground"
                                                >{{ entry.datetime }}</span
                                            >
                                        </div>
                                        <p
                                            class="mt-1 truncate text-sm font-medium"
                                        >
                                            {{ entry.message }}
                                        </p>
                                    </div>
                                    <component
                                        :is="
                                            expanded.has(i)
                                                ? ChevronDown
                                                : ChevronRight
                                        "
                                        class="mt-0.5 h-4 w-4 shrink-0 text-muted-foreground"
                                    />
                                </button>

                                <div
                                    v-if="expanded.has(i) && entry.trace"
                                    class="border-t bg-muted/30 px-4 py-3"
                                >
                                    <pre
                                        class="overflow-x-auto font-mono text-xs break-all whitespace-pre-wrap text-foreground/80"
                                        >{{ entry.trace }}</pre
                                    >
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Pagination -->
                    <div
                        v-if="totalPages > 1"
                        class="flex items-center justify-between text-sm"
                    >
                        <span class="text-muted-foreground">
                            Halaman {{ page }} dari {{ totalPages }}
                        </span>
                        <div class="flex gap-1">
                            <Button
                                variant="outline"
                                size="sm"
                                :disabled="page <= 1"
                                @click="goPage(page - 1)"
                            >
                                Sebelumnya
                            </Button>
                            <Button
                                variant="outline"
                                size="sm"
                                :disabled="page >= totalPages"
                                @click="goPage(page + 1)"
                            >
                                Berikutnya
                            </Button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
