<script setup lang="ts">
import {
    Filter,
    Package,
    Search,
    SlidersHorizontal,
    Wallet,
    X,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

interface SkuOption {
    id: string;
    product_id: string;
    name: string;
    brand: string;
    category: string;
    price: number;
    stock?: number;
    variant: string;
    image_url: string | null;
}

const props = defineProps<{
    open: boolean;
    slotLabel: string;
    slotIcon: string;
    options: SkuOption[];
    filterHint?: string;
    /**
     * Konteks admin: nomor urut kartu ditampilkan, dan SKU stok kosong tetap
     * boleh dipilih (paket sering disiapkan sebelum stok masuk).
     */
    admin?: boolean;
}>();

const emit = defineEmits<{
    (e: 'select', skuId: string): void;
    (e: 'close'): void;
}>();

const query = ref('');
const selectedBrand = ref('');
const selectedPrice = ref<number | null>(null);

/** Ringkas untuk label chip: 850rb, 1,2 jt, 12 jt. */
const ringkasHarga = (n: number) => {
    if (n >= 1_000_000) {
        const jt = n / 1_000_000;
        return `Rp ${(jt >= 10 ? Math.round(jt) : Math.round(jt * 10) / 10)
            .toString()
            .replace('.', ',')} jt`;
    }
    return `Rp ${Math.round(n / 1000)}rb`;
};

/**
 * Rentang harga dihitung dari sebaran harga slot ini sendiri, bukan angka tetap.
 * Rentang tetap tidak berguna di sini: slot GPU isinya belasan juta sementara
 * slot kipas ratusan ribu — satu set angka yang sama akan bikin sebagian besar
 * tombol kosong. Batasnya diambil dari kuartil supaya tiap rentang dijamin ada
 * isinya.
 */
const priceRanges = computed(() => {
    const harga = props.options
        .map((o) => Number(o.price) || 0)
        .filter((n) => n > 0)
        .sort((a, b) => a - b);

    // Terlalu sedikit pilihan, atau harganya seragam — filternya tidak berguna.
    if (harga.length < 8 || harga[0] === harga[harga.length - 1]) return [];

    const q = (bagian: number) => harga[Math.floor(harga.length * bagian)];
    const batas = [...new Set([q(0.33), q(0.66)])];
    if (!batas.length) return [];

    const hasil: { label: string; min: number; max: number | null }[] = [];
    let bawah = 0;
    batas.forEach((b) => {
        hasil.push({
            label: bawah === 0 ? `≤ ${ringkasHarga(b)}` : `${ringkasHarga(bawah)} – ${ringkasHarga(b)}`,
            min: bawah,
            max: b,
        });
        bawah = b;
    });
    hasil.push({ label: `≥ ${ringkasHarga(bawah)}`, min: bawah, max: null });

    return hasil;
});

const brands = computed(() => {
    const all = props.options.map((o) => o.brand).filter(Boolean);
    return [...new Set(all)].sort((a, b) => a.localeCompare(b));
});

const filtered = computed(() => {
    const q = query.value.toLowerCase().trim();
    return props.options.filter((p) => {
        const nameLower = (p.name || '').toLowerCase();
        const brandLower = (p.brand || '').toLowerCase();
        const variantLower = (p.variant || '').toLowerCase();

        const matchSearch =
            !q ||
            nameLower.includes(q) ||
            brandLower.includes(q) ||
            variantLower.includes(q);
        const matchBrand =
            !selectedBrand.value || p.brand === selectedBrand.value;

        let matchPrice = true;
        if (selectedPrice.value !== null) {
            const r = priceRanges.value[selectedPrice.value];
            if (r) {
                const h = Number(p.price) || 0;
                matchPrice = h >= r.min && (r.max === null || h < r.max);
            }
        }

        return matchSearch && matchBrand && matchPrice;
    });
});

// Scroll loading (lazy rendering) settings
const PAGE_SIZE = 16;
const visibleCount = ref(PAGE_SIZE);
const visibleOptions = computed(() =>
    filtered.value.slice(0, visibleCount.value),
);

const onScroll = (e: Event) => {
    const el = e.target as HTMLElement;
    if (el.scrollTop + el.clientHeight >= el.scrollHeight - 32) {
        visibleCount.value = Math.min(
            visibleCount.value + PAGE_SIZE,
            filtered.value.length,
        );
    }
};

watch([query, selectedBrand, selectedPrice, () => props.open], () => {
    visibleCount.value = PAGE_SIZE;
});

const fmt = (n: number) => 'Rp ' + Math.round(n).toLocaleString('id-ID');

// ponytail: stock undefined = payload lama tanpa kolom stok → anggap tersedia.
const isOut = (sku: SkuOption) => sku.stock !== undefined && sku.stock <= 0;

const select = (id: string) => {
    emit('select', id);
    emit('close');
    query.value = '';
    selectedBrand.value = '';
    selectedPrice.value = null;
};

const close = () => {
    emit('close');
    query.value = '';
    selectedBrand.value = '';
    selectedPrice.value = null;
};
</script>

<template>
    <Teleport to="body">
        <Transition name="modal-fade">
            <div v-if="open" class="modal-backdrop" @click.self="close">
                <div class="modal-container">
                    <!-- Header -->
                    <div class="modal-header">
                        <div class="header-slot-info">
                            <span class="slot-icon">{{ slotIcon }}</span>
                            <div>
                                <p class="modal-title-label">Pilih Komponen</p>
                                <p class="modal-slot-name">{{ slotLabel }}</p>
                            </div>
                        </div>
                        <div class="header-right">
                            <span class="header-count"
                                >{{ filtered.length }} produk</span
                            >
                            <button
                                type="button"
                                class="btn-close-modal"
                                @click="close"
                            >
                                <X class="h-5 w-5" />
                            </button>
                        </div>
                    </div>

                    <!-- Filter hint banner -->
                    <div v-if="filterHint" class="filter-banner">
                        <Filter class="h-3.5 w-3.5 shrink-0" />
                        <span>{{ filterHint }}</span>
                    </div>

                    <!-- Search + Brand filter -->
                    <div class="modal-search-area">
                        <div class="search-wrapper">
                            <Search class="search-icon" />
                            <input
                                v-model="query"
                                type="text"
                                class="search-input"
                                placeholder="Cari nama produk, brand, atau varian..."
                                autofocus
                            />
                            <span
                                v-if="query"
                                class="search-clear"
                                @click="query = ''"
                                >×</span
                            >
                        </div>

                        <div v-if="brands.length > 0" class="brand-filter">
                            <SlidersHorizontal
                                class="h-3.5 w-3.5 shrink-0 text-slate-400"
                            />
                            <div class="brand-chips">
                                <button
                                    type="button"
                                    class="brand-chip"
                                    :class="{ active: !selectedBrand }"
                                    @click="selectedBrand = ''"
                                >
                                    Semua
                                </button>
                                <button
                                    type="button"
                                    v-for="brand in brands"
                                    :key="brand"
                                    class="brand-chip"
                                    :class="{ active: selectedBrand === brand }"
                                    @click="selectedBrand = brand"
                                >
                                    {{ brand }}
                                </button>
                            </div>
                        </div>

                        <!-- Rentang harga — batasnya mengikuti sebaran harga
                             slot ini, jadi tiap tombol dijamin ada isinya. -->
                        <div
                            v-if="priceRanges.length > 0"
                            class="brand-filter price-filter"
                        >
                            <Wallet
                                class="h-3.5 w-3.5 shrink-0 text-slate-400"
                            />
                            <div class="brand-chips">
                                <button
                                    type="button"
                                    class="brand-chip"
                                    :class="{ active: selectedPrice === null }"
                                    @click="selectedPrice = null"
                                >
                                    Semua Harga
                                </button>
                                <button
                                    type="button"
                                    v-for="(r, i) in priceRanges"
                                    :key="r.label"
                                    class="brand-chip"
                                    :class="{ active: selectedPrice === i }"
                                    @click="
                                        selectedPrice =
                                            selectedPrice === i ? null : i
                                    "
                                >
                                    {{ r.label }}
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Product Grid -->
                    <div class="modal-body" @scroll="onScroll">
                        <div v-if="filtered.length === 0" class="empty-state">
                            <Package class="empty-icon" />
                            <p class="empty-text">Produk tidak ditemukan.</p>
                            <p class="empty-sub">
                                Coba kata kunci atau filter yang berbeda.
                            </p>
                        </div>

                        <div v-else class="product-grid">
                            <button
                                type="button"
                                v-for="(sku, i) in visibleOptions"
                                :key="sku.id"
                                class="product-card"
                                :class="{ 'is-out': isOut(sku) && !admin }"
                                :disabled="isOut(sku) && !admin"
                                :title="isOut(sku) ? 'Stok habis' : undefined"
                                @click="select(sku.id)"
                            >
                                <div class="card-image">
                                    <span v-if="admin" class="card-index">{{
                                        i + 1
                                    }}</span>
                                    <img
                                        v-if="sku.image_url"
                                        :src="sku.image_url"
                                        :alt="sku.name"
                                        class="card-img"
                                    />
                                    <div v-else class="card-img-placeholder">
                                        <Package class="placeholder-icon" />
                                    </div>
                                    <span v-if="isOut(sku)" class="out-badge"
                                        >Stok Habis</span
                                    >
                                </div>
                                <div class="card-body">
                                    <p class="card-name">{{ sku.name }}</p>
                                    <p class="card-meta">
                                        <span
                                            v-if="sku.brand"
                                            class="card-brand"
                                            >{{ sku.brand }}</span
                                        >
                                        <span
                                            v-if="sku.variant"
                                            class="card-variant"
                                        >
                                            · {{ sku.variant }}</span
                                        >
                                    </p>
                                    <p class="card-price">
                                        {{ fmt(sku.price) }}
                                    </p>
                                </div>
                            </button>
                        </div>

                        <p
                            v-if="visibleOptions.length < filtered.length"
                            class="scroll-loading-text"
                        >
                            Scroll untuk memuat lebih banyak... ({{
                                visibleOptions.length
                            }}/{{ filtered.length }})
                        </p>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>

<style scoped>
.modal-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(0, 0, 0, 0.55);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 9999;
    padding: 1rem;
}

