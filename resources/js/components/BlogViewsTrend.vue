<script setup lang="ts">
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { computed, ref } from 'vue';

export interface TrendPoint {
    start: string; // Y-m-d
    end: string; // Y-m-d (sama dengan start untuk data harian)
    views: number;
}

const props = defineProps<{
    trend: { daily: TrendPoint[]; weekly: TrendPoint[] };
}>();

type Mode = 'daily' | 'weekly';
const mode = ref<Mode>('daily');

const MODES: Record<Mode, { label: string; unit: string; subtitle: string }> = {
    daily: {
        label: 'Per hari',
        unit: 'hari',
        subtitle: 'Pembaca unik per hari, 30 hari terakhir.',
    },
    weekly: {
        label: 'Per minggu',
        unit: 'minggu',
        subtitle: 'Pembaca unik per minggu (Senin sampai Minggu), 12 minggu terakhir.',
    },
};

const points = computed(() => props.trend[mode.value]);

// Tanggal dari server berupa Y-m-d; dibaca sebagai tanggal lokal supaya tidak geser zona waktu.
const toDate = (s: string) => {
    const [y, m, d] = s.split('-').map(Number);
    return new Date(y, m - 1, d);
};
const fmtDay = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short' });
const fmtNum = new Intl.NumberFormat('id-ID');

const label = (p: TrendPoint) => fmtDay.format(toDate(p.start));
const periodLabel = (p: TrendPoint) =>
    p.start === p.end
        ? label(p)
        : `${label(p)} sampai ${fmtDay.format(toDate(p.end))}`;

const todayStr = (() => {
    const t = new Date();
    return `${t.getFullYear()}-${String(t.getMonth() + 1).padStart(2, '0')}-${String(t.getDate()).padStart(2, '0')}`;
})();
const isCurrent = (p: TrendPoint) => p.start <= todayStr && todayStr <= p.end;
const currentNote = computed(() =>
    mode.value === 'daily' ? 'hari ini, masih berjalan' : 'minggu ini, masih berjalan',
);

const total = computed(() => points.value.reduce((s, p) => s + p.views, 0));
const average = computed(() =>
    points.value.length ? Math.round(total.value / points.value.length) : 0,
);
const peak = computed(() =>
    points.value.reduce<TrendPoint | null>(
        (best, p) => (p.views > 0 && (!best || p.views > best.views) ? p : best),
        null,
    ),
);

// Sumbu Y: batas atas dibulatkan ke angka "bersih" supaya garis bantu mudah dibaca.
// Ruang ~10% di atas batang tertinggi untuk label nilainya.
const yMax = computed(() => {
    const target = Math.max(...points.value.map((p) => p.views), 0) * 1.1;
    if (target <= 4) return 4;
    const step = 10 ** Math.floor(Math.log10(target));
    for (const m of [1, 1.2, 1.5, 2, 2.5, 3, 4, 5, 6, 8, 10]) {
        // Garis tengah (yMax / 2) harus bilangan bulat: jumlah pembaca tidak pecahan.
        if (m * step >= target && Number.isInteger((m * step) / 2)) return m * step;
    }
    return 10 * step;
});
const ticks = computed(() => [yMax.value, yMax.value / 2, 0]);

// Label sumbu X dijarangkan untuk data harian (30 batang) supaya tidak bertabrakan.
const showXLabel = (i: number) => {
    const n = points.value.length;
    if (mode.value === 'weekly') return i % 2 === 0 || i === n - 1;
    return (n - 1 - i) % 5 === 0;
};

const active = ref<number | null>(null);
</script>

