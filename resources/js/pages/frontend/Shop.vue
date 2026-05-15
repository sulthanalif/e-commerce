<script setup lang="ts">
import { ref, computed } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import LandingLayout from '@/layouts/LandingLayout.vue'
import { useCart } from '@/composables/useCart'
import { useWishlist } from '@/composables/useWishlist'

const { addItem: addToCart } = useCart()
const { isInWishlist, toggleItem: toggleWishlist } = useWishlist()

// ─── Types ────────────────────────────────────────────────────
interface ProductProp {
    id: number
    name: string
    brand: string
    category: string
    image: string
    min_price: number
    discount_type?: 'percentage' | 'fixed' | null
    discount_value?: number | null
    discounted_price?: number | null
    specs: string[]
}

interface CategoryProp {
    id: number
    name: string
    slug: string
    children?: { id: number; name: string; slug: string }[]
}

interface BrandProp {
    id: number
    name: string
    slug: string
}

// Internal product type used by filter/cart logic
type Product = {
    id: string | number
    name: string
    brand: string
    price: number
    originalPrice?: number | null
    image: string
    specs: string[]
    badge?: string
    badgeType?: string
    rating: number
    reviews: number
    category: string
    sold: number
}

const props = defineProps<{
    products?: ProductProp[]
    categories?: CategoryProp[]
    brands?: BrandProp[]
}>()

// ─── Hardcoded fallback data ───────────────────────────────────
const hardcodedProducts: Product[] = [
    { id: 'rtx4090-24gb', name: 'RTX 4090 24GB GDDR6X', brand: 'NVIDIA GeForce', price: 22500000, image: 'https://images.unsplash.com/photo-1622473590773-f588134b6ce7?w=400&q=80&auto=format&fit=crop', specs: ['24GB GDDR6X', '16384 Cores', 'PCIe 4.0'], badge: 'Flagship', badgeType: 'flagship', rating: 4.9, reviews: 89, category: 'gpu', sold: 89 },
    { id: 'rtx4070ti-super', name: 'RTX 4070 Ti Super 16GB GDDR6X', brand: 'NVIDIA GeForce', price: 11500000, originalPrice: 12500000, image: 'https://images.unsplash.com/photo-1587202372775-e229f172b9d7?w=400&q=80&auto=format&fit=crop', specs: ['16GB GDDR6X', '8448 Cores', 'PCIe 4.0'], badge: 'DISKON 8%', badgeType: 'sale', rating: 4.8, reviews: 127, category: 'gpu', sold: 127 },
    { id: 'rx7900-xtx', name: 'Radeon RX 7900 XTX 24GB GDDR6', brand: 'AMD Radeon', price: 14200000, image: 'https://images.unsplash.com/photo-1555617981-dac3880eac6e?w=400&q=80&auto=format&fit=crop', specs: ['24GB GDDR6', '6144 Cores', 'PCIe 4.0'], rating: 4.7, reviews: 62, category: 'gpu', sold: 62 },
    { id: 'rtx4060ti-16gb', name: 'RTX 4060 Ti 16GB GDDR6', brand: 'NVIDIA GeForce', price: 6500000, originalPrice: 7500000, image: 'https://images.unsplash.com/photo-1562976540-1502c2145186?w=400&q=80&auto=format&fit=crop', specs: ['16GB GDDR6', '4352 Cores', 'PCIe 4.0'], badge: 'Value Pick', badgeType: 'value', rating: 4.7, reviews: 59, category: 'gpu', sold: 59 },
    { id: 'ryzen9-9950x', name: 'AMD Ryzen 9 9950X 16-Core AM5', brand: 'AMD', price: 11200000, image: 'https://images.unsplash.com/photo-1591488320449-011701bb6704?w=400&q=80&auto=format&fit=crop', specs: ['16 Core', '5.7GHz', 'Socket AM5'], badge: 'Terbaru', badgeType: 'new', rating: 4.9, reviews: 45, category: 'cpu', sold: 45 },
    { id: 'i9-14900k', name: 'Intel Core i9-14900K 24-Core LGA1700', brand: 'Intel', price: 8900000, image: 'https://images.unsplash.com/photo-1593640495253-23196b27a87f?w=400&q=80&auto=format&fit=crop', specs: ['24 Core', '6.0GHz', 'LGA1700'], rating: 4.7, reviews: 38, category: 'cpu', sold: 38 },
    { id: 'gskill-ddr5-32gb', name: 'G.Skill Trident Z5 RGB 32GB DDR5 6000MHz CL30', brand: 'G.Skill', price: 1620000, originalPrice: 1800000, image: 'https://images.unsplash.com/photo-1562976540-1502c2145186?w=400&q=80&auto=format&fit=crop', specs: ['32GB DDR5', '6000MHz', 'CL30'], badge: '-10%', badgeType: 'sale', rating: 4.8, reviews: 95, category: 'ram', sold: 95 },
    { id: 'samsung-990pro-2tb', name: 'Samsung 990 Pro SSD NVMe 2TB PCIe 4.0', brand: 'Samsung', price: 3200000, image: 'https://jayapc.com/wp-content/uploads/2025/02/ginee_20250217134749871_5468887168.jpeg', specs: ['2TB NVMe', 'PCIe 4.0', '7.4 GB/s'], badge: 'Best Seller', badgeType: 'hot', rating: 4.9, reviews: 112, category: 'storage', sold: 112 },
]

