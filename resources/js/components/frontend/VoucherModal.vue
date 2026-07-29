<script setup lang="ts">
import { useVoucher, type CartItem } from '@/composables/useVoucher';
import axios from 'axios';
import { computed, onMounted, onUnmounted, ref } from 'vue';

const props = defineProps<{
    show: boolean;
    subtotal: number;
    cartItems: CartItem[];
    shippingCost?: number;
    /** Keranjang belum tahu ongkir, jadi voucher ongkir disembunyikan di sana. */
    productOnly?: boolean;
}>();

const emit = defineEmits(['close']);

const {
    productVoucher,
    shippingVoucher,
    voucherLoading,
    voucherMsg,
    applyVoucher,
    removeProductVoucher,
    removeShippingVoucher,
    estimateValue,
} = useVoucher();

const couponCode = ref('');

interface AvailableVoucher {
    code: string;
    name: string;
    description: string | null;
    type: string;
    discount_type: string;
    discount_value: number;
    max_discount: number | null;
    min_order: number | null;
    end_date: string | null;
}

const availableVouchers = ref<AvailableVoucher[]>([]);
const searchQuery = ref('');
const activeTab = ref<'all' | 'product' | 'shipping'>('all');

const fetchVouchers = async () => {
    try {
        const res = await axios.get(route('checkout.vouchers'));
        availableVouchers.value = res.data;
    } catch {
        // silently fail
    }
};

onMounted(() => {
    fetchVouchers();
    document.addEventListener('keydown', handleEsc);
});

onUnmounted(() => {
    document.removeEventListener('keydown', handleEsc);
});

const handleEsc = (e: KeyboardEvent) => {
    if (e.key === 'Escape' && props.show) emit('close');
};

// Voucher terbaik per tipe (untuk badge "Terbaik")
const bestProductCode = computed(() => {
    const eligible = availableVouchers.value
        .filter(
            (v) =>
                v.type === 'product_discount' &&
                estimateValue(v, props.subtotal) > 0,
        )
        .sort(
            (a, b) =>
                estimateValue(b, props.subtotal) -
                estimateValue(a, props.subtotal),
        );
    return eligible[0]?.code ?? null;
});

const shippingIsFree = computed(
    () => typeof props.shippingCost === 'number' && props.shippingCost <= 0,
);

const bestShippingCode = computed(() => {
    if (shippingIsFree.value) return null;
    const estShipping = props.shippingCost ?? 25000;
    const eligible = availableVouchers.value
        .filter(
            (v) =>
                v.type === 'shipping_discount' &&
                estimateValue(v, props.subtotal, estShipping) > 0,
        )
        .sort(
            (a, b) =>
                estimateValue(b, props.subtotal, estShipping) -
                estimateValue(a, props.subtotal, estShipping),
        );
    return eligible[0]?.code ?? null;
});

const isBest = (v: AvailableVoucher) =>
    v.code === bestProductCode.value || v.code === bestShippingCode.value;

const filteredVouchers = computed(() => {
    const estShipping = props.shippingCost ?? 25000;
    let list = [...availableVouchers.value];

    if (props.productOnly) {
        list = list.filter((v) => v.type === 'product_discount');
    } else if (activeTab.value === 'product') {
        list = list.filter((v) => v.type === 'product_discount');
    } else if (activeTab.value === 'shipping') {
        list = list.filter((v) => v.type === 'shipping_discount');
    }

    if (searchQuery.value.trim()) {
        const q = searchQuery.value.toLowerCase();
        list = list.filter(
            (v) =>
                v.code.toLowerCase().includes(q) ||
                v.name.toLowerCase().includes(q),
        );
    }

    // Sort: applied → eligible (by estimated benefit desc) → ineligible
    return list.sort((a, b) => {
        const aApplied = isApplied(a.code) ? 2 : 0;
        const bApplied = isApplied(b.code) ? 2 : 0;
        if (aApplied !== bApplied) return bApplied - aApplied;
        const aVal = estimateValue(a, props.subtotal, estShipping);
        const bVal = estimateValue(b, props.subtotal, estShipping);
        return bVal - aVal;
    });
});

