<script setup lang="ts">
import { Filter, Package, Plus, RefreshCw, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import ComponentPickerModal from './ComponentPickerModal.vue';

interface SkuOption {
    id: string;
    product_id: string;
    name: string;
    brand: string;
    category: string;
    price: number;
    variant: string;
    image_url: string | null;
}

interface SlotDef {
    key: string;
    label: string;
    icon: string;
    required: boolean;
    multi?: boolean;
}

const props = withDefaults(
    defineProps<{
        slot: SlotDef;
        selectedSku: SkuOption | undefined;
        options: SkuOption[];
        hasError: boolean;
        hasWarning?: boolean;
        filterHint?: string | null;
        /** Jumlah unit komponen ini. Slot multi (RAM/Storage) bisa >1. */
        qty?: number;
        /** Tampilkan stepper qty untuk slot apa pun, bukan cuma slot multi. */
        showQty?: boolean;
        /** Baris kedua dst. di slot yang sama — labelnya disembunyikan biar tidak berulang. */
        hideLabel?: boolean;
        /** Tombol X menghapus barisnya, bukan cuma mengosongkan pilihan. */
        removable?: boolean;
    }>(),
    { qty: 1 },
);

const emit = defineEmits<{
    (e: 'select', skuId: string | null): void;
    (e: 'update:qty', qty: number): void;
    (e: 'remove'): void;
}>();

const modalOpen = ref(false);

const fmt = (n: number) => 'Rp ' + Math.round(n).toLocaleString('id-ID');

const openModal = () => {
    modalOpen.value = true;
};
const onSelect = (id: string) => emit('select', id);
const clear = () => (props.removable ? emit('remove') : emit('select', null));

const setQty = (n: number) => emit('update:qty', Math.min(99, Math.max(1, n)));

const qtyVisible = computed(() => props.showQty ?? !!props.slot.multi);
</script>

<template>
    <div
        class="slot-row"
        :class="{
            'slot-filled': selectedSku && !hasError && !hasWarning,
            'slot-warning': selectedSku && hasWarning && !hasError,
            'slot-error': hasError,
            'slot-empty': !selectedSku && !hasError,
        }"
    >
        <!-- Slot Identity -->
        <div class="slot-label-col" :class="{ 'slot-label-ghost': hideLabel }">
            <span class="slot-emoji">{{ hideLabel ? '↳' : slot.icon }}</span>
            <div class="slot-label-text">
                <span class="slot-name">
                    {{ hideLabel ? 'Tambahan' : slot.label }}
                    <span
                        v-if="slot.required && !hideLabel"
                        class="slot-required"
                        >*</span
                    >
                </span>
                <span v-if="filterHint" class="slot-filter-hint">
                    <Filter
                        style="
                            width: 0.625rem;
                            height: 0.625rem;
                            display: inline;
                            margin-right: 2px;
                        "
                    />
                    {{ filterHint }}
                </span>
                <span
                    v-else-if="!slot.required && !selectedSku"
                    class="slot-optional"
                    >Opsional</span
                >
            </div>
        </div>

        <!-- Selected product display -->
        <div v-if="selectedSku" class="slot-selected">
            <div class="sku-thumb">
                <img
                    v-if="selectedSku.image_url"
                    :src="selectedSku.image_url"
                    :alt="selectedSku.name"
                    class="sku-img"
                />
                <div v-else class="sku-img-placeholder">
                    <Package class="placeholder-icon" />
                </div>
            </div>
            <div class="sku-info">
                <p class="sku-name">{{ selectedSku.name }}</p>
                <p class="sku-meta">
                    <span v-if="selectedSku.brand" class="sku-brand">{{
                        selectedSku.brand
                    }}</span>
                    <span v-if="selectedSku.variant" class="sku-variant">
                        · {{ selectedSku.variant }}</span
                    >
                </p>
            </div>
            <div class="sku-qty" v-if="qtyVisible">
                <button
                    type="button"
                    class="qty-btn"
                    :disabled="qty <= 1"
                    @click="setQty(qty - 1)"
                    aria-label="Kurangi jumlah"
                >
                    −
                </button>
                <span class="qty-value">{{ qty }}</span>
                <button
                    type="button"
                    class="qty-btn"
                    :disabled="qty >= 99"
                    @click="setQty(qty + 1)"
                    aria-label="Tambah jumlah"
                >
                    +
                </button>
            </div>
            <div class="sku-price">
                {{ fmt(selectedSku.price * qty) }}
                <span v-if="qty > 1" class="sku-price-unit"
                    >{{ fmt(selectedSku.price) }} × {{ qty }}</span
                >
            </div>
            <div class="sku-actions">
                <button
                    type="button"
                    class="btn-change"
                    @click="openModal"
                    title="Ganti komponen"
                >
                    <RefreshCw class="h-3.5 w-3.5" />
                    <span>Ganti</span>
                </button>
                <button
                    type="button"
                    class="btn-remove"
                    @click="clear"
                    :title="removable ? 'Hapus baris ini' : 'Hapus komponen'"
                >
                    <X class="h-3.5 w-3.5" />
                </button>
            </div>
        </div>

        <!-- Empty state -->
        <div v-else class="slot-empty-action">
            <p v-if="hasError" class="slot-error-msg">
                ⚠ Komponen ini wajib dipilih.
            </p>
            <div class="btn-pick-group">
                <button type="button" class="btn-pick" @click="openModal">
                    <Plus class="h-4 w-4" />
                    Pilih Komponen
                </button>
                <span v-if="filterHint" class="filter-count">
                    {{ options.length }} tersedia
                </span>
            </div>
        </div>
    </div>

    <ComponentPickerModal
        :open="modalOpen"
        :slot-label="slot.label"
        :slot-icon="slot.icon"
        :options="options"
        :filter-hint="filterHint ?? undefined"
        @select="onSelect"
        @close="modalOpen = false"
    />
