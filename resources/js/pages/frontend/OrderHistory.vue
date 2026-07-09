<script setup lang="ts">
import LandingLayout from '@/layouts/LandingLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    CheckCircle,
    Clock,
    Package,
    ShoppingBag,
    Truck,
    XCircle,
} from 'lucide-vue-next';

interface Order {
    id: string;
    order_number: string;
    status: string;
    status_label: string;
    grand_total: number;
    created_at: string;
    item_count: number;
    first_item: { name: string; image: string | null } | null;
    pending_reviews_count: number;
}

interface Paginated {
    data: Order[];
    current_page: number;
    last_page: number;
    total: number;
    links: { url: string | null; label: string; active: boolean }[];
}

defineProps<{ orders: Paginated }>();

const fmt = (n: number) => 'Rp ' + Math.round(n).toLocaleString('id-ID');

const STATUS_CONFIG: Record<
    string,
    { bg: string; text: string; dot: string; icon: any }
> = {
    pending: {
        bg: 'bg-amber-50',
        text: 'text-amber-700',
        dot: 'bg-amber-400',
        icon: Clock,
    },
    paid: {
        bg: 'bg-blue-50',
        text: 'text-blue-700',
        dot: 'bg-blue-400',
        icon: CheckCircle,
    },
    processing: {
        bg: 'bg-purple-50',
        text: 'text-purple-700',
        dot: 'bg-purple-400',
        icon: Package,
    },
    shipping: {
        bg: 'bg-cyan-50',
        text: 'text-cyan-700',
        dot: 'bg-cyan-400',
        icon: Truck,
    },
    completed: {
        bg: 'bg-green-50',
        text: 'text-green-700',
        dot: 'bg-green-400',
        icon: CheckCircle,
    },
    cancelled: {
        bg: 'bg-red-50',
        text: 'text-red-600',
        dot: 'bg-red-400',
        icon: XCircle,
    },
};
</script>