const handleApplyManual = async () => {
    if (!couponCode.value.trim()) return;
    // Untuk input manual, kirim shipping_cost apa adanya; backend akan tolak voucher ongkir jika sudah gratis
    await applyVoucher(
        couponCode.value,
        props.subtotal,
        props.cartItems,
        props.shippingCost,
    );
    if (voucherMsg.value?.type === 'success') {
        couponCode.value = '';
    }
};

const selectVoucher = (v: AvailableVoucher) => {
    if (v.type === 'shipping_discount' && shippingIsFree.value) return;
    const sc = v.type === 'shipping_discount' ? props.shippingCost : undefined;
    applyVoucher(v.code, props.subtotal, props.cartItems, sc);
};

const fmt = (n: number) => 'Rp ' + Math.round(n).toLocaleString('id-ID');

const formatDate = (dateStr: string | null) => {
    if (!dateStr) return 'Tanpa batas';
    try {
        const d = new Date(dateStr);
        const day = d.getDate();
        const months = [
            'Jan',
            'Feb',
            'Mar',
            'Apr',
            'Mei',
            'Jun',
            'Jul',
            'Agu',
            'Sep',
            'Okt',
            'Nov',
            'Des',
        ];
        const month = months[d.getMonth()];
        const year = d.getFullYear();
        const hours = String(d.getHours()).padStart(2, '0');
        const mins = String(d.getMinutes()).padStart(2, '0');

        // Only show time if it's not exactly 00:00 (optional, but requested by user)
        // User said "hanya set tanggal belum ke jam", so showing time is important now.
        return `${day} ${month} ${year} · ${hours}:${mins}`;
    } catch {
        return dateStr;
    }
};

const voucherLabel = (v: AvailableVoucher): string => {
    if (v.type === 'shipping_discount') {
        if (v.discount_type === 'percentage') {
            const base = `Diskon Ongkir ${v.discount_value}%`;
            return v.max_discount
                ? `${base} (maks. ${fmt(v.max_discount)})`
                : base;
        }
        return v.discount_value > 0
            ? `Potongan Ongkir ${fmt(v.discount_value)}`
            : 'Gratis Ongkir';
    }
    if (v.discount_type === 'percentage') {
        const base = `Diskon ${v.discount_value}%`;
        return v.max_discount ? `${base} (maks. ${fmt(v.max_discount)})` : base;
    }
    return `Potongan ${fmt(v.discount_value)}`;
};

const isApplied = (code: string) => {
    return (
        productVoucher.value?.code === code ||
        shippingVoucher.value?.code === code
    );
};
</script>

