<script setup lang="ts">
import { discountBadge } from '@/lib/discount';
import AddToCartModal, {
    type ModalProduct,
} from '@/Components/frontend/AddToCartModal.vue';
import { useWishlist } from '@/composables/useWishlist';
import LandingLayout from '@/layouts/LandingLayout.vue';
import type { PaginatedResponse } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { debounce } from 'lodash';
import { computed, onMounted, onUnmounted, ref } from 'vue';

const { isInWishlist, toggleItem: toggleWishlist } = useWishlist();

const modalProduct = ref<ModalProduct | null>(null);

// ─── Types ────────────────────────────────────────────────────
interface ProductProp {
    id: string;
    sku_id?: string;
    name: string;
    brand: string;
    brand_slug: string;
    category: string;
    image: string;
    min_price: number;
    best_original_price?: number | null;
    discount_type?: 'percentage' | 'fixed' | null;
    discount_value?: number | null;
    discounted_price?: number | null;
    discount_label?: string | null;
    rating: number;
    reviews: number;
    sold: number;
    specs: string[];
    skus?: import('@/composables/useCart').ProductSkuData[];
}

interface CategoryProp {
    id: string;
    name: string;
    slug: string;
    children?: { id: string; name: string; slug: string; count?: number }[];
}

interface BrandProp {
    id: string;
    name: string;
    slug: string;
    count?: number;
}

interface ShopFilters {
    categories?: string[];
    brands?: string[];
    price_min?: number | null;
    price_max?: number | null;
    rating?: number | null;
    q?: string | null;
    sort?: string;
    on_sale?: boolean;
}

// Internal product type used by filter/cart logic
type Product = {
    id: string;
    sku_id?: string;
    name: string;
    brand: string;
    brand_slug: string;
    price: number;
    originalPrice?: number | null;
    image: string;
    specs: string[];
    skus?: import('@/composables/useCart').ProductSkuData[];
    badge?: string;
    badgeType?: string;
    rating: number;
    reviews: number;
    category: string;
    sold: number;
};

const props = defineProps<{
    products?: PaginatedResponse<ProductProp>;
    categories?: CategoryProp[];
    brands?: BrandProp[];
    filters?: ShopFilters;
}>();

// ─── Map DB products to internal Product shape ─────────────────
const mapDbProduct = (p: ProductProp): Product => {
    const price = p.discounted_price != null ? p.discounted_price : p.min_price;
    const originalPrice =
        p.discounted_price != null
            ? (p.best_original_price ?? p.min_price)
            : null;
    let badge: string | undefined;
    let badgeType: string | undefined;
    const sale =
        originalPrice != null
            ? discountBadge(originalPrice, price, p.discount_label)
            : null;
    if (sale) {
        badgeType = 'sale';
        badge = sale;
    }
    return {
        id: p.id,
        sku_id: p.sku_id,
        name: p.name,
        brand: p.brand,
        brand_slug: p.brand_slug,
        price,
        originalPrice,
        image: p.image,
        specs: p.specs,
        badge,
        badgeType,
        rating: p.rating,
        reviews: p.reviews,
        category: p.category,
        sold: p.sold,
        skus: p.skus ?? [],
    };
};

// ─── Product Data (already filtered/sorted/paginated server-side) ───
// Sama dengan App\Support\Seo::shop().
const pageTitle = computed(() => {
    const { categories = [], brands = [], q, on_sale } = props.filters ?? {};
    const slugs = [...categories, ...brands];
    if (slugs.length === 1 && !q && !on_sale) {
        const options: { name: string; slug: string }[] = categories.length
            ? (props.categories ?? []).flatMap((c) => [c, ...(c.children ?? [])])
            : (props.brands ?? []);
        const name = options.find((o) => o.slug === slugs[0])?.name;
        if (name) return `Jual ${name} | Jaya PC Jakarta`;
    }
    return 'Toko Komponen PC Gaming — GPU, CPU, RAM, SSD | Jaya PC Jakarta';
});

const paginatedProducts = computed<Product[]>(() =>
    (props.products?.data ?? []).map(mapDbProduct),
);

// ─── Filter State — mirrors props.filters; changes trigger a server reload ───
const selectedCategories = ref<string[]>(props.filters?.categories ?? []);
const selectedBrands = ref<string[]>(props.filters?.brands ?? []);
const priceMin = ref<number | null>(props.filters?.price_min ?? null);
const priceMax = ref<number | null>(props.filters?.price_max ?? null);
const selectedRating = ref<number | null>(props.filters?.rating ?? null);
const searchQuery = ref(props.filters?.q ?? '');
const sortBy = ref(props.filters?.sort ?? 'terbaru');
const viewMode = ref<'grid' | 'list'>('grid');
const currentPage = ref(props.products?.current_page ?? 1);
const activeChip = ref(
    props.filters?.on_sale
        ? 'sale'
        : props.filters?.categories?.length === 1
          ? props.filters.categories[0]
          : 'all',
);

// ─── Server round-trip whenever a filter changes ─────────────────
const reload = () => {
    const params: Record<string, string | number | string[]> = {};
    if (selectedCategories.value.length)
        params.categories = selectedCategories.value;
    if (selectedBrands.value.length) params.brands = selectedBrands.value;
    if (priceMin.value !== null) params.price_min = priceMin.value;
    if (priceMax.value !== null) params.price_max = priceMax.value;
    if (selectedRating.value !== null) params.rating = selectedRating.value;
    if (searchQuery.value.trim()) params.q = searchQuery.value.trim();
    if (sortBy.value !== 'terbaru') params.sort = sortBy.value;
    if (activeChip.value === 'sale') params.on_sale = 1;
    if (currentPage.value > 1) params.page = currentPage.value;

    router.get(route('shop'), params, {
        preserveState: true,
        preserveScroll: true,
        only: ['products', 'filters'],
    });
};

