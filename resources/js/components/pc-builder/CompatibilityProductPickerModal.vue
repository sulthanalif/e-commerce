<script setup lang="ts">
import { Check, Package, RotateCcw, Search, X } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

interface SlotProduct {
    id: string;
    name: string;
    product_code: string | null;
    category_name: string;
    brand_name: string | null;
    image: string | null;
}

const props = withDefaults(
    defineProps<{
        open: boolean;
        slotLabel: string;
        slotIcon: string;
        options: SlotProduct[];
        multiple?: boolean;
        /**
         * Judul modal di atas nama slot.
         */
        titleLabel?: string;
        modelValue?: string | string[]; // string for single, string[] for multiple
    }>(),
    {
        multiple: false,
        modelValue: () => [],
    },
);

const emit = defineEmits<{
    (e: 'select', value: string | string[]): void;
    (e: 'close'): void;
}>();

const query = ref('');
const selectedBrand = ref('');
const selectedCategory = ref('');

// Temporary state for multiple selection
const localSelectedIds = ref<string[]>([]);

// Synchronize localSelectedIds when modal opens/changes
watch(
    () => props.open,
    (isOpen) => {
        if (isOpen) {
            query.value = '';
            selectedBrand.value = '';
            selectedCategory.value = '';
            visibleCount.value = PAGE_SIZE;
            if (props.multiple) {
                localSelectedIds.value = Array.isArray(props.modelValue)
                    ? [...props.modelValue]
                    : props.modelValue
                      ? [props.modelValue as string]
                      : [];
            }
        }
    },
);

const resetFilters = () => {
    query.value = '';
    selectedBrand.value = '';
    selectedCategory.value = '';
};

const brands = computed(() => {
    const all = props.options.map((o) => o.brand_name).filter(Boolean);
    return [...new Set(all)].sort((a, b) => (a ?? '').localeCompare(b ?? ''));
});

const categories = computed(() => {
    const all = props.options.map((o) => o.category_name).filter(Boolean);
    return [...new Set(all)].sort((a, b) => (a ?? '').localeCompare(b ?? ''));
});

const filtered = computed(() => {
    const q = query.value.toLowerCase().trim();
    return props.options.filter((p) => {
        const matchSearch =
            !q ||
            p.name.toLowerCase().includes(q) ||
            (p.product_code ?? '').toLowerCase().includes(q) ||
            (p.brand_name ?? '').toLowerCase().includes(q) ||
            (p.category_name ?? '').toLowerCase().includes(q);
        const matchBrand =
            !selectedBrand.value || p.brand_name === selectedBrand.value;
        const matchCategory =
            !selectedCategory.value || p.category_name === selectedCategory.value;
        return matchSearch && matchBrand && matchCategory;
    });
});

// Scroll load (lazy rendering) settings
const PAGE_SIZE = 16;
const visibleCount = ref(PAGE_SIZE);
const visibleOptions = computed(() =>
    filtered.value.slice(0, visibleCount.value),
);

const onScroll = (e: Event) => {
    const el = e.target as HTMLElement;
    // Trigger load when scrolled near the bottom (within 32px)
    if (el.scrollTop + el.clientHeight >= el.scrollHeight - 32) {
        visibleCount.value = Math.min(
            visibleCount.value + PAGE_SIZE,
            filtered.value.length,
        );
    }
};

watch([query, selectedBrand, selectedCategory], () => {
    visibleCount.value = PAGE_SIZE;
});

const fmtCode = (code: string | null) => (code ? `${code}` : '-');
// Sebagian pemanggil sudah mengirim URL siap pakai (diawali "/"), sisanya path storage mentah.
const imgSrc = (image: string | null) =>
    !image
        ? '/images/default.jpg'
        : image.startsWith('/')
          ? image
          : `/storage/${image}`;
const onImgError = (e: Event) => {
    (e.target as HTMLImageElement).src = '/images/default.jpg';
};

// Handle selecting a product
const handleProductClick = (product: SlotProduct) => {
    if (props.multiple) {
        const idx = localSelectedIds.value.indexOf(product.id);
        if (idx > -1) {
            localSelectedIds.value.splice(idx, 1);
        } else {
            localSelectedIds.value.push(product.id);
        }
        // Tiap klik langsung diteruskan ke induk. Modal sering tertutup tak
        // sengaja (klik di luar), dan sebelumnya pilihan ikut hilang.
        emit('select', [...localSelectedIds.value]);
    } else {
        emit('select', product.id);
        emit('close');
    }
};

const isSelected = (id: string) => {
    if (props.multiple) {
        return localSelectedIds.value.includes(id);
    }
    return props.modelValue === id;
};

const selectAllFiltered = () => {
    const currentSet = new Set(localSelectedIds.value);
    filtered.value.forEach((p) => currentSet.add(p.id));
    localSelectedIds.value = Array.from(currentSet);
    emit('select', [...localSelectedIds.value]);
};