<template>
    <Teleport to="body">
        <Transition name="jp-modal-fade">
            <div
                v-if="show"
                class="jp-modal-overlay"
                @click.self="emit('close')"
            >
                <div class="jp-modal-container">
                    <!-- Header Section -->
                    <div class="jp-modal-header">
                        <div
                            style="
                                display: flex;
                                align-items: center;
                                gap: 12px;
                            "
                        >
                            <div class="jp-modal-header-icon">
                                <i class="fa-solid fa-ticket"></i>
                            </div>
                            <div>
                                <h3 class="jp-modal-title">Pakai Voucher</h3>
                                <p class="jp-modal-subtitle">
                                    Pilih voucher untuk hemat lebih banyak
                                </p>
                            </div>
                        </div>
                        <button
                            type="button"
                            class="jp-modal-close-btn"
                            @click="emit('close')"
                            aria-label="Tutup"
                        >
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>

                    <!-- Input & Filter Section (Fixed at top) -->
                    <div class="jp-modal-filter-area">
                        <!-- Manual Input -->
                        <div class="jp-v-input-group">
                            <div class="jp-v-input-wrapper">
                                <i class="fa-solid fa-tag jp-v-input-icon"></i>
                                <input
                                    type="text"
                                    v-model="couponCode"
                                    class="jp-v-input"
                                    placeholder="Masukkan kode voucher manual..."
                                    style="text-transform: uppercase"
                                    @keydown.enter="handleApplyManual"
                                />
                            </div>
                            <button
                                type="button"
                                class="jp-btn jp-btn-primary"
                                style="min-width: 80px"
                                :disabled="voucherLoading || !couponCode.trim()"
                                @click="handleApplyManual"
                            >
                                <i
                                    v-if="voucherLoading"
                                    class="fa-solid fa-spinner fa-spin"
                                ></i>
                                <span v-else>Pakai</span>
                            </button>
                        </div>
                        <div
                            v-if="voucherMsg"
                            :class="['jp-v-msg', voucherMsg.type]"
                            aria-live="polite"
                        >
                            <i
                                :class="
                                    voucherMsg.type === 'success'
                                        ? 'fa-solid fa-circle-check'
                                        : 'fa-solid fa-triangle-exclamation'
                                "
                            ></i>
                            {{ voucherMsg.text }}
                        </div>

                        <!-- Search -->
                        <div class="jp-v-search-wrapper">
                            <i
                                class="fa-solid fa-magnifying-glass jp-v-search-icon"
                            ></i>
                            <input
                                type="text"
                                v-model="searchQuery"
                                class="jp-v-search-input"
                                placeholder="Cari voucher yang tersedia..."
                            />
                        </div>

                        <!-- Tab Navigation -->
                        <div v-if="!productOnly" class="jp-v-tabs">
                            <button
                                type="button"
                                class="jp-v-tab"
                                :class="{ active: activeTab === 'all' }"
                                @click="activeTab = 'all'"
                            >
                                Semua
                            </button>
                            <button
                                type="button"
                                class="jp-v-tab"
                                :class="{ active: activeTab === 'product' }"
                                @click="activeTab = 'product'"
                            >
                                Diskon Produk
                            </button>
                            <button
                                type="button"
                                class="jp-v-tab"
                                :class="{ active: activeTab === 'shipping' }"
                                @click="activeTab = 'shipping'"
                            >
                                Gratis Ongkir
                            </button>
                            <div
                                class="jp-v-tab-indicator"
                                :class="activeTab"
                            ></div>
                        </div>
                    </div>

                    <!-- List Section (Scrollable) -->
                    <div class="jp-modal-body">
                        <div class="jp-v-list-container">
                            <div
                                v-if="filteredVouchers.length > 0"
                                class="jp-v-list"
                            >
                                <div
                                    v-for="v in filteredVouchers"
                                    :key="v.code"
                                    class="jp-v-card"
                                    :class="{
                                        applied: isApplied(v.code),
                                        disabled:
                                            (v.min_order &&
                                                subtotal < v.min_order) ||
                                            (v.type === 'shipping_discount' &&
                                                shippingIsFree),
                                    }"
                                >
                                    <!-- Card Content -->
                                    <div class="jp-v-card-content">
                                        <div
                                            class="jp-v-card-icon-area"
                                            :class="v.type"
                                        >
                                            <i
                                                :class="
                                                    v.type ===
                                                    'shipping_discount'
                                                        ? 'fa-solid fa-truck-fast'
                                                        : 'fa-solid fa-tag'
                                                "
                                            ></i>
                                        </div>

                                        <div class="jp-v-card-main">
                                            <div class="jp-v-card-top">
                                                <span class="jp-v-card-code">{{
                                                    v.code
                                                }}</span>
                                                <span
                                                    class="jp-v-card-badge"
                                                    :class="v.type"
                                                    >{{ voucherLabel(v) }}</span
                                                >
                                                <span
                                                    v-if="
                                                        isBest(v) &&
                                                        !isApplied(v.code)
                                                    "
                                                    class="jp-v-badge-best"
                                                >
                                                    <i
                                                        class="fa-solid fa-star"
                                                    ></i>
                                                    Terbaik
                                                </span>
                                            </div>
                                            <h4 class="jp-v-card-title">
                                                {{ v.name }}
                                            </h4>

                                            <div class="jp-v-card-info">
                                                <div class="jp-v-info-item">
                                                    <i
                                                        class="fa-regular fa-clock"
                                                    ></i>
                                                    <span>{{
                                                        v.end_date
                                                            ? `s/d ${formatDate(v.end_date)}`
                                                            : 'Tanpa batas'
                                                    }}</span>
                                                </div>
                                                <div
                                                    class="jp-v-info-item"
                                                    v-if="v.min_order"
                                                >
                                                    <i
                                                        class="fa-solid fa-cart-shopping"
                                                    ></i>
                                                    <span
                                                        >Min. belanja
                                                        {{
                                                            fmt(v.min_order)
                                                        }}</span
                                                    >
                                                </div>
                                            </div>

                                            <div
                                                v-if="
                                                    v.min_order &&
                                                    subtotal < v.min_order
                                                "
                                                class="jp-v-card-progress"
                                            >
                                                <div class="jp-v-progress-bar">
                                                    <div
                                                        class="jp-v-progress-fill"
                                                        :style="{
                                                            width: `${(subtotal / v.min_order) * 100}%`,
                                                        }"
                                                    ></div>
                                                </div>
                                                <p class="jp-v-progress-text">
                                                    Kurang
                                                    <span>{{
                                                        fmt(
                                                            v.min_order -
                                                                subtotal,
                                                        )
                                                    }}</span>
                                                    lagi
                                                </p>
                                            </div>
                                        </div>

                                        <div class="jp-v-card-action">
                                            <button
                                                v-if="isApplied(v.code)"
                                                type="button"
                                                class="jp-btn-v-applied"
                                                @click="
                                                    v.type ===
                                                    'shipping_discount'
                                                        ? removeShippingVoucher()
                                                        : removeProductVoucher()
                                                "
                                            >
                                                <i
                                                    class="fa-solid fa-circle-check"
                                                ></i>
                                            </button>
                                            <div
                                                v-else-if="
                                                    v.type ===
                                                        'shipping_discount' &&
                                                    shippingIsFree
                                                "
                                                style="
                                                    font-size: 10px;
                                                    color: #9ca3af;
                                                    text-align: center;
                                                    line-height: 1.3;
                                                    max-width: 60px;
                                                "
                                            >
                                                <i
                                                    class="fa-solid fa-ban"
                                                    style="
                                                        display: block;
                                                        font-size: 16px;
                                                        margin-bottom: 2px;
                                                    "
                                                ></i>
                                                Ongkir sudah gratis
                                            </div>
                                            <button
                                                v-else
                                                type="button"
                                                class="jp-btn-v-apply"
                                                :disabled="
                                                    voucherLoading ||
                                                    !!(
                                                        v.min_order &&
                                                        subtotal < v.min_order
                                                    )
                                                "
                                                @click="selectVoucher(v)"
                                            >
                                                Pakai
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Empty State -->
                            <div v-else class="jp-v-empty">
                                <div class="jp-v-empty-icon">
                                    <i class="fa-solid fa-ticket-simple"></i>
                                </div>
                                <h4 class="jp-v-empty-title">
                                    Tidak Ada Voucher
                                </h4>
                                <p class="jp-v-empty-desc">
                                    Maaf, tidak ada voucher yang sesuai di
                                    kategori ini.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="jp-modal-footer">
                        <button
                            type="button"
                            class="jp-btn jp-btn-primary jp-btn-block jp-btn-lg"
                            @click="emit('close')"
                        >
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>