// ─── Map DB products to internal Product shape ─────────────────
const mapDbProduct = (p: ProductProp): Product => {
    const price = p.discounted_price != null ? p.discounted_price : p.min_price
    const originalPrice = p.discounted_price != null ? p.min_price : null
    let badge: string | undefined
    let badgeType: string | undefined
    if (p.discount_type === 'percentage' && p.discount_value != null) {
        badgeType = 'sale'
        badge = `DISKON ${p.discount_value}%`
    } else if (p.discount_type === 'fixed' && p.discount_value != null) {
        badgeType = 'sale'
        badge = 'DISKON'
    }
    return {
        id: p.id,
        name: p.name,
        brand: p.brand,
        price,
        originalPrice,
        image: p.image,
        specs: p.specs,
        badge,
        badgeType,
        rating: 0,
        reviews: 0,
        category: p.category,
        sold: 0,
    }
}

// ─── Product Data ─────────────────────────────────────────────
const allProducts = computed<Product[]>(() => {
    if (props.products && props.products.length > 0) {
        return props.products.map(mapDbProduct)
    }
    return hardcodedProducts
})

// ─── Filter State ─────────────────────────────────────────────
const selectedCategories = ref<string[]>([])
const selectedBrands = ref<string[]>([])
const priceMin = ref<number | null>(null)
const priceMax = ref<number | null>(null)
const selectedRating = ref<number | null>(null)
const searchQuery = ref('')
const sortBy = ref('terbaru')
const viewMode = ref<'grid' | 'list'>('grid')
const currentPage = ref(1)
const perPage = 12
const activeChip = ref('all')

// ─── Category chips ───────────────────────────────────────────
const catChips = [
    { key: 'all', icon: 'fa-solid fa-th-large', label: 'Semua' },
    { key: 'gpu', icon: 'fa-solid fa-microchip', label: 'GPU' },
    { key: 'cpu', icon: 'fa-solid fa-cpu', label: 'Processor' },
    { key: 'ram', icon: 'fa-solid fa-memory', label: 'RAM' },
    { key: 'storage', icon: 'fa-solid fa-hard-drive', label: 'Storage' },
    { key: 'mobo', icon: 'fa-solid fa-server', label: 'Motherboard' },
    { key: 'pc-case', icon: 'fa-solid fa-wind', label: 'Cooler / Case' },
    { key: 'psu', icon: 'fa-solid fa-plug', label: 'PSU' },
    { key: 'pre-built', icon: 'fa-solid fa-desktop', label: 'Pre-Built' },
]

