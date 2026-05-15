<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import LandingLayout from '@/layouts/LandingLayout.vue'
import { useCart } from '@/composables/useCart'
import { useWishlist } from '@/composables/useWishlist'

const { addItem: addToCart } = useCart()
const { isInWishlist, toggleItem: toggleWishlist } = useWishlist()

// ─── Prop interfaces ───────────────────────────────────────────
interface ProductData {
    id: number | string
    name: string
    brand: string
    sku: string
    price: number
    originalPrice?: number | null
    images: string[]
    thumbs: { src: string; alt: string }[]
    badge?: string | null
    badgeType?: string | null
    keySpecs: { icon: string; label: string }[]
    specs: { section: string; rows: [string, string][] }[]
    reviewList: { initials: string; name: string; date: string; rating: number; text: string }[]
    ratingBars: { star: string; width: number; count: number }[]
    rating: number
    reviews: number
    sold: number
}

interface RelatedProduct {
    id: number | string
    name: string
    brand: string
    price: number
    originalPrice?: number | null
    image: string
    specs: string[]
    rating: number
    reviews: number
    badge?: string | null
    badgeType?: string | null
}

const props = defineProps<{
    product?: ProductData
    relatedProducts?: RelatedProduct[]
}>()

// ─── Default hardcoded product data ───────────────────────────
const defaultProduct: ProductData = {
    id: 'rtx4090-24gb',
    name: 'RTX 4090 24GB GDDR6X',
    brand: 'NVIDIA GeForce',
    sku: 'RTX4090-24GB-JP',
    price: 22500000,
    originalPrice: 24000000,
    images: [
        'https://images.unsplash.com/photo-1622473590773-f588134b6ce7?w=800&q=80&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1587202372775-e229f172b9d7?w=800&q=80&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1591488320449-011701bb6704?w=800&q=80&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1555617981-dac3880eac6e?w=800&q=80&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1562976540-1502c2145186?w=800&q=80&auto=format&fit=crop',
    ],
    thumbs: [
        { src: 'https://images.unsplash.com/photo-1622473590773-f588134b6ce7?w=200&q=80&auto=format&fit=crop', alt: 'RTX 4090 tampak depan' },
        { src: 'https://images.unsplash.com/photo-1587202372775-e229f172b9d7?w=200&q=80&auto=format&fit=crop', alt: 'RTX 4090 tampak samping' },
        { src: 'https://images.unsplash.com/photo-1591488320449-011701bb6704?w=200&q=80&auto=format&fit=crop', alt: 'RTX 4090 detail konektor' },
        { src: 'https://images.unsplash.com/photo-1555617981-dac3880eac6e?w=200&q=80&auto=format&fit=crop', alt: 'RTX 4090 tampak belakang' },
        { src: 'https://images.unsplash.com/photo-1562976540-1502c2145186?w=200&q=80&auto=format&fit=crop', alt: 'RTX 4090 dalam box' },
    ],
    badge: 'Flagship',
    badgeType: 'flagship',
    rating: 4.9,
    reviews: 89,
    sold: 127,
    keySpecs: [
        { icon: 'fa-solid fa-microchip', label: '16384 CUDA Cores' },
        { icon: 'fa-solid fa-memory', label: '24GB GDDR6X' },
        { icon: 'fa-solid fa-bolt', label: '384-bit Bus' },
        { icon: 'fa-solid fa-gauge-high', label: '2520 MHz Boost' },
        { icon: 'fa-solid fa-plug', label: 'PCIe 4.0 x16' },
        { icon: 'fa-solid fa-plug-circle-plus', label: '450W TDP' },
    ],
    specs: [
        { section: '🔥 GPU Core', rows: [
            ['Arsitektur', 'NVIDIA Ada Lovelace'],
            ['CUDA Cores', '16.384'],
            ['Tensor Cores (Gen 4)', '512'],
            ['RT Cores (Gen 3)', '128'],
            ['Base Clock', '2.235 MHz'],
            ['Boost Clock', '2.520 MHz'],
            ['SM Count', '128'],
        ]},
        { section: '💾 Memory', rows: [
            ['VRAM', '24GB GDDR6X'],
            ['Memory Bus', '384-bit'],
            ['Memory Speed', '21 Gbps'],
            ['Memory Bandwidth', '1.008 GB/s'],
        ]},
        { section: '🖥️ Display & Output', rows: [
            ['Output', '3× DisplayPort 1.4a, 1× HDMI 2.1'],
            ['Max Resolusi', '7680×4320 (8K)'],
            ['Max Refresh Rate', '480Hz (pada 1080p)'],
            ['HDR Support', 'Ya, HDR10 & Dolby Vision'],
            ['HDCP', '2.3'],
        ]},
        { section: '⚡ Power & Thermal', rows: [
            ['TDP', '450W'],
            ['Recommended PSU', '850W (min) — 1000W+ (rekomendasi)'],
            ['Power Connector', '1× 16-pin 600W (termasuk adapter 4× 8-pin)'],
            ['Cooling', 'Triple-fan (tergantung brand/varian)'],
        ]},
        { section: '🔌 Konektivitas', rows: [
            ['Interface', 'PCIe 4.0 x16'],
            ['NVLink', 'Tidak tersedia (konsumen)'],
            ['Resizable BAR', 'Didukung'],
        ]},
        { section: '📏 Dimensi', rows: [
            ['Panjang', '±336mm (tergantung varian)'],
            ['Slot', '3-slot'],
            ['Berat', '±2.1 kg'],
        ]},
        { section: '✨ Teknologi', rows: [
            ['DLSS', 'DLSS 3 (Frame Generation + Super Resolution)'],
            ['Ray Tracing', 'Ya, hardware accelerated (Gen 3)'],
            ['NVIDIA Reflex', 'Didukung'],
            ['NVIDIA Broadcast', 'Didukung (AI noise cancellation)'],
            ['AV1 Encode/Decode', 'Ya, dual NVENC AV1'],
            ['DirectX', 'DirectX 12 Ultimate'],
            ['OpenGL', '4.6'],
            ['Vulkan', '1.3'],
            ['CUDA', 'Compute Capability 8.9'],
        ]},
    ],
    reviewList: [
        { initials: 'AS', name: 'Andi Surya', date: '16 April 2025', rating: 5, text: 'Monster GPU! Cyberpunk 2077 di 4K Ultra + RT Overdrive rata-rata 78 fps dengan DLSS 3 Quality. Tanpa DLSS pun masih 45 fps. Pengiriman Jaya PC super cepat, pagi order sore sudah sampai. Packaging rapi, segel original. Sangat puas!' },
        { initials: 'DR', name: 'Dimas Raharjo', date: '3 April 2025', rating: 5, text: 'Beli buat workstation AI. VRAM 24GB sangat lega untuk fine-tuning model LLM ukuran 7B. Sebelumnya pakai RTX 3080 10GB yang sering OOM. Sekarang bisa running model 13B dengan quantization. Worth every rupiah untuk pekerjaan.' },
        { initials: 'FN', name: 'Fajar Nugroho', date: '21 Maret 2025', rating: 4, text: 'Performa luar biasa, tidak diragukan lagi. Kurang 1 bintang karena konsumsi daya yang sangat tinggi — saya harus upgrade PSU ke 1000W Gold. Tapi itu memang sudah saya ketahui sebelum beli. Pelayanan Jaya PC ramah dan responsif via WA.' },
    ],
    ratingBars: [
        { star: '5★', width: 85, count: 76 },
        { star: '4★', width: 12, count: 11 },
        { star: '3★', width: 2, count: 2 },
        { star: '2★', width: 0, count: 0 },
        { star: '1★', width: 0, count: 0 },
    ],
}

