<script setup lang="ts">
import { discountedPrice } from '@/lib/discount';
import SearchSelectDropdown, {
    SelectOption,
} from '@/components/discounts/SearchSelectDropdown.vue';
import InputCurrency from '@/components/ui/input/InputCurrency.vue';
import { useIntersectionObserver } from '@vueuse/core';
import {
    Check,
    DollarSign,
    Loader2,
    Package,
    Percent,
    RotateCcw,
    Search,
    SlidersHorizontal,
    Tag,
    X,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

export interface SkuOption {
    id: string;
    product_name: string;
    product_code?: string | null;
    sku_code?: string | null;
    variant: string;
    category_name?: string | null;
    brand_name?: string | null;
    image: string | null;
    price: number;
}

export interface PresetSetting {
    type: 'percentage' | 'fixed';
    value: number | '';
    max_qty: number | '' | null;
}

const props = withDefaults(
    defineProps<{
        open: boolean;
        options: SkuOption[];
        excludedIds?: string[];
    }>(),
    {
        excludedIds: () => [],
    },
);

const emit = defineEmits<{
    (
        e: 'apply',
        payload: {
            selectedSkus: SkuOption[];
            preset: {
                type: 'percentage' | 'fixed';
                value: number;
                max_qty: number | null;
            };
        },
    ): void;
    (e: 'close'): void;
}>();

// ─── Filter & Search State ───────────────────────────────────────────
const query = ref('');
const selectedBrand = ref('');
const selectedCategory = ref('');

// ─── Preset Settings (Set Awal Diskon) ───────────────────────────────
const presetType = ref<'percentage' | 'fixed'>('percentage');
const presetValue = ref<number | ''>(10);
const presetMaxQty = ref<number | ''>('');
const showPresetSettings = ref(true);

// ─── Selection State ────────────────────────────────────────────────
const localSelectedIds = ref<string[]>([]);

// ─── Available Options (Exclude Already Added) ───────────────────────
const availableOptions = computed(() => {
    const excludedSet = new Set(props.excludedIds);
    return props.options.filter((opt) => !excludedSet.has(opt.id));
});

// Reset / Init when modal opens
watch(
    () => props.open,
    (isOpen) => {
        if (isOpen) {
            query.value = '';
            selectedBrand.value = '';
            selectedCategory.value = '';
            localSelectedIds.value = [];
            visibleCount.value = PAGE_SIZE;
        }
    },
);

const resetFilters = () => {
    query.value = '';
    selectedBrand.value = '';
    selectedCategory.value = '';
};

// ─── Categories & Brands Options with Counts ─────────────────────────
const categoryOptions = computed<SelectOption[]>(() => {
    const counts: Record<string, number> = {};
    for (const opt of availableOptions.value) {
        if (opt.category_name) {
            counts[opt.category_name] = (counts[opt.category_name] || 0) + 1;
        }
    }
    return Object.keys(counts)
        .sort((a, b) => a.localeCompare(b))
        .map((cat) => ({
            label: cat,
            value: cat,
            count: counts[cat],
        }));
});

const brandOptions = computed<SelectOption[]>(() => {
    const counts: Record<string, number> = {};
    for (const opt of availableOptions.value) {
        if (opt.brand_name) {
            counts[opt.brand_name] = (counts[opt.brand_name] || 0) + 1;
        }
    }
    return Object.keys(counts)
        .sort((a, b) => a.localeCompare(b))
        .map((brand) => ({
            label: brand,
            value: brand,
            count: counts[brand],
        }));
});

// ─── Filtered Items ──────────────────────────────────────────────────
const filtered = computed(() => {
    const q = query.value.toLowerCase().trim();
    return availableOptions.value.filter((p) => {
        const matchSearch =
            !q ||
            p.product_name.toLowerCase().includes(q) ||
            (p.variant && p.variant.toLowerCase().includes(q)) ||
            (p.product_code && p.product_code.toLowerCase().includes(q)) ||
            (p.sku_code && p.sku_code.toLowerCase().includes(q)) ||
            (p.brand_name && p.brand_name.toLowerCase().includes(q)) ||
            (p.category_name && p.category_name.toLowerCase().includes(q));

        const matchBrand =
            !selectedBrand.value || p.brand_name === selectedBrand.value;
        const matchCategory =
            !selectedCategory.value || p.category_name === selectedCategory.value;

        return matchSearch && matchBrand && matchCategory;
    });
});

// ─── Scroll Load / Lazy Rendering ────────────────────────────────────
const PAGE_SIZE = 24;
const visibleCount = ref(PAGE_SIZE);
const scrollSentinelRef = ref<HTMLElement | null>(null);

const visibleOptions = computed(() =>
    filtered.value.slice(0, visibleCount.value),
);

const loadMore = () => {
    if (visibleCount.value < filtered.value.length) {
        visibleCount.value = Math.min(
            visibleCount.value + PAGE_SIZE,
            filtered.value.length,
        );
    }
};

const onScroll = (e: Event) => {
    const el = e.target as HTMLElement;
    if (el.scrollTop + el.clientHeight >= el.scrollHeight - 80) {
        loadMore();
    }
};

// Intersection Observer for smooth auto lazy-loading on scroll
useIntersectionObserver(
    scrollSentinelRef,
    ([{ isIntersecting }]) => {
        if (isIntersecting) {
            loadMore();
        }
    },
    { threshold: 0.1 },
);

watch([query, selectedBrand, selectedCategory], () => {
    visibleCount.value = PAGE_SIZE;
});

// ─── Formatting & Images ─────────────────────────────────────────────
const fmt = (n: number) => 'Rp ' + Math.round(n).toLocaleString('id-ID');
const imgSrc = (image: string | null) =>
    !image
        ? '/images/default.jpg'
        : image.startsWith('/') || image.startsWith('http')
          ? image
          : `/storage/${image}`;

const onImgError = (e: Event) => {
    (e.target as HTMLImageElement).src = '/images/default.jpg';
};

// ─── Selection Actions (O(1) Set lookup) ─────────────────────────────
const selectedIdSet = computed(() => new Set(localSelectedIds.value));

const isSelected = (id: string) => selectedIdSet.value.has(id);

const toggleSelection = (skuId: string) => {
    const set = new Set(localSelectedIds.value);
    if (set.has(skuId)) {
        set.delete(skuId);
    } else {
        set.add(skuId);
    }
    localSelectedIds.value = Array.from(set);
};

const selectAllFiltered = () => {
    const currentSet = new Set(localSelectedIds.value);
    for (const p of filtered.value) {
        currentSet.add(p.id);
    }
    localSelectedIds.value = Array.from(currentSet);
};

const clearAllSelection = () => {
    localSelectedIds.value = [];
};

// Price Estimation with Preset
const calculateEstimatedPrice = (basePrice: number) => {
    const val = Number(presetValue.value) || 0;
    if (val <= 0) return basePrice;
    const v =
        presetType.value === 'percentage' ? Math.min(100, Math.max(0, val)) : val;
    return discountedPrice(presetType.value, v, basePrice);
};

// Apply and Submit
const handleApply = () => {
    if (localSelectedIds.value.length === 0) return;

    const selectedSet = new Set(localSelectedIds.value);
    const selectedSkus = props.options.filter((sku) => selectedSet.has(sku.id));

    const val = Number(presetValue.value) || 0;
    const maxQty =
        presetMaxQty.value !== '' && presetMaxQty.value !== null
            ? Number(presetMaxQty.value)
            : null;

    emit('apply', {
        selectedSkus,
        preset: {
            type: presetType.value,
            value: val,
            max_qty: maxQty,
        },
    });

    emit('close');
};

const close = () => {
    emit('close');
};
</script>

<template>
    <Teleport to="body">
        <Transition name="modal-fade">
            <div v-if="open" class="modal-backdrop" @click.self="close">
                <div class="modal-container">
                    <!-- ── Modal Header ── -->
                    <div class="modal-header">
                        <div class="header-left">
                            <div class="header-icon-box">
                                <Tag class="h-5 w-5 text-primary" />
                            </div>
                            <div>
                                <h2 class="modal-title">Pilih Produk Diskon</h2>
                                <p class="modal-subtitle">
                                    Pilih produk/varian yang ingin ditambahkan ke promo diskon.
                                </p>
                            </div>
                        </div>
                        <div class="header-right">
                            <span class="header-counter-badge">
                                {{ availableOptions.length }} produk tersedia
                            </span>
                            <button
                                type="button"
                                class="btn-close-modal"
                                @click="close"
                                aria-label="Tutup Modal"
                            >
                                <X class="h-5 w-5" />
                            </button>
                        </div>
                    </div>

                    <!-- ── Preset Section (Set Awal Diskon) ── -->
                    <div class="preset-section">
                        <div class="preset-header">
                            <div class="flex items-center gap-2">
                                <SlidersHorizontal class="h-4 w-4 text-primary" />
                                <span class="font-semibold text-slate-800 text-xs sm:text-sm">
                                    Set Awal Diskon (Otomatis terisi ke produk yang dipilih)
                                </span>
                            </div>
                            <button
                                type="button"
                                class="text-xs text-primary font-medium hover:underline flex items-center gap-1"
                                @click="showPresetSettings = !showPresetSettings"
                            >
                                <SlidersHorizontal class="h-3 w-3" />
                                {{ showPresetSettings ? 'Sembunyikan' : 'Buka Pengaturan' }}
                            </button>
                        </div>

                        <div v-show="showPresetSettings" class="preset-body">
                            <div class="preset-grid">
                                <!-- Tipe Diskon -->
                                <div class="preset-col">
                                    <label class="preset-label">Tipe Diskon</label>
                                    <div class="preset-toggle-group">
                                        <button
                                            type="button"
                                            :class="[
                                                'preset-toggle-btn',
                                                presetType === 'percentage' ? 'active' : '',
                                            ]"
                                            @click="presetType = 'percentage'"
                                        >
                                            <Percent class="h-3.5 w-3.5" />
                                            <span>Persen (%)</span>
                                        </button>
                                        <button
                                            type="button"
                                            :class="[
                                                'preset-toggle-btn',
                                                presetType === 'fixed' ? 'active' : '',
                                            ]"
                                            @click="presetType = 'fixed'"
                                        >
                                            <DollarSign class="h-3.5 w-3.5" />
                                            <span>Nominal (Rp)</span>
                                        </button>
                                    </div>
                                </div>

                                <!-- Nilai Potongan -->
                                <div class="preset-col">
                                    <label class="preset-label">
                                        {{ presetType === 'percentage' ? 'Persentase Diskon' : 'Potongan Harga' }}
                                    </label>
                                    <div v-if="presetType === 'percentage'" class="relative">
                                        <input
                                            type="number"
                                            v-model.number="presetValue"
                                            placeholder="cth. 10"
                                            min="0"
                                            max="100"
                                            step="0.1"
                                            class="preset-input pr-8"
                                        />
                                        <span class="preset-input-suffix">%</span>
                                    </div>
                                    <InputCurrency
                                        v-else
                                        v-model="presetValue"
                                        placeholder="cth. 50.000"
                                        class="h-[38px] text-sm font-semibold text-primary"
                                    />
                                </div>

                                <!-- Maksimal Qty -->
                                <div class="preset-col">
                                    <label class="preset-label">
                                        Maks. Qty Promo <span class="text-slate-400 font-normal">(Opsional)</span>
                                    </label>
                                    <input
                                        type="number"
                                        v-model.number="presetMaxQty"
                                        placeholder="Tanpa batas"
                                        min="1"
                                        class="preset-input"
                                    />
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ── Filter & Search Area (Search + Search-Select Dropdowns) ── -->
                    <div class="modal-search-area">
                        <div class="filter-controls-row">
                            <!-- Search Input -->
                            <div class="search-wrapper">
                                <Search class="search-icon" />
                                <input
                                    v-model="query"
                                    type="text"
                                    class="search-input"
                                    placeholder="Cari nama produk, varian, SKU..."
                                />
                                <button
                                    v-if="query"
                                    type="button"
                                    class="search-clear"
                                    @click="query = ''"
                                    title="Bersihkan pencarian"
                                >
                                    <X class="h-3.5 w-3.5" />
                                </button>
                            </div>

                            <!-- Search Select: Kategori -->
                            <SearchSelectDropdown
                                v-if="categoryOptions.length > 0"
                                v-model="selectedCategory"
                                :options="categoryOptions"
                                label-prefix="Kategori"
                                placeholder="Semua"
                                search-placeholder="Cari kategori..."
                            />

                            <!-- Search Select: Brand -->
                            <SearchSelectDropdown
                                v-if="brandOptions.length > 0"
                                v-model="selectedBrand"
                                :options="brandOptions"
                                label-prefix="Brand"
                                placeholder="Semua"
                                search-placeholder="Cari brand..."
                            />

                            <!-- Tombol Reset Filter -->
                            <button
                                v-if="selectedCategory || selectedBrand || query"
                                type="button"
                                class="btn-reset-filter"
                                @click="resetFilters"
                                title="Reset semua filter"
                            >
                                <RotateCcw class="h-3.5 w-3.5" />
                                <span>Reset</span>
                            </button>
                        </div>

                        <!-- Active Filter Chips -->
                        <div
                            v-if="selectedCategory || selectedBrand"
                            class="active-filter-bar"
                        >
                            <span class="active-label">Filter aktif:</span>
                            <span v-if="selectedCategory" class="active-badge">
                                Kategori: <strong>{{ selectedCategory }}</strong>
                                <button
                                    type="button"
                                    @click="selectedCategory = ''"
                                    class="badge-remove"
                                    title="Hapus filter kategori"
                                >
                                    <X class="h-3 w-3" />
                                </button>
                            </span>
                            <span v-if="selectedBrand" class="active-badge">
                                Brand: <strong>{{ selectedBrand }}</strong>
                                <button
                                    type="button"
                                    @click="selectedBrand = ''"
                                    class="badge-remove"
                                    title="Hapus filter brand"
                                >
                                    <X class="h-3 w-3" />
                                </button>
                            </span>
                        </div>
                    </div>

                    <!-- ── Product Grid Body with Lazy Loading ── -->
                    <div class="modal-body" @scroll="onScroll">
                        <!-- Empty State -->
                        <div v-if="filtered.length === 0" class="empty-state">
                            <Package class="empty-icon" />
                            <p class="empty-text">Produk tidak ditemukan.</p>
                            <p class="empty-sub">
                                Coba ubah kata kunci pencarian atau sesuaikan filter kategori/brand.
                            </p>
                        </div>

                        <!-- Grid -->
                        <div v-else class="product-grid">
                            <button
                                type="button"
                                v-for="(sku, i) in visibleOptions"
                                :key="sku.id"
                                class="product-card"
                                :class="{ 'is-selected': isSelected(sku.id) }"
                                @click="toggleSelection(sku.id)"
                            >
                                <!-- Thumbnail Image with Lazy Loading -->
                                <div class="card-image">
                                    <span class="card-index">{{ i + 1 }}</span>
                                    <img
                                        :src="imgSrc(sku.image)"
                                        @error="onImgError"
                                        :alt="sku.product_name"
                                        class="card-img"
                                        loading="lazy"
                                    />
                                    <!-- Selected Overlay & Checkmark -->
                                    <div
                                        v-if="isSelected(sku.id)"
                                        class="selected-overlay"
                                    >
                                        <div class="checkmark-circle">
                                            <Check class="h-4 w-4 text-white stroke-[3]" />
                                        </div>
                                    </div>
                                </div>

                                <!-- Card Content -->
                                <div class="card-body">
                                    <p class="card-name" :title="sku.product_name">
                                        {{ sku.product_name }}
                                    </p>
                                    
                                    <div class="card-meta">
                                        <span v-if="sku.brand_name" class="card-tag font-semibold text-slate-700">
                                            {{ sku.brand_name }}
                                        </span>
                                        <span v-if="sku.variant" class="card-tag">
                                            {{ sku.variant }}
                                        </span>
                                        <span v-if="sku.category_name" class="card-tag">
                                            {{ sku.category_name }}
                                        </span>
                                    </div>

                                    <!-- Price Section -->
                                    <div class="card-pricing">
                                        <div class="card-base-price">
                                            {{ fmt(sku.price) }}
                                        </div>
                                        <div
                                            v-if="Number(presetValue) > 0"
                                            class="card-est-price"
                                        >
                                            <span class="text-xs font-semibold text-primary">
                                                {{ fmt(calculateEstimatedPrice(sku.price)) }}
                                            </span>
                                            <span class="card-discount-badge">
                                                -{{ presetType === 'percentage' ? `${presetValue}%` : fmt(Number(presetValue)) }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </button>
                        </div>

                        <!-- ── Scroll Sentinel & Lazy Load Indicator ── -->
                        <div ref="scrollSentinelRef" class="py-3">
                            <div
                                v-if="visibleOptions.length < filtered.length"
                                class="lazy-load-indicator"
                            >
                                <Loader2 class="h-4 w-4 animate-spin text-primary" />
                                <span>
                                    Memuat lebih banyak produk... ({{ visibleOptions.length }} dari {{ filtered.length }})
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- ── Modal Footer ── -->
                    <div class="modal-footer">
                        <div class="footer-left">
                            <div class="selected-summary">
                                <span class="selected-count-badge">
                                    {{ localSelectedIds.length }}
                                </span>
                                <span class="text-slate-600 font-medium text-xs sm:text-sm">
                                    produk dipilih
                                </span>
                            </div>

                            <div class="footer-divider"></div>

                            <div class="flex items-center gap-2 flex-wrap">
                                <button
                                    type="button"
                                    class="btn-quick-select"
                                    :disabled="filtered.length === 0"
                                    @click="selectAllFiltered"
                                >
                                    Pilih Semua ({{ filtered.length }})
                                </button>
                                <button
                                    v-if="localSelectedIds.length > 0"
                                    type="button"
                                    class="btn-quick-deselect"
                                    @click="clearAllSelection"
                                >
                                    Hapus Semua
                                </button>
                            </div>
                        </div>

                        <div class="footer-actions">
                            <button
                                type="button"
                                class="btn-cancel"
                                @click="close"
                            >
                                Batal
                            </button>
                            <button
                                type="button"
                                class="btn-apply"
                                :disabled="localSelectedIds.length === 0"
                                @click="handleApply"
                            >
                                <Check class="h-4 w-4" />
                                <span>Gunakan Produk ({{ localSelectedIds.length }})</span>
                            </button>
                        </div>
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
    background: rgba(15, 23, 42, 0.6);
    backdrop-filter: blur(4px);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 9999;
    padding: 1rem;
}

