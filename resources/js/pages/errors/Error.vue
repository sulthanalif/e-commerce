<script setup lang="ts">
import { useCart } from '@/composables/useCart';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, ref } from 'vue';

interface CategoryItem {
    id: string | number;
    name: string;
    slug: string;
    icon?: string | null;
}

interface Props {
    status?: number;
    message?: string | null;
    categories?: CategoryItem[];
}

const props = withDefaults(defineProps<Props>(), {
    status: 404,
    message: null,
    categories: () => [],
});

const page = usePage();
const searchQuery = ref('');
const currentYear = new Date().getFullYear();

const siteName = computed(() => (page.props as any).name || 'Jaya PC');
const logoUrl = computed(() => (page.props as any).logo || '/images/logo.png');
const footerLogoUrl = computed(() => logoUrl.value);

const waNumber = computed(() => {
    const raw = (page.props as any).whatsapp?.number || '6281280097479';
    return String(raw).replace(/\D/g, '');
});

const waUrl = computed(() => `https://wa.me/${waNumber.value || '6281280097479'}`);
const instagramUrl = 'https://instagram.com/jayapc';

const categoryMap = computed(() => {
    const map = new Map<string, CategoryItem>();
    props.categories.forEach((cat) => map.set(cat.slug, cat));
    return map;
});

const gpuCategory = computed(() => categoryMap.value.get('gpu'));
const cpuCategory = computed(() => categoryMap.value.get('cpu'));
const ramCategory = computed(() => categoryMap.value.get('ram'));
const storageCategory = computed(() => categoryMap.value.get('storage'));
const prebuiltCategory = computed(() => categoryMap.value.get('pre-built'));

const handleSearch = () => {
    const q = searchQuery.value.trim();
    if (q) {
        router.visit('/shop', {
            method: 'get',
            data: { q },
            preserveState: false,
        });
    }
};

const { totalItems: cartCount, syncFromStorage: syncCart } = useCart();

onMounted(() => {
    syncCart();
    window.addEventListener('jp-cart-updated', syncCart);
    window.addEventListener('storage', syncCart);
});

onUnmounted(() => {
    window.removeEventListener('jp-cart-updated', syncCart);
    window.removeEventListener('storage', syncCart);
});

const handleGoBack = () => {
    if (window.history.length > 1) {
        window.history.back();
    } else {
        router.visit('/');
    }
};
</script>

