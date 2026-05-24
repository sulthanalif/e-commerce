<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { Head, Link, usePage } from '@inertiajs/vue3'
import LandingLayout from '@/layouts/LandingLayout.vue'
import { useCart } from '@/composables/useCart'
import { useWishlist } from '@/composables/useWishlist'
import { useVoucher } from '@/composables/useVoucher'
import axios from 'axios'

const { items, totalItems, totalPrice, updateQty, removeItem, clearCart, addItem } = useCart()
const { isInWishlist, toggleItem: toggleWishlist } = useWishlist()

// ─── Voucher ─────────────────────────────────────────────────
const {
    productVoucher, shippingVoucher, productDiscount, isFreeShipping,
    voucherLoading, voucherMsg, applyVoucher, removeProductVoucher, removeShippingVoucher,
} = useVoucher()
const couponCode = ref('')

const cartItemsPayload = () => items.value.map(i => ({ product_id: i.id, price: i.price, qty: i.qty }))

const handleApplyCoupon = () => applyVoucher(couponCode.value, totalPrice.value, cartItemsPayload())

// ─── Available Vouchers ───────────────────────────────────────
interface AvailableVoucher {
    code: string
    name: string
    description: string | null
    type: string
    discount_type: string
    discount_value: number
    max_discount: number | null
    min_order: number | null
    end_date: string | null
}

const availableVouchers = ref<AvailableVoucher[]>([])

// Only show vouchers of types not yet applied
const applicableVouchers = computed(() =>
    availableVouchers.value.filter(v => {
        if (v.type === 'product_discount' && productVoucher.value) return false
        if (v.type === 'shipping_discount' && shippingVoucher.value) return false
        return true
    })
)

const selectVoucher = (code: string) => {
    couponCode.value = code
    applyVoucher(code, totalPrice.value, cartItemsPayload())
}

const voucherLabel = (v: AvailableVoucher): string => {
    if (v.type === 'shipping_discount') return 'Gratis Ongkir'
    if (v.discount_type === 'percentage') {
        const base = `Diskon ${v.discount_value}%`
        return v.max_discount ? `${base} (maks. ${fmt(v.max_discount)})` : base
    }
    return `Potongan ${fmt(v.discount_value)}`
}

onMounted(async () => {
    try {
        const res = await axios.get(route('checkout.vouchers'))
        availableVouchers.value = res.data
    } catch {
        // silently fail
    }
})

// ─── Tax ─────────────────────────────────────────────────────
const page = usePage()
const storeTax = computed(() => (page.props as any).storeTax as { enabled: boolean; percentage: number })

