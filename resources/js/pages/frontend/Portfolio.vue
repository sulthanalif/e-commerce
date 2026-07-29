<script setup lang="ts">
import { SLOTS } from '@/composables/usePcSlots';
import LandingLayout from '@/layouts/LandingLayout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

interface Component {
    slot: string;
    name: string;
    brand: string;
    price: number;
    image: string;
}
interface Build {
    id: string;
    name: string;
    code: string;
    type: string;
    badge: string | null;
    description: string | null;
    /** Satu slot bisa berisi beberapa komponen — kartu cukup pakai yang pertama. */
    components: Record<string, Component[]>;
    total_price: number;
}
interface FeatureBlock {
    title: string;
    description: string;
    layout: 'left' | 'right';
    image: string | null;
}
interface PortfolioData {
    name: string;
    tagline: string | null;
    hero_description: string | null;
    story: string | null;
    hero_image: string | null;
    config: Record<string, any>;
    feature_blocks: FeatureBlock[];
    gallery: string[];
    specs: { label: string; value: string }[];
}

const props = defineProps<{ portfolio: PortfolioData; builds: Build[] }>();

const page = usePage();

const fmt = (n: number) => 'Rp ' + Math.round(n).toLocaleString('id-ID');

const slotLabel = (key: string) =>
    SLOTS.find((s) => s.key === key)?.short ?? key.toUpperCase();

// Tiga komponen paling menjual dipakai sebagai ringkasan di kartu.
const HIGHLIGHT_SLOTS = ['cpu', 'gpu', 'ram'];
const highlights = (b: Build) =>
    HIGHLIGHT_SLOTS.map((k) => b.components[k]?.[0]).filter(Boolean);

// Gambar kartu: casing dulu (paling merepresentasikan build), lalu GPU, lalu apa saja.
const buildImage = (b: Build) =>
    b.components.case?.[0]?.image ??
    b.components.gpu?.[0]?.image ??
    Object.values(b.components).flat()[0]?.image ??
    '/images/default.jpg';

const ctaLink = computed(() => props.portfolio.config?.cta_link || null);
const ctaText = computed(
    () => props.portfolio.config?.cta_text || 'Order via WhatsApp',
);

const whatsappUrl = computed(() => {
    const message =
        `Halo Jaya PC Jakarta,\n\nSaya tertarik dengan build di halaman Portfolio.\n` +
        `Mohon info ketersediaan dan detail pemesanannya. Terima kasih.`;

    const rawPhone =
        (page.props as any).helpSupport?.whatsapp_number ||
        (page.props as any).siteHeader?.number ||
        '6281280097479';
    const clean = String(rawPhone).replace(/\D/g, '');
    const finalPhone = clean.startsWith('0') ? '62' + clean.slice(1) : clean;
    return `https://wa.me/${finalPhone}?text=${encodeURIComponent(message)}`;
});
</script>