const defaultRelatedProducts: RelatedProduct[] = [
    { id: 'rtx4080-super', name: 'RTX 4080 Super 16GB GDDR6X', brand: 'NVIDIA GeForce', price: 14500000, image: 'https://images.unsplash.com/photo-1587202372775-e229f172b9d7?w=400&q=80&auto=format&fit=crop', specs: ['16GB GDDR6X', '10240 Cores'], rating: 5.0, reviews: 54 },
    { id: 'rtx4070ti-super', name: 'RTX 4070 Ti Super 16GB GDDR6X', brand: 'NVIDIA GeForce', price: 11500000, originalPrice: 12500000, image: 'https://images.unsplash.com/photo-1622473590773-f588134b6ce7?w=400&q=80&auto=format&fit=crop', specs: ['16GB GDDR6X', '8448 Cores'], badge: '-8%', badgeType: 'sale', rating: 5.0, reviews: 127 },
    { id: 'rx7900-xtx', name: 'Radeon RX 7900 XTX 24GB GDDR6', brand: 'AMD Radeon', price: 14200000, image: 'https://images.unsplash.com/photo-1555617981-dac3880eac6e?w=400&q=80&auto=format&fit=crop', specs: ['24GB GDDR6', '6144 Cores'], rating: 4.7, reviews: 62 },
    { id: 'rtx4060ti-16gb', name: 'RTX 4060 Ti 16GB GDDR6', brand: 'NVIDIA GeForce', price: 6500000, originalPrice: 7500000, image: 'https://images.unsplash.com/photo-1562976540-1502c2145186?w=400&q=80&auto=format&fit=crop', specs: ['16GB GDDR6', '4352 Cores'], badge: 'Value Pick', badgeType: 'value', rating: 4.7, reviews: 59 },
]

// ─── Use props or fallback to defaults ────────────────────────
const product = props.product ?? defaultProduct
const relatedProducts = props.relatedProducts ?? defaultRelatedProducts

