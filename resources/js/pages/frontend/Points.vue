<script setup lang="ts">
import LandingLayout from '@/layouts/LandingLayout.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

interface PointEntry {
    id: string;
    points: number;
    type: string;
    note: string | null;
    order_number: string | null;
    created_at: string;
}

interface Paginated {
    data: PointEntry[];
    current_page: number;
    last_page: number;
    total: number;
    links: { url: string | null; label: string; active: boolean }[];
}

const props = defineProps<{
    balance: number;
    totalEarned: number;
    history: Paginated;
    rules: {
        rupiah_per_point: number;
        multiplier: number;
        twin_date: boolean;
        payday: boolean;
        payday_from: number;
        custom: string | null;
    };
    nextReset: string | null;
    checkin: {
        enabled: boolean;
        checked_today: boolean;
        streak: number;
        cycle_day: number;
        cycle: number;
        next_points: number;
        days: number[];
    };
}>();

const fmt = (n: number) => new Intl.NumberFormat('id-ID').format(n);

// ListFormat: "A, B, dan C" untuk tiga promo, bukan "A dan B dan C".
const promoDays = new Intl.ListFormat('id').format(
    [
        props.rules.custom && `tanggal ${props.rules.custom}`,
        props.rules.twin_date && 'tanggal kembar (1/1, 2/2, sampai 12/12)',
        props.rules.payday && `tanggal ${props.rules.payday_from} sampai akhir bulan`,
    ].filter((s): s is string => !!s),
);

// --- Check-in harian ---
const page = usePage();
const checkinError = computed(() => (page.props.errors as Record<string, string>)?.checkin);
const checkingIn = ref(false);
const days = computed(() => Array.from({ length: props.checkin.cycle }, (_, i) => i + 1));
const dayPoints = (d: number) => props.checkin.days[d - 1];
const weekTotal = computed(() => props.checkin.days.reduce((a, b) => a + b, 0));
// Hari yang poinnya di atas hari paling kecil diberi warna oranye, supaya hari besar kelihatan.
const isBigDay = (d: number) => dayPoints(d) > Math.min(...props.checkin.days);
const checkinText = computed(() => {
    const c = props.checkin;
    if (c.checked_today) return `Sudah check-in hari ini, ${c.streak} hari berturut-turut. Kembali besok untuk +${fmt(c.next_points)} poin.`;
    if (c.streak > 0) return `${c.streak} hari berturut-turut. Check-in hari ini supaya hitunganmu tidak mulai dari awal.`;
    return `Check-in ${c.cycle} hari berturut-turut untuk total +${fmt(weekTotal.value)} poin.`;
});
const doCheckin = () => {
    checkingIn.value = true;
    router.post('/my-points/checkin', {}, { preserveScroll: true, onFinish: () => (checkingIn.value = false) });
};

// Label paginator Laravel berbahasa Inggris dan berisi entitas HTML.
const pageLabel = (label: string) =>
    label.includes('Previous') ? 'Sebelumnya' : label.includes('Next') ? 'Berikutnya' : label;
</script>