const reloadDebounced = debounce(reload, 500);

// Any filter change other than page itself resets back to page 1
const applyFilterChange = () => {
    currentPage.value = 1;
    reload();
};
const applyFilterChangeDebounced = () => {
    currentPage.value = 1;
    reloadDebounced();
};

// ─── Category chips (dynamic from DB) ────────────────────────
const categoryIconMap: Record<string, string> = {
    gpu: 'fa-solid fa-microchip',
    cpu: 'fa-solid fa-cpu',
    ram: 'fa-solid fa-memory',
    storage: 'fa-solid fa-hard-drive',
    mobo: 'fa-solid fa-server',
    motherboard: 'fa-solid fa-server',
    'pc-case': 'fa-solid fa-wind',
    psu: 'fa-solid fa-plug',
    'pre-built': 'fa-solid fa-desktop',
    'pc-aio': 'fa-solid fa-desktop',
    cooling: 'fa-solid fa-snowflake',
    aksesoris: 'fa-solid fa-keyboard',
};

// Chip kategori di bawah judul. Di mobile daftarnya panjang sekali dan
// memakan hampir satu layar penuh sebelum produk terlihat, jadi dipangkas
// dengan tombol "Lainnya". Di desktop tetap tampil semua.
const CHIP_LIMIT_MOBILE = 10;
const chipsExpanded = ref(false);
const isMobileViewport = ref(false);

const catChips = computed(() => {
    const base = [{ key: 'all', icon: 'fa-solid fa-th-large', label: 'Semua' }];
    if (props.categories && props.categories.length > 0) {
        const children = props.categories
            .flatMap((cat) =>
                (cat.children ?? []).map((child) => ({
                    key: child.slug,
                    icon: categoryIconMap[child.slug] ?? 'fa-solid fa-box',
                    label: child.name,
                })),
            )
            .sort((a, b) => a.label.localeCompare(b.label));
        return [...base, ...children];
    }
    return [
        ...base,
        { key: 'gpu', icon: 'fa-solid fa-microchip', label: 'GPU' },
        { key: 'cpu', icon: 'fa-solid fa-cpu', label: 'Processor' },
        { key: 'ram', icon: 'fa-solid fa-memory', label: 'RAM' },
        { key: 'storage', icon: 'fa-solid fa-hard-drive', label: 'Storage' },
        { key: 'mobo', icon: 'fa-solid fa-server', label: 'Motherboard' },
        { key: 'pc-case', icon: 'fa-solid fa-wind', label: 'Cooler / Case' },
        { key: 'psu', icon: 'fa-solid fa-plug', label: 'PSU' },
        { key: 'pre-built', icon: 'fa-solid fa-desktop', label: 'Pre-Built' },
    ];
});

const setChip = (key: string) => {
    activeChip.value = key;
    selectedCategories.value = key === 'all' || key === 'sale' ? [] : [key];
    applyFilterChange();
};

// ─── Sidebar categories (dynamic from DB, counts computed server-side — global, unaffected by active filters) ───
const sidebarCategories = computed(() => {
    if (props.categories && props.categories.length > 0) {
        return props.categories
            .flatMap((cat) =>
                (cat.children ?? []).map((child) => ({
                    value: child.slug,
                    label: child.name,
                    count: child.count ?? 0,
                })),
            )
            .sort((a, b) => a.label.localeCompare(b.label));
    }
    return [] as { value: string; label: string; count: number }[];
});

// ─── Sidebar brands (dynamic from DB, counts computed server-side) ───
const sidebarBrands = computed(() => {
    if (props.brands && props.brands.length > 0) {
        return [...props.brands]
            .sort((a, b) => a.name.localeCompare(b.name))
            .map((b) => ({
                value: b.slug,
                label: b.name,
                count: b.count ?? 0,
            }));
    }
    return [] as { value: string; label: string; count: number }[];
});

// ─── Sidebar list limiting ("Lihat Semua") — selected items are
// pinned to the front so they stay visible within the initial slice ───
const SIDEBAR_LIST_LIMIT = 10;
const categoriesExpanded = ref(false);
const brandsExpanded = ref(false);

const pinSelectedFirst = <T extends { value: string }>(
    list: T[],
    selected: string[],
): T[] => {
    if (selected.length === 0) return list;
    const selectedSet = new Set(selected);
    return [
        ...list.filter((i) => selectedSet.has(i.value)),
        ...list.filter((i) => !selectedSet.has(i.value)),
    ];
};

const orderedCategories = computed(() =>
    pinSelectedFirst(sidebarCategories.value, selectedCategories.value),
);
const orderedBrands = computed(() =>
    pinSelectedFirst(sidebarBrands.value, selectedBrands.value),
);

const visibleChips = computed(() =>
    !isMobileViewport.value || chipsExpanded.value
        ? catChips.value
        : catChips.value.slice(0, CHIP_LIMIT_MOBILE),
);
// Dipakai panel filter mobile; desktop punya markup presetnya sendiri.
const pricePresets = [
    { label: 's/d Rp 1 jt', min: 0, max: 1000000 },
    { label: 'Rp 1 – 5 jt', min: 1000000, max: 5000000 },
    { label: 'Rp 5 – 15 jt', min: 5000000, max: 15000000 },
    { label: 'Rp 15 jt+', min: 15000000, max: null as number | null },
];

const hiddenChipCount = computed(() =>
    Math.max(0, catChips.value.length - CHIP_LIMIT_MOBILE),
);

