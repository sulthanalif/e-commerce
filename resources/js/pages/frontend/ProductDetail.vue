<script setup lang="ts">
import { useCart, type ProductSkuData } from '@/composables/useCart';
import { useWhatsapp } from '@/composables/useWhatsapp';
import { useWishlist } from '@/composables/useWishlist';
import LandingLayout from '@/layouts/LandingLayout.vue';
import { trackEcommerce } from '@/lib/analytics';
import { openChat } from '@/lib/chat';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { articleHtml } from '@/lib/articleHtml';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';


const { addItem: addToCart, saveProductSkus } = useCart();
const { isInWishlist, toggleItem: toggleWishlist } = useWishlist();

// ─── Prop interfaces ───────────────────────────────────────────
interface SpecRow {
    label: string;
    value: string;
}
interface SpecSection {
    section: string;
    rows: SpecRow[];
}
interface GameEntry {
    game: string;
    image: string;
    fps: Record<string, number | null>;
}
interface AppEntry {
    app: string;
    image: string;
    level: string;
}
interface PerformanceData {
    gaming?: GameEntry[];
    office?: AppEntry[];
    editing?: AppEntry[];
}

interface MediaItem {
    src: string;
    alt: string;
    isVideo: boolean;
}

interface ProductData {
    id: string;
    sku_id?: string;
    name: string;
    brand: string;
    category: string;
    categorySlug: string;
    alsoIn?: { label: string; href: string }[];
    sku: string;
    price: number;
    originalPrice?: number | null;
    images: MediaItem[];
    thumbs: MediaItem[];
    badge?: string | null;
    badgeType?: string | null;
    description?: string;
    warranty?: string | null;
    installmentNote?: string | null;
    keySpecs: { icon: string; label: string }[];
    specs: SpecSection[];
    performanceData?: PerformanceData | null;
    reviewList: {
        id: string;
        initials: string;
        name: string;
        date: string;
        rating: number;
        text: string;
        sku_label: string | null;
        is_guest: boolean;
        media: { path: string; type: 'image' | 'video'; name: string }[];
    }[];
    ratingBars: { star: string; width: number; count: number }[];
    rating: number;
    reviews: number;
    sold: number;
    skus?: ProductSkuData[];
}

interface RelatedProduct {
    id: string;
    name: string;
    brand: string;
    price: number;
    originalPrice?: number | null;
    image: string;
    specs: string[];
    rating: number;
    reviews: number;
    badge?: string | null;
    badgeType?: string | null;
    inStock: boolean;
}

const props = defineProps<{
    product?: ProductData;
    relatedProducts?: RelatedProduct[];
}>();

// ─── Default hardcoded product data ───────────────────────────
const defaultProduct: ProductData = {
    id: 'rtx4090-24gb',
    name: 'RTX 4090 24GB GDDR6X',
    brand: 'NVIDIA GeForce',
    category: 'GPU',
    categorySlug: 'gpu',
    sku: 'RTX4090-24GB-JP',
    price: 22500000,
    originalPrice: 24000000,
    images: [
        {
            src: 'https://images.unsplash.com/photo-1622473590773-f588134b6ce7?w=800&q=80&auto=format&fit=crop',
            alt: 'RTX 4090 tampak depan',
            isVideo: false,
        },
        {
            src: 'https://images.unsplash.com/photo-1587202372775-e229f172b9d7?w=800&q=80&auto=format&fit=crop',
            alt: 'RTX 4090 tampak samping',
            isVideo: false,
        },
        {
            src: 'https://images.unsplash.com/photo-1591488320449-011701bb6704?w=800&q=80&auto=format&fit=crop',
            alt: 'RTX 4090 detail konektor',
            isVideo: false,
        },
        {
            src: 'https://images.unsplash.com/photo-1555617981-dac3880eac6e?w=800&q=80&auto=format&fit=crop',
            alt: 'RTX 4090 tampak belakang',
            isVideo: false,
        },
        {
            src: 'https://images.unsplash.com/photo-1562976540-1502c2145186?w=800&q=80&auto=format&fit=crop',
            alt: 'RTX 4090 dalam box',
            isVideo: false,
        },
    ],
    thumbs: [
        {
            src: 'https://images.unsplash.com/photo-1622473590773-f588134b6ce7?w=200&q=80&auto=format&fit=crop',
            alt: 'RTX 4090 tampak depan',
            isVideo: false,
        },
        {
            src: 'https://images.unsplash.com/photo-1587202372775-e229f172b9d7?w=200&q=80&auto=format&fit=crop',
            alt: 'RTX 4090 tampak samping',
            isVideo: false,
        },
        {
            src: 'https://images.unsplash.com/photo-1591488320449-011701bb6704?w=200&q=80&auto=format&fit=crop',
            alt: 'RTX 4090 detail konektor',
            isVideo: false,
        },
        {
            src: 'https://images.unsplash.com/photo-1555617981-dac3880eac6e?w=200&q=80&auto=format&fit=crop',
            alt: 'RTX 4090 tampak belakang',
            isVideo: false,
        },
        {
            src: 'https://images.unsplash.com/photo-1562976540-1502c2145186?w=200&q=80&auto=format&fit=crop',
            alt: 'RTX 4090 dalam box',
            isVideo: false,
        },
    ],
    badge: 'Flagship',
    badgeType: 'flagship',
    description:
        '<p><strong>NVIDIA GeForce RTX 4090</strong> adalah GPU flagship generasi Ada Lovelace — kartu grafis tercepat yang pernah ada untuk konsumen.</p><h2>Performa Gaming 4K yang Tak Tertandingi</h2><p>RTX 4090 mampu menjalankan game AAA terbaru di resolusi 4K dengan frame rate tinggi, bahkan dengan ray tracing dan DLSS 3 aktif.</p>',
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
        {
            section: '🔥 GPU Core',
            rows: [
                { label: 'Arsitektur', value: 'NVIDIA Ada Lovelace' },
                { label: 'CUDA Cores', value: '16.384' },
                { label: 'Tensor Cores (Gen 4)', value: '512' },
                { label: 'RT Cores (Gen 3)', value: '128' },
                { label: 'Base Clock', value: '2.235 MHz' },
                { label: 'Boost Clock', value: '2.520 MHz' },
            ],
        },
        {
            section: '💾 Memory',
            rows: [
                { label: 'VRAM', value: '24GB GDDR6X' },
                { label: 'Memory Bus', value: '384-bit' },
                { label: 'Memory Speed', value: '21 Gbps' },
                { label: 'Memory Bandwidth', value: '1.008 GB/s' },
            ],
        },
        {
            section: '⚡ Power & Thermal',
            rows: [
                { label: 'TDP', value: '450W' },
                {
                    label: 'Recommended PSU',
                    value: '850W (min) — 1000W+ (rekomendasi)',
                },
                {
                    label: 'Cooling',
                    value: 'Triple-fan (tergantung brand/varian)',
                },
            ],
        },
        {
            section: '✨ Teknologi',
            rows: [
                {
                    label: 'DLSS',
                    value: 'DLSS 3 (Frame Generation + Super Resolution)',
                },
                {
                    label: 'Ray Tracing',
                    value: 'Ya, hardware accelerated (Gen 3)',
                },
                { label: 'DirectX', value: 'DirectX 12 Ultimate' },
            ],
        },
    ],
    reviewList: [
        {
            id: 1,
            initials: 'AS',
            name: 'Andi Surya',
            date: '16 April 2025',
            rating: 5,
            text: 'Monster GPU! Cyberpunk 2077 di 4K Ultra + RT Overdrive rata-rata 78 fps dengan DLSS 3 Quality. Sangat puas!',
        },
        {
            id: 2,
            initials: 'DR',
            name: 'Dimas Raharjo',
            date: '3 April 2025',
            rating: 5,
            text: 'Beli buat workstation AI. VRAM 24GB sangat lega untuk fine-tuning model LLM ukuran 7B. Worth every rupiah.',
        },
        {
            id: 3,
            initials: 'FN',
            name: 'Fajar Nugroho',
            date: '21 Maret 2025',
            rating: 4,
            text: 'Performa luar biasa. Kurang 1 bintang karena konsumsi daya tinggi. Pelayanan Jaya PC ramah dan responsif.',
        },
    ],
    ratingBars: [
        { star: '5★', width: 85, count: 76 },
        { star: '4★', width: 12, count: 11 },
        { star: '3★', width: 2, count: 2 },
        { star: '2★', width: 0, count: 0 },
        { star: '1★', width: 0, count: 0 },
    ],
};

const defaultRelatedProducts: RelatedProduct[] = [
    {
        id: 'rtx4080-super',
        name: 'RTX 4080 Super 16GB GDDR6X',
        brand: 'NVIDIA GeForce',
        price: 14500000,
        image: 'https://images.unsplash.com/photo-1587202372775-e229f172b9d7?w=400&q=80&auto=format&fit=crop',
        specs: ['16GB GDDR6X', '10240 Cores'],
        rating: 5.0,
        reviews: 54,
        inStock: true,
    },
    {
        id: 'rtx4070ti-super',
        name: 'RTX 4070 Ti Super 16GB GDDR6X',
        brand: 'NVIDIA GeForce',
        price: 11500000,
        originalPrice: 12500000,
        image: 'https://images.unsplash.com/photo-1622473590773-f588134b6ce7?w=400&q=80&auto=format&fit=crop',
        specs: ['16GB GDDR6X', '8448 Cores'],
        badge: '-8%',
        badgeType: 'sale',
        rating: 5.0,
        reviews: 127,
        inStock: true,
    },
    {
        id: 'rx7900-xtx',
        name: 'Radeon RX 7900 XTX 24GB GDDR6',
        brand: 'AMD Radeon',
        price: 14200000,
        image: 'https://images.unsplash.com/photo-1555617981-dac3880eac6e?w=400&q=80&auto=format&fit=crop',
        specs: ['24GB GDDR6', '6144 Cores'],
        rating: 4.7,
        reviews: 62,
        inStock: true,
    },
    {
        id: 'rtx4060ti-16gb',
        name: 'RTX 4060 Ti 16GB GDDR6',
        brand: 'NVIDIA GeForce',
        price: 6500000,
        originalPrice: 7500000,
        image: 'https://images.unsplash.com/photo-1562976540-1502c2145186?w=400&q=80&auto=format&fit=crop',
        specs: ['16GB GDDR6', '4352 Cores'],
        badge: 'Value Pick',
        badgeType: 'value',
        rating: 4.7,
        reviews: 59,
        inStock: true,
    },
];

// ─── Use props or fallback to defaults ────────────────────────
const product = props.product ?? defaultProduct;

// Lama garansi diisi bebas oleh admin ("12 bulan", "3 Tahun"). Kalau kosong,
// kalimatnya tetap tampil tanpa angka — bukan angka contoh yang sudah usang.
// Kosong = baris cicilan (beserta ikonnya) tidak dirender sama sekali.
const cicilanText = computed(() => (product.installmentNote ?? '').trim());

const garansiText = computed(() => {
    const lama = (product.warranty ?? '').trim();
    return lama
        ? `${lama} Garansi Resmi Distributor Indonesia`
        : 'Garansi Resmi Distributor Indonesia';
});
const relatedProducts = props.relatedProducts ?? defaultRelatedProducts;

const page = usePage();

// ─── State ────────────────────────────────────────────────────
const selectedImageIdx = ref(0);
const qty = ref(1);
const activeTab = ref('deskripsi');
const reviewHover = ref(0);

// ── Review media lightbox ──────────────────────────────────────────────────
const reviewLightbox = ref<{
    items: { path: string; type: 'image' | 'video'; name: string }[];
    index: number;
} | null>(null);

const openReviewLightbox = (
    items: { path: string; type: 'image' | 'video'; name: string }[],
    index: number,
) => {
    reviewLightbox.value = { items, index };
};
const closeReviewLightbox = () => {
    reviewLightbox.value = null;
};
const reviewLightboxPrev = () => {
    if (!reviewLightbox.value) return;
    const len = reviewLightbox.value.items.length;
    reviewLightbox.value.index = (reviewLightbox.value.index - 1 + len) % len;
};
const reviewLightboxNext = () => {
    if (!reviewLightbox.value) return;
    reviewLightbox.value.index =
        (reviewLightbox.value.index + 1) % reviewLightbox.value.items.length;
};
const currentReviewMedia = computed(() =>
    reviewLightbox.value
        ? reviewLightbox.value.items[reviewLightbox.value.index]
        : null,
);
const showStickyBar = ref(false);
const activePerformanceTab = ref<'gaming' | 'office' | 'editing'>('gaming');
const activeResolution = ref<'1080p' | '1440p' | '4k'>('1080p');

const availableResolutions = computed(() => {
    const games = product.performanceData?.gaming ?? [];
    const resolutions: ('1080p' | '1440p' | '4k')[] = ['1080p', '1440p', '4k'];
    return resolutions.filter((r) =>
        games.some((g) => g.fps?.[r] != null && g.fps?.[r] !== 0),
    );
});