.modal-container {
    background: #ffffff;
    border-radius: 18px;
    width: 100%;
    max-width: 960px;
    height: 90vh;
    max-height: 850px;
    display: flex;
    flex-direction: column;
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
    overflow: hidden;
    border: 1px solid #e2e8f0;
}

/* Header */
.modal-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 1rem 1.5rem;
    border-bottom: 1px solid #e2e8f0;
    background: #ffffff;
    flex-shrink: 0;
}

.header-left {
    display: flex;
    align-items: center;
    gap: 0.875rem;
}

.header-icon-box {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 2.5rem;
    height: 2.5rem;
    border-radius: 10px;
    background: #eff6ff;
    border: 1px solid #dbeafe;
    flex-shrink: 0;
}

.modal-title {
    font-size: 1.125rem;
    font-weight: 700;
    color: #0f172a;
    margin: 0;
    line-height: 1.25;
}

.modal-subtitle {
    font-size: 0.75rem;
    color: #64748b;
    margin: 0.125rem 0 0;
}

.header-right {
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.header-counter-badge {
    font-size: 0.75rem;
    font-weight: 600;
    color: #475569;
    background: #f1f5f9;
    padding: 0.25rem 0.625rem;
    border-radius: 9999px;
    border: 1px solid #e2e8f0;
}

.btn-close-modal {
    background: transparent;
    border: none;
    cursor: pointer;
    color: #64748b;
    padding: 0.375rem;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.15s;
}

.btn-close-modal:hover {
    background: #f1f5f9;
    color: #0f172a;
}

/* Preset Section */
.preset-section {
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
    padding: 0.75rem 1.5rem;
    flex-shrink: 0;
}

.preset-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.preset-body {
    margin-top: 0.625rem;
    padding-top: 0.625rem;
    border-top: 1px dashed #cbd5e1;
}

.preset-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 0.875rem;
    align-items: flex-end;
}

