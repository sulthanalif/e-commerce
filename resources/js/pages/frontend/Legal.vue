<script setup lang="ts">
import LandingLayout from '@/layouts/LandingLayout.vue';
import { useWhatsapp } from '@/composables/useWhatsapp';
import { Head, Link } from '@inertiajs/vue3';
import DOMPurify from 'dompurify';
import { computed } from 'vue';

interface LegalPolicySummary {
    id: string;
    key: string;
    title: string;
    slug: string;
    summary?: string | null;
    last_updated_at?: string | null;
}

interface ActivePolicyData extends LegalPolicySummary {
    content: string;
    meta_title?: string | null;
    meta_description?: string | null;
    is_active: boolean;
}

const props = defineProps<{
    activePolicy: ActivePolicyData;
    policies: LegalPolicySummary[];
}>();

const { waLink } = useWhatsapp();

const sanitize = (html: string) => {
    return DOMPurify.sanitize(html, {
        ADD_ATTR: ['target', 'rel'],
    });
};

const getPolicyIcon = (key: string) => {
    switch (key) {
        case 'warranty':
            return 'fa-solid fa-shield-halved';
        case 'return':
            return 'fa-solid fa-rotate-left';
        case 'privacy':
            return 'fa-solid fa-lock';
        case 'terms':
            return 'fa-solid fa-file-contract';
        default:
            return 'fa-solid fa-file-lines';
    }
};

const getPolicyShortDesc = (key: string) => {
    switch (key) {
        case 'warranty':
            return 'Cakupan garansi resmi & servis';
        case 'return':
            return 'Tukar baru & refund 7 hari';
        case 'privacy':
            return 'Perlindungan data & transaksi';
        case 'terms':
            return 'Ketentuan belanja & pengiriman';
        default:
            return 'Informasi & ketentuan resmi';
    }
};

const pageTitle = computed(() => {
    return props.activePolicy.meta_title || `${props.activePolicy.title} — Jaya PC Jakarta`;
});

const pageDescription = computed(() => {
    return (
        props.activePolicy.meta_description ||
        props.activePolicy.summary ||
        'Pusat kebijakan, garansi, retur, privasi, dan syarat ketentuan resmi Jaya PC Jakarta.'
    );
});

const formattedDate = computed(() => {
    const raw = props.activePolicy.last_updated_at;
    if (!raw) return '';
    if (!raw.includes('T') && !raw.includes(':') && !/^\d{4}-\d{2}-\d{2}$/.test(raw)) {
        return raw;
    }
    try {
        const d = new Date(raw);
        if (isNaN(d.getTime())) return raw;
        return d.toLocaleDateString('id-ID', {
            day: 'numeric',
            month: 'long',
            year: 'numeric',
        });
    } catch {
        return raw;
    }
});
</script>

