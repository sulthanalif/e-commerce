<script setup lang="ts">
import { ref, computed } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import LandingLayout from '@/layouts/LandingLayout.vue'
import { useCart } from '@/composables/useCart'
import { useWishlist } from '@/composables/useWishlist'

const { items, totalItems, totalPrice, updateQty, removeItem, clearCart, addItem } = useCart()
const { isInWishlist, toggleItem: toggleWishlist } = useWishlist()

// ─── Voucher ─────────────────────────────────────────────────
const couponCode = ref('')
const couponMsg = ref<'success' | 'error' | 'free-shipping' | null>(null)
const couponLabel = ref('')
const discount = ref(0)
const freeShipping = ref(false)

const COUPONS: Record<string, { type: string; value: number; label: string }> = {
    'JAYAPC10':   { type: 'percent', value: 10,    label: 'Diskon 10%' },
    'GAJIAN50':   { type: 'max',     value: 500000, label: 'Diskon 50% maks. Rp 500.000' },
    'ONGKIRFREE': { type: 'shipping', value: 0,    label: 'Gratis Ongkir' },
    'HEMAT50K':   { type: 'fixed',   value: 50000, label: 'Potongan Rp 50.000' },
}

const applyCoupon = () => {
    const code = couponCode.value.trim().toUpperCase()
    const coupon = COUPONS[code]
    if (!coupon) {
        couponMsg.value = 'error'
        couponLabel.value = ''
        discount.value = 0
        freeShipping.value = false
        return
    }
    couponMsg.value = 'success'
    couponLabel.value = coupon.label
    if (coupon.type === 'percent') {
        discount.value = Math.round(totalPrice.value * (coupon.value / 100))
        freeShipping.value = false
    } else if (coupon.type === 'max') {
        discount.value = Math.min(coupon.value, Math.round(totalPrice.value * 0.5))
        freeShipping.value = false
    } else if (coupon.type === 'fixed') {
        discount.value = coupon.value
        freeShipping.value = false
    } else if (coupon.type === 'shipping') {
        discount.value = 0
        freeShipping.value = true
    }
}

// ─── Shipping ────────────────────────────────────────────────
const shippingCost = computed(() => {
    if (freeShipping.value || totalPrice.value >= 500000) return 0
    return 25000
})

const grandTotal = computed(() => {
    return Math.max(0, totalPrice.value - discount.value + shippingCost.value)
})

// ─── Recommended Products ─────────────────────────────────────
const recomProducts = [
    { id: 'rtx4070-super', name: 'RTX 4070 Super 12GB GDDR6X', brand: 'NVIDIA GeForce', price: 7200000, originalPrice: 8500000, image: 'https://images.unsplash.com/photo-1622473590773-f588134b6ce7?w=400&q=80&auto=format&fit=crop', specs: ['12GB GDDR6X', '7168 Cores'], badge: 'Best Seller', badgeType: 'hot', rating: 5.0, reviews: 203 },
    { id: 'ryzen7-7800x3d', name: 'AMD Ryzen 7 7800X3D 8-Core AM5', brand: 'AMD', price: 4200000, image: 'https://images.unsplash.com/photo-1591488320449-011701bb6704?w=400&q=80&auto=format&fit=crop', specs: ['8 Core', '5.0GHz', '3D V-Cache'], badge: 'Terbaru', badgeType: 'new', rating: 5.0, reviews: 156 },
    { id: 'corsair-ddr5-32gb', name: 'Corsair Vengeance 32GB DDR5 6000MHz', brand: 'Corsair', price: 1450000, image: 'https://images.unsplash.com/photo-1562976540-1502c2145186?w=400&q=80&auto=format&fit=crop', specs: ['32GB DDR5', '6000MHz'], rating: 4.8, reviews: 88 },
    { id: 'samsung-980pro-1tb', name: 'Samsung 980 Pro NVMe SSD 1TB PCIe 4.0', brand: 'Samsung', price: 1800000, image: 'https://jayapc.com/wp-content/uploads/2025/02/ginee_20250217134749871_5468887168.jpeg', specs: ['1TB NVMe', 'PCIe 4.0', '7 GB/s'], badge: 'Best Seller', badgeType: 'hot', rating: 4.9, reviews: 201 },
]

// ─── Helpers ─────────────────────────────────────────────────
const fmt = (p: number) => 'Rp ' + p.toLocaleString('id-ID')

