<script setup lang="ts">
import { discountBadge } from '@/lib/discount';
import AddToCartModal, {
    type ModalProduct,
} from '@/Components/frontend/AddToCartModal.vue';
import { useWishlist } from '@/composables/useWishlist';
import { useWhatsapp } from '@/composables/useWhatsapp';
import HeroCtaLayer from '@/components/frontend/HeroCtaLayer.vue';
import LandingLayout from '@/layouts/LandingLayout.vue';
import { heroCtaItems, isPlaced, type HeroCtaPos, type PlacedHeroCta } from '@/lib/heroCta';
import { Head, Link } from '@inertiajs/vue3';
import 'swiper/css';
import 'swiper/css/navigation';
import { Navigation } from 'swiper/modules';
import { Swiper, SwiperSlide } from 'swiper/vue';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';

const { waLink } = useWhatsapp();

const categorySliderBreakpoints = {
    0: { slidesPerView: 4, spaceBetween: 8 },
    576: { slidesPerView: 4, spaceBetween: 12 },
    768: { slidesPerView: 6, spaceBetween: 12 },
    992: { slidesPerView: 8, spaceBetween: 16 },
};

interface FeaturedProduct {
    id: string;
    sku_id?: string;
    name: string;
    slug: string;
    category: string;
    image: string;
    min_price: number;
    best_original_price?: number | null;
    category_id?: string | null;
    is_pinned?: boolean;
    discount_type?: 'percentage' | 'fixed' | null;
    discount_value?: number | null;
    discounted_price?: number | null;
    discount_label?: string | null;
    rating: number;
    reviews: number;
    sold: number;
    skus?: import('@/composables/useCart').ProductSkuData[];
}

// ─── Props from LandingPageController ────────────────────────
const props = defineProps<{
    header?: {
        stats?: { label: string; value: string }[];
        jumbotron?: {
            title: string;
            title_accent?: string;
            sub_title: string;
            label_icon?: string;
            description: string;
            image: string | null;
            button: { text: string; link: string; icon?: string; pos?: HeroCtaPos | null };
            button2?: {
                text: string;
                link: string;
                icon?: string;
                is_wa?: boolean;
                pos?: HeroCtaPos | null;
            };
        }[];
    };
    categories?: {
        id: string;
        name: string;
        slug: string;
        icon: string;
        children?: {
            id: string;
            name: string;
            slug: string;
            icon: string;
            description?: string;
            brand_names?: string | null;
        }[];
    }[];
    whyChoose?: {
        subtitle?: string;
        title?: string;
        description?: string;
        image?: string;
        features?: { icon: string; title: string; description: string }[];
        consultation_title?: string;
        consultation_description?: string;
        consultation_button_text?: string;
        consultation_button_link?: string;
    };
    testimonial?: {
        subtitle?: string;
        title?: string;
        rating_score?: string;
        rating_count_text?: string;
        list?: {
            stars: number;
            content: string;
            name: string;
            role: string;
            initials: string;
            color: string;
        }[];
        stats?: { label: string; value: string }[];
    };
    partnerBrand?: {
        brand_name: string;
        brand_names?: string[];
        brand_slug: string;
        is_collab?: boolean;
        products: {
            id: string;
            sku_id?: string;
            name: string;
            brand_name?: string;
            brand_slug?: string;
            is_pinned?: boolean;
            image: string;
            min_price: number;
            best_original_price?: number | null;
            discount_type?: string | null;
            discount_value?: number | null;
            discounted_price?: number | null;
            discount_label?: string | null;
            rating: number;
            reviews: number;
            sold: number;
            skus?: import('@/composables/useCart').ProductSkuData[];
        }[];
        section_title?: string | null;
        banner_badge?: string | null;
        banner_title?: string | null;
        banner_subtitle?: string | null;
        banner_cta_text?: string | null;
        banner_cta_link?: string | null;
        banner_image?: string | null;
        banner_bg_from?: string | null;
        banner_bg_to?: string | null;
    } | null;
    featured?: { subtitle?: string; title?: string; max_display?: number };
    featured_products?: FeaturedProduct[];
    tab_categories?: { id: string; name: string }[];
    brands?: {
        id: string;
        name: string;
        slug: string;
        logo?: string;
        description?: string;
        is_active: boolean;
    }[];
    activeEvents?: {
        id: string;
        name: string;
        slug: string;
        type: string;
        headline: string | null;
        subheadline: string | null;
        theme_color: string;
        banner_image: string | null;
        end_date: string | null;
    }[];
    latestPosts?: {
        slug: string;
        title: string;
        excerpt: string | null;
        featured_image: string | null;
        published_at: string | null;
        reading_time: number;
        category: string | null;
        category_slug: string | null;
    }[];
    gamingPC?: {
        configurator_title?: string | null;
        hero_title?: string | null;
        hero_description?: string | null;
    } | null;
    /** Satu master dengan /pc-builder — Katalog → Budget & Kebutuhan. */
    budgetTiers?: { key: string; title: string; icon: string | null }[];
    packageTypes?: { key: string; title: string; icon: string | null }[];
}>();

const modalProduct = ref<ModalProduct | null>(null);
const { toggleItem: toggleWishlist, isInWishlist } = useWishlist();

// ─── Hero Carousel ────────────────────────────────────────────
const defaultSlides = [
    {
        image: 'https://jayapc.com/wp-content/uploads/2025/05/gajian-sale-up-to-50.png',
        alt: 'Gajian Sale',
        label: 'Promo Eksklusif Jaya PC',
        labelIcon: 'fa-solid fa-bolt',
        title: 'Gajian',
        titleAccent: 'Sale 50%',
        desc: 'Komponen pilihan dengan diskon besar. GPU, CPU, RAM, SSD, dan pre-built PC — stok terbatas!',
        cta1: {
            href: '/shop?filter=sale',
            icon: 'fa-solid fa-bag-shopping',
            text: 'Belanja Sekarang',
        },
        cta2: { href: '/pc-builder', text: 'Rakit PC', outline: true },
    },
    {
        image: 'https://images.unsplash.com/photo-1587202372775-e229f172b9d7?w=1400&q=80&auto=format&fit=crop',
        alt: 'Rakit PC Impianmu',
        label: 'PC Configurator',
        labelIcon: 'fa-solid fa-screwdriver-wrench',
        title: 'Rakit PC',
        titleAccent: 'Impianmu',
        desc: 'Pilih budget dan kebutuhan, kami carikan rekomendasi komponen terbaik dengan harga kompetitif.',
        cta1: {
            href: '/pc-builder',
            icon: 'fa-solid fa-screwdriver-wrench',
            text: 'Mulai Konfigurasi',
        },
        cta2: {
            href: waLink(),
            icon: 'fa-brands fa-whatsapp',
            text: 'Tanya via WA',
            wa: true,
        },
    },
    {
        image: 'https://images.unsplash.com/photo-1593642632559-0c6d3fc62b89?w=1400&q=80&auto=format&fit=crop',
        alt: 'PC Office Workstation',
        label: 'PC Office & Workstation',
        labelIcon: 'fa-solid fa-briefcase',
        title: 'Produktivitas',
        titleAccent: 'Tanpa Batas',
        desc: 'PC office dan workstation profesional untuk kerja, rendering, dan desain. Garansi resmi, rakit gratis.',
        cta1: {
            href: '/shop?cat=workstation',
            icon: 'fa-solid fa-desktop',
            text: 'Lihat Koleksi',
        },
    },
];

const slides = computed(() => {
    if (props.header?.jumbotron?.length) {
        return props.header.jumbotron.map((j) => {
            const placed = heroCtaItems(j).filter(isPlaced);
            return {
            placed,
            image: j.image
                ? `/storage/${j.image}`
                : 'https://images.unsplash.com/photo-1587202372775-e229f172b9d7?w=1400&q=80',
            alt: j.title || '',
            label: j.sub_title || '',
            labelIcon: j.label_icon || 'fa-solid fa-bolt',
            title: j.title || '',
            titleAccent: j.title_accent || '',
            desc: j.description || '',
            cta1: j.button?.text
                ? {
                      href: j.button.link || '/shop',
                      icon: j.button.icon || 'fa-solid fa-bag-shopping',
                      text: j.button.text,
                  }
                : null,
            cta2: j.button2?.text
                ? {
                      href: j.button2.link || '/shop',
                      icon: j.button2.icon || '',
                      text: j.button2.text,
                      wa: j.button2.is_wa || false,
                      outline: !j.button2.is_wa,
                  }
                : null,
            };
        });
    }
    return defaultSlides.map((s) => ({ ...s, placed: [] as PlacedHeroCta[] }));
});

// ─── Hero carousel ────────────────────────────────────────────
// Track flex yang digeser dengan translateX. Supaya perputarannya mulus, slide
// terakhir dikloning di depan dan slide pertama di belakang; begitu transisi
// mendarat di kloning, posisi di-snap ke aslinya tanpa transisi — tak terlihat.
const hasClones = computed(() => slides.value.length > 1);
const trackSlides = computed(() =>
    hasClones.value
        ? [slides.value[slides.value.length - 1], ...slides.value, slides.value[0]]
        : slides.value,
);

// Posisi di dalam trackSlides. Slide asli pertama ada di indeks 1 saat ada kloning.
const pos = ref(hasClones.value ? 1 : 0);
const dragDx = ref(0);
const dragging = ref(false);
const noTransition = ref(false);
let autoplayTimer: ReturnType<typeof setInterval> | null = null;

/** Indeks slide asli dari sebuah indeks di trackSlides. */
const logicalIndex = (idx: number) =>
    hasClones.value
        ? (idx - 1 + slides.value.length) % slides.value.length
        : idx;

const currentSlide = computed(() => logicalIndex(pos.value));
const activeSlide = ref(-1);