<template>
    <LandingLayout>
        <Head>
            <title>{{ pageTitle }}</title>
            <meta name="description" :content="pageDescription" />
            <meta property="og:title" :content="pageTitle" />
            <meta property="og:description" :content="pageDescription" />
        </Head>

        <main id="jp-main-content" class="jp-legal-page">
            <!-- Breadcrumbs -->
            <div class="jp-breadcrumb-wrap">
                <div class="jp-container">
                    <ol class="jp-breadcrumb-list">
                        <li class="jp-breadcrumb-item">
                            <Link href="/">Beranda</Link>
                        </li>
                        <li class="jp-breadcrumb-separator" aria-hidden="true">
                            <i class="fa-solid fa-chevron-right text-xs"></i>
                        </li>
                        <li class="jp-breadcrumb-item">
                            <Link href="/kebijakan">Pusat Kebijakan</Link>
                        </li>
                        <li class="jp-breadcrumb-separator" aria-hidden="true">
                            <i class="fa-solid fa-chevron-right text-xs"></i>
                        </li>
                        <li class="jp-breadcrumb-item active" aria-current="page">
                            {{ activePolicy.title }}
                        </li>
                    </ol>
                </div>
            </div>

            <!-- Hero Banner -->
            <section class="jp-legal-hero">
                <div class="jp-container">
                    <div class="jp-legal-hero-inner">
                        <div class="jp-legal-badge">
                            <i class="fa-solid fa-scale-balanced" aria-hidden="true"></i>
                            Pusat Kebijakan &amp; Perlindungan Konsumen
                        </div>
                        <h1 class="jp-legal-hero-title">
                            {{ activePolicy.title }}
                        </h1>
                        <p v-if="activePolicy.summary" class="jp-legal-hero-desc">
                            {{ activePolicy.summary }}
                        </p>
                        <div v-if="formattedDate" class="jp-legal-hero-meta">
                            <i class="fa-regular fa-clock" aria-hidden="true"></i>
                            Terakhir diperbarui: {{ formattedDate }}
                        </div>
                    </div>
                </div>
            </section>

            <!-- Main Content Grid -->
            <section class="jp-legal-content-section">
                <div class="jp-container">
                    <div class="jp-legal-layout">
                        <!-- Sidebar Navigasi Kebijakan (Desktop & Sticky) -->
                        <aside class="jp-legal-sidebar" aria-label="Menu Kebijakan">
                            <div class="jp-legal-nav-card">
                                <div class="jp-legal-nav-header">
                                    <div class="jp-legal-nav-title">Daftar Kebijakan</div>
                                    <div class="jp-legal-nav-subtitle">Pilih dokumen untuk membaca</div>
                                </div>

                                <nav class="jp-legal-nav-list">
                                    <Link
                                        v-for="p in policies"
                                        :key="p.key"
                                        :href="`/kebijakan/${p.slug}`"
                                        class="jp-legal-nav-item"
                                        :class="{ active: p.key === activePolicy.key }"
                                        :aria-current="p.key === activePolicy.key ? 'page' : undefined"
                                    >
                                        <div class="jp-legal-nav-icon">
                                            <i :class="getPolicyIcon(p.key)" aria-hidden="true"></i>
                                        </div>
                                        <div class="jp-legal-nav-info">
                                            <span class="jp-legal-nav-label">{{ p.title }}</span>
                                            <span class="jp-legal-nav-desc">{{ getPolicyShortDesc(p.key) }}</span>
                                        </div>
                                        <i class="fa-solid fa-chevron-right jp-legal-nav-arrow" aria-hidden="true"></i>
                                    </Link>
                                </nav>
                            </div>

                            <!-- Bantuan & Kontak Cepat -->
                            <div class="jp-legal-help-card">
                                <div class="jp-legal-help-icon">
                                    <i class="fa-solid fa-headset" aria-hidden="true"></i>
                                </div>
                                <h3 class="jp-legal-help-title">Butuh Bantuan Klaim?</h3>
                                <p class="jp-legal-help-desc">
                                    Punya pertanyaan mengenai garansi unit atau ingin memproses retur pesanan? Tim Jaya PC siap membantu Anda.
                                </p>
                                <div class="jp-legal-help-actions">
                                    <a
                                        :href="waLink('Halo tim Jaya PC, saya ingin konsultasi mengenai garansi/retur barang.')"
                                        target="_blank"
                                        rel="noopener"
                                        class="jp-btn-wa"
                                    >
                                        <i class="fa-brands fa-whatsapp" aria-hidden="true"></i>
                                        Chat WhatsApp
                                    </a>
                                    <Link href="/contact" class="jp-btn-contact">
                                        Halaman Kontak
                                    </Link>
                                </div>
                            </div>
                        </aside>

                        <!-- Panel Pembaca Dokumen Legal -->
                        <article class="jp-legal-article-card">
                            <div class="jp-legal-article-header">
                                <div class="jp-legal-article-tag">
                                    <i :class="getPolicyIcon(activePolicy.key)" aria-hidden="true"></i>
                                    Dokumen Resmi Jaya PC Jakarta
                                </div>
                                <h2 class="jp-legal-article-heading">
                                    {{ activePolicy.title }}
                                </h2>
                                <div class="jp-legal-article-divider"></div>
                            </div>

                            <!-- Render Isi Konten Kaya -->
                            <!-- eslint-disable-next-line vue/no-v-html -->
                            <div
                                class="jp-legal-article-body"
                                v-html="sanitize(activePolicy.content)"
                            ></div>

                            <!-- Footer Dokumen -->
                            <div class="jp-legal-article-footer">
                                <div class="jp-legal-footer-note">
                                    <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                                    <span>
                                        Kebijakan ini berlaku untuk seluruh transaksi yang dilakukan melalui platform resmi Jaya PC Jakarta.
                                    </span>
                                </div>

                                <div class="jp-legal-footer-nav">
                                    <a
                                        href="#jp-main-content"
                                        class="jp-btn-back-top"
                                    >
                                        <i class="fa-solid fa-arrow-up" aria-hidden="true"></i>
                                        Kembali ke Atas
                                    </a>
                                </div>
                            </div>
                        </article>
                    </div>
                </div>
            </section>
        </main>
    </LandingLayout>