const levelColor = (level: string) => {
    if (level === 'Sangat Lancar')
        return 'color:#15803d;background:#dcfce7;border:1px solid #bbf7d0;';
    if (level === 'Lancar')
        return 'color:#16a34a;background:#f0fdf4;border:1px solid #bbf7d0;';
    if (level === 'Cukup')
        return 'color:#b45309;background:#fef9c3;border:1px solid #fde68a;';
    return 'color:#b91c1c;background:#fee2e2;border:1px solid #fecaca;';
};

// Auto-select first available resolution on mount
const initResolution = () => {
    if (
        availableResolutions.value.length &&
        !availableResolutions.value.includes(activeResolution.value)
    ) {
        activeResolution.value = availableResolutions.value[0];
    }
};
watch(availableResolutions, initResolution, { immediate: true });

// ─── Variant selector ─────────────────────────────────────────
const selectedAttrs = ref<Record<string, string>>({});

const hasVariants = computed(() => (product.skus?.length ?? 0) > 1);

const attributeGroups = computed((): Record<string, string[]> => {
    const groups: Record<string, string[]> = {};
    for (const sku of product.skus ?? []) {
        for (const attr of sku.attributes) {
            if (!groups[attr.name]) groups[attr.name] = [];
            if (!groups[attr.name].includes(attr.value))
                groups[attr.name].push(attr.value);
        }
    }
    return groups;
});

const selectedSku = computed(() => {
    const skus = product.skus ?? [];
    if (!skus.length) return null;
    const attrNames = Object.keys(selectedAttrs.value);
    if (!attrNames.length) return skus[0];
    return (
        skus.find((sku) =>
            sku.attributes.every(
                (attr) => selectedAttrs.value[attr.name] === attr.value,
            ),
        ) ?? skus[0]
    );
});

// SKU habis stok tetap tampil tapi tidak bisa dipilih (hanya saat produk punya >1 varian)
const isVariantValueOutOfStock = (attrName: string, val: string) => {
    const skus = product.skus ?? [];
    const candidate = { ...selectedAttrs.value, [attrName]: val };
    const matches = skus.filter((sku) =>
        sku.attributes.every((attr) => candidate[attr.name] === attr.value),
    );
    return matches.length > 0 && matches.every((sku) => (sku.stock ?? 0) <= 0);
};

const displayPrice = computed(() => selectedSku.value?.price ?? product.price);
const displayOriginalPrice = computed(() =>
    selectedSku.value
        ? (selectedSku.value.original_price ?? null)
        : (product.originalPrice ?? null),
);
const displaySkuId = computed(() => selectedSku.value?.id ?? product.sku_id);
const displayStock = computed(() => selectedSku.value?.stock ?? 0);
const maxQty = computed(() =>
    Math.min(10, Math.max(1, displayStock.value || 10)),
);
const isOutOfStock = computed(() => (selectedSku.value?.stock ?? 1) <= 0);

const skuAttrIconMap: Record<string, string> = {
    kapasitas: 'fa-solid fa-memory',
    varian: 'fa-solid fa-memory',
    warna: 'fa-solid fa-palette',
};
const skuAttrIcon = (attrName: string) => {
    const lower = attrName.toLowerCase();
    for (const [key, icon] of Object.entries(skuAttrIconMap)) {
        if (lower.includes(key)) return icon;
    }
    return 'fa-solid fa-tag';
};

const displayKeySpecs = computed(() => {
    const attrs = selectedSku.value?.attributes;
    if (attrs?.length) {
        return attrs.map((a) => ({
            icon: skuAttrIcon(a.name),
            label: a.value,
        }));
    }
    return product.keySpecs ?? [];
});

const displayDiscountLabel = computed(
    () => selectedSku.value?.discount_label ?? null,
);

// Auto-select the first discounted SKU (or first SKU) so variant buttons are highlighted
// and the correct SKU data is shown immediately
// `?sku=` datang dari kartu varian di halaman custom (Page Builder).
const skuFromUrl = new URLSearchParams(page.url.split('?')[1] ?? '').get('sku');
const initSkuSelection = () => {
    const skus = product.skus ?? [];
    if (!skus.length) return;
    const target =
        skus.find((s) => s.id === skuFromUrl) ??
        skus.find((s) => s.original_price !== null) ??
        skus[0];
    if (!target.attributes.length) return;
    const attrs: Record<string, string> = {};
    for (const attr of target.attributes) attrs[attr.name] = attr.value;
    selectedAttrs.value = attrs;
};
initSkuSelection();

watch(selectedSku, () => {
    if (qty.value > maxQty.value) qty.value = maxQty.value;
});

const reviewForm = useForm({
    name: '',
    email: '',
    rating: 0,
    body: '',
    _hp: '',
});

const reviewMsg = computed(() => {
    const flash = page.props.flash as any;
    if (flash?.success) return 'success';
    return '';
});

// ─── Discount ─────────────────────────────────────────────────
const discountPct = computed(() => {
    if (!displayOriginalPrice.value) return 0;
    return Math.round(
        ((displayOriginalPrice.value - displayPrice.value) /
            displayOriginalPrice.value) *
            100,
    );
});

// ─── Helpers for badge display ────────────────────────────────
const badgeClass = (type?: string | null) => {
    const map: Record<string, string> = {
        flagship: 'jp-badge-flagship',
        sale: 'jp-badge-sale',
        new: 'jp-badge-new',
        hot: 'jp-badge-hot',
        value: 'jp-badge-value',
    };
    return type ? (map[type] ?? 'jp-badge-new') : '';
};

// ─── Helpers ──────────────────────────────────────────────────
const fmt = (p: number) => 'Rp ' + p.toLocaleString('id-ID');

// Staf membalas chat dari panel admin, jadi tombol tanya admin hanya untuk pelanggan & guest.
const canAskAdmin = computed(
    () => (page.props as any).chatEnabled && !(page.props as any).chat?.staff,
);
const askAdmin = () =>
    openChat({ type: 'product', id: String(product.id), title: product.name });

// Pesan tanya produk — template & nomornya dari Settings -> Profil Toko.
const { waLink } = useWhatsapp();
const productWaLink = computed(() =>
    waLink('wa_msg_product', {
        produk: product.name,
        harga: fmt(displayPrice.value),
        link: typeof window !== 'undefined' ? window.location.href : '',
    }),
);

const stars = (rating: number) => {
    const full = Math.floor(rating);
    const half = rating % 1 >= 0.5 ? 1 : 0;
    return { full, half, empty: 5 - full - half };
};

// ─── SKU image sync ───────────────────────────────────────────
const skuImageOverride = ref<string | null>(null);

watch(selectedSku, (sku) => {
    const img = sku?.image ?? null;
    if (!img) {
        skuImageOverride.value = null;
        return;
    }
    const imgFile = img.split('/').pop() ?? '';
    const idx = product.images.findIndex(
        (m) => m.src === img || (imgFile && m.src.includes(imgFile)),
    );
    if (idx !== -1) {
        selectedImageIdx.value = idx;
        skuImageOverride.value = null;
    } else {
        skuImageOverride.value = img;
    }
});

const activeMedia = computed(() => {
    if (skuImageOverride.value)
        return {
            src: skuImageOverride.value,
            alt: product.name,
            isVideo: false,
        };
    return product.images[selectedImageIdx.value] ?? product.images[0];
});

// ─── Methods ──────────────────────────────────────────────────
const selectImage = (idx: number) => {
    selectedImageIdx.value = idx;
    skuImageOverride.value = null;
};

const decreaseQty = () => {
    if (qty.value > 1) qty.value--;
};
const increaseQty = () => {
    if (qty.value < maxQty.value) qty.value++;
};

const firstImageSrc =
    product.images.find((m) => !m.isVideo)?.src ?? product.images[0]?.src ?? '';

const cartMsg = ref<{ type: 'ok' | 'err'; text: string } | null>(null);
let cartMsgTimer: ReturnType<typeof setTimeout>;

const handleAddToCart = () => {
    if (!displaySkuId.value) {
        cartMsg.value = {
            type: 'err',
            text: 'Produk ini belum tersedia untuk dipesan. Hubungi kami via WhatsApp.',
        };
        return;
    }
    if (isOutOfStock.value) {
        cartMsg.value = { type: 'err', text: 'Stok habis untuk varian ini.' };
        return;
    }
    addToCart({
        id: product.id,
        sku_id: displaySkuId.value,
        name: product.name,
        price: displayPrice.value,
        image: selectedSku.value?.image ?? firstImageSrc,
        brand: product.brand,
    });
    const currentQty = qty.value;
    if (currentQty > 1) {
        const item = {
            id: product.id,
            sku_id: displaySkuId.value,
            name: product.name,
            price: displayPrice.value,
            image: selectedSku.value?.image ?? firstImageSrc,
            brand: product.brand,
        };
        for (let i = 1; i < currentQty; i++) addToCart(item);
    }
    cartMsg.value = {
        type: 'ok',
        text: `${qty.value} item berhasil ditambahkan ke keranjang!`,
    };
    clearTimeout(cartMsgTimer);
    cartMsgTimer = setTimeout(() => {
        cartMsg.value = null;
    }, 3000);
};

const handleBuyNow = () => {
    if (!displaySkuId.value) {
        cartMsg.value = {
            type: 'err',
            text: 'Produk ini belum tersedia untuk dipesan. Hubungi kami via WhatsApp.',
        };
        return;
    }
    if (isOutOfStock.value) {
        cartMsg.value = { type: 'err', text: 'Stok habis untuk varian ini.' };
        return;
    }
    handleAddToCart();
    window.location.href = '/cart';
};

const handleToggleWishlist = () => {
    toggleWishlist({
        id: product.id,
        name: product.name,
        price: product.price,
        image: firstImageSrc,
        brand: product.brand,
    });
};

const copyLink = () => {
    navigator.clipboard.writeText(window.location.href);
};

const shareWA = () => {
    window.open(
        `https://wa.me/?text=${encodeURIComponent(product.name + ' — ' + window.location.href)}`,
        '_blank',
    );
};

const submitReview = () => {
    if (
        !reviewForm.rating ||
        !reviewForm.name.trim() ||
        !reviewForm.body.trim()
    )
        return;
    reviewForm.post(`/product/${product.id}/reviews`, {
        preserveScroll: true,
        onSuccess: () => {
            reviewForm.reset();
            activeTab.value = 'reviews';
        },
    });
};

const handleScroll = () => {
    showStickyBar.value = window.scrollY > 400;
};

// ─── Lightbox ─────────────────────────────────────────────────
const lightboxOpen = ref(false);
const lightboxIdx = ref(0);
const lightboxZoom = ref(1);
const lightboxImages = computed(() => product.images);

const openLightbox = () => {
    lightboxIdx.value = lightboxImages.value.findIndex(
        (m) => m.src === activeMedia.value.src,
    );
    if (lightboxIdx.value === -1) lightboxIdx.value = 0;
    lightboxZoom.value = 1;
    lightboxOpen.value = true;
    document.body.style.overflow = 'hidden';
};

const closeLightbox = () => {
    lightboxOpen.value = false;
    lightboxZoom.value = 1;
    document.body.style.overflow = '';
};

const lightboxPrev = () => {
    lightboxIdx.value =
        (lightboxIdx.value - 1 + lightboxImages.value.length) %
        lightboxImages.value.length;
    lightboxZoom.value = 1;
};

const lightboxNext = () => {
    lightboxIdx.value = (lightboxIdx.value + 1) % lightboxImages.value.length;
    lightboxZoom.value = 1;
};

const lightboxWheel = (e: WheelEvent) => {
    e.preventDefault();
    const delta = e.deltaY < 0 ? 0.15 : -0.15;
    lightboxZoom.value = Math.min(4, Math.max(1, lightboxZoom.value + delta));
};

const lightboxKeydown = (e: KeyboardEvent) => {
    if (!lightboxOpen.value) return;
    if (e.key === 'Escape') closeLightbox();
    if (e.key === 'ArrowLeft') lightboxPrev();
    if (e.key === 'ArrowRight') lightboxNext();
};

onMounted(() => {
    trackEcommerce('view_item', {
        value: displayPrice.value,
        items: [
            {
                item_id: String(product.id),
                item_name: product.name,
                item_brand: product.brand,
                price: displayPrice.value,
                quantity: 1,
            },
        ],
    });
    window.addEventListener('scroll', handleScroll);
    window.addEventListener('keydown', lightboxKeydown);
    if (product.skus?.length) {
        saveProductSkus(product.id, product.skus);
        if (!product.skus.some((s) => s.id === skuFromUrl)) {
            for (const attr of product.skus[0].attributes) {
                selectedAttrs.value[attr.name] = attr.value;
            }
        }
    }
});
onUnmounted(() => {
    window.removeEventListener('scroll', handleScroll);
    window.removeEventListener('keydown', lightboxKeydown);
    document.body.style.overflow = '';
});
</script>