<template>
    <LandingLayout>
        <Head title="Poin Saya" />

        <main id="jp-main-content" class="jp-page-main">
            <div class="jp-breadcrumb-wrap">
                <div class="jp-container">
                    <ol class="jp-breadcrumb-list">
                        <li class="jp-breadcrumb-item"><Link href="/">Home</Link></li>
                        <li class="jp-breadcrumb-item"><Link href="/account">Akun</Link></li>
                        <li class="jp-breadcrumb-item active">Poin Saya</li>
                    </ol>
                </div>
            </div>

            <section class="jp-section jp-section-sm">
                <div class="jp-container pts">
                    <h1 class="pts-title">Poin Saya</h1>

                    <!-- Saldo jadi satu-satunya titik fokus; aturan poin ditaruh di sebelahnya karena itu yang ditanya pembeli saat saldonya masih 0. -->
                    <div class="pts-summary">
                        <div class="pts-balance">
                            <p class="pts-label">Saldo poin</p>
                            <p class="pts-number">{{ fmt(balance) }}</p>
                            <p class="pts-sub">Total diperoleh sejak awal: {{ fmt(totalEarned) }} poin</p>
                            <p v-if="nextReset" class="pts-reset">Saldo direset pada {{ nextReset }}.</p>
                            <Link href="/my-points/rewards" class="pts-btn">Tukar poin</Link>
                        </div>
                        <div class="pts-rules">
                            <p class="pts-label">Cara mendapat poin</p>
                            <ul>
                                <li>
                                    1 poin untuk setiap belanja
                                    <strong>Rp {{ fmt(rules.rupiah_per_point) }}</strong>.
                                    Poin masuk setelah pesanan selesai.
                                </li>
                                <li v-if="checkin.enabled">
                                    Check-in harian: total <strong>+{{ fmt(weekTotal) }} poin</strong> untuk {{ checkin.cycle }} hari berturut-turut.
                                </li>
                                <li v-if="promoDays && rules.multiplier > 1">
                                    Belanja di {{ promoDays }}:
                                    <strong class="pts-accent">{{ rules.multiplier }}x poin</strong>.
                                </li>
                            </ul>
                        </div>
                    </div>

                    <section v-if="checkin.enabled" class="pts-checkin" aria-labelledby="pts-checkin-title">
                        <div class="pts-checkin-head">
                            <div>
                                <h2 id="pts-checkin-title" class="pts-checkin-title">Check-in harian</h2>
                                <p class="pts-checkin-text">{{ checkinText }}</p>
                            </div>
                            <button
                                type="button"
                                class="pts-btn pts-checkin-btn"
                                :disabled="checkin.checked_today || checkingIn"
                                @click="doCheckin"
                            >
                                <template v-if="checkingIn">Menyimpan...</template>
                                <template v-else-if="checkin.checked_today">Sudah check-in</template>
                                <template v-else>Check-in +{{ fmt(checkin.next_points) }} poin</template>
                            </button>
                        </div>
                        <ol class="pts-days" :aria-label="`Progres ${checkin.cycle} hari, ${checkin.cycle_day} hari terisi`">
                            <li
                                v-for="d in days"
                                :key="d"
                                :class="['pts-day', { 'is-done': d <= checkin.cycle_day, 'is-bonus': isBigDay(d) }]"
                            >
                                <span class="pts-day-num"><span class="pts-day-word">Hari </span>{{ d }}</span>
                                <span class="pts-day-pts">+{{ fmt(dayPoints(d)) }}</span>
                            </li>
                        </ol>
                        <p v-if="checkinError" role="alert" class="pts-checkin-error">{{ checkinError }}</p>
                    </section>

                    <h2 class="pts-h2">Riwayat poin</h2>

                    <div v-if="history.data.length === 0" class="pts-empty">
                        <p class="pts-empty-title">Belum ada poin yang masuk</p>
                        <p>Poin pertamamu muncul di sini setelah ada pesanan yang selesai.</p>
                        <Link href="/shop" class="pts-btn">Belanja sekarang</Link>
                    </div>

                    <ul v-else class="pts-list">
                        <li v-for="entry in history.data" :key="entry.id" class="pts-row">
                            <div class="pts-row-main">
                                <p class="pts-row-note">
                                    {{ entry.note ?? (entry.points >= 0 ? 'Poin diperoleh' : 'Poin digunakan') }}
                                </p>
                                <p class="pts-row-meta">
                                    {{ entry.created_at }}
                                    <template v-if="entry.order_number">
                                        ·
                                        <Link :href="`/order/${entry.order_number}`">{{ entry.order_number }}</Link>
                                    </template>
                                </p>
                            </div>
                            <p :class="['pts-row-amount', entry.points >= 0 ? 'is-plus' : 'is-minus']">
                                {{ entry.points >= 0 ? '+' : '' }}{{ fmt(entry.points) }}
                            </p>
                        </li>
                    </ul>

                    <nav v-if="history.last_page > 1" class="pts-pages" aria-label="Halaman riwayat poin">
                        <Link
                            v-for="link in history.links"
                            :key="link.label"
                            :href="link.url ?? ''"
                            :class="['pts-page', { 'is-active': link.active, 'is-disabled': !link.url }]"
                            :aria-current="link.active ? 'page' : undefined"
                        >
                            {{ pageLabel(link.label) }}
                        </Link>
                    </nav>
                </div>
            </section>
        </main>
    </LandingLayout>