</template>

<style scoped>
.slot-row {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 0.875rem 1rem;
    border-radius: 10px;
    border: 1.5px solid #e2e8f0;
    background: #f8fafc;
    transition:
        border-color 0.15s,
        background 0.15s;
    flex-wrap: wrap;
}

.slot-filled {
    border-color: #93c5fd;
    background: #eff6ff;
}

.slot-warning {
    border-color: #fcd34d;
    background: #fffbeb;
}

.slot-error {
    border-color: #fca5a5;
    background: #fef2f2;
}

/* Slot label section */
.slot-label-col {
    display: flex;
    align-items: center;
    gap: 0.625rem;
    min-width: 180px;
    flex-shrink: 0;
}

.slot-emoji {
    font-size: 1.375rem;
    line-height: 1;
    flex-shrink: 0;
}

.slot-label-text {
    display: flex;
    flex-direction: column;
    gap: 1px;
}

.slot-name {
    font-size: 0.8125rem;
    font-weight: 700;
    color: #334155;
    text-transform: uppercase;
    letter-spacing: 0.04em;
}

.slot-required {
    color: #ef4444;
    margin-left: 2px;
}

.slot-optional {
    font-size: 0.6875rem;
    color: #94a3b8;
    font-style: italic;
    font-weight: 400;
    text-transform: none;
    letter-spacing: 0;
}

.slot-filter-hint {
    font-size: 0.6375rem;
    color: #0369a1;
    font-weight: 500;
    text-transform: none;
    letter-spacing: 0;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 160px;
}

/* Selected state */
.slot-selected {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    flex: 1;
    flex-wrap: wrap;
}

.sku-thumb {
    width: 44px;
    height: 44px;
    flex-shrink: 0;
    border-radius: 8px;
    overflow: hidden;
    border: 1px solid #dbeafe;
    background: #fff;
}

.sku-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.sku-img-placeholder {
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #bfdbfe;
}