const setChip = (key: string) => {
    activeChip.value = key
    selectedCategories.value = key === 'all' ? [] : [key]
    currentPage.value = 1
}

// ─── Sidebar categories ───────────────────────────────────────
const hardcodedSidebarCategories = [
    { value: 'gpu', label: 'Graphics Card', count: 48 },
    { value: 'cpu', label: 'Processor', count: 32 },
    { value: 'ram', label: 'RAM DDR4 & DDR5', count: 45 },
    { value: 'storage', label: 'Storage SSD & HDD', count: 60 },
    { value: 'mobo', label: 'Motherboard', count: 28 },
    { value: 'pc-case', label: 'CPU Cooler / PC Case', count: 22 },
    { value: 'psu', label: 'Power Supply', count: 35 },
    { value: 'pre-built', label: 'Pre-Built PC', count: 30 },
]

const sidebarCategories = computed(() => {
    if (props.categories && props.categories.length > 0) {
        // Flatten children into sidebar items
        const items: { value: string; label: string; count: number }[] = []
        for (const cat of props.categories) {
            if (cat.children && cat.children.length > 0) {
                for (const child of cat.children) {
                    items.push({ value: child.slug, label: child.name, count: 0 })
                }
            }
        }
        return items
    }
    return hardcodedSidebarCategories
})

const hardcodedSidebarBrands = [
    { value: 'nvidia', label: 'NVIDIA GeForce', count: 24 },
    { value: 'amd', label: 'AMD Radeon / Ryzen', count: 20 },
    { value: 'intel', label: 'Intel', count: 18 },
    { value: 'asus', label: 'ASUS / ASUS ROG', count: 32 },
    { value: 'msi', label: 'MSI', count: 28 },
    { value: 'gigabyte', label: 'Gigabyte / AORUS', count: 22 },
    { value: 'corsair', label: 'Corsair', count: 18 },
    { value: 'samsung', label: 'Samsung', count: 15 },
]

const sidebarBrands = computed(() => {
    if (props.brands && props.brands.length > 0) {
        return props.brands.map(b => ({ value: b.slug, label: b.name, count: 0 }))
    }
    return hardcodedSidebarBrands
})

// ─── Computed ─────────────────────────────────────────────────
const filteredProducts = computed(() => {
    let list = [...allProducts.value]

    if (selectedCategories.value.length > 0) {
        list = list.filter(p => selectedCategories.value.includes(p.category))
    }

    if (selectedBrands.value.length > 0) {
        list = list.filter(p =>
            selectedBrands.value.some(b => p.brand.toLowerCase().includes(b))
        )
    }

    if (priceMin.value !== null) {
        list = list.filter(p => p.price >= priceMin.value!)
    }
    if (priceMax.value !== null) {
        list = list.filter(p => p.price <= priceMax.value!)
    }

    if (selectedRating.value !== null) {
        list = list.filter(p => p.rating >= selectedRating.value!)
    }

    if (searchQuery.value.trim()) {
        const q = searchQuery.value.toLowerCase()
        list = list.filter(p => p.name.toLowerCase().includes(q) || p.brand.toLowerCase().includes(q))
    }

    switch (sortBy.value) {
        case 'harga-asc': list.sort((a, b) => a.price - b.price); break
        case 'harga-desc': list.sort((a, b) => b.price - a.price); break
        case 'rating': list.sort((a, b) => b.rating - a.rating); break
        case 'populer': list.sort((a, b) => b.sold - a.sold); break
    }

    return list
})

const totalPages = computed(() => Math.max(1, Math.ceil(filteredProducts.value.length / perPage)))

const paginatedProducts = computed(() => {
    const start = (currentPage.value - 1) * perPage
    return filteredProducts.value.slice(start, start + perPage)
})

const activeFilterCount = computed(() => {
    let n = selectedCategories.value.length + selectedBrands.value.length
    if (priceMin.value !== null) n++
    if (priceMax.value !== null) n++
    if (selectedRating.value !== null) n++
    return n
})