</template>

<style scoped>
.pts {
    max-width: 760px;
}
.pts-title {
    font-size: var(--jp-text-2xl);
    font-weight: 700;
    color: var(--jp-gray-900);
    margin: 0 0 var(--jp-space-6);
}
.pts-summary {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.3fr);
    border: 1px solid var(--jp-gray-200);
    border-radius: var(--jp-radius-lg);
    background: #fff;
}
.pts-balance,
.pts-rules {
    padding: var(--jp-space-6);
}
.pts-rules {
    border-left: 1px solid var(--jp-gray-200);
    background: var(--jp-gray-50);
    border-radius: 0 var(--jp-radius-lg) var(--jp-radius-lg) 0;
}
.pts-label {
    font-size: var(--jp-text-sm);
    font-weight: 600;
    color: var(--jp-gray-600);
    margin: 0 0 var(--jp-space-2);
}
.pts-number {
    font-size: var(--jp-text-4xl);
    font-weight: 800;
    line-height: 1;
    color: var(--jp-primary);
    font-variant-numeric: tabular-nums;
    margin: 0;
}
.pts-reset {
    font-size: var(--jp-text-sm);
    color: #92400e;
    margin: var(--jp-space-1) 0 0;
}
.pts-sub {
    font-size: var(--jp-text-sm);
    color: var(--jp-gray-600);
    margin: var(--jp-space-3) 0 0;
}
.pts-rules ul {
    margin: 0;
    padding-left: 1.1rem;
    font-size: var(--jp-text-sm);
    line-height: 1.6;
    color: var(--jp-gray-700);
}
.pts-rules li + li {
    margin-top: var(--jp-space-2);
}
.pts-rules strong {
    color: var(--jp-gray-900);
}
/* Satu aksen oranye untuk promo pengali, digelapkan agar kontras teks lolos AA. */
.pts-rules .pts-accent {
    color: #c2410c;
}
.pts-h2 {
    font-size: var(--jp-text-md);
    font-weight: 700;
    color: var(--jp-gray-900);
    margin: var(--jp-space-10) 0 var(--jp-space-3);
}
.pts-empty {
    padding: var(--jp-space-8) var(--jp-space-6);
    border: 1px dashed var(--jp-gray-300);
    border-radius: var(--jp-radius-lg);
    font-size: var(--jp-text-sm);
    color: var(--jp-gray-600);
}
.pts-empty p {
    margin: 0;
}
.pts-empty-title {
    font-size: var(--jp-text-base);
    font-weight: 600;
    color: var(--jp-gray-900);
    margin-bottom: var(--jp-space-1) !important;
}
.pts-btn {
    display: inline-flex;
    align-items: center;
    min-height: 44px;
    margin-top: var(--jp-space-4);
    padding: 0 var(--jp-space-5);
    border-radius: var(--jp-radius-md);
    background: var(--jp-primary);
    color: #fff;
    font-weight: 600;
    text-decoration: none;
}
.pts-btn:hover {
    background: var(--jp-primary-dark);
    color: #fff;
}
.pts-btn:focus-visible,
.pts-row-meta a:focus-visible,
.pts-page:focus-visible {
    outline: 2px solid var(--jp-primary);
    outline-offset: 2px;
}
.pts-list {
    list-style: none;
    margin: 0;
    padding: 0;
    border-top: 1px solid var(--jp-gray-200);
}
.pts-row {
    display: flex;
    align-items: center;
    gap: var(--jp-space-4);
    padding: var(--jp-space-4) 0;
    border-bottom: 1px solid var(--jp-gray-200);
}
.pts-row-main {
    flex: 1;
    min-width: 0;
}
.pts-row-note {
    margin: 0;
    font-size: var(--jp-text-sm);
    font-weight: 600;
    color: var(--jp-gray-900);
}
.pts-row-meta {
    margin: 2px 0 0;
    font-size: var(--jp-text-xs);
    color: var(--jp-gray-600);
    overflow-wrap: anywhere;
}
.pts-row-meta a {
    color: var(--jp-primary);
}
.pts-row-amount {
    margin: 0;
    font-weight: 700;
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
}
.pts-row-amount.is-plus {
    color: #15803d;
}
.pts-row-amount.is-minus {
    color: #b91c1c;
}
.pts-pages {
    display: flex;
    flex-wrap: wrap;
    gap: 4px;
    justify-content: center;
    margin-top: var(--jp-space-5);
}
.pts-page {
    min-width: 44px;
    height: 44px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0 10px;
    border: 1px solid var(--jp-gray-200);
    border-radius: var(--jp-radius-md);
    font-size: var(--jp-text-sm);
    color: var(--jp-gray-700);
    text-decoration: none;
}
.pts-page.is-active {
    background: var(--jp-primary);
    border-color: var(--jp-primary);
    color: #fff;
}
.pts-page.is-disabled {
    pointer-events: none;
    color: var(--jp-gray-400);
}
.pts-checkin {
    margin-top: var(--jp-space-6);
    padding: var(--jp-space-5) var(--jp-space-6);
    border: 1px solid var(--jp-gray-200);
    border-radius: var(--jp-radius-lg);
    background: #fff;
}
.pts-checkin-head {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: var(--jp-space-3) var(--jp-space-6);
}
.pts-checkin-title {
    font-size: var(--jp-text-md);
    font-weight: 700;
    color: var(--jp-gray-900);
    margin: 0;
}
.pts-checkin-text {
    font-size: var(--jp-text-sm);
    color: var(--jp-gray-600);
    margin: var(--jp-space-1) 0 0;
    max-width: 46ch;
}
.pts-checkin-btn {
    margin-top: 0;
    border: 0;
    cursor: pointer;
}
.pts-checkin-btn:disabled {
    background: var(--jp-gray-200);
    color: var(--jp-gray-600);
    cursor: default;
}
.pts-days {
    display: grid;
    grid-template-columns: repeat(7, minmax(0, 1fr));
    gap: var(--jp-space-2);
    list-style: none;
    margin: var(--jp-space-5) 0 0;
    padding: 0;
}
.pts-day {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 2px;
    padding: var(--jp-space-2) 0;
    border: 1px solid var(--jp-gray-200);
    border-radius: var(--jp-radius-md);
    background: var(--jp-gray-50);
    font-variant-numeric: tabular-nums;
}
.pts-day-num {
    font-size: var(--jp-text-xs);
    color: var(--jp-gray-600);
}
.pts-day-pts {
    font-size: var(--jp-text-sm);
    font-weight: 700;
    color: var(--jp-gray-700);
}
.pts-day.is-bonus .pts-day-pts {
    color: #c2410c;
}
.pts-day.is-done {
    background: var(--jp-primary);
    border-color: var(--jp-primary);
}
.pts-day.is-done .pts-day-num,
.pts-day.is-done .pts-day-pts {
    color: #fff;
}
.pts-checkin-error {
    margin: var(--jp-space-3) 0 0;
    font-size: var(--jp-text-sm);
    color: #b91c1c;
}
.pts-checkin-btn:focus-visible {
    outline: 2px solid var(--jp-primary);
    outline-offset: 2px;
}
@media (max-width: 640px) {
    .pts-summary {
        grid-template-columns: 1fr;
    }
    .pts-rules {
        border-left: 0;
        border-top: 1px solid var(--jp-gray-200);
        border-radius: 0 0 var(--jp-radius-lg) var(--jp-radius-lg);
    }
    .pts-balance,
    .pts-rules {
        padding: var(--jp-space-5);
    }
    .pts-checkin {
        padding: var(--jp-space-5);
    }
    .pts-checkin-btn {
        width: 100%;
        justify-content: center;
    }
    .pts-days {
        gap: 4px;
    }
    .pts-day-word {
        display: none;
    }
}
</style>
