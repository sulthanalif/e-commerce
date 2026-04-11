<script setup lang="ts">
import { defineAsyncComponent } from 'vue';
import { Head } from '@inertiajs/vue3';
import LandingLayout from '@/layouts/LandingLayout.vue';

/**
 * STRATEGI OPTIMALISASI:
 * 1. Komponen 'Above the Fold' (yang langsung terlihat) di-import secara statis.
 * 2. Komponen 'Below the Fold' (yang di bawah) di-import secara Async (Lazy Load).
 * Ini akan memecah file 633kB kamu menjadi potongan-potongan kecil (chunks).
 */

// Import Statis (Langsung dimuat)
import HeroSection from '@/components/landingpage/HeroSection.vue';
import FlashSale from '@/components/landingpage/FlashSale.vue';

// Import Async (Dimuat hanya saat dibutuhkan)
const CategoryGrid = defineAsyncComponent(() => import('@/components/landingpage/CategoryGrid.vue'));
const FeaturedProducts = defineAsyncComponent(() => import('@/components/landingpage/FeaturedProducts.vue'));
const GamingPCSection = defineAsyncComponent(() => import('@/components/landingpage/GamingPCSection.vue'));
const WhyChooseUs = defineAsyncComponent(() => import('@/components/landingpage/WhyChooseUs.vue'));
const Testimonials = defineAsyncComponent(() => import('@/components/landingpage/Testimonials.vue'));

// Definisi Interface untuk Type Safety yang lebih baik
interface Props {
    header: any;
    categories: any[];
    searchingCategory: any;
    featured: any;
    featured_products: any[];
    tab_categories: any[];
    gamingPC: any;
    whyChoose: any;
    testimonial: any;
    footer: any;
    brands: any[];
}

const props = defineProps<Props>();
</script>

<template>
    <Head title="Jaya PC — Pahlawan Komponen & Rakit PC Spesialis" />

    <LandingLayout :header="header" :footer="footer" :brands="brands">
        <HeroSection :slides="header.jumbotron" />

        <FlashSale />

        <CategoryGrid
            :title="searchingCategory.title"
            :subtitle="searchingCategory.subtitle"
            :categories="categories"
            :button-text="searchingCategory.button_text"
            :button-link="searchingCategory.button_link"
        />

        <FeaturedProducts
            :title="featured.title"
            :subtitle="featured.subtitle"
            :products="featured_products"
            :categories="tab_categories"
        />

        <GamingPCSection :data="gamingPC" />

        <WhyChooseUs :data="whyChoose" />

        <Testimonials :data="testimonial" />
    </LandingLayout>
</template>