.placeholder-icon {
    width: 1.25rem;
    height: 1.25rem;
}

.sku-info {
    flex: 1;
    min-width: 0;
}

.sku-name {
    font-size: 0.875rem;
    font-weight: 600;
    color: #1e293b;
    margin: 0;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.sku-meta {
    font-size: 0.75rem;
    color: #64748b;
    margin: 0.125rem 0 0;
}

.sku-brand {
    font-weight: 600;
    color: #475569;
}

.sku-variant {
    color: #94a3b8;
}

.sku-price {
    font-size: 0.875rem;
    font-weight: 700;
    color: #1d4ed8;
    white-space: nowrap;
    flex-shrink: 0;
    text-align: right;
}

.sku-price-unit {
    display: block;
    font-size: 0.625rem;
    font-weight: 500;
    color: #94a3b8;
}

/* Qty stepper — hanya untuk slot multi (RAM/Storage) */
.sku-qty {
    display: flex;
    align-items: center;
    gap: 2px;
    flex-shrink: 0;
    border: 1.5px solid #cbd5e1;
    border-radius: 6px;
    background: #fff;
    overflow: hidden;
}

.qty-btn {
    width: 24px;
    height: 26px;
    border: none;
    background: none;
    color: #475569;
    font-size: 0.875rem;
    font-weight: 700;
    cursor: pointer;
    line-height: 1;
}

.qty-btn:hover:not(:disabled) {
    background: #eff6ff;
    color: #2563eb;
}

.qty-btn:disabled {
    opacity: 0.35;
    cursor: not-allowed;
}

.qty-value {
    min-width: 18px;
    text-align: center;
    font-size: 0.75rem;
    font-weight: 700;
    color: #1e293b;
}

.slot-label-ghost {
    opacity: 0.7;
}

.sku-actions {
    display: flex;
    align-items: center;
    gap: 0.375rem;
    flex-shrink: 0;
}

.btn-change {
    display: flex;
    align-items: center;
    gap: 0.25rem;
    padding: 0.3125rem 0.625rem;
    font-size: 0.75rem;
    font-weight: 600;
    border: 1.5px solid #93c5fd;
    border-radius: 6px;
    background: #fff;
    color: #2563eb;
    cursor: pointer;
    transition:
        background 0.15s,
        border-color 0.15s;
}

.btn-change:hover {
    background: #dbeafe;
    border-color: #60a5fa;
}

.btn-remove {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 28px;
    height: 28px;
    border: 1.5px solid #fca5a5;
    border-radius: 6px;
    background: #fff;
    color: #ef4444;
    cursor: pointer;
    transition:
        background 0.15s,
        border-color 0.15s;
}

.btn-remove:hover {
    background: #fee2e2;
    border-color: #f87171;
}

/* Empty state */
.slot-empty-action {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    flex: 1;
    justify-content: flex-end;
}

.slot-error-msg {
    font-size: 0.75rem;
    color: #ef4444;
    font-weight: 500;
    margin: 0;
}

.btn-pick-group {
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    gap: 2px;
}

.btn-pick {
    display: flex;
    align-items: center;
    gap: 0.375rem;
    padding: 0.4375rem 0.875rem;
    font-size: 0.8125rem;
    font-weight: 600;
    border: 1.5px dashed #93c5fd;
    border-radius: 8px;
    background: #fff;
    color: #3b82f6;
    cursor: pointer;
    transition:
        background 0.15s,
        border-color 0.15s,
        color 0.15s;
}

.btn-pick:hover {
    background: #eff6ff;
    border-color: #3b82f6;
    color: #1d4ed8;
}

.slot-error .btn-pick {
    border-color: #fca5a5;
    color: #ef4444;
}

.slot-error .btn-pick:hover {
    background: #fef2f2;
    border-color: #f87171;
}

.filter-count {
    font-size: 0.625rem;
    color: #0369a1;
    font-weight: 600;
    text-align: right;
}
</style>
