<script setup lang="ts">
import LandingLayout from '@/layouts/LandingLayout.vue';
import type { PaginatedResponse } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

interface JobCategory {
    id: string;
    name: string;
    slug: string;
}
interface JobPosting {
    id: string;
    title: string;
    slug: string;
    employment_type: string;
    location_type: string;
    location: string | null;
    salary_range: string | null;
    quota: number;
    expired_at: string | null;
    is_expired: boolean;
    category: JobCategory | null;
    created_at: string;
}

const props = defineProps<{
    postings: PaginatedResponse<JobPosting>;
    categories: JobCategory[];
    filters: { category?: string; type?: string };
}>();

const activeCategory = ref(props.filters.category ?? '');
const activeType = ref(props.filters.type ?? '');

const applyFilter = (overrides: Record<string, string | undefined> = {}) => {
    const params: Record<string, string> = {};
    if (activeCategory.value) params.category = activeCategory.value;
    if (activeType.value) params.type = activeType.value;
    Object.assign(params, overrides);
    Object.keys(params).forEach((k) => {
        if (!params[k]) delete params[k];
    });
    router.get(route('careers.index'), params, {
        preserveState: true,
        replace: true,
    });
};

const selectCategory = (slug: string) => {
    activeCategory.value = activeCategory.value === slug ? '' : slug;
    applyFilter({ category: activeCategory.value || undefined });
};

const selectType = (type: string) => {
    activeType.value = activeType.value === type ? '' : type;
    applyFilter({ type: activeType.value || undefined });
};

const goToPage = (url: string | null) => {
    if (url) router.visit(url);
};

const EMPLOYMENT_LABELS: Record<string, string> = {
    'full-time': 'Full-time',
    'part-time': 'Part-time',
    internship: 'Magang',
    freelance: 'Freelance',
    contract: 'Kontrak',
};

const LOCATION_LABELS: Record<string, string> = {
    'on-site': 'On-site',
    remote: 'Remote',
    hybrid: 'Hybrid',
};

const TYPE_OPTIONS = Object.entries(EMPLOYMENT_LABELS).map(([v, l]) => ({
    value: v,
    label: l,
}));

const formatDeadline = (dateStr: string | null) => {
    if (!dateStr) return null;
    return new Date(dateStr).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    });
};

const isExpiringSoon = (dateStr: string | null) => {
    if (!dateStr) return false;
    const diff = new Date(dateStr).getTime() - Date.now();
    return diff > 0 && diff < 7 * 24 * 60 * 60 * 1000;
};
</script>