// ─── State ────────────────────────────────────────────────────
const selectedImageIdx = ref(0)
const qty = ref(1)
const activeTab = ref('deskripsi')
const reviewRating = ref(0)
const reviewHover = ref(0)
const reviewName = ref('')
const reviewEmail = ref('')
const reviewComment = ref('')
const reviewMsg = ref('')
const showStickyBar = ref(false)

// ─── Discount ─────────────────────────────────────────────────
const discountPct = computed(() => {
    if (!product.originalPrice) return 0
    return Math.round(((product.originalPrice - product.price) / product.originalPrice) * 100)
})

// ─── Helpers for badge display ────────────────────────────────
const badgeClass = (type?: string | null) => {
    const map: Record<string, string> = { flagship: 'jp-badge-flagship', sale: 'jp-badge-sale', new: 'jp-badge-new', hot: 'jp-badge-hot', value: 'jp-badge-value' }
    return type ? (map[type] ?? 'jp-badge-new') : ''
}

// ─── Helpers ──────────────────────────────────────────────────
const fmt = (p: number) => 'Rp ' + p.toLocaleString('id-ID')

const stars = (rating: number) => {
    const full = Math.floor(rating)
    const half = rating % 1 >= 0.5 ? 1 : 0
    return { full, half, empty: 5 - full - half }
}

// ─── Methods ──────────────────────────────────────────────────
const selectImage = (idx: number) => { selectedImageIdx.value = idx }

const decreaseQty = () => { if (qty.value > 1) qty.value-- }
const increaseQty = () => { if (qty.value < 10) qty.value++ }

const handleAddToCart = () => {
    for (let i = 0; i < qty.value; i++) {
        addToCart({ id: product.id, name: product.name, price: product.price, image: product.images[0], brand: product.brand })
    }
}

const handleBuyNow = () => {
    handleAddToCart()
    window.location.href = '/cart'
}

const handleToggleWishlist = () => {
    toggleWishlist({ id: product.id, name: product.name, price: product.price, image: product.images[0], brand: product.brand })
}

const copyLink = () => {
    navigator.clipboard.writeText(window.location.href)
}

const shareWA = () => {
    window.open(`https://wa.me/?text=${encodeURIComponent(product.name + ' — ' + window.location.href)}`, '_blank')
}

const submitReview = (e: Event) => {
    e.preventDefault()
    if (!reviewRating.value || !reviewName.value.trim() || !reviewComment.value.trim()) {
        reviewMsg.value = 'error'
        return
    }
    reviewMsg.value = 'success'
    reviewName.value = ''
    reviewEmail.value = ''
    reviewComment.value = ''
    reviewRating.value = 0
}

const handleScroll = () => { showStickyBar.value = window.scrollY > 400 }

onMounted(() => { window.addEventListener('scroll', handleScroll) })
onUnmounted(() => { window.removeEventListener('scroll', handleScroll) })
</script>