const pageNumbers = computed(() => {
    const pages: (number | '...')[] = []
    const total = totalPages.value
    if (total <= 7) {
        for (let i = 1; i <= total; i++) pages.push(i)
    } else {
        pages.push(1)
        if (currentPage.value > 3) pages.push('...')
        for (let i = Math.max(2, currentPage.value - 1); i <= Math.min(total - 1, currentPage.value + 1); i++) pages.push(i)
        if (currentPage.value < total - 2) pages.push('...')
        pages.push(total)
    }
    return pages
})

// ─── Methods ──────────────────────────────────────────────────
const resetFilters = () => {
    selectedCategories.value = []
    selectedBrands.value = []
    priceMin.value = null
    priceMax.value = null
    selectedRating.value = null
    searchQuery.value = ''
    sortBy.value = 'terbaru'
    currentPage.value = 1
    activeChip.value = 'all'
}

const setPriceRange = (min: number | null, max: number | null) => {
    priceMin.value = min
    priceMax.value = max
    currentPage.value = 1
}

const handleAddToCart = (p: Product) => {
    addToCart({ id: p.id, name: p.name, price: p.price, image: p.image, brand: p.brand })
}

const handleToggleWishlist = (p: Product) => {
    toggleWishlist({ id: p.id, name: p.name, price: p.price, image: p.image, brand: p.brand })
}

const goPage = (page: number | '...') => {
    if (typeof page === 'number') {
        currentPage.value = page
        window.scrollTo({ top: 0, behavior: 'smooth' })
    }
}

// ─── Helpers ──────────────────────────────────────────────────
const fmt = (p: number) => 'Rp ' + p.toLocaleString('id-ID')

const stars = (rating: number) => {
    const full = Math.floor(rating)
    const half = rating % 1 >= 0.5 ? 1 : 0
    return { full, half, empty: 5 - full - half }
}

const badgeClass = (type?: string) => {
    const map: Record<string, string> = {
        flagship: 'jp-badge-flagship',
        sale: 'jp-badge-sale',
        new: 'jp-badge-new',
        hot: 'jp-badge-hot',
        value: 'jp-badge-value',
    }
    return type ? map[type] ?? 'jp-badge-new' : ''
}
</script>