// matchMedia, bukan sekadar innerWidth sekali baca: ikut menyesuaikan saat
// layar diputar atau jendela diubah ukurannya. Batasnya 767px, sama dengan
// breakpoint tempat sidebar filter disembunyikan.
let mqChips: MediaQueryList | null = null;
const onChipViewportChange = (e: MediaQueryListEvent | MediaQueryList) => {
    isMobileViewport.value = e.matches;
    if (!e.matches) chipsExpanded.value = false;
};

onMounted(() => {
    mqChips = window.matchMedia('(max-width: 767px)');
    onChipViewportChange(mqChips);
    mqChips.addEventListener('change', onChipViewportChange);
});

onUnmounted(() => mqChips?.removeEventListener('change', onChipViewportChange));

const visibleCategories = computed(() =>
    categoriesExpanded.value
        ? orderedCategories.value
        : orderedCategories.value.slice(0, SIDEBAR_LIST_LIMIT),
);
const visibleBrands = computed(() =>
    brandsExpanded.value
        ? orderedBrands.value
        : orderedBrands.value.slice(0, SIDEBAR_LIST_LIMIT),
);

// ─── Computed — filtering/sorting/pagination now happen server-side ───
const totalPages = computed(() => props.products?.last_page ?? 1);
const totalProducts = computed(() => props.products?.total ?? 0);

const activeFilterCount = computed(() => {
    let n = selectedCategories.value.length + selectedBrands.value.length;
    if (priceMin.value !== null) n++;
    if (priceMax.value !== null) n++;
    if (selectedRating.value !== null) n++;
    return n;
});

const pageNumbers = computed(() => {
    const pages: (number | '...')[] = [];
    const total = totalPages.value;
    const delta = 3;
    if (total <= delta * 2 + 5) {
        for (let i = 1; i <= total; i++) pages.push(i);
    } else {
        pages.push(1);
        if (currentPage.value > delta + 2) pages.push('...');
        for (
            let i = Math.max(2, currentPage.value - delta);
            i <= Math.min(total - 1, currentPage.value + delta);
            i++
        )
            pages.push(i);
        if (currentPage.value < total - delta - 1) pages.push('...');
        pages.push(total);
    }
    return pages;
});

// ─── Methods ──────────────────────────────────────────────────
const resetFilters = () => {
    router.get(route('shop'), {}, { preserveState: false });
};

const setPriceRange = (min: number | null, max: number | null) => {
    priceMin.value = min;
    priceMax.value = max;
    applyFilterChange();
};

const handleAddToCart = (p: Product) => {
    if (!p.skus?.length) return;
    modalProduct.value = {
        id: p.id,
        name: p.name,
        brand: p.brand,
        image: p.image,
        skus: p.skus,
    };
};

const isOutOfStock = (p: Product) =>
    !p.skus?.length || p.skus.every((s) => (s.stock ?? 0) <= 0);

const handleToggleWishlist = (p: Product) => {
    toggleWishlist({
        id: p.id,
        name: p.name,
        price: p.price,
        image: p.image,
        brand: p.brand,
    });
};

