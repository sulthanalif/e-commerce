<script setup lang="ts">
import DOMPurify from 'dompurify';
import { computed } from 'vue';
import ProductGrid from './ProductGrid.vue';
import type { PageBlock } from './types';

const props = defineProps<{ block: PageBlock; nested?: boolean }>();

const p = computed(() => props.block.props ?? {});
const s = computed(() => props.block.style ?? {});

const PAD: Record<string, string> = {
    none: '0',
    sm: '1.5rem',
    md: '3rem',
    lg: '5rem',
};
const HIDE: Record<string, string> = {
    mobile: 'd-none d-md-block',
    desktop: 'd-md-none',
};
const HERO_H: Record<string, string> = {
    sm: '280px',
    md: '420px',
    lg: '600px',
};
const SPACE: Record<string, string> = {
    sm: '1rem',
    md: '2rem',
    lg: '4rem',
    xl: '6rem',
};
const BTN: Record<string, string> = {
    primary: 'jp-btn-primary',
    accent: 'jp-btn-accent',
    outline: 'jp-btn-outline-primary',
};

// Blok di dalam kolom tidak diberi padding/container default supaya tidak dobel.
const wrapStyle = computed(() => ({
    background: s.value.bg || undefined,
    paddingBlock: PAD[s.value.py ?? (props.nested ? 'none' : 'md')],
}));
const useContainer = computed(
    () =>
        !props.nested &&
        s.value.container !== false &&
        props.block.type !== 'hero',
);
const isExternal = (url?: string) => !!url && /^https?:\/\//i.test(url);
</script>

<template>
    <section :class="HIDE[s.hide ?? '']" :style="wrapStyle">
        <div :class="{ container: useContainer }">
            <!-- Hero: banner yang sudah berisi tulisan, tampil utuh tanpa teks di atasnya -->
            <div
                v-if="block.type === 'hero' && p.image && p.hide_text"
                :class="{ container: s.container !== false && !nested }"
            >
                <h1 v-if="p.title" class="visually-hidden">{{ p.title }}</h1>
                <component
                    :is="p.button_url ? 'a' : 'div'"
                    :href="p.button_url || undefined"
                    class="d-block"
                >
                    <img
                        :src="p.image"
                        :alt="p.title || ''"
                        class="d-block w-100 h-auto"
                        :style="{ borderRadius: nested ? '12px' : undefined }"
                    />
                </component>
            </div>

            <!-- Hero -->
            <div
                v-else-if="block.type === 'hero'"
                class="position-relative d-flex align-items-center overflow-hidden"
                :class="{ container: s.container !== false && !nested }"
                :style="{
                    minHeight: HERO_H[p.height ?? 'md'],
                    background: p.image
                        ? `center / cover no-repeat url(${JSON.stringify(p.image)})`
                        : 'var(--jp-primary)',
                    borderRadius: nested ? '12px' : undefined,
                }"
            >
                <div
                    v-if="p.image && p.overlay !== false"
                    class="position-absolute start-0 top-0 h-100 w-100"
                    style="background: rgba(15, 23, 42, 0.55)"
                />
                <div
                    class="position-relative w-100 px-4 py-5 text-white"
                    :class="p.align === 'center' ? 'text-center' : 'text-start'"
                >
                    <h1
                        v-if="p.title"
                        class="fw-bold mb-3"
                        style="
                            font-size: clamp(1.75rem, 4vw, 3rem);
                            color: inherit;
                        "
                    >
                        {{ p.title }}
                    </h1>
                    <p
                        v-if="p.subtitle"
                        class="fs-5 mb-4"
                        style="max-width: 640px; color: inherit"
                        :class="{ 'mx-auto': p.align === 'center' }"
                    >
                        {{ p.subtitle }}
                    </p>
                    <a
                        v-if="p.button_label && p.button_url"
                        :href="p.button_url"
                        class="jp-btn jp-btn-accent jp-btn-lg"
                    >
                        {{ p.button_label }}
                    </a>
                </div>
            </div>

            <!-- Teks (dari Tiptap) -->
            <!-- eslint-disable-next-line vue/no-v-html -->
            <div
                v-else-if="block.type === 'text'"
                class="jp-page-text"
                v-html="DOMPurify.sanitize(p.html ?? '')"
            />

            <!-- Gambar -->
            <component
                :is="p.url ? 'a' : 'div'"
                v-else-if="block.type === 'image' && p.src"
                :href="p.url || undefined"
                :target="isExternal(p.url) ? '_blank' : undefined"
                :rel="isExternal(p.url) ? 'noopener' : undefined"
                class="d-block"
            >
                <img
                    :src="p.src"
                    :alt="p.alt ?? ''"
                    class="img-fluid w-100"
                    :class="{ 'rounded-4': p.rounded }"
                    loading="lazy"
                />
            </component>

            <!-- Tombol -->
            <div
                v-else-if="block.type === 'button' && p.label"
                :class="{
                    'text-center': p.align === 'center',
                    'text-end': p.align === 'right',
                }"
            >
                <a
                    :href="p.url || '#'"
                    class="jp-btn"
                    :class="BTN[p.variant ?? 'primary']"
                    :target="p.new_tab ? '_blank' : undefined"
                    :rel="p.new_tab ? 'noopener' : undefined"
                >
                    {{ p.label }}
                </a>
            </div>

            <!-- Spacer -->
            <div
                v-else-if="block.type === 'spacer'"
                :style="{ height: SPACE[p.size ?? 'md'] }"
                aria-hidden="true"
            />

            <!-- HTML mentah: hanya superadmin yang bisa menyimpan (dicek di PageService). Script tidak dijalankan oleh v-html. -->
            <!-- eslint-disable-next-line vue/no-v-html -->
            <div v-else-if="block.type === 'html'" v-html="p.code ?? ''" />

            <!-- Produk: data diisi server (PageService::withProducts) -->
            <ProductGrid
                v-else-if="block.type === 'products'"
                :products="block.products ?? []"
                :title="p.title"
                :per-row="
                    nested ? Math.min(Number(p.per_row ?? 4), 2) : p.per_row
                "
                :more-label="p.more_label"
                :more-url="p.more_url"
            />

            <!-- Kolom (Bootstrap grid, menumpuk di layar kecil) -->
            <div
                v-else-if="block.type === 'columns'"
                class="row"
                :class="`g-${p.gap ?? 4}`"
            >
                <div
                    v-for="(col, i) in block.columns"
                    :key="i"
                    :class="`col-${p.stack ?? 'md'}-${col.span}`"
                    class="d-flex flex-column col-12 gap-3"
                >
                    <PageBlock
                        v-for="child in col.blocks"
                        :key="child.id"
                        :block="child"
                        nested
                    />
                </div>
            </div>
        </div>
    </section>
</template>