// ─── Totals ───────────────────────────────────────────────────
const grandTotal = computed(() => Math.max(0, totalPrice.value - productDiscount.value))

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
                                        <div class="jp-cart-item-subtotal">
                                            {{ fmt(item.price * item.qty) }}
                                            <div
                                                v-if="productVoucher?.eligible_product_ids?.length && productVoucher.eligible_product_ids.includes(item.id)"
                                                style="font-size:var(--jp-text-xs);color:var(--jp-success);font-weight:600;margin-top:2px;white-space:nowrap;"
                                            >
                                                <i class="fa-solid fa-ticket" style="font-size:10px;"></i>
                                                -{{ fmt(productVoucher.product_discounts?.[String(item.id)] ?? 0) }}
                                            </div>
                                        </div>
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

                            <!-- Voucher -->
                            <div class="jp-coupon-wrap" style="margin-top:var(--jp-space-5);">
                                <div class="jp-coupon-title">
                                    <i class="fa-solid fa-ticket" aria-hidden="true"></i>
                                    Voucher
                                </div>

                                <!-- Applied badges -->
                                <div v-if="productVoucher || shippingVoucher" style="display:flex;flex-direction:column;gap:var(--jp-space-2);margin-bottom:var(--jp-space-3);">
                                    <!-- Product discount badge -->
                                    <div v-if="productVoucher" style="display:flex;align-items:center;justify-content:space-between;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;padding:10px 14px;">
                                        <div>
                                            <span style="font-size:var(--jp-text-xs);background:#dcfce7;color:#15803d;padding:1px 8px;border-radius:999px;font-weight:700;margin-right:6px;">Diskon Produk</span>
                                            <span style="font-size:var(--jp-text-sm);font-weight:700;color:#15803d;">{{ productVoucher.code }}</span>
                                            <div style="font-size:var(--jp-text-xs);color:#16a34a;margin-top:2px;">{{ productVoucher.name }} · -{{ fmt(productVoucher.discount) }}</div>
                                        </div>
                                        <button type="button" @click="removeProductVoucher" style="color:#9ca3af;background:none;border:none;cursor:pointer;font-size:20px;line-height:1;padding:0;" aria-label="Hapus voucher diskon">×</button>
                                    </div>
                                    <!-- Shipping discount badge -->
                                    <div v-if="shippingVoucher" style="display:flex;align-items:center;justify-content:space-between;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;padding:10px 14px;">
                                        <div>
                                            <span style="font-size:var(--jp-text-xs);background:#dcfce7;color:#15803d;padding:1px 8px;border-radius:999px;font-weight:700;margin-right:6px;">Gratis Ongkir</span>
                                            <span style="font-size:var(--jp-text-sm);font-weight:700;color:#15803d;">{{ shippingVoucher.code }}</span>
                                            <div style="font-size:var(--jp-text-xs);color:#16a34a;margin-top:2px;">{{ shippingVoucher.name }} · Gratis ongkir diterapkan</div>
                                        </div>
                                        <button type="button" @click="removeShippingVoucher" style="color:#9ca3af;background:none;border:none;cursor:pointer;font-size:20px;line-height:1;padding:0;" aria-label="Hapus voucher ongkir">×</button>
                                    </div>
                                </div>

                                <!-- Input (shown when either slot is still empty) -->
                                <div v-if="!productVoucher || !shippingVoucher">
                                    <div class="jp-coupon-input-wrap">
                                        <input
                                            type="text"
                                            v-model="couponCode"
                                            class="jp-coupon-input"
                                            :placeholder="!productVoucher && !shippingVoucher ? 'Masukkan kode voucher' : !productVoucher ? 'Kode voucher diskon produk' : 'Kode voucher gratis ongkir'"
                                            maxlength="20"
                                            autocomplete="off"
                                            aria-label="Kode voucher"
                                            @keydown.enter="handleApplyCoupon"
                                            :disabled="voucherLoading"
                                        >
                                        <button class="jp-btn jp-btn-primary" type="button" @click="handleApplyCoupon" :disabled="voucherLoading">
                                            {{ voucherLoading ? '...' : 'Terapkan' }}
                                        </button>
                                    </div>
                                    <div v-if="voucherMsg" :style="`margin-top:6px;font-size:var(--jp-text-sm);color:${voucherMsg.type === 'success' ? '#16a34a' : '#dc2626'};`" aria-live="polite">
                                        <i :class="voucherMsg.type === 'success' ? 'fa-solid fa-circle-check' : 'fa-solid fa-triangle-exclamation'"></i>
                                        {{ voucherMsg.text }}
                                    </div>

                                    <!-- Voucher list (filtered to unapplied types) -->
                                    <div style="margin-top:var(--jp-space-4);">
                                        <p style="font-size:var(--jp-text-xs);font-weight:var(--jp-fw-semibold);color:var(--jp-gray-500);text-transform:uppercase;letter-spacing:.05em;margin-bottom:var(--jp-space-2);">Voucher Tersedia</p>
                                        <div v-if="applicableVouchers.length > 0" style="display:flex;flex-direction:column;gap:var(--jp-space-2);">
                                            <div
                                                v-for="v in applicableVouchers"
                                                :key="v.code"
                                                style="display:flex;align-items:center;justify-content:space-between;gap:var(--jp-space-3);padding:10px 14px;border:1.5px dashed var(--jp-border-color);border-radius:8px;background:var(--jp-bg-surface);"
                                            >
                                                <div style="min-width:0;">
                                                    <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                                                        <span style="font-size:var(--jp-text-xs);font-weight:700;color:var(--jp-primary);font-family:monospace;letter-spacing:.05em;">{{ v.code }}</span>
                                                        <span style="font-size:var(--jp-text-xs);background:var(--jp-primary-subtle);color:var(--jp-primary);padding:1px 7px;border-radius:999px;font-weight:600;">{{ voucherLabel(v) }}</span>
                                                    </div>
                                                    <div style="font-size:var(--jp-text-xs);color:var(--jp-gray-600);margin-top:2px;">{{ v.name }}</div>
                                                    <div style="font-size:var(--jp-text-xs);color:var(--jp-gray-400);margin-top:1px;display:flex;flex-wrap:wrap;gap:8px;">
                                                        <span v-if="v.min_order">Min. {{ fmt(v.min_order) }}</span>
                                                        <span v-if="v.end_date">Berlaku s/d {{ v.end_date }}</span>
                                                    </div>
                                                </div>
                                                <button type="button" class="jp-btn jp-btn-outline-primary jp-btn-sm" style="white-space:nowrap;flex-shrink:0;" :disabled="voucherLoading" @click="selectVoucher(v.code)">
                                                    Pakai
                                                </button>
                                            </div>
                                        </div>
                                        <div v-else style="padding:12px;text-align:center;background:var(--jp-gray-50);border-radius:8px;border:1px solid var(--jp-gray-100);">
                                            <i class="fa-solid fa-ticket" style="color:var(--jp-gray-300);font-size:1.25rem;display:block;margin-bottom:4px;"></i>
                                            <p style="font-size:var(--jp-text-xs);color:var(--jp-gray-400);margin:0;">Kamu belum memiliki voucher</p>
                                        </div>
                                    </div>
                                </div>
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
                                    <!-- Diskon produk -->
                                    <div v-if="productVoucher" class="jp-summary-row">
                                        <span class="jp-summary-label">
                                            <i class="fa-solid fa-ticket" aria-hidden="true" style="color:var(--jp-success);font-size:var(--jp-text-xs);"></i>
                                            Diskon Voucher
                                            <span style="font-size:10px;color:var(--jp-success);display:block;font-family:monospace;">{{ productVoucher.code }}</span>
                                        </span>
                                        <span class="jp-summary-value discount">-{{ fmt(productDiscount) }}</span>
                                    </div>

                                    <!-- Ongkos kirim -->
                                    <div class="jp-summary-row">
                                        <span class="jp-summary-label">
                                            <i class="fa-solid fa-truck" aria-hidden="true" style="color:var(--jp-primary);font-size:var(--jp-text-xs);"></i>
                                            Ongkos Kirim
                                            <span v-if="isFreeShipping" style="font-size:10px;color:var(--jp-success);display:block;">Voucher {{ shippingVoucher?.code }}</span>
                                            <span v-else style="font-size:10px;color:var(--jp-gray-400);display:block;">Dihitung saat checkout</span>
                                        </span>
                                        <span class="jp-summary-value" :style="isFreeShipping ? 'color:var(--jp-success);font-weight:600;' : ''">
                                            {{ isFreeShipping ? 'GRATIS' : '-' }}
                                        </span>
                                    </div>

                                    <hr class="jp-summary-divider">
                                    <div class="jp-summary-total-row">
                                        <span class="jp-summary-total-label">Total</span>
                                        <span class="jp-summary-total-price">{{ fmt(grandTotal) }}</span>
                                    </div>
                                    <p v-if="storeTax.enabled" style="font-size:var(--jp-text-xs);color:var(--jp-gray-400);margin-top:var(--jp-space-2);margin-bottom:0;">
                                        Sudah termasuk PPN {{ storeTax.percentage }}%
                                    </p>
                                    <p style="font-size:var(--jp-text-xs);color:var(--jp-gray-400);margin-top:4px;margin-bottom:0;">
                                        + ongkos kirim dihitung saat checkout
                                    </p>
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