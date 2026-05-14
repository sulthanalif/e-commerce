<script setup lang="ts">
import { ref, computed } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import LandingLayout from '@/layouts/LandingLayout.vue'
import { useCart } from '@/composables/useCart'

const { items, totalPrice, clearCart } = useCart()

const currentPanel = ref(1)
const submitting = ref(false)
const orderSuccess = ref(false)

const form = ref({
    firstName: '', lastName: '', email: '', phone: '',
    address: '', addressNote: '', province: 'DKI Jakarta', city: '', district: '', postalCode: '',
    shippingMethod: 'same_day',
    paymentMethod: 'bank_bca',
    orderNote: '',
    agreeTerms: false,
})

const couponCode = ref('')
const couponMsg = ref<{ type: 'success' | 'error'; text: string } | null>(null)
const appliedCoupon = ref<{ code: string; discount: number; label: string } | null>(null)

const COUPONS: Record<string, { label: string; calc: (total: number) => number }> = {
    JAYAPC10:   { label: 'Diskon 10%',          calc: (t) => Math.round(t * 0.1) },
    GAJIAN50:   { label: 'Diskon 50% (maks 500rb)', calc: (t) => Math.min(Math.round(t * 0.5), 500000) },
    ONGKIRFREE: { label: 'Gratis Ongkir',        calc: () => 0 },
    HEMAT50K:   { label: 'Hemat Rp 50.000',      calc: () => 50000 },
}

const shippingCost = computed(() => {
    if (appliedCoupon.value?.code === 'ONGKIRFREE') return 0
    if (form.value.shippingMethod === 'pickup') return 0
    if (form.value.shippingMethod === 'same_day' && totalPrice.value >= 500000) return 0
    return form.value.shippingMethod === 'same_day' ? 0 : 25000
})

const discount = computed(() => appliedCoupon.value?.discount ?? 0)
const grandTotal = computed(() => Math.max(0, totalPrice.value - discount.value + shippingCost.value))

const fmt = (n: number) => 'Rp ' + Math.round(n).toLocaleString('id-ID')

const applyCoupon = () => {
    const code = couponCode.value.trim().toUpperCase()
    if (!code) { couponMsg.value = { type: 'error', text: 'Masukkan kode voucher.' }; return }
    const coupon = COUPONS[code]
    if (!coupon) { couponMsg.value = { type: 'error', text: 'Kode voucher tidak valid atau sudah kedaluwarsa.' }; appliedCoupon.value = null; return }
    const discountAmt = coupon.calc(totalPrice.value)
    appliedCoupon.value = { code, discount: discountAmt, label: coupon.label }
    couponMsg.value = { type: 'success', text: `Voucher "${code}" berhasil! ${coupon.label}.` }
}

const validatePanel1 = () => form.value.firstName && form.value.lastName && form.value.email && form.value.phone
const validatePanel2 = () => form.value.address && form.value.province && form.value.city && form.value.postalCode

const goNext = () => {
    if (currentPanel.value === 1 && !validatePanel1()) return
    if (currentPanel.value === 2 && !validatePanel2()) return
    currentPanel.value++
}
const goPrev = () => { currentPanel.value-- }

const submitOrder = () => {
    if (!form.value.agreeTerms) return
    submitting.value = true
    setTimeout(() => {
        submitting.value = false
        orderSuccess.value = true
        clearCart()
    }, 1500)
}

const paymentOptions = [
    { value: 'bank_bca',    iconStyle: 'background:#004b87;color:#fff;font-size:10px;font-weight:800;', iconText: 'BCA',  name: 'Transfer BCA',          desc: '1234567890 a.n. PT Jaya PC Indonesia' },
    { value: 'bank_mandiri',iconStyle: 'background:#003d7a;color:#f9a12e;font-size:9px;font-weight:800;',iconText: 'MDR',  name: 'Transfer Mandiri',      desc: '0987654321 a.n. PT Jaya PC Indonesia' },
    { value: 'gopay',       iconStyle: 'background:#00aed6;color:#fff;font-size:9px;font-weight:800;', iconText: 'GO',   name: 'GoPay',                 desc: 'Scan QR atau link ke aplikasi GoPay' },
    { value: 'ovo',         iconStyle: 'background:#4c3494;color:#fff;font-size:9px;font-weight:800;',  iconText: 'OVO',  name: 'OVO',                   desc: 'Link ke aplikasi OVO setelah konfirmasi' },
]
</script>

