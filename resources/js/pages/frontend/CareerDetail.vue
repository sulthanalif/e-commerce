<script setup lang="ts">
import LandingLayout from '@/layouts/LandingLayout.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import DOMPurify from 'dompurify';
import { computed, ref } from 'vue';

const sanitize = (html: string) => DOMPurify.sanitize(html);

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
    description: string;
    requirements: string;
    benefits: string | null;
    salary_range: string | null;
    quota: number;
    published_at: string | null;
    expired_at: string | null;
    category: JobCategory | null;
}

const props = defineProps<{ posting: JobPosting }>();

const page = usePage();
const flash = computed(
    () =>
        (page.props as any).flash as
            | { success?: string; error?: string }
            | undefined,
);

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

const formatDate = (dateStr: string | null) => {
    if (!dateStr) return null;
    return new Date(dateStr).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
};

const cvFileName = ref('');

const form = useForm({
    name: '',
    email: '',
    phone: '',
    cv: null as File | null,
    portfolio_url: '',
    cover_letter: '',
    _hp: '',
});

const onCvChange = (e: Event) => {
    const file = (e.target as HTMLInputElement).files?.[0];
    if (file) {
        form.cv = file;
        cvFileName.value = file.name;
    }
};

const submitted = ref(false);

const submit = () => {
    form.post(route('careers.apply', props.posting.id), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            submitted.value = true;
            form.reset();
            cvFileName.value = '';
        },
    });
};
</script>