<style scoped>
/* Modal Structure */
.jp-modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(15, 23, 42, 0.4);
    backdrop-filter: blur(12px);
    z-index: 9999;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 16px;
}

.jp-modal-container {
    background: #fff;
    width: 100%;
    max-width: 480px;
    border-radius: 28px;
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.15);
    display: flex;
    flex-direction: column;
    max-height: 85vh;
    overflow: hidden;
}

.jp-modal-header {
    padding: 24px 24px 16px;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.jp-modal-header-icon {
    width: 42px;
    height: 42px;
    background: var(--jp-primary-subtle);
    color: var(--jp-primary);
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.25rem;
}

.jp-modal-title {
    font-size: 1.125rem;
    font-weight: 800;
    color: #0f172a;
    margin: 0;
}

.jp-modal-subtitle {
    font-size: 0.8125rem;
    color: #64748b;
    margin: 2px 0 0;
}

.jp-modal-close-btn {
    width: 32px;
    height: 32px;
    background: #f1f5f9;
    border: none;
    border-radius: 50%;
    color: #64748b;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s;
}

/* Filter Area */
.jp-modal-filter-area {
    padding: 0 24px 8px;
    background: #fff;
    z-index: 2;
}

.jp-v-input-group {
    display: flex;
    gap: 10px;
    margin-bottom: 12px;
}

.jp-v-input-wrapper {
    position: relative;
    flex: 1;
}

.jp-v-input-icon {
    position: absolute;
    left: 14px;
    top: 50%;
    transform: translateY(-50%);
    color: #94a3b8;
    font-size: 0.875rem;
}

.jp-v-input {
    width: 100%;
    height: 44px;
    padding: 0 16px 0 40px;
    background: #f8fafc;
    border: 1.5px solid #e2e8f0;
    border-radius: 12px;
    font-size: 0.8125rem;
    font-weight: 600;
    color: #0f172a;
    outline: none;
    transition: all 0.2s;
}

.jp-v-input:focus {
    border-color: var(--jp-primary);
    background: #fff;
}

.jp-v-msg {
    margin-bottom: 12px;
    font-size: 0.75rem;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 6px;
    padding: 8px 12px;
    border-radius: 8px;
}
.jp-v-msg.success {
    background: #f0fdf4;
    color: #16a34a;
}
.jp-v-msg.error {
    background: #fef2f2;
    color: #dc2626;
}

.jp-v-search-wrapper {
    position: relative;
    margin-bottom: 16px;
}

.jp-v-search-icon {
    position: absolute;
    left: 14px;
    top: 50%;
    transform: translateY(-50%);
    color: #94a3b8;
    font-size: 0.875rem;
}

.jp-v-search-input {
    width: 100%;
    height: 40px;
    padding: 0 16px 0 40px;
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 99px;
    font-size: 0.8125rem;
    color: #475569;
    outline: none;
}

/* Tabs */
.jp-v-tabs {
    display: flex;
    position: relative;
    border-bottom: 1px solid #f1f5f9;
    margin: 0 -24px;
    padding: 0 24px;
}

.jp-v-tab {
    flex: 1;
    height: 44px;
    background: none;
    border: none;
    font-size: 0.8125rem;
    font-weight: 700;
    color: #94a3b8;
    cursor: pointer;
    transition: color 0.2s;
    position: relative;
    z-index: 1;
}

.jp-v-tab.active {
    color: var(--jp-primary);
}

.jp-v-tab-indicator {
    position: absolute;
    bottom: 0;
    height: 2px;
    background: var(--jp-primary);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.jp-v-tab-indicator.all {
    left: 24px;
    width: calc((100% - 48px) / 3);
}
.jp-v-tab-indicator.product {
    left: calc(24px + (100% - 48px) / 3);
    width: calc((100% - 48px) / 3);
}
.jp-v-tab-indicator.shipping {
    left: calc(24px + 2 * (100% - 48px) / 3);
    width: calc((100% - 48px) / 3);
}

/* Modal Body */
.jp-modal-body {
    padding: 20px 24px;
    overflow-y: auto;
    background: #fcfdfe;
}

.jp-v-list {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

/* Voucher Card */
.jp-v-card {
    background: #fff;
    border: 1px solid #f1f5f9;
    border-radius: 16px;
    transition: all 0.2s;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.02);
}

.jp-v-card.applied {
    border-color: #22c55e;
    background: #f0fdf4;
    box-shadow: 0 4px 12px rgba(34, 197, 94, 0.08);
}

.jp-v-card.disabled {
    opacity: 0.6;
    background: #f8fafc;
}

.jp-v-card-content {
    display: flex;
    padding: 14px;
    gap: 14px;
    align-items: center;
}

.jp-v-card-icon-area {
    width: 44px;
    height: 44px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.1rem;
    flex-shrink: 0;
}
.jp-v-card-icon-area.product_discount {
    background: #eff6ff;
    color: #3b82f6;
}
.jp-v-card-icon-area.shipping_discount {
    background: #f0fdf4;
    color: #16a34a;
}

.jp-v-card-main {
    flex: 1;
    min-width: 0;
}

.jp-v-card-top {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 2px;
    flex-wrap: wrap;
}

.jp-v-card-code {
    font-size: 0.7rem;
    font-weight: 800;
    color: #94a3b8;
    font-family: monospace;
    letter-spacing: 0.05em;
}

.jp-v-card-badge {
    font-size: 10px;
    font-weight: 800;
    padding: 1px 6px;
    border-radius: 4px;
}
.jp-v-card-badge.product_discount {
    background: #dbeafe;
    color: #1d4ed8;
}
.jp-v-card-badge.shipping_discount {
    background: #dcfce7;
    color: #15803d;
}

.jp-v-badge-best {
    font-size: 9px;
    font-weight: 800;
    padding: 1px 6px;
    border-radius: 4px;
    background: #fef3c7;
    color: #b45309;
    display: inline-flex;
    align-items: center;
    gap: 3px;
}

.jp-v-card-title {
    font-size: 0.875rem;
    font-weight: 700;
    color: #1e293b;
    margin: 0 0 4px;
}

.jp-v-card-info {
    display: flex;
    gap: 10px;
    font-size: 0.6875rem;
    color: #94a3b8;
}
.jp-v-info-item {
    display: flex;
    align-items: center;
    gap: 4px;
}

.jp-v-card-progress {
    margin-top: 8px;
}
.jp-v-progress-bar {
    height: 3px;
    background: #f1f5f9;
    border-radius: 2px;
    margin-bottom: 4px;
    overflow: hidden;
}
.jp-v-progress-fill {
    height: 100%;
    background: #cbd5e1;
}
.jp-v-progress-text {
    font-size: 10px;
    color: #dc2626;
    font-weight: 700;
    margin: 0;
}

.jp-btn-v-apply {
    background: #0f172a;
    color: #fff;
    border: none;
    padding: 6px 14px;
    border-radius: 8px;
    font-size: 0.75rem;
    font-weight: 700;
    cursor: pointer;
}
.jp-btn-v-apply:disabled {
    background: #e2e8f0;
    color: #94a3b8;
    cursor: not-allowed;
}

.jp-btn-v-applied {
    width: 32px;
    height: 32px;
    background: #22c55e;
    color: #fff;
    border: none;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
}

/* Empty State */
.jp-v-empty {
    text-align: center;
    padding: 40px 0;
}
.jp-v-empty-icon {
    font-size: 2rem;
    color: #e2e8f0;
    margin-bottom: 12px;
}
.jp-v-empty-title {
    font-size: 0.9375rem;
    font-weight: 700;
    color: #475569;
    margin-bottom: 4px;
}
.jp-v-empty-desc {
    font-size: 0.8125rem;
    color: #94a3b8;
}

.jp-modal-footer {
    padding: 16px 24px;
    background: #fff;
}

@media (max-width: 575px) {
    .jp-modal-overlay {
        padding: 0;
    }
    .jp-modal-container {
        height: 100%;
        max-height: 100vh;
        border-radius: 0;
    }
}
</style>
