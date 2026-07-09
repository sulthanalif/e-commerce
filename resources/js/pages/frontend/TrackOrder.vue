<script setup lang="ts">
import LandingLayout from '@/layouts/LandingLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

interface OrderItemData {
    id: string;
    quantity: number;
    price_at_purchase: number;
    product_sku?: {
        id: string;
        sku?: string;
        price?: number;
    };
}

interface AddressData {
    recipient_name?: string;
    phone?: string;
    address_line?: string;
    city?: string;
    province?: string;
    postal_code?: string;
}

interface OrderData {
    id: string;
    order_number: string;
    status: string;
    payment_method?: string;
    tracking_number?: string;
    total_product_price: number;
    shipping_cost: number;
    grand_total: number;
    created_at: string;
    items: OrderItemData[];
    address?: AddressData;
}

const props = defineProps<{
    order?: OrderData | null;
    error?: string | null;
    query?: string;
}>();

const orderNumber = ref(props.query ?? '');
const loading = ref(false);

const search = () => {
    if (!orderNumber.value.trim()) return;
    loading.value = true;
    router.get(
        '/track-order',
        { order_number: orderNumber.value.trim() },
        {
            preserveState: false,
            onFinish: () => {
                loading.value = false;
            },
        },
    );
};

const fmt = (p: number) => 'Rp ' + p.toLocaleString('id-ID');

const statusMap: Record<
    string,
    { label: string; color: string; icon: string }
> = {
    pending: {
        label: 'Menunggu Pembayaran',
        color: 'var(--jp-warning)',
        icon: 'fa-solid fa-clock',
    },
    paid: {
        label: 'Pembayaran Diterima',
        color: 'var(--jp-info)',
        icon: 'fa-solid fa-circle-check',
    },
    processing: {
        label: 'Sedang Diproses',
        color: 'var(--jp-primary)',
        icon: 'fa-solid fa-gear',
    },
    shipped: {
        label: 'Dalam Pengiriman',
        color: 'var(--jp-info)',
        icon: 'fa-solid fa-truck-fast',
    },
    delivered: {
        label: 'Terkirim',
        color: 'var(--jp-success)',
        icon: 'fa-solid fa-circle-check',
    },
    cancelled: {
        label: 'Dibatalkan',
        color: 'var(--jp-danger)',
        icon: 'fa-solid fa-circle-xmark',
    },
};

const statusSteps = ['pending', 'paid', 'processing', 'shipped', 'delivered'];

const getStatus = (s: string) =>
    statusMap[s] ?? {
        label: s,
        color: 'var(--jp-gray-500)',
        icon: 'fa-solid fa-circle',
    };

const stepIndex = (s: string) => statusSteps.indexOf(s);

const fmtDate = (d: string) =>
    new Date(d).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
</script>