<template>
    <LandingLayout>
        <Head title="Riwayat Pesanan" />

        <main id="jp-main-content" class="jp-page-main">
            <!-- Breadcrumb -->
            <div class="jp-breadcrumb-wrap">
                <div class="jp-container">
                    <ol class="jp-breadcrumb-list">
                        <li class="jp-breadcrumb-item">
                            <Link href="/">Home</Link>
                        </li>
                        <li class="jp-breadcrumb-item">
                            <Link href="/account">Akun</Link>
                        </li>
                        <li class="jp-breadcrumb-item active">
                            Riwayat Pesanan
                        </li>
                    </ol>
                </div>
            </div>

            <!-- Page Header -->
            <div class="jp-shop-header">
                <div class="jp-container">
                    <h1 class="jp-shop-page-title">
                        <ShoppingBag
                            style="
                                display: inline;
                                width: 28px;
                                height: 28px;
                                color: var(--jp-primary);
                                margin-right: 0.5rem;
                                vertical-align: middle;
                            "
                            aria-hidden="true"
                        />
                        Riwayat Pesanan
                    </h1>
                    <p class="jp-shop-page-desc">
                        Pantau status dan detail semua pesananmu
                    </p>
                </div>
            </div>

            <section class="jp-section jp-section-sm">
                <div class="jp-container" style="max-width: 800px">
                    <!-- Empty State -->
                    <div
                        v-if="orders.data.length === 0"
                        style="
                            text-align: center;
                            padding: var(--jp-space-16) var(--jp-space-4);
                            background: #fff;
                            border: 1px solid var(--jp-gray-100);
                            border-radius: var(--jp-radius-xl);
                        "
                    >
                        <div
                            style="
                                width: 80px;
                                height: 80px;
                                border-radius: 50%;
                                background: var(--jp-gray-50);
                                display: flex;
                                align-items: center;
                                justify-content: center;
                                margin: 0 auto var(--jp-space-5);
                            "
                        >
                            <Package
                                style="
                                    width: 36px;
                                    height: 36px;
                                    color: var(--jp-gray-300);
                                "
                            />
                        </div>
                        <h2
                            style="
                                font-size: var(--jp-text-lg);
                                font-weight: var(--jp-fw-bold);
                                color: var(--jp-gray-700);
                                margin-bottom: var(--jp-space-2);
                            "
                        >
                            Belum ada pesanan
                        </h2>
                        <p
                            style="
                                font-size: var(--jp-text-sm);
                                color: var(--jp-gray-400);
                                margin-bottom: var(--jp-space-6);
                            "
                        >
                            Pesananmu akan muncul di sini setelah kamu
                            berbelanja.
                        </p>
                        <Link href="/shop" class="jp-btn jp-btn-primary"
                            >Belanja Sekarang</Link
                        >
                    </div>

                    <!-- Order List -->
                    <div
                        v-else
                        style="
                            display: flex;
                            flex-direction: column;
                            gap: var(--jp-space-3);
                        "
                    >
                        <Link
                            v-for="order in orders.data"
                            :key="order.id"
                            :href="
                                route('orders.show-user', order.order_number)
                            "
                            style="
                                display: block;
                                background: #fff;
                                border: 1px solid var(--jp-gray-200);
                                border-radius: var(--jp-radius-xl);
                                overflow: hidden;
                                text-decoration: none;
                                transition:
                                    border-color 0.15s,
                                    box-shadow 0.15s;
                            "
                            class="hover-order-card"
                        >
                            <!-- Card Header -->
                            <div
                                style="
                                    display: flex;
                                    align-items: center;
                                    justify-content: space-between;
                                    padding: 12px 16px;
                                    background: var(--jp-gray-50);
                                    border-bottom: 1px solid var(--jp-gray-100);
                                    flex-wrap: wrap;
                                    gap: 8px;
                                "
                            >
                                <div
                                    style="
                                        display: flex;
                                        align-items: center;
                                        gap: 10px;
                                    "
                                >
                                    <span
                                        style="
                                            font-family: monospace;
                                            font-size: var(--jp-text-sm);
                                            font-weight: var(--jp-fw-bold);
                                            color: var(--jp-primary);
                                            letter-spacing: 0.03em;
                                        "
                                    >
                                        {{ order.order_number }}
                                    </span>
                                    <!-- Status badge -->
                                    <span
                                        :class="[
                                            STATUS_CONFIG[order.status]?.bg ??
                                                'bg-gray-50',
                                            STATUS_CONFIG[order.status]?.text ??
                                                'text-gray-600',
                                        ]"
                                        style="
                                            display: inline-flex;
                                            align-items: center;
                                            gap: 5px;
                                            padding: 3px 10px;
                                            border-radius: 999px;
                                            font-size: 11px;
                                            font-weight: 600;
                                        "
                                    >
                                        <span
                                            :class="
                                                STATUS_CONFIG[order.status]
                                                    ?.dot ?? 'bg-gray-400'
                                            "
                                            style="
                                                width: 6px;
                                                height: 6px;
                                                border-radius: 50%;
                                                flex-shrink: 0;
                                            "
                                        ></span>
                                        {{ order.status_label }}
                                    </span>
                                </div>
                                <span
                                    style="
                                        font-size: var(--jp-text-xs);
                                        color: var(--jp-gray-400);
                                    "
                                    >{{ order.created_at }}</span
                                >
                            </div>

                            <!-- Card Body -->
                            <div
                                style="
                                    display: flex;
                                    align-items: center;
                                    gap: var(--jp-space-3);
                                    padding: var(--jp-space-4) var(--jp-space-4);
                                "
                            >
                                <!-- Product image -->
                                <div style="flex-shrink: 0">
                                    <img
                                        v-if="order.first_item?.image"
                                        :src="order.first_item.image"
                                        :alt="order.first_item.name"
                                        style="
                                            width: 60px;
                                            height: 60px;
                                            border-radius: 10px;
                                            object-fit: cover;
                                            background: var(--jp-gray-100);
                                        "
                                    />
                                    <div
                                        v-else
                                        style="
                                            width: 60px;
                                            height: 60px;
                                            border-radius: 10px;
                                            background: var(--jp-gray-100);
                                            display: flex;
                                            align-items: center;
                                            justify-content: center;
                                        "
                                    >
                                        <Package
                                            style="
                                                width: 24px;
                                                height: 24px;
                                                color: var(--jp-gray-300);
                                            "
                                        />
                                    </div>
                                </div>

                                <!-- Product name -->
                                <div style="flex: 1; min-width: 0">
                                    <p
                                        style="
                                            font-size: var(--jp-text-sm);
                                            font-weight: var(--jp-fw-medium);
                                            color: var(--jp-gray-800);
                                            white-space: nowrap;
                                            overflow: hidden;
                                            text-overflow: ellipsis;
                                        "
                                    >
                                        {{ order.first_item?.name ?? '—' }}
                                    </p>
                                    <p
                                        style="
                                            font-size: var(--jp-text-xs);
                                            color: var(--jp-gray-400);
                                            margin-top: 3px;
                                        "
                                    >
                                        {{ order.item_count }} item
                                        <span v-if="order.item_count > 1">
                                            · +{{ order.item_count - 1 }} produk
                                            lainnya</span
                                        >
                                    </p>
                                </div>

                                <!-- Total + arrow -->
                                <div
                                    style="
                                        text-align: right;
                                        flex-shrink: 0;
                                        display: flex;
                                        align-items: center;
                                        gap: var(--jp-space-3);
                                    "
                                >
                                    <div>
                                        <p
                                            style="
                                                font-size: var(--jp-text-sm);
                                                font-weight: var(--jp-fw-bold);
                                                color: var(--jp-gray-900);
                                            "
                                        >
                                            {{ fmt(order.grand_total) }}
                                        </p>
                                        <p
                                            style="
                                                font-size: var(--jp-text-xs);
                                                color: var(--jp-gray-400);
                                                margin-top: 2px;
                                            "
                                        >
                                            Total
                                        </p>
                                    </div>
                                    <ArrowRight
                                        style="
                                            width: 16px;
                                            height: 16px;
                                            color: var(--jp-gray-300);
                                        "
                                    />
                                </div>
                            </div>

                            <!-- Status-specific footer hint -->
                            <div
                                v-if="order.status === 'pending'"
                                style="
                                    padding: 8px 16px;
                                    background: #fffbeb;
                                    border-top: 1px solid #fde68a;
                                    font-size: var(--jp-text-xs);
                                    color: #92400e;
                                    display: flex;
                                    align-items: center;
                                    gap: 6px;
                                "
                            >
                                <Clock
                                    style="
                                        width: 12px;
                                        height: 12px;
                                        flex-shrink: 0;
                                    "
                                />
                                Segera lakukan pembayaran dan upload bukti
                                transfer
                            </div>
                            <div
                                v-else-if="order.status === 'shipping'"
                                style="
                                    padding: 8px 16px;
                                    background: #ecfeff;
                                    border-top: 1px solid #a5f3fc;
                                    font-size: var(--jp-text-xs);
                                    color: #0e7490;
                                    display: flex;
                                    align-items: center;
                                    gap: 6px;
                                "
                            >
                                <Truck
                                    style="
                                        width: 12px;
                                        height: 12px;
                                        flex-shrink: 0;
                                    "
                                />
                                Paketmu sedang dalam perjalanan
                            </div>
                            <div
                                v-else-if="
                                    order.status === 'completed' &&
                                    order.pending_reviews_count > 0
                                "
                                style="
                                    padding: 8px 16px;
                                    background: #fefce8;
                                    border-top: 1px solid #fef08a;
                                    font-size: var(--jp-text-xs);
                                    color: #854d0e;
                                    display: flex;
                                    align-items: center;
                                    gap: 6px;
                                "
                            >
                                <CheckCircle
                                    style="
                                        width: 12px;
                                        height: 12px;
                                        flex-shrink: 0;
                                    "
                                />
                                Klik untuk memberikan ulasan ({{
                                    order.pending_reviews_count
                                }}
                                produk belum diulas)
                            </div>
                            <div
                                v-else-if="
                                    order.status === 'completed' &&
                                    order.pending_reviews_count === 0
                                "
                                style="
                                    padding: 8px 16px;
                                    background: #f0fdf4;
                                    border-top: 1px solid #bbf7d0;
                                    font-size: var(--jp-text-xs);
                                    color: #15803d;
                                    display: flex;
                                    align-items: center;
                                    gap: 6px;
                                "
                            >
                                <CheckCircle
                                    style="
                                        width: 12px;
                                        height: 12px;
                                        flex-shrink: 0;
                                    "
                                />
                                Semua produk sudah diulas — terima kasih!
                            </div>
                        </Link>

                        <!-- Total count -->
                        <p
                            style="
                                text-align: center;
                                font-size: var(--jp-text-xs);
                                color: var(--jp-gray-400);
                                margin-top: var(--jp-space-2);
                            "
                        >
                            Menampilkan {{ orders.data.length }} dari
                            {{ orders.total }} pesanan
                        </p>
                    </div>

                    <!-- Pagination -->
                    <div
                        v-if="orders.last_page > 1"
                        style="
                            display: flex;
                            justify-content: center;
                            gap: var(--jp-space-1);
                            margin-top: var(--jp-space-6);
                        "
                    >
                        <template
                            v-for="link in orders.links"
                            :key="link.label"
                        >
                            <Link
                                v-if="link.url"
                                :href="link.url"
                                :style="[
                                    'display:inline-flex;align-items:center;justify-content:center;min-width:36px;height:36px;padding:0 10px;border-radius:var(--jp-radius-md);font-size:var(--jp-text-sm);text-decoration:none;transition:all .15s;',
                                    link.active
                                        ? 'background:var(--jp-primary);color:#fff;font-weight:600;'
                                        : 'background:#fff;color:var(--jp-gray-600);border:1px solid var(--jp-gray-200);',
                                ]"
                                v-html="link.label"
                            />
                            <span
                                v-else
                                style="
                                    display: inline-flex;
                                    align-items: center;
                                    justify-content: center;
                                    min-width: 36px;
                                    height: 36px;
                                    padding: 0 10px;
                                    border-radius: var(--jp-radius-md);
                                    font-size: var(--jp-text-sm);
                                    color: var(--jp-gray-300);
                                    border: 1px solid var(--jp-gray-100);
                                "
                                v-html="link.label"
                            />
                        </template>
                    </div>
                </div>
            </section>
        </main>
    </LandingLayout>
</template>

<style scoped>
.hover-order-card:hover {
    border-color: var(--jp-primary-200, #bfdbfe);
    box-shadow: 0 2px 12px rgba(0, 0, 0, 0.06);
}
</style>