<template>
    <div class="jp-error-page">
        <Head :title="`${status}: Halaman Tidak Ditemukan | ${siteName}`" />

        <!-- Navbar -->
        <nav id="jpNavbar" class="jp-navbar" role="navigation" aria-label="Navigasi utama">
            <div class="jp-container">
                <div class="jp-navbar-inner">
                    <Link href="/" class="jp-navbar-brand" :aria-label="`${siteName}: Halaman Utama`">
                        <img
                            :src="logoUrl"
                            :alt="siteName"
                            width="120"
                            height="36"
                            style="max-height: 36px; width: auto; object-fit: contain;"
                            loading="eager"
                            @error="(e: Event) => ((e.target as HTMLImageElement).src = '/images/logo.png')"
                        />
                    </Link>
                    <div class="jp-navbar-actions">
                        <Link href="/shop" class="jp-nav-icon-btn" aria-label="Toko">
                            <i class="fa-solid fa-store" aria-hidden="true"></i>
                        </Link>
                        <Link href="/cart" class="jp-nav-icon-btn" aria-label="Keranjang" title="Keranjang Belanja">
                            <i class="fa-solid fa-bag-shopping" aria-hidden="true"></i>
                            <span v-if="cartCount > 0" class="jp-nav-badge">{{ cartCount }}</span>
                        </Link>
                        <Link href="/pc-builder" class="jp-btn-rakit">
                            <i class="fa-solid fa-screwdriver-wrench" aria-hidden="true"></i> Rakit PC
                        </Link>
                    </div>
                </div>
            </div>
        </nav>

        <!-- Main Error Content -->
        <main id="jp-main-content" class="jp-error-main" role="main" aria-label="Halaman error 404">
            <div class="jp-error-wrap">
                <!-- Ilustrasi Kiri -->
                <div class="jp-error-illustration" aria-hidden="true">
                    <div class="jp-error-circle-1"></div>
                    <div class="jp-error-circle-2"></div>
                    <div class="jp-error-code">{{ status }}</div>
                    <i class="jp-error-icon fa-solid fa-gear"></i>
                </div>

                <!-- Konten Kanan -->
                <div class="jp-error-content">
                    <div class="jp-error-badge">
                        <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                        Error {{ status }}: Halaman Tidak Ditemukan
                    </div>

                    <h1 class="jp-error-title">
                        Halaman Tidak<br />
                        <span class="accent">Ditemukan</span>
                    </h1>

                    <p class="jp-error-desc">
                        {{ message || `Oops! Halaman yang kamu cari sepertinya sudah dipindah, dihapus, atau mungkin URL-nya salah ketik. Jangan khawatir, masih banyak produk PC gaming terbaik yang bisa kamu temukan di ${siteName}!` }}
                    </p>

                    <!-- Search Form -->
                    <form id="jpErrorSearchForm" class="jp-error-search" role="search" aria-label="Cari produk" @submit.prevent="handleSearch">
                        <input
                            id="jpErrorSearch"
                            v-model="searchQuery"
                            type="search"
                            name="q"
                            placeholder="Cari GPU, CPU, RAM, SSD..."
                            :aria-label="`Cari produk di ${siteName}`"
                            autocomplete="off"
                        />
                        <button id="jpErrorSearchBtn" type="submit" aria-label="Cari produk">
                            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                        </button>
                    </form>

                    <!-- Action Buttons -->
                    <div class="jp-error-actions">
                        <Link href="/" class="jp-btn jp-btn-primary jp-btn-lg">
                            <i class="fa-solid fa-house" aria-hidden="true"></i>
                            Ke Beranda
                        </Link>
                        <Link href="/shop" class="jp-btn jp-btn-outline-primary jp-btn-lg">
                            <i class="fa-solid fa-store" aria-hidden="true"></i>
                            Lihat Produk
                        </Link>
                        <button type="button" class="jp-btn jp-btn-ghost jp-btn-lg" aria-label="Kembali ke halaman sebelumnya" @click="handleGoBack">
                            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                            Kembali
                        </button>
                    </div>

                    <!-- Quick Links -->
                    <div class="jp-error-links">
                        <p class="jp-error-links-title">Atau langsung ke</p>
                        <div class="jp-error-link-grid">
                            <Link :href="`/shop?cat=${gpuCategory?.slug || 'gpu'}`" class="jp-error-link-item">
                                <i class="fa-solid fa-microchip" aria-hidden="true"></i>
                                <span>{{ gpuCategory?.name || 'Graphics Card' }}</span>
                            </Link>

                            <Link :href="`/shop?cat=${cpuCategory?.slug || 'cpu'}`" class="jp-error-link-item">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="jp-cat-svg" aria-hidden="true"><rect width="16" height="16" x="4" y="4" rx="2"/><rect width="6" height="6" x="9" y="9" rx="1"/><path d="M15 2v2"/><path d="M15 20v2"/><path d="M2 15h2"/><path d="M2 9h2"/><path d="M20 15h2"/><path d="M20 9h2"/><path d="M9 2v2"/><path d="M9 20v2"/></svg>
                                <span>{{ cpuCategory?.name || 'Processor' }}</span>
                            </Link>

                            <Link :href="`/shop?cat=${ramCategory?.slug || 'ram'}`" class="jp-error-link-item">
                                <i class="fa-solid fa-memory" aria-hidden="true"></i>
                                <span>{{ ramCategory?.name || 'RAM DDR4 & DDR5' }}</span>
                            </Link>

                            <Link :href="`/shop?cat=${storageCategory?.slug || 'storage'}`" class="jp-error-link-item">
                                <i class="fa-solid fa-hard-drive" aria-hidden="true"></i>
                                <span>{{ storageCategory?.name || 'SSD & HDD' }}</span>
                            </Link>

                            <Link :href="`/shop?cat=${prebuiltCategory?.slug || 'pre-built'}`" class="jp-error-link-item">
                                <i class="fa-solid fa-desktop" aria-hidden="true"></i>
                                <span>{{ prebuiltCategory?.name || 'Pre-Built PC' }}</span>
                            </Link>

                            <Link
                                href="/shop?filter=sale"
                                class="jp-error-link-item"
                                style="border-color: var(--jp-danger-subtle, #FEF2F2); color: var(--jp-danger, #DC2626);"
                            >
                                <i class="fa-solid fa-fire" aria-hidden="true" style="color: var(--jp-danger, #DC2626);"></i>
                                <span>On Sale: Diskon s/d 50%</span>
                            </Link>

                            <Link
                                href="/pc-builder"
                                class="jp-error-link-item"
                                style="border-color: var(--jp-accent, #F97316); color: var(--jp-accent-dark, #EA6C0A);"
                            >
                                <i class="fa-solid fa-screwdriver-wrench" aria-hidden="true" style="color: var(--jp-accent, #F97316);"></i>
                                <span>Rakit PC Configurator</span>
                            </Link>

                            <Link href="/contact" class="jp-error-link-item">
                                <i class="fa-solid fa-headset" aria-hidden="true"></i>
                                <span>Hubungi Kami</span>
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </main>

        <!-- Footer Minimal -->
        <footer style="background: var(--jp-bg-footer, #0F172A); padding: var(--jp-space-6, 1.5rem) 0;" role="contentinfo">
            <div class="jp-container">
                <div class="jp-error-footer-inner">
                    <Link href="/" :aria-label="siteName">
                        <img
                            :src="footerLogoUrl"
                            :alt="siteName"
                            style="height: 28px; width: auto; object-fit: contain; filter: brightness(0) invert(1);"
                            @error="(e: Event) => ((e.target as HTMLImageElement).src = '/images/logo.png')"
                        />
                    </Link>
                    <p style="font-size: var(--jp-text-xs, 0.75rem); color: rgba(255, 255, 255, 0.6); margin: 0;">
                        &copy; {{ currentYear }} {{ siteName }}. Toko PC Gaming &amp; Office Terpercaya.
                    </p>
                    <div style="display: flex; gap: var(--jp-space-4, 1rem); align-items: center;">
                        <a
                            :href="waUrl"
                            style="color: rgba(255, 255, 255, 0.7); font-size: var(--jp-text-sm, 0.875rem); transition: color var(--jp-transition-fast, 150ms ease);"
                            target="_blank"
                            rel="noopener noreferrer"
                            :aria-label="`WhatsApp ${siteName}`"
                        >
                            <i class="fa-brands fa-whatsapp"></i>
                        </a>
                        <a
                            :href="instagramUrl"
                            style="color: rgba(255, 255, 255, 0.7); font-size: var(--jp-text-sm, 0.875rem); transition: color var(--jp-transition-fast, 150ms ease);"
                            target="_blank"
                            rel="noopener noreferrer"
                            :aria-label="`Instagram ${siteName}`"
                        >
                            <i class="fa-brands fa-instagram"></i>
                        </a>
                    </div>
                </div>
            </div>
        </footer>

        <!-- Floating WA -->
        <a
            :href="waUrl"
            class="jp-wa-float"
            target="_blank"
            rel="noopener noreferrer"
            :aria-label="`Chat WhatsApp ${siteName}`"
        >
            <i class="fa-brands fa-whatsapp"></i>
        </a>
    </div>