const trackStyle = computed(() => ({
    // display & transform disatukan inline: keduanya saling bergantung. Kalau
    // display:flex hanya ada di layout.css dan browser masih memakai salinan
    // lama, track jadi blok biasa lalu tergeser -100% keluar layar — hero
    // hilang total. Inline membuat slider tidak bisa dijatuhkan CSS basi.
    display: 'flex',
    transform: `translate3d(calc(${-pos.value * 100}% + ${dragDx.value}px), 0, 0)`,
    transition:
        dragging.value || noTransition.value
            ? 'none'
            : 'transform 500ms cubic-bezier(0.4, 0, 0.2, 1)',
}));

/** Pindah posisi tanpa animasi — dipakai saat menukar kloning dengan slide asli. */
const snapTo = (p: number) => {
    noTransition.value = true;
    pos.value = p;
    requestAnimationFrame(() =>
        requestAnimationFrame(() => {
            noTransition.value = false;
        }),
    );
};

/**
 * Tukar kloning dengan slide asli begitu transisi mendarat di ujung track.
 * Tidak boleh hanya bergantung pada `transitionend`: transisi yang diinterupsi
 * (klik next berkali-kali dengan cepat) tidak pernah memicu event itu, sehingga
 * snap tidak jalan dan track meluncur melewati ujung — layar jadi kosong.
 */
const SLIDE_MS = 500;
let snapTimer: ReturnType<typeof setTimeout> | null = null;

const normalizePos = () => {
    if (!hasClones.value) return;
    const n = slides.value.length;
    if (pos.value === 0) snapTo(n);
    else if (pos.value === n + 1) snapTo(1);
};

const onTrackTransitionEnd = () => normalizePos();

/** Satu-satunya jalan mengubah posisi — selalu dijaga tetap di dalam track. */
const movePos = (next: number) => {
    if (!hasClones.value) return;
    const n = slides.value.length;
    // Dijepit ke 0..n+1. Kalaupun snap telat, yang tampil paling jauh cuma
    // kloning yang rupanya identik dengan slide asli — tidak pernah kosong.
    pos.value = Math.min(n + 1, Math.max(0, next));

    if (snapTimer) clearTimeout(snapTimer);
    snapTimer = setTimeout(normalizePos, SLIDE_MS + 60);
};

const goToSlide = (i: number) => movePos(hasClones.value ? i + 1 : i);
const prevSlide = () => movePos(pos.value - 1);
const nextSlide = () => movePos(pos.value + 1);

const stopAutoplay = () => {
    if (autoplayTimer) clearInterval(autoplayTimer);
    autoplayTimer = null;
};
const startAutoplay = () => {
    stopAutoplay(); // hindari timer numpuk kalau mouseleave terpanggil berkali-kali
    if (hasClones.value) autoplayTimer = setInterval(nextSlide, 5000);
};

// Konten hero animasi masuk tiap slide berganti — jeda 2 frame supaya
// transisi opacity/translate benar-benar terpicu ulang.
// Tidak immediate: rAF tidak ada saat SSR, jadi state awal diisi di onMounted.
const activateSlide = (i: number) => {
    activeSlide.value = -1;
    requestAnimationFrame(() =>
        requestAnimationFrame(() => {
            activeSlide.value = i;
        }),
    );
};
watch(currentSlide, activateSlide);

// ─── Geser dengan kursor / sentuh ─────────────────────────────
const SWIPE_MIN_PX = 50;
let dragStartX = 0;
let carouselWidth = 0;

const onDragStart = (e: PointerEvent) => {
    if (e.button !== 0 || !hasClones.value) return;
    dragStartX = e.clientX;
    carouselWidth = (e.currentTarget as HTMLElement).offsetWidth;
    dragging.value = true;
    stopAutoplay();
};
const onDragMove = (e: PointerEvent) => {
    if (!dragging.value) return;
    // Dibatasi satu lebar slide supaya tidak bisa melompati beberapa slide sekaligus.
    const dx = e.clientX - dragStartX;
    dragDx.value = Math.max(-carouselWidth, Math.min(carouselWidth, dx));
};
const onDragEnd = () => {
    if (!dragging.value) return;
    const dx = dragDx.value;
    dragging.value = false;
    dragDx.value = 0;
    if (Math.abs(dx) >= SWIPE_MIN_PX) (dx < 0 ? nextSlide : prevSlide)();
    startAutoplay();
};

// ─── Featured Products Tabs ───────────────────────────────────
const activeFeaturedTab = ref<string | 'all'>('all');

const shuffle = <T,>(arr: T[]): T[] => {
    const copy = [...arr];
    for (let i = copy.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        [copy[i], copy[j]] = [copy[j], copy[i]];
    }
    return copy;
};

// Admin tidak lagi membatasi jumlah produk yang dipilih per kategori — max_display
// cuma ngatur berapa yang tampil. Kalau pilihan (di tab "Semua" atau tab kategori
// manapun) melebihi max_display, ambil produk yang di-pin duluan lalu isi sisanya acak.
const capWithPinAndShuffle = (
    products: FeaturedProduct[],
    maxDisplay: number,
): FeaturedProduct[] => {
    const pinned = products.filter((p) => p.is_pinned);
    const rest = shuffle(products.filter((p) => !p.is_pinned));
    return [...pinned, ...rest].slice(0, maxDisplay);
};

// Precompute sekali per page load untuk tiap tab (Semua + tiap kategori), supaya
// bolak-balik pindah tab dalam sesi yang sama tidak mengacak ulang isinya.
const featuredByTab = computed(() => {
    const result = new Map<string, FeaturedProduct[]>();
    if (!props.featured_products?.length) return result;

    const maxDisplay = props.featured?.max_display ?? 8;
    result.set(
        'all',
        capWithPinAndShuffle(props.featured_products, maxDisplay),
    );

    const categoryIds = new Set(
        props.featured_products
            .map((p) => p.category_id)
            .filter((id): id is string => !!id),
    );
    for (const catId of categoryIds) {
        const inCategory = props.featured_products.filter(
            (p) => p.category_id === catId,
        );
        result.set(catId, capWithPinAndShuffle(inCategory, maxDisplay));
    }
    return result;
});

const filteredFeaturedProducts = computed(
    () => featuredByTab.value.get(activeFeaturedTab.value) ?? [],
);

watch(
    () => props.tab_categories,
    (cats) => {
        if (cats?.length && activeFeaturedTab.value !== 'all') {
            if (!cats.find((c) => c.id === activeFeaturedTab.value)) {
                activeFeaturedTab.value = 'all';
            }
        }
    },
);

// ─── Stat bar hero ───────────────────────────────────────────
// Sumbernya Header.stats, bukan GamingPc lagi: elemennya tampil di dalam hero
// jadi pengaturannya dipindah ke Halaman Depan → Header & Navigasi.
const heroStats = computed(() =>
    props.header?.stats?.length
        ? props.header.stats
        : [
              { value: '5.000+', label: 'Pelanggan Puas' },
              { value: '500+', label: 'Produk Tersedia' },
              { value: '4.9', label: 'Rating Toko' },
              { value: '✓ Garansi', label: 'Resmi Distributor' },
          ],
);

// ─── PC Configurator ─────────────────────────────────────────
const budgets = computed(() =>
    (props.budgetTiers ?? []).map((t) => ({ id: t.key, label: t.title })),
);
const kebutuhans = computed(() =>
    (props.packageTypes ?? []).map((t) => ({
        id: t.key,
        icon: t.icon ?? 'fa-solid fa-shapes',
        label: t.title,
    })),
);

// ponytail: dibaca sekali saat mount — props landing page tidak berubah tanpa reload
const selectedBudget = ref(
    budgets.value.find((b) => b.id === '5-10jt')?.id ??
        budgets.value[0]?.id ??
        '',
);
const selectedKebutuhan = ref(
    kebutuhans.value.find((k) => k.id === 'gaming')?.id ??
        kebutuhans.value[0]?.id ??
        '',
);

/** hero_title cuma 1 kolom; kata terakhir dipakai sebagai accent biru. */
const configTitle = computed(() => {
    const t = props.gamingPC?.hero_title?.trim() || 'Rakit PC Impianmu';
    const i = t.lastIndexOf(' ');
    return i < 0
        ? { main: t, accent: '' }
        : { main: t.slice(0, i), accent: t.slice(i + 1) };
});

// ─── Category icon mapping (Lucide → FontAwesome) ────────────
const catIconMap: Record<string, string> = {
    Gpu: 'fa-solid fa-microchip',
    Cpu: 'fa-solid fa-cpu',
    CircuitBoard: 'fa-solid fa-memory',
    HardDrive: 'fa-solid fa-hard-drive',
    Microchip: 'fa-solid fa-server',
    Zap: 'fa-solid fa-bolt',
    Box: 'fa-solid fa-box',
    PcCase: 'fa-solid fa-desktop',
    Monitor: 'fa-solid fa-desktop',
    BoxSelect: 'fa-solid fa-cube',
    Tv: 'fa-solid fa-tv',
    Keyboard: 'fa-solid fa-keyboard',
    Wifi: 'fa-solid fa-wifi',
    Camera: 'fa-solid fa-camera',
    FileCode: 'fa-solid fa-file-code',
    Database: 'fa-solid fa-database',
    Briefcase: 'fa-solid fa-briefcase',
};
const catIcon = (icon: string) => {
    if (!icon) return 'fa-solid fa-tag';
    if (icon.startsWith('fa-')) return icon;
    return catIconMap[icon] ?? 'fa-solid fa-tag';
};

