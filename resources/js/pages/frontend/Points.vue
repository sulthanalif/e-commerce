<script setup lang="ts">
import LandingLayout from '@/layouts/LandingLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowDownRight,
    ArrowUpRight,
    Gift,
    Sparkles,
    TrendingUp,
} from 'lucide-vue-next';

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
    };
}>();

const fmtPoints = (n: number) => new Intl.NumberFormat('id-ID').format(n);

const promoDays = [
    props.rules.twin_date && 'tanggal kembar (1/1, 2/2, … 12/12)',
    props.rules.payday && `tanggal ${props.rules.payday_from} sampai akhir bulan`,
]
    .filter(Boolean)
    .join(' dan ');
</script>

<template>
    <LandingLayout>
        <Head title="Poin Saya" />

        <main id="jp-main-content" class="jp-page-main">
            <!-- Breadcrumb -->
            <div class="jp-breadcrumb-wrap">
                <div class="jp-container">
                    <ol class="jp-breadcrumb-list">
                        <li class="jp-breadcrumb-item">
                            <Link href="/">Home</Link>
                        </li>
                        <li class="jp-breadcrumb-item">
                            <Link href="/account">Akun</Link>
                        </li>
                        <li class="jp-breadcrumb-item active">Poin Saya</li>
                    </ol>
                </div>
            </div>

            <section class="jp-section jp-section-sm">
                <div class="jp-container" style="max-width: 760px">
                    <h1
                        style="
                            font-size: var(--jp-text-2xl);
                            font-weight: var(--jp-fw-bold);
                            color: var(--jp-gray-900);
                            margin-bottom: var(--jp-space-5);
                            display: flex;
                            align-items: center;
                            gap: 10px;
                        "
                    >
                        <Sparkles
                            style="width: 26px; height: 26px; color: #f59e0b"
                        />
                        Poin Loyalitas
                    </h1>

                    <!-- Balance cards -->
                    <div
                        class="jp-form-grid-2"
                        style="margin-bottom: var(--jp-space-6)"
                    >
                        <div
                            style="
                                background: linear-gradient(
                                    135deg,
                                    #fffbeb,
                                    #fef3c7
                                );
                                border: 1px solid #fde68a;
                                border-radius: var(--jp-radius-xl);
                                padding: var(--jp-space-5);
                            "
                        >
                            <div
                                style="
                                    display: flex;
                                    align-items: center;
                                    gap: 8px;
                                    color: #b45309;
                                    font-size: var(--jp-text-xs);
                                    font-weight: 600;
                                    text-transform: uppercase;
                                    letter-spacing: 0.05em;
                                    margin-bottom: 8px;
                                "
                            >
                                <Gift style="width: 16px; height: 16px" /> Saldo
                                Poin
                            </div>
                            <div
                                style="
                                    font-size: 2rem;
                                    font-weight: 800;
                                    color: #92400e;
                                    line-height: 1;
                                "
                            >
                                {{ fmtPoints(balance) }}
                            </div>
                            <div
                                style="
                                    font-size: var(--jp-text-xs);
                                    color: #b45309;
                                    margin-top: 4px;
                                "
                            >
                                poin tersedia
                            </div>
                        </div>
                        <div
                            style="
                                background: #fff;
                                border: 1px solid var(--jp-gray-200);
                                border-radius: var(--jp-radius-xl);
                                padding: var(--jp-space-5);
                            "
                        >
                            <div
                                style="
                                    display: flex;
                                    align-items: center;
                                    gap: 8px;
                                    color: var(--jp-gray-500);
                                    font-size: var(--jp-text-xs);
                                    font-weight: 600;
                                    text-transform: uppercase;
                                    letter-spacing: 0.05em;
                                    margin-bottom: 8px;
                                "
                            >
                                <TrendingUp style="width: 16px; height: 16px" />
                                Total Diperoleh
                            </div>
                            <div
                                style="
                                    font-size: 2rem;
                                    font-weight: 800;
                                    color: var(--jp-gray-800);
                                    line-height: 1;
                                "
                            >
                                {{ fmtPoints(totalEarned) }}
                            </div>
                            <div
                                style="
                                    font-size: var(--jp-text-xs);
                                    color: var(--jp-gray-400);
                                    margin-top: 4px;
                                "
                            >
                                sepanjang waktu
                            </div>
                        </div>
                    </div>

                    <!-- Info -->
                    <div
                        style="
                            background: #eff6ff;
                            border: 1px solid #bfdbfe;
                            border-radius: var(--jp-radius-lg);
                            padding: 12px 16px;
                            margin-bottom: var(--jp-space-5);
                            font-size: var(--jp-text-sm);
                            color: #1d4ed8;
                        "
                    >
                        💡 Setiap belanja
                        <strong
                            >Rp {{ fmtPoints(rules.rupiah_per_point) }}</strong
                        >
                        pada pesanan yang selesai mendapat
                        <strong>1 poin</strong>.
                        <template v-if="promoDays && rules.multiplier > 1">
                            Belanja di {{ promoDays }} dapat
                            <strong>{{ rules.multiplier }}x poin</strong>.
                        </template>
                    </div>

                    <!-- History -->
                    <div
                        style="
                            background: #fff;
                            border: 1px solid var(--jp-gray-200);
                            border-radius: var(--jp-radius-xl);
                            overflow: hidden;
                        "
                    >
                        <div
                            style="
                                padding: var(--jp-space-4) var(--jp-space-5);
                                border-bottom: 1px solid var(--jp-gray-100);
                                background: var(--jp-gray-50);
                            "
                        >
                            <h2
                                style="
                                    font-weight: var(--jp-fw-semibold);
                                    color: var(--jp-gray-800);
                                    font-size: var(--jp-text-sm);
                                "
                            >
                                Riwayat Poin
                            </h2>
                        </div>

                        <div
                            v-if="history.data.length === 0"
                            style="
                                padding: var(--jp-space-8);
                                text-align: center;
                                color: var(--jp-gray-400);
                            "
                        >
                            <Sparkles
                                style="
                                    width: 40px;
                                    height: 40px;
                                    margin: 0 auto var(--jp-space-3);
                                    opacity: 0.3;
                                "
                            />
                            <p style="font-size: var(--jp-text-sm)">
                                Belum ada riwayat poin.
                            </p>
                            <p
                                style="
                                    font-size: var(--jp-text-xs);
                                    margin-top: 4px;
                                "
                            >
                                Selesaikan pesanan untuk mulai mengumpulkan
                                poin.
                            </p>
                        </div>

                        <div v-else>
                            <div
                                v-for="entry in history.data"
                                :key="entry.id"
                                style="
                                    display: flex;
                                    align-items: center;
                                    gap: 12px;
                                    padding: 14px var(--jp-space-5);
                                    border-bottom: 1px solid var(--jp-gray-50);
                                "
                            >
                                <div
                                    :style="[
                                        'width:36px;height:36px;border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0;',
                                        entry.points >= 0
                                            ? 'background:#dcfce7;'
                                            : 'background:#fee2e2;',
                                    ]"
                                >
                                    <ArrowUpRight
                                        v-if="entry.points >= 0"
                                        style="
                                            width: 18px;
                                            height: 18px;
                                            color: #16a34a;
                                        "
                                    />
                                    <ArrowDownRight
                                        v-else
                                        style="
                                            width: 18px;
                                            height: 18px;
                                            color: #dc2626;
                                        "
                                    />
                                </div>
                                <div style="flex: 1; min-width: 0">
                                    <p
                                        style="
                                            font-size: var(--jp-text-sm);
                                            font-weight: var(--jp-fw-medium);
                                            color: var(--jp-gray-800);
                                        "
                                    >
                                        {{
                                            entry.note ??
                                            (entry.points >= 0
                                                ? 'Poin diperoleh'
                                                : 'Poin digunakan')
                                        }}
                                    </p>
                                    <p
                                        v-if="entry.order_number"
                                        style="
                                            font-size: var(--jp-text-xs);
                                            color: var(--jp-gray-400);
                                            font-family: monospace;
                                        "
                                    >
                                        {{ entry.order_number }}
                                    </p>
                                    <p
                                        style="
                                            font-size: var(--jp-text-xs);
                                            color: var(--jp-gray-400);
                                        "
                                    >
                                        {{ entry.created_at }}
                                    </p>
                                </div>
                                <div
                                    :style="[
                                        'font-size:var(--jp-text-base);font-weight:700;flex-shrink:0;',
                                        entry.points >= 0
                                            ? 'color:#16a34a;'
                                            : 'color:#dc2626;',
                                    ]"
                                >
                                    {{ entry.points >= 0 ? '+' : ''
                                    }}{{ fmtPoints(entry.points) }}
                                </div>
                            </div>
                        </div>

                        <!-- Pagination -->
                        <div
                            v-if="history.last_page > 1"
                            style="
                                display: flex;
                                gap: 4px;
                                justify-content: center;
                                padding: var(--jp-space-4);
                                flex-wrap: wrap;
                            "
                        >
                            <Link
                                v-for="link in history.links"
                                :key="link.label"
                                :href="link.url ?? ''"
                                :class="[
                                    'jp-page-link',
                                    {
                                        active: link.active,
                                        disabled: !link.url,
                                    },
                                ]"
                                style="
                                    min-width: 34px;
                                    height: 34px;
                                    display: inline-flex;
                                    align-items: center;
                                    justify-content: center;
                                    border-radius: 8px;
                                    font-size: var(--jp-text-sm);
                                    text-decoration: none;
                                    border: 1px solid var(--jp-gray-200);
                                "
                                :style="
                                    link.active
                                        ? 'background:var(--jp-primary);color:#fff;border-color:var(--jp-primary);'
                                        : 'color:var(--jp-gray-600);'
                                "
                                v-html="link.label"
                            />
                        </div>
                    </div>
                </div>
            </section>
        </main>
    </LandingLayout>
</template>
