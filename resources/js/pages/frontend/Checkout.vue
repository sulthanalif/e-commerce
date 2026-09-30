<script setup lang="ts">
import WilayahSelector, {
    type WilayahSelection,
} from '@/components/forms/WilayahSelector.vue';
import VoucherModal from '@/components/frontend/VoucherModal.vue';
import { useCart } from '@/composables/useCart';
import { usePhoneInput } from '@/composables/usePhoneInput';
import { useVoucher } from '@/composables/useVoucher';
import { useWhatsapp } from '@/composables/useWhatsapp';
import LandingLayout from '@/layouts/LandingLayout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';

const { waLink } = useWhatsapp();

interface Address {
    id: string;
    label: string;
    receiver_name: string;
    phone_number: string;
    full_address: string;
    province: string;
    city: string;
    district: string;
    village: string | null;
    postal_code: string;
    is_default: boolean;
    shipper_area_id: string | null;
}

interface BankAccount {
    bank: string;
    account_number: string;
    account_name: string;
}

interface ShippingRate {
    courier: string;
    courier_code: string;
    logo_url: string | null;
    service: string;
    service_code: string;
    rate_type: string;
    price: number;
    etd: string;
    area_label?: string;
    rate_id?: string;
}

const props = defineProps<{
    addresses: Address[];
    bankAccounts: BankAccount[];
    midtransEnabledMethods: string[];
    faspayMethods: { code: string; label: string; group: string }[];
    paymentGateways: { midtrans: boolean; faspay: boolean };
    serviceFee: number;
}>();

const MIDTRANS_METHOD_LABELS: Record<string, { label: string; icon: string }> =
    {
        credit_card: {
            label: 'Kartu Kredit/Debit',
            icon: 'fa-solid fa-credit-card',
        },
        bca_va: {
            label: 'BCA Virtual Account',
            icon: 'fa-solid fa-building-columns',
        },
        bni_va: {
            label: 'BNI Virtual Account',
            icon: 'fa-solid fa-building-columns',
        },
        bri_va: {
            label: 'BRI Virtual Account',
            icon: 'fa-solid fa-building-columns',
        },
        cimb_va: {
            label: 'CIMB Virtual Account',
            icon: 'fa-solid fa-building-columns',
        },
        permata_va: {
            label: 'Permata Virtual Account',
            icon: 'fa-solid fa-building-columns',
        },
        other_va: {
            label: 'Virtual Account Lain',
            icon: 'fa-solid fa-building-columns',
        },
        gopay: { label: 'GoPay', icon: 'fa-solid fa-mobile-screen' },
        shopeepay: { label: 'ShopeePay', icon: 'fa-solid fa-mobile-screen' },
        qris: { label: 'QRIS', icon: 'fa-solid fa-qrcode' },
        indomaret: { label: 'Indomaret', icon: 'fa-solid fa-store' },
        alfamart: { label: 'Alfamart', icon: 'fa-solid fa-store' },
        akulaku: { label: 'Akulaku', icon: 'fa-solid fa-clock' },
        kredivo: { label: 'Kredivo', icon: 'fa-solid fa-clock' },
    };

// Grup dropdown (Kartu Kredit ditampilkan langsung tanpa dropdown)
const MIDTRANS_GROUPS = [
    {
        key: 'va',
        label: 'Virtual Account',
        icon: 'fa-solid fa-building-columns',
        methods: [
            'bca_va',
            'bni_va',
            'bri_va',
            'cimb_va',
            'permata_va',
            'other_va',
        ],
    },
    {
        key: 'ewallet',
        label: 'E-Wallet & QRIS',
        icon: 'fa-solid fa-qrcode',
        methods: ['gopay', 'shopeepay', 'qris'],
    },
    {
        key: 'minimarket',
        label: 'Minimarket',
        icon: 'fa-solid fa-store',
        methods: ['indomaret', 'alfamart'],
    },
    {
        key: 'paylater',
        label: 'Paylater',
        icon: 'fa-solid fa-clock',
        methods: ['akulaku', 'kredivo'],
    },
];

const QRIS_MAX_AMOUNT = 10_000_000; // Batas QRIS per BI PADG No.24/1/PADG/2022

const enabledSet = computed(
    () =>
        new Set(
            props.midtransEnabledMethods.length > 0
                ? props.midtransEnabledMethods
                : Object.keys(MIDTRANS_METHOD_LABELS),
        ),
);

// True jika total order melebihi batas QRIS Bank Indonesia
const qrisDisabledByLimit = computed(() => grandTotal.value > QRIS_MAX_AMOUNT);

// Faspay memakai pemilih metode yang sama; kodenya kode channel Faspay (mis. 402).
const FASPAY_GROUPS = [
    { key: 'va', label: 'Virtual Account', icon: 'fa-solid fa-building-columns' },
    { key: 'ewallet', label: 'E-Wallet & QRIS', icon: 'fa-solid fa-qrcode' },
    { key: 'retail', label: 'Minimarket', icon: 'fa-solid fa-store' },
    { key: 'paylater', label: 'Paylater', icon: 'fa-solid fa-clock' },
    { key: 'other', label: 'Kartu & Internet Banking', icon: 'fa-solid fa-credit-card' },
];
const isFaspayPicker = computed(() => paymentType.value === 'faspay');

const methodLabels = computed<Record<string, { label: string; icon: string }>>(
    () =>
        isFaspayPicker.value
            ? Object.fromEntries(
                  props.faspayMethods.map((m) => [
                      m.code,
                      {
                          label: m.label,
                          icon:
                              FASPAY_GROUPS.find((g) => g.key === m.group)
                                  ?.icon ?? 'fa-solid fa-wallet',
                      },
                  ]),
              )
            : MIDTRANS_METHOD_LABELS,
);

const showCreditCard = computed(
    () => !isFaspayPicker.value && enabledSet.value.has('credit_card'),
);

const filteredMidtransGroups = computed(() =>
    isFaspayPicker.value
        ? FASPAY_GROUPS.map((g) => ({
              ...g,
              methods: props.faspayMethods
                  .filter((m) => m.group === g.key)
                  .map((m) => m.code),
          })).filter((g) => g.methods.length > 0)
        : MIDTRANS_GROUPS.map((g) => ({
              ...g,
              methods: g.methods.filter((c) => enabledSet.value.has(c)),
          })).filter((g) => g.methods.length > 0),
);

const openMidtransGroup = ref<string | null>(null);

const toggleMidtransGroup = (key: string) => {
    openMidtransGroup.value = openMidtransGroup.value === key ? null : key;
};

// Auto-open grup yang berisi metode terpilih
const syncOpenGroup = () => {
    const sel = selectedMidtransMethod.value;
    if (!sel) return;
    const grp = filteredMidtransGroups.value.find((g) =>
        g.methods.includes(sel),
    );
    openMidtransGroup.value = grp?.key ?? null;
};

const page = usePage();
const authUser = computed(() => (page.props as any).auth?.user ?? null);

const { items, totalPrice, clearCart, updateSkuId, getProductSkus } = useCart();

const skuOriginalPrice = (productId: string, skuId?: string): number | null => {
    if (!skuId) return null;
    return (
        getProductSkus(productId).find((s) => s.id === skuId)?.original_price ??
        null
    );
};

const skuLabel = (productId: string, skuId?: string): string => {
    if (!skuId) return '';
    const sku = getProductSkus(productId).find((s) => s.id === skuId);
    if (!sku) return '';
    return sku.attributes.map((a) => a.value).join(' / ');
};
const {
    productVoucher,
    shippingVoucher,
    productDiscount,
    shippingDiscount,
    isFreeShipping,
    discount,
    voucherLoading,
    voucherMsg,
    applyVoucher,
    removeProductVoucher,
    removeShippingVoucher,
    removeVoucher,
    autoApplyBest,
} = useVoucher();

const showVoucherModal = ref(false);
const cartItemsPayload = computed(() =>
    items.value.map((i) => ({
        product_id: String(i.id),
        price: i.price,
        qty: i.qty,
    })),
);

const resolveStaleSkus = async () => {
    const stale = items.value.filter((i) => !i.sku_id && i.id);
    if (!stale.length) return;
    try {
        const res = await axios.post(route('checkout.resolve-skus'), {
            product_ids: stale.map((i) => i.id),
        });
        const skuMap: Record<string, string> = res.data;
        for (const [productId, skuId] of Object.entries(skuMap)) {
            updateSkuId(productId, skuId);
        }
    } catch {
        // silently fail — items remain with null sku_id and will be blocked
    }
};

onMounted(async () => {
    removeVoucher(); // bersihkan sisa voucher dari sesi sebelumnya
    await resolveStaleSkus();
});

onUnmounted(() => {
    removeVoucher(); // bersihkan saat user meninggalkan halaman checkout
});

const currentPanel = ref(1);
const goNextLoading = ref(false);
const submitting = ref(false);
const submitError = ref<string | null>(null);
const orderSuccess = ref(false);
const orderNumber = ref('');

const fmt = (n: number) => 'Rp ' + Math.round(n).toLocaleString('id-ID');

// --- Address ---
const selectedAddressId = ref<string | null>(
    props.addresses.find((a) => a.is_default)?.id ??
        props.addresses[0]?.id ??
        null,
);
const selectedAddress = computed(() =>
    props.addresses.find((a) => a.id === selectedAddressId.value),
);

// Guest email (for non-logged-in users)
const guestEmail = ref('');

// Manual address (when no saved addresses or not logged in)
const manualAddress = ref({
    receiver_name: '',
    phone_number: '',
    full_address: '',
    province: '',
    city: '',
    district: '',
    village: '',
    postal_code: '',
});
const manualAreaId = ref('');
const phone = usePhoneInput();
watch(phone.value, (v) => {
    manualAddress.value.phone_number = v;
});

const onWilayahChange = (sel: WilayahSelection) => {
    const prevAreaId = manualAreaId.value;
    manualAddress.value.province = sel.province;
    manualAddress.value.city = sel.city;
    manualAddress.value.district = sel.district;
    manualAddress.value.village = sel.village;
    manualAddress.value.postal_code = sel.postalCode;
    manualAreaId.value = sel.shipperAreaId;

    // Tarif hanya dari area Shipper level kelurahan; tanpa itu ongkir bisa dihitung ke tujuan lain.
    if (sel.shipperAreaId && sel.shipperAreaId !== prevAreaId) {
        fetchRates();
    } else if (!sel.shipperAreaId) {
        shippingRates.value = [];
        selectedRate.value = null;
        rateError.value = sel.village
            ? 'Kelurahan ini belum dikenali oleh layanan pengiriman. Periksa kembali kecamatan dan kelurahan.'
            : null;
    }
};

const hasAddresses = computed(() => props.addresses.length > 0);

// --- Shipping Rates ---
const shippingRates = ref<ShippingRate[]>([]);
const insuranceActive = ref(false);
const selectedRate = ref<ShippingRate | null>(null);
const loadingRates = ref(false);
const rateError = ref<string | null>(null);
const lastWeight = ref(0);

const RATE_TYPE_ORDER = [
    'Regular',
    'Express',
    'Same Day',
    'Cargo',
    'Instant',
    'Internal',
];

const normalizeRateType = (type: string): string => {
    const t = (type ?? '').toLowerCase();
    if (t === 'internal') return 'Internal';
    if (t.includes('same') || t.includes('sameday')) return 'Same Day';
    if (t.includes('express')) return 'Express';
    if (t.includes('cargo') || t.includes('trucking')) return 'Cargo';
    if (t.includes('instant')) return 'Instant';
    return 'Regular';
};

const groupedRates = computed(() => {
    const groups: Record<string, ShippingRate[]> = {};
    for (const rate of shippingRates.value) {
        const type = normalizeRateType(rate.rate_type);
        if (!groups[type]) groups[type] = [];
        groups[type].push(rate);
    }
    for (const key in groups) {
        groups[key].sort((a, b) => a.price - b.price);
    }
    return groups;
});