<template>
    <LandingLayout>
        <Head>
            <title>{{ posting.title }} — Karir</title>
            <meta
                name="description"
                :content="`Lowongan ${posting.title} — ${EMPLOYMENT_LABELS[posting.employment_type] ?? ''}`"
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
                        <li class="jp-breadcrumb-item">
                            <Link :href="route('careers.index')">Karir</Link>
                        </li>
                        <li
                            class="jp-breadcrumb-item active"
                            aria-current="page"
                        >
                            {{ posting.title }}
                        </li>
                    </ol>
                </div>
            </div>

            <section class="jp-section jp-section-sm">
                <div class="jp-container">
                    <div
                        style="
                            display: grid;
                            grid-template-columns: 1fr 400px;
                            gap: var(--jp-space-8);
                            align-items: start;
                        "
                        class="career-detail-layout"
                    >
                        <!-- Left: Job Detail -->
                        <div>
                            <!-- Header card -->
                            <div
                                style="
                                    background: var(--jp-bg-card);
                                    border: 1px solid var(--jp-border);
                                    border-radius: var(--jp-radius-xl);
                                    padding: var(--jp-space-6);
                                    margin-bottom: var(--jp-space-5);
                                "
                            >
                                <div style="margin-bottom: var(--jp-space-3)">
                                    <span
                                        v-if="posting.category"
                                        style="
                                            font-size: var(--jp-text-xs);
                                            font-weight: 600;
                                            color: var(--jp-primary);
                                            background: var(
                                                --jp-primary-subtle
                                            );
                                            padding: 2px 10px;
                                            border-radius: 999px;
                                        "
                                    >
                                        {{ posting.category.name }}
                                    </span>
                                </div>
                                <h1
                                    style="
                                        font-size: var(--jp-text-2xl);
                                        font-weight: 700;
                                        color: var(--jp-text-primary);
                                        margin: 0 0 var(--jp-space-4);
                                    "
                                >
                                    {{ posting.title }}
                                </h1>
                                <div
                                    style="
                                        display: flex;
                                        flex-wrap: wrap;
                                        gap: var(--jp-space-2);
                                        margin-bottom: var(--jp-space-4);
                                    "
                                >
                                    <span
                                        style="
                                            display: inline-flex;
                                            align-items: center;
                                            gap: 6px;
                                            font-size: var(--jp-text-sm);
                                            color: var(--jp-gray-600);
                                            background: var(--jp-bg-surface);
                                            padding: 4px 12px;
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
                                            font-size: var(--jp-text-sm);
                                            color: var(--jp-gray-600);
                                            background: var(--jp-bg-surface);
                                            padding: 4px 12px;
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
                                            font-size: var(--jp-text-sm);
                                            color: var(--jp-gray-600);
                                            background: var(--jp-bg-surface);
                                            padding: 4px 12px;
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
                                    <span
                                        style="
                                            display: inline-flex;
                                            align-items: center;
                                            gap: 6px;
                                            font-size: var(--jp-text-sm);
                                            color: var(--jp-gray-600);
                                            background: var(--jp-bg-surface);
                                            padding: 4px 12px;
                                            border-radius: 999px;
                                            border: 1px solid var(--jp-border);
                                        "
                                    >
                                        <i
                                            class="fa-solid fa-users"
                                            aria-hidden="true"
                                        ></i>
                                        {{ posting.quota }} posisi
                                    </span>
                                    <span
                                        v-if="posting.expired_at"
                                        style="
                                            display: inline-flex;
                                            align-items: center;
                                            gap: 6px;
                                            font-size: var(--jp-text-sm);
                                            color: var(--jp-gray-600);
                                            background: var(--jp-bg-surface);
                                            padding: 4px 12px;
                                            border-radius: 999px;
                                            border: 1px solid var(--jp-border);
                                        "
                                    >
                                        <i
                                            class="fa-regular fa-calendar-xmark"
                                            aria-hidden="true"
                                        ></i>
                                        Deadline:
                                        {{ formatDate(posting.expired_at) }}
                                    </span>
                                </div>
                            </div>

                            <!-- Description -->
                            <div
                                style="
                                    background: var(--jp-bg-card);
                                    border: 1px solid var(--jp-border);
                                    border-radius: var(--jp-radius-xl);
                                    padding: var(--jp-space-6);
                                    margin-bottom: var(--jp-space-5);
                                "
                            >
                                <h2
                                    style="
                                        font-size: var(--jp-text-lg);
                                        font-weight: 700;
                                        margin: 0 0 var(--jp-space-4);
                                    "
                                >
                                    Deskripsi Pekerjaan
                                </h2>
                                <div
                                    class="jp-prose"
                                    v-html="sanitize(posting.description)"
                                />
                            </div>

                            <!-- Requirements -->
                            <div
                                style="
                                    background: var(--jp-bg-card);
                                    border: 1px solid var(--jp-border);
                                    border-radius: var(--jp-radius-xl);
                                    padding: var(--jp-space-6);
                                    margin-bottom: var(--jp-space-5);
                                "
                            >
                                <h2
                                    style="
                                        font-size: var(--jp-text-lg);
                                        font-weight: 700;
                                        margin: 0 0 var(--jp-space-4);
                                    "
                                >
                                    Persyaratan
                                </h2>
                                <div
                                    class="jp-prose"
                                    v-html="sanitize(posting.requirements)"
                                />
                            </div>

                            <!-- Benefits -->
                            <div
                                v-if="posting.benefits"
                                style="
                                    background: var(--jp-bg-card);
                                    border: 1px solid var(--jp-border);
                                    border-radius: var(--jp-radius-xl);
                                    padding: var(--jp-space-6);
                                "
                            >
                                <h2
                                    style="
                                        font-size: var(--jp-text-lg);
                                        font-weight: 700;
                                        margin: 0 0 var(--jp-space-4);
                                    "
                                >
                                    Benefit
                                </h2>
                                <div
                                    class="jp-prose"
                                    v-html="sanitize(posting.benefits)"
                                />
                            </div>
                        </div>

                        <!-- Right: Apply Form -->
                        <div style="position: sticky; top: var(--jp-space-6)">
                            <div
                                style="
                                    background: var(--jp-bg-card);
                                    border: 1px solid var(--jp-border);
                                    border-radius: var(--jp-radius-xl);
                                    padding: var(--jp-space-6);
                                "
                            >
                                <h2
                                    style="
                                        font-size: var(--jp-text-xl);
                                        font-weight: 700;
                                        margin: 0 0 var(--jp-space-1);
                                    "
                                >
                                    Lamar Sekarang
                                </h2>
                                <p
                                    style="
                                        font-size: var(--jp-text-sm);
                                        color: var(--jp-gray-500);
                                        margin: 0 0 var(--jp-space-5);
                                    "
                                >
                                    Isi form di bawah dengan data yang benar.
                                </p>

                                <!-- Success message -->
                                <div
                                    v-if="submitted || flash?.success"
                                    style="
                                        background: var(--jp-success-subtle);
                                        border: 1px solid var(--jp-success);
                                        border-radius: var(--jp-radius-lg);
                                        padding: var(--jp-space-4);
                                        margin-bottom: var(--jp-space-4);
                                        color: var(--jp-success);
                                    "
                                >
                                    <i
                                        class="fa-solid fa-circle-check"
                                        aria-hidden="true"
                                    ></i>
                                    {{
                                        flash?.success ??
                                        'Lamaran berhasil dikirim! Kami akan menghubungi Anda segera.'
                                    }}
                                </div>

                                <!-- Error message -->
                                <div
                                    v-if="flash?.error"
                                    style="
                                        background: #fef2f2;
                                        border: 1px solid var(--jp-danger);
                                        border-radius: var(--jp-radius-lg);
                                        padding: var(--jp-space-4);
                                        margin-bottom: var(--jp-space-4);
                                        color: var(--jp-danger);
                                    "
                                >
                                    <i
                                        class="fa-solid fa-triangle-exclamation"
                                        aria-hidden="true"
                                    ></i>
                                    {{ flash.error }}
                                </div>

                                <form
                                    v-if="!submitted"
                                    novalidate
                                    @submit.prevent="submit"
                                >
                                    <input
                                        v-model="form._hp"
                                        name="_hp"
                                        type="text"
                                        tabindex="-1"
                                        autocomplete="off"
                                        aria-hidden="true"
                                        style="
                                            position: absolute;
                                            left: -9999px;
                                            width: 0;
                                            height: 0;
                                            opacity: 0;
                                        "
                                    />
                                    <div
                                        style="
                                            display: flex;
                                            flex-direction: column;
                                            gap: var(--jp-space-4);
                                        "
                                    >
                                        <div class="jp-form-group">
                                            <label
                                                class="jp-form-label"
                                                for="applyName"
                                                >Nama Lengkap
                                                <span class="required"
                                                    >*</span
                                                ></label
                                            >
                                            <input
                                                type="text"
                                                id="applyName"
                                                class="jp-form-control"
                                                v-model="form.name"
                                                placeholder="Budi Santoso"
                                                required
                                                autocomplete="name"
                                            />
                                            <p
                                                v-if="form.errors.name"
                                                style="
                                                    font-size: var(
                                                        --jp-text-xs
                                                    );
                                                    color: var(--jp-danger);
                                                    margin-top: 4px;
                                                "
                                            >
                                                {{ form.errors.name }}
                                            </p>
                                        </div>

                                        <div class="jp-form-group">
                                            <label
                                                class="jp-form-label"
                                                for="applyEmail"
                                                >Email
                                                <span class="required"
                                                    >*</span
                                                ></label
                                            >
                                            <input
                                                type="email"
                                                id="applyEmail"
                                                class="jp-form-control"
                                                v-model="form.email"
                                                placeholder="budi@email.com"
                                                required
                                                autocomplete="email"
                                            />
                                            <p
                                                v-if="form.errors.email"
                                                style="
                                                    font-size: var(
                                                        --jp-text-xs
                                                    );
                                                    color: var(--jp-danger);
                                                    margin-top: 4px;
                                                "
                                            >
                                                {{ form.errors.email }}
                                            </p>
                                        </div>

                                        <div class="jp-form-group">
                                            <label
                                                class="jp-form-label"
                                                for="applyPhone"
                                                >No. Telepon
                                                <span class="required"
                                                    >*</span
                                                ></label
                                            >
                                            <input
                                                type="tel"
                                                id="applyPhone"
                                                class="jp-form-control"
                                                v-model="form.phone"
                                                placeholder="08123456789"
                                                required
                                                autocomplete="tel"
                                            />
                                            <p
                                                v-if="form.errors.phone"
                                                style="
                                                    font-size: var(
                                                        --jp-text-xs
                                                    );
                                                    color: var(--jp-danger);
                                                    margin-top: 4px;
                                                "
                                            >
                                                {{ form.errors.phone }}
                                            </p>
                                        </div>

                                        <div class="jp-form-group">
                                            <label
                                                class="jp-form-label"
                                                for="applyCV"
                                                >Upload CV (PDF)
                                                <span class="required"
                                                    >*</span
                                                ></label
                                            >
                                            <label
                                                for="applyCV"
                                                style="
                                                    display: flex;
                                                    align-items: center;
                                                    gap: var(--jp-space-3);
                                                    padding: var(--jp-space-3)
                                                        var(--jp-space-4);
                                                    border: 2px dashed
                                                        var(--jp-border);
                                                    border-radius: var(
                                                        --jp-radius-lg
                                                    );
                                                    cursor: pointer;
                                                    transition: border-color
                                                        0.15s;
                                                "
                                                :style="
                                                    form.cv
                                                        ? 'border-color:var(--jp-primary);background:var(--jp-primary-subtle);'
                                                        : ''
                                                "
                                            >
                                                <i
                                                    class="fa-solid fa-file-pdf"
                                                    style="font-size: 1.25rem"
                                                    :style="
                                                        form.cv
                                                            ? 'color:var(--jp-primary)'
                                                            : 'color:var(--jp-gray-400)'
                                                    "
                                                    aria-hidden="true"
                                                ></i>
                                                <span
                                                    style="
                                                        font-size: var(
                                                            --jp-text-sm
                                                        );
                                                    "
                                                    :style="
                                                        form.cv
                                                            ? 'color:var(--jp-primary);font-weight:600;'
                                                            : 'color:var(--jp-gray-500);'
                                                    "
                                                >
                                                    {{
                                                        cvFileName ||
                                                        'Pilih file PDF (maks. 5MB)'
                                                    }}
                                                </span>
                                            </label>
                                            <input
                                                type="file"
                                                id="applyCV"
                                                accept=".pdf"
                                                style="display: none"
                                                @change="onCvChange"
                                            />
                                            <p
                                                v-if="form.errors.cv"
                                                style="
                                                    font-size: var(
                                                        --jp-text-xs
                                                    );
                                                    color: var(--jp-danger);
                                                    margin-top: 4px;
                                                "
                                            >
                                                {{ form.errors.cv }}
                                            </p>
                                        </div>

                                        <div class="jp-form-group">
                                            <label
                                                class="jp-form-label"
                                                for="applyPortfolio"
                                                >Link Portofolio
                                                <span
                                                    style="
                                                        color: var(
                                                            --jp-gray-400
                                                        );
                                                        font-size: var(
                                                            --jp-text-xs
                                                        );
                                                    "
                                                    >(opsional)</span
                                                ></label
                                            >
                                            <input
                                                type="url"
                                                id="applyPortfolio"
                                                class="jp-form-control"
                                                v-model="form.portfolio_url"
                                                placeholder="https://portofolio.anda.com"
                                            />
                                            <p
                                                v-if="form.errors.portfolio_url"
                                                style="
                                                    font-size: var(
                                                        --jp-text-xs
                                                    );
                                                    color: var(--jp-danger);
                                                    margin-top: 4px;
                                                "
                                            >
                                                {{ form.errors.portfolio_url }}
                                            </p>
                                        </div>

                                        <div class="jp-form-group">
                                            <label
                                                class="jp-form-label"
                                                for="applyCover"
                                                >Cover Letter
                                                <span
                                                    style="
                                                        color: var(
                                                            --jp-gray-400
                                                        );
                                                        font-size: var(
                                                            --jp-text-xs
                                                        );
                                                    "
                                                    >(opsional)</span
                                                ></label
                                            >
                                            <textarea
                                                id="applyCover"
                                                class="jp-form-control"
                                                rows="4"
                                                v-model="form.cover_letter"
                                                placeholder="Ceritakan motivasi Anda dan mengapa cocok untuk posisi ini..."
                                            ></textarea>
                                        </div>

                                        <button
                                            type="submit"
                                            class="jp-btn jp-btn-primary jp-btn-lg"
                                            :disabled="form.processing"
                                            style="width: 100%"
                                        >
                                            <i
                                                class="fa-solid fa-paper-plane"
                                                aria-hidden="true"
                                            ></i>
                                            {{
                                                form.processing
                                                    ? 'Mengirim...'
                                                    : 'Kirim Lamaran'
                                            }}
                                        </button>
                                    </div>
                                </form>

                                <div
                                    v-else
                                    style="
                                        text-align: center;
                                        padding: var(--jp-space-6) 0;
                                    "
                                >
                                    <i
                                        class="fa-solid fa-circle-check"
                                        style="
                                            font-size: 2.5rem;
                                            color: var(--jp-success);
                                            display: block;
                                            margin-bottom: var(--jp-space-3);
                                        "
                                    ></i>
                                    <p
                                        style="
                                            font-weight: 600;
                                            margin: 0 0 var(--jp-space-2);
                                        "
                                    >
                                        Lamaran Terkirim!
                                    </p>
                                    <p
                                        style="
                                            font-size: var(--jp-text-sm);
                                            color: var(--jp-gray-500);
                                            margin: 0;
                                        "
                                    >
                                        Tim HRD kami akan menghubungi Anda
                                        melalui email atau telepon.
                                    </p>
                                </div>
                            </div>

                            <!-- Back link -->
                            <div
                                style="
                                    text-align: center;
                                    margin-top: var(--jp-space-4);
                                "
                            >
                                <Link
                                    :href="route('careers.index')"
                                    style="
                                        font-size: var(--jp-text-sm);
                                        color: var(--jp-gray-400);
                                        text-decoration: none;
                                    "
                                >
                                    <i
                                        class="fa-solid fa-arrow-left"
                                        aria-hidden="true"
                                    ></i>
                                    Lihat Lowongan Lainnya
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </main>
    </LandingLayout>
</template>

<style scoped>
@media (max-width: 900px) {
    .career-detail-layout {
        grid-template-columns: 1fr !important;
    }
}

.jp-prose :deep(ul) {
    list-style-type: disc;
    padding-left: 1.5rem;
    margin: 0.75rem 0;
}
.jp-prose :deep(ol) {
    list-style-type: decimal;
    padding-left: 1.5rem;
    margin: 0.75rem 0;
}
.jp-prose :deep(li) {
    display: list-item;
    margin: 0.35rem 0;
    line-height: 1.65;
}
.jp-prose :deep(p) {
    margin: 0.5rem 0;
    line-height: 1.65;
}
.jp-prose :deep(strong) {
    font-weight: 600;
}
</style>
