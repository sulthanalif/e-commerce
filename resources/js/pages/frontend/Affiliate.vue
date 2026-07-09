<script setup lang="ts">
import LandingLayout from '@/layouts/LandingLayout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

interface Step {
    step: number;
    title: string;
    description: string;
}
interface Benefit {
    icon: string;
    title: string;
    description: string;
}
interface Faq {
    question: string;
    answer: string;
}
interface ClipperStep {
    step: number;
    icon: string;
    title: string;
    description: string;
}
interface ClipperSection {
    title: string;
    subtitle: string;
    description: string;
    how_it_works: ClipperStep[] | null;
    cta_text: string;
}
interface Section {
    hero_title: string;
    hero_subtitle: string;
    cta_text: string;
    is_active: boolean;
    benefits: Benefit[] | null;
    how_to_register: Step[] | null;
    how_commission_works: Step[] | null;
    how_to_withdraw: Step[] | null;
    faq: Faq[] | null;
    clipper_section: ClipperSection | null;
}

const props = defineProps<{
    section: Section | null;
    enabled: boolean;
    userAffiliate: { status: string } | null;
    clipperRate: number;
    clipperMinViews: number;
}>();

const page = usePage();
const flash = computed(
    () => (page.props as any).flash as { success?: string; error?: string },
);
const isLoggedIn = computed(() => !!(page.props as any).auth?.user);
const s = computed(() => props.section);

const ctaLabel = computed(() => {
    if (props.userAffiliate) {
        if (props.userAffiliate.status === 'pending') return 'Sedang Diproses';
        if (props.userAffiliate.status === 'active')
            return 'Dashboard Affiliate';
        return 'Status: ' + props.userAffiliate.status;
    }
    if (!isLoggedIn.value) return 'Login untuk Daftar';
    return s.value?.cta_text ?? 'Daftar Sekarang';
});

const isActiveAffiliate = computed(
    () => props.userAffiliate?.status === 'active',
);

const ctaHref = computed(() => {
    if (isActiveAffiliate.value) return route('affiliate-dashboard.index');
    if (props.userAffiliate) return '#';
    return route('affiliate.register');
});

function openLoginDrawer() {
    (
        document.querySelector(
            '[data-bs-target="#jpLoginDrawer"]',
        ) as HTMLElement | null
    )?.click();
}

function handleCta() {
    if (isActiveAffiliate.value) {
        window.location.href = route('affiliate-dashboard.index');
        return;
    }
    if (!isLoggedIn.value) {
        openLoginDrawer();
        return;
    }
}

function handleClipperCta() {
    if (!isLoggedIn.value) {
        openLoginDrawer();
        return;
    }
    if (!props.userAffiliate)
        window.location.href = route('affiliate.register');
}

const STEP_COLORS = [
    { bg: 'var(--jp-primary)', text: '#fff' },
    { bg: 'var(--jp-accent)', text: '#fff' },
    { bg: '#10b981', text: '#fff' },
    { bg: 'var(--jp-primary-subtle)', text: 'var(--jp-primary)' },
];
const stepColor = (i: number) => STEP_COLORS[i % STEP_COLORS.length];
</script>