<template>
    <LandingLayout>
        <Head>
            <title>Lacak Pesanan — Jaya PC Jakarta</title>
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
                            Lacak Pesanan
                        </li>
                    </ol>
                </div>
            </div>

            <!-- Page Header -->
            <div class="jp-shop-header">
                <div class="jp-container">
                    <h1 class="jp-shop-page-title">
                        <i
                            class="fa-solid fa-truck-fast"
                            aria-hidden="true"
                            style="
                                color: var(--jp-primary);
                                margin-right: 0.5rem;
                            "
                        ></i>
                        Lacak Pesanan
                    </h1>
                    <p class="jp-shop-page-desc">
                        Masukkan nomor pesananmu untuk melihat status pengiriman
                    </p>
                </div>
            </div>

            <section
                class="jp-section jp-section-sm"
                aria-label="Lacak pesanan"
            >
                <div class="jp-container">
                    <div style="max-width: 700px; margin: 0 auto">
                        <!-- Search Form -->
                        <div
                            style="
                                background: var(--jp-bg-surface);
                                border-radius: var(--jp-radius-2xl);
                                border: var(--jp-border-width) solid
                                    var(--jp-border-color);
                                padding: var(--jp-space-8);
                                margin-bottom: var(--jp-space-8);
                            "
                        >
                            <label
                                for="jpOrderNumber"
                                style="
                                    display: block;
                                    font-weight: var(--jp-fw-semibold);
                                    margin-bottom: var(--jp-space-3);
                                    color: var(--jp-gray-700);
                                "
                            >
                                <i
                                    class="fa-solid fa-hashtag"
                                    style="color: var(--jp-primary)"
                                ></i>
                                Nomor Pesanan
                            </label>
                            <div style="display: flex; gap: 0.75rem">
                                <input
                                    id="jpOrderNumber"
                                    v-model="orderNumber"
                                    type="text"
                                    class="jp-form-control"
                                    placeholder="Contoh: JPO-20250101-0001"
                                    autocomplete="off"
                                    style="flex: 1"
                                    @keydown.enter="search"
                                />
                                <button
                                    class="jp-btn jp-btn-primary"
                                    type="button"
                                    :disabled="loading || !orderNumber.trim()"
                                    @click="search"
                                >
                                    <i
                                        :class="
                                            loading
                                                ? 'fa-solid fa-spinner fa-spin'
                                                : 'fa-solid fa-magnifying-glass'
                                        "
                                    ></i>
                                    {{ loading ? 'Mencari...' : 'Lacak' }}
                                </button>
                            </div>
                            <p
                                style="
                                    font-size: var(--jp-text-xs);
                                    color: var(--jp-gray-400);
                                    margin-top: var(--jp-space-2);
                                    margin-bottom: 0;
                                "
                            >
                                Nomor pesanan dapat ditemukan di email
                                konfirmasi pembelianmu.
                            </p>
                        </div>

                        <!-- Error -->
                        <div
                            v-if="error"
                            style="
                                background: #fef2f2;
                                border: 1px solid #fca5a5;
                                border-radius: var(--jp-radius-xl);
                                padding: var(--jp-space-5);
                                margin-bottom: var(--jp-space-6);
                                display: flex;
                                align-items: flex-start;
                                gap: var(--jp-space-3);
                            "
                            role="alert"
                        >
                            <i
                                class="fa-solid fa-triangle-exclamation"
                                style="
                                    color: var(--jp-danger);
                                    margin-top: 2px;
                                    flex-shrink: 0;
                                "
                            ></i>
                            <div>
                                <div
                                    style="
                                        font-weight: var(--jp-fw-semibold);
                                        color: var(--jp-danger);
                                        margin-bottom: 0.25rem;
                                    "
                                >
                                    Pesanan Tidak Ditemukan
                                </div>
                                <div
                                    style="
                                        color: var(--jp-gray-600);
                                        font-size: var(--jp-text-sm);
                                    "
                                >
                                    {{ error }}
                                </div>
                            </div>
                        </div>

                        <!-- Order Result -->
                        <template v-if="order">
                            <!-- Status Header -->
                            <div
                                style="
                                    background: var(--jp-bg-surface);
                                    border-radius: var(--jp-radius-2xl);
                                    border: var(--jp-border-width) solid
                                        var(--jp-border-color);
                                    overflow: hidden;
                                    margin-bottom: var(--jp-space-5);
                                "
                            >
                                <div
                                    style="
                                        padding: var(--jp-space-6);
                                        border-bottom: var(--jp-border-width)
                                            solid var(--jp-border-color);
                                    "
                                >
                                    <div
                                        style="
                                            display: flex;
                                            align-items: center;
                                            justify-content: space-between;
                                            flex-wrap: wrap;
                                            gap: var(--jp-space-3);
                                        "
                                    >
                                        <div>
                                            <div
                                                style="
                                                    font-size: var(
                                                        --jp-text-xs
                                                    );
                                                    color: var(--jp-gray-400);
                                                    margin-bottom: 0.25rem;
                                                "
                                            >
                                                Nomor Pesanan
                                            </div>
                                            <div
                                                style="
                                                    font-size: var(
                                                        --jp-text-lg
                                                    );
                                                    font-weight: var(
                                                        --jp-fw-bold
                                                    );
                                                    color: var(--jp-gray-800);
                                                "
                                            >
                                                {{ order.order_number }}
                                            </div>
                                            <div
                                                style="
                                                    font-size: var(
                                                        --jp-text-xs
                                                    );
                                                    color: var(--jp-gray-400);
                                                    margin-top: 0.25rem;
                                                "
                                            >
                                                {{ fmtDate(order.created_at) }}
                                            </div>
                                        </div>
                                        <div style="text-align: right">
                                            <div
                                                style="
                                                    display: inline-flex;
                                                    align-items: center;
                                                    gap: 0.4rem;
                                                    padding: 0.35rem 0.85rem;
                                                    border-radius: 9999px;
                                                    font-size: var(
                                                        --jp-text-sm
                                                    );
                                                    font-weight: var(
                                                        --jp-fw-semibold
                                                    );
                                                "
                                                :style="{
                                                    background:
                                                        getStatus(order.status)
                                                            .color + '20',
                                                    color: getStatus(
                                                        order.status,
                                                    ).color,
                                                }"
                                            >
                                                <i
                                                    :class="
                                                        getStatus(order.status)
                                                            .icon
                                                    "
                                                ></i>
                                                {{
                                                    getStatus(order.status)
                                                        .label
                                                }}
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Progress Steps (hidden for cancelled) -->
                                <div
                                    v-if="order.status !== 'cancelled'"
                                    style="padding: var(--jp-space-6)"
                                >
                                    <div
                                        style="
                                            display: flex;
                                            align-items: center;
                                            justify-content: space-between;
                                            position: relative;
                                        "
                                    >
                                        <div
                                            style="
                                                position: absolute;
                                                top: 16px;
                                                left: 0;
                                                right: 0;
                                                height: 2px;
                                                background: var(
                                                    --jp-border-color
                                                );
                                                z-index: 0;
                                            "
                                        ></div>
                                        <div
                                            style="
                                                position: absolute;
                                                top: 16px;
                                                left: 0;
                                                height: 2px;
                                                background: var(--jp-primary);
                                                z-index: 1;
                                                transition: width 0.4s;
                                            "
                                            :style="{
                                                width:
                                                    stepIndex(order.status) >= 0
                                                        ? `${(stepIndex(order.status) / (statusSteps.length - 1)) * 100}%`
                                                        : '0%',
                                            }"
                                        ></div>
                                        <div
                                            v-for="(step, idx) in statusSteps"
                                            :key="step"
                                            style="
                                                display: flex;
                                                flex-direction: column;
                                                align-items: center;
                                                position: relative;
                                                z-index: 2;
                                                flex: 1;
                                            "
                                        >
                                            <div
                                                style="
                                                    width: 32px;
                                                    height: 32px;
                                                    border-radius: 50%;
                                                    display: flex;
                                                    align-items: center;
                                                    justify-content: center;
                                                    font-size: 0.7rem;
                                                    border: 2px solid;
                                                "
                                                :style="
                                                    idx <=
                                                    stepIndex(order.status)
                                                        ? {
                                                              background:
                                                                  'var(--jp-primary)',
                                                              borderColor:
                                                                  'var(--jp-primary)',
                                                              color: '#fff',
                                                          }
                                                        : {
                                                              background:
                                                                  '#fff',
                                                              borderColor:
                                                                  'var(--jp-border-color)',
                                                              color: 'var(--jp-gray-400)',
                                                          }
                                                "
                                            >
                                                <i
                                                    :class="
                                                        statusMap[step]?.icon ??
                                                        'fa-solid fa-circle'
                                                    "
                                                ></i>
                                            </div>
                                            <div
                                                style="
                                                    font-size: 10px;
                                                    margin-top: 0.4rem;
                                                    text-align: center;
                                                    line-height: 1.2;
                                                    max-width: 60px;
                                                "
                                                :style="
                                                    idx <=
                                                    stepIndex(order.status)
                                                        ? {
                                                              color: 'var(--jp-primary)',
                                                              fontWeight: '600',
                                                          }
                                                        : {
                                                              color: 'var(--jp-gray-400)',
                                                          }
                                                "
                                            >
                                                {{
                                                    statusMap[step]?.label ??
                                                    step
                                                }}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Tracking Number -->
                            <div
                                v-if="order.tracking_number"
                                style="
                                    background: var(--jp-primary-subtle);
                                    border: 1px solid var(--jp-primary);
                                    border-radius: var(--jp-radius-xl);
                                    padding: var(--jp-space-4) var(--jp-space-5);
                                    margin-bottom: var(--jp-space-5);
                                    display: flex;
                                    align-items: center;
                                    gap: var(--jp-space-3);
                                "
                            >
                                <i
                                    class="fa-solid fa-barcode"
                                    style="
                                        color: var(--jp-primary);
                                        font-size: 1.25rem;
                                        flex-shrink: 0;
                                    "
                                ></i>
                                <div>
                                    <div
                                        style="
                                            font-size: var(--jp-text-xs);
                                            color: var(--jp-primary);
                                            font-weight: var(--jp-fw-semibold);
                                        "
                                    >
                                        Nomor Resi Pengiriman
                                    </div>
                                    <div
                                        style="
                                            font-size: var(--jp-text-base);
                                            font-weight: var(--jp-fw-bold);
                                            color: var(--jp-gray-800);
                                            letter-spacing: 0.05em;
                                        "
                                    >
                                        {{ order.tracking_number }}
                                    </div>
                                </div>
                            </div>

                            <!-- 2-col info -->
                            <div
                                class="jp-form-grid-2"
                                style="margin-bottom: var(--jp-space-5)"
                            >
                                <!-- Payment info -->
                                <div
                                    style="
                                        background: var(--jp-bg-surface);
                                        border-radius: var(--jp-radius-xl);
                                        border: var(--jp-border-width) solid
                                            var(--jp-border-color);
                                        padding: var(--jp-space-5);
                                    "
                                >
                                    <div
                                        style="
                                            font-size: var(--jp-text-xs);
                                            font-weight: var(--jp-fw-semibold);
                                            color: var(--jp-gray-500);
                                            text-transform: uppercase;
                                            letter-spacing: 0.05em;
                                            margin-bottom: var(--jp-space-3);
                                        "
                                    >
                                        <i class="fa-solid fa-credit-card"></i>
                                        Pembayaran
                                    </div>
                                    <div
                                        style="
                                            font-size: var(--jp-text-sm);
                                            color: var(--jp-gray-600);
                                        "
                                    >
                                        {{ order.payment_method ?? '-' }}
                                    </div>
                                    <hr
                                        style="
                                            border: none;
                                            border-top: var(--jp-border-width)
                                                solid var(--jp-border-color);
                                            margin: var(--jp-space-3) 0;
                                        "
                                    />
                                    <div
                                        style="
                                            display: flex;
                                            justify-content: space-between;
                                            font-size: var(--jp-text-sm);
                                            color: var(--jp-gray-500);
                                            margin-bottom: 0.25rem;
                                        "
                                    >
                                        <span>Subtotal</span
                                        ><span>{{
                                            fmt(order.total_product_price)
                                        }}</span>
                                    </div>
                                    <div
                                        style="
                                            display: flex;
                                            justify-content: space-between;
                                            font-size: var(--jp-text-sm);
                                            color: var(--jp-gray-500);
                                            margin-bottom: 0.25rem;
                                        "
                                    >
                                        <span>Ongkir</span
                                        ><span>{{
                                            order.shipping_cost === 0
                                                ? 'Gratis'
                                                : fmt(order.shipping_cost)
                                        }}</span>
                                    </div>
                                    <div
                                        style="
                                            display: flex;
                                            justify-content: space-between;
                                            font-size: var(--jp-text-base);
                                            font-weight: var(--jp-fw-bold);
                                            color: var(--jp-gray-800);
                                            margin-top: var(--jp-space-2);
                                        "
                                    >
                                        <span>Total</span
                                        ><span>{{
                                            fmt(order.grand_total)
                                        }}</span>
                                    </div>
                                </div>

                                <!-- Shipping address -->
                                <div
                                    style="
                                        background: var(--jp-bg-surface);
                                        border-radius: var(--jp-radius-xl);
                                        border: var(--jp-border-width) solid
                                            var(--jp-border-color);
                                        padding: var(--jp-space-5);
                                    "
                                >
                                    <div
                                        style="
                                            font-size: var(--jp-text-xs);
                                            font-weight: var(--jp-fw-semibold);
                                            color: var(--jp-gray-500);
                                            text-transform: uppercase;
                                            letter-spacing: 0.05em;
                                            margin-bottom: var(--jp-space-3);
                                        "
                                    >
                                        <i class="fa-solid fa-location-dot"></i>
                                        Alamat Pengiriman
                                    </div>
                                    <template v-if="order.address">
                                        <div
                                            style="
                                                font-weight: var(
                                                    --jp-fw-semibold
                                                );
                                                color: var(--jp-gray-800);
                                                margin-bottom: 0.25rem;
                                            "
                                        >
                                            {{ order.address.recipient_name }}
                                        </div>
                                        <div
                                            style="
                                                font-size: var(--jp-text-sm);
                                                color: var(--jp-gray-500);
                                            "
                                        >
                                            {{ order.address.phone }}
                                        </div>
                                        <div
                                            style="
                                                font-size: var(--jp-text-sm);
                                                color: var(--jp-gray-600);
                                                margin-top: 0.5rem;
                                                line-height: 1.5;
                                            "
                                        >
                                            {{ order.address.address_line }},
                                            {{ order.address.city }},
                                            {{ order.address.province }}
                                            {{ order.address.postal_code }}
                                        </div>
                                    </template>
                                    <div
                                        v-else
                                        style="
                                            font-size: var(--jp-text-sm);
                                            color: var(--jp-gray-400);
                                        "
                                    >
                                        -
                                    </div>
                                </div>
                            </div>

                            <!-- Items -->
                            <div
                                style="
                                    background: var(--jp-bg-surface);
                                    border-radius: var(--jp-radius-xl);
                                    border: var(--jp-border-width) solid
                                        var(--jp-border-color);
                                    overflow: hidden;
                                    margin-bottom: var(--jp-space-5);
                                "
                            >
                                <div
                                    style="
                                        padding: var(--jp-space-4)
                                            var(--jp-space-5);
                                        border-bottom: var(--jp-border-width)
                                            solid var(--jp-border-color);
                                        font-weight: var(--jp-fw-semibold);
                                        color: var(--jp-gray-700);
                                    "
                                >
                                    <i
                                        class="fa-solid fa-box-open"
                                        style="color: var(--jp-primary)"
                                    ></i>
                                    Detail Produk ({{
                                        order.items.length
                                    }}
                                    item)
                                </div>
                                <div
                                    v-for="(item, idx) in order.items"
                                    :key="item.id"
                                    :style="
                                        idx > 0
                                            ? 'border-top:var(--jp-border-width) solid var(--jp-border-color);'
                                            : ''
                                    "
                                    style="
                                        padding: var(--jp-space-4)
                                            var(--jp-space-5);
                                        display: flex;
                                        align-items: center;
                                        justify-content: space-between;
                                        gap: var(--jp-space-3);
                                        flex-wrap: wrap;
                                    "
                                >
                                    <div>
                                        <div
                                            style="
                                                font-size: var(--jp-text-sm);
                                                color: var(--jp-gray-400);
                                                margin-bottom: 0.15rem;
                                            "
                                        >
                                            SKU:
                                            {{ item.product_sku?.sku ?? '-' }}
                                        </div>
                                        <div
                                            style="
                                                font-size: var(--jp-text-sm);
                                                color: var(--jp-gray-600);
                                            "
                                        >
                                            {{ item.quantity }}x &times;
                                            {{ fmt(item.price_at_purchase) }}
                                        </div>
                                    </div>
                                    <div
                                        style="
                                            font-weight: var(--jp-fw-semibold);
                                            color: var(--jp-gray-800);
                                        "
                                    >
                                        {{
                                            fmt(
                                                item.price_at_purchase *
                                                    item.quantity,
                                            )
                                        }}
                                    </div>
                                </div>
                            </div>

                            <!-- Help CTA -->
                            <div
                                style="
                                    text-align: center;
                                    padding: var(--jp-space-5);
                                    background: var(--jp-bg-surface);
                                    border-radius: var(--jp-radius-xl);
                                    border: var(--jp-border-width) solid
                                        var(--jp-border-color);
                                "
                            >
                                <p
                                    style="
                                        color: var(--jp-gray-500);
                                        font-size: var(--jp-text-sm);
                                        margin-bottom: var(--jp-space-4);
                                    "
                                >
                                    Ada pertanyaan tentang pesananmu?
                                </p>
                                <a
                                    href="https://wa.me/6281280097479?text=Halo%20Jaya%20PC%2C%20saya%20ingin%20tanya%20tentang%20pesanan"
                                    class="jp-btn jp-btn-wa"
                                    target="_blank"
                                    rel="noopener"
                                >
                                    <i class="fa-brands fa-whatsapp"></i>
                                    Hubungi Kami via WhatsApp
                                </a>
                            </div>
                        </template>

                        <!-- No query yet — helper info -->
                        <template v-else-if="!query && !error">
                            <div
                                style="
                                    display: grid;
                                    grid-template-columns: repeat(
                                        auto-fit,
                                        minmax(180px, 1fr)
                                    );
                                    gap: var(--jp-space-4);
                                "
                            >
                                <div
                                    style="
                                        text-align: center;
                                        padding: var(--jp-space-6);
                                        background: var(--jp-bg-surface);
                                        border-radius: var(--jp-radius-xl);
                                        border: var(--jp-border-width) solid
                                            var(--jp-border-color);
                                    "
                                >
                                    <i
                                        class="fa-solid fa-envelope-open-text"
                                        style="
                                            font-size: 2rem;
                                            color: var(--jp-primary);
                                            display: block;
                                            margin-bottom: var(--jp-space-3);
                                        "
                                    ></i>
                                    <div
                                        style="
                                            font-size: var(--jp-text-sm);
                                            font-weight: var(--jp-fw-semibold);
                                            color: var(--jp-gray-700);
                                            margin-bottom: 0.4rem;
                                        "
                                    >
                                        Cek Email Kamu
                                    </div>
                                    <p
                                        style="
                                            font-size: var(--jp-text-xs);
                                            color: var(--jp-gray-400);
                                        "
                                    >
                                        Nomor pesanan dikirim ke email saat
                                        pembelian berhasil.
                                    </p>
                                </div>
                                <div
                                    style="
                                        text-align: center;
                                        padding: var(--jp-space-6);
                                        background: var(--jp-bg-surface);
                                        border-radius: var(--jp-radius-xl);
                                        border: var(--jp-border-width) solid
                                            var(--jp-border-color);
                                    "
                                >
                                    <i
                                        class="fa-brands fa-whatsapp"
                                        style="
                                            font-size: 2rem;
                                            color: #25d366;
                                            display: block;
                                            margin-bottom: var(--jp-space-3);
                                        "
                                    ></i>
                                    <div
                                        style="
                                            font-size: var(--jp-text-sm);
                                            font-weight: var(--jp-fw-semibold);
                                            color: var(--jp-gray-700);
                                            margin-bottom: 0.4rem;
                                        "
                                    >
                                        Tanya via WhatsApp
                                    </div>
                                    <p
                                        style="
                                            font-size: var(--jp-text-xs);
                                            color: var(--jp-gray-400);
                                        "
                                    >
                                        Tim kami siap membantu melacak
                                        pesananmu.
                                    </p>
                                </div>
                                <div
                                    style="
                                        text-align: center;
                                        padding: var(--jp-space-6);
                                        background: var(--jp-bg-surface);
                                        border-radius: var(--jp-radius-xl);
                                        border: var(--jp-border-width) solid
                                            var(--jp-border-color);
                                    "
                                >
                                    <i
                                        class="fa-solid fa-clock"
                                        style="
                                            font-size: 2rem;
                                            color: var(--jp-warning);
                                            display: block;
                                            margin-bottom: var(--jp-space-3);
                                        "
                                    ></i>
                                    <div
                                        style="
                                            font-size: var(--jp-text-sm);
                                            font-weight: var(--jp-fw-semibold);
                                            color: var(--jp-gray-700);
                                            margin-bottom: 0.4rem;
                                        "
                                    >
                                        Update Real-Time
                                    </div>
                                    <p
                                        style="
                                            font-size: var(--jp-text-xs);
                                            color: var(--jp-gray-400);
                                        "
                                    >
                                        Status pesanan diperbarui secara
                                        langsung setiap ada perubahan.
                                    </p>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </section>
        </main>
    </LandingLayout>
</template>