.modal-container {
    background: #fff;
    border-radius: 16px;
    width: 100%;
    max-width: 860px;
    max-height: 88vh;
    display: flex;
    flex-direction: column;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.25);
    overflow: hidden;
}

/* Header */
.modal-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 1.125rem 1.5rem;
    border-bottom: 1px solid #e2e8f0;
    flex-shrink: 0;
}

.header-slot-info {
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.slot-icon {
    font-size: 1.75rem;
    line-height: 1;
}

.modal-title-label {
    font-size: 0.6875rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: #94a3b8;
    margin: 0;
}

.modal-slot-name {
    font-size: 1.0625rem;
    font-weight: 700;
    color: #1e293b;
    margin: 0;
}

.header-right {
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.header-count {
    font-size: 0.75rem;
    color: #94a3b8;
    font-weight: 500;
}

.btn-close-modal {
    background: none;
    border: none;
    cursor: pointer;
    color: #64748b;
    padding: 0.375rem;
    border-radius: 8px;
    display: flex;
    align-items: center;
    transition:
        background 0.15s,
        color 0.15s;
}

.btn-close-modal:hover {
    background: #f1f5f9;
    color: #1e293b;
}

/* Filter hint */
.filter-banner {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.5rem 1.5rem;
    background: #e0f2fe;
    border-bottom: 1px solid #bae6fd;
    font-size: 0.75rem;
    font-weight: 500;
    color: #0369a1;
    flex-shrink: 0;
}

/* Search area */
.modal-search-area {
    display: flex;
    flex-direction: column;
    gap: 0.625rem;
    padding: 0.875rem 1.5rem;
    border-bottom: 1px solid #e2e8f0;
    flex-shrink: 0;
}

.search-wrapper {
    display: flex;
    align-items: center;
    gap: 0.625rem;
    background: #f8fafc;
    border: 1.5px solid #e2e8f0;
    border-radius: 10px;
    padding: 0.5rem 0.875rem;
    transition: border-color 0.15s;
}

.search-wrapper:focus-within {
    border-color: #3b82f6;
    background: #fff;
}

.search-icon {
    width: 1rem;
    height: 1rem;
    color: #94a3b8;
    flex-shrink: 0;
}

.search-input {
    border: none;
    background: transparent;
    outline: none;
    width: 100%;
    font-size: 0.875rem;
    color: #1e293b;
}

.search-input::placeholder {
    color: #94a3b8;
}

.search-clear {
    font-size: 1.125rem;
    color: #94a3b8;
    cursor: pointer;
    line-height: 1;
    flex-shrink: 0;
    user-select: none;
}

.search-clear:hover {
    color: #475569;
}

/* Brand chips */
/* Baris kedua (harga) diberi jarak dari baris brand di atasnya. */
.price-filter {
    margin-top: 0.5rem;
}

.brand-filter {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.brand-chips {
    display: flex;
    gap: 0.375rem;
    flex-wrap: wrap;
}

.brand-chip {
    padding: 0.1875rem 0.625rem;
    font-size: 0.6875rem;
    font-weight: 500;
    border: 1.5px solid #e2e8f0;
    border-radius: 20px;
    background: #fff;
    color: #64748b;
    cursor: pointer;
    transition: all 0.15s;
    white-space: nowrap;
}

.brand-chip:hover {
    border-color: #93c5fd;
    color: #2563eb;
    background: #eff6ff;
}

.brand-chip.active {
    background: #2563eb;
    color: #fff;
    border-color: #2563eb;
}

/* Body / grid */
.modal-body {
    overflow-y: auto;
    flex: 1;
    padding: 1rem 1.25rem;
}

.empty-state {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 3rem 1rem;
    color: #94a3b8;
}

.empty-icon {
    width: 3rem;
    height: 3rem;
    margin-bottom: 0.75rem;
    opacity: 0.5;
}

.empty-text {
    font-size: 0.9375rem;
    font-weight: 600;
    margin: 0;
    color: #64748b;
}

.empty-sub {
    font-size: 0.8125rem;
    margin: 0.25rem 0 0;
    color: #94a3b8;
}

.product-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(175px, 1fr));
    gap: 0.75rem;
}

.product-card {
    display: flex;
    flex-direction: column;
    background: #fff;
    border: 1.5px solid #e2e8f0;
    border-radius: 10px;
    cursor: pointer;
    text-align: left;
    transition:
        border-color 0.15s,
        transform 0.15s,
        box-shadow 0.15s;
    overflow: hidden;
}

.product-card:hover {
    border-color: #3b82f6;
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(59, 130, 246, 0.15);
}

.product-card.is-out {
    cursor: not-allowed;
    opacity: 0.55;
}

.product-card.is-out:hover {
    border-color: #e2e8f0;
    transform: none;
    box-shadow: none;
}

.card-image {
    position: relative;
    width: 100%;
    aspect-ratio: 1 / 1;
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
    overflow: hidden;
}

.card-index {
    position: absolute;
    top: 0.25rem;
    left: 0.25rem;
    z-index: 1;
    min-width: 18px;
    padding: 0 4px;
    border-radius: 20px;
    background: rgba(15, 23, 42, 0.6);
    color: #fff;
    font-size: 0.625rem;
    font-weight: 700;
    line-height: 18px;
    text-align: center;
}

.out-badge {
    position: absolute;
    top: 0.375rem;
    right: 0.375rem;
    padding: 0.125rem 0.5rem;
    border-radius: 20px;
    background: #ef4444;
    color: #fff;
    font-size: 0.625rem;
    font-weight: 700;
    letter-spacing: 0.02em;
}

.card-img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    padding: 0.375rem;
}