</template>

<style scoped>
.jp-legal-page {
    background-color: var(--jp-bg-surface, #f8fafc);
    color: var(--jp-gray-900, #0f172a);
    min-height: 80vh;
    padding-bottom: 80px;
}

/* Breadcrumb */
.jp-breadcrumb-wrap {
    background-color: #ffffff;
    border-bottom: 1px solid var(--jp-border-color, #e2e8f0);
    padding: 12px 0;
}

.jp-container {
    max-width: 1320px;
    margin: 0 auto;
    padding: 0 20px;
}

.jp-breadcrumb-list {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
    margin: 0;
    padding: 0;
    list-style: none;
    font-size: var(--jp-text-sm, 14px);
}

.jp-breadcrumb-item a {
    color: var(--jp-gray-600, #475569);
    text-decoration: none;
    transition: color 0.15s ease;
}

.jp-breadcrumb-item a:hover {
    color: var(--jp-primary, #1e3a8a);
}

.jp-breadcrumb-item.active {
    color: var(--jp-gray-900, #0f172a);
    font-weight: 600;
}

.jp-breadcrumb-separator {
    color: var(--jp-gray-400, #94a3b8);
}

/* Hero Section */
.jp-legal-hero {
    background: linear-gradient(180deg, #ffffff 0%, var(--jp-bg-surface, #f8fafc) 100%);
    border-bottom: 1px solid var(--jp-border-color, #e2e8f0);
    padding: 48px 0 36px;
}

.jp-legal-hero-inner {
    max-width: 860px;
}

.jp-legal-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background-color: var(--jp-primary-subtle, #eff3ff);
    color: var(--jp-primary, #1e3a8a);
    font-size: var(--jp-text-xs, 12px);
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    padding: 6px 14px;
    border-radius: 9999px;
    margin-bottom: 16px;
    border: 1px solid rgba(30, 58, 138, 0.15);
}

.jp-legal-hero-title {
    font-size: clamp(26px, 3.5vw, 38px);
    font-weight: 800;
    line-height: 1.25;
    color: var(--jp-gray-900, #0f172a);
    margin: 0 0 14px;
    letter-spacing: -0.02em;
}

.jp-legal-hero-desc {
    font-size: var(--jp-text-base, 16px);
    line-height: 1.6;
    color: var(--jp-gray-600, #475569);
    margin: 0 0 16px;
}

.jp-legal-hero-meta {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: var(--jp-text-xs, 12px);
    color: var(--jp-gray-500, #64748b);
    background-color: #ffffff;
    padding: 6px 12px;
    border-radius: 6px;
    border: 1px solid var(--jp-border-color, #e2e8f0);
}

/* Layout Grid */
.jp-legal-content-section {
    padding-top: 36px;
}

.jp-legal-layout {
    display: grid;
    grid-template-columns: 340px 1fr;
    gap: 32px;
    align-items: start;
}

/* Sidebar Navigasi */
.jp-legal-sidebar {
    display: flex;
    flex-direction: column;
    gap: 24px;
    position: sticky;
    top: 90px;
}

.jp-legal-nav-card {
    background: #ffffff;
    border: 1px solid var(--jp-border-color, #e2e8f0);
    border-radius: 14px;
    padding: 16px;
    box-shadow: 0 2px 8px rgba(30, 58, 138, 0.04);
}

.jp-legal-nav-header {
    padding: 4px 8px 14px;
    border-bottom: 1px solid var(--jp-border-color, #e2e8f0);
    margin-bottom: 12px;
}

.jp-legal-nav-title {
    font-size: var(--jp-text-base, 16px);
    font-weight: 700;
    color: var(--jp-gray-900, #0f172a);
}

.jp-legal-nav-subtitle {
    font-size: var(--jp-text-xs, 12px);
    color: var(--jp-gray-500, #64748b);
    margin-top: 2px;
}

.jp-legal-nav-list {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.jp-legal-nav-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 14px;
    border-radius: 10px;
    text-decoration: none;
    border: 1px solid transparent;
    transition: all 0.2s ease;
    background-color: transparent;
}

.jp-legal-nav-item:hover {
    background-color: var(--jp-bg-surface, #f8fafc);
    border-color: var(--jp-border-color, #e2e8f0);
}

.jp-legal-nav-item.active {
    background-color: var(--jp-primary-subtle, #eff3ff);
    border-color: rgba(30, 58, 138, 0.25);
}

.jp-legal-nav-icon {
    width: 36px;
    height: 36px;
    border-radius: 8px;
    background-color: var(--jp-bg-surface, #f8fafc);
    color: var(--jp-gray-600, #475569);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 15px;
    flex-shrink: 0;
    transition: all 0.2s ease;
}

.jp-legal-nav-item.active .jp-legal-nav-icon {
    background-color: var(--jp-primary, #1e3a8a);
    color: #ffffff;
}

.jp-legal-nav-info {
    flex: 1;
    min-width: 0;
}

.jp-legal-nav-label {
    display: block;
    font-size: var(--jp-text-sm, 14px);
    font-weight: 600;
    color: var(--jp-gray-800, #1e293b);
    line-height: 1.3;
}

.jp-legal-nav-item.active .jp-legal-nav-label {
    color: var(--jp-primary, #1e3a8a);
    font-weight: 700;
}

.jp-legal-nav-desc {
    display: block;
    font-size: 11px;
    color: var(--jp-gray-500, #64748b);
    margin-top: 2px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.jp-legal-nav-arrow {
    font-size: 11px;
    color: var(--jp-gray-400, #94a3b8);
    transition: transform 0.2s ease;
}

.jp-legal-nav-item.active .jp-legal-nav-arrow {
    color: var(--jp-primary, #1e3a8a);
    transform: translateX(3px);
}

/* Card Bantuan Samping */
.jp-legal-help-card {
    background: #ffffff;
    border: 1px solid var(--jp-border-color, #e2e8f0);
    border-radius: 14px;
    padding: 20px;
    box-shadow: 0 2px 8px rgba(30, 58, 138, 0.04);
}

.jp-legal-help-icon {
    width: 42px;
    height: 42px;
    border-radius: 10px;
    background-color: var(--jp-accent-subtle, #fff7ed);
    color: var(--jp-accent, #f97316);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    margin-bottom: 14px;
}

.jp-legal-help-title {
    font-size: var(--jp-text-base, 16px);
    font-weight: 700;
    color: var(--jp-gray-900, #0f172a);
    margin: 0 0 6px;
}

.jp-legal-help-desc {
    font-size: var(--jp-text-xs, 13px);
    color: var(--jp-gray-600, #475569);
    line-height: 1.5;
    margin: 0 0 16px;
}

.jp-legal-help-actions {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.jp-btn-wa {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    background-color: #25d366;
    color: #ffffff;
    font-size: var(--jp-text-sm, 14px);
    font-weight: 600;
    padding: 10px 16px;
    border-radius: 8px;
    text-decoration: none;
    transition: background-color 0.15s ease;
}

.jp-btn-wa:hover {
    background-color: #1eb956;
    color: #ffffff;
}

.jp-btn-contact {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    background-color: transparent;
    color: var(--jp-gray-700, #334155);
    border: 1px solid var(--jp-border-color, #e2e8f0);
    font-size: var(--jp-text-sm, 14px);
    font-weight: 600;
    padding: 9px 16px;
    border-radius: 8px;
    text-decoration: none;
    transition: all 0.15s ease;
}

.jp-btn-contact:hover {
    background-color: var(--jp-bg-surface, #f8fafc);
    color: var(--jp-primary, #1e3a8a);
}

/* Card Artikel Konten */
.jp-legal-article-card {
    background: #ffffff;
    border: 1px solid var(--jp-border-color, #e2e8f0);
    border-radius: 16px;
    padding: 40px;
    box-shadow: 0 4px 16px rgba(30, 58, 138, 0.05);
}

.jp-legal-article-tag {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: var(--jp-text-xs, 12px);
    font-weight: 600;
    color: var(--jp-primary, #1e3a8a);
    background-color: var(--jp-primary-subtle, #eff3ff);
    padding: 4px 10px;
    border-radius: 6px;
    margin-bottom: 12px;
}

.jp-legal-article-heading {
    font-size: 26px;
    font-weight: 800;
    color: var(--jp-gray-900, #0f172a);
    margin: 0 0 18px;
    line-height: 1.3;
}

.jp-legal-article-divider {
    height: 1px;
    background-color: var(--jp-border-color, #e2e8f0);
    margin-bottom: 28px;
}

/* Body Tipografi (Prose) */
.jp-legal-article-body {
    font-size: 15px;
    line-height: 1.75;
    color: #334155; /* high contrast slate-700 */
}

.jp-legal-article-body :deep(h2) {
    font-size: 20px;
    font-weight: 700;
    color: var(--jp-gray-900, #0f172a);
    margin: 32px 0 14px;
    padding-bottom: 8px;
    border-bottom: 1px solid #f1f5f9;
}

.jp-legal-article-body :deep(h2:first-child) {
    margin-top: 0;
}

.jp-legal-article-body :deep(h3) {
    font-size: 17px;
    font-weight: 600;
    color: var(--jp-gray-900, #0f172a);
    margin: 24px 0 10px;
}

.jp-legal-article-body :deep(p) {
    margin: 0 0 16px;
}

.jp-legal-article-body :deep(ul) {
    list-style-type: disc !important;
    margin: 0 0 20px;
    padding-left: 28px;
}

.jp-legal-article-body :deep(ol) {
    list-style-type: decimal !important;
    margin: 0 0 20px;
    padding-left: 28px;
}

.jp-legal-article-body :deep(li) {
    display: list-item !important;
    margin-bottom: 8px;
    line-height: 1.65;
}

.jp-legal-article-body :deep(ul ul) {
    list-style-type: circle !important;
    margin: 6px 0 6px 20px;
}

.jp-legal-article-body :deep(ol ol) {
    list-style-type: lower-alpha !important;
    margin: 6px 0 6px 20px;
}

.jp-legal-article-body :deep(strong) {
    color: var(--jp-gray-900, #0f172a);
    font-weight: 600;
}

.jp-legal-article-body :deep(a) {
    color: var(--jp-primary, #1e3a8a);
    text-decoration: underline;
    text-underline-offset: 3px;
}

.jp-legal-article-body :deep(blockquote) {
    margin: 20px 0;
    padding: 12px 20px;
    background-color: #f8fafc;
    border-left: 4px solid var(--jp-primary, #1e3a8a);
    color: var(--jp-gray-700, #334155);
    border-radius: 0 8px 8px 0;
    font-style: italic;
}

.jp-legal-article-body :deep(table) {
    width: 100%;
    border-collapse: collapse;
    margin: 24px 0;
    font-size: 14px;
}

.jp-legal-article-body :deep(th),
.jp-legal-article-body :deep(td) {
    border: 1px solid var(--jp-border-color, #e2e8f0);
    padding: 10px 14px;
    text-align: left;
}

.jp-legal-article-body :deep(th) {
    background-color: #f8fafc;
    font-weight: 600;
    color: var(--jp-gray-900, #0f172a);
}

/* Footer Artikel */
.jp-legal-article-footer {
    margin-top: 48px;
    padding-top: 24px;
    border-top: 1px solid var(--jp-border-color, #e2e8f0);
    display: flex;
    flex-direction: column;
    gap: 16px;
}

@media (min-width: 640px) {
    .jp-legal-article-footer {
        flex-direction: row;
        align-items: center;
        justify-content: space-between;
    }
}

.jp-legal-footer-note {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    font-size: var(--jp-text-xs, 12px);
    color: var(--jp-gray-500, #64748b);
    line-height: 1.5;
    max-width: 520px;
}

.jp-legal-footer-note i {
    color: var(--jp-primary, #1e3a8a);
    margin-top: 2px;
}

.jp-btn-back-top {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: var(--jp-text-xs, 12px);
    font-weight: 600;
    color: var(--jp-gray-600, #475569);
    text-decoration: none;
    transition: color 0.15s ease;
}

.jp-btn-back-top:hover {
    color: var(--jp-primary, #1e3a8a);
}

/* Responsif Mobile & Tablet */
@media (max-width: 991px) {
    .jp-legal-layout {
        grid-template-columns: 1fr;
        gap: 24px;
    }

    .jp-legal-sidebar {
        position: static;
    }

    .jp-legal-nav-list {
        display: grid;
        grid-template-columns: 1fr 1fr;
    }

    .jp-legal-article-card {
        padding: 24px 20px;
    }
}

@media (max-width: 639px) {
    .jp-legal-nav-list {
        grid-template-columns: 1fr;
    }

    .jp-legal-hero {
        padding: 32px 0 24px;
    }
}
</style>