const fallbackCategories = [
    {
        id: 0,
        name: 'Gaming & PC Components',
        slug: 'gaming-pc-components',
        icon: 'Cpu',
        children: [
            {
                id: 1,
                name: 'GPU',
                slug: 'gpu',
                icon: 'Gpu',
                description: 'NVIDIA & AMD',
            },
            {
                id: 2,
                name: 'CPU',
                slug: 'cpu',
                icon: 'Cpu',
                description: 'Intel & AMD',
            },
            {
                id: 3,
                name: 'RAM',
                slug: 'ram',
                icon: 'CircuitBoard',
                description: 'DDR4 & DDR5',
            },
            {
                id: 4,
                name: 'Storage',
                slug: 'storage',
                icon: 'HardDrive',
                description: 'SSD & HDD',
            },
            {
                id: 5,
                name: 'Mobo',
                slug: 'mobo',
                icon: 'Microchip',
                description: 'AM5 & LGA',
            },
            {
                id: 6,
                name: 'PSU',
                slug: 'psu',
                icon: 'Zap',
                description: 'Gold/Plat',
            },
            {
                id: 7,
                name: 'PC Case',
                slug: 'pc-case',
                icon: 'Box',
                description: 'ATX & ITX',
            },
            {
                id: 8,
                name: 'Pre-Built',
                slug: 'pre-built',
                icon: 'PcCase',
                description: 'Siap pakai',
            },
        ],
    },
    {
        id: 0,
        name: 'Office & Produktivitas',
        slug: 'office-produktivitas',
        icon: 'Briefcase',
        children: [
            {
                id: 9,
                name: 'PC AIO',
                slug: 'pc-aio',
                icon: 'Monitor',
                description: 'All-in-One',
            },
            {
                id: 10,
                name: 'Mini PC',
                slug: 'mini-pc',
                icon: 'BoxSelect',
                description: 'Compact',
            },
            {
                id: 11,
                name: 'Monitor',
                slug: 'monitor',
                icon: 'Tv',
                description: 'IPS & VA',
            },
            {
                id: 12,
                name: 'Keyboard',
                slug: 'keyboard',
                icon: 'Keyboard',
                description: 'Office',
            },
            {
                id: 13,
                name: 'Networking',
                slug: 'networking',
                icon: 'Wifi',
                description: 'Router',
            },
            {
                id: 14,
                name: 'CCTV',
                slug: 'cctv',
                icon: 'Camera',
                description: 'Indoor & Out',
            },
            {
                id: 15,
                name: 'Software',
                slug: 'software',
                icon: 'FileCode',
                description: 'Lisensi',
            },
            {
                id: 16,
                name: 'Enclosure',
                slug: 'enclosure',
                icon: 'Database',
                description: 'HDD & SSD',
            },
        ],
    },
];
const categoryGroups = computed(() =>
    props.categories?.length ? props.categories : fallbackCategories,
);
const catColors = ['var(--jp-primary)', '#2563EB'];

// ─── Why Choose Us ───────────────────────────────────────────
const mapIcon = (icon: string) => {
    if (icon.startsWith('fa-')) return icon;
    const m: Record<string, string> = {
        ShieldCheck: 'fa-solid fa-shield-halved',
        TruckFast: 'fa-solid fa-truck-fast',
        Headset: 'fa-solid fa-headset',
        CreditCard: 'fa-solid fa-credit-card',
        Certificate: 'fa-solid fa-certificate',
        Wrench: 'fa-solid fa-screwdriver-wrench',
        Users: 'fa-solid fa-users',
        RefreshCw: 'fa-solid fa-rotate',
        Store: 'fa-solid fa-store',
        Star: 'fa-solid fa-star',
    };
    return m[icon] ?? 'fa-solid fa-check';
};
const whyFeatures = computed(() => {
    if (props.whyChoose?.features?.length) {
        return props.whyChoose.features.map((f) => ({
            icon: mapIcon(f.icon),
            title: f.title,
            desc: f.description,
        }));
    }
    return [
        {
            icon: 'fa-solid fa-shield-halved',
            title: 'Garansi Resmi Distributor',
            desc: 'Semua produk dari distributor resmi. Garansi original yang bisa diklaim langsung ke service center.',
        },
        {
            icon: 'fa-solid fa-truck-fast',
            title: 'Pengiriman Same-Day',
            desc: 'Order sebelum jam 14.00 WIB, produkmu tiba hari itu juga. Area Jakarta dan sekitarnya.',
        },
        {
            icon: 'fa-solid fa-headset',
            title: 'Konsultasi Ahli Gratis',
            desc: 'Tim teknisi berpengalaman siap bantu pilih komponen yang tepat via WhatsApp.',
        },
        {
            icon: 'fa-solid fa-credit-card',
            title: 'Cicilan 0% Mudah',
            desc: 'Rakit PC impian bayar lunak. Cicilan 0% hingga 24 bulan via kartu kredit dari bank terpilih.',
        },
        {
            icon: 'fa-solid fa-certificate',
            title: 'Produk Original 100%',
            desc: 'Hanya menjual produk original bukan KW. Setiap produk dilengkapi kartu garansi resmi.',
        },
        {
            icon: 'fa-solid fa-screwdriver-wrench',
            title: 'Rakit PC Gratis',
            desc: 'Beli komponen di Jaya PC, kami rakit gratis. Teknisi terlatih merakit dengan standar profesional.',
        },
        {
            icon: 'fa-solid fa-users',
            title: '5.000+ Pelanggan Puas',
            desc: 'Rating 4.9 bintang dari ribuan pelanggan yang telah mempercayakan kebutuhan PC mereka ke Jaya PC.',
        },
        {
            icon: 'fa-solid fa-rotate',
            title: 'Stok Update Harian',
            desc: 'Stok diperbarui setiap hari. Produk terbaru selalu tersedia di Jaya PC.',
        },
    ];
});

// ─── Testimonials ─────────────────────────────────────────────
const avatarColorMap: Record<string, string> = {
    'bg-blue-600': '#2563eb',
    'bg-orange-600': '#ea580c',
    'bg-green-600': '#16a34a',
    'bg-purple-600': '#9333ea',
};
const avatarBg = (cls: string) => avatarColorMap[cls] ?? '#2563eb';

const testimonialList = computed(() => {
    if (props.testimonial?.list?.length) return props.testimonial.list;
    return [
        {
            initials: 'AS',
            name: 'Andi Surya',
            role: 'Jakarta Selatan',
            content:
                'Beli RTX 4070 Ti Super di Jaya PC. Harganya paling kompetitif, produk 100% original, dan dikirim same-day ke Jakarta Selatan. Sudah 3x beli di sini dan selalu memuaskan!',
            stars: 5,
            color: '',
        },
        {
            initials: 'BR',
            name: 'Budi Raharjo',
            role: 'Depok, Jawa Barat',
            content:
                'Konsultasi dulu via WhatsApp sebelum beli. CS-nya sabar banget njelasin perbedaan tiap CPU. Akhirnya ambil Ryzen 7 7800X3D dan hasilnya luar biasa untuk gaming!',
            stars: 5,
            color: '',
        },
        {
            initials: 'CM',
            name: 'Cindy Maharani',
            role: 'Tangerang Selatan',
            content:
                'Beli PC AIO untuk kantor — proses cepat, tim rakit profesional, garansi resmi. PC sampai dalam kondisi perfect. Sudah order 5 unit dan pasti balik lagi!',
            stars: 5,
            color: '',
        },
        {
            initials: 'DP',
            name: 'Doni Pratama',
            role: 'Bekasi, Jawa Barat',
            content:
                'Ikut Gajian Sale dan dapat RTX 3080 dengan harga sangat terjangkau. Produk original, packaging aman, garansi resmi. Jaya PC memang juara untuk urusan promo gaming!',
            stars: 5,
            color: '',
        },
        {
            initials: 'EW',
            name: 'Eka Wijaya',
            role: 'Jakarta Barat',
            content:
                'Gaming Point rakitan Jaya PC sudah saya pakai 8 bulan tanpa masalah. Pilihan komponen tepat, kabel management rapi, performa stabil. Worth every rupiah!',
            stars: 5,
            color: '',
        },
        {
            initials: 'FN',
            name: 'Fajar Nugroho',
            role: 'Bogor, Jawa Barat',
            content:
                'Mau upgrade CPU tapi bingung antara AMD atau Intel. Tanya CS Jaya PC, langsung dikasih perbandingan detail dan rekomendasi sesuai budget. Service-nya top!',
            stars: 5,
            color: '',
        },
    ];
});

// ─── Newsletter ───────────────────────────────────────────────
const newsletterEmail = ref('');
const newsletterMsg = ref('');
const submitNewsletter = () => {
    if (
        !newsletterEmail.value ||
        !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(newsletterEmail.value)
    ) {
        newsletterMsg.value = 'error';
        return;
    }
    newsletterMsg.value = 'success';
    newsletterEmail.value = '';
    setTimeout(() => {
        newsletterMsg.value = '';
    }, 5000);
};

// ─── Event Banner ─────────────────────────────────────────────
const eventTypeLabel: Record<string, string> = {
    flash_sale: 'Flash Sale',
    harbolnas: 'Harbolnas',
    on_sale: 'On Sale',
    new_arrival: 'New Arrival',
};
const eventTypeIcon: Record<string, string> = {
    flash_sale: 'fa-solid fa-bolt',
    harbolnas: 'fa-solid fa-gift',
    on_sale: 'fa-solid fa-tag',
    new_arrival: 'fa-solid fa-sparkles',
};

// Satu jam bersama untuk semua countdown event, diperbarui per menit.
const nowMs = ref(Date.now());
let eventCountdownTimer: ReturnType<typeof setInterval> | null = null;

const eventCountdown = (endDate: string | null) => {
    if (!endDate) return '';
    const diff = new Date(endDate).getTime() - nowMs.value;
    if (diff <= 0) return 'Berakhir';
    const d = Math.floor(diff / 86400000);
    const h = Math.floor((diff % 86400000) / 3600000);
    const m = Math.floor((diff % 3600000) / 60000);
    return d > 0 ? `${d}h ${h}j ${m}m` : `${h}j ${m}m`;
};