.card-img-placeholder {
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #cbd5e1;
}

.placeholder-icon {
    width: 2rem;
    height: 2rem;
}

.card-body {
    padding: 0.625rem 0.75rem;
    display: flex;
    flex-direction: column;
    gap: 0.125rem;
}

.card-name {
    font-size: 0.8125rem;
    font-weight: 600;
    color: #1e293b;
    margin: 0;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    line-height: 1.4;
}

.card-meta {
    font-size: 0.6875rem;
    color: #64748b;
    margin: 0;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.card-brand {
    font-weight: 600;
    color: #475569;
}

.card-variant {
    color: #94a3b8;
}

.card-price {
    font-size: 0.875rem;
    font-weight: 700;
    color: #1d4ed8;
    margin: 0.25rem 0 0;
}

.scroll-loading-text {
    margin-top: 1rem;
    text-align: center;
    font-size: 0.75rem;
    color: #94a3b8;
}

/* Transition */
.modal-fade-enter-active,
.modal-fade-leave-active {
    transition: opacity 0.2s ease;
}

.modal-fade-enter-active .modal-container,
.modal-fade-leave-active .modal-container {
    transition:
        transform 0.2s ease,
        opacity 0.2s ease;
}

.modal-fade-enter-from,
.modal-fade-leave-to {
    opacity: 0;
}

.modal-fade-enter-from .modal-container,
.modal-fade-leave-to .modal-container {
    transform: translateY(16px);
    opacity: 0;
}
</style>