</template>

<style scoped>
/* Fallback tokens matching Jaya PC design system */
:root, .jp-error-page {
    --jp-primary: #1E3A8A;
    --jp-primary-dark: #162D6E;
    --jp-primary-light: #2D52B8;
    --jp-primary-subtle: #EFF3FF;
    --jp-accent: #F97316;
    --jp-accent-dark: #EA6C0A;
    --jp-accent-light: #FEB272;
    --jp-danger: #DC2626;
    --jp-danger-subtle: #FEF2F2;
    --jp-white: #FFFFFF;
    --jp-gray-500: #64748B;
    --jp-gray-600: #475569;
    --jp-gray-700: #334155;
    --jp-gray-900: #0F172A;
    --jp-bg-body: #FFFFFF;
    --jp-bg-surface: #F8FAFC;
    --jp-bg-footer: #0F172A;
    --jp-font-primary: 'Inter', system-ui, -apple-system, sans-serif;
    --jp-text-xs: 0.75rem;
    --jp-text-sm: 0.875rem;
    --jp-text-base: 1rem;
    --jp-text-2xl: 1.875rem;
    --jp-text-3xl: 2.25rem;
    --jp-text-4xl: 3rem;
    --jp-fw-medium: 500;
    --jp-fw-semibold: 600;
    --jp-fw-bold: 700;
    --jp-fw-extrabold: 800;
    --jp-fw-black: 900;
    --jp-lh-tight: 1.25;
    --jp-lh-relaxed: 1.625;
    --jp-ls-tight: -0.025em;
    --jp-ls-wider: 0.1em;
    --jp-space-1: 0.25rem;
    --jp-space-2: 0.5rem;
    --jp-space-3: 0.75rem;
    --jp-space-4: 1rem;
    --jp-space-5: 1.25rem;
    --jp-space-6: 1.5rem;
    --jp-space-8: 2rem;
    --jp-space-12: 3rem;
    --jp-border-width: 1px;
    --jp-border-width-2: 2px;
    --jp-border-color: #E2E8F0;
    --jp-radius-md: 0.5rem;
    --jp-radius-lg: 0.75rem;
    --jp-radius-full: 9999px;
    --jp-transition-fast: 150ms ease;
}