.preset-col {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
}

.preset-label {
    font-size: 0.6875rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: #475569;
}

.preset-toggle-group {
    display: flex;
    background: #e2e8f0;
    border-radius: 8px;
    padding: 2px;
    height: 38px;
}

.preset-toggle-btn {
    flex: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.375rem;
    font-size: 0.75rem;
    font-weight: 600;
    border: none;
    background: transparent;
    color: #64748b;
    border-radius: 6px;
    cursor: pointer;
    transition: all 0.15s;
}

.preset-toggle-btn.active {
    background: #ffffff;
    color: #0284c7;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
}

.preset-input {
    height: 38px;
    padding: 0 0.75rem;
    font-size: 0.875rem;
    font-weight: 600;
    color: #0f172a;
    background: #ffffff;
    border: 1.5px solid #cbd5e1;
    border-radius: 8px;
    outline: none;
    transition: border-color 0.15s, box-shadow 0.15s;
    width: 100%;
}

.preset-input:focus {
    border-color: #0284c7;
    box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.12);
}

.preset-input-suffix {
    position: absolute;
    right: 0.75rem;
    top: 50%;
    transform: translateY(-50%);
    font-size: 0.8125rem;
    font-weight: 700;
    color: #0284c7;
    pointer-events: none;
}

/* Search and Filters */
.modal-search-area {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
    padding: 0.75rem 1.5rem;
    border-bottom: 1px solid #e2e8f0;
    background: #ffffff;
    flex-shrink: 0;
    position: relative;
    z-index: 10;
}