<template>
    <LandingLayout>
        <Head>
            <title>{{ product.name }} | Jaya PC Jakarta</title>
        </Head>

        <main id="jp-main-content" class="jp-page-main">
            <!-- Breadcrumb -->
            <div class="jp-breadcrumb-wrap" aria-label="Breadcrumb">
                <div class="jp-container">
                    <ol class="jp-breadcrumb-list">
                        <li class="jp-breadcrumb-item">
                            <Link href="/">Home</Link>
                        </li>
                        <li class="jp-breadcrumb-item">
                            <Link href="/shop">Shop</Link>
                        </li>
                        <li v-if="product.category" class="jp-breadcrumb-item">
                            <Link :href="`/shop?cat=${product.categorySlug}`">{{
                                product.category
                            }}</Link>
                        </li>
                        <li
                            class="jp-breadcrumb-item active"
                            aria-current="page"
                        >
                            {{ product.name }}
                        </li>
                    </ol>
                </div>
            </div>

            <!-- Product Detail -->
            <section
                class="jp-section jp-section-sm"
                aria-label="Detail produk"
            >
                <div class="jp-container">
                    <div class="jp-product-detail-wrap">
                        <!-- Gallery -->
                        <div class="jp-product-gallery">
                            <div
                                class="jp-gallery-main"
                                :aria-label="`Media produk ${product.name}`"
                                @click="openLightbox"
                            >
                                <!-- Video preview (muted, no controls — klik buka lightbox) -->
                                <video
                                    v-if="activeMedia.isVideo"
                                    :key="`main-vid-${selectedImageIdx}`"
                                    :src="activeMedia.src"
                                    playsinline
                                    muted
                                    loop
                                    :autoplay="selectedImageIdx === 0"
                                    style="
                                        width: 100%;
                                        height: 100%;
                                        object-fit: contain;
                                        border-radius: inherit;
                                        pointer-events: none;
                                    "
                                ></video>
                                <!-- Image -->
                                <img
                                    v-else
                                    :src="activeMedia.src"
                                    :alt="activeMedia.alt"
                                    loading="eager"
                                    width="600"
                                    height="600"
                                    @error="
                                        (
                                            $event.target as HTMLImageElement
                                        ).src = '/images/default.jpg'
                                    "
                                />
                                <div class="jp-gallery-badges">
                                    <span
                                        v-if="
                                            displayDiscountLabel ||
                                            product.badge
                                        "
                                        :class="[
                                            'jp-badge',
                                            displayDiscountLabel
                                                ? 'jp-badge-sale'
                                                : badgeClass(product.badgeType),
                                        ]"
                                        >{{
                                            displayDiscountLabel ??
                                            product.badge
                                        }}</span
                                    >
                                    <span
                                        v-if="!isOutOfStock"
                                        class="jp-badge jp-badge-new"
                                        >Stok Tersedia</span
                                    >
                                </div>
                                <button
                                    class="jp-gallery-wishlist"
                                    :aria-label="
                                        isInWishlist(product.id)
                                            ? 'Hapus dari wishlist'
                                            : 'Tambah ke wishlist'
                                    "
                                    type="button"
                                    @click="handleToggleWishlist"
                                >
                                    <i
                                        :class="
                                            isInWishlist(product.id)
                                                ? 'fa-solid fa-heart'
                                                : 'fa-regular fa-heart'
                                        "
                                        aria-hidden="true"
                                    ></i>
                                </button>
                                <div
                                    v-if="!activeMedia.isVideo"
                                    class="jp-gallery-zoom-hint"
                                    aria-hidden="true"
                                >
                                    <i
                                        class="fa-solid fa-magnifying-glass-plus"
                                    ></i>
                                    Klik untuk zoom
                                </div>
                                <div
                                    v-else
                                    class="jp-gallery-zoom-hint"
                                    aria-hidden="true"
                                >
                                    <i
                                        class="fa-solid fa-up-right-and-down-left-from-center"
                                    ></i>
                                    Klik untuk perbesar
                                </div>
                            </div>
                            <div
                                class="jp-gallery-thumbs"
                                role="list"
                                aria-label="Pilihan media produk"
                            >
                                <div
                                    v-for="(thumb, idx) in product.thumbs"
                                    :key="idx"
                                    :class="[
                                        'jp-gallery-thumb',
                                        {
                                            active:
                                                !skuImageOverride &&
                                                selectedImageIdx === idx,
                                        },
                                    ]"
                                    role="listitem"
                                    tabindex="0"
                                    :aria-label="`Media ${idx + 1}`"
                                    @click="selectImage(idx)"
                                    @keydown.enter="selectImage(idx)"
                                >
                                    <!-- Video thumbnail -->
                                    <div
                                        v-if="thumb.isVideo"
                                        class="jp-thumb-video-wrap"
                                    >
                                        <video
                                            :src="thumb.src"
                                            muted
                                            preload="metadata"
                                            class="jp-thumb-video-preview"
                                        ></video>
                                        <div class="jp-thumb-video-overlay">
                                            <div class="jp-thumb-play-btn">
                                                <i class="fa-solid fa-play"></i>
                                            </div>
                                        </div>
                                        <span class="jp-thumb-video-badge"
                                            >VIDEO</span
                                        >
                                    </div>
                                    <img
                                        v-else
                                        :src="thumb.src"
                                        :alt="thumb.alt"
                                        loading="lazy"
                                        @error="
                                            (
                                                $event.target as HTMLImageElement
                                            ).src = '/images/default.jpg'
                                        "
                                    />
                                </div>
                            </div>
                        </div>

                        <!-- Product Info -->
                        <div class="jp-product-info">
                            <div class="jp-product-info-top">
                                <span class="jp-product-brand-label">{{
                                    product.brand
                                }}</span>
                                <span
                                    v-if="displayDiscountLabel || product.badge"
                                    :class="[
                                        'jp-badge',
                                        displayDiscountLabel
                                            ? 'jp-badge-sale'
                                            : badgeClass(product.badgeType),
                                    ]"
                                    >{{
                                        displayDiscountLabel ?? product.badge
                                    }}</span
                                >
                            </div>

                            <h1 class="jp-product-title">{{ product.name }}</h1>

                            <p v-if="product.alsoIn?.length" class="jp-product-also-in">
                                <span>Juga ada di</span>
                                <Link
                                    v-for="t in product.alsoIn"
                                    :key="t.href"
                                    :href="t.href"
                                    class="jp-product-also-in-chip"
                                    >{{ t.label }}</Link
                                >
                            </p>

                            <div class="jp-product-rating-row">
                                <div class="jp-rating">
                                    <div
                                        class="jp-rating-stars"
                                        :aria-label="`Rating ${product.rating} dari 5`"
                                    >
                                        <i
                                            v-for="n in stars(product.rating)
                                                .full"
                                            :key="`f${n}`"
                                            class="fa-solid fa-star"
                                            aria-hidden="true"
                                        ></i>
                                        <i
                                            v-if="stars(product.rating).half"
                                            class="fa-solid fa-star-half-stroke"
                                            aria-hidden="true"
                                        ></i>
                                        <i
                                            v-for="n in stars(product.rating)
                                                .empty"
                                            :key="`e${n}`"
                                            class="fa-regular fa-star"
                                            aria-hidden="true"
                                        ></i>
                                    </div>
                                    <span class="jp-product-rating-score">{{
                                        product.rating
                                    }}</span>
                                </div>
                                <button
                                    class="jp-product-review-count"
                                    type="button"
                                    @click="activeTab = 'reviews'"
                                >
                                    {{ product.reviews }} Ulasan
                                </button>
                                <span class="jp-product-sold-count">
                                    <i
                                        class="fa-solid fa-fire"
                                        aria-hidden="true"
                                        style="color: var(--jp-accent)"
                                    ></i>
                                    {{ product.sold }} terjual
                                </span>
                                <span
                                    :class="[
                                        'jp-product-stock',
                                        isOutOfStock ? 'out-stock' : 'in-stock',
                                    ]"
                                >
                                    <i
                                        :class="
                                            isOutOfStock
                                                ? 'fa-solid fa-circle-xmark'
                                                : 'fa-solid fa-circle-check'
                                        "
                                        aria-hidden="true"
                                    ></i>
                                    {{
                                        isOutOfStock
                                            ? 'Stok Habis'
                                            : 'Stok Tersedia'
                                    }}
                                </span>
                            </div>

                            <div class="jp-product-price-wrap">
                                <div class="jp-product-price-main">
                                    {{ fmt(displayPrice) }}
                                </div>
                                <div
                                    v-if="displayOriginalPrice"
                                    class="jp-product-price-original"
                                >
                                    <span class="jp-product-price-was">{{
                                        fmt(displayOriginalPrice)
                                    }}</span>
                                    <span class="jp-product-discount-pct"
                                        >HEMAT {{ discountPct }}%</span
                                    >
                                </div>
                                <p
                                    v-if="cicilanText"
                                    class="jp-product-price-note"
                                >
                                    <i
                                        class="fa-solid fa-credit-card"
                                        aria-hidden="true"
                                    ></i>
                                    {{ cicilanText }}
                                </p>
                                <!-- Garis pemisahnya ikut blok ini, jadi tanpa
                                     v-if produk tanpa key spec menyisakan garis
                                     nyangkut di bawah harga. -->
                                <div
                                    v-if="displayKeySpecs.length"
                                    class="jp-product-key-specs"
                                >
                                    <span
                                        v-for="s in displayKeySpecs"
                                        :key="s.label"
                                        class="jp-key-spec"
                                    >
                                        <i :class="s.icon"></i> {{ s.label }}
                                    </span>
                                </div>
                            </div>

                            <!-- Variant Selector -->
                            <div v-if="hasVariants" class="jp-variant-selector">
                                <div
                                    v-for="(
                                        values, attrName
                                    ) in attributeGroups"
                                    :key="attrName"
                                    class="jp-variant-group"
                                >
                                    <div class="jp-variant-label">
                                        {{ attrName }}:
                                        <strong>{{
                                            selectedAttrs[attrName]
                                        }}</strong>
                                    </div>
                                    <div class="jp-variant-options">
                                        <button
                                            v-for="val in values"
                                            :key="val"
                                            :class="[
                                                'jp-variant-btn',
                                                {
                                                    'jp-variant-btn--active':
                                                        selectedAttrs[
                                                            attrName
                                                        ] === val,
                                                    'jp-variant-btn--disabled':
                                                        isVariantValueOutOfStock(
                                                            attrName,
                                                            val,
                                                        ),
                                                },
                                            ]"
                                            type="button"
                                            :disabled="
                                                isVariantValueOutOfStock(
                                                    attrName,
                                                    val,
                                                )
                                            "
                                            @click="
                                                selectedAttrs[attrName] = val
                                            "
                                        >
                                            {{ val }}
                                            <span
                                                v-if="
                                                    isVariantValueOutOfStock(
                                                        attrName,
                                                        val,
                                                    )
                                                "
                                                class="jp-variant-btn-sold"
                                                >Habis</span
                                            >
                                        </button>
                                    </div>
                                </div>
                                <div
                                    v-if="isOutOfStock"
                                    class="jp-variant-stock-warn"
                                >
                                    <i
                                        class="fa-solid fa-triangle-exclamation"
                                    ></i>
                                    Stok habis untuk varian ini
                                </div>
                                <div v-else class="jp-variant-stock-ok">
                                    <i class="fa-solid fa-circle-check"></i>
                                    Stok tersedia: {{ displayStock }} unit
                                </div>
                            </div>

                            <!-- Qty + Actions -->
                            <div
                                style="
                                    display: flex;
                                    flex-direction: column;
                                    gap: var(--jp-space-4);
                                "
                            >
                                <div
                                    style="
                                        display: flex;
                                        align-items: center;
                                        gap: var(--jp-space-4);
                                    "
                                >
                                    <span
                                        style="
                                            font-size: var(--jp-text-sm);
                                            font-weight: var(--jp-fw-medium);
                                            color: var(--jp-gray-700);
                                        "
                                        >Jumlah:</span
                                    >
                                    <div
                                        class="jp-qty-input"
                                        role="group"
                                        aria-label="Pilih jumlah"
                                    >
                                        <button
                                            class="jp-qty-btn"
                                            type="button"
                                            aria-label="Kurangi jumlah"
                                            @click="decreaseQty"
                                        >
                                            −
                                        </button>
                                        <input
                                            class="jp-qty-value"
                                            type="number"
                                            :value="qty"
                                            min="1"
                                            :max="maxQty"
                                            aria-label="Jumlah produk"
                                            @change="
                                                qty = Math.min(
                                                    maxQty,
                                                    Math.max(
                                                        1,
                                                        Number(
                                                            (
                                                                $event.target as HTMLInputElement
                                                            ).value,
                                                        ),
                                                    ),
                                                )
                                            "
                                        />
                                        <button
                                            class="jp-qty-btn"
                                            type="button"
                                            aria-label="Tambah jumlah"
                                            @click="increaseQty"
                                        >
                                            +
                                        </button>
                                    </div>
                                    <span
                                        style="
                                            font-size: var(--jp-text-xs);
                                            color: var(--jp-gray-400);
                                        "
                                        >Maks. {{ maxQty }} unit/transaksi</span
                                    >
                                </div>

                                <div class="jp-product-action-row">
                                    <button
                                        class="jp-btn jp-btn-primary jp-btn-lg"
                                        type="button"
                                        :disabled="
                                            !displaySkuId || isOutOfStock
                                        "
                                        aria-label="Tambah ke keranjang"
                                        @click="handleAddToCart"
                                    >
                                        <i
                                            class="fa-solid fa-bag-shopping"
                                            aria-hidden="true"
                                        ></i>
                                        Tambah ke Keranjang
                                    </button>
                                    <button
                                        class="jp-btn jp-btn-accent jp-btn-lg"
                                        type="button"
                                        :disabled="
                                            !displaySkuId || isOutOfStock
                                        "
                                        aria-label="Beli sekarang"
                                        @click="handleBuyNow"
                                    >
                                        <i
                                            class="fa-solid fa-bolt"
                                            aria-hidden="true"
                                        ></i>
                                        Beli Sekarang
                                    </button>
                                </div>

                                <!-- Cart feedback -->
                                <div
                                    v-if="cartMsg"
                                    :style="
                                        cartMsg.type === 'ok'
                                            ? 'display:flex;align-items:center;gap:8px;padding:10px 14px;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;font-size:var(--jp-text-sm);color:#15803d;'
                                            : 'display:flex;align-items:center;gap:8px;padding:10px 14px;background:#fef2f2;border:1px solid #fecaca;border-radius:8px;font-size:var(--jp-text-sm);color:#dc2626;'
                                    "
                                >
                                    <i
                                        :class="
                                            cartMsg.type === 'ok'
                                                ? 'fa-solid fa-circle-check'
                                                : 'fa-solid fa-triangle-exclamation'
                                        "
                                        aria-hidden="true"
                                    ></i>
                                    {{ cartMsg.text }}
                                </div>

                                <div
                                    style="
                                        display: flex;
                                        flex-wrap: wrap;
                                        gap: var(--jp-space-3);
                                    "
                                >
                                    <!-- Tinggi & jarak sama dengan baris Keranjang/Beli; padding samping dikecilkan supaya muat 2 kolom di HP. -->
                                    <a
                                        :href="productWaLink"
                                        class="jp-btn jp-btn-wa jp-btn-lg"
                                        style="
                                            flex: 1 1 140px;
                                            padding-inline: var(--jp-space-4);
                                        "
                                        target="_blank"
                                        rel="noopener"
                                        aria-label="Konsultasi via WhatsApp"
                                    >
                                        <i
                                            class="fa-brands fa-whatsapp"
                                            aria-hidden="true"
                                        ></i>
                                        WhatsApp
                                    </a>
                                    <button
                                        v-if="canAskAdmin"
                                        type="button"
                                        class="jp-btn jp-btn-primary jp-btn-lg"
                                        style="
                                            flex: 1 1 140px;
                                            padding-inline: var(--jp-space-4);
                                        "
                                        aria-label="Live chat dengan admin soal produk ini"
                                        @click="askAdmin"
                                    >
                                        <i
                                            class="fa-regular fa-comments"
                                            aria-hidden="true"
                                        ></i>
                                        Live Chat
                                    </button>
                                </div>

                                <div
                                    style="
                                        display: flex;
                                        gap: var(--jp-space-2);
                                        align-items: center;
                                    "
                                >
                                    <span
                                        style="
                                            font-size: var(--jp-text-xs);
                                            color: var(--jp-gray-400);
                                        "
                                        >Bagikan:</span
                                    >
                                    <button
                                        class="jp-share-btn jp-share-btn-copy"
                                        type="button"
                                        @click="copyLink"
                                    >
                                        <i
                                            class="fa-solid fa-link"
                                            aria-hidden="true"
                                        ></i>
                                        Salin Link
                                    </button>
                                    <button
                                        class="jp-share-btn jp-share-btn-wa"
                                        type="button"
                                        @click="shareWA"
                                    >
                                        <i
                                            class="fa-brands fa-whatsapp"
                                            aria-hidden="true"
                                        ></i>
                                        WhatsApp
                                    </button>
                                </div>
                            </div>

                            <div class="jp-product-meta-info">
                                <div class="jp-product-meta-row">
                                    <i
                                        class="fa-solid fa-shield-halved"
                                        aria-hidden="true"
                                    ></i>
                                    <span class="jp-product-meta-label"
                                        >Garansi</span
                                    >
                                    <a
                                        href="/kebijakan/kebijakan-garansi"
                                        target="_blank"
                                        rel="noopener"
                                        class="jp-product-meta-value hover:underline"
                                        title="Pelajari rincian Kebijakan Garansi resmi"
                                    >{{
                                        garansiText
                                    }}</a>
                                </div>
                                <div class="jp-product-meta-row">
                                    <i
                                        class="fa-solid fa-truck-fast"
                                        aria-hidden="true"
                                    ></i>
                                    <span class="jp-product-meta-label"
                                        >Pengiriman</span
                                    >
                                    <span class="jp-product-meta-value"
                                        >Same-day delivery area Jakarta (order
                                        sebelum 14.00 WIB)</span
                                    >
                                </div>
                                <div class="jp-product-meta-row">
                                    <i
                                        class="fa-solid fa-rotate"
                                        aria-hidden="true"
                                    ></i>
                                    <span class="jp-product-meta-label"
                                        >Retur</span
                                    >
                                    <span class="jp-product-meta-value"
                                        >Retur 3 hari jika produk cacat atau
                                        tidak sesuai deskripsi</span
                                    >
                                </div>
                                <div class="jp-product-meta-row">
                                    <i
                                        class="fa-solid fa-screwdriver-wrench"
                                        aria-hidden="true"
                                    ></i>
                                    <span class="jp-product-meta-label"
                                        >Rakit Gratis</span
                                    >
                                    <span class="jp-product-meta-value"
                                        >Beli komponen di Jaya PC, kami rakit PC
                                        gratis oleh teknisi profesional</span
                                    >
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Performance Section -->
            <section
                v-if="
                    product.performanceData &&
                    (product.performanceData.gaming?.length ||
                        product.performanceData.office?.length ||
                        product.performanceData.editing?.length)
                "
                class="jp-section jp-section-sm"
                aria-label="Data performa produk"
            >
                <div class="jp-container">
                    <div class="jp-detail-tabs">
                        <!-- Tab nav — sama persis gaya jp-detail-tab-nav -->
                        <div
                            class="jp-detail-tab-nav"
                            style="
                                justify-content: space-between;
                                flex-wrap: wrap;
                                gap: 8px;
                            "
                            role="tablist"
                            aria-label="Tab performa produk"
                        >
                            <div style="display: flex; gap: 0">
                                <button
                                    v-if="
                                        product.performanceData.gaming?.length
                                    "
                                    type="button"
                                    :class="[
                                        'jp-detail-tab-btn',
                                        {
                                            active:
                                                activePerformanceTab ===
                                                'gaming',
                                        },
                                    ]"
                                    role="tab"
                                    :aria-selected="
                                        activePerformanceTab === 'gaming'
                                    "
                                    @click="activePerformanceTab = 'gaming'"
                                >
                                    <i
                                        class="fa-solid fa-gamepad"
                                        aria-hidden="true"
                                    ></i>
                                    Gaming Performance
                                </button>
                                <button
                                    v-if="
                                        product.performanceData.office?.length
                                    "
                                    type="button"
                                    :class="[
                                        'jp-detail-tab-btn',
                                        {
                                            active:
                                                activePerformanceTab ===
                                                'office',
                                        },
                                    ]"
                                    role="tab"
                                    :aria-selected="
                                        activePerformanceTab === 'office'
                                    "
                                    @click="activePerformanceTab = 'office'"
                                >
                                    <i
                                        class="fa-solid fa-briefcase"
                                        aria-hidden="true"
                                    ></i>
                                    Office Support
                                </button>
                                <button
                                    v-if="
                                        product.performanceData.editing?.length
                                    "
                                    type="button"
                                    :class="[
                                        'jp-detail-tab-btn',
                                        {
                                            active:
                                                activePerformanceTab ===
                                                'editing',
                                        },
                                    ]"
                                    role="tab"
                                    :aria-selected="
                                        activePerformanceTab === 'editing'
                                    "
                                    @click="activePerformanceTab = 'editing'"
                                >
                                    <i
                                        class="fa-solid fa-film"
                                        aria-hidden="true"
                                    ></i>
                                    Editing Support
                                </button>
                            </div>

                            <!-- Resolution toggle (gaming only) -->
                            <div
                                v-if="activePerformanceTab === 'gaming'"
                                style="
                                    display: flex;
                                    gap: 4px;
                                    align-items: center;
                                    padding: 0 4px;
                                "
                            >
                                <button
                                    v-for="res in [
                                        '1080p',
                                        '1440p',
                                        '4k',
                                    ] as const"
                                    :key="res"
                                    type="button"
                                    :disabled="
                                        !availableResolutions.includes(res)
                                    "
                                    @click="
                                        availableResolutions.includes(res) &&
                                        (activeResolution = res)
                                    "
                                    :class="[
                                        'jp-variant-btn',
                                        {
                                            'jp-variant-btn--active':
                                                activeResolution === res,
                                        },
                                    ]"
                                    :style="
                                        !availableResolutions.includes(res)
                                            ? 'opacity:.35;cursor:not-allowed;'
                                            : ''
                                    "
                                    style="padding: 4px 12px; font-size: 12px"
                                >
                                    {{ res === '4k' ? '4K' : res }}
                                </button>
                            </div>
                        </div>

                        <!-- Tab content wrapper -->
                        <div
                            class="jp-detail-tab-content active"
                            style="padding-top: 20px"
                        >
                            <!-- FPS note -->
                            <p
                                v-if="activePerformanceTab === 'gaming'"
                                style="
                                    font-size: 11px;
                                    color: var(--jp-gray-400, #9ca3af);
                                    margin: 0 0 16px;
                                    display: flex;
                                    align-items: center;
                                    gap: 5px;
                                "
                            >
                                <i
                                    class="fa-solid fa-circle-info"
                                    style="color: #2563eb"
                                ></i>
                                Data FPS berdasarkan konfigurasi hardware produk
                                ini
                            </p>

                            <!-- Gaming cards -->
                            <div
                                v-if="activePerformanceTab === 'gaming'"
                                style="
                                    display: grid;
                                    grid-template-columns: repeat(
                                        auto-fill,
                                        minmax(130px, 1fr)
                                    );
                                    gap: 12px;
                                "
                            >
                                <div
                                    v-for="entry in product.performanceData
                                        .gaming"
                                    :key="entry.game"
                                    style="
                                        background: #fff;
                                        border: 1.5px solid #e5e7eb;
                                        border-radius: 12px;
                                        overflow: hidden;
                                        transition:
                                            border-color 0.2s,
                                            box-shadow 0.2s;
                                    "
                                    onmouseover="
                                        this.style.borderColor = '#2563eb';
                                        this.style.boxShadow =
                                            '0 2px 12px rgba(37,99,235,.1)';
                                    "
                                    onmouseout="
                                        this.style.borderColor = '#e5e7eb';
                                        this.style.boxShadow = 'none';
                                    "
                                >
                                    <div
                                        style="
                                            width: 100%;
                                            aspect-ratio: 1/1;
                                            overflow: hidden;
                                            background: #f3f4f6;
                                        "
                                    >
                                        <img
                                            v-if="entry.image"
                                            :src="entry.image"
                                            :alt="entry.game"
                                            style="
                                                width: 100%;
                                                height: 100%;
                                                object-fit: cover;
                                            "
                                            loading="lazy"
                                        />
                                        <div
                                            v-else
                                            style="
                                                width: 100%;
                                                height: 100%;
                                                display: flex;
                                                align-items: center;
                                                justify-content: center;
                                                font-size: 2rem;
                                            "
                                        >
                                            🎮
                                        </div>
                                    </div>
                                    <div style="padding: 10px 10px 12px">
                                        <p
                                            style="
                                                font-size: 11px;
                                                color: #6b7280;
                                                margin: 0 0 6px;
                                                font-weight: 500;
                                                white-space: nowrap;
                                                overflow: hidden;
                                                text-overflow: ellipsis;
                                            "
                                        >
                                            {{ entry.game }}
                                        </p>
                                        <div
                                            style="
                                                background: #eff6ff;
                                                border: 1px solid #bfdbfe;
                                                border-radius: 6px;
                                                padding: 4px 8px;
                                                text-align: center;
                                            "
                                        >
                                            <span
                                                style="
                                                    font-size: 18px;
                                                    font-weight: 800;
                                                    color: #1d4ed8;
                                                "
                                            >
                                                {{
                                                    entry.fps?.[
                                                        activeResolution
                                                    ] != null
                                                        ? entry.fps[
                                                              activeResolution
                                                          ]
                                                        : '—'
                                                }}
                                            </span>
                                            <span
                                                style="
                                                    font-size: 10px;
                                                    color: #6b7280;
                                                    margin-left: 3px;
                                                "
                                                >FPS</span
                                            >
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Office cards -->
                            <div
                                v-if="activePerformanceTab === 'office'"
                                style="
                                    display: grid;
                                    grid-template-columns: repeat(
                                        auto-fill,
                                        minmax(150px, 1fr)
                                    );
                                    gap: 12px;
                                "
                            >
                                <div
                                    v-for="entry in product.performanceData
                                        .office"
                                    :key="entry.app"
                                    style="
                                        background: #fff;
                                        border: 1.5px solid #e5e7eb;
                                        border-radius: 12px;
                                        overflow: hidden;
                                        transition:
                                            border-color 0.2s,
                                            box-shadow 0.2s;
                                    "
                                    onmouseover="
                                        this.style.borderColor = '#2563eb';
                                        this.style.boxShadow =
                                            '0 2px 12px rgba(37,99,235,.1)';
                                    "
                                    onmouseout="
                                        this.style.borderColor = '#e5e7eb';
                                        this.style.boxShadow = 'none';
                                    "
                                >
                                    <div
                                        style="
                                            width: 100%;
                                            aspect-ratio: 1/1;
                                            overflow: hidden;
                                            background: #f3f4f6;
                                        "
                                    >
                                        <img
                                            v-if="entry.image"
                                            :src="entry.image"
                                            :alt="entry.app"
                                            style="
                                                width: 100%;
                                                height: 100%;
                                                object-fit: cover;
                                            "
                                            loading="lazy"
                                        />
                                        <div
                                            v-else
                                            style="
                                                width: 100%;
                                                height: 100%;
                                                display: flex;
                                                align-items: center;
                                                justify-content: center;
                                                font-size: 2rem;
                                            "
                                        >
                                            💼
                                        </div>
                                    </div>
                                    <div style="padding: 10px 10px 12px">
                                        <p
                                            style="
                                                font-size: 11px;
                                                color: #6b7280;
                                                margin: 0 0 6px;
                                                font-weight: 500;
                                                white-space: nowrap;
                                                overflow: hidden;
                                                text-overflow: ellipsis;
                                            "
                                        >
                                            {{ entry.app }}
                                        </p>
                                        <span
                                            :style="levelColor(entry.level)"
                                            style="
                                                display: inline-block;
                                                font-size: 11px;
                                                font-weight: 700;
                                                padding: 3px 10px;
                                                border-radius: 20px;
                                            "
                                            >{{ entry.level }}</span
                                        >
                                    </div>
                                </div>
                            </div>

                            <!-- Editing cards -->
                            <div
                                v-if="activePerformanceTab === 'editing'"
                                style="
                                    display: grid;
                                    grid-template-columns: repeat(
                                        auto-fill,
                                        minmax(150px, 1fr)
                                    );
                                    gap: 12px;
                                "
                            >
                                <div
                                    v-for="entry in product.performanceData
                                        .editing"
                                    :key="entry.app"
                                    style="
                                        background: #fff;
                                        border: 1.5px solid #e5e7eb;
                                        border-radius: 12px;
                                        overflow: hidden;
                                        transition:
                                            border-color 0.2s,
                                            box-shadow 0.2s;
                                    "
                                    onmouseover="
                                        this.style.borderColor = '#2563eb';
                                        this.style.boxShadow =
                                            '0 2px 12px rgba(37,99,235,.1)';
                                    "
                                    onmouseout="
                                        this.style.borderColor = '#e5e7eb';
                                        this.style.boxShadow = 'none';
                                    "
                                >
                                    <div
                                        style="
                                            width: 100%;
                                            aspect-ratio: 1/1;
                                            overflow: hidden;
                                            background: #f3f4f6;
                                        "
                                    >
                                        <img
                                            v-if="entry.image"
                                            :src="entry.image"
                                            :alt="entry.app"
                                            style="
                                                width: 100%;
                                                height: 100%;
                                                object-fit: cover;
                                            "
                                            loading="lazy"
                                        />
                                        <div
                                            v-else
                                            style="
                                                width: 100%;
                                                height: 100%;
                                                display: flex;
                                                align-items: center;
                                                justify-content: center;
                                                font-size: 2rem;
                                            "
                                        >
                                            🎬
                                        </div>
                                    </div>
                                    <div style="padding: 10px 10px 12px">
                                        <p
                                            style="
                                                font-size: 11px;
                                                color: #6b7280;
                                                margin: 0 0 6px;
                                                font-weight: 500;
                                                white-space: nowrap;
                                                overflow: hidden;
                                                text-overflow: ellipsis;
                                            "
                                        >
                                            {{ entry.app }}
                                        </p>
                                        <span
                                            :style="levelColor(entry.level)"
                                            style="
                                                display: inline-block;
                                                font-size: 11px;
                                                font-weight: 700;
                                                padding: 3px 10px;
                                                border-radius: 20px;
                                            "
                                            >{{ entry.level }}</span
                                        >
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Detail Tabs -->
            <section
                class="jp-section jp-section-sm"
                aria-label="Informasi produk detail"
            >
                <div class="jp-container">
                    <div class="jp-detail-tabs">
                        <div
                            class="jp-detail-tab-nav"
                            role="tablist"
                            aria-label="Tab informasi produk"
                        >
                            <button
                                :class="[
                                    'jp-detail-tab-btn',
                                    { active: activeTab === 'deskripsi' },
                                ]"
                                role="tab"
                                :aria-selected="activeTab === 'deskripsi'"
                                type="button"
                                @click="activeTab = 'deskripsi'"
                            >
                                <i
                                    class="fa-solid fa-file-lines"
                                    aria-hidden="true"
                                ></i>
                                Deskripsi
                            </button>
                            <button
                                :class="[
                                    'jp-detail-tab-btn',
                                    { active: activeTab === 'spesifikasi' },
                                ]"
                                role="tab"
                                :aria-selected="activeTab === 'spesifikasi'"
                                type="button"
                                @click="activeTab = 'spesifikasi'"
                            >
                                <i
                                    class="fa-solid fa-list-check"
                                    aria-hidden="true"
                                ></i>
                                Spesifikasi
                            </button>
                            <button
                                :class="[
                                    'jp-detail-tab-btn',
                                    { active: activeTab === 'reviews' },
                                ]"
                                role="tab"
                                :aria-selected="activeTab === 'reviews'"
                                type="button"
                                @click="activeTab = 'reviews'"
                            >
                                <i
                                    class="fa-solid fa-star"
                                    aria-hidden="true"
                                ></i>
                                Ulasan
                                <span
                                    class="jp-badge jp-badge-new"
                                    style="font-size: 9px; padding: 2px 6px"
                                    >{{ product.reviews }}</span
                                >
                            </button>
                        </div>

                        <!-- ── Tab: Deskripsi ── -->
                        <div
                            :class="[
                                'jp-detail-tab-content',
                                { active: activeTab === 'deskripsi' },
                            ]"
                            role="tabpanel"
                            aria-label="Deskripsi produk"
                        >
                            <!-- HAS DATA -->
                            <div
                                v-if="product.description"
                                class="jp-article-body"
                                v-html="articleHtml(product.description)"
                            ></div>

                            <!-- EMPTY STATE -->
                            <div
                                v-else
                                style="
                                    display: flex;
                                    flex-direction: column;
                                    align-items: center;
                                    justify-content: center;
                                    padding: 3.5rem 1.5rem;
                                    text-align: center;
                                "
                            >
                                <div
                                    style="
                                        width: 64px;
                                        height: 64px;
                                        border-radius: 50%;
                                        background: rgba(37, 99, 235, 0.08);
                                        display: flex;
                                        align-items: center;
                                        justify-content: center;
                                        font-size: 1.75rem;
                                        color: #1d4ed8;
                                        margin-bottom: 1.25rem;
                                    "
                                >
                                    <i class="fa-regular fa-file-lines"></i>
                                </div>
                                <p
                                    style="
                                        font-size: 1.05rem;
                                        font-weight: 700;
                                        color: #374151;
                                        margin: 0 0 0.5rem;
                                    "
                                >
                                    Deskripsi belum tersedia
                                </p>
                                <p
                                    style="
                                        font-size: 0.875rem;
                                        color: #9ca3af;
                                        max-width: 400px;
                                        line-height: 1.6;
                                        margin: 0 0 1.25rem;
                                    "
                                >
                                    Informasi lengkap produk ini sedang kami
                                    siapkan. Hubungi kami untuk detail lebih
                                    lanjut.
                                </p>
                                <a
                                    href="#jp-help-trigger"
                                    class="jp-btn jp-btn-outline-primary jp-btn-sm"
                                >
                                    <i class="fa-brands fa-whatsapp"></i> Tanya
                                    via WhatsApp
                                </a>
                            </div>
                        </div>

                        <!-- ── Tab: Spesifikasi ── -->
                        <div
                            :class="[
                                'jp-detail-tab-content',
                                { active: activeTab === 'spesifikasi' },
                            ]"
                            role="tabpanel"
                            aria-label="Spesifikasi teknis produk"
                        >
                            <!-- HAS DATA -->
                            <div
                                v-if="product.specs && product.specs.length > 0"
                            >
                                <table
                                    class="jp-spec-table"
                                    :aria-label="`Tabel spesifikasi ${product.name}`"
                                >
                                    <thead>
                                        <tr>
                                            <th colspan="2">
                                                Spesifikasi Teknis —
                                                {{ product.name }}
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <template
                                            v-for="group in product.specs"
                                            :key="group.section"
                                        >
                                            <tr>
                                                <td
                                                    colspan="2"
                                                    class="jp-spec-section-header"
                                                >
                                                    {{ group.section }}
                                                </td>
                                            </tr>
                                            <tr
                                                v-for="row in group.rows"
                                                :key="row.label"
                                            >
                                                <td>{{ row.label }}</td>
                                                <td>{{ row.value }}</td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>

                            <!-- EMPTY STATE -->
                            <div
                                v-else
                                style="
                                    display: flex;
                                    flex-direction: column;
                                    align-items: center;
                                    justify-content: center;
                                    padding: 3.5rem 1.5rem;
                                    text-align: center;
                                "
                            >
                                <div
                                    style="
                                        width: 64px;
                                        height: 64px;
                                        border-radius: 50%;
                                        background: rgba(37, 99, 235, 0.08);
                                        display: flex;
                                        align-items: center;
                                        justify-content: center;
                                        font-size: 1.75rem;
                                        color: #1d4ed8;
                                        margin-bottom: 1.25rem;
                                    "
                                >
                                    <i class="fa-solid fa-list-check"></i>
                                </div>
                                <p
                                    style="
                                        font-size: 1.05rem;
                                        font-weight: 700;
                                        color: #374151;
                                        margin: 0 0 0.5rem;
                                    "
                                >
                                    Spesifikasi belum tersedia
                                </p>
                                <p
                                    style="
                                        font-size: 0.875rem;
                                        color: #9ca3af;
                                        max-width: 400px;
                                        line-height: 1.6;
                                        margin: 0 0 1.25rem;
                                    "
                                >
                                    Tabel spesifikasi teknis produk ini sedang
                                    kami lengkapi. Silakan tanya langsung ke tim
                                    kami.
                                </p>
                                <a
                                    href="#jp-help-trigger"
                                    class="jp-btn jp-btn-outline-primary jp-btn-sm"
                                >
                                    <i class="fa-brands fa-whatsapp"></i> Tanya
                                    via WhatsApp
                                </a>
                            </div>
                        </div>

                        <!-- ── Tab: Ulasan ── -->
                        <div
                            :class="[
                                'jp-detail-tab-content',
                                { active: activeTab === 'reviews' },
                            ]"
                            role="tabpanel"
                            aria-label="Ulasan pelanggan"
                        >
                            <!-- HAS DATA: rating summary + review list -->
                            <template v-if="product.reviewList.length > 0">
                                <div class="jp-review-summary">
                                    <div class="jp-review-score-big">
                                        <div class="jp-review-score-num">
                                            {{ product.rating }}
                                        </div>
                                        <div
                                            class="jp-rating-stars"
                                            :aria-label="`Rating ${product.rating} bintang`"
                                            style="
                                                justify-content: center;
                                                margin: 8px 0;
                                            "
                                        >
                                            <template v-for="n in 5" :key="n">
                                                <i
                                                    :class="
                                                        n <=
                                                        Math.round(
                                                            product.rating,
                                                        )
                                                            ? 'fa-solid fa-star'
                                                            : 'fa-regular fa-star'
                                                    "
                                                    aria-hidden="true"
                                                ></i>
                                            </template>
                                        </div>
                                        <div class="jp-review-score-label">
                                            dari {{ product.reviews }} ulasan
                                        </div>
                                    </div>
                                    <div
                                        class="jp-review-bars"
                                        aria-label="Distribusi rating"
                                    >
                                        <div
                                            v-for="bar in product.ratingBars"
                                            :key="bar.star"
                                            class="jp-review-bar-row"
                                        >
                                            <span class="jp-review-bar-label">{{
                                                bar.star
                                            }}</span>
                                            <div class="jp-review-bar-track">
                                                <div
                                                    class="jp-review-bar-fill"
                                                    :style="`width:${bar.width}%`"
                                                ></div>
                                            </div>
                                            <span class="jp-review-bar-count">{{
                                                bar.count
                                            }}</span>
                                        </div>
                                    </div>
                                </div>

                                <div
                                    role="list"
                                    aria-label="Daftar ulasan pelanggan"
                                >
                                    <div
                                        v-for="review in product.reviewList"
                                        :key="review.id"
                                        class="jp-review-card"
                                        role="listitem"
                                    >
                                        <div class="jp-review-card-header">
                                            <div class="jp-review-author">
                                                <div
                                                    class="jp-review-avatar"
                                                    :style="
                                                        review.is_guest
                                                            ? 'background:#e0f2fe;color:#0369a1;'
                                                            : ''
                                                    "
                                                    aria-hidden="true"
                                                >
                                                    {{ review.initials }}
                                                </div>
                                                <div>
                                                    <div
                                                        style="
                                                            display: flex;
                                                            align-items: center;
                                                            gap: 6px;
                                                            flex-wrap: wrap;
                                                        "
                                                    >
                                                        <div
                                                            class="jp-review-name"
                                                        >
                                                            {{ review.name }}
                                                        </div>
                                                        <span
                                                            v-if="
                                                                review.is_guest
                                                            "
                                                            style="
                                                                font-size: 10px;
                                                                padding: 1px 7px;
                                                                border-radius: 999px;
                                                                background: #e0f2fe;
                                                                color: #0369a1;
                                                                font-weight: 600;
                                                                letter-spacing: 0.02em;
                                                            "
                                                            >Tamu</span
                                                        >
                                                    </div>
                                                    <div class="jp-review-date">
                                                        {{ review.date }}
                                                    </div>
                                                </div>
                                            </div>
                                            <div
                                                class="jp-rating-stars"
                                                :aria-label="`Rating ${review.rating} bintang`"
                                            >
                                                <i
                                                    v-for="n in review.rating"
                                                    :key="`rs${n}`"
                                                    class="fa-solid fa-star"
                                                    aria-hidden="true"
                                                ></i>
                                                <i
                                                    v-for="n in 5 -
                                                    review.rating"
                                                    :key="`re${n}`"
                                                    class="fa-regular fa-star"
                                                    aria-hidden="true"
                                                ></i>
                                            </div>
                                        </div>
                                        <p class="jp-review-text">
                                            {{ review.text }}
                                        </p>

                                        <!-- Review media thumbnails -->
                                        <div
                                            v-if="
                                                review.media &&
                                                review.media.length
                                            "
                                            style="
                                                display: flex;
                                                flex-wrap: wrap;
                                                gap: 8px;
                                                margin-top: 10px;
                                            "
                                        >
                                            <button
                                                v-for="(m, idx) in review.media"
                                                :key="idx"
                                                type="button"
                                                @click="
                                                    openReviewLightbox(
                                                        review.media,
                                                        idx,
                                                    )
                                                "
                                                style="
                                                    position: relative;
                                                    width: 72px;
                                                    height: 72px;
                                                    border-radius: 10px;
                                                    overflow: hidden;
                                                    border: 1px solid #e2e8f0;
                                                    flex-shrink: 0;
                                                    padding: 0;
                                                    background: none;
                                                    cursor: pointer;
                                                    transition:
                                                        transform 0.15s,
                                                        box-shadow 0.15s;
                                                "
                                                class="hover:scale-105 hover:shadow-md"
                                            >
                                                <img
                                                    v-if="m.type === 'image'"
                                                    :src="`/storage/${m.path}`"
                                                    :alt="m.name"
                                                    style="
                                                        width: 100%;
                                                        height: 100%;
                                                        object-fit: cover;
                                                    "
                                                />
                                                <div
                                                    v-else
                                                    style="
                                                        width: 100%;
                                                        height: 100%;
                                                        background: #0f172a;
                                                        display: flex;
                                                        align-items: center;
                                                        justify-content: center;
                                                    "
                                                >
                                                    <video
                                                        :src="`/storage/${m.path}`"
                                                        style="
                                                            width: 100%;
                                                            height: 100%;
                                                            object-fit: cover;
                                                        "
                                                        muted
                                                    />
                                                    <div
                                                        style="
                                                            position: absolute;
                                                            inset: 0;
                                                            display: flex;
                                                            align-items: center;
                                                            justify-content: center;
                                                        "
                                                    >
                                                        <span
                                                            style="
                                                                background: rgba(
                                                                    255,
                                                                    255,
                                                                    255,
                                                                    0.85
                                                                );
                                                                border-radius: 50%;
                                                                width: 26px;
                                                                height: 26px;
                                                                display: flex;
                                                                align-items: center;
                                                                justify-content: center;
                                                                font-size: 11px;
                                                                color: #1e293b;
                                                            "
                                                            >▶</span
                                                        >
                                                    </div>
                                                </div>
                                            </button>
                                        </div>

                                        <div
                                            v-if="review.sku_label"
                                            style="
                                                margin-top: 6px;
                                                display: inline-flex;
                                                align-items: center;
                                                gap: 5px;
                                                padding: 3px 10px;
                                                background: #f8fafc;
                                                border: 1px solid #e2e8f0;
                                                border-radius: 6px;
                                                font-size: 11px;
                                                color: #64748b;
                                            "
                                        >
                                            <i
                                                class="fa-solid fa-tag"
                                                style="font-size: 9px"
                                            ></i>
                                            {{ review.sku_label }}
                                        </div>
                                    </div>
                                </div>
                            </template>

                            <!-- EMPTY STATE: no reviews yet -->
                            <div
                                v-else
                                style="
                                    display: flex;
                                    flex-direction: column;
                                    align-items: center;
                                    justify-content: center;
                                    padding: 3rem 1.5rem;
                                    text-align: center;
                                    border-bottom: 1px solid #f3f4f6;
                                "
                            >
                                <div
                                    style="
                                        width: 64px;
                                        height: 64px;
                                        border-radius: 50%;
                                        background: rgba(245, 158, 11, 0.1);
                                        display: flex;
                                        align-items: center;
                                        justify-content: center;
                                        font-size: 1.75rem;
                                        color: #d97706;
                                        margin-bottom: 1.25rem;
                                    "
                                >
                                    <i class="fa-regular fa-star"></i>
                                </div>
                                <p
                                    style="
                                        font-size: 1.05rem;
                                        font-weight: 700;
                                        color: #374151;
                                        margin: 0 0 0.5rem;
                                    "
                                >
                                    Belum ada ulasan
                                </p>
                                <p
                                    style="
                                        font-size: 0.875rem;
                                        color: #9ca3af;
                                        max-width: 380px;
                                        line-height: 1.6;
                                        margin: 0;
                                    "
                                >
                                    Jadilah yang pertama memberikan ulasan untuk
                                    produk ini dan bantu pembeli lain membuat
                                    keputusan terbaik.
                                </p>
                            </div>

                            <!-- Form Tulis Ulasan (hidden until order system is ready) -->
                            <div
                                v-if="false"
                                style="
                                    margin-top: 2rem;
                                    padding-top: 2rem;
                                    border-top: 1px solid #e5e7eb;
                                "
                            >
                                <h3
                                    style="
                                        font-size: 1.05rem;
                                        font-weight: 700;
                                        text-transform: uppercase;
                                        letter-spacing: 0.04em;
                                        margin-bottom: 1.25rem;
                                        display: flex;
                                        align-items: center;
                                        gap: 0.5rem;
                                        color: #1f2937;
                                    "
                                >
                                    <i class="fa-solid fa-pen-to-square"></i>
                                    Tulis Ulasan
                                </h3>

                                <!-- Success -->
                                <div
                                    v-if="reviewMsg === 'success'"
                                    class="jp-alert jp-alert-success"
                                    style="margin-bottom: var(--jp-space-4)"
                                >
                                    <i class="fa-solid fa-circle-check"></i>
                                    Ulasan berhasil dikirim. Terima kasih!
                                </div>

                                <!-- Error -->
                                <div
                                    v-if="
                                        reviewForm.errors.body ||
                                        reviewForm.errors.name ||
                                        reviewForm.errors.rating
                                    "
                                    class="jp-alert jp-alert-error"
                                    style="margin-bottom: var(--jp-space-4)"
                                >
                                    <i
                                        class="fa-solid fa-triangle-exclamation"
                                    ></i>
                                    {{
                                        reviewForm.errors.body ||
                                        reviewForm.errors.name ||
                                        reviewForm.errors.rating
                                    }}
                                </div>

                                <form novalidate @submit.prevent="submitReview">
                                    <input
                                        v-model="reviewForm._hp"
                                        name="_hp"
                                        type="text"
                                        tabindex="-1"
                                        autocomplete="off"
                                        aria-hidden="true"
                                        style="
                                            position: absolute;
                                            left: -9999px;
                                            width: 0;
                                            height: 0;
                                            opacity: 0;
                                        "
                                    />
                                    <!-- Star rating picker -->
                                    <div
                                        style="
                                            display: flex;
                                            align-items: center;
                                            gap: 0.75rem;
                                            margin-bottom: 1.25rem;
                                            flex-wrap: wrap;
                                        "
                                    >
                                        <span
                                            style="
                                                font-size: 0.875rem;
                                                color: #374151;
                                                font-weight: 500;
                                                white-space: nowrap;
                                            "
                                            >Rating kamu:</span
                                        >
                                        <div
                                            role="radiogroup"
                                            aria-label="Pilih rating"
                                            style="display: flex; gap: 4px"
                                        >
                                            <button
                                                v-for="n in 5"
                                                :key="n"
                                                type="button"
                                                class="jp-review-star-input"
                                                :aria-label="`${n} bintang`"
                                                @click="reviewForm.rating = n"
                                                @mouseenter="reviewHover = n"
                                                @mouseleave="reviewHover = 0"
                                            >
                                                <i
                                                    :class="
                                                        n <=
                                                        (reviewHover ||
                                                            reviewForm.rating)
                                                            ? 'fa-solid fa-star'
                                                            : 'fa-regular fa-star'
                                                    "
                                                    style="
                                                        font-size: 1.5rem;
                                                        color: var(
                                                            --jp-star-filled
                                                        );
                                                        cursor: pointer;
                                                    "
                                                    aria-hidden="true"
                                                ></i>
                                            </button>
                                        </div>
                                        <span
                                            v-if="reviewForm.rating"
                                            style="
                                                font-size: 0.875rem;
                                                font-weight: 700;
                                                color: #d97706;
                                            "
                                        >
                                            {{
                                                [
                                                    '',
                                                    'Sangat Buruk',
                                                    'Kurang Baik',
                                                    'Cukup',
                                                    'Bagus',
                                                    'Sangat Bagus',
                                                ][reviewForm.rating]
                                            }}
                                        </span>
                                    </div>

                                    <!-- Name + Email -->
                                    <div
                                        class="jp-review-fields-grid"
                                        style="gap: 1rem; margin-bottom: 1rem"
                                    >
                                        <div class="jp-form-group">
                                            <label
                                                class="jp-form-label"
                                                for="jpReviewName"
                                                >Nama
                                                <span class="required"
                                                    >*</span
                                                ></label
                                            >
                                            <input
                                                type="text"
                                                id="jpReviewName"
                                                class="jp-form-control"
                                                placeholder="Nama kamu"
                                                v-model="reviewForm.name"
                                                required
                                            />
                                        </div>
                                        <div class="jp-form-group">
                                            <label
                                                class="jp-form-label"
                                                for="jpReviewEmail"
                                                >Email
                                                <span
                                                    style="
                                                        color: var(
                                                            --jp-gray-400
                                                        );
                                                        font-weight: 400;
                                                    "
                                                    >(opsional)</span
                                                ></label
                                            >
                                            <input
                                                type="email"
                                                id="jpReviewEmail"
                                                class="jp-form-control"
                                                placeholder="email@contoh.com"
                                                v-model="reviewForm.email"
                                            />
                                        </div>
                                    </div>

                                    <!-- Body -->
                                    <div class="jp-form-group">
                                        <label
                                            class="jp-form-label"
                                            for="jpReviewComment"
                                            >Ulasan
                                            <span class="required"
                                                >*</span
                                            ></label
                                        >
                                        <textarea
                                            id="jpReviewComment"
                                            class="jp-form-control"
                                            rows="4"
                                            placeholder="Ceritakan pengalamanmu — kualitas produk, kecepatan pengiriman, kemasan, dll..."
                                            v-model="reviewForm.body"
                                            required
                                        ></textarea>
                                        <p
                                            style="
                                                font-size: var(--jp-text-xs);
                                                color: var(--jp-gray-400);
                                                margin-top: 4px;
                                            "
                                        >
                                            Minimal 10 karakter
                                        </p>
                                    </div>

                                    <button
                                        type="submit"
                                        class="jp-btn jp-btn-primary"
                                        :disabled="reviewForm.processing"
                                    >
                                        <i
                                            class="fa-solid fa-paper-plane"
                                            aria-hidden="true"
                                        ></i>
                                        {{
                                            reviewForm.processing
                                                ? 'Mengirim...'
                                                : 'Kirim Ulasan'
                                        }}
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Related Products -->
            <section
                class="jp-section-surface jp-section-sm"
                aria-labelledby="jpRelatedTitle"
            >
                <div class="jp-container">
                    <div class="jp-related-products">
                        <div class="jp-section-header">
                            <div class="jp-section-header-left">
                                <div class="jp-section-label">
                                    {{ product.brand }}
                                </div>
                                <h2
                                    class="jp-section-title"
                                    id="jpRelatedTitle"
                                >
                                    Produk <span class="accent">Terkait</span>
                                </h2>
                            </div>
                            <div class="jp-section-header-right">
                                <Link
                                    :href="`/shop?cat=${product.categorySlug}`"
                                    class="jp-see-all"
                                    >Lihat Semua {{ product.category }}
                                    <i class="fa-solid fa-arrow-right"></i
                                ></Link>
                            </div>
                        </div>
                        <div
                            class="jp-product-grid"
                            role="list"
                            aria-label="Produk terkait"
                        >
                            <div
                                v-for="p in relatedProducts"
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
                                            @click="
                                                toggleWishlist({
                                                    id: p.id,
                                                    name: p.name,
                                                    price: p.price,
                                                    image: p.image,
                                                    brand: p.brand,
                                                })
                                            "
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
                                        <span class="jp-product-card-brand">{{
                                            p.brand
                                        }}</span>
                                        <h3 class="jp-product-card-name">
                                            <Link :href="`/product/${p.id}`">{{
                                                p.name
                                            }}</Link>
                                        </h3>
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
                                                            p.originalPrice,
                                                    },
                                                ]"
                                            >
                                                {{ fmt(p.price) }}
                                            </div>
                                            <div
                                                v-if="p.originalPrice"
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
                                                        v-for="n in Math.floor(
                                                            p.rating,
                                                        )"
                                                        :key="`f${n}`"
                                                        class="fa-solid fa-star"
                                                    ></i>
                                                    <i
                                                        v-if="
                                                            p.rating % 1 >= 0.5
                                                        "
                                                        class="fa-solid fa-star-half-stroke"
                                                    ></i>
                                                </div>
                                                <span class="jp-rating-count"
                                                    >({{ p.reviews }})</span
                                                >
                                            </div>
                                        </div>
                                    </div>
                                    <div class="jp-product-card-footer">
                                        <button
                                            class="jp-btn-cart"
                                            :disabled="!p.inStock"
                                            :title="
                                                !p.inStock ? 'Stok habis' : ''
                                            "
                                            @click="
                                                addToCart({
                                                    id: p.id,
                                                    name: p.name,
                                                    price: p.price,
                                                    image: p.image,
                                                    brand: p.brand,
                                                })
                                            "
                                        >
                                            <i
                                                class="fa-solid fa-bag-shopping"
                                            ></i>
                                            {{
                                                p.inStock
                                                    ? 'Beli'
                                                    : 'Stok Habis'
                                            }}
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
                            <img
                                :src="firstImageSrc"
                                :alt="product.name"
                                loading="lazy"
                                @error="
                                    ($event.target as HTMLImageElement).src =
                                        '/images/default.jpg'
                                "
                            />
                        </div>
                        <div>
                            <div class="jp-sticky-cart-name">
                                {{ product.name }}
                            </div>
                            <div
                                class="jp-rating-stars"
                                aria-hidden="true"
                                style="margin-top: 2px"
                            >
                                <i
                                    v-for="n in 5"
                                    :key="n"
                                    class="fa-solid fa-star"
                                    style="
                                        font-size: 10px;
                                        color: var(--jp-star-filled);
                                    "
                                ></i>
                            </div>
                        </div>
                    </div>
                    <div class="jp-sticky-cart-price">
                        {{ fmt(displayPrice) }}
                    </div>
                    <div class="jp-sticky-cart-actions">
                        <button
                            class="jp-btn jp-btn-primary"
                            type="button"
                            :disabled="!displaySkuId || isOutOfStock"
                            aria-label="Tambah ke keranjang"
                            @click="handleAddToCart"
                        >
                            <i
                                class="fa-solid fa-bag-shopping"
                                aria-hidden="true"
                            ></i>
                            Tambah ke Keranjang
                        </button>
                        <button
                            class="jp-btn jp-btn-accent"
                            type="button"
                            :disabled="!displaySkuId || isOutOfStock"
                            aria-label="Beli sekarang"
                            @click="handleBuyNow"
                        >
                            <i class="fa-solid fa-bolt" aria-hidden="true"></i>
                            Beli Sekarang
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Lightbox -->
        <Teleport to="body">
            <Transition name="jp-lb">
                <div
                    v-if="lightboxOpen"
                    class="jp-lightbox-overlay"
                    role="dialog"
                    aria-modal="true"
                    :aria-label="`Galeri ${product.name}`"
                    @click.self="closeLightbox"
                >
                    <!-- Close -->
                    <button
                        class="jp-lb-close"
                        aria-label="Tutup galeri"
                        @click="closeLightbox"
                    >
                        <i class="fa-solid fa-xmark"></i>
                    </button>

                    <!-- Counter -->
                    <div class="jp-lb-counter" aria-live="polite">
                        {{ lightboxIdx + 1 }} / {{ lightboxImages.length }}
                    </div>

                    <!-- Prev -->
                    <button
                        v-if="lightboxImages.length > 1"
                        class="jp-lb-nav jp-lb-prev"
                        aria-label="Gambar sebelumnya"
                        @click="lightboxPrev"
                    >
                        <i class="fa-solid fa-chevron-left"></i>
                    </button>

                    <!-- Media -->
                    <div
                        class="jp-lb-img-wrap"
                        @wheel.prevent="
                            lightboxImages[lightboxIdx]?.isVideo
                                ? null
                                : lightboxWheel($event)
                        "
                    >
                        <video
                            v-if="lightboxImages[lightboxIdx]?.isVideo"
                            :key="`v-${lightboxIdx}`"
                            :src="lightboxImages[lightboxIdx]?.src"
                            controls
                            autoplay
                            playsinline
                            class="jp-lb-video"
                        ></video>
                        <img
                            v-else
                            :key="`i-${lightboxIdx}`"
                            :src="lightboxImages[lightboxIdx]?.src"
                            :alt="lightboxImages[lightboxIdx]?.alt"
                            class="jp-lb-img"
                            :style="{ transform: `scale(${lightboxZoom})` }"
                            draggable="false"
                            @error="
                                ($event.target as HTMLImageElement).src =
                                    '/images/default.jpg'
                            "
                        />
                    </div>

                    <!-- Next -->
                    <button
                        v-if="lightboxImages.length > 1"
                        class="jp-lb-nav jp-lb-next"
                        aria-label="Gambar berikutnya"
                        @click="lightboxNext"
                    >
                        <i class="fa-solid fa-chevron-right"></i>
                    </button>

                    <!-- Zoom controls (gambar saja) -->
                    <div
                        v-if="!lightboxImages[lightboxIdx]?.isVideo"
                        class="jp-lb-zoom-controls"
                    >
                        <button
                            aria-label="Zoom out"
                            :disabled="lightboxZoom <= 1"
                            @click="
                                lightboxZoom = Math.max(1, lightboxZoom - 0.25)
                            "
                        >
                            <i class="fa-solid fa-magnifying-glass-minus"></i>
                        </button>
                        <span>{{ Math.round(lightboxZoom * 100) }}%</span>
                        <button
                            aria-label="Zoom in"
                            :disabled="lightboxZoom >= 4"
                            @click="
                                lightboxZoom = Math.min(4, lightboxZoom + 0.25)
                            "
                        >
                            <i class="fa-solid fa-magnifying-glass-plus"></i>
                        </button>
                        <button
                            aria-label="Reset zoom"
                            @click="lightboxZoom = 1"
                        >
                            <i class="fa-solid fa-arrows-to-circle"></i>
                        </button>
                    </div>

                    <!-- Thumbnails strip -->
                    <div v-if="lightboxImages.length > 1" class="jp-lb-thumbs">
                        <button
                            v-for="(media, i) in lightboxImages"
                            :key="i"
                            :class="[
                                'jp-lb-thumb',
                                { active: i === lightboxIdx },
                            ]"
                            :aria-label="`Media ${i + 1}`"
                            :aria-current="i === lightboxIdx"
                            @click="
                                lightboxIdx = i;
                                lightboxZoom = 1;
                            "
                        >
                            <template v-if="media.isVideo">
                                <video
                                    :src="media.src"
                                    muted
                                    preload="metadata"
                                    style="
                                        width: 100%;
                                        height: 100%;
                                        object-fit: cover;
                                        pointer-events: none;
                                        display: block;
                                    "
                                ></video>
                                <div class="jp-lb-thumb-play">
                                    <div class="jp-lb-thumb-play-btn">
                                        <i class="fa-solid fa-play"></i>
                                    </div>
                                </div>
                            </template>
                            <img
                                v-else
                                :src="media.src"
                                :alt="media.alt"
                                draggable="false"
                                @error="
                                    ($event.target as HTMLImageElement).src =
                                        '/images/default.jpg'
                                "
                            />
                        </button>
                    </div>
                </div>
            </Transition>
        </Teleport>
    </LandingLayout>

    <!-- Review Media Lightbox -->
    <Teleport to="body">
        <Transition name="jp-lightbox">
            <div
                v-if="reviewLightbox"
                style="
                    position: fixed;
                    inset: 0;
                    z-index: 9999;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                "
                @click.self="closeReviewLightbox"
            >
                <!-- Backdrop -->
                <div
                    style="
                        position: absolute;
                        inset: 0;
                        background: rgba(0, 0, 0, 0.85);
                        backdrop-filter: blur(4px);
                    "
                    @click="closeReviewLightbox"
                />

                <!-- Media -->
                <div
                    style="
                        position: relative;
                        z-index: 1;
                        display: flex;
                        flex-direction: column;
                        align-items: center;
                        gap: 12px;
                        max-width: 90vw;
                        max-height: 90vh;
                        padding: 0 56px;
                    "
                >
                    <img
                        v-if="currentReviewMedia?.type === 'image'"
                        :src="`/storage/${currentReviewMedia.path}`"
                        :alt="currentReviewMedia.name"
                        style="
                            max-width: 100%;
                            max-height: 80vh;
                            border-radius: 12px;
                            object-fit: contain;
                            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.5);
                        "
                    />
                    <video
                        v-else-if="currentReviewMedia?.type === 'video'"
                        :src="`/storage/${currentReviewMedia.path}`"
                        controls
                        style="
                            max-width: 100%;
                            max-height: 80vh;
                            border-radius: 12px;
                            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.5);
                        "
                    />

                    <div style="display: flex; align-items: center; gap: 12px">
                        <p
                            style="
                                font-size: 12px;
                                color: rgba(255, 255, 255, 0.6);
                                margin: 0;
                            "
                        >
                            {{ currentReviewMedia?.name }}
                        </p>
                        <span
                            v-if="
                                reviewLightbox &&
                                reviewLightbox.items.length > 1
                            "
                            style="
                                font-size: 12px;
                                color: rgba(255, 255, 255, 0.8);
                                font-weight: 600;
                                background: rgba(255, 255, 255, 0.1);
                                padding: 2px 10px;
                                border-radius: 999px;
                            "
                        >
                            {{ reviewLightbox.index + 1 }} /
                            {{ reviewLightbox.items.length }}
                        </span>
                    </div>
                </div>

                <!-- Prev -->
                <button
                    v-if="reviewLightbox && reviewLightbox.items.length > 1"
                    type="button"
                    @click="reviewLightboxPrev"
                    style="
                        position: absolute;
                        left: 16px;
                        top: 50%;
                        transform: translateY(-50%);
                        z-index: 2;
                        width: 42px;
                        height: 42px;
                        border-radius: 50%;
                        background: rgba(255, 255, 255, 0.15);
                        border: none;
                        color: #fff;
                        cursor: pointer;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        font-size: 18px;
                        transition: background 0.15s;
                    "
                    class="hover:bg-white/25"
                >
                    ‹
                </button>

                <!-- Next -->
                <button
                    v-if="reviewLightbox && reviewLightbox.items.length > 1"
                    type="button"
                    @click="reviewLightboxNext"
                    style="
                        position: absolute;
                        right: 16px;
                        top: 50%;
                        transform: translateY(-50%);
                        z-index: 2;
                        width: 42px;
                        height: 42px;
                        border-radius: 50%;
                        background: rgba(255, 255, 255, 0.15);
                        border: none;
                        color: #fff;
                        cursor: pointer;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        font-size: 18px;
                        transition: background 0.15s;
                    "
                    class="hover:bg-white/25"
                >
                    ›
                </button>

                <!-- Close -->
                <button
                    type="button"
                    @click="closeReviewLightbox"
                    style="
                        position: absolute;
                        top: 16px;
                        right: 16px;
                        z-index: 2;
                        width: 36px;
                        height: 36px;
                        border-radius: 50%;
                        background: rgba(255, 255, 255, 0.15);
                        border: none;
                        color: #fff;
                        cursor: pointer;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        font-size: 18px;
                        transition: background 0.15s;
                    "
                    class="hover:bg-white/25"
                >
                    ×
                </button>
            </div>
        </Transition>
    </Teleport>