const goPage = (page: number | '...') => {
    if (typeof page === 'number') {
        currentPage.value = page;
        reload();
        document
            .getElementById('jp-shop-results')
            ?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
};

// ─── Helpers ──────────────────────────────────────────────────
const fmt = (p: number) => 'Rp ' + p.toLocaleString('id-ID');

const stars = (rating: number) => {
    const full = Math.floor(rating);
    const half = rating % 1 >= 0.5 ? 1 : 0;
    return { full, half, empty: 5 - full - half };
};

const badgeClass = (type?: string) => {
    const map: Record<string, string> = {
        flagship: 'jp-badge-flagship',
        sale: 'jp-badge-sale',
        new: 'jp-badge-new',
        hot: 'jp-badge-hot',
        value: 'jp-badge-value',
    };
    return type ? (map[type] ?? 'jp-badge-new') : '';
};
</script>

<template>
    <LandingLayout>
        <Head>
            <title>{{ pageTitle }}</title>
        </Head>

        <main id="jp-main-content" class="jp-page-main">
            <!-- Breadcrumb -->
            <div class="jp-breadcrumb-wrap" aria-label="Breadcrumb">
                <div class="jp-container">
                    <ol class="jp-breadcrumb-list">
                        <li class="jp-breadcrumb-item">
                            <Link href="/">Home</Link>
                        </li>
                        <li
                            class="jp-breadcrumb-item active"
                            aria-current="page"
                        >
                            Semua Produk
                        </li>
                    </ol>
                </div>
            </div>

            <!-- Shop Header -->
            <div class="jp-shop-header">
                <div class="jp-container">
                    <div class="jp-shop-header-inner">
                        <div>
                            <h1 class="jp-shop-page-title">Semua Produk</h1>
                            <p class="jp-shop-page-desc">
                                500+ produk komponen PC gaming &amp; office
                                terbaik dengan garansi resmi distributor
                            </p>
                            <!-- Category chips -->
                            <div class="jp-shop-cat-chips">
                                <button
                                    v-for="chip in visibleChips"
                                    :key="chip.key"
                                    type="button"
                                    :class="[
                                        'jp-shop-cat-chip',
                                        { active: activeChip === chip.key },
                                    ]"
                                    @click="setChip(chip.key)"
                                >
                                    <i
                                        :class="chip.icon"
                                        aria-hidden="true"
                                    ></i>
                                    {{ chip.label }}
                                </button>
                                <button
                                    v-if="isMobileViewport && hiddenChipCount > 0"
                                    type="button"
                                    class="jp-shop-cat-chip"
                                    @click="chipsExpanded = !chipsExpanded"
                                >
                                    <i
                                        :class="
                                            chipsExpanded
                                                ? 'fa-solid fa-chevron-up'
                                                : 'fa-solid fa-ellipsis'
                                        "
                                        aria-hidden="true"
                                    ></i>
                                    {{
                                        chipsExpanded
                                            ? 'Lebih sedikit'
                                            : `Lainnya (${hiddenChipCount})`
                                    }}
                                </button>
                                <button
                                    type="button"
                                    :class="[
                                        'jp-shop-cat-chip',
                                        { active: activeChip === 'sale' },
                                    ]"
                                    style="
                                        border-color: var(--jp-danger);
                                        color: var(--jp-danger);
                                    "
                                    @click="setChip('sale')"
                                >
                                    <i
                                        class="fa-solid fa-fire"
                                        aria-hidden="true"
                                    ></i>
                                    On Sale
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Shop Content -->
            <section class="jp-section jp-section-sm" aria-label="Produk">
                <div class="jp-container">
                    <!-- Toolbar -->
                    <div
                        class="jp-shop-toolbar"
                        role="toolbar"
                        aria-label="Kontrol tampilan produk"
                    >
                        <div class="jp-toolbar-left">
                            <!-- Mobile filter button -->
                            <button
                                class="jp-mobile-filter-btn"
                                type="button"
                                data-bs-toggle="offcanvas"
                                data-bs-target="#jpFilterOffcanvas"
                                aria-label="Buka filter"
                            >
                                <i
                                    class="fa-solid fa-filter"
                                    aria-hidden="true"
                                ></i>
                                Filter
                                <span
                                    v-if="activeFilterCount > 0"
                                    class="jp-nav-badge"
                                    style="
                                        position: relative;
                                        top: 0;
                                        right: 0;
                                        margin-left: 4px;
                                    "
                                    >{{ activeFilterCount }}</span
                                >
                            </button>
                            <span class="jp-toolbar-count">
                                Menampilkan
                                <strong>{{ totalProducts }} produk</strong>
                            </span>
                        </div>
                        <div class="jp-toolbar-right">
                            <select
                                class="jp-sort-select"
                                v-model="sortBy"
                                aria-label="Urutkan produk"
                                @change="applyFilterChange"
                            >
                                <option value="terbaru">Terbaru</option>
                                <option value="harga-asc">
                                    Harga: Terendah
                                </option>
                                <option value="harga-desc">
                                    Harga: Tertinggi
                                </option>
                                <option value="diskon">Diskon Tertinggi</option>
                                <option value="rating">Rating Tertinggi</option>
                                <option value="populer">Terlaris</option>
                            </select>
                            <div
                                class="jp-view-toggle"
                                role="group"
                                aria-label="Ubah tampilan"
                            >
                                <button
                                    :class="[
                                        'jp-view-btn',
                                        { active: viewMode === 'grid' },
                                    ]"
                                    type="button"
                                    aria-label="Tampilan grid"
                                    :aria-pressed="viewMode === 'grid'"
                                    @click="viewMode = 'grid'"
                                >
                                    <i
                                        class="fa-solid fa-grip"
                                        aria-hidden="true"
                                    ></i>
                                </button>
                                <button
                                    :class="[
                                        'jp-view-btn',
                                        { active: viewMode === 'list' },
                                    ]"
                                    type="button"
                                    aria-label="Tampilan list"
                                    :aria-pressed="viewMode === 'list'"
                                    @click="viewMode = 'list'"
                                >
                                    <i
                                        class="fa-solid fa-list"
                                        aria-hidden="true"
                                    ></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Active filter tags -->
                    <div
                        v-if="activeFilterCount > 0"
                        class="jp-active-filters"
                        aria-live="polite"
                        style="
                            display: flex;
                            flex-wrap: wrap;
                            gap: 8px;
                            margin-bottom: 16px;
                        "
                    >
                        <span
                            v-for="cat in selectedCategories"
                            :key="`cat-${cat}`"
                            class="jp-shop-cat-chip active"
                            style="font-size: var(--jp-text-xs)"
                        >
                            {{ cat }}
                            <i
                                class="fa-solid fa-xmark"
                                style="margin-left: 4px; cursor: pointer"
                                @click="
                                    selectedCategories =
                                        selectedCategories.filter(
                                            (c) => c !== cat,
                                        );
                                    applyFilterChange();
                                "
                            ></i>
                        </span>
                        <span
                            v-for="brand in selectedBrands"
                            :key="`brand-${brand}`"
                            class="jp-shop-cat-chip active"
                            style="font-size: var(--jp-text-xs)"
                        >
                            {{ brand }}
                            <i
                                class="fa-solid fa-xmark"
                                style="margin-left: 4px; cursor: pointer"
                                @click="
                                    selectedBrands = selectedBrands.filter(
                                        (b) => b !== brand,
                                    );
                                    applyFilterChange();
                                "
                            ></i>
                        </span>
                        <button
                            type="button"
                            class="jp-sidebar-reset"
                            @click="resetFilters"
                        >
                            Reset Semua
                        </button>
                    </div>

                    <!-- Shop Layout: Sidebar + Grid -->
                    <div class="jp-shop-layout">
                        <!-- Sidebar Filter (desktop) -->
                        <aside
                            class="jp-shop-sidebar"
                            aria-label="Filter produk"
                        >
                            <div class="jp-sidebar-title">
                                Filter
                                <button
                                    type="button"
                                    class="jp-sidebar-reset"
                                    @click="resetFilters"
                                >
                                    Reset
                                </button>
                            </div>

                            <!-- Kategori -->
                            <div class="jp-filter-card">
                                <div
                                    class="jp-filter-header"
                                    role="button"
                                    aria-expanded="true"
                                >
                                    <span class="jp-filter-title"
                                        >Kategori</span
                                    >
                                    <i
                                        class="fa-solid fa-chevron-down jp-filter-toggle-icon"
                                        style="transform: rotate(180deg)"
                                        aria-hidden="true"
                                    ></i>
                                </div>
                                <div class="jp-filter-body">
                                    <label
                                        v-for="cat in visibleCategories"
                                        :key="cat.value"
                                        class="jp-filter-checkbox-wrap"
                                    >
                                        <input
                                            type="checkbox"
                                            class="jp-filter-checkbox"
                                            :value="cat.value"
                                            v-model="selectedCategories"
                                            @change="applyFilterChange"
                                        />
                                        <label>{{ cat.label }}</label>
                                        <span class="jp-filter-count">{{
                                            cat.count
                                        }}</span>
                                    </label>
                                    <button
                                        v-if="
                                            orderedCategories.length >
                                            SIDEBAR_LIST_LIMIT
                                        "
                                        type="button"
                                        class="jp-sidebar-reset"
                                        style="margin-top: 6px"
                                        @click="
                                            categoriesExpanded =
                                                !categoriesExpanded
                                        "
                                    >
                                        {{
                                            categoriesExpanded
                                                ? 'Sembunyikan'
                                                : `Lihat Semua (${orderedCategories.length})`
                                        }}
                                    </button>
                                </div>
                            </div>

                            <!-- Brand -->
                            <div class="jp-filter-card">
                                <div
                                    class="jp-filter-header"
                                    role="button"
                                    aria-expanded="true"
                                >
                                    <span class="jp-filter-title">Brand</span>
                                    <i
                                        class="fa-solid fa-chevron-down jp-filter-toggle-icon"
                                        style="transform: rotate(180deg)"
                                        aria-hidden="true"
                                    ></i>
                                </div>
                                <div class="jp-filter-body">
                                    <label
                                        v-for="brand in visibleBrands"
                                        :key="brand.value"
                                        class="jp-filter-checkbox-wrap"
                                    >
                                        <input
                                            type="checkbox"
                                            class="jp-filter-checkbox"
                                            :value="brand.value"
                                            v-model="selectedBrands"
                                            @change="applyFilterChange"
                                        />
                                        <label>{{ brand.label }}</label>
                                        <span class="jp-filter-count">{{
                                            brand.count
                                        }}</span>
                                    </label>
                                    <button
                                        v-if="
                                            orderedBrands.length >
                                            SIDEBAR_LIST_LIMIT
                                        "
                                        type="button"
                                        class="jp-sidebar-reset"
                                        style="margin-top: 6px"
                                        @click="
                                            brandsExpanded = !brandsExpanded
                                        "
                                    >
                                        {{
                                            brandsExpanded
                                                ? 'Sembunyikan'
                                                : `Lihat Semua (${orderedBrands.length})`
                                        }}
                                    </button>
                                </div>
                            </div>

                            <!-- Harga -->
                            <div class="jp-filter-card">
                                <div
                                    class="jp-filter-header"
                                    role="button"
                                    aria-expanded="true"
                                >
                                    <span class="jp-filter-title"
                                        >Rentang Harga</span
                                    >
                                    <i
                                        class="fa-solid fa-chevron-down jp-filter-toggle-icon"
                                        style="transform: rotate(180deg)"
                                        aria-hidden="true"
                                    ></i>
                                </div>
                                <div class="jp-filter-body">
                                    <div class="jp-price-range">
                                        <input
                                            type="number"
                                            class="jp-price-range-input"
                                            placeholder="Min"
                                            min="0"
                                            :value="priceMin ?? ''"
                                            aria-label="Harga minimum"
                                            @input="
                                                priceMin = (
                                                    $event.target as HTMLInputElement
                                                ).value
                                                    ? Number(
                                                          (
                                                              $event.target as HTMLInputElement
                                                          ).value,
                                                      )
                                                    : null;
                                                applyFilterChangeDebounced();
                                            "
                                        />
                                        <span class="jp-price-range-sep"
                                            >—</span
                                        >
                                        <input
                                            type="number"
                                            class="jp-price-range-input"
                                            placeholder="Max"
                                            :value="priceMax ?? ''"
                                            aria-label="Harga maksimum"
                                            @input="
                                                priceMax = (
                                                    $event.target as HTMLInputElement
                                                ).value
                                                    ? Number(
                                                          (
                                                              $event.target as HTMLInputElement
                                                          ).value,
                                                      )
                                                    : null;
                                                applyFilterChangeDebounced();
                                            "
                                        />
                                    </div>
                                    <div
                                        style="
                                            display: flex;
                                            flex-direction: column;
                                            gap: var(--jp-space-2);
                                            margin-top: var(--jp-space-3);
                                        "
                                    >
                                        <button
                                            class="jp-shop-cat-chip"
                                            type="button"
                                            @click="setPriceRange(0, 1000000)"
                                        >
                                            s/d Rp 1 jt
                                        </button>
                                        <button
                                            class="jp-shop-cat-chip"
                                            type="button"
                                            @click="
                                                setPriceRange(1000000, 5000000)
                                            "
                                        >
                                            Rp 1 – 5 jt
                                        </button>
                                        <button
                                            class="jp-shop-cat-chip"
                                            type="button"
                                            @click="
                                                setPriceRange(5000000, 15000000)
                                            "
                                        >
                                            Rp 5 – 15 jt
                                        </button>
                                        <button
                                            class="jp-shop-cat-chip"
                                            type="button"
                                            @click="
                                                setPriceRange(15000000, null)
                                            "
                                        >
                                            Rp 15 jt+
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Rating -->
                            <div class="jp-filter-card">
                                <div
                                    class="jp-filter-header"
                                    role="button"
                                    aria-expanded="true"
                                >
                                    <span class="jp-filter-title"
                                        >Rating Minimum</span
                                    >
                                    <i
                                        class="fa-solid fa-chevron-down jp-filter-toggle-icon"
                                        style="transform: rotate(180deg)"
                                        aria-hidden="true"
                                    ></i>
                                </div>
                                <div class="jp-filter-body">
                                    <label class="jp-rating-filter-item">
                                        <input
                                            type="radio"
                                            name="jp-filter-rating"
                                            :value="4"
                                            v-model="selectedRating"
                                            @change="applyFilterChange"
                                        />
                                        <label>
                                            <div class="jp-rating-stars">
                                                <i class="fa-solid fa-star"></i
                                                ><i
                                                    class="fa-solid fa-star"
                                                ></i>
                                                <i class="fa-solid fa-star"></i
                                                ><i
                                                    class="fa-solid fa-star"
                                                ></i>
                                                <i
                                                    class="fa-regular fa-star"
                                                ></i>
                                            </div>
                                            <span>4★ ke atas</span>
                                        </label>
                                    </label>
                                    <label class="jp-rating-filter-item">
                                        <input
                                            type="radio"
                                            name="jp-filter-rating"
                                            :value="4.5"
                                            v-model="selectedRating"
                                            @change="applyFilterChange"
                                        />
                                        <label>
                                            <div class="jp-rating-stars">
                                                <i class="fa-solid fa-star"></i
                                                ><i
                                                    class="fa-solid fa-star"
                                                ></i>
                                                <i class="fa-solid fa-star"></i
                                                ><i
                                                    class="fa-solid fa-star"
                                                ></i>
                                                <i
                                                    class="fa-solid fa-star-half-stroke"
                                                ></i>
                                            </div>
                                            <span>4.5★ ke atas</span>
                                        </label>
                                    </label>
                                    <label class="jp-rating-filter-item">
                                        <input
                                            type="radio"
                                            name="jp-filter-rating"
                                            :value="5"
                                            v-model="selectedRating"
                                            @change="applyFilterChange"
                                        />
                                        <label>
                                            <div class="jp-rating-stars">
                                                <i class="fa-solid fa-star"></i
                                                ><i
                                                    class="fa-solid fa-star"
                                                ></i>
                                                <i class="fa-solid fa-star"></i
                                                ><i
                                                    class="fa-solid fa-star"
                                                ></i>
                                                <i class="fa-solid fa-star"></i>
                                            </div>
                                            <span>5★ saja</span>
                                        </label>
                                    </label>
                                </div>
                            </div>
                        </aside>

                        <!-- Product Grid / Content -->
                        <div id="jp-shop-results" class="jp-shop-content">
                            <!-- Search bar -->
                            <div class="jp-shop-search-bar">
                                <input
                                    type="search"
                                    v-model="searchQuery"
                                    placeholder="Cari di hasil produk..."
                                    aria-label="Cari produk di halaman ini"
                                    @input="applyFilterChangeDebounced()"
                                />
                                <i
                                    class="fa-solid fa-magnifying-glass jp-shop-search-bar-icon"
                                    aria-hidden="true"
                                ></i>
                            </div>

                            <!-- Empty state -->
                            <div
                                v-if="paginatedProducts.length === 0"
                                style="
                                    text-align: center;
                                    padding: var(--jp-space-16)
                                        var(--jp-space-8);
                                "
                            >
                                <i
                                    class="fa-solid fa-box-open"
                                    style="
                                        font-size: 3rem;
                                        color: var(--jp-gray-300);
                                        margin-bottom: var(--jp-space-4);
                                        display: block;
                                    "
                                ></i>
                                <p
                                    style="
                                        color: var(--jp-gray-500);
                                        font-size: var(--jp-text-lg);
                                    "
                                >
                                    Tidak ada produk yang sesuai filter.
                                </p>
                                <button
                                    type="button"
                                    class="jp-btn jp-btn-primary mt-3"
                                    @click="resetFilters"
                                >
                                    Reset Filter
                                </button>
                            </div>

                            <!-- Product Grid -->
                            <div
                                v-else
                                :class="[
                                    'jp-product-grid',
                                    { 'jp-product-list': viewMode === 'list' },
                                ]"
                                role="list"
                                aria-label="Daftar produk"
                            >
                                <div
                                    v-for="p in paginatedProducts"
                                    :key="p.id"
                                    class="jp-product-card-wrap"
                                    role="listitem"
                                >
                                    <article class="jp-product-card">
                                        <div class="jp-product-card-img">
                                            <Link :href="`/product/${p.id}`">
                                                <img
                                                    :src="p.image"
                                                    :alt="p.name"
                                                    loading="lazy"
                                                    width="300"
                                                    height="225"
                                                    @error="
                                                        (
                                                            $event.target as HTMLImageElement
                                                        ).src =
                                                            '/images/default.jpg'
                                                    "
                                                />
                                            </Link>
                                            <div
                                                v-if="p.badge"
                                                class="jp-product-card-badges"
                                            >
                                                <span
                                                    :class="[
                                                        'jp-badge',
                                                        badgeClass(p.badgeType),
                                                    ]"
                                                    >{{ p.badge }}</span
                                                >
                                            </div>
                                            <button
                                                class="jp-product-card-wishlist"
                                                :aria-label="
                                                    isInWishlist(p.id)
                                                        ? 'Hapus dari wishlist'
                                                        : 'Tambah ke wishlist'
                                                "
                                                @click="handleToggleWishlist(p)"
                                            >
                                                <i
                                                    :class="
                                                        isInWishlist(p.id)
                                                            ? 'fa-solid fa-heart'
                                                            : 'fa-regular fa-heart'
                                                    "
                                                ></i>
                                            </button>
                                        </div>
                                        <div class="jp-product-card-body">
                                            <span
                                                class="jp-product-card-brand"
                                                >{{ p.brand }}</span
                                            >
                                            <h2 class="jp-product-card-name">
                                                <Link
                                                    :href="`/product/${p.id}`"
                                                    >{{ p.name }}</Link
                                                >
                                            </h2>
                                            <div class="jp-product-card-specs">
                                                <span
                                                    v-for="s in p.specs"
                                                    :key="s"
                                                    class="jp-spec-chip"
                                                    >{{ s }}</span
                                                >
                                            </div>
                                            <div class="jp-product-card-price">
                                                <div
                                                    :class="[
                                                        'jp-price',
                                                        {
                                                            'jp-price-sale':
                                                                p.originalPrice !=
                                                                null,
                                                        },
                                                    ]"
                                                >
                                                    {{ fmt(p.price) }}
                                                </div>
                                                <div
                                                    v-if="
                                                        p.originalPrice != null
                                                    "
                                                    class="jp-price-original"
                                                >
                                                    {{ fmt(p.originalPrice) }}
                                                </div>
                                                <div class="jp-rating mt-2">
                                                    <div
                                                        class="jp-rating-stars"
                                                        aria-hidden="true"
                                                    >
                                                        <i
                                                            v-for="n in stars(
                                                                p.rating,
                                                            ).full"
                                                            :key="`f${n}`"
                                                            class="fa-solid fa-star"
                                                        ></i>
                                                        <i
                                                            v-if="
                                                                stars(p.rating)
                                                                    .half
                                                            "
                                                            class="fa-solid fa-star-half-stroke"
                                                        ></i>
                                                        <i
                                                            v-for="n in stars(
                                                                p.rating,
                                                            ).empty"
                                                            :key="`e${n}`"
                                                            class="fa-regular fa-star"
                                                        ></i>
                                                    </div>
                                                    <span
                                                        class="jp-rating-count"
                                                        >({{ p.reviews }})</span
                                                    >
                                                </div>
                                            </div>
                                        </div>
                                        <div class="jp-product-card-footer">
                                            <button
                                                class="jp-btn-cart"
                                                :disabled="
                                                    !p.sku_id || isOutOfStock(p)
                                                "
                                                :title="
                                                    !p.sku_id
                                                        ? 'Produk tidak tersedia'
                                                        : isOutOfStock(p)
                                                          ? 'Stok habis'
                                                          : ''
                                                "
                                                @click="handleAddToCart(p)"
                                            >
                                                <i
                                                    class="fa-solid fa-bag-shopping"
                                                ></i>
                                                {{
                                                    isOutOfStock(p)
                                                        ? 'Stok Habis'
                                                        : 'Beli'
                                                }}
                                            </button>
                                        </div>
                                    </article>
                                </div>
                            </div>

                            <!-- Pagination -->
                            <div
                                v-if="totalPages > 1"
                                class="jp-shop-pagination"
                                aria-label="Navigasi halaman produk"
                            >
                                <ul class="jp-pagination" role="list">
                                    <li
                                        :class="[
                                            'jp-page-item',
                                            { disabled: currentPage === 1 },
                                        ]"
                                    >
                                        <button
                                            class="jp-page-link"
                                            :disabled="currentPage === 1"
                                            aria-label="Halaman sebelumnya"
                                            @click="goPage(currentPage - 1)"
                                        >
                                            <i
                                                class="fa-solid fa-chevron-left"
                                                aria-hidden="true"
                                            ></i>
                                        </button>
                                    </li>
                                    <li
                                        v-for="(page, i) in pageNumbers"
                                        :key="i"
                                        :class="[
                                            'jp-page-item',
                                            {
                                                active: page === currentPage,
                                                disabled: page === '...',
                                            },
                                        ]"
                                    >
                                        <button
                                            class="jp-page-link"
                                            :aria-current="
                                                page === currentPage
                                                    ? 'page'
                                                    : undefined
                                            "
                                            @click="goPage(page)"
                                        >
                                            {{ page }}
                                        </button>
                                    </li>
                                    <li
                                        :class="[
                                            'jp-page-item',
                                            {
                                                disabled:
                                                    currentPage === totalPages,
                                            },
                                        ]"
                                    >
                                        <button
                                            class="jp-page-link"
                                            :disabled="
                                                currentPage === totalPages
                                            "
                                            aria-label="Halaman berikutnya"
                                            @click="goPage(currentPage + 1)"
                                        >
                                            <i
                                                class="fa-solid fa-chevron-right"
                                                aria-hidden="true"
                                            ></i>
                                        </button>
                                    </li>
                                </ul>
                            </div>
                        </div>
                        <!-- /shop-content -->
                    </div>
                    <!-- /shop-layout -->
                </div>
            </section>
        </main>

        <!-- Filter Offcanvas (Mobile) -->
        <div
            class="offcanvas offcanvas-start"
            tabindex="-1"
            id="jpFilterOffcanvas"
            aria-labelledby="jpFilterOffcanvasLabel"
            style="width: 300px; max-width: 90vw"
        >
            <div class="offcanvas-header">
                <h5 class="offcanvas-title" id="jpFilterOffcanvasLabel">
                    Filter Produk
                </h5>
                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="offcanvas"
                    aria-label="Tutup"
                ></button>
            </div>
            <div class="offcanvas-body">
                <div
                    style="
                        display: flex;
                        justify-content: space-between;
                        align-items: center;
                        margin-bottom: 1rem;
                    "
                >
                    <span
                        style="
                            font-size: var(--jp-text-xs);
                            color: var(--jp-gray-500);
                        "
                    >
                        Filter aktif: <strong>{{ activeFilterCount }}</strong>
                    </span>
                    <button
                        type="button"
                        class="jp-sidebar-reset"
                        @click="resetFilters"
                    >
                        Reset Semua
                    </button>
                </div>

                <!-- Kategori (semua, panel ini bisa digulir) -->
                <div class="jp-filter-card">
                    <div class="jp-filter-header">
                        <span class="jp-filter-title">Kategori</span>
                    </div>
                    <div class="jp-filter-body">
                        <label
                            v-for="cat in visibleCategories"
                            :key="cat.value"
                            class="jp-filter-checkbox-wrap"
                        >
                            <input
                                type="checkbox"
                                class="jp-filter-checkbox"
                                :value="cat.value"
                                v-model="selectedCategories"
                                @change="applyFilterChange"
                            />
                            <label>{{ cat.label }}</label>
                        </label>
                        <button
                            v-if="orderedCategories.length > SIDEBAR_LIST_LIMIT"
                            type="button"
                            class="jp-sidebar-reset"
                            @click="categoriesExpanded = !categoriesExpanded"
                        >
                            {{
                                categoriesExpanded
                                    ? 'Tampilkan lebih sedikit'
                                    : `Lainnya (${orderedCategories.length - SIDEBAR_LIST_LIMIT})`
                            }}
                        </button>
                    </div>
                </div>

                <!-- Brand -->
                <div class="jp-filter-card">
                    <div class="jp-filter-header">
                        <span class="jp-filter-title">Brand</span>
                    </div>
                    <div class="jp-filter-body">
                        <label
                            v-for="brand in visibleBrands"
                            :key="brand.value"
                            class="jp-filter-checkbox-wrap"
                        >
                            <input
                                type="checkbox"
                                class="jp-filter-checkbox"
                                :value="brand.value"
                                v-model="selectedBrands"
                                @change="applyFilterChange"
                            />
                            <label>{{ brand.label }}</label>
                        </label>
                        <button
                            v-if="orderedBrands.length > SIDEBAR_LIST_LIMIT"
                            type="button"
                            class="jp-sidebar-reset"
                            @click="brandsExpanded = !brandsExpanded"
                        >
                            {{
                                brandsExpanded
                                    ? 'Tampilkan lebih sedikit'
                                    : `Lainnya (${orderedBrands.length - SIDEBAR_LIST_LIMIT})`
                            }}
                        </button>
                    </div>
                </div>

                <!-- Rentang harga -->
                <div class="jp-filter-card">
                    <div class="jp-filter-header">
                        <span class="jp-filter-title">Rentang Harga</span>
                    </div>
                    <div class="jp-filter-body">
                        <div class="jp-price-range">
                            <input
                                type="number"
                                class="jp-price-range-input"
                                placeholder="Min"
                                min="0"
                                :value="priceMin ?? ''"
                                aria-label="Harga minimum"
                                @input="
                                    priceMin = (
                                        $event.target as HTMLInputElement
                                    ).value
                                        ? Number(
                                              ($event.target as HTMLInputElement)
                                                  .value,
                                          )
                                        : null;
                                    applyFilterChangeDebounced();
                                "
                            />
                            <span class="jp-price-range-sep">—</span>
                            <input
                                type="number"
                                class="jp-price-range-input"
                                placeholder="Max"
                                min="0"
                                :value="priceMax ?? ''"
                                aria-label="Harga maksimum"
                                @input="
                                    priceMax = (
                                        $event.target as HTMLInputElement
                                    ).value
                                        ? Number(
                                              ($event.target as HTMLInputElement)
                                                  .value,
                                          )
                                        : null;
                                    applyFilterChangeDebounced();
                                "
                            />
                        </div>

                        <!-- Preset: mengetuk jauh lebih enak daripada mengetik
                             angka di keyboard ponsel. -->
                        <div
                            style="
                                display: flex;
                                flex-wrap: wrap;
                                gap: var(--jp-space-2);
                                margin-top: var(--jp-space-3);
                            "
                        >
                            <button
                                v-for="preset in pricePresets"
                                :key="preset.label"
                                class="jp-shop-cat-chip"
                                type="button"
                                @click="setPriceRange(preset.min, preset.max)"
                            >
                                {{ preset.label }}
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Rating -->
                <div class="jp-filter-card">
                    <div class="jp-filter-header">
                        <span class="jp-filter-title">Rating</span>
                    </div>
                    <div class="jp-filter-body">
                        <label
                            v-for="r in [4, 3, 2]"
                            :key="r"
                            class="jp-filter-checkbox-wrap"
                        >
                            <input
                                type="radio"
                                name="rating-mobile"
                                class="jp-filter-checkbox"
                                :value="r"
                                v-model="selectedRating"
                                @change="applyFilterChange"
                            />
                            <label>{{ r }} bintang ke atas</label>
                        </label>
                    </div>
                </div>

                <button
                    class="jp-btn jp-btn-primary jp-btn-block mt-3"
                    type="button"
                    data-bs-dismiss="offcanvas"
                >
                    <i class="fa-solid fa-filter"></i> Terapkan Filter
                </button>
            </div>
        </div>
    </LandingLayout>

    <AddToCartModal :product="modalProduct" @close="modalProduct = null" />
</template>