.filter-controls-row {
    display: flex;
    align-items: center;
    gap: 0.625rem;
    flex-wrap: wrap;
}

.search-wrapper {
    display: flex;
    align-items: center;
    gap: 0.625rem;
    background: #ffffff;
    border: 1.5px solid #e2e8f0;
    border-radius: 9px;
    padding: 0.45rem 0.75rem;
    flex: 1;
    min-width: 220px;
    height: 38px;
    transition: border-color 0.15s, box-shadow 0.15s;
}

.search-wrapper:focus-within {
    border-color: #0284c7;
    box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.1);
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
    color: #0f172a;
}

.search-input::placeholder {
    color: #94a3b8;
}

.search-clear {
    background: transparent;
    border: none;
    color: #94a3b8;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 0.125rem;
    border-radius: 4px;
}

.search-clear:hover {
    color: #475569;
}

.btn-reset-filter {
    display: inline-flex;
    align-items: center;
    gap: 0.375rem;
    height: 38px;
    padding: 0 0.75rem;
    font-size: 0.75rem;
    font-weight: 600;
    color: #64748b;
    background: #ffffff;
    border: 1.5px solid #e2e8f0;
    border-radius: 9px;
    cursor: pointer;
    transition: all 0.15s;
    white-space: nowrap;
}