<template>
    <LandingLayout>
        <Head>
            <title>Checkout Aman — Jaya PC Jakarta</title>
        </Head>

        <main id="jp-main-content" class="jp-page-main">

            <!-- Breadcrumb -->
            <div class="jp-breadcrumb-wrap">
                <div class="jp-container">
                    <ol class="jp-breadcrumb-list">
                        <li class="jp-breadcrumb-item"><Link href="/">Home</Link></li>
                        <li class="jp-breadcrumb-item"><Link href="/cart">Keranjang</Link></li>
                        <li class="jp-breadcrumb-item active" aria-current="page">Checkout</li>
                    </ol>
                </div>
            </div>

            <!-- Page Header -->
            <div class="jp-shop-header">
                <div class="jp-container">
                    <h1 class="jp-shop-page-title">
                        <i class="fa-solid fa-lock" aria-hidden="true" style="color:var(--jp-primary);margin-right:.5rem;"></i>
                        Checkout Aman
                    </h1>
                    <p class="jp-shop-page-desc">Lengkapi informasi di bawah untuk menyelesaikan pesananmu</p>
                </div>
            </div>

            <!-- Checkout Content -->
            <section class="jp-section jp-section-sm" aria-label="Form checkout">
                <div class="jp-container">

                    <!-- Order Success -->
                    <div v-if="orderSuccess" style="max-width:560px;margin:0 auto;text-align:center;padding:var(--jp-space-16) 0;">
                        <div style="width:80px;height:80px;border-radius:50%;background:var(--jp-success-subtle);display:flex;align-items:center;justify-content:center;margin:0 auto var(--jp-space-6);">
                            <i class="fa-solid fa-check" style="font-size:2rem;color:var(--jp-success);"></i>
                        </div>
                        <h2 style="font-size:var(--jp-text-3xl);font-weight:var(--jp-fw-extrabold);color:var(--jp-gray-900);margin-bottom:var(--jp-space-3);">Pesanan Berhasil!</h2>
                        <p style="color:var(--jp-gray-500);margin-bottom:var(--jp-space-6);">Terima kasih telah berbelanja di Jaya PC. Tim kami akan menghubungimu dalam 1×24 jam kerja untuk konfirmasi pembayaran.</p>
                        <div style="display:flex;gap:var(--jp-space-3);justify-content:center;flex-wrap:wrap;">
                            <Link href="/" class="jp-btn jp-btn-primary jp-btn-lg">Kembali ke Beranda</Link>
                            <a href="https://wa.me/6281280097479" class="jp-btn jp-btn-wa jp-btn-lg" target="_blank" rel="noopener">
                                <i class="fa-brands fa-whatsapp"></i> Konfirmasi via WA
                            </a>
                        </div>
                    </div>

                    <div v-else class="jp-checkout-layout">

                        <!-- Form -->
                        <div>
                            <form novalidate aria-label="Form pemesanan" @submit.prevent="submitOrder">

                                <!-- Panel 1: Data Diri -->
                                <div v-if="currentPanel === 1" class="jp-checkout-form-card">
                                    <div class="jp-checkout-form-header">
                                        <div class="jp-checkout-form-step-num" aria-hidden="true">1</div>
                                        <h2 class="jp-checkout-form-title">Data Diri</h2>
                                    </div>
                                    <div class="jp-checkout-form-body">
                                        <div class="jp-form-grid-2">
                                            <div class="jp-form-group">
                                                <label class="jp-form-label" for="firstName">Nama Depan <span class="required">*</span></label>
                                                <input type="text" id="firstName" class="jp-form-control" placeholder="Budi" v-model="form.firstName" required autocomplete="given-name">
                                            </div>
                                            <div class="jp-form-group">
                                                <label class="jp-form-label" for="lastName">Nama Belakang <span class="required">*</span></label>
                                                <input type="text" id="lastName" class="jp-form-control" placeholder="Santoso" v-model="form.lastName" required autocomplete="family-name">
                                            </div>
                                            <div class="jp-form-group">
                                                <label class="jp-form-label" for="email">Email <span class="required">*</span></label>
                                                <input type="email" id="email" class="jp-form-control" placeholder="budi@email.com" v-model="form.email" required autocomplete="email">
                                            </div>
                                            <div class="jp-form-group">
                                                <label class="jp-form-label" for="phone">No. WhatsApp <span class="required">*</span></label>
                                                <input type="tel" id="phone" class="jp-form-control" placeholder="08123456789" v-model="form.phone" required autocomplete="tel">
                                                <small style="font-size:var(--jp-text-xs);color:var(--jp-gray-400);margin-top:4px;display:block;">Digunakan untuk konfirmasi &amp; tracking pesanan</small>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="jp-checkout-form-body" style="padding-top:0;">
                                        <button type="button" class="jp-btn jp-btn-primary jp-checkout-next" :disabled="!validatePanel1()" @click="goNext" aria-label="Lanjut ke alamat pengiriman">
                                            Lanjut ke Alamat <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                </div>

                                <!-- Panel 2: Alamat Pengiriman -->
                                <div v-if="currentPanel === 2" class="jp-checkout-form-card">
                                    <div class="jp-checkout-form-header">
                                        <div class="jp-checkout-form-step-num" aria-hidden="true">2</div>
                                        <h2 class="jp-checkout-form-title">Alamat Pengiriman</h2>
                                    </div>
                                    <div class="jp-checkout-form-body">
                                        <div class="jp-form-grid-2">
                                            <div class="jp-form-group jp-form-grid-full">
                                                <label class="jp-form-label" for="address">Alamat Lengkap <span class="required">*</span></label>
                                                <input type="text" id="address" class="jp-form-control" placeholder="Jl. Merdeka No. 123, RT 01/RW 02" v-model="form.address" required autocomplete="street-address">
                                            </div>
                                            <div class="jp-form-group jp-form-grid-full">
                                                <label class="jp-form-label" for="addressNote">Catatan Tambahan</label>
                                                <input type="text" id="addressNote" class="jp-form-control" placeholder="Patokan, nomor apartemen, dll (opsional)" v-model="form.addressNote">
                                            </div>
                                            <div class="jp-form-group">
                                                <label class="jp-form-label" for="province">Provinsi <span class="required">*</span></label>
                                                <select id="province" class="jp-form-control jp-form-select" v-model="form.province" required>
                                                    <option value="">Pilih Provinsi</option>
                                                    <option>DKI Jakarta</option>
                                                    <option>Jawa Barat</option>
                                                    <option>Jawa Tengah</option>
                                                    <option>Jawa Timur</option>
                                                    <option>Banten</option>
                                                    <option>Bali</option>
                                                    <option>Sumatera Utara</option>
                                                    <option>Sumatera Selatan</option>
                                                    <option>Kalimantan Timur</option>
                                                    <option>Sulawesi Selatan</option>
                                                </select>
                                            </div>
                                            <div class="jp-form-group">
                                                <label class="jp-form-label" for="city">Kota / Kabupaten <span class="required">*</span></label>
                                                <input type="text" id="city" class="jp-form-control" placeholder="Jakarta Selatan" v-model="form.city" required autocomplete="address-level2">
                                            </div>
                                            <div class="jp-form-group">
                                                <label class="jp-form-label" for="district">Kecamatan</label>
                                                <input type="text" id="district" class="jp-form-control" placeholder="Kebayoran Baru" v-model="form.district">
                                            </div>
                                            <div class="jp-form-group">
                                                <label class="jp-form-label" for="postalCode">Kode Pos <span class="required">*</span></label>
                                                <input type="text" id="postalCode" class="jp-form-control" placeholder="12160" maxlength="5" v-model="form.postalCode" required autocomplete="postal-code">
                                            </div>
                                        </div>

                                        <div style="margin-top:var(--jp-space-4);">
                                            <label class="jp-form-label">Metode Pengiriman</label>
                                            <div style="display:flex;flex-direction:column;gap:var(--jp-space-3);">
                                                <label :class="['jp-payment-option', { selected: form.shippingMethod === 'same_day' }]" style="cursor:pointer;">
                                                    <input type="radio" name="shipping_method" value="same_day" v-model="form.shippingMethod">
                                                    <div class="jp-payment-option-icon" style="background:var(--jp-primary-subtle);">
                                                        <i class="fa-solid fa-bolt" style="color:var(--jp-primary);"></i>
                                                    </div>
                                                    <div class="jp-payment-option-info">
                                                        <div class="jp-payment-option-name">Same-Day Delivery</div>
                                                        <div class="jp-payment-option-desc">Tiba hari ini (order sebelum 14.00 WIB — area Jakarta)</div>
                                                    </div>
                                                    <span style="font-size:var(--jp-text-sm);font-weight:var(--jp-fw-semibold);color:var(--jp-success);white-space:nowrap;">GRATIS*</span>
                                                </label>
                                                <label :class="['jp-payment-option', { selected: form.shippingMethod === 'reguler' }]" style="cursor:pointer;">
                                                    <input type="radio" name="shipping_method" value="reguler" v-model="form.shippingMethod">
                                                    <div class="jp-payment-option-icon" style="background:var(--jp-primary-subtle);">
                                                        <i class="fa-solid fa-truck" style="color:var(--jp-primary);"></i>
                                                    </div>
                                                    <div class="jp-payment-option-info">
                                                        <div class="jp-payment-option-name">JNE REG / TIKI REG</div>
                                                        <div class="jp-payment-option-desc">Estimasi 2–3 hari kerja ke seluruh Indonesia</div>
                                                    </div>
                                                    <span style="font-size:var(--jp-text-sm);font-weight:var(--jp-fw-semibold);color:var(--jp-gray-700);white-space:nowrap;">Rp 25.000</span>
                                                </label>
                                                <label :class="['jp-payment-option', { selected: form.shippingMethod === 'pickup' }]" style="cursor:pointer;">
                                                    <input type="radio" name="shipping_method" value="pickup" v-model="form.shippingMethod">
                                                    <div class="jp-payment-option-icon" style="background:var(--jp-primary-subtle);">
                                                        <i class="fa-solid fa-store" style="color:var(--jp-primary);"></i>
                                                    </div>
                                                    <div class="jp-payment-option-info">
                                                        <div class="jp-payment-option-name">Ambil di Toko</div>
                                                        <div class="jp-payment-option-desc">Jakarta — Senin–Sabtu 09.00–18.00 WIB</div>
                                                    </div>
                                                    <span style="font-size:var(--jp-text-sm);font-weight:var(--jp-fw-semibold);color:var(--jp-success);white-space:nowrap;">GRATIS</span>
                                                </label>
                                            </div>
                                            <p style="font-size:var(--jp-text-xs);color:var(--jp-gray-400);margin-top:var(--jp-space-2);">*Same-Day gratis untuk pembelian ≥ Rp 500.000 di area Jakarta</p>
                                        </div>
                                    </div>
                                    <div class="jp-checkout-form-body" style="padding-top:0;display:flex;gap:var(--jp-space-3);">
                                        <button type="button" class="jp-btn jp-btn-ghost" @click="goPrev" aria-label="Kembali ke data diri">
                                            <i class="fa-solid fa-arrow-left"></i> Kembali
                                        </button>
                                        <button type="button" class="jp-btn jp-btn-primary" :disabled="!validatePanel2()" @click="goNext" aria-label="Lanjut ke pembayaran">
                                            Lanjut ke Pembayaran <i class="fa-solid fa-arrow-right"></i>
                                        </button>
                                    </div>
                                </div>

                                <!-- Panel 3: Pembayaran -->
                                <div v-if="currentPanel === 3" class="jp-checkout-form-card">
                                    <div class="jp-checkout-form-header">
                                        <div class="jp-checkout-form-step-num" aria-hidden="true">3</div>
                                        <h2 class="jp-checkout-form-title">Metode Pembayaran</h2>
                                    </div>
                                    <div class="jp-checkout-form-body">
                                        <div class="jp-payment-options" role="radiogroup" aria-label="Pilih metode pembayaran">
                                            <label v-for="opt in paymentOptions" :key="opt.value" :class="['jp-payment-option', { selected: form.paymentMethod === opt.value }]" style="cursor:pointer;">
                                                <input type="radio" name="payment_method" :value="opt.value" v-model="form.paymentMethod">
                                                <div class="jp-payment-option-icon" :style="opt.iconStyle">{{ opt.iconText }}</div>
                                                <div class="jp-payment-option-info">
                                                    <div class="jp-payment-option-name">{{ opt.name }}</div>
                                                    <div class="jp-payment-option-desc">{{ opt.desc }}</div>
                                                </div>
                                            </label>
                                            <label :class="['jp-payment-option', { selected: form.paymentMethod === 'cod' }]" style="cursor:pointer;">
                                                <input type="radio" name="payment_method" value="cod" v-model="form.paymentMethod">
                                                <div class="jp-payment-option-icon" style="background:var(--jp-success-subtle);">
                                                    <i class="fa-solid fa-money-bill-wave" style="color:var(--jp-success);font-size:14px;"></i>
                                                </div>
                                                <div class="jp-payment-option-info">
                                                    <div class="jp-payment-option-name">Bayar di Tempat (COD)</div>
                                                    <div class="jp-payment-option-desc">Bayar tunai saat produk tiba — area Jakarta saja</div>
                                                </div>
                                            </label>
                                            <label :class="['jp-payment-option', { selected: form.paymentMethod === 'cicilan' }]" style="cursor:pointer;">
                                                <input type="radio" name="payment_method" value="cicilan" v-model="form.paymentMethod">
                                                <div class="jp-payment-option-icon" style="background:var(--jp-primary-subtle);">
                                                    <i class="fa-solid fa-credit-card" style="color:var(--jp-primary);font-size:14px;"></i>
                                                </div>
                                                <div class="jp-payment-option-info">
                                                    <div class="jp-payment-option-name">Cicilan 0%</div>
                                                    <div class="jp-payment-option-desc">BCA, Mandiri, BNI, BRI — hingga 24 bulan tanpa bunga</div>
                                                </div>
                                            </label>
                                        </div>

                                        <div class="jp-form-group" style="margin-top:var(--jp-space-5);">
                                            <label class="jp-form-label" for="orderNote">Catatan Pesanan (Opsional)</label>
                                            <textarea id="orderNote" class="jp-form-control" rows="3" v-model="form.orderNote" placeholder="Instruksi khusus, waktu pengiriman yang diinginkan, dll..."></textarea>
                                        </div>

                                        <div style="display:flex;align-items:flex-start;gap:var(--jp-space-3);margin-top:var(--jp-space-4);padding:var(--jp-space-4);background:var(--jp-bg-surface);border-radius:var(--jp-radius-lg);">
                                            <input type="checkbox" id="agreeTerms" v-model="form.agreeTerms" required style="width:18px;height:18px;margin-top:2px;flex-shrink:0;cursor:pointer;">
                                            <label for="agreeTerms" style="font-size:var(--jp-text-sm);color:var(--jp-gray-600);cursor:pointer;line-height:var(--jp-lh-relaxed);">
                                                Saya menyetujui <a href="#" style="color:var(--jp-primary);">Syarat &amp; Ketentuan</a> dan <a href="#" style="color:var(--jp-primary);">Kebijakan Privasi</a> Jaya PC. Saya memahami bahwa pesanan yang sudah dibayar tidak dapat dibatalkan.
                                            </label>
                                        </div>
                                    </div>
                                    <div class="jp-checkout-form-body" style="padding-top:0;display:flex;gap:var(--jp-space-3);flex-wrap:wrap;">
                                        <button type="button" class="jp-btn jp-btn-ghost" @click="goPrev" aria-label="Kembali ke alamat pengiriman">
                                            <i class="fa-solid fa-arrow-left"></i> Kembali
                                        </button>
                                        <button type="submit" class="jp-btn jp-btn-accent jp-btn-lg" style="flex:1;" :disabled="!form.agreeTerms || submitting" aria-label="Konfirmasi dan bayar pesanan">
                                            <i class="fa-solid fa-lock" aria-hidden="true"></i>
                                            {{ submitting ? 'Memproses...' : 'Konfirmasi & Bayar' }}
                                        </button>
                                    </div>
                                </div>

                            </form>
                        </div>

                        <!-- Order Summary -->
                        <div>
                            <div class="jp-order-summary">
                                <div class="jp-order-summary-header">
                                    <h2 class="jp-order-summary-title">Ringkasan Pesanan</h2>
                                </div>

                                <div class="jp-order-summary-body" aria-live="polite" aria-label="Produk yang dipesan">
                                    <div v-if="items.length === 0" style="text-align:center;padding:var(--jp-space-6);color:var(--jp-gray-400);font-size:var(--jp-text-sm);">
                                        Keranjang kosong
                                    </div>
                                    <div v-for="item in items" :key="item.id" class="jp-summary-row" style="align-items:flex-start;gap:var(--jp-space-3);">
                                        <div style="flex:1;min-width:0;">
                                            <div style="font-size:var(--jp-text-sm);font-weight:var(--jp-fw-medium);color:var(--jp-gray-800);line-height:var(--jp-lh-snug);">{{ item.name }}</div>
                                            <div style="font-size:var(--jp-text-xs);color:var(--jp-gray-400);">Qty: {{ item.qty }}</div>
                                        </div>
                                        <span class="jp-summary-value">{{ fmt(item.price * item.qty) }}</span>
                                    </div>
                                </div>

                                <div class="jp-order-summary-body" style="padding-top:0;">
                                    <hr class="jp-summary-divider" style="margin-top:0;">

                                    <!-- Coupon -->
                                    <div style="margin-bottom:var(--jp-space-4);">
                                        <div class="jp-coupon-input-wrap" style="gap:var(--jp-space-2);">
                                            <input type="text" class="jp-coupon-input" placeholder="Kode voucher" maxlength="20" style="height:38px;" v-model="couponCode" aria-label="Kode voucher" @keydown.enter.prevent="applyCoupon">
                                            <button class="jp-btn jp-btn-outline-primary jp-btn-sm" type="button" @click="applyCoupon">Pakai</button>
                                        </div>
                                        <div v-if="couponMsg" aria-live="polite" :style="`margin-top:6px;font-size:var(--jp-text-xs);color:${couponMsg.type === 'success' ? 'var(--jp-success)' : 'var(--jp-danger)'};`">
                                            {{ couponMsg.text }}
                                        </div>
                                    </div>

                                    <div class="jp-summary-row">
                                        <span class="jp-summary-label">Subtotal</span>
                                        <span class="jp-summary-value">{{ fmt(totalPrice) }}</span>
                                    </div>
                                    <div class="jp-summary-row">
                                        <span class="jp-summary-label">Diskon Voucher</span>
                                        <span class="jp-summary-value discount">{{ discount > 0 ? '-' + fmt(discount) : '-' }}</span>
                                    </div>
                                    <div class="jp-summary-row">
                                        <span class="jp-summary-label">Ongkos Kirim</span>
                                        <span class="jp-summary-value">{{ shippingCost > 0 ? fmt(shippingCost) : 'GRATIS' }}</span>
                                    </div>

                                    <hr class="jp-summary-divider">

                                    <div class="jp-summary-total-row">
                                        <span class="jp-summary-total-label">Total</span>
                                        <span class="jp-summary-total-price">{{ fmt(grandTotal) }}</span>
                                    </div>
                                    <p style="font-size:var(--jp-text-xs);color:var(--jp-gray-400);margin-top:var(--jp-space-2);margin-bottom:0;">Sudah termasuk PPN 11%</p>
                                </div>

                                <!-- Trust -->
                                <div class="jp-order-summary-body" style="padding-top:0;">
                                    <div class="jp-summary-trust">
                                        <div class="jp-summary-trust-item"><i class="fa-solid fa-lock" aria-hidden="true"></i> Pembayaran 100% aman &amp; terenkripsi</div>
                                        <div class="jp-summary-trust-item"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> Garansi resmi distributor</div>
                                        <div class="jp-summary-trust-item"><i class="fa-brands fa-whatsapp" aria-hidden="true"></i> Support via WhatsApp 09.00–18.00</div>
                                    </div>
                                </div>

                                <!-- Payment Badges -->
                                <div class="jp-order-summary-footer">
                                    <p style="font-size:var(--jp-text-xs);color:var(--jp-gray-400);text-align:center;margin-bottom:var(--jp-space-3);">Metode Pembayaran yang Diterima</p>
                                    <div class="jp-payment-badges" style="justify-content:center;flex-wrap:wrap;">
                                        <span v-for="b in ['BCA','Mandiri','BNI','BRI','GoPay','OVO','DANA','ShopeePay','COD','0% Cicilan']" :key="b" class="jp-payment-badge">{{ b }}</span>
                                    </div>
                                    <div style="margin-top:var(--jp-space-5);text-align:center;">
                                        <p style="font-size:var(--jp-text-xs);color:var(--jp-gray-500);margin-bottom:var(--jp-space-2);">Butuh bantuan? Hubungi kami</p>
                                        <a href="https://wa.me/6281280097479" class="jp-btn jp-btn-wa jp-btn-sm jp-btn-block" target="_blank" rel="noopener" aria-label="Chat WhatsApp support">
                                            <i class="fa-brands fa-whatsapp" aria-hidden="true"></i> Chat WhatsApp Support
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </section>

        </main>
    </LandingLayout>
</template>