<template>
    <LandingLayout>
        <Head>
            <title>{{ product.name }} — GPU Gaming Terbaik 2025 | Jaya PC Jakarta</title>
        </Head>

        <main id="jp-main-content" class="jp-page-main">

            <!-- Breadcrumb -->
            <div class="jp-breadcrumb-wrap" aria-label="Breadcrumb">
                <div class="jp-container">
                    <ol class="jp-breadcrumb-list">
                        <li class="jp-breadcrumb-item"><Link href="/">Home</Link></li>
                        <li class="jp-breadcrumb-item"><Link href="/shop">Shop</Link></li>
                        <li class="jp-breadcrumb-item"><Link href="/shop?cat=gpu">Graphics Card</Link></li>
                        <li class="jp-breadcrumb-item active" aria-current="page">{{ product.name }}</li>
                    </ol>
                </div>
            </div>

            <!-- Product Detail -->
            <section class="jp-section jp-section-sm" aria-label="Detail produk">
                <div class="jp-container">
                    <div class="jp-product-detail-wrap">

                        <!-- Gallery -->
                        <div class="jp-product-gallery">
                            <div class="jp-gallery-main" role="img" :aria-label="`Gambar produk ${product.name}`">
                                <img
                                    :src="product.images[selectedImageIdx]"
                                    :alt="product.name"
                                    loading="eager"
                                    width="600" height="600"
                                >
                                <div class="jp-gallery-badges">
                                    <span class="jp-badge jp-badge-flagship">Flagship</span>
                                    <span class="jp-badge jp-badge-new">Stok Tersedia</span>
                                </div>
                                <button
                                    class="jp-gallery-wishlist"
                                    :aria-label="isInWishlist(product.id) ? 'Hapus dari wishlist' : 'Tambah ke wishlist'"
                                    type="button"
                                    @click="handleToggleWishlist"
                                >
                                    <i :class="isInWishlist(product.id) ? 'fa-solid fa-heart' : 'fa-regular fa-heart'" aria-hidden="true"></i>
                                </button>
                                <div class="jp-gallery-zoom-hint" aria-hidden="true">
                                    <i class="fa-solid fa-magnifying-glass-plus"></i> Klik untuk zoom
                                </div>
                            </div>
                            <div class="jp-gallery-thumbs" role="list" aria-label="Pilihan gambar produk">
                                <div
                                    v-for="(thumb, idx) in product.thumbs"
                                    :key="idx"
                                    :class="['jp-gallery-thumb', { active: selectedImageIdx === idx }]"
                                    role="listitem"
                                    tabindex="0"
                                    :aria-label="`Gambar ${idx + 1}`"
                                    @click="selectImage(idx)"
                                    @keydown.enter="selectImage(idx)"
                                >
                                    <img :src="thumb.src" :alt="thumb.alt" loading="lazy">
                                </div>
                            </div>
                        </div>

                        <!-- Product Info -->
                        <div class="jp-product-info">

                            <div class="jp-product-info-top">
                                <span class="jp-product-brand-label">{{ product.brand }}</span>
                                <span class="jp-badge jp-badge-flagship">Flagship</span>
                                <span class="jp-product-sku">SKU: {{ product.sku }}</span>
                            </div>

                            <h1 class="jp-product-title">{{ product.name }}</h1>

                            <div class="jp-product-rating-row">
                                <div class="jp-rating">
                                    <div class="jp-rating-stars" :aria-label="`Rating ${product.rating} dari 5`">
                                        <i v-for="n in stars(product.rating).full" :key="`f${n}`" class="fa-solid fa-star" aria-hidden="true"></i>
                                        <i v-if="stars(product.rating).half" class="fa-solid fa-star-half-stroke" aria-hidden="true"></i>
                                        <i v-for="n in stars(product.rating).empty" :key="`e${n}`" class="fa-regular fa-star" aria-hidden="true"></i>
                                    </div>
                                    <span class="jp-product-rating-score">{{ product.rating }}</span>
                                </div>
                                <button class="jp-product-review-count" type="button" @click="activeTab = 'reviews'">{{ product.reviews }} Ulasan</button>
                                <span class="jp-product-sold-count">
                                    <i class="fa-solid fa-fire" aria-hidden="true" style="color:var(--jp-accent);"></i>
                                    {{ product.sold }} terjual
                                </span>
                                <span class="jp-product-stock in-stock">
                                    <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                                    Stok Tersedia
                                </span>
                            </div>

                            <div class="jp-product-price-wrap">
                                <div class="jp-product-price-main">{{ fmt(product.price) }}</div>
                                <div v-if="product.originalPrice" class="jp-product-price-original">
                                    <span class="jp-product-price-was">{{ fmt(product.originalPrice) }}</span>
                                    <span class="jp-product-discount-pct">HEMAT {{ discountPct }}%</span>
                                </div>
                                <p class="jp-product-price-note">
                                    <i class="fa-solid fa-credit-card" aria-hidden="true"></i>
                                    Cicilan 0% mulai Rp 937.500/bulan (24 bulan via BCA/Mandiri/BNI)
                                </p>
                                <div class="jp-product-key-specs">
                                    <span v-for="s in product.keySpecs" :key="s.label" class="jp-key-spec">
                                        <i :class="s.icon"></i> {{ s.label }}
                                    </span>
                                </div>
                            </div>

                            <!-- Qty + Actions -->
                            <div style="display:flex;flex-direction:column;gap:var(--jp-space-4);">
                                <div style="display:flex;align-items:center;gap:var(--jp-space-4);">
                                    <span style="font-size:var(--jp-text-sm);font-weight:var(--jp-fw-medium);color:var(--jp-gray-700);">Jumlah:</span>
                                    <div class="jp-qty-input" role="group" aria-label="Pilih jumlah">
                                        <button class="jp-qty-btn" type="button" aria-label="Kurangi jumlah" @click="decreaseQty">−</button>
                                        <input class="jp-qty-value" type="number" :value="qty" min="1" max="10" aria-label="Jumlah produk" @change="qty = Math.min(10, Math.max(1, Number(($event.target as HTMLInputElement).value)))">
                                        <button class="jp-qty-btn" type="button" aria-label="Tambah jumlah" @click="increaseQty">+</button>
                                    </div>
                                    <span style="font-size:var(--jp-text-xs);color:var(--jp-gray-400);">Maks. 10 unit/transaksi</span>
                                </div>

                                <div class="jp-product-action-row">
                                    <button class="jp-btn jp-btn-primary jp-btn-lg" type="button" aria-label="Tambah ke keranjang" @click="handleAddToCart">
                                        <i class="fa-solid fa-bag-shopping" aria-hidden="true"></i>
                                        Tambah ke Keranjang
                                    </button>
                                    <button class="jp-btn jp-btn-accent jp-btn-lg" type="button" aria-label="Beli sekarang" @click="handleBuyNow">
                                        <i class="fa-solid fa-bolt" aria-hidden="true"></i>
                                        Beli Sekarang
                                    </button>
                                </div>

                                <a
                                    href="https://wa.me/6281280097479?text=Halo%20Jaya%20PC%2C%20saya%20ingin%20tanya%20tentang%20RTX%204090%2024GB"
                                    class="jp-btn jp-btn-wa jp-btn-block"
                                    target="_blank" rel="noopener"
                                    aria-label="Tanya via WhatsApp"
                                >
                                    <i class="fa-brands fa-whatsapp" aria-hidden="true"></i>
                                    Konsultasi via WhatsApp
                                </a>

                                <div style="display:flex;gap:var(--jp-space-2);align-items:center;">
                                    <span style="font-size:var(--jp-text-xs);color:var(--jp-gray-400);">Bagikan:</span>
                                    <button class="jp-share-btn jp-share-btn-copy" type="button" @click="copyLink">
                                        <i class="fa-solid fa-link" aria-hidden="true"></i> Salin Link
                                    </button>
                                    <button class="jp-share-btn jp-share-btn-wa" type="button" @click="shareWA">
                                        <i class="fa-brands fa-whatsapp" aria-hidden="true"></i> WhatsApp
                                    </button>
                                </div>
                            </div>

                            <div class="jp-product-meta-info">
                                <div class="jp-product-meta-row">
                                    <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                                    <span class="jp-product-meta-label">Garansi</span>
                                    <span class="jp-product-meta-value">3 Tahun Garansi Resmi Distributor NVIDIA Indonesia</span>
                                </div>
                                <div class="jp-product-meta-row">
                                    <i class="fa-solid fa-truck-fast" aria-hidden="true"></i>
                                    <span class="jp-product-meta-label">Pengiriman</span>
                                    <span class="jp-product-meta-value">Same-day delivery area Jakarta (order sebelum 14.00 WIB)</span>
                                </div>
                                <div class="jp-product-meta-row">
                                    <i class="fa-solid fa-rotate" aria-hidden="true"></i>
                                    <span class="jp-product-meta-label">Retur</span>
                                    <span class="jp-product-meta-value">Retur 3 hari jika produk cacat atau tidak sesuai deskripsi</span>
                                </div>
                                <div class="jp-product-meta-row">
                                    <i class="fa-solid fa-screwdriver-wrench" aria-hidden="true"></i>
                                    <span class="jp-product-meta-label">Rakit Gratis</span>
                                    <span class="jp-product-meta-value">Beli komponen di Jaya PC, kami rakit PC gratis oleh teknisi profesional</span>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
            </section>

            <!-- Detail Tabs -->
            <section class="jp-section jp-section-sm" aria-label="Informasi produk detail">
                <div class="jp-container">
                    <div class="jp-detail-tabs">

                        <div class="jp-detail-tab-nav" role="tablist" aria-label="Tab informasi produk">
                            <button
                                :class="['jp-detail-tab-btn', { active: activeTab === 'deskripsi' }]"
                                role="tab"
                                :aria-selected="activeTab === 'deskripsi'"
                                type="button"
                                @click="activeTab = 'deskripsi'"
                            >
                                <i class="fa-solid fa-file-lines" aria-hidden="true"></i> Deskripsi
                            </button>
                            <button
                                :class="['jp-detail-tab-btn', { active: activeTab === 'spesifikasi' }]"
                                role="tab"
                                :aria-selected="activeTab === 'spesifikasi'"
                                type="button"
                                @click="activeTab = 'spesifikasi'"
                            >
                                <i class="fa-solid fa-list-check" aria-hidden="true"></i> Spesifikasi
                            </button>
                            <button
                                :class="['jp-detail-tab-btn', { active: activeTab === 'reviews' }]"
                                role="tab"
                                :aria-selected="activeTab === 'reviews'"
                                type="button"
                                @click="activeTab = 'reviews'"
                            >
                                <i class="fa-solid fa-star" aria-hidden="true"></i> Ulasan
                                <span class="jp-badge jp-badge-new" style="font-size:9px;padding:2px 6px;">{{ product.reviews }}</span>
                            </button>
                        </div>

                        <!-- Tab: Deskripsi -->
                        <div v-show="activeTab === 'deskripsi'" class="jp-detail-tab-content active" role="tabpanel" aria-label="Deskripsi produk">
                            <div class="jp-article-body">
                                <p>
                                    <strong>NVIDIA GeForce RTX 4090</strong> adalah GPU flagship generasi Ada Lovelace —
                                    kartu grafis tercepat yang pernah ada untuk konsumen. Dengan <strong>16.384 CUDA Cores</strong>
                                    dan memori <strong>24GB GDDR6X</strong> berkecepatan 21 Gbps, RTX 4090 memberikan
                                    performa gaming yang jauh melampaui generasi sebelumnya.
                                </p>
                                <h2>Performa Gaming 4K yang Tak Tertandingi</h2>
                                <p>
                                    RTX 4090 mampu menjalankan game AAA terbaru di resolusi 4K dengan frame rate tinggi,
                                    bahkan dengan ray tracing dan DLSS 3 aktif. Game seperti Cyberpunk 2077, Alan Wake 2,
                                    dan Hogwarts Legacy berjalan mulus di atas 60 fps pada pengaturan ultra tertinggi.
                                </p>
                                <h2>DLSS 3 — Frame Generation Revolusioner</h2>
                                <p>
                                    Teknologi <strong>DLSS 3 Frame Generation</strong> eksklusif untuk GPU Ada Lovelace
                                    menggunakan AI untuk menghasilkan frame tambahan, melipatgandakan frame rate tanpa
                                    mengorbankan kualitas visual.
                                </p>
                                <h2>Untuk Creator &amp; AI Workload</h2>
                                <p>
                                    VRAM 24GB yang besar memungkinkan rendering 3D kompleks, video editing 8K,
                                    dan inferensi model AI lokal tanpa batasan.
                                </p>
                                <blockquote>
                                    <p>"RTX 4090 bukan hanya GPU gaming — ini adalah workstation AI dalam satu kartu grafis. Performa CUDA-nya 3x lebih cepat dari RTX 3090 Ti untuk training model ML kecil."</p>
                                </blockquote>
                                <h3>Apa yang Ada di Dalam Box?</h3>
                                <ul>
                                    <li>1× NVIDIA GeForce RTX 4090 (versi sesuai brand pilihan)</li>
                                    <li>1× Adapter daya 16-pin ke 4× 8-pin PCIe</li>
                                    <li>Panduan instalasi cepat</li>
                                    <li>Kartu garansi resmi distributor</li>
                                </ul>
                                <h3>Kompatibilitas &amp; Kebutuhan Sistem</h3>
                                <ul>
                                    <li>Slot PCIe: x16 (kompatibel PCIe 3.0, 4.0, 5.0)</li>
                                    <li>Power supply minimum: <strong>850W</strong> (direkomendasikan 1000W+)</li>
                                    <li>Konektor daya: 1× 16-pin (600W) atau 3× 8-pin via adapter</li>
                                    <li>Panjang kartu: ±336mm — pastikan case mendukung</li>
                                    <li>Output display: 3× DisplayPort 1.4a, 1× HDMI 2.1</li>
                                </ul>
                            </div>
                        </div>

                        <!-- Tab: Spesifikasi -->
                        <div v-show="activeTab === 'spesifikasi'" class="jp-detail-tab-content" role="tabpanel" aria-label="Spesifikasi teknis produk">
                            <table class="jp-spec-table" :aria-label="`Tabel spesifikasi ${product.name}`">
                                <thead>
                                    <tr><th colspan="2">Spesifikasi Teknis — NVIDIA GeForce RTX 4090 24GB</th></tr>
                                </thead>
                                <tbody>
                                    <template v-for="group in product.specs" :key="group.section">
                                        <tr><td colspan="2" class="jp-spec-section-header">{{ group.section }}</td></tr>
                                        <tr v-for="[label, value] in group.rows" :key="label">
                                            <td>{{ label }}</td>
                                            <td>{{ value }}</td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>

                        <!-- Tab: Ulasan -->
                        <div v-show="activeTab === 'reviews'" class="jp-detail-tab-content" role="tabpanel" aria-label="Ulasan pelanggan">

                            <div class="jp-review-summary">
                                <div class="jp-review-score-big">
                                    <div class="jp-review-score-num">{{ product.rating }}</div>
                                    <div class="jp-rating-stars" :aria-label="`Rating ${product.rating} bintang`" style="justify-content:center;margin:8px 0;">
                                        <i class="fa-solid fa-star" aria-hidden="true"></i>
                                        <i class="fa-solid fa-star" aria-hidden="true"></i>
                                        <i class="fa-solid fa-star" aria-hidden="true"></i>
                                        <i class="fa-solid fa-star" aria-hidden="true"></i>
                                        <i class="fa-solid fa-star" aria-hidden="true"></i>
                                    </div>
                                    <div class="jp-review-score-label">dari {{ product.reviews }} ulasan</div>
                                </div>
                                <div class="jp-review-bars" aria-label="Distribusi rating">
                                    <div v-for="bar in product.ratingBars" :key="bar.star" class="jp-review-bar-row">
                                        <span class="jp-review-bar-label">{{ bar.star }}</span>
                                        <div class="jp-review-bar-track">
                                            <div class="jp-review-bar-fill" :style="`width:${bar.width}%`"></div>
                                        </div>
                                        <span class="jp-review-bar-count">{{ bar.count }}</span>
                                    </div>
                                </div>
                            </div>

                            <div role="list" aria-label="Daftar ulasan pelanggan">
                                <div v-for="review in product.reviewList" :key="review.name" class="jp-review-card" role="listitem">
                                    <div class="jp-review-card-header">
                                        <div class="jp-review-author">
                                            <div class="jp-review-avatar" aria-hidden="true">{{ review.initials }}</div>
                                            <div>
                                                <div class="jp-review-name">{{ review.name }}</div>
                                                <div class="jp-review-date">{{ review.date }}</div>
                                            </div>
                                        </div>
                                        <div>
                                            <div class="jp-rating-stars" :aria-label="`Rating ${review.rating} bintang`">
                                                <i v-for="n in review.rating" :key="`rs${n}`" class="fa-solid fa-star" aria-hidden="true"></i>
                                                <i v-for="n in (5 - review.rating)" :key="`re${n}`" class="fa-regular fa-star" aria-hidden="true"></i>
                                            </div>
                                            <div class="jp-review-verified">
                                                <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                                                Pembelian Terverifikasi
                                            </div>
                                        </div>
                                    </div>
                                    <p class="jp-review-text">{{ review.text }}</p>
                                </div>
                            </div>

                            <!-- Form Tulis Ulasan -->
                            <div style="margin-top:var(--jp-space-8);padding-top:var(--jp-space-8);border-top:var(--jp-border-width) solid var(--jp-border-color);">
                                <h3 style="font-size:var(--jp-text-lg);font-weight:var(--jp-fw-bold);margin-bottom:var(--jp-space-5);text-transform:uppercase;letter-spacing:var(--jp-ls-tight);">Tulis Ulasan</h3>
                                <div v-if="reviewMsg === 'success'" class="jp-alert jp-alert-success" style="margin-bottom:var(--jp-space-4);">
                                    <i class="fa-solid fa-circle-check"></i> Ulasan berhasil dikirim. Terima kasih!
                                </div>
                                <div v-if="reviewMsg === 'error'" class="jp-alert jp-alert-error" style="margin-bottom:var(--jp-space-4);">
                                    <i class="fa-solid fa-triangle-exclamation"></i> Mohon isi rating, nama, dan ulasan.
                                </div>
                                <form novalidate @submit="submitReview">
                                    <div style="display:flex;align-items:center;gap:var(--jp-space-3);margin-bottom:var(--jp-space-5);">
                                        <span style="font-size:var(--jp-text-sm);color:var(--jp-gray-700);font-weight:var(--jp-fw-medium);">Rating:</span>
                                        <div style="display:flex;gap:var(--jp-space-1);" role="radiogroup" aria-label="Pilih rating">
                                            <button
                                                v-for="n in 5"
                                                :key="n"
                                                type="button"
                                                class="jp-review-star-input"
                                                :aria-label="`${n} bintang`"
                                                @click="reviewRating = n"
                                                @mouseenter="reviewHover = n"
                                                @mouseleave="reviewHover = 0"
                                            >
                                                <i
                                                    :class="n <= (reviewHover || reviewRating) ? 'fa-solid fa-star' : 'fa-regular fa-star'"
                                                    style="font-size:1.5rem;color:var(--jp-star-filled);cursor:pointer;"
                                                    aria-hidden="true"
                                                ></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--jp-space-4);margin-bottom:var(--jp-space-4);">
                                        <div class="jp-form-group">
                                            <label class="jp-form-label" for="jpReviewName">Nama <span class="required">*</span></label>
                                            <input type="text" id="jpReviewName" class="jp-form-control" placeholder="Nama kamu" v-model="reviewName" required>
                                        </div>
                                        <div class="jp-form-group">
                                            <label class="jp-form-label" for="jpReviewEmail">Email</label>
                                            <input type="email" id="jpReviewEmail" class="jp-form-control" placeholder="email@contoh.com" v-model="reviewEmail">
                                        </div>
                                    </div>
                                    <div class="jp-form-group">
                                        <label class="jp-form-label" for="jpReviewComment">Ulasan <span class="required">*</span></label>
                                        <textarea id="jpReviewComment" class="jp-form-control" rows="4" placeholder="Ceritakan pengalamanmu dengan produk ini..." v-model="reviewComment" required></textarea>
                                    </div>
                                    <button type="submit" class="jp-btn jp-btn-primary">
                                        <i class="fa-solid fa-paper-plane" aria-hidden="true"></i> Kirim Ulasan
                                    </button>
                                </form>
                            </div>

                        </div>
                    </div>
                </div>
            </section>

            <!-- Related Products -->
            <section class="jp-section-surface jp-section-sm" aria-labelledby="jpRelatedTitle">
                <div class="jp-container">
                    <div class="jp-related-products">
                        <div class="jp-section-header">
                            <div class="jp-section-header-left">
                                <div class="jp-section-label">GPU NVIDIA GeForce</div>
                                <h2 class="jp-section-title" id="jpRelatedTitle">Produk <span class="accent">Terkait</span></h2>
                            </div>
                            <div class="jp-section-header-right">
                                <Link href="/shop?cat=gpu" class="jp-see-all">Lihat Semua GPU <i class="fa-solid fa-arrow-right"></i></Link>
                            </div>
                        </div>
                        <div class="jp-product-grid" role="list" aria-label="Produk terkait">
                            <div v-for="p in relatedProducts" :key="p.id" class="jp-product-card-wrap" role="listitem">
                                <article class="jp-product-card">
                                    <div class="jp-product-card-img">
                                        <Link :href="`/product/${p.id}`">
                                            <img :src="p.image" :alt="p.name" loading="lazy" width="300" height="225">
                                        </Link>
                                        <div v-if="p.badge" class="jp-product-card-badges">
                                            <span :class="['jp-badge', badgeClass(p.badgeType)]">{{ p.badge }}</span>
                                        </div>
                                        <button class="jp-product-card-wishlist" :aria-label="isInWishlist(p.id) ? 'Hapus dari wishlist' : 'Tambah ke wishlist'" @click="toggleWishlist({ id: p.id, name: p.name, price: p.price, image: p.image, brand: p.brand })">
                                            <i :class="isInWishlist(p.id) ? 'fa-solid fa-heart' : 'fa-regular fa-heart'"></i>
                                        </button>
                                    </div>
                                    <div class="jp-product-card-body">
                                        <span class="jp-product-card-brand">{{ p.brand }}</span>
                                        <h3 class="jp-product-card-name"><Link :href="`/product/${p.id}`">{{ p.name }}</Link></h3>
                                        <div class="jp-product-card-specs">
                                            <span v-for="s in p.specs" :key="s" class="jp-spec-chip">{{ s }}</span>
                                        </div>
                                        <div class="jp-product-card-price">
                                            <div :class="['jp-price', { 'jp-price-sale': p.originalPrice }]">{{ fmt(p.price) }}</div>
                                            <div v-if="p.originalPrice" class="jp-price-original">{{ fmt(p.originalPrice) }}</div>
                                            <div class="jp-rating mt-2">
                                                <div class="jp-rating-stars" aria-hidden="true">
                                                    <i v-for="n in Math.floor(p.rating)" :key="`f${n}`" class="fa-solid fa-star"></i>
                                                    <i v-if="p.rating % 1 >= 0.5" class="fa-solid fa-star-half-stroke"></i>
                                                </div>
                                                <span class="jp-rating-count">({{ p.reviews }})</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="jp-product-card-footer">
                                        <button class="jp-btn-cart" @click="addToCart({ id: p.id, name: p.name, price: p.price, image: p.image, brand: p.brand })">
                                            <i class="fa-solid fa-bag-shopping"></i> Beli
                                        </button>
                                    </div>
                                </article>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

        </main>

        <!-- Sticky Cart Bar -->
        <div
            v-show="showStickyBar"
            class="jp-sticky-cart-bar"
            role="complementary"
            aria-label="Bar pembelian cepat"
        >
            <div class="jp-container">
                <div class="jp-sticky-cart-inner">
                    <div class="jp-sticky-cart-product">
                        <div class="jp-sticky-cart-img">
                            <img :src="product.images[0]" :alt="product.name" loading="lazy">
                        </div>
                        <div>
                            <div class="jp-sticky-cart-name">{{ product.name }}</div>
                            <div class="jp-rating-stars" aria-hidden="true" style="margin-top:2px;">
                                <i v-for="n in 5" :key="n" class="fa-solid fa-star" style="font-size:10px;color:var(--jp-star-filled);"></i>
                            </div>
                        </div>
                    </div>
                    <div class="jp-sticky-cart-price">{{ fmt(product.price) }}</div>
                    <div class="jp-sticky-cart-actions">
                        <button class="jp-btn jp-btn-primary" type="button" aria-label="Tambah ke keranjang" @click="handleAddToCart">
                            <i class="fa-solid fa-bag-shopping" aria-hidden="true"></i>
                            Tambah ke Keranjang
                        </button>
                        <button class="jp-btn jp-btn-accent" type="button" aria-label="Beli sekarang" @click="handleBuyNow">
                            <i class="fa-solid fa-bolt" aria-hidden="true"></i>
                            Beli Sekarang
                        </button>
                    </div>
                </div>
            </div>
        </div>

    </LandingLayout>
</template>