.btn-reset-filter:hover {
    background: #fef2f2;
    color: #ef4444;
    border-color: #fca5a5;
}

.active-filter-bar {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    flex-wrap: wrap;
    padding-top: 0.25rem;
}

.active-label {
    font-size: 0.6875rem;
    font-weight: 700;
    text-transform: uppercase;
    color: #94a3b8;
}

.active-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.375rem;
    padding: 0.1875rem 0.5rem;
    font-size: 0.6875rem;
    font-weight: 500;
    background: #eff6ff;
    color: #1e40af;
    border: 1px solid #bfdbfe;
    border-radius: 6px;
}

.badge-remove {
    background: none;
    border: none;
    color: #3b82f6;
    cursor: pointer;
    display: flex;
    align-items: center;
    padding: 0;
}

.badge-remove:hover {
    color: #ef4444;
}

/* Grid Body */
.modal-body {
    overflow-y: auto;
    flex: 1;
    padding: 1.25rem;
    background: #f8fafc;
}

.empty-state {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 4rem 1rem;
    text-align: center;
}

.empty-icon {
    width: 3.5rem;
    height: 3.5rem;
    color: #94a3b8;
    margin-bottom: 0.75rem;
    opacity: 0.5;
}

.empty-text {
    font-size: 1rem;
    font-weight: 600;
    color: #475569;
    margin: 0;
}