<template>
    <Head :title="`${portfolio.name} — Jaya PC Jakarta`" />
    <LandingLayout>
        <main id="jp-main-content" class="jp-page-main">
            <!-- Breadcrumb -->
            <div class="jp-breadcrumb-wrap">
                <div class="jp-container">
                    <ol class="jp-breadcrumb-list">
                        <li class="jp-breadcrumb-item">
                            <Link href="/">Beranda</Link>
                        </li>
                        <li class="jp-breadcrumb-item active">Portfolio</li>
                    </ol>
                </div>
            </div>

            <!-- Header -->
            <div class="jp-shop-header">
                <div class="jp-container">
                    <div class="jp-shop-header-inner">
                        <div>
                            <h1 class="jp-shop-page-title">
                                {{ portfolio.name }}
                            </h1>
                            <p v-if="portfolio.tagline" class="jp-shop-page-desc">
                                {{ portfolio.tagline }}
                            </p>
                        </div>
                        <a
                            v-if="builds.length"
                            href="#builds"
                            class="jp-btn jp-btn-outline-primary jp-btn-sm"
                        >
                            <i class="fa-solid fa-desktop"></i>
                            {{ builds.length }} build siap rakit
                        </a>
                    </div>
                </div>
            </div>

            <!-- Hero -->
            <section
                v-if="portfolio.hero_image || portfolio.hero_description"
                class="jp-section jp-section-sm"
            >
                <div class="jp-container">
                    <div
                        class="jp-pf-hero"
                        :class="{ 'jp-pf-hero-solo': !portfolio.hero_image }"
                    >
                        <div v-if="portfolio.hero_image" class="jp-pf-hero-media">
                            <img
                                :src="portfolio.hero_image"
                                :alt="portfolio.name"
                                loading="eager"
                            />
                        </div>
                        <p
                            v-if="portfolio.hero_description"
                            class="jp-pf-hero-desc"
                        >
                            {{ portfolio.hero_description }}
                        </p>
                    </div>
                </div>
            </section>

            <!-- Story -->
            <section v-if="portfolio.story" class="jp-section jp-section-sm">
                <div class="jp-container">
                    <p class="jp-pf-story">{{ portfolio.story }}</p>
                </div>
            </section>

            <!-- Daftar PC Build -->
            <section
                v-if="builds.length"
                id="builds"
                class="jp-section jp-section-surface"
            >
                <div class="jp-container">
                    <div class="jp-section-header">
                        <div class="jp-section-header-left">
                            <h2 class="jp-shop-page-title">Pilih Build</h2>
                            <p class="jp-shop-page-desc">
                                Setiap build bisa kamu ubah komponennya sendiri
                                sebelum dipesan.
                            </p>
                        </div>
                    </div>

                    <div class="jp-pf-grid">
                        <article
                            v-for="b in builds"
                            :key="b.id"
                            class="jp-pkg-card jp-pf-card"
                        >
                            <div class="jp-pf-card-media">
                                <img
                                    :src="buildImage(b)"
                                    :alt="b.name"
                                    loading="lazy"
                                    @error="
                                        (e) =>
                                            ((e.target as HTMLImageElement).src =
                                                '/images/default.jpg')
                                    "
                                />
                                <span
                                    v-if="b.badge"
                                    class="jp-badge jp-badge-hot jp-pf-card-badge"
                                    >{{ b.badge }}</span
                                >
                            </div>

                            <div class="jp-pkg-card-header">
                                <div>
                                    <div class="jp-pkg-title">{{ b.name }}</div>
                                    <div class="jp-pf-card-type">
                                        {{ b.type }}<template v-if="b.code">
                                            · {{ b.code }}</template
                                        >
                                    </div>
                                </div>
                            </div>

                            <dl class="jp-pf-card-specs">
                                <div
                                    v-for="c in highlights(b)"
                                    :key="c.slot"
                                    class="jp-pf-spec-row"
                                >
                                    <dt class="jp-pf-spec-slot">
                                        {{ slotLabel(c.slot) }}
                                    </dt>
                                    <dd class="jp-pf-spec-name">{{ c.name }}</dd>
                                </div>
                            </dl>

                            <div class="jp-pf-card-price">
                                <span class="jp-pf-card-price-label">Mulai</span>
                                <span class="jp-pf-card-price-value">{{
                                    fmt(b.total_price)
                                }}</span>
                            </div>

                            <div class="jp-pf-card-foot">
                                <Link
                                    :href="`/portfolio/${b.id}`"
                                    class="jp-btn jp-btn-primary jp-btn-block"
                                >
                                    Kustomisasi Build
                                    <i class="fa-solid fa-arrow-right"></i>
                                </Link>
                            </div>
                        </article>
                    </div>
                </div>
            </section>

            <!-- Feature blocks -->
            <section
                v-if="portfolio.feature_blocks.length"
                class="jp-section jp-section-sm"
            >
                <div
                    class="jp-container jp-pf-features"
                    :class="{ 'jp-pf-features-text': !portfolio.feature_blocks.some((b) => b.image) }"
                >
                    <article
                        v-for="(block, i) in portfolio.feature_blocks"
                        :key="i"
                        class="jp-pf-feature"
                        :class="{
                            'jp-pf-feature-rev': block.layout === 'right',
                            'jp-pf-feature-solo': !block.image,
                        }"
                    >
                        <div v-if="block.image" class="jp-pf-feature-media">
                            <img :src="block.image" :alt="block.title" loading="lazy" />
                        </div>
                        <div class="jp-pf-feature-body">
                            <h3 class="jp-pf-feature-title">{{ block.title }}</h3>
                            <p class="jp-pf-feature-desc">{{ block.description }}</p>
                        </div>
                    </article>
                </div>
            </section>

            <!-- Galeri -->
            <section
                v-if="portfolio.gallery.length"
                class="jp-section jp-section-sm jp-section-surface"
            >
                <div class="jp-container">
                    <div class="jp-section-header">
                        <div class="jp-section-header-left">
                            <h2 class="jp-shop-page-title">Galeri</h2>
                        </div>
                    </div>
                    <div class="jp-pf-gallery">
                        <a
                            v-for="(img, i) in portfolio.gallery"
                            :key="i"
                            :href="img"
                            target="_blank"
                            rel="noopener"
                        >
                            <img
                                :src="img"
                                :alt="`${portfolio.name} ${i + 1}`"
                                loading="lazy"
                            />
                        </a>
                    </div>
                </div>
            </section>

            <!-- Spesifikasi -->
            <section v-if="portfolio.specs.length" class="jp-section jp-section-sm">
                <div class="jp-container">
                    <div class="jp-section-header">
                        <div class="jp-section-header-left">
                            <h2 class="jp-shop-page-title">Spesifikasi</h2>
                        </div>
                    </div>
                    <div class="jp-pf-specs">
                        <div
                            v-for="(spec, i) in portfolio.specs"
                            :key="i"
                            class="jp-pf-spec"
                        >
                            <span class="jp-pf-spec-label">{{ spec.label }}</span>
                            <span class="jp-pf-spec-value">{{ spec.value }}</span>
                        </div>
                    </div>
                </div>
            </section>

            <!-- CTA -->
            <section class="jp-section jp-section-sm">
                <div class="jp-container">
                    <div class="jp-pf-cta">
                        <h2 class="jp-pf-cta-title">Butuh saran build?</h2>
                        <p class="jp-pf-cta-desc">
                            Tim kami bantu dari pemilihan komponen sampai perakitan.
                        </p>
                        <Link
                            v-if="ctaLink"
                            :href="ctaLink"
                            class="jp-btn jp-btn-primary jp-btn-lg"
                        >
                            {{ ctaText }}
                        </Link>
                        <a
                            v-else
                            :href="whatsappUrl"
                            target="_blank"
                            rel="noopener"
                            class="jp-btn jp-btn-wa jp-btn-lg"
                        >
                            <i class="fa-brands fa-whatsapp"></i>
                            {{ ctaText }}
                        </a>
                    </div>
                </div>
            </section>
        </main>
    </LandingLayout>
</template>