const orderedCategories = computed(() =>
    RATE_TYPE_ORDER.filter((t) => (groupedRates.value[t]?.length ?? 0) > 0),
);

const activeCategory = ref('');

const fetchRates = async () => {
    loadingRates.value = true;
    shippingRates.value = [];
    selectedRate.value = null;
    rateError.value = null;
    const areaId = hasAddresses.value
        ? (selectedAddress.value?.shipper_area_id ?? '')
        : manualAreaId.value || '';

    // Weight per item: 500g default. Convert grams → kg for Shipper API.
    const rawWeightGrams = items.value.reduce(
        (s, i) => s + (Number(i.qty) || 1) * 500,
        0,
    );
    const weight = Math.max(
        0.1,
        isFinite(rawWeightGrams) ? rawWeightGrams / 1000 : 0.1,
    );
    const value =
        isFinite(totalPrice.value) && totalPrice.value > 0
            ? totalPrice.value
            : 1;
    lastWeight.value = weight;

    const destinationCity = hasAddresses.value
        ? (selectedAddress.value?.city ?? '')
        : (manualAddress.value.city ?? '');

    try {
        const res = await axios.post(route('checkout.shipping-rates'), {
            destination_area_id: areaId || null,
            destination_city: destinationCity || null,
            weight,
            item_value: value,
        });
        const data = res.data;
        shippingRates.value = Array.isArray(data.rates) ? data.rates : [];
        insuranceActive.value = !!data.insurance;
        if (data.message) rateError.value = data.message;

        // Auto-select: prefer Cargo if heavy (>= 10kg), otherwise Regular. Pick cheapest in that category.
        if (shippingRates.value.length > 0) {
            const preferredCat = weight >= 10 ? 'Cargo' : 'Regular';
            const groups: Record<string, ShippingRate[]> = {};
            for (const r of shippingRates.value) {
                const t = normalizeRateType(r.rate_type);
                if (!groups[t]) groups[t] = [];
                groups[t].push(r);
            }
            for (const k in groups) groups[k].sort((a, b) => a.price - b.price);
            const resolvedCat = groups[preferredCat]
                ? preferredCat
                : groups['Regular']
                  ? 'Regular'
                  : (Object.keys(groups)[0] ?? 'Regular');
            activeCategory.value = resolvedCat;
            const pick = groups[resolvedCat] ?? Object.values(groups)[0];
            selectedRate.value = pick?.[0] ?? shippingRates.value[0];
        }
    } catch (err: any) {
        shippingRates.value = [];
        rateError.value =
            err?.response?.data?.message ?? 'Gagal memuat pilihan kurir.';
    } finally {
        loadingRates.value = false;
    }
};

watch(selectedAddressId, fetchRates);

// Reset voucher saat keluar dari panel pembayaran, auto-apply kembali saat masuk
watch(currentPanel, (panel) => {
    if (panel === 3) {
        autoApplyBest(
            totalPrice.value,
            cartItemsPayload.value,
            selectedRate.value?.price,
        );
    } else {
        removeVoucher();
    }
});

// --- Totals ---
const shippingCost = computed(() => {
    const rate = selectedRate.value?.price ?? 0;
    if (!isFreeShipping.value) return rate;
    return Math.max(0, rate - shippingDiscount.value);
});

const grandTotal = computed(() =>
    Math.max(
        0,
        totalPrice.value -
            productDiscount.value +
            shippingCost.value +
            (props.serviceFee ?? 0),
    ),
);

// --- Payment ---
const paymentType = ref<'bank_transfer' | 'midtrans' | 'faspay'>(
    'bank_transfer',
);
const selectedBank = ref<BankAccount | null>(props.bankAccounts[0] ?? null);
const selectedMidtransMethod = ref<string>('');
const paymentMethod = computed(() => {
    if (paymentType.value === 'midtrans') return 'midtrans';
    if (paymentType.value === 'faspay') return 'faspay';
    return selectedBank.value
        ? `Transfer ${selectedBank.value.bank}`
        : 'Transfer Bank';
});

watch(paymentType, (val) => {
    // Kode Midtrans dan Faspay berbeda, jadi pilihan direset saat ganti gateway.
    selectedMidtransMethod.value = '';
    if (val === 'midtrans' || val === 'faspay') {
        openMidtransGroup.value = filteredMidtransGroups.value[0]?.key ?? null;
    }
});
const orderNote = ref('');
const agreeTerms = ref(false);

// --- Navigation ---
const invalidItems = computed(() => items.value.filter((i) => !i.sku_id));
const validatePanel1 = () =>
    items.value.length > 0 && invalidItems.value.length === 0;

const validatePanel2 = () => {
    if (hasAddresses.value)
        return !!selectedAddressId.value && !!selectedRate.value;
    const m = manualAddress.value;
    const emailOk =
        !!authUser.value ||
        !!(
            guestEmail.value &&
            /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(guestEmail.value)
        );
    const phoneOk = phone.validate();
    return !!(
        m.receiver_name &&
        phoneOk &&
        m.full_address &&
        m.province &&
        m.city &&
        m.district &&
        m.postal_code &&
        selectedRate.value &&
        emailOk
    );
};

const goNext = async () => {
    if (currentPanel.value === 1 && !validatePanel1()) return;
    if (currentPanel.value === 2 && !validatePanel2()) return;
    if (currentPanel.value === 1) {
        goNextLoading.value = true;
        try {
            await fetchRates();
        } finally {
            goNextLoading.value = false;
        }
    }
    currentPanel.value++;
};
const goPrev = () => {
    currentPanel.value--;
};