// ─── Slider event aktif ──────────────────────────────────────
// Pakai scroll-snap bawaan browser: geser sentuh & trackpad gratis,
// JS cuma untuk titik indikator, tombol, dan autoplay.
const eventList = computed(() => props.activeEvents ?? []);
const eventTrack = ref<HTMLElement | null>(null);
const eventIndex = ref(0);
let eventAutoplayTimer: ReturnType<typeof setInterval> | null = null;

const goToEvent = (i: number) => {
    const el = eventTrack.value;
    const n = eventList.value.length;
    if (!el || n === 0) return;
    const target = (i + n) % n;
    el.scrollTo({ left: target * el.clientWidth, behavior: 'smooth' });
};
const onEventScroll = () => {
    const el = eventTrack.value;
    if (!el || el.clientWidth === 0) return;
    eventIndex.value = Math.round(el.scrollLeft / el.clientWidth);
};
const stopEventAutoplay = () => {
    if (eventAutoplayTimer) clearInterval(eventAutoplayTimer);
    eventAutoplayTimer = null;
};
const startEventAutoplay = () => {
    stopEventAutoplay();
    if (eventList.value.length < 2) return;
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    eventAutoplayTimer = setInterval(() => goToEvent(eventIndex.value + 1), 6000);
};

// ─── Helpers ─────────────────────────────────────────────────
const fmt = (p: number) => 'Rp ' + p.toLocaleString('id-ID');
const fmtSold = (n: number) =>
    n > 100 ? `${Math.floor(n / 50) * 50}+` : String(n);
const isOutOfStock = (p: { skus?: { stock: number }[] }) =>
    !p.skus?.length || p.skus.every((s) => (s.stock ?? 0) <= 0);

// Judul section partner brand: kata terakhir diberi warna aksen, seperti default "{Brand} Collection" atau "{Brand} Collab".
const partnerBrandTitle = computed(() => {
    const defaultName = props.partnerBrand?.brand_name ?? '';
    const raw =
        props.partnerBrand?.section_title?.trim() ||
        (props.partnerBrand?.is_collab
            ? `${defaultName} Collab`
            : `${defaultName} Collection`);
    const i = raw.lastIndexOf(' ');
    return i === -1
        ? { head: '', accent: raw }
        : { head: raw.slice(0, i), accent: raw.slice(i + 1) };
});

onMounted(() => {
    activateSlide(currentSlide.value);
    startAutoplay();
    if (eventList.value.some((e) => e.end_date)) {
        eventCountdownTimer = setInterval(() => (nowMs.value = Date.now()), 60000);
    }
    startEventAutoplay();
});
onUnmounted(() => {
    stopAutoplay();
    if (snapTimer) clearTimeout(snapTimer);
    if (eventCountdownTimer) clearInterval(eventCountdownTimer);
    stopEventAutoplay();
});

const saleBadge = (p: {
    discounted_price?: number | null;
    best_original_price?: number | null;
    min_price: number;
    discount_label?: string | null;
}) =>
    p.discounted_price == null
        ? null
        : discountBadge(
              p.best_original_price ?? p.min_price,
              p.discounted_price,
              p.discount_label,
          );
</script>