<template>
    <LandingLayout>
        <Head>
            <title>Karir — Bergabung Bersama Kami</title>
            <meta
                name="description"
                content="Temukan lowongan kerja terbaru dan bergabunglah dengan tim kami."
            />
        </Head>

        <main id="jp-main-content" class="jp-page-main">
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
                            Karir
                        </li>
                    </ol>
                </div>
            </div>

            <!-- Header -->
            <div class="jp-shop-header">
                <div class="jp-container">
                    <div class="jp-section-label">Bergabung Bersama Kami</div>
                    <h1 class="jp-shop-page-title">
                        <i
                            class="fa-solid fa-briefcase"
                            aria-hidden="true"
                            style="
                                color: var(--jp-primary);
                                margin-right: 0.5rem;
                            "
                        ></i>
                        Lowongan Kerja
                    </h1>
                    <p class="jp-shop-page-desc">
                        Temukan posisi yang sesuai dan jadilah bagian dari tim
                        kami yang terus berkembang.
                    </p>

                    <!-- Category chips -->
                    <div
                        v-if="props.categories.length"
                        class="jp-blog-cat-filter"
                        style="margin-top: var(--jp-space-4)"
                        role="navigation"
                        aria-label="Filter kategori"
                    >
                        <button
                            type="button"
                            :class="[
                                'jp-blog-cat-chip',
                                { active: !activeCategory },
                            ]"
                            @click="selectCategory('')"
                        >
                            <i
                                class="fa-solid fa-th-large"
                                aria-hidden="true"
                            ></i>
                            Semua
                        </button>
                        <button
                            v-for="cat in props.categories"
                            :key="cat.id"
                            type="button"
                            :class="[
                                'jp-blog-cat-chip',
                                { active: activeCategory === cat.slug },
                            ]"
                            @click="selectCategory(cat.slug)"
                        >
                            {{ cat.name }}
                        </button>
                    </div>

                    <!-- Type filter -->
                    <div
                        style="
                            display: flex;
                            flex-wrap: wrap;
                            gap: var(--jp-space-2);
                            margin-top: var(--jp-space-3);
                        "
                    >
                        <button
                            v-for="t in TYPE_OPTIONS"
                            :key="t.value"
                            type="button"
                            :class="[
                                'jp-blog-cat-chip',
                                { active: activeType === t.value },
                            ]"
                            style="font-size: var(--jp-text-xs)"
                            @click="selectType(t.value)"
                        >
                            {{ t.label }}
                        </button>
                    </div>
                </div>
            </div>

            <!-- Lowongan List -->
            <section
                class="jp-section jp-section-sm"
                aria-label="Daftar lowongan kerja"
            >
                <div class="jp-container">
                    <!-- Empty state -->
                    <div
                        v-if="!props.postings.data.length"
                        style="
                            text-align: center;
                            padding: var(--jp-space-16) 0;
                        "
                    >
                        <i
                            class="fa-solid fa-folder-open"
                            style="
                                font-size: 3rem;
                                color: var(--jp-gray-400);
                                margin-bottom: var(--jp-space-4);
                                display: block;
                            "
                        ></i>
                        <p
                            style="
                                color: var(--jp-gray-500);
                                font-size: var(--jp-text-base);
                            "
                        >
                            Tidak ada lowongan yang tersedia saat ini.
                        </p>
                        <p
                            style="
                                color: var(--jp-gray-400);
                                font-size: var(--jp-text-sm);
                                margin-top: var(--jp-space-2);
                            "
                        >
                            Coba hapus filter atau cek kembali nanti.
                        </p>
                    </div>

                    <!-- Job cards grid -->
                    <div
                        v-else
                        style="
                            display: grid;
                            grid-template-columns: repeat(
                                auto-fill,
                                minmax(min(320px, 100%), 1fr)
                            );
                            gap: var(--jp-space-5);
                        "
                        role="list"
                    >
                        <component
                            :is="posting.is_expired ? 'div' : Link"
                            v-for="posting in props.postings.data"
                            :key="posting.id"
                            :href="
                                posting.is_expired
                                    ? undefined
                                    : route('careers.show', posting.slug)
                            "
                            :aria-disabled="
                                posting.is_expired ? 'true' : undefined
                            "
                            role="listitem"
                            :style="`
                                display: block;
                                background: var(--jp-bg-card);
                                border: 1px solid var(--jp-border);
                                border-radius: var(--jp-radius-xl);
                                padding: var(--jp-space-5);
                                text-decoration: none;
                                transition: transform .15s, box-shadow .15s;
                                ${posting.is_expired ? 'opacity:.6; cursor:not-allowed;' : ''}
                            `"
                            :onmouseover="
                                posting.is_expired
                                    ? undefined
                                    : `this.style.transform='translateY(-2px)';this.style.boxShadow='0 8px 24px rgba(0,0,0,.12)';`
                            "
                            :onmouseout="
                                posting.is_expired
                                    ? undefined
                                    : `this.style.transform='';this.style.boxShadow='';`
                            "
                        >
                            <div
                                style="
                                    display: flex;
                                    align-items: flex-start;
                                    justify-content: space-between;
                                    gap: var(--jp-space-3);
                                    margin-bottom: var(--jp-space-3);
                                "
                            >
                                <span
                                    v-if="posting.category"
                                    style="
                                        font-size: var(--jp-text-xs);
                                        font-weight: 600;
                                        color: var(--jp-primary);
                                        background: var(--jp-primary-subtle);
                                        padding: 2px 10px;
                                        border-radius: 999px;
                                    "
                                >
                                    {{ posting.category.name }}
                                </span>
                                <span
                                    v-if="isExpiringSoon(posting.expired_at)"
                                    style="
                                        font-size: var(--jp-text-xs);
                                        font-weight: 600;
                                        color: #c05328;
                                        background: #fff0eb;
                                        padding: 2px 10px;
                                        border-radius: 999px;
                                        white-space: nowrap;
                                    "
                                >
                                    Segera Berakhir
                                </span>
                            </div>

                            <h2
                                style="
                                    font-size: var(--jp-text-lg);
                                    font-weight: 700;
                                    color: var(--jp-text-primary);
                                    margin: 0 0 var(--jp-space-3);
                                    line-height: 1.35;
                                "
                            >
                                {{ posting.title }}
                            </h2>

                            <div
                                style="
                                    display: flex;
                                    flex-wrap: wrap;
                                    gap: var(--jp-space-2);
                                    margin-bottom: var(--jp-space-3);
                                "
                            >
                                <span
                                    style="
                                        display: inline-flex;
                                        align-items: center;
                                        gap: 6px;
                                        font-size: var(--jp-text-xs);
                                        color: var(--jp-gray-600);
                                        background: var(--jp-bg-surface);
                                        padding: 3px 10px;
                                        border-radius: 999px;
                                        border: 1px solid var(--jp-border);
                                    "
                                >
                                    <i
                                        class="fa-regular fa-clock"
                                        aria-hidden="true"
                                    ></i>
                                    {{
                                        EMPLOYMENT_LABELS[
                                            posting.employment_type
                                        ] ?? posting.employment_type
                                    }}
                                </span>
                                <span
                                    style="
                                        display: inline-flex;
                                        align-items: center;
                                        gap: 6px;
                                        font-size: var(--jp-text-xs);
                                        color: var(--jp-gray-600);
                                        background: var(--jp-bg-surface);
                                        padding: 3px 10px;
                                        border-radius: 999px;
                                        border: 1px solid var(--jp-border);
                                    "
                                >
                                    <i
                                        class="fa-solid fa-location-dot"
                                        aria-hidden="true"
                                    ></i>
                                    {{
                                        LOCATION_LABELS[
                                            posting.location_type
                                        ] ?? posting.location_type
                                    }}
                                    <template v-if="posting.location">
                                        · {{ posting.location }}</template
                                    >
                                </span>
                                <span
                                    v-if="posting.salary_range"
                                    style="
                                        display: inline-flex;
                                        align-items: center;
                                        gap: 6px;
                                        font-size: var(--jp-text-xs);
                                        color: var(--jp-gray-600);
                                        background: var(--jp-bg-surface);
                                        padding: 3px 10px;
                                        border-radius: 999px;
                                        border: 1px solid var(--jp-border);
                                    "
                                >
                                    <i
                                        class="fa-solid fa-money-bill-wave"
                                        aria-hidden="true"
                                    ></i>
                                    {{ posting.salary_range }}
                                </span>
                            </div>

                            <div
                                style="
                                    display: flex;
                                    align-items: center;
                                    justify-content: space-between;
                                    padding-top: var(--jp-space-3);
                                    border-top: 1px solid var(--jp-border);
                                "
                            >
                                <span
                                    v-if="posting.expired_at"
                                    style="
                                        font-size: var(--jp-text-xs);
                                        color: var(--jp-gray-400);
                                    "
                                >
                                    <i
                                        class="fa-regular fa-calendar-xmark"
                                        aria-hidden="true"
                                    ></i>
                                    {{
                                        posting.is_expired
                                            ? 'Ditutup'
                                            : 'Deadline'
                                    }}:
                                    {{ formatDeadline(posting.expired_at) }}
                                </span>
                                <span
                                    v-else
                                    style="
                                        font-size: var(--jp-text-xs);
                                        color: var(--jp-gray-400);
                                    "
                                    >Terbuka</span
                                >
                                <span
                                    v-if="posting.is_expired"
                                    style="
                                        font-size: var(--jp-text-sm);
                                        font-weight: 600;
                                        color: var(--jp-gray-400);
                                    "
                                >
                                    Lowongan Ditutup
                                </span>
                                <span
                                    v-else
                                    style="
                                        font-size: var(--jp-text-sm);
                                        font-weight: 600;
                                        color: var(--jp-primary);
                                    "
                                >
                                    Lamar
                                    <i
                                        class="fa-solid fa-arrow-right"
                                        aria-hidden="true"
                                    ></i>
                                </span>
                            </div>
                        </component>
                    </div>

                    <!-- Pagination -->
                    <div
                        v-if="props.postings.last_page > 1"
                        style="
                            display: flex;
                            justify-content: center;
                            gap: var(--jp-space-2);
                            margin-top: var(--jp-space-10);
                        "
                    >
                        <button
                            type="button"
                            class="jp-btn jp-btn-outline jp-btn-sm"
                            :disabled="!props.postings.prev_page_url"
                            @click="goToPage(props.postings.prev_page_url)"
                        >
                            <i
                                class="fa-solid fa-chevron-left"
                                aria-hidden="true"
                            ></i>
                            Sebelumnya
                        </button>
                        <span
                            style="
                                display: flex;
                                align-items: center;
                                font-size: var(--jp-text-sm);
                                color: var(--jp-gray-500);
                                padding: 0 var(--jp-space-3);
                            "
                        >
                            {{ props.postings.current_page }} /
                            {{ props.postings.last_page }}
                        </span>
                        <button
                            type="button"
                            class="jp-btn jp-btn-outline jp-btn-sm"
                            :disabled="!props.postings.next_page_url"
                            @click="goToPage(props.postings.next_page_url)"
                        >
                            Berikutnya
                            <i
                                class="fa-solid fa-chevron-right"
                                aria-hidden="true"
                            ></i>
                        </button>
                    </div>
                </div>
            </section>
        </main>
    </LandingLayout>
</template>