// --- Submit ---
const submitOrder = async () => {
    if (!agreeTerms.value || submitting.value) return;
    submitting.value = true;
    submitError.value = null;

    const cartItems = items.value.map((i) => ({
        sku_id: i.sku_id,
        qty: i.qty,
    }));

    if (cartItems.some((i) => !i.sku_id)) {
        submitError.value =
            'Beberapa produk di keranjang tidak memiliki data varian. Hapus produk tersebut dan tambahkan kembali dari halaman produk.';
        submitting.value = false;
        return;
    }

    const destAreaId = hasAddresses.value
        ? (selectedAddress.value?.shipper_area_id ?? '')
        : manualAreaId.value;

    const payload: Record<string, unknown> = {
        cart_items: cartItems,
        payment_method: paymentMethod.value,
        midtrans_method:
            paymentType.value === 'midtrans'
                ? selectedMidtransMethod.value || null
                : null,
        faspay_channel:
            paymentType.value === 'faspay'
                ? selectedMidtransMethod.value || null
                : null,
        notes: orderNote.value,
        courier: selectedRate.value?.courier ?? '',
        courier_service: selectedRate.value?.service ?? '',
        shipping_cost: selectedRate.value?.price ?? 0, // Selalu kirim harga asli; backend apply voucher gratis ongkir
        estimated_days: selectedRate.value?.etd ?? '',
        voucher_code: productVoucher.value?.code ?? null,
        shipping_voucher_code: shippingVoucher.value?.code ?? null,
        guest_email: guestEmail.value || null,
        destination_area_id: destAreaId || null,
        shipper_rate_id: selectedRate.value?.service_code ?? null,
    };

    if (hasAddresses.value && selectedAddressId.value) {
        payload.address_id = selectedAddressId.value;
    } else {
        payload.receiver_name = manualAddress.value.receiver_name;
        payload.receiver_phone = manualAddress.value.phone_number;
        payload.shipping_address = [
            manualAddress.value.full_address,
            manualAddress.value.village,
            manualAddress.value.district,
            manualAddress.value.city,
            manualAddress.value.province,
            manualAddress.value.postal_code,
        ]
            .filter(Boolean)
            .join(', ');
    }

    try {
        const res = await axios.post(route('checkout.store'), payload);
        if (res.data.success) {
            orderNumber.value = res.data.order_number;
            orderSuccess.value = true;
            clearCart();
            removeVoucher();
            window.location.href = res.data.redirect;
        } else {
            submitError.value = res.data.message ?? 'Terjadi kesalahan.';
        }
    } catch (err: any) {
        submitError.value =
            err?.response?.data?.message ?? 'Gagal membuat pesanan. Coba lagi.';
    } finally {
        submitting.value = false;
    }
};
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
                        <li class="jp-breadcrumb-item">
                            <Link href="/">Home</Link>
                        </li>
                        <li class="jp-breadcrumb-item">
                            <Link href="/cart">Keranjang</Link>
                        </li>
                        <li
                            class="jp-breadcrumb-item active"
                            aria-current="page"
                        >
                            Checkout
                        </li>
                    </ol>
                </div>
            </div>

            <!-- Page Header -->
            <div class="jp-shop-header">
                <div class="jp-container">
                    <h1 class="jp-shop-page-title">
                        <i
                            class="fa-solid fa-lock"
                            aria-hidden="true"
                            style="
                                color: var(--jp-primary);
                                margin-right: 0.5rem;
                            "
                        ></i>
                        Checkout Aman
                    </h1>
                    <p class="jp-shop-page-desc">
                        Lengkapi informasi di bawah untuk menyelesaikan
                        pesananmu
                    </p>
                </div>
            </div>

            <section
                class="jp-section jp-section-sm"
                aria-label="Form checkout"
            >
                <div class="jp-container">
                    <!-- Empty Cart Warning -->
                    <div
                        v-if="items.length === 0"
                        style="
                            max-width: 480px;
                            margin: 0 auto;
                            text-align: center;
                            padding: var(--jp-space-16) 0;
                        "
                    >
                        <i
                            class="fa-solid fa-cart-xmark"
                            style="
                                font-size: 3rem;
                                color: var(--jp-gray-300);
                                margin-bottom: var(--jp-space-4);
                                display: block;
                            "
                        ></i>
                        <h2
                            style="
                                font-size: var(--jp-text-xl);
                                font-weight: var(--jp-fw-bold);
                                color: var(--jp-gray-700);
                                margin-bottom: var(--jp-space-3);
                            "
                        >
                            Keranjang Kosong
                        </h2>
                        <p
                            style="
                                color: var(--jp-gray-500);
                                margin-bottom: var(--jp-space-5);
                            "
                        >
                            Tambahkan produk ke keranjang terlebih dahulu
                            sebelum checkout.
                        </p>
                        <Link
                            href="/shop"
                            class="jp-btn jp-btn-primary jp-btn-lg"
                            >Belanja Sekarang</Link
                        >
                    </div>

                    <div v-else class="jp-checkout-layout">
                        <!-- Form -->
                        <div>
                            <form
                                novalidate
                                aria-label="Form pemesanan"
                                @submit.prevent="submitOrder"
                            >
                                <!-- Panel 1: Cek Keranjang -->
                                <div
                                    v-if="currentPanel === 1"
                                    class="jp-checkout-form-card"
                                >
                                    <div class="jp-checkout-form-header">
                                        <div
                                            class="jp-checkout-form-step-num"
                                            aria-hidden="true"
                                        >
                                            1
                                        </div>
                                        <h2 class="jp-checkout-form-title">
                                            Produk yang Dipesan
                                        </h2>
                                    </div>
                                    <div class="jp-checkout-form-body">
                                        <div
                                            v-for="item in items"
                                            :key="item.sku_id ?? item.id"
                                            style="
                                                display: flex;
                                                align-items: flex-start;
                                                gap: 10px;
                                                padding: 10px 0;
                                                border-bottom: 1px solid
                                                    var(--jp-gray-100);
                                            "
                                        >
                                            <img
                                                v-if="item.image"
                                                :src="item.image"
                                                style="
                                                    width: 48px;
                                                    height: 48px;
                                                    object-fit: contain;
                                                    border-radius: 6px;
                                                    background: var(
                                                        --jp-gray-50
                                                    );
                                                    flex-shrink: 0;
                                                "
                                                :alt="item.name"
                                                @error="
                                                    (
                                                        $event.target as HTMLImageElement
                                                    ).src =
                                                        '/images/default.jpg'
                                                "
                                            />
                                            <div
                                                v-else
                                                style="
                                                    width: 48px;
                                                    height: 48px;
                                                    border-radius: 6px;
                                                    background: var(
                                                        --jp-gray-100
                                                    );
                                                    flex-shrink: 0;
                                                "
                                            ></div>
                                            <div
                                                style="
                                                    flex: 1;
                                                    min-width: 0;
                                                    display: flex;
                                                    flex-direction: column;
                                                    gap: 2px;
                                                "
                                            >
                                                <p
                                                    style="
                                                        font-size: var(
                                                            --jp-text-sm
                                                        );
                                                        font-weight: var(
                                                            --jp-fw-semibold
                                                        );
                                                        color: var(
                                                            --jp-gray-800
                                                        );
                                                        margin: 0;
                                                        white-space: nowrap;
                                                        overflow: hidden;
                                                        text-overflow: ellipsis;
                                                    "
                                                >
                                                    {{ item.name }}
                                                </p>
                                                <p
                                                    style="
                                                        font-size: 0.72rem;
                                                        color: var(
                                                            --jp-gray-400
                                                        );
                                                        margin: 0;
                                                    "
                                                >
                                                    {{ item.brand }} · Qty
                                                    {{ item.qty }}
                                                </p>
                                                <p
                                                    v-if="
                                                        skuLabel(
                                                            item.id,
                                                            item.sku_id,
                                                        )
                                                    "
                                                    style="
                                                        font-size: 0.72rem;
                                                        color: var(
                                                            --jp-primary
                                                        );
                                                        margin: 0;
                                                        display: flex;
                                                        align-items: center;
                                                        gap: 3px;
                                                        font-weight: 500;
                                                    "
                                                >
                                                    <i
                                                        class="fa-solid fa-tag"
                                                        style="font-size: 8px"
                                                    ></i>
                                                    {{
                                                        skuLabel(
                                                            item.id,
                                                            item.sku_id,
                                                        )
                                                    }}
                                                </p>
                                                <p
                                                    v-if="!item.sku_id"
                                                    style="
                                                        font-size: 0.72rem;
                                                        color: #dc2626;
                                                        margin: 0;
                                                    "
                                                >
                                                    <i
                                                        class="fa-solid fa-triangle-exclamation"
                                                    ></i>
                                                    Tidak tersedia —
                                                    <a
                                                        href="/cart"
                                                        style="
                                                            color: #dc2626;
                                                            text-decoration: underline;
                                                        "
                                                        >hapus</a
                                                    >
                                                </p>
                                            </div>
                                            <div
                                                style="
                                                    flex-shrink: 0;
                                                    text-align: right;
                                                "
                                            >
                                                <span
                                                    :style="
                                                        skuOriginalPrice(
                                                            item.id,
                                                            item.sku_id,
                                                        )
                                                            ? 'font-size:var(--jp-text-sm);font-weight:var(--jp-fw-semibold);color:var(--jp-danger,#dc2626);'
                                                            : 'font-size:var(--jp-text-sm);font-weight:var(--jp-fw-semibold);color:var(--jp-gray-800);'
                                                    "
                                                    >{{
                                                        fmt(
                                                            item.price *
                                                                item.qty,
                                                        )
                                                    }}</span
                                                >
                                                <span
                                                    v-if="
                                                        skuOriginalPrice(
                                                            item.id,
                                                            item.sku_id,
                                                        )
                                                    "
                                                    style="
                                                        display: block;
                                                        font-size: 0.72rem;
                                                        color: var(
                                                            --jp-gray-400
                                                        );
                                                        text-decoration: line-through;
                                                    "
                                                    >{{
                                                        fmt(
                                                            skuOriginalPrice(
                                                                item.id,
                                                                item.sku_id,
                                                            )! * item.qty,
                                                        )
                                                    }}</span
                                                >
                                            </div>
                                        </div>
                                    </div>
                                    <div
                                        class="jp-checkout-form-body jp-checkout-actions"
                                        style="
                                            padding-top: 0;
                                            display: flex;
                                            flex-direction: column;
                                        "
                                    >
                                        <p
                                            v-if="invalidItems.length > 0"
                                            style="
                                                font-size: var(--jp-text-sm);
                                                color: #dc2626;
                                                margin-bottom: var(
                                                    --jp-space-3
                                                );
                                                padding: var(--jp-space-3)
                                                    var(--jp-space-4);
                                                background: #fef2f2;
                                                border: 1px solid #fecaca;
                                                border-radius: var(
                                                    --jp-radius-lg
                                                );
                                            "
                                        >
                                            <i
                                                class="fa-solid fa-triangle-exclamation"
                                            ></i>
                                            Hapus produk yang tidak tersedia
                                            terlebih dahulu sebelum melanjutkan.
                                        </p>
                                        <button
                                            type="button"
                                            class="jp-btn jp-btn-primary jp-checkout-next"
                                            style="flex: 1; width: 100%"
                                            :disabled="
                                                !validatePanel1() ||
                                                goNextLoading
                                            "
                                            @click="goNext"
                                            aria-label="Lanjut ke alamat pengiriman"
                                        >
                                            <i
                                                v-if="goNextLoading"
                                                class="fa-solid fa-spinner fa-spin"
                                                aria-hidden="true"
                                            ></i>
                                            <template v-else>
                                                Lanjut ke Alamat
                                                <i
                                                    class="fa-solid fa-arrow-right"
                                                    aria-hidden="true"
                                                ></i>
                                            </template>
                                        </button>
                                    </div>
                                </div>

                                <!-- Panel 2: Alamat & Pengiriman -->
                                <div
                                    v-if="currentPanel === 2"
                                    class="jp-checkout-form-card"
                                >
                                    <div class="jp-checkout-form-header">
                                        <div
                                            class="jp-checkout-form-step-num"
                                            aria-hidden="true"
                                        >
                                            2
                                        </div>
                                        <h2 class="jp-checkout-form-title">
                                            Alamat & Metode Pengiriman
                                        </h2>
                                    </div>
                                    <div class="jp-checkout-form-body">
                                        <!-- Saved Addresses -->
                                        <div v-if="hasAddresses">
                                            <label class="jp-form-label"
                                                >Pilih Alamat Pengiriman</label
                                            >
                                            <div
                                                style="
                                                    display: flex;
                                                    flex-direction: column;
                                                    gap: var(--jp-space-2);
                                                    margin-bottom: var(
                                                        --jp-space-5
                                                    );
                                                "
                                            >
                                                <label
                                                    v-for="addr in addresses"
                                                    :key="addr.id"
                                                    :class="[
                                                        'jp-payment-option',
                                                        {
                                                            selected:
                                                                selectedAddressId ===
                                                                addr.id,
                                                        },
                                                    ]"
                                                    style="
                                                        cursor: pointer;
                                                        align-items: flex-start;
                                                    "
                                                >
                                                    <input
                                                        type="radio"
                                                        name="address_id"
                                                        :value="addr.id"
                                                        v-model="
                                                            selectedAddressId
                                                        "
                                                        style="margin-top: 3px"
                                                    />
                                                    <div style="flex: 1">
                                                        <div
                                                            style="
                                                                font-size: var(
                                                                    --jp-text-sm
                                                                );
                                                                font-weight: var(
                                                                    --jp-fw-semibold
                                                                );
                                                                color: var(
                                                                    --jp-gray-800
                                                                );
                                                            "
                                                        >
                                                            {{ addr.label }}
                                                            <span
                                                                v-if="
                                                                    addr.is_default
                                                                "
                                                                style="
                                                                    margin-left: 6px;
                                                                    font-size: var(
                                                                        --jp-text-xs
                                                                    );
                                                                    background: var(
                                                                        --jp-primary-subtle
                                                                    );
                                                                    color: var(
                                                                        --jp-primary
                                                                    );
                                                                    padding: 1px
                                                                        8px;
                                                                    border-radius: 999px;
                                                                    font-weight: 600;
                                                                "
                                                                >Utama</span
                                                            >
                                                        </div>
                                                        <div
                                                            style="
                                                                font-size: var(
                                                                    --jp-text-sm
                                                                );
                                                                color: var(
                                                                    --jp-gray-700
                                                                );
                                                                margin-top: 2px;
                                                            "
                                                        >
                                                            {{
                                                                addr.receiver_name
                                                            }}
                                                            ·
                                                            {{
                                                                addr.phone_number
                                                            }}
                                                        </div>
                                                        <div
                                                            style="
                                                                font-size: var(
                                                                    --jp-text-xs
                                                                );
                                                                color: var(
                                                                    --jp-gray-500
                                                                );
                                                                margin-top: 2px;
                                                            "
                                                        >
                                                            {{
                                                                addr.full_address
                                                            }},
                                                            <template
                                                                v-if="
                                                                    addr.village
                                                                "
                                                                >{{
                                                                    addr.village
                                                                }},</template
                                                            >
                                                            {{ addr.district }},
                                                            {{ addr.city }},
                                                            {{ addr.province }}
                                                            {{
                                                                addr.postal_code
                                                            }}
                                                        </div>
                                                    </div>
                                                </label>
                                            </div>
                                            <Link
                                                href="/account"
                                                style="
                                                    font-size: var(
                                                        --jp-text-sm
                                                    );
                                                    color: var(--jp-primary);
                                                    text-decoration: none;
                                                "
                                                >+ Tambah Alamat Baru</Link
                                            >
                                        </div>

                                        <!-- Manual Address Form -->
                                        <div
                                            v-else
                                            style="
                                                display: flex;
                                                flex-direction: column;
                                                gap: var(--jp-space-4);
                                            "
                                        >
                                            <!-- Guest email -->
                                            <div
                                                v-if="!authUser"
                                                class="jp-form-group"
                                                style="
                                                    margin: 0;
                                                    padding: var(--jp-space-4);
                                                    background: #fffbeb;
                                                    border: 1px solid #fde68a;
                                                    border-radius: var(
                                                        --jp-radius-lg
                                                    );
                                                "
                                            >
                                                <label
                                                    class="jp-form-label"
                                                    for="guest_email"
                                                    style="color: #92400e"
                                                >
                                                    <i
                                                        class="fa-solid fa-envelope"
                                                        style="
                                                            margin-right: 4px;
                                                        "
                                                    ></i>
                                                    Email
                                                    <span class="required"
                                                        >*</span
                                                    >
                                                </label>
                                                <input
                                                    type="email"
                                                    id="guest_email"
                                                    class="jp-form-control"
                                                    placeholder="email@example.com"
                                                    v-model="guestEmail"
                                                    required
                                                />
                                                <p
                                                    style="
                                                        font-size: var(
                                                            --jp-text-xs
                                                        );
                                                        color: #92400e;
                                                        margin-top: 4px;
                                                    "
                                                >
                                                    Email wajib diisi agar kami
                                                    bisa mengirim konfirmasi dan
                                                    update pesananmu.
                                                </p>
                                            </div>
                                            <div class="jp-form-grid-2">
                                                <div
                                                    class="jp-form-group"
                                                    style="margin: 0"
                                                >
                                                    <label
                                                        class="jp-form-label"
                                                        for="receiver_name"
                                                        >Nama Penerima
                                                        <span class="required"
                                                            >*</span
                                                        ></label
                                                    >
                                                    <input
                                                        type="text"
                                                        id="receiver_name"
                                                        class="jp-form-control"
                                                        placeholder="Nama penerima paket"
                                                        v-model="
                                                            manualAddress.receiver_name
                                                        "
                                                        required
                                                    />
                                                </div>
                                                <div
                                                    class="jp-form-group"
                                                    style="margin: 0"
                                                >
                                                    <label
                                                        class="jp-form-label"
                                                        for="phone_number"
                                                        >No. WhatsApp
                                                        <span class="required"
                                                            >*</span
                                                        ></label
                                                    >
                                                    <input
                                                        type="tel"
                                                        id="phone_number"
                                                        class="jp-form-control"
                                                        placeholder="08123456789"
                                                        :value="
                                                            phone.value.value
                                                        "
                                                        @input="
                                                            phone.onInput(
                                                                (
                                                                    $event.target as HTMLInputElement
                                                                ).value,
                                                            )
                                                        "
                                                        @blur="phone.onBlur()"
                                                        :class="{
                                                            'is-invalid':
                                                                phone.error
                                                                    .value,
                                                        }"
                                                        required
                                                    />
                                                    <p
                                                        v-if="phone.error.value"
                                                        style="
                                                            font-size: var(
                                                                --jp-text-xs
                                                            );
                                                            color: #ef4444;
                                                            margin-top: 4px;
                                                        "
                                                    >
                                                        {{ phone.error.value }}
                                                    </p>
                                                </div>
                                            </div>
                                            <div
                                                class="jp-form-group"
                                                style="margin: 0"
                                            >
                                                <label
                                                    class="jp-form-label"
                                                    for="full_address"
                                                    >Alamat Lengkap
                                                    <span class="required"
                                                        >*</span
                                                    ></label
                                                >
                                                <input
                                                    type="text"
                                                    id="full_address"
                                                    class="jp-form-control"
                                                    placeholder="Jl. Merdeka No. 123, RT 01/RW 02"
                                                    v-model="
                                                        manualAddress.full_address
                                                    "
                                                    required
                                                />
                                            </div>
                                            <WilayahSelector
                                                @change="onWilayahChange"
                                            />
                                        </div>

                                        <!-- Shipping Rates (manual: only after district is selected) -->
                                        <div
                                            v-if="
                                                hasAddresses ||
                                                manualAddress.district
                                            "
                                            style="
                                                margin-top: var(--jp-space-5);
                                            "
                                        >
                                            <div
                                                style="
                                                    display: flex;
                                                    align-items: center;
                                                    justify-content: space-between;
                                                    margin-bottom: var(
                                                        --jp-space-2
                                                    );
                                                "
                                            >
                                                <label
                                                    class="jp-form-label"
                                                    style="margin: 0"
                                                    >Metode Pengiriman</label
                                                >
                                                <button
                                                    v-if="!loadingRates"
                                                    type="button"
                                                    style="
                                                        font-size: var(
                                                            --jp-text-xs
                                                        );
                                                        color: var(
                                                            --jp-primary
                                                        );
                                                        background: none;
                                                        border: none;
                                                        cursor: pointer;
                                                        padding: 2px 6px;
                                                    "
                                                    @click="fetchRates"
                                                >
                                                    <i
                                                        class="fa-solid fa-arrows-rotate"
                                                    ></i>
                                                    Muat Ulang
                                                </button>
                                            </div>
                                            <!-- Loading -->
                                            <div
                                                v-if="loadingRates"
                                                style="
                                                    text-align: center;
                                                    padding: var(--jp-space-6);
                                                    color: var(--jp-gray-400);
                                                    font-size: var(
                                                        --jp-text-sm
                                                    );
                                                "
                                            >
                                                <i
                                                    class="fa-solid fa-spinner fa-spin"
                                                ></i>
                                                Memuat pilihan kurir...
                                            </div>

                                            <!-- Rates with category pills -->
                                            <div
                                                v-else-if="
                                                    shippingRates.length > 0
                                                "
                                            >
                                                <!-- Category pill tabs -->
                                                <div
                                                    style="
                                                        display: flex;
                                                        gap: 8px;
                                                        flex-wrap: wrap;
                                                        margin-bottom: 12px;
                                                    "
                                                >
                                                    <button
                                                        v-for="cat in orderedCategories"
                                                        :key="cat"
                                                        type="button"
                                                        @click="
                                                            activeCategory = cat
                                                        "
                                                        :style="[
                                                            'display:flex;flex-direction:column;align-items:flex-start;padding:8px 12px;border-radius:10px;border:2px solid;cursor:pointer;transition:all 0.15s;min-width:90px;background:none;text-align:left;',
                                                            activeCategory ===
                                                            cat
                                                                ? 'border-color:var(--jp-primary);background:var(--jp-primary-subtle);'
                                                                : 'border-color:var(--jp-gray-200);background:#fff;',
                                                        ]"
                                                    >
                                                        <span
                                                            :style="
                                                                'font-size:12px;font-weight:700;' +
                                                                (activeCategory ===
                                                                cat
                                                                    ? 'color:var(--jp-primary);'
                                                                    : 'color:var(--jp-gray-600);')
                                                            "
                                                        >
                                                            {{ cat }}
                                                        </span>
                                                        <span
                                                            style="
                                                                font-size: 11px;
                                                                color: var(
                                                                    --jp-gray-400
                                                                );
                                                                margin-top: 1px;
                                                            "
                                                        >
                                                            mulai
                                                            {{
                                                                fmt(
                                                                    groupedRates[
                                                                        cat
                                                                    ][0].price,
                                                                )
                                                            }}
                                                        </span>
                                                    </button>
                                                </div>

                                                <!-- Courier list for active category -->
                                                <div
                                                    style="
                                                        display: flex;
                                                        flex-direction: column;
                                                        gap: var(--jp-space-2);
                                                    "
                                                >
                                                    <label
                                                        v-for="(
                                                            rate, idx
                                                        ) in groupedRates[
                                                            activeCategory
                                                        ] ?? []"
                                                        :key="rate.service_code"
                                                        :class="[
                                                            'jp-payment-option',
                                                            {
                                                                selected:
                                                                    selectedRate?.service_code ===
                                                                    rate.service_code,
                                                            },
                                                        ]"
                                                        style="cursor: pointer"
                                                    >
                                                        <input
                                                            type="radio"
                                                            name="shipping_rate"
                                                            :value="rate"
                                                            v-model="
                                                                selectedRate
                                                            "
                                                        />
                                                        <!-- Logo or icon -->
                                                        <div
                                                            class="jp-payment-option-icon"
                                                            style="
                                                                background: var(
                                                                    --jp-primary-subtle
                                                                );
                                                                overflow: hidden;
                                                                padding: 0;
                                                            "
                                                        >
                                                            <img
                                                                v-if="
                                                                    rate.logo_url
                                                                "
                                                                :src="
                                                                    rate.logo_url
                                                                "
                                                                :alt="
                                                                    rate.courier
                                                                "
                                                                style="
                                                                    width: 100%;
                                                                    height: 100%;
                                                                    object-fit: contain;
                                                                    padding: 4px;
                                                                "
                                                            />
                                                            <i
                                                                v-else
                                                                class="fa-solid fa-truck"
                                                                style="
                                                                    color: var(
                                                                        --jp-primary
                                                                    );
                                                                    font-size: 13px;
                                                                "
                                                            ></i>
                                                        </div>
                                                        <div
                                                            class="jp-payment-option-info"
                                                        >
                                                            <div
                                                                class="jp-payment-option-name"
                                                                style="
                                                                    display: flex;
                                                                    align-items: center;
                                                                    flex-wrap: wrap;
                                                                    gap: 4px;
                                                                "
                                                            >
                                                                {{
                                                                    rate.courier_code ===
                                                                    'internal'
                                                                        ? ''
                                                                        : rate.courier
                                                                }}
                                                                {{
                                                                    rate.service
                                                                }}
                                                                <span
                                                                    v-if="
                                                                        idx ===
                                                                            0 &&
                                                                        rate.courier_code !==
                                                                            'internal'
                                                                    "
                                                                    style="
                                                                        font-size: 10px;
                                                                        background: #fef9c3;
                                                                        color: #854d0e;
                                                                        padding: 1px
                                                                            6px;
                                                                        border-radius: 999px;
                                                                        font-weight: 700;
                                                                    "
                                                                >
                                                                    ⭐ Termurah
                                                                </span>
                                                                <span
                                                                    v-if="
                                                                        insuranceActive &&
                                                                        rate.courier_code !==
                                                                            'internal'
                                                                    "
                                                                    style="
                                                                        font-size: 10px;
                                                                        background: #dcfce7;
                                                                        color: #15803d;
                                                                        padding: 1px
                                                                            6px;
                                                                        border-radius: 999px;
                                                                        font-weight: 700;
                                                                    "
                                                                >
                                                                    + Asuransi
                                                                </span>
                                                                <span
                                                                    v-if="
                                                                        rate.area_label
                                                                    "
                                                                    style="
                                                                        font-size: 10px;
                                                                        background: #eff6ff;
                                                                        color: #1d4ed8;
                                                                        padding: 1px
                                                                            6px;
                                                                        border-radius: 999px;
                                                                        font-weight: 700;
                                                                    "
                                                                >
                                                                    📍
                                                                    {{
                                                                        rate.area_label
                                                                    }}
                                                                </span>
                                                            </div>
                                                            <div
                                                                class="jp-payment-option-desc"
                                                            >
                                                                Estimasi
                                                                {{ rate.etd }}
                                                            </div>
                                                        </div>
                                                        <span
                                                            style="
                                                                font-size: var(
                                                                    --jp-text-sm
                                                                );
                                                                font-weight: var(
                                                                    --jp-fw-semibold
                                                                );
                                                                color: var(
                                                                    --jp-gray-700
                                                                );
                                                                white-space: nowrap;
                                                            "
                                                        >
                                                            {{
                                                                fmt(rate.price)
                                                            }}
                                                        </span>
                                                    </label>
                                                </div>
                                            </div>

                                            <!-- Empty / error -->
                                            <div
                                                v-else
                                                style="
                                                    padding: var(--jp-space-4);
                                                    background: var(
                                                        --jp-gray-50
                                                    );
                                                    border-radius: var(
                                                        --jp-radius-lg
                                                    );
                                                    font-size: var(
                                                        --jp-text-sm
                                                    );
                                                    color: var(--jp-gray-500);
                                                    text-align: center;
                                                "
                                            >
                                                <span
                                                    v-if="rateError"
                                                    style="color: #dc2626"
                                                >
                                                    <i
                                                        class="fa-solid fa-triangle-exclamation"
                                                    ></i>
                                                    {{ rateError }}
                                                </span>
                                                <span v-else>
                                                    {{
                                                        hasAddresses
                                                            ? 'Pilih alamat untuk melihat pilihan kurir.'
                                                            : 'Pilih kelurahan di atas untuk melihat pilihan kurir.'
                                                    }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                    <div
                                        class="jp-checkout-form-body jp-checkout-actions"
                                        style="
                                            padding-top: 0;
                                            display: flex;
                                            gap: var(--jp-space-3);
                                            flex-wrap: wrap;
                                        "
                                    >
                                        <button
                                            type="button"
                                            class="jp-btn jp-btn-ghost"
                                            @click="goPrev"
                                        >
                                            <i
                                                class="fa-solid fa-arrow-left"
                                            ></i>
                                            Kembali
                                        </button>
                                        <button
                                            type="button"
                                            class="jp-btn jp-btn-primary"
                                            style="flex: 1"
                                            :disabled="!validatePanel2()"
                                            @click="goNext"
                                        >
                                            Lanjut ke Pembayaran
                                            <i
                                                class="fa-solid fa-arrow-right"
                                            ></i>
                                        </button>
                                    </div>
                                </div>

                                <!-- Panel 3: Pembayaran -->
                                <div
                                    v-if="currentPanel === 3"
                                    class="jp-checkout-form-card"
                                >
                                    <div class="jp-checkout-form-header">
                                        <div
                                            class="jp-checkout-form-step-num"
                                            aria-hidden="true"
                                        >
                                            3
                                        </div>
                                        <h2 class="jp-checkout-form-title">
                                            Metode Pembayaran
                                        </h2>
                                    </div>
                                    <div
                                        class="jp-checkout-form-body"
                                        style="
                                            display: flex;
                                            flex-direction: column;
                                            gap: var(--jp-space-5);
                                        "
                                    >
                                        <!-- Payment Type Toggle -->
                                        <div>
                                            <p
                                                class="jp-form-label"
                                                style="
                                                    margin-bottom: var(
                                                        --jp-space-2
                                                    );
                                                "
                                            >
                                                Pilih Metode Pembayaran
                                            </p>
                                            <div
                                                style="
                                                    display: flex;
                                                    flex-direction: column;
                                                    gap: var(--jp-space-2);
                                                "
                                            >
                                                <!-- Transfer Bank -->
                                                <label
                                                    :style="[
                                                        'display:flex;align-items:center;gap:var(--jp-space-3);padding:14px 16px;border-radius:var(--jp-radius-lg);cursor:pointer;transition:all .15s;flex-wrap:wrap;',
                                                        paymentType ===
                                                        'bank_transfer'
                                                            ? 'background:#eff6ff;border:2px solid var(--jp-primary);'
                                                            : 'background:var(--jp-bg-surface);border:2px solid var(--jp-gray-200);',
                                                    ]"
                                                >
                                                    <input
                                                        type="radio"
                                                        name="payment_type"
                                                        value="bank_transfer"
                                                        v-model="paymentType"
                                                        style="
                                                            width: 16px;
                                                            height: 16px;
                                                            accent-color: var(
                                                                --jp-primary
                                                            );
                                                            flex-shrink: 0;
                                                        "
                                                    />
                                                    <i
                                                        class="fa-solid fa-building-columns"
                                                        style="
                                                            color: var(
                                                                --jp-primary
                                                            );
                                                            font-size: 18px;
                                                            flex-shrink: 0;
                                                        "
                                                    ></i>
                                                    <div style="flex: 1">
                                                        <div
                                                            style="
                                                                font-size: var(
                                                                    --jp-text-sm
                                                                );
                                                                font-weight: var(
                                                                    --jp-fw-bold
                                                                );
                                                                color: var(
                                                                    --jp-gray-800
                                                                );
                                                            "
                                                        >
                                                            Transfer Bank Manual
                                                        </div>
                                                        <div
                                                            style="
                                                                font-size: var(
                                                                    --jp-text-xs
                                                                );
                                                                color: var(
                                                                    --jp-gray-500
                                                                );
                                                                margin-top: 1px;
                                                            "
                                                        >
                                                            Upload bukti
                                                            transfer,
                                                            dikonfirmasi oleh
                                                            admin
                                                        </div>
                                                    </div>
                                                </label>
                                                <!-- Midtrans -->
                                                <label
                                                    v-if="
                                                        paymentGateways.midtrans
                                                    "
                                                    :style="[
                                                        'display:flex;align-items:center;gap:var(--jp-space-3);padding:14px 16px;border-radius:var(--jp-radius-lg);cursor:pointer;transition:all .15s;flex-wrap:wrap;',
                                                        paymentType ===
                                                        'midtrans'
                                                            ? 'background:#f0fdf4;border:2px solid #22c55e;'
                                                            : 'background:var(--jp-bg-surface);border:2px solid var(--jp-gray-200);',
                                                    ]"
                                                >
                                                    <input
                                                        type="radio"
                                                        name="payment_type"
                                                        value="midtrans"
                                                        v-model="paymentType"
                                                        style="
                                                            width: 16px;
                                                            height: 16px;
                                                            accent-color: #22c55e;
                                                            flex-shrink: 0;
                                                        "
                                                    />
                                                    <i
                                                        class="fa-solid fa-credit-card"
                                                        style="
                                                            color: #22c55e;
                                                            font-size: 18px;
                                                            flex-shrink: 0;
                                                        "
                                                    ></i>
                                                    <div style="flex: 1">
                                                        <div
                                                            style="
                                                                font-size: var(
                                                                    --jp-text-sm
                                                                );
                                                                font-weight: var(
                                                                    --jp-fw-bold
                                                                );
                                                                color: var(
                                                                    --jp-gray-800
                                                                );
                                                            "
                                                        >
                                                            Bayar via Midtrans
                                                            <span
                                                                style="
                                                                    margin-left: 6px;
                                                                    font-size: 10px;
                                                                    background: #dcfce7;
                                                                    color: #15803d;
                                                                    padding: 1px
                                                                        8px;
                                                                    border-radius: 999px;
                                                                    font-weight: 700;
                                                                "
                                                                >Otomatis</span
                                                            >
                                                        </div>
                                                        <div
                                                            style="
                                                                font-size: var(
                                                                    --jp-text-xs
                                                                );
                                                                color: var(
                                                                    --jp-gray-500
                                                                );
                                                                margin-top: 1px;
                                                            "
                                                        >
                                                            VA, GoPay,
                                                            ShopeePay, QRIS,
                                                            Kartu Kredit, dll
                                                        </div>
                                                    </div>
                                                </label>
                                                <!-- Faspay Xpress: metode dipilih di halaman Faspay -->
                                                <label
                                                    v-if="
                                                        paymentGateways.faspay
                                                    "
                                                    :style="[
                                                        'display:flex;align-items:center;gap:var(--jp-space-3);padding:14px 16px;border-radius:var(--jp-radius-lg);cursor:pointer;transition:all .15s;flex-wrap:wrap;',
                                                        paymentType === 'faspay'
                                                            ? 'background:#eff6ff;border:2px solid var(--jp-primary);'
                                                            : 'background:var(--jp-bg-surface);border:2px solid var(--jp-gray-200);',
                                                    ]"
                                                >
                                                    <input
                                                        type="radio"
                                                        name="payment_type"
                                                        value="faspay"
                                                        v-model="paymentType"
                                                        style="
                                                            width: 16px;
                                                            height: 16px;
                                                            accent-color: var(
                                                                --jp-primary
                                                            );
                                                            flex-shrink: 0;
                                                        "
                                                    />
                                                    <i
                                                        class="fa-solid fa-wallet"
                                                        style="
                                                            color: var(
                                                                --jp-primary
                                                            );
                                                            font-size: 18px;
                                                            flex-shrink: 0;
                                                        "
                                                    ></i>
                                                    <div style="flex: 1">
                                                        <div
                                                            style="
                                                                font-size: var(
                                                                    --jp-text-sm
                                                                );
                                                                font-weight: var(
                                                                    --jp-fw-bold
                                                                );
                                                                color: var(
                                                                    --jp-gray-800
                                                                );
                                                            "
                                                        >
                                                            Bayar Online
                                                        </div>
                                                        <div
                                                            style="
                                                                font-size: var(
                                                                    --jp-text-xs
                                                                );
                                                                color: var(
                                                                    --jp-gray-500
                                                                );
                                                                margin-top: 1px;
                                                            "
                                                        >
                                                            Virtual Account,
                                                            e-wallet, QRIS,
                                                            minimarket
                                                        </div>
                                                    </div>
                                                </label>
                                            </div>
                                        </div>

                                        <!-- Bank Transfer section (tampil saat pilih bank_transfer) -->
                                        <template
                                            v-if="
                                                paymentType === 'bank_transfer'
                                            "
                                        >
                                            <div
                                                style="
                                                    background: var(
                                                        --jp-primary-subtle
                                                    );
                                                    border: 1px solid
                                                        var(
                                                            --jp-primary-200,
                                                            #bfdbfe
                                                        );
                                                    border-radius: var(
                                                        --jp-radius-lg
                                                    );
                                                    padding: var(--jp-space-4);
                                                    display: flex;
                                                    gap: var(--jp-space-3);
                                                    align-items: flex-start;
                                                "
                                            >
                                                <i
                                                    class="fa-solid fa-circle-info"
                                                    style="
                                                        color: var(
                                                            --jp-primary
                                                        );
                                                        margin-top: 2px;
                                                        flex-shrink: 0;
                                                    "
                                                ></i>
                                                <div
                                                    style="
                                                        font-size: var(
                                                            --jp-text-sm
                                                        );
                                                        color: var(
                                                            --jp-gray-700
                                                        );
                                                        line-height: var(
                                                            --jp-lh-relaxed
                                                        );
                                                    "
                                                >
                                                    Transfer ke salah satu
                                                    rekening di bawah, lalu
                                                    upload bukti pembayaran di
                                                    halaman detail pesanan.
                                                    Pesanan akan diproses
                                                    setelah pembayaran
                                                    dikonfirmasi.
                                                </div>
                                            </div>

                                            <!-- Selectable Bank Cards -->
                                            <div v-if="bankAccounts.length > 0">
                                                <p
                                                    class="jp-form-label"
                                                    style="
                                                        margin-bottom: var(
                                                            --jp-space-2
                                                        );
                                                    "
                                                >
                                                    Pilih Rekening Tujuan
                                                    Transfer
                                                </p>
                                                <div
                                                    style="
                                                        display: flex;
                                                        flex-direction: column;
                                                        gap: var(--jp-space-2);
                                                    "
                                                >
                                                    <label
                                                        v-for="bank in bankAccounts"
                                                        :key="
                                                            bank.account_number
                                                        "
                                                        :style="[
                                                            'display:flex;align-items:center;gap:var(--jp-space-3);padding:14px 16px;border-radius:var(--jp-radius-lg);cursor:pointer;transition:all .15s;flex-wrap:wrap;',
                                                            selectedBank?.account_number ===
                                                            bank.account_number
                                                                ? 'background:#eff6ff;border:2px solid var(--jp-primary);'
                                                                : 'background:var(--jp-bg-surface);border:2px solid var(--jp-gray-200);',
                                                        ]"
                                                    >
                                                        <input
                                                            type="radio"
                                                            name="bank_select"
                                                            :value="bank"
                                                            v-model="
                                                                selectedBank
                                                            "
                                                            style="
                                                                width: 16px;
                                                                height: 16px;
                                                                accent-color: var(
                                                                    --jp-primary
                                                                );
                                                                flex-shrink: 0;
                                                            "
                                                        />
                                                        <div
                                                            style="
                                                                flex: 1;
                                                                min-width: 0;
                                                            "
                                                        >
                                                            <div
                                                                style="
                                                                    display: flex;
                                                                    align-items: center;
                                                                    gap: var(
                                                                        --jp-space-2
                                                                    );
                                                                "
                                                            >
                                                                <span
                                                                    style="
                                                                        font-size: var(
                                                                            --jp-text-sm
                                                                        );
                                                                        font-weight: var(
                                                                            --jp-fw-bold
                                                                        );
                                                                        color: var(
                                                                            --jp-gray-800
                                                                        );
                                                                    "
                                                                    >{{
                                                                        bank.bank
                                                                    }}</span
                                                                >
                                                                <span
                                                                    style="
                                                                        font-size: var(
                                                                            --jp-text-sm
                                                                        );
                                                                        font-family: monospace;
                                                                        letter-spacing: 0.04em;
                                                                        color: var(
                                                                            --jp-gray-700
                                                                        );
                                                                    "
                                                                    >{{
                                                                        bank.account_number
                                                                    }}</span
                                                                >
                                                            </div>
                                                            <div
                                                                style="
                                                                    font-size: var(
                                                                        --jp-text-xs
                                                                    );
                                                                    color: var(
                                                                        --jp-gray-500
                                                                    );
                                                                    margin-top: 2px;
                                                                "
                                                            >
                                                                a.n.
                                                                {{
                                                                    bank.account_name
                                                                }}
                                                            </div>
                                                        </div>
                                                        <span
                                                            v-if="
                                                                selectedBank?.account_number ===
                                                                bank.account_number
                                                            "
                                                            style="
                                                                font-size: var(
                                                                    --jp-text-xs
                                                                );
                                                                font-weight: 600;
                                                                color: var(
                                                                    --jp-primary
                                                                );
                                                                background: #dbeafe;
                                                                padding: 2px
                                                                    10px;
                                                                border-radius: 999px;
                                                                flex-shrink: 0;
                                                            "
                                                            >Dipilih</span
                                                        >
                                                    </label>
                                                </div>
                                            </div>

                                            <!-- No bank accounts -->
                                            <div
                                                v-else
                                                style="
                                                    padding: var(--jp-space-4);
                                                    background: var(
                                                        --jp-gray-50
                                                    );
                                                    border-radius: var(
                                                        --jp-radius-lg
                                                    );
                                                    font-size: var(
                                                        --jp-text-sm
                                                    );
                                                    color: var(--jp-gray-500);
                                                    text-align: center;
                                                "
                                            >
                                                <i
                                                    class="fa-solid fa-building-columns"
                                                    style="
                                                        font-size: 1.5rem;
                                                        display: block;
                                                        margin-bottom: var(
                                                            --jp-space-2
                                                        );
                                                        color: var(
                                                            --jp-gray-300
                                                        );
                                                    "
                                                ></i>
                                                Informasi rekening belum
                                                tersedia. Hubungi kami via
                                                WhatsApp.
                                            </div>
                                        </template>

                                        <!-- Midtrans section: grouped accordion -->
                                        <template
                                            v-if="
                                                paymentType === 'midtrans' ||
                                                (paymentType === 'faspay' &&
                                                    faspayMethods.length > 0)
                                            "
                                        >
                                            <div>
                                                <p
                                                    class="jp-form-label"
                                                    style="
                                                        margin-bottom: var(
                                                            --jp-space-2
                                                        );
                                                    "
                                                >
                                                    Pilih Metode Pembayaran
                                                </p>
                                                <div
                                                    style="
                                                        display: flex;
                                                        flex-direction: column;
                                                        gap: var(--jp-space-2);
                                                    "
                                                >
                                                    <!-- Kartu Kredit — langsung tanpa dropdown -->
                                                    <label
                                                        v-if="showCreditCard"
                                                        :style="[
                                                            'display:flex;align-items:center;gap:var(--jp-space-3);padding:13px 16px;border-radius:var(--jp-radius-lg);cursor:pointer;transition:all .15s;',
                                                            selectedMidtransMethod ===
                                                            'credit_card'
                                                                ? 'background:#f0fdf4;border:2px solid #22c55e;'
                                                                : 'background:var(--jp-bg-surface);border:2px solid var(--jp-gray-200);',
                                                        ]"
                                                    >
                                                        <input
                                                            type="radio"
                                                            name="midtrans_method"
                                                            value="credit_card"
                                                            v-model="
                                                                selectedMidtransMethod
                                                            "
                                                            style="
                                                                width: 16px;
                                                                height: 16px;
                                                                accent-color: #22c55e;
                                                                flex-shrink: 0;
                                                            "
                                                        />
                                                        <i
                                                            class="fa-solid fa-credit-card"
                                                            style="
                                                                color: #22c55e;
                                                                font-size: 16px;
                                                                flex-shrink: 0;
                                                                width: 18px;
                                                                text-align: center;
                                                            "
                                                        ></i>
                                                        <span
                                                            style="
                                                                flex: 1;
                                                                font-size: var(
                                                                    --jp-text-sm
                                                                );
                                                                font-weight: var(
                                                                    --jp-fw-semibold
                                                                );
                                                                color: var(
                                                                    --jp-gray-800
                                                                );
                                                            "
                                                            >Kartu
                                                            Kredit/Debit</span
                                                        >
                                                        <span
                                                            v-if="
                                                                selectedMidtransMethod ===
                                                                'credit_card'
                                                            "
                                                            style="
                                                                font-size: var(
                                                                    --jp-text-xs
                                                                );
                                                                font-weight: 600;
                                                                color: #15803d;
                                                                background: #dcfce7;
                                                                padding: 2px
                                                                    10px;
                                                                border-radius: 999px;
                                                            "
                                                            >Dipilih</span
                                                        >
                                                    </label>

                                                    <!-- Grup-grup dengan dropdown -->
                                                    <div
                                                        v-for="grp in filteredMidtransGroups"
                                                        :key="grp.key"
                                                        :style="[
                                                            'border-radius:var(--jp-radius-lg);overflow:hidden;transition:all .15s;',
                                                            grp.methods.some(
                                                                (c) =>
                                                                    c ===
                                                                    selectedMidtransMethod,
                                                            )
                                                                ? 'border:2px solid #22c55e;'
                                                                : 'border:2px solid var(--jp-gray-200);',
                                                        ]"
                                                    >
                                                        <!-- Header grup -->
                                                        <button
                                                            type="button"
                                                            @click="
                                                                toggleMidtransGroup(
                                                                    grp.key,
                                                                )
                                                            "
                                                            style="
                                                                width: 100%;
                                                                display: flex;
                                                                align-items: center;
                                                                gap: var(
                                                                    --jp-space-3
                                                                );
                                                                padding: 13px
                                                                    16px;
                                                                background: var(
                                                                    --jp-bg-surface
                                                                );
                                                                border: none;
                                                                cursor: pointer;
                                                                text-align: left;
                                                            "
                                                        >
                                                            <i
                                                                :class="
                                                                    grp.icon
                                                                "
                                                                style="
                                                                    color: #22c55e;
                                                                    font-size: 16px;
                                                                    flex-shrink: 0;
                                                                    width: 18px;
                                                                    text-align: center;
                                                                "
                                                            ></i>
                                                            <div
                                                                style="
                                                                    flex: 1;
                                                                    min-width: 0;
                                                                "
                                                            >
                                                                <div
                                                                    style="
                                                                        font-size: var(
                                                                            --jp-text-sm
                                                                        );
                                                                        font-weight: var(
                                                                            --jp-fw-semibold
                                                                        );
                                                                        color: var(
                                                                            --jp-gray-800
                                                                        );
                                                                    "
                                                                >
                                                                    {{
                                                                        grp.label
                                                                    }}
                                                                </div>
                                                                <div
                                                                    v-if="
                                                                        grp.methods.some(
                                                                            (
                                                                                c,
                                                                            ) =>
                                                                                c ===
                                                                                selectedMidtransMethod,
                                                                        )
                                                                    "
                                                                    style="
                                                                        font-size: var(
                                                                            --jp-text-xs
                                                                        );
                                                                        color: #15803d;
                                                                        margin-top: 1px;
                                                                    "
                                                                >
                                                                    {{
                                                                        methodLabels[
                                                                            selectedMidtransMethod
                                                                        ]?.label
                                                                    }}
                                                                </div>
                                                                <div
                                                                    v-else
                                                                    style="
                                                                        font-size: var(
                                                                            --jp-text-xs
                                                                        );
                                                                        color: var(
                                                                            --jp-gray-400
                                                                        );
                                                                        margin-top: 1px;
                                                                    "
                                                                >
                                                                    Pilih metode
                                                                </div>
                                                            </div>
                                                            <span
                                                                v-if="
                                                                    grp.methods.some(
                                                                        (c) =>
                                                                            c ===
                                                                            selectedMidtransMethod,
                                                                    )
                                                                "
                                                                style="
                                                                    font-size: var(
                                                                        --jp-text-xs
                                                                    );
                                                                    font-weight: 600;
                                                                    color: #15803d;
                                                                    background: #dcfce7;
                                                                    padding: 2px
                                                                        10px;
                                                                    border-radius: 999px;
                                                                    flex-shrink: 0;
                                                                    margin-right: 4px;
                                                                "
                                                                >Dipilih</span
                                                            >
                                                            <i
                                                                :class="
                                                                    openMidtransGroup ===
                                                                    grp.key
                                                                        ? 'fa-solid fa-chevron-up'
                                                                        : 'fa-solid fa-chevron-down'
                                                                "
                                                                style="
                                                                    color: var(
                                                                        --jp-gray-400
                                                                    );
                                                                    font-size: 12px;
                                                                    flex-shrink: 0;
                                                                "
                                                            ></i>
                                                        </button>

                                                        <!-- Sub-metode -->
                                                        <div
                                                            v-if="
                                                                openMidtransGroup ===
                                                                grp.key
                                                            "
                                                            style="
                                                                border-top: 1px
                                                                    solid
                                                                    var(
                                                                        --jp-gray-100
                                                                    );
                                                                background: var(
                                                                    --jp-gray-50
                                                                );
                                                                padding: var(
                                                                        --jp-space-2
                                                                    )
                                                                    var(
                                                                        --jp-space-3
                                                                    );
                                                                display: flex;
                                                                flex-direction: column;
                                                                gap: 6px;
                                                            "
                                                        >
                                                            <template
                                                                v-for="code in grp.methods"
                                                                :key="code"
                                                            >
                                                                <!-- QRIS disabled jika > 10 jt -->
                                                                <div
                                                                    v-if="
                                                                        code ===
                                                                            'qris' &&
                                                                        qrisDisabledByLimit
                                                                    "
                                                                    style="
                                                                        display: flex;
                                                                        align-items: center;
                                                                        gap: var(
                                                                            --jp-space-3
                                                                        );
                                                                        padding: 10px
                                                                            12px;
                                                                        border-radius: var(
                                                                            --jp-radius-md
                                                                        );
                                                                        background: #fafafa;
                                                                        border: 1.5px
                                                                            solid
                                                                            #e5e7eb;
                                                                        opacity: 0.55;
                                                                        cursor: not-allowed;
                                                                    "
                                                                >
                                                                    <i
                                                                        class="fa-solid fa-qrcode"
                                                                        style="
                                                                            color: #9ca3af;
                                                                            font-size: 15px;
                                                                            flex-shrink: 0;
                                                                            width: 18px;
                                                                            text-align: center;
                                                                        "
                                                                    ></i>
                                                                    <div
                                                                        style="
                                                                            flex: 1;
                                                                        "
                                                                    >
                                                                        <div
                                                                            style="
                                                                                font-size: var(
                                                                                    --jp-text-sm
                                                                                );
                                                                                font-weight: var(
                                                                                    --jp-fw-medium
                                                                                );
                                                                                color: var(
                                                                                    --jp-gray-500
                                                                                );
                                                                            "
                                                                        >
                                                                            QRIS
                                                                        </div>
                                                                        <div
                                                                            style="
                                                                                font-size: var(
                                                                                    --jp-text-xs
                                                                                );
                                                                                color: #ef4444;
                                                                                margin-top: 1px;
                                                                            "
                                                                        >
                                                                            Tidak
                                                                            tersedia
                                                                            untuk
                                                                            transaksi
                                                                            > Rp
                                                                            10
                                                                            juta
                                                                            (batas
                                                                            BI)
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                                <label
                                                                    v-else
                                                                    :style="[
                                                                        'display:flex;align-items:center;gap:var(--jp-space-3);padding:10px 12px;border-radius:var(--jp-radius-md);cursor:pointer;transition:all .15s;',
                                                                        selectedMidtransMethod ===
                                                                        code
                                                                            ? 'background:#f0fdf4;border:1.5px solid #22c55e;'
                                                                            : 'background:#fff;border:1.5px solid #e5e7eb;',
                                                                    ]"
                                                                >
                                                                    <input
                                                                        type="radio"
                                                                        name="midtrans_method"
                                                                        :value="
                                                                            code
                                                                        "
                                                                        v-model="
                                                                            selectedMidtransMethod
                                                                        "
                                                                        style="
                                                                            width: 15px;
                                                                            height: 15px;
                                                                            accent-color: #22c55e;
                                                                            flex-shrink: 0;
                                                                        "
                                                                    />
                                                                    <i
                                                                        :class="
                                                                            methodLabels[
                                                                                code
                                                                            ]
                                                                                ?.icon
                                                                        "
                                                                        style="
                                                                            color: #22c55e;
                                                                            font-size: 14px;
                                                                            flex-shrink: 0;
                                                                            width: 16px;
                                                                            text-align: center;
                                                                        "
                                                                    ></i>
                                                                    <span
                                                                        style="
                                                                            font-size: var(
                                                                                --jp-text-sm
                                                                            );
                                                                            color: var(
                                                                                --jp-gray-800
                                                                            );
                                                                        "
                                                                        >{{
                                                                            methodLabels[
                                                                                code
                                                                            ]
                                                                                ?.label ??
                                                                            code
                                                                        }}</span
                                                                    >
                                                                </label>
                                                            </template>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Info keamanan -->
                                            <div
                                                style="
                                                    background: #f0fdf4;
                                                    border: 1px solid #bbf7d0;
                                                    border-radius: var(
                                                        --jp-radius-lg
                                                    );
                                                    padding: var(--jp-space-3)
                                                        var(--jp-space-4);
                                                    display: flex;
                                                    gap: var(--jp-space-3);
                                                    align-items: flex-start;
                                                "
                                            >
                                                <i
                                                    class="fa-solid fa-shield-halved"
                                                    style="
                                                        color: #16a34a;
                                                        margin-top: 1px;
                                                        flex-shrink: 0;
                                                        font-size: 12px;
                                                    "
                                                ></i>
                                                <span
                                                    style="
                                                        font-size: var(
                                                            --jp-text-xs
                                                        );
                                                        color: #15803d;
                                                    "
                                                    >Pembayaran aman &
                                                    terenkripsi via
                                                    {{
                                                        isFaspayPicker
                                                            ? 'Faspay'
                                                            : 'Midtrans'
                                                    }}. Konfirmasi otomatis
                                                    tanpa perlu upload
                                                    bukti.</span
                                                >
                                            </div>
                                        </template>

                                        <!-- Voucher — hanya bisa input di panel ini -->
                                        <div
                                            style="
                                                border: 1px solid
                                                    var(--jp-gray-200);
                                                border-radius: var(
                                                    --jp-radius-lg
                                                );
                                                overflow: hidden;
                                            "
                                        >
                                            <div
                                                style="
                                                    padding: 12px 16px;
                                                    background: var(
                                                        --jp-gray-50
                                                    );
                                                    border-bottom: 1px solid
                                                        var(--jp-gray-100);
                                                    display: flex;
                                                    align-items: center;
                                                    justify-content: space-between;
                                                "
                                            >
                                                <p
                                                    style="
                                                        font-size: var(
                                                            --jp-text-sm
                                                        );
                                                        font-weight: var(
                                                            --jp-fw-semibold
                                                        );
                                                        color: var(
                                                            --jp-gray-700
                                                        );
                                                        margin: 0;
                                                        display: flex;
                                                        align-items: center;
                                                        gap: 6px;
                                                    "
                                                >
                                                    <i
                                                        class="fa-solid fa-ticket"
                                                        style="
                                                            color: var(
                                                                --jp-primary
                                                            );
                                                        "
                                                    ></i>
                                                    Voucher
                                                </p>
                                                <button
                                                    type="button"
                                                    @click="
                                                        showVoucherModal = true
                                                    "
                                                    style="
                                                        font-size: var(
                                                            --jp-text-xs
                                                        );
                                                        color: var(
                                                            --jp-primary
                                                        );
                                                        background: none;
                                                        border: none;
                                                        cursor: pointer;
                                                        font-weight: 700;
                                                        padding: 0;
                                                    "
                                                >
                                                    {{
                                                        productVoucher ||
                                                        shippingVoucher
                                                            ? 'Ubah Voucher'
                                                            : 'Pilih Voucher'
                                                    }}
                                                </button>
                                            </div>
                                            <div style="padding: 12px 16px">
                                                <div
                                                    v-if="
                                                        productVoucher ||
                                                        shippingVoucher
                                                    "
                                                    style="
                                                        display: flex;
                                                        flex-direction: column;
                                                        gap: var(--jp-space-2);
                                                    "
                                                >
                                                    <div
                                                        v-if="productVoucher"
                                                        style="
                                                            display: flex;
                                                            align-items: center;
                                                            justify-content: space-between;
                                                            background: #f0fdf4;
                                                            border: 1px solid
                                                                #bbf7d0;
                                                            border-radius: 8px;
                                                            padding: 8px 12px;
                                                        "
                                                    >
                                                        <div
                                                            style="min-width: 0"
                                                        >
                                                            <span
                                                                style="
                                                                    font-size: 10px;
                                                                    background: #dcfce7;
                                                                    color: #15803d;
                                                                    padding: 1px
                                                                        7px;
                                                                    border-radius: 999px;
                                                                    font-weight: 700;
                                                                    margin-right: 4px;
                                                                "
                                                                >Diskon</span
                                                            >
                                                            <span
                                                                style="
                                                                    font-size: var(
                                                                        --jp-text-sm
                                                                    );
                                                                    font-weight: 700;
                                                                    color: #15803d;
                                                                    font-family: monospace;
                                                                "
                                                                >{{
                                                                    productVoucher.code
                                                                }}</span
                                                            >
                                                            <div
                                                                style="
                                                                    font-size: var(
                                                                        --jp-text-xs
                                                                    );
                                                                    color: #16a34a;
                                                                    margin-top: 2px;
                                                                "
                                                            >
                                                                -{{
                                                                    fmt(
                                                                        productVoucher.discount,
                                                                    )
                                                                }}
                                                            </div>
                                                        </div>
                                                        <button
                                                            type="button"
                                                            @click="
                                                                removeProductVoucher
                                                            "
                                                            style="
                                                                color: #9ca3af;
                                                                background: none;
                                                                border: none;
                                                                cursor: pointer;
                                                                font-size: 18px;
                                                                padding: 0;
                                                            "
                                                            aria-label="Hapus voucher diskon"
                                                        >
                                                            ×
                                                        </button>
                                                    </div>
                                                    <div
                                                        v-if="shippingVoucher"
                                                        style="
                                                            display: flex;
                                                            align-items: center;
                                                            justify-content: space-between;
                                                            background: #f0fdf4;
                                                            border: 1px solid
                                                                #bbf7d0;
                                                            border-radius: 8px;
                                                            padding: 8px 12px;
                                                        "
                                                    >
                                                        <div
                                                            style="min-width: 0"
                                                        >
                                                            <span
                                                                style="
                                                                    font-size: 10px;
                                                                    background: #dcfce7;
                                                                    color: #15803d;
                                                                    padding: 1px
                                                                        7px;
                                                                    border-radius: 999px;
                                                                    font-weight: 700;
                                                                    margin-right: 4px;
                                                                "
                                                            >
                                                                {{
                                                                    shippingDiscount >=
                                                                        (selectedRate?.price ??
                                                                            0) &&
                                                                    shippingDiscount >
                                                                        0
                                                                        ? 'Gratis Ongkir'
                                                                        : 'Diskon Ongkir'
                                                                }}
                                                            </span>
                                                            <span
                                                                style="
                                                                    font-size: var(
                                                                        --jp-text-sm
                                                                    );
                                                                    font-weight: 700;
                                                                    color: #15803d;
                                                                    font-family: monospace;
                                                                "
                                                                >{{
                                                                    shippingVoucher.code
                                                                }}</span
                                                            >
                                                            <div
                                                                v-if="
                                                                    shippingDiscount >
                                                                    0
                                                                "
                                                                style="
                                                                    font-size: var(
                                                                        --jp-text-xs
                                                                    );
                                                                    color: #16a34a;
                                                                    margin-top: 2px;
                                                                "
                                                            >
                                                                -{{
                                                                    fmt(
                                                                        shippingDiscount,
                                                                    )
                                                                }}
                                                            </div>
                                                        </div>
                                                        <button
                                                            type="button"
                                                            @click="
                                                                removeShippingVoucher
                                                            "
                                                            style="
                                                                color: #9ca3af;
                                                                background: none;
                                                                border: none;
                                                                cursor: pointer;
                                                                font-size: 18px;
                                                                padding: 0;
                                                            "
                                                            aria-label="Hapus voucher ongkir"
                                                        >
                                                            ×
                                                        </button>
                                                    </div>
                                                </div>
                                                <button
                                                    v-else
                                                    type="button"
                                                    @click="
                                                        showVoucherModal = true
                                                    "
                                                    style="
                                                        width: 100%;
                                                        padding: 10px;
                                                        text-align: center;
                                                        background: transparent;
                                                        border: 1px dashed
                                                            var(--jp-gray-300);
                                                        border-radius: 8px;
                                                        cursor: pointer;
                                                        font-size: var(
                                                            --jp-text-xs
                                                        );
                                                        color: var(
                                                            --jp-gray-500
                                                        );
                                                        font-weight: 600;
                                                        transition: all 0.15s;
                                                    "
                                                    onmouseover="
                                                        this.style.borderColor =
                                                            'var(--jp-primary)';
                                                        this.style.color =
                                                            'var(--jp-primary)';
                                                    "
                                                    onmouseout="
                                                        this.style.borderColor =
                                                            'var(--jp-gray-300)';
                                                        this.style.color =
                                                            'var(--jp-gray-500)';
                                                    "
                                                >
                                                    <i
                                                        class="fa-solid fa-plus"
                                                        style="
                                                            margin-right: 4px;
                                                        "
                                                    ></i>
                                                    Tambah Kode Voucher
                                                </button>
                                            </div>
                                        </div>

                                        <!-- Order Notes -->
                                        <div
                                            class="jp-form-group"
                                            style="margin: 0"
                                        >
                                            <label
                                                class="jp-form-label"
                                                for="orderNote"
                                                >Catatan Pesanan
                                                <span
                                                    style="
                                                        color: var(
                                                            --jp-gray-400
                                                        );
                                                        font-weight: 400;
                                                    "
                                                    >(Opsional)</span
                                                ></label
                                            >
                                            <textarea
                                                id="orderNote"
                                                class="jp-form-control"
                                                rows="3"
                                                v-model="orderNote"
                                                placeholder="Instruksi khusus, warna preferensi, atau informasi tambahan..."
                                            ></textarea>
                                        </div>

                                        <!-- Error -->
                                        <div
                                            v-if="submitError"
                                            style="
                                                padding: var(--jp-space-3)
                                                    var(--jp-space-4);
                                                background: #fef2f2;
                                                border: 1px solid #fecaca;
                                                border-radius: var(
                                                    --jp-radius-lg
                                                );
                                                font-size: var(--jp-text-sm);
                                                color: #dc2626;
                                                display: flex;
                                                gap: var(--jp-space-2);
                                                align-items: flex-start;
                                            "
                                        >
                                            <i
                                                class="fa-solid fa-triangle-exclamation"
                                                style="
                                                    margin-top: 2px;
                                                    flex-shrink: 0;
                                                "
                                            ></i>
                                            <span>{{ submitError }}</span>
                                        </div>

                                        <!-- Terms -->
                                        <div
                                            style="
                                                display: flex;
                                                align-items: flex-start;
                                                gap: var(--jp-space-3);
                                                padding: var(--jp-space-4);
                                                background: var(
                                                    --jp-bg-surface
                                                );
                                                border-radius: var(
                                                    --jp-radius-lg
                                                );
                                                border: 1px solid
                                                    var(--jp-gray-100);
                                            "
                                        >
                                            <input
                                                type="checkbox"
                                                id="agreeTerms"
                                                v-model="agreeTerms"
                                                required
                                                style="
                                                    width: 18px;
                                                    height: 18px;
                                                    margin-top: 2px;
                                                    flex-shrink: 0;
                                                    cursor: pointer;
                                                    accent-color: var(
                                                        --jp-primary
                                                    );
                                                "
                                            />
                                            <label
                                                for="agreeTerms"
                                                style="
                                                    font-size: var(
                                                        --jp-text-sm
                                                    );
                                                    color: var(--jp-gray-600);
                                                    cursor: pointer;
                                                    line-height: var(
                                                        --jp-lh-relaxed
                                                    );
                                                "
                                            >
                                                Saya menyetujui
                                                <a
                                                    href="#"
                                                    style="
                                                        color: var(
                                                            --jp-primary
                                                        );
                                                    "
                                                    >Syarat &amp; Ketentuan</a
                                                >
                                                dan
                                                <a
                                                    href="#"
                                                    style="
                                                        color: var(
                                                            --jp-primary
                                                        );
                                                    "
                                                    >Kebijakan Privasi</a
                                                >
                                                Jaya PC. Saya memahami bahwa
                                                pesanan yang sudah dibayar tidak
                                                dapat dibatalkan.
                                            </label>
                                        </div>
                                    </div>
                                    <div
                                        class="jp-checkout-form-body jp-checkout-actions"
                                        style="
                                            padding-top: 0;
                                            display: flex;
                                            gap: var(--jp-space-3);
                                            flex-wrap: wrap;
                                        "
                                    >
                                        <button
                                            type="button"
                                            class="jp-btn jp-btn-ghost"
                                            @click="goPrev"
                                        >
                                            <i
                                                class="fa-solid fa-arrow-left"
                                            ></i>
                                            Kembali
                                        </button>
                                        <button
                                            type="submit"
                                            class="jp-btn jp-btn-accent jp-btn-lg"
                                            style="flex: 1"
                                            :disabled="
                                                !agreeTerms || submitting
                                            "
                                        >
                                            <i
                                                class="fa-solid fa-lock"
                                                aria-hidden="true"
                                            ></i>
                                            {{
                                                submitting
                                                    ? 'Memproses...'
                                                    : 'Konfirmasi & Buat Pesanan'
                                            }}
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>

                        <!-- Order Summary -->
                        <div>
                            <div class="jp-order-summary">
                                <div class="jp-order-summary-header">
                                    <h2 class="jp-order-summary-title">
                                        Ringkasan Pesanan
                                    </h2>
                                </div>

                                <div
                                    class="jp-order-summary-body"
                                    aria-live="polite"
                                >
                                    <div
                                        v-for="item in items"
                                        :key="item.sku_id"
                                        class="jp-summary-row"
                                        style="
                                            align-items: flex-start;
                                            gap: var(--jp-space-3);
                                        "
                                    >
                                        <div style="flex: 1; min-width: 0">
                                            <div
                                                style="
                                                    font-size: var(
                                                        --jp-text-sm
                                                    );
                                                    font-weight: var(
                                                        --jp-fw-medium
                                                    );
                                                    color: var(--jp-gray-800);
                                                    line-height: var(
                                                        --jp-lh-snug
                                                    );
                                                "
                                            >
                                                {{ item.name }}
                                            </div>
                                            <div
                                                v-if="
                                                    skuLabel(
                                                        item.id,
                                                        item.sku_id,
                                                    )
                                                "
                                                style="
                                                    font-size: var(
                                                        --jp-text-xs
                                                    );
                                                    color: var(--jp-primary);
                                                    margin-top: 2px;
                                                    display: flex;
                                                    align-items: center;
                                                    gap: 3px;
                                                    font-weight: 500;
                                                "
                                            >
                                                <i
                                                    class="fa-solid fa-tag"
                                                    style="font-size: 9px"
                                                ></i>
                                                {{
                                                    skuLabel(
                                                        item.id,
                                                        item.sku_id,
                                                    )
                                                }}
                                            </div>
                                            <div
                                                style="
                                                    font-size: var(
                                                        --jp-text-xs
                                                    );
                                                    color: var(--jp-gray-400);
                                                    margin-top: 1px;
                                                "
                                            >
                                                Qty: {{ item.qty }}
                                            </div>
                                        </div>
                                        <div
                                            style="
                                                text-align: right;
                                                flex-shrink: 0;
                                            "
                                        >
                                            <span
                                                class="jp-summary-value"
                                                :style="
                                                    skuOriginalPrice(
                                                        item.id,
                                                        item.sku_id,
                                                    )
                                                        ? 'color:var(--jp-danger,#dc2626);'
                                                        : ''
                                                "
                                                >{{
                                                    fmt(item.price * item.qty)
                                                }}</span
                                            >
                                            <span
                                                v-if="
                                                    skuOriginalPrice(
                                                        item.id,
                                                        item.sku_id,
                                                    )
                                                "
                                                style="
                                                    display: block;
                                                    font-size: var(
                                                        --jp-text-xs
                                                    );
                                                    color: var(--jp-gray-400);
                                                    text-decoration: line-through;
                                                "
                                                >{{
                                                    fmt(
                                                        skuOriginalPrice(
                                                            item.id,
                                                            item.sku_id,
                                                        )! * item.qty,
                                                    )
                                                }}</span
                                            >
                                        </div>
                                    </div>
                                </div>

                                <div
                                    class="jp-order-summary-body"
                                    style="padding-top: 0"
                                >
                                    <hr
                                        class="jp-summary-divider"
                                        style="margin-top: 0"
                                    />

                                    <!-- Voucher (ringkasan saja — input hanya di panel 3) -->
                                    <div
                                        v-if="productVoucher || shippingVoucher"
                                        style="margin-bottom: var(--jp-space-4)"
                                    >
                                        <p
                                            style="
                                                font-size: var(--jp-text-xs);
                                                font-weight: var(
                                                    --jp-fw-semibold
                                                );
                                                color: var(--jp-gray-500);
                                                text-transform: uppercase;
                                                letter-spacing: 0.05em;
                                                margin: 0 0 var(--jp-space-2);
                                            "
                                        >
                                            Voucher Dipakai
                                        </p>
                                        <div
                                            style="
                                                display: flex;
                                                flex-direction: column;
                                                gap: var(--jp-space-2);
                                            "
                                        >
                                            <div
                                                v-if="productVoucher"
                                                style="
                                                    display: flex;
                                                    align-items: center;
                                                    gap: 8px;
                                                    background: #f0fdf4;
                                                    border: 1px solid #bbf7d0;
                                                    border-radius: 8px;
                                                    padding: 8px 12px;
                                                "
                                            >
                                                <span
                                                    style="
                                                        font-size: 10px;
                                                        background: #dcfce7;
                                                        color: #15803d;
                                                        padding: 1px 7px;
                                                        border-radius: 999px;
                                                        font-weight: 700;
                                                        flex-shrink: 0;
                                                    "
                                                    >Diskon</span
                                                >
                                                <span
                                                    style="
                                                        font-size: var(
                                                            --jp-text-sm
                                                        );
                                                        font-weight: 700;
                                                        color: #15803d;
                                                        font-family: monospace;
                                                    "
                                                    >{{
                                                        productVoucher.code
                                                    }}</span
                                                >
                                                <span
                                                    style="
                                                        font-size: var(
                                                            --jp-text-xs
                                                        );
                                                        color: #16a34a;
                                                        margin-left: auto;
                                                    "
                                                    >-{{
                                                        fmt(
                                                            productVoucher.discount,
                                                        )
                                                    }}</span
                                                >
                                            </div>
                                            <div
                                                v-if="shippingVoucher"
                                                style="
                                                    display: flex;
                                                    align-items: center;
                                                    gap: 8px;
                                                    background: #f0fdf4;
                                                    border: 1px solid #bbf7d0;
                                                    border-radius: 8px;
                                                    padding: 8px 12px;
                                                "
                                            >
                                                <span
                                                    style="
                                                        font-size: 10px;
                                                        background: #dcfce7;
                                                        color: #15803d;
                                                        padding: 1px 7px;
                                                        border-radius: 999px;
                                                        font-weight: 700;
                                                        flex-shrink: 0;
                                                    "
                                                    >Ongkir</span
                                                >
                                                <span
                                                    style="
                                                        font-size: var(
                                                            --jp-text-sm
                                                        );
                                                        font-weight: 700;
                                                        color: #15803d;
                                                        font-family: monospace;
                                                    "
                                                    >{{
                                                        shippingVoucher.code
                                                    }}</span
                                                >
                                                <span
                                                    style="
                                                        font-size: var(
                                                            --jp-text-xs
                                                        );
                                                        color: #16a34a;
                                                        margin-left: auto;
                                                    "
                                                    >GRATIS</span
                                                >
                                            </div>
                                        </div>
                                    </div>

                                    <div class="jp-summary-row">
                                        <span class="jp-summary-label"
                                            >Subtotal</span
                                        >
                                        <span class="jp-summary-value">{{
                                            fmt(totalPrice)
                                        }}</span>
                                    </div>
                                    <div
                                        v-if="productDiscount > 0"
                                        class="jp-summary-row"
                                    >
                                        <span class="jp-summary-label">
                                            Diskon Voucher
                                            <span
                                                style="
                                                    font-size: 10px;
                                                    display: block;
                                                    font-family: monospace;
                                                    color: var(--jp-gray-400);
                                                "
                                                >{{
                                                    productVoucher?.code
                                                }}</span
                                            >
                                        </span>
                                        <span class="jp-summary-value discount"
                                            >-{{ fmt(productDiscount) }}</span
                                        >
                                    </div>
                                    <div class="jp-summary-row">
                                        <span class="jp-summary-label">
                                            Ongkos Kirim
                                            <span
                                                v-if="shippingVoucher"
                                                style="
                                                    font-size: 10px;
                                                    display: block;
                                                    font-family: monospace;
                                                    color: #16a34a;
                                                "
                                                >{{
                                                    shippingVoucher.code
                                                }}</span
                                            >
                                        </span>
                                        <span class="jp-summary-value">
                                            <template v-if="isFreeShipping">
                                                <template v-if="selectedRate">
                                                    <span
                                                        style="
                                                            text-decoration: line-through;
                                                            color: var(
                                                                --jp-gray-400
                                                            );
                                                            font-size: var(
                                                                --jp-text-xs
                                                            );
                                                            margin-right: 8px;
                                                        "
                                                        >{{
                                                            fmt(
                                                                selectedRate.price,
                                                            )
                                                        }}</span
                                                    >
                                                </template>
                                                <span
                                                    style="
                                                        color: var(
                                                            --jp-success
                                                        );
                                                        font-weight: 700;
                                                    "
                                                    >GRATIS</span
                                                >
                                            </template>
                                            <template v-else>
                                                {{
                                                    selectedRate
                                                        ? fmt(shippingCost)
                                                        : '-'
                                                }}
                                            </template>
                                        </span>
                                    </div>

                                    <div
                                        v-if="
                                            currentPanel === 3 &&
                                            (serviceFee ?? 0) > 0
                                        "
                                        class="jp-summary-row"
                                    >
                                        <span class="jp-summary-label"
                                            >Biaya Layanan</span
                                        >
                                        <span class="jp-summary-value">{{
                                            fmt(serviceFee)
                                        }}</span>
                                    </div>

                                    <hr class="jp-summary-divider" />

                                    <div class="jp-summary-total-row">
                                        <span class="jp-summary-total-label"
                                            >Total</span
                                        >
                                        <span class="jp-summary-total-price">{{
                                            fmt(grandTotal)
                                        }}</span>
                                    </div>
                                </div>

                                <!-- Trust -->
                                <div
                                    class="jp-order-summary-body"
                                    style="padding-top: 0"
                                >
                                    <div class="jp-summary-trust">
                                        <div class="jp-summary-trust-item">
                                            <i
                                                class="fa-solid fa-lock"
                                                aria-hidden="true"
                                            ></i>
                                            Pembayaran 100% aman
                                        </div>
                                        <div class="jp-summary-trust-item">
                                            <i
                                                class="fa-solid fa-shield-halved"
                                                aria-hidden="true"
                                            ></i>
                                            Garansi resmi distributor
                                        </div>
                                        <div class="jp-summary-trust-item">
                                            <i
                                                class="fa-brands fa-whatsapp"
                                                aria-hidden="true"
                                            ></i>
                                            Support via WhatsApp
                                        </div>
                                    </div>
                                </div>

                                <div class="jp-order-summary-footer">
                                    <div
                                        style="
                                            margin-top: var(--jp-space-2);
                                            text-align: center;
                                        "
                                    >
                                        <a
                                            :href="waLink()"
                                            class="jp-btn jp-btn-wa jp-btn-sm jp-btn-block"
                                            target="_blank"
                                            rel="noopener"
                                        >
                                            <i
                                                class="fa-brands fa-whatsapp"
                                                aria-hidden="true"
                                            ></i>
                                            Chat WhatsApp Support
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </main>

        <!-- Voucher Modal -->
        <VoucherModal
            :show="showVoucherModal"
            :subtotal="totalPrice"
            :cart-items="cartItemsPayload"
            :shipping-cost="selectedRate?.price"
            @close="showVoucherModal = false"
        />
    </LandingLayout>
</template>