const deselectAllFiltered = () => {
    const currentFilteredIds = new Set(filtered.value.map((p) => p.id));
    localSelectedIds.value = localSelectedIds.value.filter((id) => !currentFilteredIds.has(id));
    emit('select', [...localSelectedIds.value]);
};

const saveMultiple = () => {
    emit('select', localSelectedIds.value);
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
                    <!-- Header -->
                    <div class="modal-header">
                        <div class="header-slot-info">
                            <span v-if="slotIcon" class="slot-icon">{{ slotIcon }}</span>
                            <div>
                                <p class="modal-title-label">
                                    {{
                                        titleLabel ?? 'Pilih Produk'
                                    }}
                                </p>
                                <p class="modal-slot-name">{{ slotLabel }}</p>
                            </div>
                        </div>
                        <div class="header-right">
                            <span class="header-count"
                                >{{ filtered.length }} produk ditemukan</span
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

                    <!-- Search + Category + Brand filter row -->
                    <div class="modal-search-area">
                        <div class="filter-controls-row">
                            <!-- Search input -->
                            <div class="search-wrapper">
                                <Search class="search-icon" />
                                <input
                                    v-model="query"
                                    type="text"
                                    class="search-input"
                                    placeholder="Cari nama atau kode produk..."
                                    autofocus
                                />
                                <span
                                    v-if="query"
                                    class="search-clear"
                                    @click="query = ''"
                                    >×</span
                                >
                            </div>

                            <!-- Dropdown Kategori -->
                            <select
                                v-if="categories.length > 0"
                                v-model="selectedCategory"
                                class="filter-dropdown"
                            >
                                <option value="">Semua Kategori ({{ categories.length }})</option>
                                <option
                                    v-for="cat in categories"
                                    :key="cat"
                                    :value="cat"
                                >
                                    {{ cat }}
                                </option>
                            </select>

                            <!-- Dropdown Brand (tampil jika ada lebih dari 1 brand) -->
                            <select
                                v-if="brands.length > 1"
                                v-model="selectedBrand"
                                class="filter-dropdown"
                            >
                                <option value="">Semua Brand ({{ brands.length }})</option>
                                <option
                                    v-for="b in brands"
                                    :key="b"
                                    :value="b"
                                >
                                    {{ b }}
                                </option>
                            </select>

                            <!-- Tombol Reset Filter -->
                            <button
                                v-if="selectedCategory || selectedBrand || query"
                                type="button"
                                class="btn-reset-filter"
                                @click="resetFilters"
                                title="Reset semua filter dan pencarian"
                            >
                                <RotateCcw class="h-3.5 w-3.5" />
                                <span>Reset</span>
                            </button>
                        </div>

                        <!-- Active filter indicator -->
                        <div
                            v-if="selectedCategory || selectedBrand"
                            class="active-filter-bar"
                        >
                            <span class="active-label">Filter aktif:</span>
                            <span
                                v-if="selectedCategory"
                                class="active-badge"
                            >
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
                            <span
                                v-if="selectedBrand"
                                class="active-badge"
                            >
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
                                :class="{ 'is-selected': isSelected(sku.id) }"
                                @click="handleProductClick(sku)"
                            >
                                <div class="card-image">
                                    <span class="card-index">{{ i + 1 }}</span>
                                    <img
                                        :src="imgSrc(sku.image)"
                                        @error="onImgError"
                                        :alt="sku.name"
                                        loading="lazy"
                                        class="card-img"
                                    />
                                    <div
                                        v-if="isSelected(sku.id)"
                                        class="selected-overlay"
                                    >
                                        <div class="checkmark-circle">
                                            <Check class="h-4 w-4 text-white" />
                                        </div>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <p class="card-name">{{ sku.name }}</p>
                                    <p class="card-meta">
                                        <span
                                            v-if="sku.brand_name"
                                            class="card-brand"
                                            >{{ sku.brand_name }}</span
                                        >
                                        <span class="card-code">
                                            ·
                                            {{
                                                fmtCode(sku.product_code)
                                            }}</span
                                        >
                                        <span class="card-category">
                                            · {{ sku.category_name }}</span
                                        >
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

                    <!-- Footer (Only for multi-select) -->
                    <div v-if="multiple" class="modal-footer">
                        <div class="footer-left">
                            <div class="selected-summary">
                                <span class="font-semibold text-slate-700">{{
                                    localSelectedIds.length
                                }}</span>
                                produk dipilih
                            </div>
                            <div class="footer-divider"></div>
                            <button
                                type="button"
                                class="btn-select-all"
                                @click="selectAllFiltered"
                            >
                                Pilih Semua ({{ filtered.length }})
                            </button>
                            <button
                                type="button"
                                class="btn-deselect-all"
                                @click="deselectAllFiltered"
                            >
                                Hapus Semua
                            </button>
                        </div>
                        <div class="footer-actions">
                            <button
                                type="button"
                                class="btn-cancel"
                                @click="close"
                            >
                                Tutup
                            </button>
                            <button
                                type="button"
                                class="btn-save"
                                @click="saveMultiple"
                            >
                                Selesai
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

/* Search area */
.modal-search-area {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
    padding: 0.875rem 1.5rem;
    border-bottom: 1px solid #e2e8f0;
    background: #fcfcfd;
    flex-shrink: 0;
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
    background: #fff;
    border: 1.5px solid #e2e8f0;
    border-radius: 10px;
    padding: 0.5rem 0.875rem;
    flex: 1;
    min-width: 220px;
    transition: border-color 0.15s, box-shadow 0.15s;
}

.search-wrapper:focus-within {
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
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

.filter-dropdown {
    height: 38px;
    padding: 0 2rem 0 0.875rem;
    font-size: 0.8125rem;
    font-weight: 500;
    color: #334155;
    background-color: #fff;
    border: 1.5px solid #e2e8f0;
    border-radius: 10px;
    outline: none;
    cursor: pointer;
    transition: border-color 0.15s, box-shadow 0.15s;
    appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%2364748b' stroke-width='2'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' d='M19 9l-7 7-7-7'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 0.65rem center;
    background-size: 0.875rem;
    min-width: 160px;
}

.filter-dropdown:focus,
.filter-dropdown:hover {
    border-color: #3b82f6;
}

.btn-reset-filter {
    display: inline-flex;
    align-items: center;
    gap: 0.375rem;
    height: 38px;
    padding: 0 0.875rem;
    font-size: 0.75rem;
    font-weight: 600;
    color: #64748b;
    background: #fff;
    border: 1.5px solid #e2e8f0;
    border-radius: 10px;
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
    letter-spacing: 0.05em;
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

.active-badge strong {
    font-weight: 700;
}

.badge-remove {
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 0;
    background: none;
    border: none;
    color: #3b82f6;
    cursor: pointer;
}

.badge-remove:hover {
    color: #ef4444;
}

/* Body / grid */
.modal-body {
    overflow-y: auto;
    flex: 1;
    padding: 1.25rem;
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

.product-card.is-selected {
    border-color: #3b82f6;
    background: #eff6ff;
}

.card-image {
    position: relative;
    width: 100%;
    aspect-ratio: 1 / 1;
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
    overflow: hidden;
}

.card-img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    padding: 0.375rem;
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

.selected-overlay {
    position: absolute;
    inset: 0;
    background: rgba(59, 130, 246, 0.15);
    display: flex;
    align-items: center;
    justify-content: center;
}

.checkmark-circle {
    background: #3b82f6;
    border-radius: 50%;
    padding: 0.25rem;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2);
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
    margin: 0.25rem 0 0;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.card-brand {
    font-weight: 600;
    color: #475569;
}

.card-code {
    font-weight: 600;
    color: #475569;
}

.card-category {
    color: #94a3b8;
}

.scroll-loading-text {
    margin-top: 1rem;
    text-align: center;
    font-size: 0.75rem;
    color: #94a3b8;
}

/* Footer */
.modal-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 1rem 1.5rem;
    border-top: 1px solid #e2e8f0;
    background: #f8fafc;
    flex-shrink: 0;
}

.selected-summary {
    font-size: 0.875rem;
    color: #64748b;
}

.footer-actions {
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.btn-cancel {
    padding: 0.5rem 1rem;
    font-size: 0.8125rem;
    font-weight: 600;
    color: #64748b;
    background: #fff;
    border: 1.5px solid #e2e8f0;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.15s;
}

.btn-cancel:hover {
    background: #f1f5f9;
    border-color: #cbd5e1;
    color: #334155;
}

.btn-save {
    padding: 0.5rem 1.25rem;
    font-size: 0.8125rem;
    font-weight: 700;
    color: #fff;
    background: #2563eb;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    transition: background 0.15s;
}

.btn-save:hover {
    background: #1d4ed8;
}

.footer-left {
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.footer-divider {
    width: 1px;
    height: 16px;
    background: #e2e8f0;
}

.btn-select-all {
    padding: 0.375rem 0.75rem;
    font-size: 0.75rem;
    font-weight: 600;
    color: #2563eb;
    background: #eff6ff;
    border: 1.5px solid #bfdbfe;
    border-radius: 6px;
    cursor: pointer;
    transition: all 0.15s;
}

.btn-select-all:hover {
    background: #dbeafe;
    border-color: #93c5fd;
}

.btn-deselect-all {
    padding: 0.375rem 0.75rem;
    font-size: 0.75rem;
    font-weight: 600;
    color: #ef4444;
    background: #fef2f2;
    border: 1.5px solid #fca5a5;
    border-radius: 6px;
    cursor: pointer;
    transition: all 0.15s;
}

.btn-deselect-all:hover {
    background: #fee2e2;
    border-color: #f87171;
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