<template>
    <Card>
        <CardHeader
            class="flex flex-col gap-3 pb-2 sm:flex-row sm:items-start sm:justify-between"
        >
            <div class="space-y-1">
                <CardTitle class="text-base font-semibold">Tren Pembaca</CardTitle>
                <CardDescription>{{ MODES[mode].subtitle }}</CardDescription>
            </div>
            <Select v-model="mode">
                <SelectTrigger
                    class="h-9 w-full sm:w-40"
                    aria-label="Tampilkan tren pembaca"
                >
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem v-for="(m, key) in MODES" :key="key" :value="key">
                        {{ m.label }}
                    </SelectItem>
                </SelectContent>
            </Select>
        </CardHeader>

        <CardContent class="space-y-5">
            <!-- Ringkasan periode -->
            <dl class="grid grid-cols-3 items-end gap-3 text-sm">
                <div>
                    <dt class="text-xs text-muted-foreground">Total periode</dt>
                    <dd class="text-lg font-semibold">{{ fmtNum.format(total) }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-muted-foreground">
                        Rata-rata per {{ MODES[mode].unit }}
                    </dt>
                    <dd class="text-lg font-semibold">{{ fmtNum.format(average) }}</dd>
                </div>
                <div class="min-w-0">
                    <dt class="text-xs text-muted-foreground">Tertinggi</dt>
                    <dd class="truncate text-lg font-semibold">
                        <template v-if="peak">
                            {{ fmtNum.format(peak.views) }}
                            <span class="text-xs font-normal text-muted-foreground">
                                {{ periodLabel(peak) }}
                            </span>
                        </template>
                        <template v-else>-</template>
                    </dd>
                </div>
            </dl>

            <!-- Grafik -->
            <div
                v-if="total === 0"
                class="flex h-52 items-center justify-center rounded-lg border border-dashed text-sm text-muted-foreground"
            >
                Belum ada pembaca di periode ini.
            </div>

            <div v-else class="flex gap-2">
                <!-- Sumbu Y -->
                <div
                    class="flex h-52 flex-col justify-between pb-6 text-right text-[11px] tabular-nums text-muted-foreground"
                    aria-hidden="true"
                >
                    <span v-for="t in ticks" :key="t" class="-translate-y-1/2 leading-none">
                        {{ fmtNum.format(t) }}
                    </span>
                </div>

                <div class="relative min-w-0 flex-1">
                    <!-- Garis bantu -->
                    <div
                        class="pointer-events-none absolute inset-x-0 top-0 flex h-46 flex-col justify-between"
                        aria-hidden="true"
                    >
                        <div v-for="t in ticks" :key="t" class="h-px bg-border"></div>
                    </div>

                    <!-- Batang -->
                    <ul
                        class="relative flex h-46 items-end"
                        :aria-label="`Tren pembaca ${MODES[mode].label.toLowerCase()}`"
                    >
                        <li
                            v-for="(p, i) in points"
                            :key="p.start"
                            tabindex="0"
                            class="group relative flex h-full flex-1 cursor-default items-end justify-center px-px outline-none"
                            :aria-label="`${periodLabel(p)}: ${fmtNum.format(p.views)} pembaca${isCurrent(p) ? `, ${currentNote}` : ''}`"
                            @mouseenter="active = i"
                            @mouseleave="active = null"
                            @focus="active = i"
                            @blur="active = null"
                        >
                            <!-- Nilai di batang tertinggi (label selektif) -->
                            <span
                                v-if="peak && p.start === peak.start"
                                class="absolute text-[11px] font-semibold text-foreground"
                                :style="{ bottom: `calc(${(p.views / yMax) * 100}% + 4px)` }"
                                aria-hidden="true"
                            >
                                {{ fmtNum.format(p.views) }}
                            </span>
                            <div
                                class="w-full max-w-6 rounded-t-[4px] bg-primary transition-opacity"
                                :class="[
                                    active !== null && active !== i ? 'opacity-50' : '',
                                    isCurrent(p) ? 'opacity-70' : '',
                                ]"
                                :style="{ height: `${(p.views / yMax) * 100}%` }"
                            ></div>
                            <!-- Penanda fokus keyboard -->
                            <div
                                class="pointer-events-none absolute inset-0 rounded-sm ring-2 ring-ring ring-offset-1 opacity-0 group-focus-visible:opacity-100"
                            ></div>
                            <!-- Tooltip -->
                            <div
                                v-if="active === i"
                                role="tooltip"
                                class="pointer-events-none absolute bottom-full z-10 mb-1 whitespace-nowrap rounded-md bg-foreground px-2.5 py-1.5 text-xs text-background shadow"
                                :class="
                                    i < points.length / 4
                                        ? 'left-0'
                                        : i > (points.length * 3) / 4
                                          ? 'right-0'
                                          : 'left-1/2 -translate-x-1/2'
                                "
                            >
                                <strong class="font-semibold">{{ fmtNum.format(p.views) }} pembaca</strong>
                                <span class="block opacity-80">
                                    {{ periodLabel(p) }}<template v-if="isCurrent(p)"> ({{ currentNote }})</template>
                                </span>
                            </div>
                        </li>
                    </ul>

                    <!-- Sumbu X -->
                    <div class="flex h-6 items-end" aria-hidden="true">
                        <span
                            v-for="(p, i) in points"
                            :key="p.start"
                            class="flex-1 overflow-visible text-center text-[11px] whitespace-nowrap text-muted-foreground"
                        >
                            {{ showXLabel(i) ? label(p) : '' }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Tabel: angka yang sama tanpa harus hover -->
            <details class="text-sm">
                <summary
                    class="cursor-pointer rounded-sm text-muted-foreground hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                >
                    Lihat data dalam tabel
                </summary>
                <div class="mt-2 max-h-64 overflow-y-auto rounded-lg border">
                    <table class="w-full text-sm">
                        <thead class="sticky top-0 bg-muted/60 text-left text-xs text-muted-foreground">
                            <tr>
                                <th class="px-3 py-2 font-medium">Periode</th>
                                <th class="px-3 py-2 text-right font-medium">Pembaca</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="p in [...points].reverse()"
                                :key="p.start"
                                class="border-t"
                            >
                                <td class="px-3 py-1.5">
                                    {{ periodLabel(p) }}
                                    <span v-if="isCurrent(p)" class="text-xs text-muted-foreground">
                                        ({{ currentNote }})
                                    </span>
                                </td>
                                <td class="px-3 py-1.5 text-right tabular-nums">
                                    {{ fmtNum.format(p.views) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </details>
        </CardContent>
    </Card>
</template>