.empty-sub {
    font-size: 0.8125rem;
    color: #94a3b8;
    margin-top: 0.25rem;
}

.product-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
    gap: 0.875rem;
}

.product-card {
    display: flex;
    flex-direction: column;
    background: #ffffff;
    border: 1.5px solid #e2e8f0;
    border-radius: 12px;
    cursor: pointer;
    text-align: left;
    transition: all 0.15s ease-in-out;
    overflow: hidden;
    position: relative;
    user-select: none;
}

.product-card:hover {
    border-color: #0284c7;
    transform: translateY(-2px);
    box-shadow: 0 8px 20px -4px rgba(2, 132, 199, 0.15);
}

.product-card.is-selected {
    border-color: #0284c7;
    background: #f0f9ff;
    box-shadow: 0 0 0 2px #0284c7;
}

.card-image {
    position: relative;
    width: 100%;
    aspect-ratio: 1 / 1;
    background: #f1f5f9;
    border-bottom: 1px solid #e2e8f0;
    overflow: hidden;
}

.card-img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    padding: 0.5rem;
    transition: transform 0.2s;
}

.product-card:hover .card-img {
    transform: scale(1.04);
}

.card-index {
    position: absolute;
    top: 0.375rem;
    left: 0.375rem;
    z-index: 1;
    min-width: 20px;
    height: 20px;
    padding: 0 4px;
    border-radius: 9999px;
    background: rgba(15, 23, 42, 0.65);
    color: #ffffff;
    font-size: 0.625rem;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: center;
}