<template>
    <LandingLayout>
        <Head>
            <title>Toko Komponen PC Gaming — GPU, CPU, RAM, SSD | Jaya PC Jakarta</title>
        </Head>

        <main id="jp-main-content" class="jp-page-main">

            <!-- Breadcrumb -->
            <div class="jp-breadcrumb-wrap" aria-label="Breadcrumb">
                <div class="jp-container">
                    <ol class="jp-breadcrumb-list">
                        <li class="jp-breadcrumb-item"><Link href="/">Home</Link></li>
                        <li class="jp-breadcrumb-item active" aria-current="page">Semua Produk</li>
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
                                500+ produk komponen PC gaming &amp; office terbaik dengan garansi resmi distributor
                            </p>
                            <!-- Category chips -->
                            <div class="jp-shop-cat-chips">
                                <button
                                    v-for="chip in catChips"
                                    :key="chip.key"
                                    type="button"
                                    :class="['jp-shop-cat-chip', { active: activeChip === chip.key }]"
                                    @click="setChip(chip.key)"
                                >
                                    <i :class="chip.icon" aria-hidden="true"></i> {{ chip.label }}
                                </button>
                                <button
                                    type="button"
                                    :class="['jp-shop-cat-chip', { active: activeChip === 'sale' }]"
                                    style="border-color:var(--jp-danger);color:var(--jp-danger);"
                                    @click="setChip('sale')"
                                >
                                    <i class="fa-solid fa-fire" aria-hidden="true"></i> On Sale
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
                    <div class="jp-shop-toolbar" role="toolbar" aria-label="Kontrol tampilan produk">
                        <div class="jp-toolbar-left">
                            <!-- Mobile filter button -->
                            <button
                                class="jp-mobile-filter-btn"
                                type="button"
                                data-bs-toggle="offcanvas"
                                data-bs-target="#jpFilterOffcanvas"
                                aria-label="Buka filter"
                            >
                                <i class="fa-solid fa-filter" aria-hidden="true"></i>
                                Filter
                                <span v-if="activeFilterCount > 0" class="jp-nav-badge" style="position:relative;top:0;right:0;margin-left:4px;">{{ activeFilterCount }}</span>
                            </button>
                            <span class="jp-toolbar-count">
                                Menampilkan <strong>{{ filteredProducts.length }} produk</strong>
                            </span>
                        </div>
                        <div class="jp-toolbar-right">
                            <select
                                class="jp-sort-select"
                                v-model="sortBy"
                                aria-label="Urutkan produk"
                            >
                                <option value="terbaru">Terbaru</option>
                                <option value="harga-asc">Harga: Terendah</option>
                                <option value="harga-desc">Harga: Tertinggi</option>
                                <option value="rating">Rating Tertinggi</option>
                                <option value="populer">Terlaris</option>
                            </select>
                            <div class="jp-view-toggle" role="group" aria-label="Ubah tampilan">
                                <button
                                    :class="['jp-view-btn', { active: viewMode === 'grid' }]"
                                    type="button"
                                    aria-label="Tampilan grid"
                                    :aria-pressed="viewMode === 'grid'"
                                    @click="viewMode = 'grid'"
                                >
                                    <i class="fa-solid fa-grip" aria-hidden="true"></i>
                                </button>
                                <button
                                    :class="['jp-view-btn', { active: viewMode === 'list' }]"
                                    type="button"
                                    aria-label="Tampilan list"
                                    :aria-pressed="viewMode === 'list'"
                                    @click="viewMode = 'list'"
                                >
                                    <i class="fa-solid fa-list" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Active filter tags -->
                    <div v-if="activeFilterCount > 0" class="jp-active-filters" aria-live="polite" style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:16px;">
                        <span
                            v-for="cat in selectedCategories"
                            :key="`cat-${cat}`"
                            class="jp-shop-cat-chip active"
                            style="font-size:var(--jp-text-xs);"
                        >
                            {{ cat }}
                            <i class="fa-solid fa-xmark" style="margin-left:4px;cursor:pointer;" @click="selectedCategories = selectedCategories.filter(c => c !== cat)"></i>
                        </span>
                        <span
                            v-for="brand in selectedBrands"
                            :key="`brand-${brand}`"
                            class="jp-shop-cat-chip active"
                            style="font-size:var(--jp-text-xs);"
                        >
                            {{ brand }}
                            <i class="fa-solid fa-xmark" style="margin-left:4px;cursor:pointer;" @click="selectedBrands = selectedBrands.filter(b => b !== brand)"></i>
                        </span>
                        <button type="button" class="jp-sidebar-reset" @click="resetFilters">Reset Semua</button>
                    </div>

                    <!-- Shop Layout: Sidebar + Grid -->
                    <div class="jp-shop-layout">

                        <!-- Sidebar Filter (desktop) -->
                        <aside class="jp-shop-sidebar" aria-label="Filter produk">
                            <div class="jp-sidebar-title">
                                Filter
                                <button type="button" class="jp-sidebar-reset" @click="resetFilters">Reset</button>
                            </div>

                            <!-- Kategori -->
                            <div class="jp-filter-card">
                                <div class="jp-filter-header" role="button" aria-expanded="true">
                                    <span class="jp-filter-title">Kategori</span>
                                    <i class="fa-solid fa-chevron-down jp-filter-toggle-icon" style="transform:rotate(180deg);" aria-hidden="true"></i>
                                </div>
                                <div class="jp-filter-body">
                                    <label
                                        v-for="cat in sidebarCategories"
                                        :key="cat.value"
                                        class="jp-filter-checkbox-wrap"
                                    >
                                        <input
                                            type="checkbox"
                                            class="jp-filter-checkbox"
                                            :value="cat.value"
                                            v-model="selectedCategories"
                                            @change="currentPage = 1"
                                        >
                                        <label>{{ cat.label }}</label>
                                        <span class="jp-filter-count">{{ cat.count }}</span>
                                    </label>
                                </div>
                            </div>

                            <!-- Brand -->
                            <div class="jp-filter-card">
                                <div class="jp-filter-header" role="button" aria-expanded="true">
                                    <span class="jp-filter-title">Brand</span>
                                    <i class="fa-solid fa-chevron-down jp-filter-toggle-icon" style="transform:rotate(180deg);" aria-hidden="true"></i>
                                </div>
                                <div class="jp-filter-body">
                                    <label
                                        v-for="brand in sidebarBrands"
                                        :key="brand.value"
                                        class="jp-filter-checkbox-wrap"
                                    >
                                        <input
                                            type="checkbox"
                                            class="jp-filter-checkbox"
                                            :value="brand.value"
                                            v-model="selectedBrands"
                                            @change="currentPage = 1"
                                        >
                                        <label>{{ brand.label }}</label>
                                        <span class="jp-filter-count">{{ brand.count }}</span>
                                    </label>
                                </div>
                            </div>

                            <!-- Harga -->
                            <div class="jp-filter-card">
                                <div class="jp-filter-header" role="button" aria-expanded="true">
                                    <span class="jp-filter-title">Rentang Harga</span>
                                    <i class="fa-solid fa-chevron-down jp-filter-toggle-icon" style="transform:rotate(180deg);" aria-hidden="true"></i>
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
                                            @input="priceMin = ($event.target as HTMLInputElement).value ? Number(($event.target as HTMLInputElement).value) : null; currentPage = 1"
                                        >
                                        <span class="jp-price-range-sep">—</span>
                                        <input
                                            type="number"
                                            class="jp-price-range-input"
                                            placeholder="Max"
                                            :value="priceMax ?? ''"
                                            aria-label="Harga maksimum"
                                            @input="priceMax = ($event.target as HTMLInputElement).value ? Number(($event.target as HTMLInputElement).value) : null; currentPage = 1"
                                        >
                                    </div>
                                    <div style="display:flex;flex-direction:column;gap:var(--jp-space-2);margin-top:var(--jp-space-3);">
                                        <button class="jp-shop-cat-chip" type="button" @click="setPriceRange(0, 1000000)">s/d Rp 1 jt</button>
                                        <button class="jp-shop-cat-chip" type="button" @click="setPriceRange(1000000, 5000000)">Rp 1 – 5 jt</button>
                                        <button class="jp-shop-cat-chip" type="button" @click="setPriceRange(5000000, 15000000)">Rp 5 – 15 jt</button>
                                        <button class="jp-shop-cat-chip" type="button" @click="setPriceRange(15000000, null)">Rp 15 jt+</button>
                                    </div>
                                </div>
                            </div>

                            <!-- Rating -->
                            <div class="jp-filter-card">
                                <div class="jp-filter-header" role="button" aria-expanded="true">
                                    <span class="jp-filter-title">Rating Minimum</span>
                                    <i class="fa-solid fa-chevron-down jp-filter-toggle-icon" style="transform:rotate(180deg);" aria-hidden="true"></i>
                                </div>
                                <div class="jp-filter-body">
                                    <label class="jp-rating-filter-item">
                                        <input type="radio" name="jp-filter-rating" :value="4" v-model="selectedRating" @change="currentPage = 1">
                                        <label>
                                            <div class="jp-rating-stars">
                                                <i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i>
                                                <i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i>
                                                <i class="fa-regular fa-star"></i>
                                            </div>
                                            <span>4★ ke atas</span>
                                        </label>
                                    </label>
                                    <label class="jp-rating-filter-item">
                                        <input type="radio" name="jp-filter-rating" :value="4.5" v-model="selectedRating" @change="currentPage = 1">
                                        <label>
                                            <div class="jp-rating-stars">
                                                <i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i>
                                                <i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i>
                                                <i class="fa-solid fa-star-half-stroke"></i>
                                            </div>
                                            <span>4.5★ ke atas</span>
                                        </label>
                                    </label>
                                    <label class="jp-rating-filter-item">
                                        <input type="radio" name="jp-filter-rating" :value="5" v-model="selectedRating" @change="currentPage = 1">
                                        <label>
                                            <div class="jp-rating-stars">
                                                <i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i>
                                                <i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i>
                                                <i class="fa-solid fa-star"></i>
                                            </div>
                                            <span>5★ saja</span>
                                        </label>
                                    </label>
                                </div>
                            </div>
                        </aside>

                        <!-- Product Grid / Content -->
                        <div class="jp-shop-content">

                            <!-- Search bar -->
                            <div class="jp-shop-search-bar">
                                <input
                                    type="search"
                                    v-model="searchQuery"
                                    placeholder="Cari di hasil produk..."
                                    aria-label="Cari produk di halaman ini"
                                    @input="currentPage = 1"
                                >
                                <i class="fa-solid fa-magnifying-glass jp-shop-search-bar-icon" aria-hidden="true"></i>
                            </div>

                            <!-- Empty state -->
                            <div v-if="paginatedProducts.length === 0" style="text-align:center;padding:var(--jp-space-16) var(--jp-space-8);">
                                <i class="fa-solid fa-box-open" style="font-size:3rem;color:var(--jp-gray-300);margin-bottom:var(--jp-space-4);display:block;"></i>
                                <p style="color:var(--jp-gray-500);font-size:var(--jp-text-lg);">Tidak ada produk yang sesuai filter.</p>
                                <button type="button" class="jp-btn jp-btn-primary mt-3" @click="resetFilters">Reset Filter</button>
                            </div>

                            <!-- Product Grid -->
                            <div
                                v-else
                                :class="['jp-product-grid', { 'jp-product-list': viewMode === 'list' }]"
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
                                                <img :src="p.image" :alt="p.name" loading="lazy" width="300" height="225">
                                            </Link>
                                            <div v-if="p.badge" class="jp-product-card-badges">
                                                <span :class="['jp-badge', badgeClass(p.badgeType)]">{{ p.badge }}</span>
                                            </div>
                                            <button
                                                class="jp-product-card-wishlist"
                                                :aria-label="isInWishlist(p.id) ? 'Hapus dari wishlist' : 'Tambah ke wishlist'"
                                                @click="handleToggleWishlist(p)"
                                            >
                                                <i :class="isInWishlist(p.id) ? 'fa-solid fa-heart' : 'fa-regular fa-heart'"></i>
                                            </button>
                                        </div>
                                        <div class="jp-product-card-body">
                                            <span class="jp-product-card-brand">{{ p.brand }}</span>
                                            <h2 class="jp-product-card-name">
                                                <Link :href="`/product/${p.id}`">{{ p.name }}</Link>
                                            </h2>
                                            <div class="jp-product-card-specs">
                                                <span v-for="s in p.specs" :key="s" class="jp-spec-chip">{{ s }}</span>
                                            </div>
                                            <div class="jp-product-card-price">
                                                <div :class="['jp-price', { 'jp-price-sale': p.originalPrice != null }]">{{ fmt(p.price) }}</div>
                                                <div v-if="p.originalPrice != null" class="jp-price-original">{{ fmt(p.originalPrice) }}</div>
                                                <div class="jp-rating mt-2">
                                                    <div class="jp-rating-stars" aria-hidden="true">
                                                        <i v-for="n in stars(p.rating).full" :key="`f${n}`" class="fa-solid fa-star"></i>
                                                        <i v-if="stars(p.rating).half" class="fa-solid fa-star-half-stroke"></i>
                                                        <i v-for="n in stars(p.rating).empty" :key="`e${n}`" class="fa-regular fa-star"></i>
                                                    </div>
                                                    <span class="jp-rating-count">({{ p.reviews }})</span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="jp-product-card-footer">
                                            <button class="jp-btn-cart" @click="handleAddToCart(p)">
                                                <i class="fa-solid fa-bag-shopping"></i> Beli
                                            </button>
                                        </div>
                                    </article>
                                </div>
                            </div>

                            <!-- Pagination -->
                            <div v-if="totalPages > 1" class="jp-shop-pagination" aria-label="Navigasi halaman produk">
                                <ul class="jp-pagination" role="list">
                                    <li :class="['jp-page-item', { disabled: currentPage === 1 }]">
                                        <button class="jp-page-link" :disabled="currentPage === 1" aria-label="Halaman sebelumnya" @click="goPage(currentPage - 1)">
                                            <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
                                        </button>
                                    </li>
                                    <li
                                        v-for="(page, i) in pageNumbers"
                                        :key="i"
                                        :class="['jp-page-item', { active: page === currentPage, disabled: page === '...' }]"
                                    >
                                        <button
                                            class="jp-page-link"
                                            :aria-current="page === currentPage ? 'page' : undefined"
                                            @click="goPage(page)"
                                        >{{ page }}</button>
                                    </li>
                                    <li :class="['jp-page-item', { disabled: currentPage === totalPages }]">
                                        <button class="jp-page-link" :disabled="currentPage === totalPages" aria-label="Halaman berikutnya" @click="goPage(currentPage + 1)">
                                            <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                                        </button>
                                    </li>
                                </ul>
                            </div>

                        </div><!-- /shop-content -->
                    </div><!-- /shop-layout -->
                </div>
            </section>

        </main>

        <!-- Filter Offcanvas (Mobile) -->
        <div class="offcanvas offcanvas-start" tabindex="-1" id="jpFilterOffcanvas"
             aria-labelledby="jpFilterOffcanvasLabel" style="width:300px;max-width:90vw;">
            <div class="offcanvas-header">
                <h5 class="offcanvas-title" id="jpFilterOffcanvasLabel">Filter Produk</h5>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
            </div>
            <div class="offcanvas-body">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem;">
                    <span style="font-size:var(--jp-text-xs);color:var(--jp-gray-500);">
                        Filter aktif: <strong>{{ activeFilterCount }}</strong>
                    </span>
                    <button type="button" class="jp-sidebar-reset" @click="resetFilters">Reset Semua</button>
                </div>

                <!-- Kategori mobile -->
                <div class="jp-filter-card">
                    <div class="jp-filter-header">
                        <span class="jp-filter-title">Kategori</span>
                        <i class="fa-solid fa-chevron-down jp-filter-toggle-icon" style="transform:rotate(180deg);"></i>
                    </div>
                    <div class="jp-filter-body">
                        <label v-for="cat in sidebarCategories.slice(0, 5)" :key="cat.value" class="jp-filter-checkbox-wrap">
                            <input type="checkbox" class="jp-filter-checkbox" :value="cat.value" v-model="selectedCategories" @change="currentPage = 1">
                            <label>{{ cat.label }}</label>
                        </label>
                    </div>
                </div>

                <!-- Brand mobile -->
                <div class="jp-filter-card">
                    <div class="jp-filter-header">
                        <span class="jp-filter-title">Brand</span>
                        <i class="fa-solid fa-chevron-down jp-filter-toggle-icon" style="transform:rotate(180deg);"></i>
                    </div>
                    <div class="jp-filter-body">
                        <label v-for="brand in sidebarBrands.slice(0, 4)" :key="brand.value" class="jp-filter-checkbox-wrap">
                            <input type="checkbox" class="jp-filter-checkbox" :value="brand.value" v-model="selectedBrands" @change="currentPage = 1">
                            <label>{{ brand.label }}</label>
                        </label>
                    </div>
                </div>

                <button class="jp-btn jp-btn-primary jp-btn-block mt-3" type="button" data-bs-dismiss="offcanvas">
                    <i class="fa-solid fa-filter"></i> Terapkan Filter
                </button>
            </div>
        </div>

    </LandingLayout>
</template>