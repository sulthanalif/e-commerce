<script setup lang="ts">
import { discountBadge } from '@/lib/discount';
import AddToCartModal, {
    type ModalProduct,
} from '@/components/frontend/AddToCartModal.vue';
import { useWishlist } from '@/composables/useWishlist';
import { Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import type { ProductCard } from './types';

const props = defineProps<{
    products: ProductCard[];
    title?: string;
    perRow?: number | string;
    moreLabel?: string;
    moreUrl?: string;
}>();

const { isInWishlist, toggleItem } = useWishlist();
const modalProduct = ref<ModalProduct | null>(null);

const price = (p: ProductCard) => p.discounted_price ?? p.min_price;
const original = (p: ProductCard) =>
    p.discounted_price != null ? (p.best_original_price ?? p.min_price) : null;
const fmt = (n: number) => 'Rp ' + Math.round(n).toLocaleString('id-ID');

const badge = (p: ProductCard) =>
    discountBadge(original(p), price(p), p.discount_label);

// Kartu varian membuka halaman produk dengan varian itu sudah terpilih.
const href = (p: ProductCard) =>
    `/product/${p.id}` + (p.variant_sku_id ? `?sku=${p.variant_sku_id}` : '');

const outOfStock = (p: ProductCard) =>
    !p.skus?.length || p.skus.every((s) => (s.stock ?? 0) <= 0);

const buy = (p: ProductCard) => {
    if (!p.skus?.length) return;
    modalProduct.value = {
        id: p.id,
        name: p.name,
        brand: p.brand,
        image: p.image,
        skus: p.skus,
    };
};
const wish = (p: ProductCard) =>
    toggleItem({
        id: p.id,
        name: p.name,
        price: price(p),
        image: p.image,
        brand: p.brand,
    });
</script>

<template>
    <div>
        <div
            v-if="title || (moreLabel && moreUrl)"
            class="d-flex align-items-end justify-content-between mb-3 gap-3"
        >
            <h2 v-if="title" class="fw-bold fs-3 mb-0">{{ title }}</h2>
            <Link
                v-if="moreLabel && moreUrl"
                :href="moreUrl"
                class="fw-semibold text-nowrap"
                >{{ moreLabel }} →</Link
            >
        </div>

        <p v-if="!products.length" class="text-muted">
            Belum ada produk yang cocok.
        </p>

        <div
            v-else
            class="jp-pb-grid"
            :style="{ '--per-row': perRow ?? 4 }"
            role="list"
        >
            <article
                v-for="p in products"
                :key="p.variant_sku_id ?? p.id"
                class="jp-product-card"
                role="listitem"
            >
                <div class="jp-product-card-img">
                    <Link :href="href(p)">
                        <img
                            :src="p.image"
                            :alt="p.name"
                            loading="lazy"
                            width="300"
                            height="225"
                            @error="
                                ($event.target as HTMLImageElement).src =
                                    '/images/default.jpg'
                            "
                        />
                    </Link>
                    <div v-if="badge(p)" class="jp-product-card-badges">
                        <span class="jp-badge jp-badge-sale">{{
                            badge(p)
                        }}</span>
                    </div>
                    <button
                        type="button"
                        class="jp-product-card-wishlist"
                        :aria-label="
                            isInWishlist(p.id)
                                ? 'Hapus dari wishlist'
                                : 'Tambah ke wishlist'
                        "
                        @click="wish(p)"
                    >
                        <i
                            :class="
                                isInWishlist(p.id)
                                    ? 'fa-solid fa-heart'
                                    : 'fa-regular fa-heart'
                            "
                        ></i>
                    </button>
                </div>
                <div class="jp-product-card-body">
                    <span class="jp-product-card-brand">{{ p.brand }}</span>
                    <h3 class="jp-product-card-name">
                        <Link :href="href(p)">{{ p.name }}</Link>
                    </h3>
                    <p v-if="p.variant" class="jp-pb-variant">
                        Varian: <b>{{ p.variant }}</b>
                    </p>
                    <div class="jp-product-card-price">
                        <div
                            class="jp-price"
                            :class="{ 'jp-price-sale': original(p) != null }"
                        >
                            {{ fmt(price(p)) }}
                        </div>
                        <div
                            v-if="original(p) != null"
                            class="jp-price-original"
                        >
                            {{ fmt(original(p)!) }}
                        </div>
                    </div>
                </div>
                <div class="jp-product-card-footer">
                    <button
                        type="button"
                        class="jp-btn-cart"
                        :disabled="!p.sku_id || outOfStock(p)"
                        @click="buy(p)"
                    >
                        <i class="fa-solid fa-bag-shopping"></i>
                        {{ outOfStock(p) ? 'Stok Habis' : 'Beli' }}
                    </button>
                </div>
            </article>
        </div>

        <AddToCartModal :product="modalProduct" @close="modalProduct = null" />
    </div>
</template>

<style>
.jp-pb-variant {
    margin: -0.25rem 0 0.5rem;
    font-size: 0.8rem;
    color: var(--jp-gray-600, #475569);
}
.jp-pb-grid {
    display: grid;
    gap: 1rem;
    grid-template-columns: repeat(2, minmax(0, 1fr));
}
@media (min-width: 768px) {
    .jp-pb-grid {
        grid-template-columns: repeat(min(3, var(--per-row)), minmax(0, 1fr));
    }
}
@media (min-width: 992px) {
    .jp-pb-grid {
        grid-template-columns: repeat(var(--per-row), minmax(0, 1fr));
    }
}
</style>