<template>
    <Head title="Jaya PC — Toko Komputer & Komponen PC Gaming Terpercaya" />

    <LandingLayout>
        <!-- ══════════════════════════════════════
             HERO CAROUSEL
        ══════════════════════════════════════ -->
        <section class="jp-hero" aria-label="Banner utama">
            <div
                class="jp-hero-carousel"
                @mouseenter="stopAutoplay"
                @mouseleave="startAutoplay"
                @pointerdown="onDragStart"
                @pointermove="onDragMove"
                @pointerup="onDragEnd"
                @pointercancel="onDragEnd"
                @pointerleave="onDragEnd"
                @dragstart.prevent
            >
                <div
                    class="jp-hero-track"
                    :style="trackStyle"
                    @transitionend.self="onTrackTransitionEnd"
                >
                <div
                    v-for="(slide, idx) in trackSlides"
                    :key="idx"
                    :class="[
                        'jp-hero-slide',
                        { active: activeSlide === logicalIndex(idx) },
                    ]"
                    :aria-hidden="pos !== idx"
                >
                    <div class="jp-hero-slide-bg">
                        <img
                            :src="slide.image"
                            :alt="slide.alt"
                            width="1200"
                            height="600"
                            :loading="logicalIndex(idx) === 0 ? 'eager' : 'lazy'"
                        />
                    </div>
                    <div class="jp-hero-slide-overlay" aria-hidden="true"></div>
                    <div class="jp-container jp-overlay-content">
                        <div class="jp-hero-content">
                            <div v-if="slide.label" class="jp-hero-label">
                                <i
                                    :class="slide.labelIcon"
                                    aria-hidden="true"
                                ></i>
                                {{ slide.label }}
                            </div>
                            <h1
                                v-if="slide.title || slide.titleAccent"
                                class="jp-hero-title"
                            >
                                {{ slide.title
                                }}<br
                                    v-if="slide.title && slide.titleAccent"
                                /><span
                                    v-if="slide.titleAccent"
                                    class="highlight"
                                    >{{ slide.titleAccent }}</span
                                >
                            </h1>
                            <p v-if="slide.desc" class="jp-hero-desc">
                                {{ slide.desc }}
                            </p>
                            <div
                                v-if="slide.cta1 || slide.cta2"
                                class="jp-hero-actions"
                            >
                                <a
                                    v-if="slide.cta1"
                                    :href="slide.cta1.href"
                                    :class="[
                                        'jp-btn jp-btn-lg',
                                        slide.cta1.icon?.includes('whatsapp')
                                            ? 'jp-btn-wa'
                                            : 'jp-btn-accent',
                                        { 'is-placed': slide.placed.some((c) => c.key === 'button') },
                                    ]"
                                >
                                    <i
                                        v-if="slide.cta1.icon"
                                        :class="slide.cta1.icon"
                                        aria-hidden="true"
                                    ></i>
                                    {{ slide.cta1.text }}
                                </a>
                                <a
                                    v-if="slide.cta2"
                                    :href="slide.cta2.href"
                                    :class="[
                                        'jp-btn jp-btn-lg',
                                        slide.cta2.wa
                                            ? 'jp-btn-wa'
                                            : 'jp-btn-outline-primary',
                                        { 'is-placed': slide.placed.some((c) => c.key === 'button2') },
                                    ]"
                                    :style="
                                        !slide.cta2.wa
                                            ? 'border-color:rgba(255,255,255,0.5);color:#fff;'
                                            : ''
                                    "
                                    :target="
                                        slide.cta2.wa ? '_blank' : undefined
                                    "
                                    :rel="
                                        slide.cta2.wa ? 'noopener' : undefined
                                    "
                                >
                                    <i
                                        v-if="slide.cta2.icon"
                                        :class="slide.cta2.icon"
                                        aria-hidden="true"
                                    ></i>
                                    {{ slide.cta2.text }}
                                    <i
                                        v-if="!slide.cta2.icon"
                                        class="fa-solid fa-arrow-right"
                                    ></i>
                                </a>
                            </div>
                        </div>
                    </div>
                    <HeroCtaLayer
                        v-if="slide.placed.length"
                        :items="slide.placed"
                    />
                </div>
                </div>

                <button
                    class="jp-hero-prev"
                    type="button"
                    aria-label="Slide sebelumnya"
                    @click="prevSlide"
                >
                    <i class="fa-solid fa-chevron-left"></i>
                </button>
                <button
                    class="jp-hero-next"
                    type="button"
                    aria-label="Slide berikutnya"
                    @click="nextSlide"
                >
                    <i class="fa-solid fa-chevron-right"></i>
                </button>
                <div class="jp-hero-indicators" role="tablist">
                    <button
                        v-for="(_, i) in slides"
                        :key="i"
                        :class="['jp-hero-dot', { active: currentSlide === i }]"
                        role="tab"
                        :aria-selected="currentSlide === i"
                        :aria-label="`Slide ${i + 1}`"
                        @click="goToSlide(i)"
                    ></button>
                </div>
            </div>

            <!-- Stat Bar -->
            <div class="jp-hero-stats">
                <div class="jp-container">
                    <!-- Jumlah kolom mengikuti jumlah stat yang diisi admin.
                         Dikirim sebagai custom property, bukan grid-template-columns
                         langsung, supaya CSS tetap bisa menimpanya per breakpoint —
                         gaya inline mengalahkan stylesheet. -->
                    <div
                        class="jp-hero-stats-inner"
                        :style="{ '--jp-stat-count': heroStats.length }"
                    >
                        <div
                            v-for="(s, i) in heroStats"
                            :key="i"
                            class="jp-hero-stat-item"
                        >
                            <div class="jp-hero-stat-number">{{ s.value }}</div>
                            <div class="jp-hero-stat-label">{{ s.label }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ══════════════════════════════════════
             TRUST BAR
        ══════════════════════════════════════ -->
        <section class="jp-trust-bar" aria-label="Keunggulan layanan">
            <div class="jp-container">
                <div class="jp-trust-bar-inner">
                    <div class="jp-trust-item">
                        <div class="jp-trust-icon">
                            <i class="fa-solid fa-shield-halved"></i>
                        </div>
                        <div>
                            <div class="jp-trust-text-title">Garansi Resmi</div>
                            <p class="jp-trust-text-desc">
                                Distributor terpercaya
                            </p>
                        </div>
                    </div>
                    <div class="jp-trust-item">
                        <div class="jp-trust-icon">
                            <i class="fa-solid fa-truck-fast"></i>
                        </div>
                        <div>
                            <div class="jp-trust-text-title">
                                Pengiriman Cepat
                            </div>
                            <p class="jp-trust-text-desc">Same-day Jakarta</p>
                        </div>
                    </div>
                    <div class="jp-trust-item">
                        <div class="jp-trust-icon">
                            <i class="fa-brands fa-whatsapp"></i>
                        </div>
                        <div>
                            <div class="jp-trust-text-title">
                                Konsultasi Gratis
                            </div>
                            <p class="jp-trust-text-desc">
                                Expert via WhatsApp
                            </p>
                        </div>
                    </div>
                    <div class="jp-trust-item">
                        <div class="jp-trust-icon">
                            <i class="fa-solid fa-credit-card"></i>
                        </div>
                        <div>
                            <div class="jp-trust-text-title">Cicilan 0%</div>
                            <p class="jp-trust-text-desc">Via kartu kredit</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ══════════════════════════════════════
             ACTIVE EVENT BANNER
        ══════════════════════════════════════ -->
        <section
            v-if="eventList.length"
            class="jp-section jp-section-sm"
            aria-label="Event aktif"
        >
            <div
                class="jp-container jp-event-slider"
                @mouseenter="stopEventAutoplay"
                @mouseleave="startEventAutoplay"
                @focusin="stopEventAutoplay"
                @focusout="startEventAutoplay"
            >
                <div
                    ref="eventTrack"
                    class="jp-event-track"
                    @scroll.passive="onEventScroll"
                    @pointerdown="stopEventAutoplay"
                >
                    <a
                        v-for="(ev, i) in eventList"
                        :key="ev.id"
                        :href="`/event/${ev.slug}`"
                        class="jp-event-banner"
                        :class="{ 'jp-event-banner-photo': ev.banner_image }"
                        :style="
                            ev.banner_image
                                ? `background-image: url('${ev.banner_image}');`
                                : `background: linear-gradient(135deg, ${ev.theme_color}dd 0%, ${ev.theme_color}88 100%);`
                        "
                        :aria-label="
                            eventList.length > 1
                                ? `Event ${i + 1} dari ${eventList.length}: ${ev.headline ?? ev.name}`
                                : undefined
                        "
                    >
                        <div
                            class="jp-event-banner-overlay"
                            v-if="ev.banner_image"
                        ></div>
                        <div class="jp-event-banner-content">
                            <div class="jp-event-banner-left">
                                <div class="jp-event-banner-badge">
                                    <i
                                        :class="
                                            eventTypeIcon[ev.type] ??
                                            'fa-solid fa-bolt'
                                        "
                                        aria-hidden="true"
                                    ></i>
                                    {{ eventTypeLabel[ev.type] ?? ev.type }}
                                </div>
                                <h2 class="jp-event-banner-title">
                                    {{ ev.headline ?? ev.name }}
                                </h2>
                                <p
                                    v-if="ev.subheadline"
                                    class="jp-event-banner-sub"
                                >
                                    {{ ev.subheadline }}
                                </p>
                            </div>
                            <div class="jp-event-banner-right">
                                <div
                                    v-if="eventCountdown(ev.end_date)"
                                    class="jp-event-banner-countdown"
                                >
                                    <i class="fa-regular fa-clock"></i> Berakhir
                                    dalam {{ eventCountdown(ev.end_date) }}
                                </div>
                                <span class="jp-btn jp-btn-lg jp-btn-accent">
                                    Lihat Event
                                    <i class="fa-solid fa-arrow-right"></i>
                                </span>
                            </div>
                        </div>
                    </a>
                </div>

                <template v-if="eventList.length > 1">
                    <button
                        class="jp-event-nav jp-event-nav-prev"
                        type="button"
                        aria-label="Event sebelumnya"
                        @click="goToEvent(eventIndex - 1)"
                    >
                        <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
                    </button>
                    <button
                        class="jp-event-nav jp-event-nav-next"
                        type="button"
                        aria-label="Event berikutnya"
                        @click="goToEvent(eventIndex + 1)"
                    >
                        <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                    </button>
                    <div class="jp-event-dots">
                        <button
                            v-for="(ev, i) in eventList"
                            :key="ev.id"
                            type="button"
                            :class="['jp-event-dot', { active: eventIndex === i }]"
                            :aria-label="`Tampilkan event ${i + 1}: ${ev.headline ?? ev.name}`"
                            :aria-current="eventIndex === i ? 'true' : undefined"
                            @click="goToEvent(i)"
                        ></button>
                    </div>
                </template>
            </div>
        </section>

        <!-- ══════════════════════════════════════
             PARTNER BRAND (dinamis dari DB)
        ══════════════════════════════════════ -->
        <section
            v-if="partnerBrand"
            class="jp-section jp-section-sm"
            aria-labelledby="jpBrandTitle"
        >
            <div class="jp-container">
                <div class="jp-section-header">
                    <div class="jp-section-header-left">
                        <div class="jp-section-label">
                            <i :class="partnerBrand.is_collab ? 'fa-solid fa-handshake' : 'fa-solid fa-star'"></i>
                            {{ partnerBrand.is_collab ? 'Event Kolaborasi' : 'Partner Brand' }}
                        </div>
                        <h2 class="jp-section-title" id="jpBrandTitle">
                            {{ partnerBrandTitle.head }}
                            <span class="accent">{{
                                partnerBrandTitle.accent
                            }}</span>
                        </h2>
                        <p
                            v-if="partnerBrand.banner_subtitle"
                            class="jp-section-desc"
                        >
                            {{ partnerBrand.banner_subtitle }}
                        </p>
                    </div>
                    <div class="jp-section-header-right">
                        <Link
                            :href="partnerBrand.banner_cta_link || (partnerBrand.brand_slug ? `/shop?brand=${partnerBrand.brand_slug}` : '/shop')"
                            class="jp-see-all"
                        >
                            Lihat Semua Produk {{ partnerBrand.brand_name }}
                            <i class="fa-solid fa-arrow-right"></i>
                        </Link>
                    </div>
                </div>

                <!-- Banner brand -->
                <div
                    v-if="
                        partnerBrand.banner_title ||
                        partnerBrand.banner_badge ||
                        partnerBrand.banner_image
                    "
                    class="jp-brand-banner"
                    :class="{ 'jp-brand-banner-photo': partnerBrand.banner_image }"
                    :style="{
                        backgroundImage: partnerBrand.banner_image
                            ? `url('${partnerBrand.banner_image}')`
                            : `linear-gradient(135deg, ${partnerBrand.banner_bg_from ?? '#0a0a14'} 0%, ${partnerBrand.banner_bg_to ?? '#0d1b3e'} 100%)`,
                    }"
                >
                    <div class="jp-brand-banner-body">
                        <div
                            v-if="partnerBrand.banner_badge"
                            class="jp-badge jp-badge-new jp-brand-banner-badge"
                        >
                            {{ partnerBrand.banner_badge }}
                        </div>
                        <h3
                            v-if="partnerBrand.banner_title"
                            class="jp-brand-banner-title"
                        >
                            {{ partnerBrand.banner_title }}
                        </h3>
                        <Link
                            v-if="partnerBrand.banner_cta_text"
                            :href="
                                partnerBrand.banner_cta_link ??
                                `/shop?brand=${partnerBrand.brand_slug}`
                            "
                            class="jp-btn jp-btn-accent"
                        >
                            {{ partnerBrand.banner_cta_text }}
                            <i class="fa-solid fa-arrow-right"></i>
                        </Link>
                    </div>
                </div>

                <!-- Product cards — maks. 8 (4 kolom × 2 baris), dibatasi di controller -->
                <div class="jp-product-grid" role="list">
                    <div
                        v-for="p in partnerBrand.products"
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
                                            ).src = '/images/default.jpg'
                                        "
                                    />
                                </Link>
                                <div
                                    v-if="saleBadge(p)"
                                    class="jp-product-card-badges"
                                >
                                    <span class="jp-badge jp-badge-sale">{{
                                        saleBadge(p)
                                    }}</span>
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
                                            price:
                                                p.discounted_price ??
                                                p.min_price,
                                            image: p.image,
                                            brand: p.brand_name || partnerBrand.brand_name,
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
                                    p.brand_name || partnerBrand.brand_name
                                }}</span>
                                <h3 class="jp-product-card-name">
                                    <Link :href="`/product/${p.id}`">{{
                                        p.name
                                    }}</Link>
                                </h3>
                                <div
                                    style="
                                        display: flex;
                                        align-items: center;
                                        gap: 0.5rem;
                                        margin: 0.25rem 0;
                                    "
                                >
                                    <span
                                        style="
                                            display: inline-flex;
                                            align-items: center;
                                            gap: 0.2rem;
                                            font-size: 0.7rem;
                                            font-weight: 700;
                                            color: #f59e0b;
                                        "
                                    >
                                        <i
                                            class="fa-solid fa-star"
                                            style="font-size: 0.6rem"
                                        ></i>
                                        {{ p.rating }}
                                    </span>
                                    <span
                                        style="
                                            color: #d1d5db;
                                            font-size: 0.65rem;
                                        "
                                        >|</span
                                    >
                                    <span
                                        style="
                                            font-size: 0.7rem;
                                            color: #6b7280;
                                        "
                                        >{{ fmtSold(p.sold) }} Terjual</span
                                    >
                                </div>
                                <div class="jp-product-card-price">
                                    <template v-if="p.discounted_price != null">
                                        <div class="jp-price jp-price-sale">
                                            {{ fmt(p.discounted_price) }}
                                        </div>
                                        <div class="jp-price-original">
                                            {{
                                                fmt(
                                                    p.best_original_price ??
                                                        p.min_price,
                                                )
                                            }}
                                        </div>
                                    </template>
                                    <template v-else>
                                        <div class="jp-price">
                                            {{ fmt(p.min_price) }}
                                        </div>
                                    </template>
                                </div>
                            </div>
                            <div class="jp-product-card-footer">
                                <button
                                    class="jp-btn-cart"
                                    :disabled="isOutOfStock(p)"
                                    :title="isOutOfStock(p) ? 'Stok habis' : ''"
                                    @click="
                                        p.skus?.length &&
                                        (modalProduct = {
                                            id: p.id,
                                            name: p.name,
                                            brand: p.brand_name || partnerBrand.brand_name,
                                            image: p.image,
                                            skus: p.skus,
                                        })
                                    "
                                >
                                    <i class="fa-solid fa-bag-shopping"></i>
                                    {{
                                        isOutOfStock(p) ? 'Stok Habis' : 'Beli'
                                    }}
                                </button>
                            </div>
                        </article>
                    </div>
                </div>
            </div>
        </section>

        <!-- ══════════════════════════════════════
             KATEGORI UTAMA
        ══════════════════════════════════════ -->
        <section
            class="jp-section-surface jp-section-sm"
            aria-labelledby="jpKategoriTitle"
        >
            <div class="jp-container">
                <div class="jp-section-header">
                    <div class="jp-section-header-left">
                        <div class="jp-section-label">Jelajahi Produk</div>
                        <h2 class="jp-section-title" id="jpKategoriTitle">
                            Kategori <span class="accent">Utama</span>
                        </h2>
                    </div>
                    <div class="jp-section-header-right">
                        <Link href="/shop" class="jp-see-all"
                            >Semua Produk <i class="fa-solid fa-arrow-right"></i
                        ></Link>
                    </div>
                </div>

                <template
                    v-for="(group, gi) in categoryGroups"
                    :key="group.id + '-' + gi"
                >
                    <!-- Row label -->
                    <div
                        :style="gi > 0 ? 'margin-top:var(--jp-space-8);' : ''"
                        style="
                            display: flex;
                            align-items: center;
                            gap: 0.5rem;
                            margin-bottom: var(--jp-space-4);
                        "
                    >
                        <i
                            :class="catIcon(group.icon)"
                            style="font-size: 0.8rem"
                            :style="{
                                color: catColors[gi] ?? 'var(--jp-primary)',
                            }"
                        ></i>
                        <span
                            style="
                                font-size: var(--jp-text-xs);
                                font-weight: var(--jp-fw-bold);
                                text-transform: uppercase;
                                letter-spacing: var(--jp-ls-wider);
                                color: var(--jp-gray-500);
                            "
                            >{{ group.name }}</span
                        >
                    </div>

                    <!-- Slider kartu kategori -->
                    <swiper
                        class="jp-category-slider"
                        role="list"
                        :modules="[Navigation]"
                        :navigation="true"
                        :slides-per-view="4"
                        :breakpoints="categorySliderBreakpoints"
                    >
                        <swiper-slide
                            v-for="child in group.children"
                            :key="child.id"
                            role="listitem"
                        >
                            <Link
                                :href="`/shop?cat=${child.slug}`"
                                class="jp-category-card"
                                :style="
                                    gi === 1
                                        ? 'border-color:rgba(37,99,235,.15);'
                                        : ''
                                "
                            >
                                <div
                                    class="jp-category-card-img"
                                    style="
                                        border-radius: var(--jp-radius-lg);
                                        display: flex;
                                        align-items: center;
                                        justify-content: center;
                                    "
                                    :style="{
                                        background:
                                            gi === 0
                                                ? 'var(--jp-primary-subtle)'
                                                : 'rgba(37,99,235,.08)',
                                    }"
                                >
                                    <i
                                        :class="catIcon(child.icon)"
                                        style="font-size: 1.4rem"
                                        :style="{
                                            color:
                                                catColors[gi] ??
                                                'var(--jp-primary)',
                                        }"
                                        aria-hidden="true"
                                    ></i>
                                </div>
                                <span class="jp-category-card-name">{{
                                    child.name
                                }}</span>
                            </Link>
                        </swiper-slide>
                    </swiper>
                </template>

                <!-- ══════════════════════════════════════
                     DAFTAR BRAND
                ══════════════════════════════════════ -->
                <template v-if="props.brands?.length">
                    <!-- Row label -->
                    <div
                        style="
                            display: flex;
                            align-items: center;
                            gap: 0.5rem;
                            margin-top: var(--jp-space-8);
                            margin-bottom: var(--jp-space-4);
                        "
                    >
                        <span
                            style="
                                width: 8px;
                                height: 8px;
                                border-radius: 50%;
                                flex-shrink: 0;
                                background: var(--jp-primary);
                            "
                        ></span>
                        <span
                            style="
                                font-size: var(--jp-text-xs);
                                font-weight: var(--jp-fw-bold);
                                text-transform: uppercase;
                                letter-spacing: var(--jp-ls-wider);
                                color: var(--jp-gray-500);
                            "
                            >Brand</span
                        >
                    </div>

                    <!-- Slider kartu brand -->
                    <swiper
                        class="jp-category-slider"
                        role="list"
                        :modules="[Navigation]"
                        :navigation="true"
                        :slides-per-view="4"
                        :breakpoints="categorySliderBreakpoints"
                    >
                        <swiper-slide
                            v-for="brand in props.brands"
                            :key="brand.id"
                            role="listitem"
                        >
                            <Link
                                :href="`/shop?brand=${brand.slug}`"
                                class="jp-category-card"
                            >
                                <div
                                    class="jp-category-card-img"
                                    style="
                                        border-radius: var(--jp-radius-lg);
                                        display: flex;
                                        align-items: center;
                                        justify-content: center;
                                        background: var(--jp-primary-subtle);
                                    "
                                >
                                    <img
                                        v-if="brand.logo"
                                        :src="`/storage/${brand.logo}`"
                                        :alt="brand.name"
                                        style="
                                            max-width: 80%;
                                            max-height: 80%;
                                            object-fit: contain;
                                        "
                                    />
                                    <i
                                        v-else
                                        class="fa-solid fa-tag"
                                        style="
                                            font-size: 1.4rem;
                                            color: var(--jp-primary);
                                        "
                                        aria-hidden="true"
                                    ></i>
                                </div>
                                <span class="jp-category-card-name">{{
                                    brand.name
                                }}</span>
                            </Link>
                        </swiper-slide>
                    </swiper>
                </template>
            </div>
        </section>

        <!-- ══════════════════════════════════════
             PRODUK UNGGULAN (Dinamis + Tabs)
        ══════════════════════════════════════ -->
        <section
            v-if="featured_products?.length"
            class="jp-section jp-section-sm"
            aria-labelledby="jpFeaturedTitle"
        >
            <div class="jp-container">
                <div class="jp-section-header">
                    <div class="jp-section-header-left">
                        <div class="jp-section-label">
                            <i class="fa-solid fa-star"></i>
                            {{ featured?.subtitle ?? 'Pilihan Terbaik' }}
                        </div>
                        <h2 class="jp-section-title" id="jpFeaturedTitle">
                            <span
                                v-if="featured?.title"
                                v-html="featured.title"
                            ></span>
                            <template v-else
                                >Produk
                                <span class="accent">Unggulan</span></template
                            >
                        </h2>
                    </div>
                    <div class="jp-section-header-right">
                        <Link href="/shop" class="jp-see-all"
                            >Semua Produk <i class="fa-solid fa-arrow-right"></i
                        ></Link>
                    </div>
                </div>

                <!-- Tab buttons (only if categories are configured) -->
                <div
                    v-if="tab_categories?.length"
                    class="d-flex align-items-center mb-4 flex-wrap gap-2"
                    role="tablist"
                >
                    <button
                        :class="[
                            'jp-btn jp-btn-sm',
                            activeFeaturedTab === 'all'
                                ? 'jp-btn-primary'
                                : 'jp-btn-outline-primary',
                        ]"
                        role="tab"
                        :aria-selected="activeFeaturedTab === 'all'"
                        @click="activeFeaturedTab = 'all'"
                    >
                        <i class="fa-solid fa-border-all"></i> Semua
                    </button>
                    <button
                        v-for="tab in tab_categories"
                        :key="tab.id"
                        :class="[
                            'jp-btn jp-btn-sm',
                            activeFeaturedTab === tab.id
                                ? 'jp-btn-primary'
                                : 'jp-btn-outline-primary',
                        ]"
                        role="tab"
                        :aria-selected="activeFeaturedTab === tab.id"
                        @click="activeFeaturedTab = tab.id"
                    >
                        {{ tab.name }}
                    </button>
                </div>

                <!-- Product grid -->
                <div class="jp-product-grid" role="list">
                    <div
                        v-for="p in filteredFeaturedProducts"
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
                                            ).src = '/images/default.jpg'
                                        "
                                    />
                                </Link>
                                <div
                                    v-if="saleBadge(p)"
                                    class="jp-product-card-badges"
                                >
                                    <span class="jp-badge jp-badge-sale">{{
                                        saleBadge(p)
                                    }}</span>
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
                                            price:
                                                p.discounted_price ??
                                                p.min_price,
                                            image: p.image,
                                            brand: p.category,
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
                                    p.category
                                }}</span>
                                <h3 class="jp-product-card-name">
                                    <Link :href="`/product/${p.id}`">{{
                                        p.name
                                    }}</Link>
                                </h3>
                                <div
                                    style="
                                        display: flex;
                                        align-items: center;
                                        gap: 0.5rem;
                                        margin: 0.25rem 0;
                                    "
                                >
                                    <span
                                        style="
                                            display: inline-flex;
                                            align-items: center;
                                            gap: 0.2rem;
                                            font-size: 0.7rem;
                                            font-weight: 700;
                                            color: #f59e0b;
                                        "
                                    >
                                        <i
                                            class="fa-solid fa-star"
                                            style="font-size: 0.6rem"
                                        ></i>
                                        {{ p.rating }}
                                    </span>
                                    <span
                                        style="
                                            color: #d1d5db;
                                            font-size: 0.65rem;
                                        "
                                        >|</span
                                    >
                                    <span
                                        style="
                                            font-size: 0.7rem;
                                            color: #6b7280;
                                        "
                                        >{{ fmtSold(p.sold) }} Terjual</span
                                    >
                                </div>
                                <div class="jp-product-card-price">
                                    <template v-if="p.discounted_price != null">
                                        <div class="jp-price jp-price-sale">
                                            {{ fmt(p.discounted_price) }}
                                        </div>
                                        <div class="jp-price-original">
                                            {{
                                                fmt(
                                                    p.best_original_price ??
                                                        p.min_price,
                                                )
                                            }}
                                        </div>
                                    </template>
                                    <template v-else>
                                        <div class="jp-price">
                                            {{ fmt(p.min_price) }}
                                        </div>
                                    </template>
                                </div>
                            </div>
                            <div class="jp-product-card-footer">
                                <button
                                    class="jp-btn-cart"
                                    :disabled="isOutOfStock(p)"
                                    :title="isOutOfStock(p) ? 'Stok habis' : ''"
                                    @click="
                                        p.skus?.length &&
                                        (modalProduct = {
                                            id: p.id,
                                            name: p.name,
                                            brand: p.category,
                                            image: p.image,
                                            skus: p.skus,
                                        })
                                    "
                                >
                                    <i class="fa-solid fa-bag-shopping"></i>
                                    {{
                                        isOutOfStock(p) ? 'Stok Habis' : 'Beli'
                                    }}
                                </button>
                            </div>
                        </article>
                    </div>
                </div>
            </div>
        </section>

        <!-- ══════════════════════════════════════
             PC CONFIGURATOR WIDGET
        ══════════════════════════════════════ -->
        <section class="jp-section" aria-labelledby="jpConfigTitle">
            <div class="jp-container">
                <div class="mb-5 text-center">
                    <div class="jp-section-label d-inline-flex">
                        {{ gamingPC?.configurator_title || 'PC Configurator' }}
                    </div>
                    <h2 class="jp-section-title" id="jpConfigTitle">
                        {{ configTitle.main }}
                        <span v-if="configTitle.accent" class="accent">{{
                            configTitle.accent
                        }}</span>
                    </h2>
                    <p class="jp-section-desc mx-auto">
                        {{
                            gamingPC?.hero_description ||
                            'Pilih budget dan kebutuhan, kami carikan rekomendasi komponen terbaik.'
                        }}
                    </p>
                </div>
                <div class="jp-configurator-wrap">
                    <div class="jp-configurator-steps">
                        <div class="jp-config-step">
                            <div class="jp-config-step-number">01</div>
                            <div class="jp-config-step-content">
                                <div class="jp-config-step-title">
                                    Pilih Budget &amp; Kebutuhan
                                </div>
                                <p class="jp-config-step-desc">
                                    Gaming, kreator konten, atau office — kami
                                    punya solusi untuk semua kebutuhan.
                                </p>
                            </div>
                        </div>
                        <div class="jp-config-step">
                            <div class="jp-config-step-number">02</div>
                            <div class="jp-config-step-content">
                                <div class="jp-config-step-title">
                                    Pilih Game atau Aplikasi
                                </div>
                                <p class="jp-config-step-desc">
                                    Sesuaikan spek PC dengan game atau software
                                    yang kamu gunakan sehari-hari.
                                </p>
                            </div>
                        </div>
                        <div class="jp-config-step">
                            <div class="jp-config-step-number">03</div>
                            <div class="jp-config-step-content">
                                <div class="jp-config-step-title">
                                    Dapatkan Rekomendasi Terbaik
                                </div>
                                <p class="jp-config-step-desc">
                                    Tim ahli kami merekomendasikan komponen
                                    terbaik dengan harga paling kompetitif.
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="jp-configurator-widget">
                        <div class="jp-config-widget-title">
                            <i class="fa-solid fa-wallet"></i> 1. Pilih Budget
                        </div>
                        <div class="jp-config-options" role="group">
                            <button
                                v-for="b in budgets"
                                :key="b.id"
                                :class="[
                                    'jp-config-option',
                                    { active: selectedBudget === b.id },
                                ]"
                                type="button"
                                @click="selectedBudget = b.id"
                            >
                                {{ b.label }}
                            </button>
                        </div>
                        <div class="jp-config-widget-title">
                            <i class="fa-solid fa-sliders"></i> 2. Pilih
                            Kebutuhan
                        </div>
                        <div class="jp-config-options" role="group">
                            <button
                                v-for="k in kebutuhans"
                                :key="k.id"
                                :class="[
                                    'jp-config-option',
                                    { active: selectedKebutuhan === k.id },
                                ]"
                                type="button"
                                @click="selectedKebutuhan = k.id"
                            >
                                <i :class="k.icon"></i> {{ k.label }}
                            </button>
                        </div>
                        <Link
                            :href="`/pc-builder?budget=${selectedBudget}&type=${selectedKebutuhan}`"
                            class="jp-btn jp-btn-primary jp-btn-block jp-btn-lg mt-2"
                        >
                            <i class="fa-solid fa-magnifying-glass"></i> Lihat
                            Rekomendasi PC
                        </Link>
                        <div class="mt-3 text-center">
                            <a
                                :href="waLink()"
                                class="jp-btn jp-btn-wa jp-btn-sm"
                                target="_blank"
                                rel="noopener"
                            >
                                <i class="fa-brands fa-whatsapp"></i> Tanya via
                                WA
                            </a>
                        </div>
                    </div>
                </div>
                <div
                    class="d-flex align-items-center justify-content-center mt-5 flex-wrap gap-4"
                >
                    <Link
                        href="/pc-builder"
                        class="jp-btn jp-btn-primary jp-btn-lg"
                        ><i class="fa-solid fa-screwdriver-wrench"></i> Mulai
                        Rakit PC</Link
                    >
                    <a
                        :href="waLink()"
                        class="jp-btn jp-btn-outline-primary jp-btn-lg"
                        target="_blank"
                        rel="noopener"
                        ><i class="fa-solid fa-headset"></i> Tanya via WA</a
                    >
                </div>
            </div>
        </section>

        <!-- ══════════════════════════════════════
             MENGAPA JAYA PC
        ══════════════════════════════════════ -->
        <section class="jp-section-surface" aria-labelledby="jpWhyTitle">
            <div class="jp-container">
                <div class="mb-5 text-center">
                    <div class="jp-section-label d-inline-flex">
                        {{ whyChoose?.subtitle ?? 'Keunggulan Kami' }}
                    </div>
                    <h2
                        class="jp-section-title"
                        id="jpWhyTitle"
                        v-html="
                            whyChoose?.title
                                ? whyChoose.title.replace(
                                      /\?/,
                                      '<span class=\'accent\'>?</span>',
                                  )
                                : 'Mengapa <span class=\'accent\'>Jaya PC?</span>'
                        "
                    ></h2>
                    <p class="jp-section-desc mx-auto">
                        {{
                            whyChoose?.description ??
                            'Lebih dari 5 tahun melayani pelanggan gaming dan profesional di seluruh Indonesia.'
                        }}
                    </p>
                </div>

                <div class="jp-why-grid mb-5" role="list">
                    <div
                        v-for="f in whyFeatures"
                        :key="f.title"
                        class="jp-why-card"
                        role="listitem"
                    >
                        <div class="jp-why-icon"><i :class="f.icon"></i></div>
                        <div class="jp-why-title">{{ f.title }}</div>
                        <p class="jp-why-desc">{{ f.desc }}</p>
                    </div>
                </div>

                <div
                    v-if="whyChoose?.consultation_title"
                    style="
                        background: linear-gradient(
                            135deg,
                            var(--jp-primary) 0%,
                            #1e40af 100%
                        );
                        border-radius: var(--jp-radius-xl);
                        padding: 1.5rem 2rem;
                        display: flex;
                        flex-wrap: wrap;
                        gap: 1rem;
                        justify-content: space-between;
                        align-items: center;
                        box-shadow: 0 10px 15px -3px rgba(37, 99, 235, 0.2);
                    "
                >
                    <div>
                        <h3
                            style="
                                color: #fff;
                                font-size: 1.25rem;
                                font-weight: 800;
                                margin-bottom: 0.25rem;
                            "
                        >
                            {{ whyChoose.consultation_title }}
                        </h3>
                        <p style="color: #93c5fd; font-size: 0.9rem; margin: 0">
                            {{ whyChoose.consultation_description }}
                        </p>
                    </div>
                    <a
                        :href="whyChoose.consultation_button_link || '#'"
                        class="jp-btn jp-btn-wa"
                        target="_blank"
                        rel="noopener"
                        style="
                            flex-shrink: 0;
                            background-color: #25d366;
                            color: #fff;
                            border: none;
                            font-weight: 700;
                            padding: 0.75rem 1.5rem;
                            border-radius: var(--jp-radius-md);
                        "
                    >
                        <i class="fa-brands fa-whatsapp"></i>
                        {{
                            whyChoose.consultation_button_text ||
                            'Chat Sekarang'
                        }}
                    </a>
                </div>
            </div>
        </section>

        <!-- ══════════════════════════════════════
             TESTIMONIAL
        ══════════════════════════════════════ -->
        <section class="jp-section" aria-labelledby="jpTestimoniTitle">
            <div class="jp-container">
                <div class="mb-5 text-center">
                    <div class="jp-section-label d-inline-flex">
                        {{ testimonial?.subtitle ?? 'Kata Pelanggan Kami' }}
                    </div>
                    <h2 class="jp-section-title" id="jpTestimoniTitle">
                        {{ testimonial?.title ?? 'Review Nyata' }}
                    </h2>
                </div>
                <div class="jp-testimonial-grid" role="list">
                    <article
                        v-for="t in testimonialList"
                        :key="t.name"
                        class="jp-testimonial-card"
                        role="listitem"
                    >
                        <div class="jp-rating mb-2">
                            <div class="jp-rating-stars">
                                <i
                                    v-for="n in t.stars ?? 5"
                                    :key="n"
                                    class="fa-solid fa-star"
                                ></i>
                            </div>
                        </div>
                        <p class="jp-testimonial-quote">"{{ t.content }}"</p>
                        <div class="jp-testimonial-author">
                            <div
                                class="jp-testimonial-avatar"
                                :style="{ backgroundColor: avatarBg(t.color) }"
                            >
                                {{ t.initials }}
                            </div>
                            <div>
                                <div class="jp-testimonial-name">
                                    {{ t.name }}
                                </div>
                                <div class="jp-testimonial-meta">
                                    {{ t.role }}
                                </div>
                            </div>
                        </div>
                    </article>
                </div>

                <!-- Rating & Stats Bar -->
                <div
                    v-if="
                        testimonial?.rating_score || testimonial?.stats?.length
                    "
                    class="jp-testimonial-stats-bar mt-5"
                >
                    <div
                        v-if="testimonial?.rating_score"
                        class="jp-testimonial-stats-rating"
                    >
                        <span class="jp-testimonial-stats-score">{{
                            testimonial.rating_score
                        }}</span>
                        <div class="jp-rating-stars" style="font-size: 0.8rem">
                            <i
                                v-for="n in 5"
                                :key="n"
                                class="fa-solid fa-star"
                            ></i>
                        </div>
                        <span
                            v-if="testimonial?.rating_count_text"
                            class="jp-testimonial-stats-count"
                            >{{ testimonial.rating_count_text }}</span
                        >
                    </div>
                    <div
                        v-if="
                            testimonial?.rating_score &&
                            testimonial?.stats?.length
                        "
                        class="jp-testimonial-stats-divider"
                    ></div>
                    <div
                        v-if="testimonial?.stats?.length"
                        class="jp-testimonial-stats-grid"
                    >
                        <div
                            v-for="(s, i) in testimonial.stats"
                            :key="i"
                            class="jp-testimonial-stats-item"
                        >
                            <span class="jp-testimonial-stats-value">{{
                                s.value
                            }}</span>
                            <span class="jp-testimonial-stats-label">{{
                                s.label
                            }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ══════════════════════════════════════
             ARTIKEL TERBARU
        ══════════════════════════════════════ -->
        <section class="jp-section-surface" aria-labelledby="jpBlogTitle">
            <div class="jp-container">
                <div class="jp-section-header">
                    <div class="jp-section-header-left">
                        <div class="jp-section-label">Tips &amp; Panduan</div>
                        <h2 class="jp-section-title" id="jpBlogTitle">
                            Artikel <span class="accent">Terbaru</span>
                        </h2>
                    </div>
                    <div class="jp-section-header-right">
                        <Link href="/blog" class="jp-see-all"
                            >Semua Artikel
                            <i class="fa-solid fa-arrow-right"></i
                        ></Link>
                    </div>
                </div>
                <div class="jp-blog-grid" role="list">
                    <template v-if="latestPosts && latestPosts.length">
                        <article
                            v-for="post in latestPosts"
                            :key="post.slug"
                            class="jp-blog-card"
                            role="listitem"
                        >
                            <div class="jp-blog-card-img">
                                <Link :href="`/blog/${post.slug}`">
                                    <img
                                        :src="
                                            post.featured_image ??
                                            '/images/default-blog.jpg'
                                        "
                                        :alt="post.title"
                                        loading="lazy"
                                    />
                                </Link>
                            </div>
                            <div class="jp-blog-card-body">
                                <Link
                                    v-if="post.category_slug"
                                    :href="`/blog?cat=${post.category_slug}`"
                                    class="jp-blog-cat"
                                    >{{ post.category }}</Link
                                >
                                <span v-else class="jp-blog-cat">Umum</span>
                                <h3 class="jp-blog-title">
                                    <Link :href="`/blog/${post.slug}`">{{
                                        post.title
                                    }}</Link>
                                </h3>
                                <p class="jp-blog-excerpt">
                                    {{ post.excerpt }}
                                </p>
                                <div class="jp-blog-meta">
                                    <span
                                        ><i class="fa-regular fa-calendar"></i>
                                        {{ post.published_at }}</span
                                    >
                                    <span
                                        ><i class="fa-regular fa-clock"></i>
                                        {{ post.reading_time }} mnt baca</span
                                    >
                                    <Link
                                        :href="`/blog/${post.slug}`"
                                        class="jp-blog-read-more ms-auto"
                                        >Baca
                                        <i class="fa-solid fa-arrow-right"></i
                                    ></Link>
                                </div>
                            </div>
                        </article>
                    </template>
                    <p v-else class="text-muted">
                        Belum ada artikel yang dipublikasikan.
                    </p>
                </div>
            </div>
        </section>

        <!-- ══════════════════════════════════════
             NEWSLETTER
        ══════════════════════════════════════ -->
        <section class="jp-newsletter" aria-labelledby="jpNewsletterTitle">
            <div class="jp-container">
                <div class="jp-newsletter-inner">
                    <div class="jp-newsletter-text">
                        <div class="jp-newsletter-label">
                            <i class="fa-solid fa-envelope-open-text"></i>
                            Newsletter Jaya PC
                        </div>
                        <h2 class="jp-newsletter-title" id="jpNewsletterTitle">
                            Dapatkan Info Promo &amp;<br />Stok Terbaru!
                        </h2>
                        <p class="jp-newsletter-desc">
                            Subscribe dan jadilah yang pertama tahu saat ada
                            flash sale, produk baru, dan tips PC gaming
                            eksklusif.
                        </p>
                    </div>
                    <div class="jp-newsletter-form">
                        <div
                            v-if="newsletterMsg === 'success'"
                            style="
                                background: #d1fae5;
                                color: #065f46;
                                padding: 0.75rem 1rem;
                                border-radius: var(--jp-radius-lg);
                                margin-bottom: 1rem;
                            "
                        >
                            <i class="fa-solid fa-check-circle"></i> Berhasil!
                            Terima kasih sudah subscribe.
                        </div>
                        <div
                            v-if="newsletterMsg === 'error'"
                            style="
                                background: #fee2e2;
                                color: #991b1b;
                                padding: 0.75rem 1rem;
                                border-radius: var(--jp-radius-lg);
                                margin-bottom: 1rem;
                            "
                        >
                            <i class="fa-solid fa-exclamation-circle"></i> Email
                            tidak valid. Coba lagi.
                        </div>
                        <div class="jp-newsletter-input-wrap">
                            <input
                                v-model="newsletterEmail"
                                type="email"
                                class="jp-newsletter-input"
                                placeholder="Masukkan email kamu..."
                                autocomplete="email"
                                @keydown.enter="submitNewsletter"
                            />
                            <button
                                class="jp-btn jp-btn-accent"
                                type="button"
                                @click="submitNewsletter"
                            >
                                Subscribe
                            </button>
                        </div>
                        <p class="jp-newsletter-note">
                            Dengan subscribe, kamu setuju dengan
                            <a href="/kebijakan/kebijakan-privasi">Kebijakan Privasi</a> kami. Unsubscribe
                            kapan saja.
                        </p>
                    </div>
                </div>
            </div>
        </section>
    </LandingLayout>

    <AddToCartModal :product="modalProduct" @close="modalProduct = null" />
</template>

<style>
.jp-category-slider {
    padding: 4px 40px;
}
.jp-category-slider .jp-category-card {
    min-height: 160px;
    justify-content: flex-start;
}
.jp-category-slider .jp-category-card-name {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    min-height: 2.4em;
}
.jp-category-slider .swiper-button-next,
.jp-category-slider .swiper-button-prev {
    width: 32px !important;
    height: 32px !important;
    margin-top: -16px !important;
    border-radius: 50%;
    background: var(--jp-white);
    box-shadow: var(--jp-shadow-md);
    color: var(--jp-primary);
}
.jp-category-slider .swiper-button-next svg,
.jp-category-slider .swiper-button-prev svg {
    display: none;
}
.jp-category-slider .swiper-button-next::after,
.jp-category-slider .swiper-button-prev::after {
    font-family: 'Font Awesome 6 Free';
    font-weight: 900;
    font-size: 13px;
    line-height: 1;
}
.jp-category-slider .swiper-button-next::after {
    content: '\f054';
}
.jp-category-slider .swiper-button-prev::after {
    content: '\f053';
}
.jp-category-slider .swiper-button-disabled {
    display: none !important;
}

@media (max-width: 767px) {
    .jp-category-slider {
        padding: 4px 12px;
    }
    .jp-category-slider .jp-category-card {
        min-height: auto;
        aspect-ratio: 1 / 1;
        justify-content: center;
        padding: 8px 4px;
    }
    .jp-category-slider .jp-category-card-img {
        width: 32px !important;
        height: 32px !important;
    }
    /* 9px terlalu kecil untuk dibaca sambil jalan, dan label ini juga target
       sentuh. Aturan ini menang atas mobile.css karena spesifisitasnya lebih
       tinggi (dua kelas), jadi angkanya harus diubah di sini. */
    .jp-category-slider .jp-category-card-name {
        font-size: 12px;
        min-height: auto;
        line-height: 1.2;
        margin-top: 2px;
    }
    .jp-category-slider .swiper-button-next,
    .jp-category-slider .swiper-button-prev {
        display: none !important;
    }
}
</style>