const badgeClass = (type?: string) => {
    const map: Record<string, string> = { flagship: 'jp-badge-flagship', sale: 'jp-badge-sale', new: 'jp-badge-new', hot: 'jp-badge-hot', value: 'jp-badge-value' }
    return type ? (map[type] ?? 'jp-badge-new') : ''
}

const stars = (rating: number) => {
    const full = Math.floor(rating)
    const half = rating % 1 >= 0.5 ? 1 : 0
    return { full, half, empty: 5 - full - half }
}
</script>

<template>
    <LandingLayout>
        <Head>
            <title>Keranjang Belanja — Jaya PC Jakarta</title>
        </Head>

        <main id="jp-main-content" class="jp-page-main">

            <!-- Breadcrumb -->
            <div class="jp-breadcrumb-wrap">
                <div class="jp-container">
                    <ol class="jp-breadcrumb-list">
                        <li class="jp-breadcrumb-item"><Link href="/">Home</Link></li>
                        <li class="jp-breadcrumb-item active" aria-current="page">Keranjang Belanja</li>
                    </ol>
                </div>
            </div>

            <!-- Page Header -->
            <div class="jp-shop-header">
                <div class="jp-container">
                    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem;">
                        <div>
                            <h1 class="jp-shop-page-title">
                                <i class="fa-solid fa-bag-shopping" aria-hidden="true" style="color:var(--jp-primary);margin-right:.5rem;"></i>
                                Keranjang Belanja
                            </h1>
                            <p class="jp-shop-page-desc">{{ totalItems }} item dalam keranjangmu</p>
                        </div>
                        <Link href="/shop" class="jp-btn jp-btn-outline-primary jp-btn-sm">
                            <i class="fa-solid fa-arrow-left"></i> Lanjut Belanja
                        </Link>
                    </div>
                </div>
            </div>

            <!-- Cart Content -->
            <section class="jp-section jp-section-sm" aria-label="Keranjang belanja">
                <div class="jp-container">
                    <div class="jp-cart-layout">

                        <!-- Cart Main -->
                        <div class="jp-cart-main">

                            <div class="jp-cart-card">
                                <div class="jp-cart-card-header">
                                    <h2 class="jp-cart-card-title">Produk dalam Keranjang</h2>
                                </div>

                                <!-- Empty State -->
                                <div v-if="items.length === 0" style="padding:var(--jp-space-12);text-align:center;">
                                    <i class="fa-solid fa-bag-shopping" style="font-size:3rem;color:var(--jp-gray-300);display:block;margin-bottom:var(--jp-space-4);"></i>
                                    <p style="color:var(--jp-gray-500);font-size:var(--jp-text-lg);margin-bottom:var(--jp-space-5);">Keranjangmu masih kosong.</p>
                                    <Link href="/shop" class="jp-btn jp-btn-primary">
                                        <i class="fa-solid fa-store"></i> Mulai Belanja
                                    </Link>
                                </div>

                                <!-- Cart Items -->
                                <div v-else aria-live="polite" aria-label="Daftar produk di keranjang">
                                    <div
                                        v-for="item in items"
                                        :key="item.id"
                                        class="jp-cart-item"
                                    >
                                        <div class="jp-cart-item-img">
                                            <Link :href="`/product/${item.id}`">
                                                <img :src="item.image" :alt="item.name" loading="lazy" width="80" height="80" style="width:80px;height:80px;object-fit:contain;" @error="($event.target as HTMLImageElement).src = '/images/default.jpg'">
                                            </Link>
                                        </div>
                                        <div class="jp-cart-item-info">
                                            <span class="jp-cart-item-brand">{{ item.brand }}</span>
                                            <Link :href="`/product/${item.id}`" class="jp-cart-item-name">{{ item.name }}</Link>
                                            <div class="jp-cart-item-price-mobile">{{ fmt(item.price) }}</div>
                                        </div>
                                        <div class="jp-cart-item-price">{{ fmt(item.price) }}</div>
                                        <div class="jp-cart-item-qty">
                                            <div class="jp-qty-input" role="group" aria-label="Pilih jumlah">
                                                <button class="jp-qty-btn" type="button" aria-label="Kurangi jumlah" @click="updateQty(item.id, item.qty - 1)">−</button>
                                                <input class="jp-qty-value" type="number" :value="item.qty" min="1" max="99" aria-label="Jumlah" @change="updateQty(item.id, Number(($event.target as HTMLInputElement).value))">
                                                <button class="jp-qty-btn" type="button" aria-label="Tambah jumlah" @click="updateQty(item.id, item.qty + 1)">+</button>
                                            </div>
                                        </div>
                                        <div class="jp-cart-item-subtotal">{{ fmt(item.price * item.qty) }}</div>
                                        <button class="jp-cart-item-remove" type="button" :aria-label="`Hapus ${item.name}`" @click="removeItem(item.id)">
                                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Clear Cart -->
                            <div v-if="items.length > 0" style="display:flex;justify-content:flex-end;margin-top:var(--jp-space-3);">
                                <button class="jp-btn jp-btn-ghost jp-btn-sm" type="button" aria-label="Kosongkan keranjang" @click="clearCart()">
                                    <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                    Kosongkan Keranjang
                                </button>
                            </div>

                            <!-- Coupon -->
                            <div class="jp-coupon-wrap" style="margin-top:var(--jp-space-5);">
                                <div class="jp-coupon-title">
                                    <i class="fa-solid fa-ticket" aria-hidden="true"></i>
                                    Punya Kode Voucher?
                                </div>
                                <div class="jp-coupon-input-wrap">
                                    <input
                                        type="text"
                                        v-model="couponCode"
                                        class="jp-coupon-input"
                                        placeholder="Masukkan kode voucher (contoh: JAYAPC10)"
                                        maxlength="20"
                                        autocomplete="off"
                                        aria-label="Kode voucher"
                                        @keydown.enter="applyCoupon"
                                    >
                                    <button class="jp-btn jp-btn-primary" type="button" @click="applyCoupon">Terapkan</button>
                                </div>
                                <div v-if="couponMsg === 'success'" style="color:var(--jp-success);font-size:var(--jp-text-sm);margin-top:var(--jp-space-2);" aria-live="polite">
                                    <i class="fa-solid fa-circle-check"></i> Voucher diterapkan: {{ couponLabel }}
                                </div>
                                <div v-if="couponMsg === 'error'" style="color:var(--jp-danger);font-size:var(--jp-text-sm);margin-top:var(--jp-space-2);" aria-live="polite">
                                    <i class="fa-solid fa-triangle-exclamation"></i> Kode voucher tidak valid atau sudah kadaluarsa.
                                </div>
                                <p style="margin-top:var(--jp-space-3);font-size:var(--jp-text-xs);color:var(--jp-gray-400);">
                                    Coba: <code>JAYAPC10</code> (diskon 10%) &bull;
                                    <code>GAJIAN50</code> (50% maks. 500rb) &bull;
                                    <code>ONGKIRFREE</code> (gratis ongkir) &bull;
                                    <code>HEMAT50K</code> (potongan 50rb)
                                </p>
                            </div>

                            <!-- Trust Badges -->
                            <div style="display:flex;flex-wrap:wrap;gap:var(--jp-space-4);margin-top:var(--jp-space-5);padding:var(--jp-space-5);background:var(--jp-bg-surface);border-radius:var(--jp-radius-xl);border:var(--jp-border-width) solid var(--jp-border-color);">
                                <div class="jp-trust-item" style="padding:0;flex:1;min-width:160px;">
                                    <div class="jp-trust-icon"><i class="fa-solid fa-shield-halved"></i></div>
                                    <div><div class="jp-trust-text-title">Garansi Resmi</div><p class="jp-trust-text-desc">Distributor terpercaya</p></div>
                                </div>
                                <div class="jp-trust-item" style="padding:0;flex:1;min-width:160px;">
                                    <div class="jp-trust-icon"><i class="fa-solid fa-truck-fast"></i></div>
                                    <div><div class="jp-trust-text-title">Pengiriman Cepat</div><p class="jp-trust-text-desc">Same-day Jakarta</p></div>
                                </div>
                                <div class="jp-trust-item" style="padding:0;flex:1;min-width:160px;">
                                    <div class="jp-trust-icon"><i class="fa-solid fa-rotate"></i></div>
                                    <div><div class="jp-trust-text-title">Retur 3 Hari</div><p class="jp-trust-text-desc">Jika produk cacat</p></div>
                                </div>
                                <div class="jp-trust-item" style="padding:0;flex:1;min-width:160px;">
                                    <div class="jp-trust-icon"><i class="fa-solid fa-credit-card"></i></div>
                                    <div><div class="jp-trust-text-title">Cicilan 0%</div><p class="jp-trust-text-desc">Via kartu kredit</p></div>
                                </div>
                            </div>

                        </div><!-- /cart main -->

                        <!-- Order Summary -->
                        <div class="jp-cart-sidebar">
                            <div class="jp-order-summary">
                                <div class="jp-order-summary-header">
                                    <h2 class="jp-order-summary-title">Ringkasan Pesanan</h2>
                                </div>
                                <div class="jp-order-summary-body">
                                    <div class="jp-summary-row">
                                        <span class="jp-summary-label">Subtotal ({{ totalItems }} item)</span>
                                        <span class="jp-summary-value">{{ fmt(totalPrice) }}</span>
                                    </div>
                                    <div class="jp-summary-row">
                                        <span class="jp-summary-label">
                                            <i class="fa-solid fa-ticket" aria-hidden="true" style="color:var(--jp-success);font-size:var(--jp-text-xs);"></i>
                                            Diskon Voucher
                                        </span>
                                        <span class="jp-summary-value discount">{{ discount > 0 ? '-' + fmt(discount) : '-' }}</span>
                                    </div>
                                    <div class="jp-summary-row">
                                        <span class="jp-summary-label">
                                            <i class="fa-solid fa-truck" aria-hidden="true" style="color:var(--jp-primary);font-size:var(--jp-text-xs);"></i>
                                            Ongkos Kirim
                                            <span style="font-size:10px;color:var(--jp-success);display:block;">Gratis untuk pembelian ≥ Rp 500.000</span>
                                        </span>
                                        <span class="jp-summary-value">{{ shippingCost === 0 ? 'Gratis' : fmt(shippingCost) }}</span>
                                    </div>
                                    <hr class="jp-summary-divider">
                                    <div class="jp-summary-total-row">
                                        <span class="jp-summary-total-label">Total</span>
                                        <span class="jp-summary-total-price">{{ fmt(grandTotal) }}</span>
                                    </div>
                                    <p style="font-size:var(--jp-text-xs);color:var(--jp-gray-400);margin-top:var(--jp-space-2);margin-bottom:0;">Sudah termasuk PPN 11%</p>
                                </div>

                                <div class="jp-order-summary-body" style="padding-top:0;">
                                    <div class="jp-summary-trust">
                                        <div class="jp-summary-trust-item"><i class="fa-solid fa-lock" aria-hidden="true"></i> Pembayaran 100% aman &amp; terenkripsi</div>
                                        <div class="jp-summary-trust-item"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> Garansi resmi distributor</div>
                                        <div class="jp-summary-trust-item"><i class="fa-solid fa-rotate" aria-hidden="true"></i> Retur 3 hari jika produk cacat</div>
                                    </div>
                                </div>

                                <div class="jp-order-summary-footer">
                                    <Link
                                        href="/checkout"
                                        class="jp-btn jp-btn-accent jp-btn-block jp-btn-lg"
                                        :class="{ disabled: items.length === 0 }"
                                        aria-label="Lanjut ke checkout"
                                        :aria-disabled="items.length === 0"
                                    >
                                        <i class="fa-solid fa-lock" aria-hidden="true"></i>
                                        Lanjut ke Checkout
                                    </Link>
                                    <a
                                        href="https://wa.me/6281280097479?text=Halo%20Jaya%20PC%2C%20saya%20mau%20order"
                                        class="jp-btn jp-btn-wa jp-btn-block"
                                        style="margin-top:var(--jp-space-3);"
                                        target="_blank" rel="noopener"
                                        aria-label="Order via WhatsApp"
                                    >
                                        <i class="fa-brands fa-whatsapp" aria-hidden="true"></i>
                                        Order via WhatsApp
                                    </a>
                                    <div style="margin-top:var(--jp-space-4);">
                                        <p style="font-size:var(--jp-text-xs);color:var(--jp-gray-400);text-align:center;margin-bottom:var(--jp-space-2);">Metode Pembayaran</p>
                                        <div class="jp-payment-badges" style="justify-content:center;">
                                            <span class="jp-payment-badge">BCA</span>
                                            <span class="jp-payment-badge">Mandiri</span>
                                            <span class="jp-payment-badge">BNI</span>
                                            <span class="jp-payment-badge">GoPay</span>
                                            <span class="jp-payment-badge">OVO</span>
                                            <span class="jp-payment-badge">DANA</span>
                                            <span class="jp-payment-badge">COD</span>
                                            <span class="jp-payment-badge">Cicilan 0%</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- PC Configurator CTA -->
                            <div style="margin-top:var(--jp-space-5);padding:var(--jp-space-5);background:var(--jp-primary-subtle);border-radius:var(--jp-radius-xl);border:var(--jp-border-width) solid var(--jp-primary);">
                                <p style="font-size:var(--jp-text-sm);font-weight:var(--jp-fw-semibold);color:var(--jp-primary);margin-bottom:var(--jp-space-3);">
                                    <i class="fa-solid fa-screwdriver-wrench" aria-hidden="true"></i>
                                    Perlu komponen lain?
                                </p>
                                <p style="font-size:var(--jp-text-xs);color:var(--jp-gray-600);margin-bottom:var(--jp-space-3);">Konsultasikan PC build-mu ke tim ahli kami. Gratis!</p>
                                <Link href="/pc-builder" class="jp-btn jp-btn-primary jp-btn-sm jp-btn-block">
                                    <i class="fa-solid fa-screwdriver-wrench" aria-hidden="true"></i>
                                    Cek PC Configurator
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Recommended Products -->
            <section class="jp-section-surface jp-section-sm" aria-labelledby="jpRecomTitle">
                <div class="jp-container">
                    <div class="jp-section-header">
                        <div class="jp-section-header-left">
                            <div class="jp-section-label">Rekomendasi</div>
                            <h2 class="jp-section-title" id="jpRecomTitle">Produk yang Mungkin <span class="accent">Kamu Suka</span></h2>
                        </div>
                        <div class="jp-section-header-right">
                            <Link href="/shop" class="jp-see-all">Lihat Semua <i class="fa-solid fa-arrow-right"></i></Link>
                        </div>
                    </div>
                    <div class="jp-product-grid" role="list" aria-label="Rekomendasi produk">
                        <div v-for="p in recomProducts" :key="p.id" class="jp-product-card-wrap" role="listitem">
                            <article class="jp-product-card">
                                <div class="jp-product-card-img">
                                    <Link :href="`/product/${p.id}`">
                                        <img :src="p.image" :alt="p.name" loading="lazy" width="300" height="225" @error="($event.target as HTMLImageElement).src = '/images/default.jpg'">
                                    </Link>
                                    <div v-if="p.badge" class="jp-product-card-badges">
                                        <span :class="['jp-badge', badgeClass(p.badgeType)]">{{ p.badge }}</span>
                                    </div>
                                    <button class="jp-product-card-wishlist" :aria-label="isInWishlist(p.id) ? 'Hapus dari wishlist' : 'Tambah ke wishlist'" @click="toggleWishlist({ id: p.id, name: p.name, price: p.price, image: p.image, brand: p.brand })">
                                        <i :class="isInWishlist(p.id) ? 'fa-solid fa-heart' : 'fa-regular fa-heart'"></i>
                                    </button>
                                </div>
                                <div class="jp-product-card-body">
                                    <span class="jp-product-card-brand">{{ p.brand }}</span>
                                    <h3 class="jp-product-card-name"><Link :href="`/product/${p.id}`">{{ p.name }}</Link></h3>
                                    <div class="jp-product-card-specs">
                                        <span v-for="s in p.specs" :key="s" class="jp-spec-chip">{{ s }}</span>
                                    </div>
                                    <div class="jp-product-card-price">
                                        <div :class="['jp-price', { 'jp-price-sale': p.originalPrice }]">{{ fmt(p.price) }}</div>
                                        <div v-if="p.originalPrice" class="jp-price-original">{{ fmt(p.originalPrice) }}</div>
                                        <div class="jp-rating mt-2">
                                            <div class="jp-rating-stars" aria-hidden="true">
                                                <i v-for="n in stars(p.rating).full" :key="`f${n}`" class="fa-solid fa-star"></i>
                                                <i v-if="stars(p.rating).half" class="fa-solid fa-star-half-stroke"></i>
                                                <i v-for="n in stars(p.rating).empty" :key="`e${n}`" class="fa-regular fa-star"></i>
                                            </div>
                                            <span class="jp-rating-count">({{ p.reviews }})</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="jp-product-card-footer">
                                    <button class="jp-btn-cart" @click="addItem({ id: p.id, name: p.name, price: p.price, image: p.image, brand: p.brand })">
                                        <i class="fa-solid fa-bag-shopping"></i> Beli
                                    </button>
                                </div>
                            </article>
                        </div>
                    </div>
                </div>
            </section>

        </main>
    </LandingLayout>
</template>