.jp-error-page {
    min-height: 100vh;
    display: flex;
    flex-direction: column;
    background-color: var(--jp-bg-body, #FFFFFF);
    overflow-x: hidden;
    font-family: var(--jp-font-primary);
    color: var(--jp-gray-900, #0F172A);
}

.jp-container {
    width: 100%;
    max-width: 1200px;
    margin-left: auto;
    margin-right: auto;
    padding-left: 1rem;
    padding-right: 1rem;
}

/* Navbar */
.jp-navbar {
    background-color: #FFFFFF;
    border-bottom: 1px solid var(--jp-border-color, #E2E8F0);
    position: sticky;
    top: 0;
    z-index: 50;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
}

.jp-navbar-inner {
    display: flex;
    align-items: center;
    justify-content: space-between;
    height: 64px;
}

.jp-navbar-brand {
    display: flex;
    align-items: center;
    text-decoration: none;
}

.jp-navbar-actions {
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.jp-nav-icon-btn {
    position: relative;
    width: 38px;
    height: 38px;
    border-radius: var(--jp-radius-md, 0.5rem);
    border: none;
    background: transparent;
    color: var(--jp-gray-600, #475569);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: var(--jp-text-md, 1.125rem);
    transition: background-color var(--jp-transition-fast, 150ms ease),
                color var(--jp-transition-fast, 150ms ease);
    cursor: pointer;
    text-decoration: none;
}

.jp-nav-icon-btn:hover {
    background-color: var(--jp-primary-subtle, #EFF3FF);
    color: var(--jp-primary, #1E3A8A);
}

.jp-nav-badge {
    position: absolute;
    top: 2px;
    right: 2px;
    min-width: 16px;
    height: 16px;
    padding: 0 4px;
    background-color: var(--jp-accent, #F97316);
    color: var(--jp-gray-900, #0F172A);
    font-size: 10px;
    font-weight: 700;
    border-radius: 9999px;
    display: flex;
    align-items: center;
    justify-content: center;
    line-height: 1;
}

.jp-btn-rakit {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.45rem 1rem;
    border-radius: 9999px;
    background: linear-gradient(135deg, var(--jp-accent, #F97316), var(--jp-accent-dark, #EA6C0A));
    color: #FFFFFF;
    font-size: 0.8125rem;
    font-weight: 600;
    text-decoration: none;
    box-shadow: 0 2px 8px rgba(249, 115, 22, 0.25);
    transition: transform var(--jp-transition-fast, 150ms ease), box-shadow var(--jp-transition-fast, 150ms ease);
}

.jp-btn-rakit:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(249, 115, 22, 0.35);
    color: #FFFFFF;
}

/* Main */
.jp-error-main {
    flex: 1;
    display: flex;
    align-items: center;
    padding: var(--jp-space-12, 3rem) 0;
}

.jp-error-wrap {
    display: flex;
    align-items: center;
    gap: var(--jp-space-12, 3rem);
    max-width: 1040px;
    margin: 0 auto;
    padding: 0 var(--jp-space-6, 1.5rem);
    width: 100%;
}

.jp-error-illustration {
    flex-shrink: 0;
    position: relative;
    width: 300px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.jp-error-code {
    font-size: 9.5rem;
    font-weight: var(--jp-fw-black, 900);
    line-height: 1;
    background: linear-gradient(135deg, var(--jp-primary, #1E3A8A) 0%, var(--jp-primary-light, #2D52B8) 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    letter-spacing: -0.05em;
    user-select: none;
    position: relative;
    z-index: 2;
}

.jp-error-circle-1 {
    position: absolute;
    top: -15px;
    right: -15px;
    width: 150px;
    height: 150px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--jp-accent, #F97316) 0%, var(--jp-accent-light, #FEB272) 100%);
    opacity: 0.12;
    z-index: 1;
    animation: jp-float 4s ease-in-out infinite;
}

.jp-error-circle-2 {
    position: absolute;
    bottom: 15px;
    left: -20px;
    width: 95px;
    height: 95px;
    border-radius: 50%;
    background: var(--jp-primary, #1E3A8A);
    opacity: 0.08;
    z-index: 1;
    animation: jp-float 6s ease-in-out infinite reverse;
}

.jp-error-icon {
    font-size: 3.5rem;
    color: var(--jp-primary, #1E3A8A);
    opacity: 0.15;
    position: absolute;
    bottom: 5px;
    right: 5px;
    animation: jp-spin-slow 20s linear infinite;
}

.jp-error-content {
    flex: 1;
    min-width: 0;
}

.jp-error-badge {
    display: inline-flex;
    align-items: center;
    gap: var(--jp-space-2, 0.5rem);
    background-color: var(--jp-danger-subtle, #FEF2F2);
    border: 1px solid var(--jp-danger, #DC2626);
    color: var(--jp-danger, #DC2626);
    padding: var(--jp-space-1, 0.25rem) var(--jp-space-4, 1rem);
    border-radius: var(--jp-radius-full, 9999px);
    font-size: var(--jp-text-xs, 0.75rem);
    font-weight: var(--jp-fw-bold, 700);
    text-transform: uppercase;
    letter-spacing: var(--jp-ls-wider, 0.1em);
    margin-bottom: var(--jp-space-4, 1rem);
}

.jp-error-title {
    font-size: var(--jp-text-4xl, 3rem);
    font-weight: var(--jp-fw-extrabold, 800);
    color: var(--jp-gray-900, #0F172A);
    text-transform: uppercase;
    letter-spacing: var(--jp-ls-tight, -0.025em);
    line-height: var(--jp-lh-tight, 1.25);
    margin-bottom: var(--jp-space-3, 0.75rem);
}

.jp-error-title .accent {
    color: var(--jp-primary, #1E3A8A);
}

.jp-error-desc {
    font-size: var(--jp-text-base, 1rem);
    color: var(--jp-gray-600, #475569);
    line-height: var(--jp-lh-relaxed, 1.625);
    margin-bottom: var(--jp-space-6, 1.5rem);
    max-width: 480px;
}

/* Search */
.jp-error-search {
    position: relative;
    margin-bottom: var(--jp-space-6, 1.5rem);
    max-width: 440px;
    width: 100%;
}

.jp-error-search input {
    width: 100%;
    height: 48px;
    padding: 0 54px 0 var(--jp-space-5, 1.25rem);
    border: var(--jp-border-width-2, 2px) solid var(--jp-border-color, #E2E8F0);
    border-radius: var(--jp-radius-full, 9999px);
    font-family: var(--jp-font-primary);
    font-size: var(--jp-text-sm, 0.875rem);
    color: var(--jp-gray-900, #0F172A);
    background-color: var(--jp-white, #FFFFFF);
    transition: border-color var(--jp-transition-fast, 150ms ease), box-shadow var(--jp-transition-fast, 150ms ease);
}

.jp-error-search input:focus {
    border-color: var(--jp-primary, #1E3A8A);
    box-shadow: 0 0 0 3px rgba(30, 58, 138, 0.12);
    outline: none;
}

.jp-error-search button {
    position: absolute;
    right: 5px;
    top: 5px;
    width: 38px;
    height: 38px;
    border-radius: var(--jp-radius-full, 9999px);
    background-color: var(--jp-primary, #1E3A8A);
    border: none;
    color: var(--jp-white, #FFFFFF);
    font-size: var(--jp-text-sm, 0.875rem);
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: background-color var(--jp-transition-fast, 150ms ease), transform var(--jp-transition-fast, 150ms ease);
}

.jp-error-search button:hover {
    background-color: var(--jp-primary-dark, #162D6E);
    transform: scale(1.04);
}

/* Actions */
.jp-error-actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--jp-space-3, 0.75rem);
    margin-bottom: var(--jp-space-8, 2rem);
}

.jp-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    padding: 0.65rem 1.25rem;
    border-radius: var(--jp-radius-lg, 0.75rem);
    font-size: var(--jp-text-sm, 0.875rem);
    font-weight: var(--jp-fw-semibold, 600);
    text-decoration: none;
    transition: all var(--jp-transition-fast, 150ms ease);
    cursor: pointer;
    border: 1px solid transparent;
}

.jp-btn-primary {
    background-color: var(--jp-primary, #1E3A8A);
    color: #FFFFFF;
}

.jp-btn-primary:hover {
    background-color: var(--jp-primary-dark, #162D6E);
    color: #FFFFFF;
    transform: translateY(-1px);
}

.jp-btn-outline-primary {
    background-color: transparent;
    border-color: var(--jp-primary, #1E3A8A);
    color: var(--jp-primary, #1E3A8A);
}

.jp-btn-outline-primary:hover {
    background-color: var(--jp-primary-subtle, #EFF3FF);
    color: var(--jp-primary, #1E3A8A);
    transform: translateY(-1px);
}

.jp-btn-ghost {
    background-color: transparent;
    color: var(--jp-gray-600, #475569);
    border-color: var(--jp-border-color, #E2E8F0);
}

.jp-btn-ghost:hover {
    background-color: var(--jp-bg-surface, #F8FAFC);
    color: var(--jp-gray-900, #0F172A);
}

/* Quick links */
.jp-error-links {
    border-top: var(--jp-border-width, 1px) solid var(--jp-border-color, #E2E8F0);
    padding-top: var(--jp-space-6, 1.5rem);
}

.jp-error-links-title {
    font-size: var(--jp-text-xs, 0.75rem);
    font-weight: var(--jp-fw-semibold, 600);
    color: var(--jp-gray-500, #64748B);
    text-transform: uppercase;
    letter-spacing: var(--jp-ls-wider, 0.1em);
    margin-bottom: var(--jp-space-3, 0.75rem);
}

.jp-error-link-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: var(--jp-space-3, 0.75rem);
}

.jp-error-link-item {
    display: flex;
    align-items: center;
    gap: var(--jp-space-3, 0.75rem);
    padding: var(--jp-space-3, 0.75rem) var(--jp-space-4, 1rem);
    background-color: var(--jp-bg-surface, #F8FAFC);
    border: var(--jp-border-width, 1px) solid var(--jp-border-color, #E2E8F0);
    border-radius: var(--jp-radius-lg, 0.75rem);
    text-decoration: none;
    transition: border-color var(--jp-transition-fast, 150ms ease), background-color var(--jp-transition-fast, 150ms ease), transform var(--jp-transition-fast, 150ms ease);
    color: var(--jp-gray-700, #334155);
    font-size: var(--jp-text-sm, 0.875rem);
    font-weight: var(--jp-fw-medium, 500);
}

.jp-error-link-item:hover {
    border-color: var(--jp-primary, #1E3A8A);
    background-color: var(--jp-primary-subtle, #EFF3FF);
    color: var(--jp-primary, #1E3A8A);
    transform: translateY(-2px);
}

.jp-error-link-item i,
.jp-error-link-item svg {
    font-size: var(--jp-text-base, 1rem);
    color: var(--jp-primary, #1E3A8A);
    flex-shrink: 0;
    width: 20px;
    height: 20px;
    text-align: center;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

.jp-error-footer-inner {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 1rem;
}

.jp-btn:focus-visible,
.jp-nav-icon-btn:focus-visible,
.jp-btn-rakit:focus-visible,
.jp-error-link-item:focus-visible,
.jp-error-search button:focus-visible {
    outline: 2px solid var(--jp-primary, #1E3A8A);
    outline-offset: 2px;
}

/* Floating WA */
.jp-wa-float {
    position: fixed;
    bottom: 1.75rem;
    right: 1.75rem;
    width: 52px;
    height: 52px;
    border-radius: 9999px;
    background: #25d366;
    color: #FFFFFF;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 4px 14px rgba(37, 211, 102, 0.4);
    z-index: 99;
    font-size: 1.5rem;
    text-decoration: none;
    transition: transform var(--jp-transition-fast, 150ms ease), box-shadow var(--jp-transition-fast, 150ms ease);
}

.jp-wa-float:hover {
    transform: scale(1.08);
    box-shadow: 0 6px 20px rgba(37, 211, 102, 0.5);
    color: #FFFFFF;
}

/* Animations */
@keyframes jp-float {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-14px); }
}

@keyframes jp-spin-slow {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}

/* Responsive */
@media (max-width: 991px) {
    .jp-error-wrap {
        gap: var(--jp-space-8, 2rem);
    }
    .jp-error-illustration {
        width: 240px;
    }
    .jp-error-code {
        font-size: 8rem;
    }
    .jp-error-title {
        font-size: var(--jp-text-3xl, 2.25rem);
    }
}

@media (max-width: 767px) {
    .jp-error-main {
        padding: var(--jp-space-8, 2rem) 0;
    }
    .jp-error-wrap {
        flex-direction: column;
        text-align: center;
        gap: var(--jp-space-6, 1.5rem);
        padding: 0 var(--jp-space-4, 1rem);
    }
    .jp-error-illustration {
        width: 180px;
        margin: 0 auto;
    }
    .jp-error-code {
        font-size: 6.5rem;
    }
    .jp-error-title {
        font-size: var(--jp-text-2xl, 1.875rem);
    }
    .jp-error-desc {
        max-width: 100%;
        margin-left: auto;
        margin-right: auto;
        font-size: var(--jp-text-sm, 0.875rem);
    }
    .jp-error-search {
        max-width: 100%;
        margin-left: auto;
        margin-right: auto;
    }
    .jp-error-actions {
        justify-content: center;
    }
    .jp-error-link-grid {
        grid-template-columns: 1fr;
    }
    .jp-error-footer-inner {
        flex-direction: column;
        text-align: center;
        gap: var(--jp-space-3, 0.75rem);
    }
}

@media (max-width: 520px) {
    .jp-error-code {
        font-size: 5.5rem;
    }
    .jp-error-actions {
        flex-direction: column;
        width: 100%;
        max-width: 360px;
        margin-left: auto;
        margin-right: auto;
    }
    .jp-error-actions .jp-btn {
        width: 100%;
        justify-content: center;
    }
}
</style>