.selected-overlay {
    position: absolute;
    inset: 0;
    background: rgba(2, 132, 199, 0.15);
    display: flex;
    align-items: center;
    justify-content: center;
    backdrop-filter: blur(1px);
}

.checkmark-circle {
    background: #0284c7;
    border-radius: 9999px;
    padding: 0.35rem;
    box-shadow: 0 2px 8px rgba(2, 132, 199, 0.4);
    display: flex;
    align-items: center;
    justify-content: center;
}

.card-body {
    padding: 0.75rem;
    display: flex;
    flex-direction: column;
    flex: 1;
    gap: 0.35rem;
}

.card-name {
    font-size: 0.8125rem;
    font-weight: 600;
    color: #1e293b;
    margin: 0;
    line-height: 1.35;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.card-variant {
    font-size: 0.6875rem;
    color: #64748b;
    margin: 0;
    font-weight: 500;
    line-height: 1.2;
}

.card-meta {
    display: flex;
    align-items: center;
    gap: 0.25rem;
    flex-wrap: wrap;
    margin-top: auto;
    padding-top: 0.35rem;
}

.card-tag {
    font-size: 0.625rem;
    font-weight: 600;
    color: #475569;
    background: #f1f5f9;
    padding: 0.125rem 0.375rem;
    border-radius: 4px;
    border: 1px solid #e2e8f0;
}

.card-pricing {
    margin-top: 0.35rem;
    padding-top: 0.35rem;
    border-top: 1px dashed #e2e8f0;
}

.card-base-price {
    font-size: 0.75rem;
    font-weight: 600;
    color: #64748b;
}

.card-est-price {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.25rem;
    margin-top: 0.125rem;
}

.card-discount-badge {
    font-size: 0.625rem;
    font-weight: 700;
    color: #dc2626;
    background: #fee2e2;
    padding: 0.0625rem 0.3125rem;
    border-radius: 4px;
}

.lazy-load-indicator {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    padding: 0.75rem;
    font-size: 0.75rem;
    color: #64748b;
    font-weight: 500;
    background: #ffffff;
    border-radius: 8px;
    border: 1px dashed #cbd5e1;
    margin: 0.5rem auto 0;
    max-width: 400px;
}

/* Footer */
.modal-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0.875rem 1.5rem;
    border-top: 1px solid #e2e8f0;
    background: #ffffff;
    flex-shrink: 0;
    gap: 1rem;
    flex-wrap: wrap;
}

