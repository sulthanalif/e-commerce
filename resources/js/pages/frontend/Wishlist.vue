<script setup lang="ts">
import { useCart } from '@/composables/useCart';
import { useWishlist } from '@/composables/useWishlist';
import LandingLayout from '@/layouts/LandingLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { onMounted, ref, watch } from 'vue';

const { items, totalItems, removeItem, isInWishlist } = useWishlist();
const { addItem } = useCart();

const fmt = (p: number) => 'Rp ' + p.toLocaleString('id-ID');

const moveToCart = (item: {
    id: string;
    name: string;
    price: number;
    image: string;
    brand: string;
}) => {
    addItem({
        id: item.id,
        name: item.name,
        price: item.price,
        image: item.image,
        brand: item.brand,
    });
    removeItem(item.id);
};

// Wishlist is cached in localStorage without stock data, so fetch current stock on load.
const inStockIds = ref<Set<string> | null>(null);
const isOutOfStock = (id: string) =>
    inStockIds.value !== null && !inStockIds.value.has(id);

const fetchStockStatus = async () => {
    if (items.value.length === 0) return;
    const res = await fetch('/products/stock-status', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN':
                (
                    document.querySelector(
                        'meta[name="csrf-token"]',
                    ) as HTMLMetaElement
                )?.content ?? '',
        },
        body: JSON.stringify({ product_ids: items.value.map((i) => i.id) }),
    });
    if (!res.ok) return;
    const { in_stock } = await res.json();
    inStockIds.value = new Set(in_stock);
};

onMounted(fetchStockStatus);
watch(() => items.value.length, fetchStockStatus);
</script>

<template>
    <LandingLayout>
        <Head>
            <title>Wishlist — Jaya PC Jakarta</title>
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
                            Wishlist
                        </li>
                    </ol>
                </div>
            </div>

            <!-- Page Header -->
            <div class="jp-shop-header">
                <div class="jp-container">
                    <div
                        style="
                            display: flex;
                            align-items: center;
                            justify-content: space-between;
                            flex-wrap: wrap;
                            gap: 1rem;
                        "
                    >
                        <div>
                            <h1 class="jp-shop-page-title">
                                <i
                                    class="fa-solid fa-heart"
                                    aria-hidden="true"
                                    style="
                                        color: var(--jp-accent);
                                        margin-right: 0.5rem;
                                    "
                                ></i>
                                Wishlist Saya
                            </h1>
                            <p class="jp-shop-page-desc">
                                {{ totalItems }} produk tersimpan
                            </p>
                        </div>
                        <Link
                            href="/shop"
                            class="jp-btn jp-btn-outline-primary jp-btn-sm"
                        >
                            <i class="fa-solid fa-store"></i> Lanjut Belanja
                        </Link>
                    </div>
                </div>
            </div>

            <!-- Wishlist Content -->
            <section
                class="jp-section jp-section-sm"
                aria-label="Daftar wishlist"
            >
                <div class="jp-container">
                    <!-- Empty State -->
                    <div
                        v-if="items.length === 0"
                        style="
                            text-align: center;
                            padding: var(--jp-space-16) var(--jp-space-4);
                        "
                    >
                        <i
                            class="fa-regular fa-heart"
                            style="
                                font-size: 4rem;
                                color: var(--jp-gray-300);
                                display: block;
                                margin-bottom: var(--jp-space-5);
                            "
                        ></i>
                        <h2
                            style="
                                font-size: var(--jp-text-xl);
                                font-weight: var(--jp-fw-semibold);
                                color: var(--jp-gray-700);
                                margin-bottom: var(--jp-space-3);
                            "
                        >
                            Wishlistmu masih kosong
                        </h2>
                        <p
                            style="
                                color: var(--jp-gray-500);
                                margin-bottom: var(--jp-space-6);
                            "
                        >
                            Simpan produk favoritmu agar mudah ditemukan nanti.
                        </p>
                        <Link href="/shop" class="jp-btn jp-btn-primary">
                            <i class="fa-solid fa-store"></i> Jelajahi Produk
                        </Link>
                    </div>

                    <!-- Wishlist Grid -->
                    <div v-else>
                        <div
                            class="jp-product-grid"
                            role="list"
                            aria-label="Produk dalam wishlist"
                        >
                            <div
                                v-for="item in items"
                                :key="item.id"
                                class="jp-product-card-wrap"
                                role="listitem"
                            >
                                <article class="jp-product-card">
                                    <div class="jp-product-card-img">
                                        <Link :href="`/product/${item.id}`">
                                            <img
                                                :src="item.image"
                                                :alt="item.name"
                                                loading="lazy"
                                                width="300"
                                                height="225"
                                                style="
                                                    width: 100%;
                                                    height: 200px;
                                                    object-fit: contain;
                                                "
                                                @error="
                                                    (
                                                        $event.target as HTMLImageElement
                                                    ).src =
                                                        '/images/default.jpg'
                                                "
                                            />
                                        </Link>
                                        <button
                                            class="jp-product-card-wishlist active"
                                            :aria-label="`Hapus ${item.name} dari wishlist`"
                                            @click="removeItem(item.id)"
                                        >
                                            <i
                                                class="fa-solid fa-heart"
                                                style="color: var(--jp-accent)"
                                            ></i>
                                        </button>
                                    </div>
                                    <div class="jp-product-card-body">
                                        <span class="jp-product-card-brand">{{
                                            item.brand
                                        }}</span>
                                        <h3 class="jp-product-card-name">
                                            <Link
                                                :href="`/product/${item.id}`"
                                                >{{ item.name }}</Link
                                            >
                                        </h3>
                                        <div class="jp-product-card-price">
                                            <div class="jp-price">
                                                {{ fmt(item.price) }}
                                            </div>
                                        </div>
                                    </div>
                                    <div
                                        class="jp-product-card-footer"
                                        style="display: flex; gap: 0.5rem"
                                    >
                                        <button
                                            class="jp-btn-cart"
                                            style="flex: 1"
                                            :disabled="isOutOfStock(item.id)"
                                            :aria-label="`Tambah ${item.name} ke keranjang`"
                                            :title="
                                                isOutOfStock(item.id)
                                                    ? 'Stok habis'
                                                    : ''
                                            "
                                            @click="moveToCart(item)"
                                        >
                                            <i
                                                class="fa-solid fa-bag-shopping"
                                            ></i>
                                            {{
                                                isOutOfStock(item.id)
                                                    ? 'Stok Habis'
                                                    : 'Beli'
                                            }}
                                        </button>
                                        <button
                                            class="jp-btn jp-btn-ghost jp-btn-sm"
                                            :aria-label="`Hapus ${item.name}`"
                                            @click="removeItem(item.id)"
                                            title="Hapus dari wishlist"
                                        >
                                            <i
                                                class="fa-solid fa-trash"
                                                style="color: var(--jp-danger)"
                                            ></i>
                                        </button>
                                    </div>
                                </article>
                            </div>
                        </div>

                        <!-- Actions -->
                        <div
                            style="
                                display: flex;
                                justify-content: flex-end;
                                margin-top: var(--jp-space-5);
                            "
                        >
                            <Link href="/cart" class="jp-btn jp-btn-accent">
                                <i class="fa-solid fa-bag-shopping"></i>
                                Lihat Keranjang
                            </Link>
                        </div>
                    </div>
                </div>
            </section>
        </main>
    </LandingLayout>
</template>
