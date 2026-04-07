<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import LandingLayout from '@/layouts/LandingLayout.vue';

// --- IMPORT SELURUH PASUKAN KOMPONEN ---
import HeroSection from '@/components/landingpage/HeroSection.vue';
import FlashSale from '@/components/landingpage/FlashSale.vue';
import CategoryGrid from '@/components/landingpage/CategoryGrid.vue';
import FeaturedProducts from '@/components/landingpage/FeaturedProducts.vue';
import GamingPCSection from '@/components/landingpage/GamingPCSection.vue';
import WhyChooseUs from '@/components/landingpage/WhyChooseUs.vue';
import Testimonials from '@/components/landingpage/Testimonials.vue';

// --- PROPS DARI CONTROLLER ---
const props = defineProps<{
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
}>();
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

<style>
/* Reset Scrollbar untuk tampilan yang lebih 'sleek' di Chrome/Safari */
::-webkit-scrollbar {
    width: 6px;
}
::-webkit-scrollbar-track {
    background: #0b0c10;
}
::-webkit-scrollbar-thumb {
    background: #1f2833;
    border-radius: 10px;
}
::-webkit-scrollbar-thumb:hover {
    background: #2563eb;
}

/* Transisi Halaman Inertia */
.page-enter-active,
.page-leave-active {
    transition: all 0.4s ease-in-out;
}
.page-enter-from,
.page-leave-to {
    opacity: 0;
    transform: translateY(10px);
}
</style>