</template>

<style scoped>
.jp-product-also-in {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--jp-space-2);
    margin: var(--jp-space-2) 0 0;
    font-size: var(--jp-text-xs);
    color: var(--jp-gray-500);
}
.jp-product-also-in-chip {
    display: inline-flex;
    align-items: center;
    min-height: 32px;
    padding: 0 12px;
    border-radius: var(--jp-radius-full);
    background: var(--jp-primary-subtle);
    color: var(--jp-primary);
    font-weight: 600;
    text-decoration: none;
}
.jp-product-also-in-chip:hover {
    background: var(--jp-primary);
    color: #fff;
}
.jp-product-also-in-chip:focus-visible {
    outline: 2px solid var(--jp-primary);
    outline-offset: 2px;
}

/* ── Variant selector ────────────────────────────────── */
.jp-variant-selector {
    display: flex;
    flex-direction: column;
    gap: var(--jp-space-4);
    padding: var(--jp-space-4);
    background: var(--jp-gray-50, #f9fafb);
    border: 1px solid var(--jp-border-color, #e5e7eb);
    border-radius: var(--jp-radius-lg, 10px);
    margin-bottom: var(--jp-space-2);
}

.jp-variant-group {
    display: flex;
    flex-direction: column;
    gap: var(--jp-space-2);
}

.jp-variant-label {
    font-size: var(--jp-text-sm);
    color: var(--jp-gray-600, #6b7280);
}

.jp-variant-label strong {
    color: var(--jp-gray-800, #1f2937);
}

.jp-variant-options {
    display: flex;
    flex-wrap: wrap;
    gap: var(--jp-space-2);
}

.jp-variant-btn {
    padding: 6px 14px;
    border: 1.5px solid var(--jp-border-color, #e5e7eb);
    border-radius: 6px;
    background: #fff;
    font-size: var(--jp-text-sm);
    font-weight: var(--jp-fw-medium, 500);
    color: var(--jp-gray-700, #374151);
    cursor: pointer;
    transition:
        border-color 0.15s,
        background 0.15s,
        color 0.15s;
    line-height: 1.4;
}

.jp-variant-btn:hover {
    border-color: var(--jp-primary, #2563eb);
    color: var(--jp-primary, #2563eb);
}

.jp-variant-btn--active {
    border-color: var(--jp-primary, #2563eb);
    background: var(--jp-primary-subtle, rgba(37, 99, 235, 0.08));
    color: var(--jp-primary, #2563eb);
    font-weight: var(--jp-fw-bold, 700);
}

.jp-variant-btn--disabled {
    cursor: not-allowed;
    opacity: 0.5;
    text-decoration: line-through;
}

.jp-variant-btn--disabled:hover {
    border-color: var(--jp-border-color, #e5e7eb);
    color: var(--jp-gray-700, #374151);
}

.jp-variant-btn-sold {
    display: block;
    font-size: 10px;
    font-weight: var(--jp-fw-bold, 700);
    text-decoration: none;
    color: var(--jp-danger, #dc2626);
}

.jp-variant-stock-warn {
    font-size: var(--jp-text-xs);
    color: #dc2626;
    display: flex;
    align-items: center;
    gap: 6px;
}

.jp-variant-stock-ok {
    font-size: var(--jp-text-xs);
    color: #16a34a;
    display: flex;
    align-items: center;
    gap: 6px;
}

/* ── Empty state ─────────────────────────────────────── */
.jp-tab-empty {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 3.5rem 1.5rem;
    text-align: center;
}

.jp-tab-empty-icon {
    width: 64px;
    height: 64px;
    border-radius: 50%;
    background: var(--jp-primary-subtle, rgba(37, 99, 235, 0.08));
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.75rem;
    color: var(--jp-primary, #1d4ed8);
    margin-bottom: 1.25rem;
}

.jp-tab-empty-icon--star {
    background: rgba(245, 158, 11, 0.1);
    color: #d97706;
}

/* ── Video thumbnail (main gallery thumbs) ───────────── */
.jp-thumb-video-wrap {
    position: relative;
    width: 100%;
    height: 100%;
}

.jp-thumb-video-preview {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: inherit;
    pointer-events: none;
    display: block;
}

.jp-thumb-video-overlay {
    position: absolute;
    inset: 0;
    background: rgba(0, 0, 0, 0.45);
    border-radius: inherit;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: background 0.15s;
}

.jp-gallery-thumb:hover .jp-thumb-video-overlay {
    background: rgba(0, 0, 0, 0.6);
}

.jp-thumb-play-btn {
    width: 28px;
    height: 28px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.95);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.7rem;
    color: #111;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.35);
    padding-left: 2px;
    transition: transform 0.15s;
}

.jp-gallery-thumb:hover .jp-thumb-play-btn {
    transform: scale(1.12);
}

.jp-thumb-video-badge {
    position: absolute;
    bottom: 4px;
    left: 4px;
    background: rgba(0, 0, 0, 0.65);
    color: #fff;
    font-size: 0.55rem;
    font-weight: 700;
    letter-spacing: 0.06em;
    padding: 1px 5px;
    border-radius: 3px;
    line-height: 1.6;
    pointer-events: none;
}

/* ── Lightbox ─────────────────────────────────────────── */
.jp-lightbox-overlay {
    position: fixed;
    inset: 0;
    z-index: 9999;
    background: rgba(0, 0, 0, 0.92);
    display: flex;
    align-items: center;
    justify-content: center;
}

.jp-lb-img-wrap {
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    padding: 60px 80px 100px;
}

.jp-lb-img {
    max-width: 100%;
    max-height: 100%;
    object-fit: contain;
    transition: transform 0.2s ease;
    transform-origin: center center;
    user-select: none;
    border-radius: 4px;
}

.jp-lb-close {
    position: absolute;
    top: 16px;
    right: 16px;
    width: 44px;
    height: 44px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.12);
    border: 1px solid rgba(255, 255, 255, 0.2);
    color: #fff;
    font-size: 1.2rem;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    z-index: 10001;
    transition: background 0.15s;
}
.jp-lb-close:hover {
    background: rgba(255, 255, 255, 0.25);
}

.jp-lb-counter {
    position: absolute;
    top: 20px;
    left: 50%;
    transform: translateX(-50%);
    color: rgba(255, 255, 255, 0.7);
    font-size: 0.85rem;
    z-index: 10001;
    pointer-events: none;
}

.jp-lb-nav {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    width: 48px;
    height: 48px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.12);
    border: 1px solid rgba(255, 255, 255, 0.2);
    color: #fff;
    font-size: 1.1rem;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    z-index: 10001;
    transition: background 0.15s;
}
.jp-lb-nav:hover {
    background: rgba(255, 255, 255, 0.25);
}
.jp-lb-prev {
    left: 16px;
}
.jp-lb-next {
    right: 16px;
}

.jp-lb-zoom-controls {
    position: absolute;
    bottom: 76px;
    left: 50%;
    transform: translateX(-50%);
    display: flex;
    align-items: center;
    gap: 6px;
    background: rgba(0, 0, 0, 0.6);
    border: 1px solid rgba(255, 255, 255, 0.15);
    border-radius: 30px;
    padding: 6px 14px;
    z-index: 10001;
}
.jp-lb-zoom-controls button {
    background: transparent;
    border: none;
    color: #fff;
    font-size: 0.95rem;
    cursor: pointer;
    padding: 4px 8px;
    border-radius: 6px;
    transition: background 0.15s;
    display: flex;
    align-items: center;
}
.jp-lb-zoom-controls button:hover:not(:disabled) {
    background: rgba(255, 255, 255, 0.15);
}
.jp-lb-zoom-controls button:disabled {
    opacity: 0.35;
    cursor: not-allowed;
}
.jp-lb-zoom-controls span {
    color: rgba(255, 255, 255, 0.75);
    font-size: 0.8rem;
    min-width: 42px;
    text-align: center;
}

.jp-lb-thumbs {
    position: absolute;
    bottom: 16px;
    left: 50%;
    transform: translateX(-50%);
    display: flex;
    gap: 8px;
    z-index: 10001;
    max-width: calc(100vw - 32px);
    overflow-x: auto;
    padding: 4px;
}
.jp-lb-thumb {
    position: relative;
    width: 52px;
    height: 52px;
    flex-shrink: 0;
    border-radius: 6px;
    overflow: hidden;
    border: 2px solid transparent;
    cursor: pointer;
    background: rgba(255, 255, 255, 0.1);
    padding: 0;
    transition: border-color 0.15s;
}
.jp-lb-thumb img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.jp-lb-thumb:hover {
    border-color: rgba(255, 255, 255, 0.5);
}
.jp-lb-thumb.active {
    border-color: #fff;
}

.jp-lb-thumb-play {
    position: absolute;
    inset: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(0, 0, 0, 0.45);
    border-radius: 4px;
    transition: background 0.15s;
}

.jp-lb-thumb:hover .jp-lb-thumb-play {
    background: rgba(0, 0, 0, 0.6);
}

.jp-lb-thumb-play-btn {
    width: 22px;
    height: 22px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.95);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.55rem;
    color: #111;
    padding-left: 1px;
    box-shadow: 0 1px 6px rgba(0, 0, 0, 0.4);
    transition: transform 0.15s;
}

.jp-lb-thumb:hover .jp-lb-thumb-play-btn {
    transform: scale(1.15);
}

.jp-lb-video {
    max-width: 100%;
    max-height: 100%;
    border-radius: 4px;
    outline: none;
}

/* Lightbox transition */
.jp-lb-enter-active,
.jp-lb-leave-active {
    transition: opacity 0.2s ease;
}
.jp-lb-enter-from,
.jp-lb-leave-to {
    opacity: 0;
}

.jp-tab-empty-title {
    font-size: var(--jp-text-lg, 1.1rem);
    font-weight: var(--jp-fw-bold, 700);
    color: var(--jp-gray-700, #374151);
    margin: 0 0 0.5rem;
}

.jp-tab-empty-sub {
    font-size: var(--jp-text-sm, 0.875rem);
    color: var(--jp-gray-400, #9ca3af);
    max-width: 400px;
    line-height: 1.6;
    margin: 0;
}

/* ── Review form wrap ────────────────────────────────── */
.jp-review-form-wrap {
    margin-top: var(--jp-space-8, 2rem);
    padding-top: var(--jp-space-8, 2rem);
    border-top: var(--jp-border-width, 1px) solid
        var(--jp-border-color, #e5e7eb);
}

.jp-review-form-title {
    font-size: var(--jp-text-lg, 1.1rem);
    font-weight: var(--jp-fw-bold, 700);
    text-transform: uppercase;
    letter-spacing: var(--jp-ls-tight, 0.03em);
    margin-bottom: var(--jp-space-5, 1.25rem);
    display: flex;
    align-items: center;
    gap: 0.5rem;
    color: var(--jp-gray-800, #1f2937);
}

.jp-review-star-picker {
    display: flex;
    align-items: center;
    gap: var(--jp-space-3, 0.75rem);
    margin-bottom: var(--jp-space-5, 1.25rem);
    flex-wrap: wrap;
}

.jp-review-star-picker-label {
    font-size: var(--jp-text-sm, 0.875rem);
    color: var(--jp-gray-700, #374151);
    font-weight: var(--jp-fw-medium, 500);
    white-space: nowrap;
}

.jp-review-star-label {
    font-size: var(--jp-text-sm, 0.875rem);
    font-weight: var(--jp-fw-bold, 700);
    color: #d97706;
}

.jp-review-fields-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: var(--jp-space-4, 1rem);
    margin-bottom: var(--jp-space-4, 1rem);
}

@media (max-width: 600px) {
    .jp-review-fields-grid {
        grid-template-columns: 1fr;
    }
}

:deep(.jp-article-body ul) {
    list-style-type: disc !important;
    padding-left: 1.5rem !important;
    margin-bottom: 1.25rem !important;
}

:deep(.jp-article-body ol) {
    list-style-type: decimal !important;
    padding-left: 1.5rem !important;
    margin-bottom: 1.25rem !important;
}

:deep(.jp-article-body li) {
    display: list-item !important;
    margin-bottom: 0.5rem !important;
}

:deep(.jp-article-body ul ul),
:deep(.jp-article-body ol ul) {
    list-style-type: circle !important;
    margin-top: 0.25rem !important;
    margin-bottom: 0 !important;
}

:deep(.jp-article-body ol ol),
:deep(.jp-article-body ul ol) {
    list-style-type: lower-latin !important;
    margin-top: 0.25rem !important;
    margin-bottom: 0 !important;
}
</style>
