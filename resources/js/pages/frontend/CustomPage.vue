<script setup lang="ts">
import PageBlock from '@/components/page-blocks/PageBlock.vue';
import type { CustomPage } from '@/components/page-blocks/types';
import LandingLayout from '@/layouts/LandingLayout.vue';
import { Head } from '@inertiajs/vue3';

defineProps<{ page: CustomPage }>();
</script>

<template>
    <component :is="page.layout === 'blank' ? 'main' : LandingLayout">
        <Head>
            <title>
                {{ page.meta_title || `${page.title} — Jaya PC Jakarta` }}
            </title>
            <meta
                v-if="page.meta_description"
                name="description"
                :content="page.meta_description"
            />
            <meta
                v-if="page.status !== 'published'"
                name="robots"
                content="noindex"
            />
        </Head>

        <!-- Hanya muncul di pratinjau admin -->
        <div
            v-if="page.status !== 'published' || page.type === 'redirect'"
            class="alert alert-warning rounded-0 small m-0 text-center"
        >
            Pratinjau{{ page.status !== 'published' ? ' draft' : '' }}.
            <template v-if="page.type === 'redirect'"
                >Pengunjung akan dialihkan ke <code>{{ page.redirect_to }}</code
                >.</template
            >
        </div>

        <PageBlock
            v-for="block in page.blocks ?? []"
            :key="block.id"
            :block="block"
        />
    </component>
</template>

<style>
.jp-page-text img {
    max-width: 100%;
    height: auto;
}
.jp-page-text iframe {
    max-width: 100%;
}
</style>