<template>
    <Head title="Program Affiliate — Jaya PC" />
    <LandingLayout>
        <main id="jp-main-content" class="jp-page-main">
            <!-- Flash -->
            <div
                v-if="flash.success"
                class="jp-container"
                style="padding-top: var(--jp-space-4)"
            >
                <div
                    style="
                        background: #f0fdf4;
                        border: 1px solid #86efac;
                        color: #166534;
                        border-radius: var(--jp-radius-lg);
                        padding: var(--jp-space-3) var(--jp-space-4);
                        font-size: var(--jp-text-sm);
                    "
                >
                    <i
                        class="fa-solid fa-circle-check"
                        style="margin-right: 6px"
                    ></i
                    >{{ flash.success }}
                </div>
            </div>

            <!-- Breadcrumb -->
            <div class="jp-breadcrumb-wrap">
                <div class="jp-container">
                    <ol class="jp-breadcrumb-list">
                        <li class="jp-breadcrumb-item">
                            <Link href="/">Home</Link>
                        </li>
                        <li
                            class="jp-breadcrumb-item active"
                            aria-current="page"
                        >
                            Program Affiliate
                        </li>
                    </ol>
                </div>
            </div>

            <!-- Hero -->
            <div
                class="jp-shop-header"
                style="
                    background: linear-gradient(
                        135deg,
                        var(--jp-primary) 0%,
                        #2d4fad 60%,
                        var(--jp-accent) 100%
                    );
                    border-bottom: none;
                    padding: var(--jp-space-16) 0;
                "
            >
                <div class="jp-container" style="text-align: center">
                    <div
                        class="jp-section-label"
                        style="
                            color: rgba(255, 255, 255, 0.75);
                            border-color: rgba(255, 255, 255, 0.3);
                        "
                    >
                        <i
                            class="fa-solid fa-handshake"
                            style="margin-right: 6px"
                        ></i
                        >Program Kemitraan
                    </div>
                    <h1
                        style="
                            font-size: var(--jp-text-4xl);
                            font-weight: var(--jp-fw-extrabold);
                            color: #fff;
                            margin: var(--jp-space-4) 0;
                            line-height: 1.2;
                            letter-spacing: var(--jp-ls-tight);
                        "
                    >
                        {{ s?.hero_title ?? 'Program Affiliate Jaya PC' }}
                    </h1>
                    <p
                        v-if="s?.hero_subtitle"
                        style="
                            font-size: var(--jp-text-lg);
                            color: rgba(255, 255, 255, 0.85);
                            max-width: 640px;
                            margin: 0 auto var(--jp-space-8);
                            line-height: 1.7;
                        "
                    >
                        {{ s.hero_subtitle }}
                    </p>

                    <template v-if="enabled">
                        <button
                            type="button"
                            @click="handleCta"
                            class="jp-btn jp-btn-accent jp-btn-lg"
                            style="
                                display: inline-flex;
                                align-items: center;
                                gap: 8px;
                                font-size: var(--jp-text-base);
                                padding: var(--jp-space-4) var(--jp-space-8);
                                border: none;
                                cursor: pointer;
                            "
                        >
                            <i
                                :class="
                                    isActiveAffiliate
                                        ? 'fa-solid fa-chart-line'
                                        : 'fa-solid fa-rocket'
                                "
                                aria-hidden="true"
                            ></i>
                            {{ ctaLabel }}
                        </button>
                    </template>
                    <p
                        v-else
                        style="
                            color: rgba(255, 255, 255, 0.7);
                            font-style: italic;
                            font-size: var(--jp-text-sm);
                        "
                    >
                        Program affiliate sedang tidak aktif saat ini.
                    </p>
                </div>
            </div>

            <!-- Keuntungan -->
            <section v-if="s?.benefits?.length" class="jp-section">
                <div class="jp-container">
                    <div
                        style="
                            text-align: center;
                            margin-bottom: var(--jp-space-10);
                        "
                    >
                        <div class="jp-section-label">Mengapa Bergabung?</div>
                        <h2
                            style="
                                font-size: var(--jp-text-2xl);
                                font-weight: var(--jp-fw-extrabold);
                                color: var(--jp-text-primary);
                                margin-top: var(--jp-space-2);
                            "
                        >
                            Keuntungan Menjadi Affiliate
                        </h2>
                    </div>
                    <div
                        style="
                            display: grid;
                            grid-template-columns: repeat(
                                auto-fill,
                                minmax(min(280px, 100%), 1fr)
                            );
                            gap: var(--jp-space-5);
                        "
                    >
                        <div
                            v-for="(b, i) in s.benefits"
                            :key="i"
                            style="
                                background: var(--jp-bg-card);
                                border: 1px solid var(--jp-border-color);
                                border-radius: var(--jp-radius-xl);
                                padding: var(--jp-space-6);
                                display: flex;
                                flex-direction: column;
                                align-items: flex-start;
                                gap: var(--jp-space-3);
                                transition:
                                    transform 0.15s,
                                    box-shadow 0.15s;
                            "
                            onmouseover="
                                this.style.transform = 'translateY(-3px)';
                                this.style.boxShadow =
                                    '0 8px 24px rgba(0,0,0,.1)';
                            "
                            onmouseout="
                                this.style.transform = '';
                                this.style.boxShadow = '';
                            "
                        >
                            <div
                                style="
                                    width: 48px;
                                    height: 48px;
                                    border-radius: var(--jp-radius-lg);
                                    background: var(--jp-primary-subtle);
                                    display: flex;
                                    align-items: center;
                                    justify-content: center;
                                "
                            >
                                <i
                                    :class="b.icon"
                                    style="
                                        font-size: 1.25rem;
                                        color: var(--jp-primary);
                                    "
                                    aria-hidden="true"
                                ></i>
                            </div>
                            <h3
                                style="
                                    font-size: var(--jp-text-base);
                                    font-weight: 700;
                                    color: var(--jp-text-primary);
                                    margin: 0;
                                "
                            >
                                {{ b.title }}
                            </h3>
                            <p
                                style="
                                    font-size: var(--jp-text-sm);
                                    color: var(--jp-text-secondary);
                                    margin: 0;
                                    line-height: 1.6;
                                "
                            >
                                {{ b.description }}
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Cara Mendaftar -->
            <section
                v-if="s?.how_to_register?.length"
                class="jp-section jp-section-surface"
            >
                <div class="jp-container jp-container-narrow">
                    <div
                        style="
                            text-align: center;
                            margin-bottom: var(--jp-space-10);
                        "
                    >
                        <div class="jp-section-label">
                            Mulai dalam 4 Langkah
                        </div>
                        <h2
                            style="
                                font-size: var(--jp-text-2xl);
                                font-weight: var(--jp-fw-extrabold);
                                color: var(--jp-text-primary);
                                margin-top: var(--jp-space-2);
                            "
                        >
                            <i
                                class="fa-solid fa-user-plus"
                                style="
                                    color: var(--jp-primary);
                                    margin-right: 8px;
                                "
                                aria-hidden="true"
                            ></i
                            >Cara Mendaftar
                        </h2>
                    </div>
                    <div
                        style="
                            display: flex;
                            flex-direction: column;
                            gap: var(--jp-space-4);
                        "
                    >
                        <div
                            v-for="(step, i) in s.how_to_register"
                            :key="step.step"
                            style="
                                display: flex;
                                gap: var(--jp-space-4);
                                align-items: flex-start;
                                background: var(--jp-bg-card);
                                border: 1px solid var(--jp-border-color);
                                border-radius: var(--jp-radius-xl);
                                padding: var(--jp-space-5);
                            "
                        >
                            <div
                                :style="`width:40px;height:40px;border-radius:50%;background:${stepColor(i).bg};color:${stepColor(i).text};display:flex;align-items:center;justify-content:center;font-weight:800;font-size:var(--jp-text-base);flex-shrink:0;`"
                            >
                                {{ step.step }}
                            </div>
                            <div>
                                <h3
                                    style="
                                        font-size: var(--jp-text-base);
                                        font-weight: 700;
                                        color: var(--jp-text-primary);
                                        margin: 0 0 4px;
                                    "
                                >
                                    {{ step.title }}
                                </h3>
                                <p
                                    style="
                                        font-size: var(--jp-text-sm);
                                        color: var(--jp-text-secondary);
                                        margin: 0;
                                        line-height: 1.6;
                                    "
                                >
                                    {{ step.description }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Cara Mendapatkan Komisi -->
            <section v-if="s?.how_commission_works?.length" class="jp-section">
                <div class="jp-container jp-container-narrow">
                    <div
                        style="
                            text-align: center;
                            margin-bottom: var(--jp-space-10);
                        "
                    >
                        <div class="jp-section-label">Proses Komisi</div>
                        <h2
                            style="
                                font-size: var(--jp-text-2xl);
                                font-weight: var(--jp-fw-extrabold);
                                color: var(--jp-text-primary);
                                margin-top: var(--jp-space-2);
                            "
                        >
                            <i
                                class="fa-solid fa-coins"
                                style="
                                    color: var(--jp-accent);
                                    margin-right: 8px;
                                "
                                aria-hidden="true"
                            ></i
                            >Cara Mendapatkan Komisi
                        </h2>
                    </div>
                    <div style="display: flex; flex-direction: column; gap: 0">
                        <div
                            v-for="(step, i) in s.how_commission_works"
                            :key="step.step"
                            style="
                                display: flex;
                                gap: var(--jp-space-5);
                                align-items: flex-start;
                                padding: var(--jp-space-5) 0;
                                position: relative;
                            "
                        >
                            <!-- connector line -->
                            <div
                                v-if="
                                    i <
                                    (s.how_commission_works?.length ?? 0) - 1
                                "
                                style="
                                    position: absolute;
                                    left: 19px;
                                    top: 56px;
                                    width: 2px;
                                    bottom: 0;
                                    background: var(--jp-border-color);
                                    z-index: 0;
                                "
                            ></div>
                            <div
                                style="
                                    width: 40px;
                                    height: 40px;
                                    border-radius: 50%;
                                    background: var(--jp-accent);
                                    color: #fff;
                                    display: flex;
                                    align-items: center;
                                    justify-content: center;
                                    font-weight: 800;
                                    font-size: var(--jp-text-base);
                                    flex-shrink: 0;
                                    position: relative;
                                    z-index: 1;
                                "
                            >
                                {{ step.step }}
                            </div>
                            <div style="padding-top: 6px">
                                <h3
                                    style="
                                        font-size: var(--jp-text-base);
                                        font-weight: 700;
                                        color: var(--jp-text-primary);
                                        margin: 0 0 4px;
                                    "
                                >
                                    {{ step.title }}
                                </h3>
                                <p
                                    style="
                                        font-size: var(--jp-text-sm);
                                        color: var(--jp-text-secondary);
                                        margin: 0;
                                        line-height: 1.6;
                                    "
                                >
                                    {{ step.description }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Cara Penarikan -->
            <section
                v-if="s?.how_to_withdraw?.length"
                class="jp-section jp-section-surface"
            >
                <div class="jp-container jp-container-narrow">
                    <div
                        style="
                            text-align: center;
                            margin-bottom: var(--jp-space-10);
                        "
                    >
                        <div class="jp-section-label">Pencairan Dana</div>
                        <h2
                            style="
                                font-size: var(--jp-text-2xl);
                                font-weight: var(--jp-fw-extrabold);
                                color: var(--jp-text-primary);
                                margin-top: var(--jp-space-2);
                            "
                        >
                            <i
                                class="fa-solid fa-money-bill-transfer"
                                style="color: #10b981; margin-right: 8px"
                                aria-hidden="true"
                            ></i
                            >Cara Penarikan Komisi
                        </h2>
                    </div>
                    <div
                        style="
                            display: grid;
                            grid-template-columns: repeat(
                                auto-fill,
                                minmax(min(220px, 100%), 1fr)
                            );
                            gap: var(--jp-space-4);
                        "
                    >
                        <div
                            v-for="(step, i) in s.how_to_withdraw"
                            :key="step.step"
                            style="
                                background: var(--jp-bg-card);
                                border: 1px solid var(--jp-border-color);
                                border-radius: var(--jp-radius-xl);
                                padding: var(--jp-space-5);
                                text-align: center;
                            "
                        >
                            <div
                                style="
                                    width: 48px;
                                    height: 48px;
                                    border-radius: 50%;
                                    background: #d1fae5;
                                    color: #065f46;
                                    display: flex;
                                    align-items: center;
                                    justify-content: center;
                                    font-weight: 800;
                                    font-size: var(--jp-text-lg);
                                    margin: 0 auto var(--jp-space-3);
                                "
                            >
                                {{ step.step }}
                            </div>
                            <h3
                                style="
                                    font-size: var(--jp-text-sm);
                                    font-weight: 700;
                                    color: var(--jp-text-primary);
                                    margin: 0 0 var(--jp-space-2);
                                "
                            >
                                {{ step.title }}
                            </h3>
                            <p
                                style="
                                    font-size: var(--jp-text-xs);
                                    color: var(--jp-text-secondary);
                                    margin: 0;
                                    line-height: 1.6;
                                "
                            >
                                {{ step.description }}
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- FAQ -->
            <section v-if="s?.faq?.length" class="jp-section">
                <div class="jp-container jp-container-narrow">
                    <div
                        style="
                            text-align: center;
                            margin-bottom: var(--jp-space-10);
                        "
                    >
                        <div class="jp-section-label">Ada Pertanyaan?</div>
                        <h2
                            style="
                                font-size: var(--jp-text-2xl);
                                font-weight: var(--jp-fw-extrabold);
                                color: var(--jp-text-primary);
                                margin-top: var(--jp-space-2);
                            "
                        >
                            <i
                                class="fa-solid fa-circle-question"
                                style="
                                    color: var(--jp-primary);
                                    margin-right: 8px;
                                "
                                aria-hidden="true"
                            ></i
                            >Pertanyaan Umum
                        </h2>
                    </div>
                    <div
                        style="
                            display: flex;
                            flex-direction: column;
                            gap: var(--jp-space-3);
                        "
                    >
                        <details
                            v-for="(f, i) in s.faq"
                            :key="i"
                            style="
                                background: var(--jp-bg-card);
                                border: 1px solid var(--jp-border-color);
                                border-radius: var(--jp-radius-xl);
                                overflow: hidden;
                            "
                        >
                            <summary
                                style="
                                    padding: var(--jp-space-4) var(--jp-space-5);
                                    font-weight: 600;
                                    font-size: var(--jp-text-sm);
                                    color: var(--jp-text-primary);
                                    cursor: pointer;
                                    list-style: none;
                                    display: flex;
                                    align-items: center;
                                    justify-content: space-between;
                                    gap: var(--jp-space-3);
                                "
                            >
                                <span
                                    ><i
                                        class="fa-solid fa-circle-question"
                                        style="
                                            color: var(--jp-primary);
                                            margin-right: 8px;
                                        "
                                        aria-hidden="true"
                                    ></i
                                    >{{ f.question }}</span
                                >
                                <i
                                    class="fa-solid fa-chevron-down"
                                    style="
                                        color: var(--jp-gray-400);
                                        font-size: var(--jp-text-xs);
                                        flex-shrink: 0;
                                    "
                                    aria-hidden="true"
                                ></i>
                            </summary>
                            <p
                                style="
                                    padding: 0 var(--jp-space-5)
                                        var(--jp-space-4);
                                    font-size: var(--jp-text-sm);
                                    color: var(--jp-text-secondary);
                                    line-height: 1.7;
                                    margin: 0;
                                    border-top: 1px solid var(--jp-border-color);
                                "
                            >
                                {{ f.answer }}
                            </p>
                        </details>
                    </div>
                </div>
            </section>

            <!-- Clipper Section -->
            <section
                v-if="s?.clipper_section"
                class="jp-section jp-section-surface"
            >
                <div class="jp-container">
                    <!-- Header -->
                    <div
                        style="
                            text-align: center;
                            margin-bottom: var(--jp-space-10);
                        "
                    >
                        <div
                            class="jp-section-label"
                            style="color: #7c3aed; border-color: #ddd6fe"
                        >
                            <i
                                class="fa-solid fa-scissors"
                                style="margin-right: 6px"
                            ></i
                            >Program Clipper
                        </div>
                        <h2
                            style="
                                font-size: var(--jp-text-2xl);
                                font-weight: var(--jp-fw-extrabold);
                                color: var(--jp-text-primary);
                                margin-top: var(--jp-space-2);
                            "
                        >
                            {{ s.clipper_section.title }}
                        </h2>
                        <p
                            style="
                                font-size: var(--jp-text-base);
                                color: var(--jp-text-secondary);
                                max-width: 600px;
                                margin: var(--jp-space-3) auto 0;
                                line-height: 1.7;
                            "
                        >
                            {{ s.clipper_section.description }}
                        </p>
                    </div>

                    <!-- Rate badges -->
                    <div
                        style="
                            display: flex;
                            justify-content: center;
                            gap: var(--jp-space-4);
                            flex-wrap: wrap;
                            margin-bottom: var(--jp-space-10);
                        "
                    >
                        <div
                            style="
                                display: flex;
                                align-items: center;
                                gap: var(--jp-space-3);
                                background: #faf5ff;
                                border: 1px solid #e9d5ff;
                                border-radius: var(--jp-radius-xl);
                                padding: var(--jp-space-4) var(--jp-space-6);
                            "
                        >
                            <i
                                class="fa-solid fa-money-bill-wave"
                                style="font-size: 1.5rem; color: #7c3aed"
                                aria-hidden="true"
                            ></i>
                            <div>
                                <div
                                    style="
                                        font-size: var(--jp-text-xs);
                                        color: #7c3aed;
                                        font-weight: 600;
                                        text-transform: uppercase;
                                        letter-spacing: 0.06em;
                                    "
                                >
                                    Rate per 1.000 Views
                                </div>
                                <div
                                    style="
                                        font-size: var(--jp-text-xl);
                                        font-weight: 800;
                                        color: #4c1d95;
                                    "
                                >
                                    Rp {{ clipperRate.toLocaleString('id-ID') }}
                                </div>
                            </div>
                        </div>
                        <div
                            style="
                                display: flex;
                                align-items: center;
                                gap: var(--jp-space-3);
                                background: #faf5ff;
                                border: 1px solid #e9d5ff;
                                border-radius: var(--jp-radius-xl);
                                padding: var(--jp-space-4) var(--jp-space-6);
                            "
                        >
                            <i
                                class="fa-solid fa-eye"
                                style="font-size: 1.5rem; color: #7c3aed"
                                aria-hidden="true"
                            ></i>
                            <div>
                                <div
                                    style="
                                        font-size: var(--jp-text-xs);
                                        color: #7c3aed;
                                        font-weight: 600;
                                        text-transform: uppercase;
                                        letter-spacing: 0.06em;
                                    "
                                >
                                    Minimal Views
                                </div>
                                <div
                                    style="
                                        font-size: var(--jp-text-xl);
                                        font-weight: 800;
                                        color: #4c1d95;
                                    "
                                >
                                    {{
                                        clipperMinViews.toLocaleString('id-ID')
                                    }}
                                    views
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- How it works -->
                    <div
                        v-if="s.clipper_section.how_it_works?.length"
                        style="
                            display: grid;
                            grid-template-columns: repeat(
                                auto-fill,
                                minmax(min(220px, 100%), 1fr)
                            );
                            gap: var(--jp-space-5);
                            max-width: 900px;
                            margin: 0 auto;
                        "
                    >
                        <div
                            v-for="(step, i) in s.clipper_section.how_it_works"
                            :key="i"
                            style="
                                background: var(--jp-bg-card);
                                border: 1px solid #e9d5ff;
                                border-radius: var(--jp-radius-xl);
                                padding: var(--jp-space-5);
                                text-align: center;
                            "
                        >
                            <div
                                style="
                                    width: 52px;
                                    height: 52px;
                                    border-radius: 50%;
                                    background: #faf5ff;
                                    display: flex;
                                    align-items: center;
                                    justify-content: center;
                                    margin: 0 auto var(--jp-space-3);
                                "
                            >
                                <i
                                    :class="step.icon"
                                    style="font-size: 1.2rem; color: #7c3aed"
                                    aria-hidden="true"
                                ></i>
                            </div>
                            <div
                                style="
                                    width: 22px;
                                    height: 22px;
                                    border-radius: 50%;
                                    background: #7c3aed;
                                    color: #fff;
                                    font-size: var(--jp-text-xs);
                                    font-weight: 800;
                                    display: flex;
                                    align-items: center;
                                    justify-content: center;
                                    margin: 0 auto var(--jp-space-2);
                                "
                            >
                                {{ step.step }}
                            </div>
                            <h3
                                style="
                                    font-size: var(--jp-text-sm);
                                    font-weight: 700;
                                    color: var(--jp-text-primary);
                                    margin: 0 0 var(--jp-space-2);
                                "
                            >
                                {{ step.title }}
                            </h3>
                            <p
                                style="
                                    font-size: var(--jp-text-xs);
                                    color: var(--jp-text-secondary);
                                    margin: 0;
                                    line-height: 1.6;
                                "
                            >
                                {{ step.description }}
                            </p>
                        </div>
                    </div>

                    <!-- Clipper CTA -->
                    <div
                        v-if="enabled"
                        style="
                            text-align: center;
                            margin-top: var(--jp-space-10);
                        "
                    >
                        <button
                            type="button"
                            @click="handleClipperCta"
                            class="jp-btn jp-btn-lg"
                            style="
                                display: inline-flex;
                                align-items: center;
                                gap: 8px;
                                background: #7c3aed;
                                color: #fff;
                                border: none;
                                cursor: pointer;
                            "
                        >
                            <i
                                class="fa-solid fa-scissors"
                                aria-hidden="true"
                            ></i>
                            {{ s.clipper_section.cta_text }}
                        </button>
                        <p
                            style="
                                margin-top: var(--jp-space-3);
                                font-size: var(--jp-text-xs);
                                color: var(--jp-text-secondary);
                            "
                        >
                            Fitur Clipper tersedia setelah kamu terdaftar dan
                            disetujui sebagai affiliate.
                        </p>
                    </div>
                </div>
            </section>

            <!-- Bottom CTA -->
            <section
                v-if="enabled"
                class="jp-section"
                style="
                    background: linear-gradient(
                        135deg,
                        var(--jp-primary) 0%,
                        #2d4fad 100%
                    );
                    text-align: center;
                "
            >
                <div class="jp-container jp-container-narrow">
                    <i
                        class="fa-solid fa-rocket"
                        style="
                            font-size: 2.5rem;
                            color: rgba(255, 255, 255, 0.8);
                            margin-bottom: var(--jp-space-4);
                            display: block;
                        "
                        aria-hidden="true"
                    ></i>
                    <h2
                        style="
                            font-size: var(--jp-text-2xl);
                            font-weight: var(--jp-fw-extrabold);
                            color: #fff;
                            margin-bottom: var(--jp-space-3);
                        "
                    >
                        Mulai Hasilkan Komisi Sekarang
                    </h2>
                    <p
                        style="
                            color: rgba(255, 255, 255, 0.8);
                            font-size: var(--jp-text-base);
                            margin-bottom: var(--jp-space-7);
                        "
                    >
                        Gratis bergabung. Tidak ada target minimum. Komisi
                        langsung masuk ke saldomu.
                    </p>
                    <button
                        type="button"
                        @click="handleCta"
                        class="jp-btn jp-btn-accent jp-btn-lg"
                        style="
                            display: inline-flex;
                            align-items: center;
                            gap: 8px;
                            border: none;
                            cursor: pointer;
                        "
                    >
                        <i
                            :class="
                                isActiveAffiliate
                                    ? 'fa-solid fa-chart-line'
                                    : 'fa-solid fa-handshake'
                            "
                            aria-hidden="true"
                        ></i>
                        {{ ctaLabel }}
                    </button>
                </div>
            </section>
        </main>
    </LandingLayout>
</template>