.footer-left {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    flex-wrap: wrap;
}

.selected-summary {
    display: flex;
    align-items: center;
    gap: 0.375rem;
}

.selected-count-badge {
    font-size: 0.875rem;
    font-weight: 700;
    color: #0284c7;
    background: #e0f2fe;
    padding: 0.125rem 0.5rem;
    border-radius: 9999px;
}

.footer-divider {
    width: 1px;
    height: 1.25rem;
    background: #e2e8f0;
}

.btn-quick-select {
    font-size: 0.75rem;
    font-weight: 600;
    color: #0284c7;
    background: #f0f9ff;
    border: 1px solid #bae6fd;
    padding: 0.375rem 0.75rem;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.15s;
}

.btn-quick-select:hover:not(:disabled) {
    background: #e0f2fe;
    border-color: #7dd3fc;
}

.btn-quick-select:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

.btn-quick-deselect {
    font-size: 0.75rem;
    font-weight: 600;
    color: #dc2626;
    background: #fef2f2;
    border: 1px solid #fecaca;
    padding: 0.375rem 0.75rem;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.15s;
}

.btn-quick-deselect:hover {
    background: #fee2e2;
}

.footer-actions {
    display: flex;
    align-items: center;
    gap: 0.625rem;
    margin-left: auto;
}

.btn-cancel {
    height: 38px;
    padding: 0 1rem;
    font-size: 0.8125rem;
    font-weight: 600;
    color: #475569;
    background: #ffffff;
    border: 1.5px solid #e2e8f0;
    border-radius: 9px;
    cursor: pointer;
    transition: all 0.15s;
}

.btn-cancel:hover {
    background: #f8fafc;
    color: #0f172a;
}

.btn-apply {
    height: 38px;
    padding: 0 1.25rem;
    font-size: 0.8125rem;
    font-weight: 600;
    color: #ffffff;
    background: #0284c7;
    border: none;
    border-radius: 9px;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    transition: all 0.15s;
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
}

.btn-apply:hover:not(:disabled) {
    background: #0369a1;
}

.btn-apply:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

/* Modal Transition */
.modal-fade-enter-active,
.modal-fade-leave-active {
    transition: opacity 0.2s ease;
}

.modal-fade-enter-from,
.modal-fade-leave-to {
    opacity: 0;
}
</style>
