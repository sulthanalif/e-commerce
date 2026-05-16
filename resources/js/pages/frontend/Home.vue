<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import LandingLayout from '@/layouts/LandingLayout.vue'
import { useCart } from '@/composables/useCart'
import { useWishlist } from '@/composables/useWishlist'

// ─── Props from LandingPageController ────────────────────────
const props = defineProps<{
    header?: {
        jumbotron?: {
            title: string; title_accent?: string
            sub_title: string; label_icon?: string
            description: string; image: string | null
            button: { text: string; link: string; icon?: string }
            button2?: { text: string; link: string; icon?: string; is_wa?: boolean }
        }[]
    }
    categories?: {
        id: number; name: string; slug: string; icon: string
        children?: { id: number; name: string; slug: string; icon: string; description?: string }[]
    }[]
    whyChoose?: {
        subtitle?: string; title?: string; description?: string
        features?: { icon: string; title: string; description: string }[]
    }
    testimonial?: {
        subtitle?: string; title?: string
        list?: { stars: number; content: string; name: string; role: string; initials: string; color: string }[]
        stats?: { label: string; value: string }[]
    }
    partnerBrand?: {
        brand_name: string; brand_slug: string
        products: {
            id: number; name: string; image: string; min_price: number
            discount_type?: string | null; discount_value?: number | null; discounted_price?: number | null
        }[]
        banner_badge?: string | null
        banner_title?: string | null
        banner_subtitle?: string | null
        banner_cta_text?: string | null
        banner_cta_link?: string | null
        banner_image?: string | null
        banner_bg_from?: string | null
        banner_bg_to?: string | null
    } | null
    featured?: { subtitle?: string; title?: string }
    featured_products?: {
        id: number; name: string; slug: string; category: string; image: string
        min_price: number
        discount_type?: 'percentage' | 'fixed' | null
        discount_value?: number | null
        discounted_price?: number | null
    }[]
}>()

const { addItem: addToCart } = useCart()
const { toggleItem: toggleWishlist, isInWishlist } = useWishlist()

// ─── Hero Carousel ────────────────────────────────────────────
const defaultSlides = [
    { image: 'https://jayapc.com/wp-content/uploads/2025/05/gajian-sale-up-to-50.png', alt: 'Gajian Sale', label: 'Promo Eksklusif Jaya PC', labelIcon: 'fa-solid fa-bolt', title: 'Gajian', titleAccent: 'Sale 50%', desc: 'Komponen pilihan dengan diskon besar. GPU, CPU, RAM, SSD, dan pre-built PC — stok terbatas!', cta1: { href: '/shop?filter=sale', icon: 'fa-solid fa-bag-shopping', text: 'Belanja Sekarang' }, cta2: { href: '/pc-builder', text: 'Rakit PC', outline: true } },
    { image: 'https://images.unsplash.com/photo-1587202372775-e229f172b9d7?w=1400&q=80&auto=format&fit=crop', alt: 'Rakit PC Impianmu', label: 'PC Configurator', labelIcon: 'fa-solid fa-screwdriver-wrench', title: 'Rakit PC', titleAccent: 'Impianmu', desc: 'Pilih budget dan kebutuhan, kami carikan rekomendasi komponen terbaik dengan harga kompetitif.', cta1: { href: '/pc-builder', icon: 'fa-solid fa-screwdriver-wrench', text: 'Mulai Konfigurasi' }, cta2: { href: 'https://wa.me/6281280097479', icon: 'fa-brands fa-whatsapp', text: 'Tanya via WA', wa: true } },
    { image: 'https://images.unsplash.com/photo-1593642632559-0c6d3fc62b89?w=1400&q=80&auto=format&fit=crop', alt: 'PC Office Workstation', label: 'PC Office & Workstation', labelIcon: 'fa-solid fa-briefcase', title: 'Produktivitas', titleAccent: 'Tanpa Batas', desc: 'PC office dan workstation profesional untuk kerja, rendering, dan desain. Garansi resmi, rakit gratis.', cta1: { href: '/shop?cat=workstation', icon: 'fa-solid fa-desktop', text: 'Lihat Koleksi' } },
]

const slides = computed(() => {
    if (props.header?.jumbotron?.length) {
        return props.header.jumbotron.map(j => ({
            image:       j.image ? `/storage/${j.image}` : 'https://images.unsplash.com/photo-1587202372775-e229f172b9d7?w=1400&q=80',
            alt:         j.title,
            label:       j.sub_title,
            labelIcon:   j.label_icon || 'fa-solid fa-bolt',
            title:       j.title,
            titleAccent: j.title_accent || '',
            desc:        j.description,
            cta1: {
                href: j.button?.link || '/shop',
                icon: j.button?.icon || 'fa-solid fa-bag-shopping',
                text: j.button?.text || 'Lihat Produk',
            },
            cta2: j.button2?.text ? {
                href:    j.button2.link || '/shop',
                icon:    j.button2.icon || '',
                text:    j.button2.text,
                wa:      j.button2.is_wa || false,
                outline: !j.button2.is_wa,
            } : null,
        }))
    }
    return defaultSlides
})

const currentSlide = ref(0)
const activeSlide = ref(0)
let autoplayTimer: ReturnType<typeof setInterval> | null = null

const activateSlide = (idx: number) => {
    requestAnimationFrame(() => requestAnimationFrame(() => { activeSlide.value = idx }))
}
const goToSlide = (i: number) => { currentSlide.value = i; activateSlide(i) }
const prevSlide = () => { currentSlide.value = (currentSlide.value - 1 + slides.value.length) % slides.value.length; activateSlide(currentSlide.value) }
const nextSlide = () => { currentSlide.value = (currentSlide.value + 1) % slides.value.length; activateSlide(currentSlide.value) }
const startAutoplay = () => { autoplayTimer = setInterval(nextSlide, 5000) }
const stopAutoplay = () => { if (autoplayTimer) clearInterval(autoplayTimer) }

// ─── Featured Products Tabs ───────────────────────────────────
const activeTab = ref('gpu')
const tabs = [
    { id: 'gpu', icon: 'fa-solid fa-microchip', label: 'GPU' },
    { id: 'cpu', icon: 'fa-solid fa-cpu', label: 'Processor' },
    { id: 'ram', icon: 'fa-solid fa-memory', label: 'RAM' },
    { id: 'storage', icon: 'fa-solid fa-hard-drive', label: 'Storage' },
    { id: 'prebuilt', icon: 'fa-solid fa-desktop', label: 'Pre-Built' },
    { id: 'sale', icon: 'fa-solid fa-fire', label: 'On Sale', danger: true },
]
type Product = { id: string; name: string; brand: string; price: number; originalPrice?: number; image: string; specs: string[]; badge?: { class: string; label: string }; rating: number; reviews: number }
const products: Record<string, Product[]> = {
    gpu: [
        { id: 'rtx4090', name: 'RTX 4090 24GB GDDR6X', brand: 'NVIDIA GeForce', price: 22500000, image: 'https://images.unsplash.com/photo-1622473590773-f588134b6ce7?w=400&q=80', specs: ['24GB GDDR6X', '16384 Cores', 'PCIe 4.0'], badge: { class: 'jp-badge-flagship', label: 'Flagship' }, rating: 4.9, reviews: 89 },
        { id: 'rtx4070ti', name: 'RTX 4070 Ti Super 16GB', brand: 'NVIDIA GeForce', price: 11500000, originalPrice: 12500000, image: 'https://images.unsplash.com/photo-1587202372775-e229f172b9d7?w=400&q=80', specs: ['16GB GDDR6X', '8448 Cores', 'PCIe 4.0'], badge: { class: 'jp-badge-sale', label: 'DISKON 8%' }, rating: 4.8, reviews: 127 },
        { id: 'rx7900xtx', name: 'Radeon RX 7900 XTX 24GB', brand: 'AMD Radeon', price: 14200000, image: 'https://images.unsplash.com/photo-1555617981-dac3880eac6e?w=400&q=80', specs: ['24GB GDDR6', '6144 Cores', 'PCIe 4.0'], rating: 4.6, reviews: 62 },
        { id: 'rtx4060ti', name: 'RTX 4060 Ti 16GB GDDR6', brand: 'NVIDIA GeForce', price: 6800000, image: 'https://images.unsplash.com/photo-1591488320449-011701bb6704?w=400&q=80', specs: ['16GB GDDR6', '4352 Cores', 'PCIe 4.0'], badge: { class: 'jp-badge-new', label: 'Terbaru' }, rating: 4.7, reviews: 215 },
    ],
    cpu: [
        { id: 'ryzen9-9950x', name: 'Ryzen 9 9950X (Zen 5)', brand: 'AMD', price: 12500000, image: 'https://images.unsplash.com/photo-1555617981-dac3880eac6e?w=400&q=80', specs: ['16 Core/32T', 'AM5 Socket', '5.7GHz Max'], badge: { class: 'jp-badge-new', label: 'Terbaru' }, rating: 4.9, reviews: 43 },
        { id: 'i9-14900k', name: 'Core i9-14900K', brand: 'Intel', price: 8200000, originalPrice: 9500000, image: 'https://images.unsplash.com/photo-1591488320449-011701bb6704?w=400&q=80', specs: ['24 Core', 'LGA1700', '6.0GHz Boost'], badge: { class: 'jp-badge-sale', label: 'DISKON 14%' }, rating: 4.8, reviews: 98 },
        { id: 'ryzen7-7800x3d', name: 'Ryzen 7 7800X3D', brand: 'AMD', price: 5900000, image: 'https://images.unsplash.com/photo-1587202372775-e229f172b9d7?w=400&q=80', specs: ['8 Core/16T', 'AM5', '5.0GHz Max'], badge: { class: 'jp-badge-hot', label: 'Best Seller' }, rating: 5.0, reviews: 312 },
        { id: 'i7-14700k', name: 'Core i7-14700K', brand: 'Intel', price: 5200000, image: 'https://images.unsplash.com/photo-1593640495253-23196b27a87f?w=400&q=80', specs: ['20 Core', 'LGA1700', '5.6GHz Boost'], rating: 4.7, reviews: 156 },
    ],
    ram: [
        { id: 'gskill-ddr5-32', name: 'G.Skill Trident Z5 RGB DDR5-6000 32GB', brand: 'G.Skill', price: 1850000, image: 'https://images.unsplash.com/photo-1562976540-1502c2145186?w=400&q=80', specs: ['32GB (2x16GB)', 'DDR5-6000', 'CL36'], badge: { class: 'jp-badge-hot', label: 'Best Seller' }, rating: 4.9, reviews: 234 },
        { id: 'corsair-ddr5-64', name: 'Corsair Dominator Titanium DDR5-6400 64GB', brand: 'Corsair', price: 4200000, image: 'https://images.unsplash.com/photo-1562976540-1502c2145186?w=400&q=80', specs: ['64GB (2x32GB)', 'DDR5-6400', 'CL32'], badge: { class: 'jp-badge-flagship', label: 'Flagship' }, rating: 4.8, reviews: 87 },
        { id: 'kingston-ddr4-16', name: 'Kingston FURY Beast DDR4-3200 16GB', brand: 'Kingston', price: 580000, originalPrice: 680000, image: 'https://images.unsplash.com/photo-1562976540-1502c2145186?w=400&q=80', specs: ['16GB (2x8GB)', 'DDR4-3200', 'CL16'], badge: { class: 'jp-badge-sale', label: 'DISKON 15%' }, rating: 4.7, reviews: 445 },
        { id: 'gskill-ddr5-16', name: 'G.Skill Ripjaws S5 DDR5-5600 16GB', brand: 'G.Skill', price: 780000, image: 'https://images.unsplash.com/photo-1562976540-1502c2145186?w=400&q=80', specs: ['16GB (2x8GB)', 'DDR5-5600', 'CL28'], badge: { class: 'jp-badge-new', label: 'Terbaru' }, rating: 4.6, reviews: 123 },
    ],
    storage: [
        { id: 'samsung-990pro-2tb', name: 'Samsung 990 Pro 2TB NVMe PCIe 4.0', brand: 'Samsung', price: 2100000, image: 'https://images.unsplash.com/photo-1531492746076-161ca9bcad58?w=400&q=80', specs: ['2TB', 'PCIe 4.0 NVMe', '7450MB/s Read'], badge: { class: 'jp-badge-hot', label: 'Best Seller' }, rating: 4.9, reviews: 512 },
        { id: 'wd-sn850x-2tb', name: 'WD Black SN850X 2TB NVMe', brand: 'Western Digital', price: 1950000, image: 'https://images.unsplash.com/photo-1531492746076-161ca9bcad58?w=400&q=80', specs: ['2TB', 'PCIe 4.0', '7300MB/s Read'], rating: 4.8, reviews: 289 },
        { id: 'seagate-8tb', name: 'Seagate Barracuda Pro 8TB HDD', brand: 'Seagate', price: 2450000, originalPrice: 2800000, image: 'https://images.unsplash.com/photo-1531492746076-161ca9bcad58?w=400&q=80', specs: ['8TB', 'SATA III', '7200 RPM'], badge: { class: 'jp-badge-sale', label: 'DISKON 13%' }, rating: 4.5, reviews: 178 },
        { id: 'kingston-nv3-1tb', name: 'Kingston NV3 1TB NVMe M.2', brand: 'Kingston', price: 620000, image: 'https://images.unsplash.com/photo-1531492746076-161ca9bcad58?w=400&q=80', specs: ['1TB', 'PCIe 4.0', '6000MB/s Read'], badge: { class: 'jp-badge-new', label: 'Terbaru' }, rating: 4.6, reviews: 94 },
    ],
    prebuilt: [
        { id: 'gaming-ultra', name: 'Gaming Point Ultra — RTX 4090 Build', brand: 'Jaya PC', price: 65000000, image: 'https://images.unsplash.com/photo-1587202372775-e229f172b9d7?w=400&q=80', specs: ['RTX 4090', 'Ryzen 9 7950X', '64GB DDR5'], badge: { class: 'jp-badge-flagship', label: 'Flagship' }, rating: 5.0, reviews: 28 },
        { id: 'gaming-pro', name: 'Gaming Point Pro — RTX 4070 Ti', brand: 'Jaya PC', price: 28500000, image: 'https://images.unsplash.com/photo-1593642632559-0c6d3fc62b89?w=400&q=80', specs: ['RTX 4070 Ti Super', 'Ryzen 7 7800X3D', '32GB DDR5'], badge: { class: 'jp-badge-hot', label: 'Best Seller' }, rating: 4.9, reviews: 65 },
        { id: 'office-starter', name: 'PC Office Starter — Full Set', brand: 'Jaya PC', price: 5800000, image: 'https://images.unsplash.com/photo-1593642632559-0c6d3fc62b89?w=400&q=80', specs: ['Intel i5-12400', '16GB DDR4', '512GB SSD'], badge: { class: 'jp-badge-new', label: 'Terbaru' }, rating: 4.7, reviews: 142 },
        { id: 'aio-ryzen5', name: 'All-in-One PC Ryzen 5 — 24 Inch', brand: 'Jaya PC', price: 9200000, originalPrice: 10500000, image: 'https://images.unsplash.com/photo-1593642632559-0c6d3fc62b89?w=400&q=80', specs: ['Ryzen 5 5600G', '16GB DDR4', '512GB SSD'], badge: { class: 'jp-badge-sale', label: 'DISKON 12%' }, rating: 4.6, reviews: 89 },
    ],
    sale: [
        { id: 'rtx4070ti', name: 'RTX 4070 Ti Super 16GB', brand: 'NVIDIA GeForce', price: 11500000, originalPrice: 12500000, image: 'https://images.unsplash.com/photo-1587202372775-e229f172b9d7?w=400&q=80', specs: ['16GB GDDR6X', '8448 Cores', 'PCIe 4.0'], badge: { class: 'jp-badge-sale', label: 'DISKON 8%' }, rating: 4.8, reviews: 127 },
        { id: 'kingston-ddr4-16', name: 'Kingston FURY Beast DDR4-3200 16GB', brand: 'Kingston', price: 580000, originalPrice: 680000, image: 'https://images.unsplash.com/photo-1562976540-1502c2145186?w=400&q=80', specs: ['16GB', 'DDR4-3200', 'CL16'], badge: { class: 'jp-badge-sale', label: 'DISKON 15%' }, rating: 4.7, reviews: 445 },
        { id: 'seagate-8tb', name: 'Seagate Barracuda Pro 8TB HDD', brand: 'Seagate', price: 2450000, originalPrice: 2800000, image: 'https://images.unsplash.com/photo-1531492746076-161ca9bcad58?w=400&q=80', specs: ['8TB', 'SATA III', '7200 RPM'], badge: { class: 'jp-badge-sale', label: 'DISKON 13%' }, rating: 4.5, reviews: 178 },
        { id: 'aio-ryzen5', name: 'All-in-One PC Ryzen 5 — 24 Inch', brand: 'Jaya PC', price: 9200000, originalPrice: 10500000, image: 'https://images.unsplash.com/photo-1593642632559-0c6d3fc62b89?w=400&q=80', specs: ['Ryzen 5 5600G', '16GB DDR4', '512GB SSD'], badge: { class: 'jp-badge-sale', label: 'DISKON 12%' }, rating: 4.6, reviews: 89 },
    ],
}

// ─── ASUS ROG Products ────────────────────────────────────────
const rogProducts: Product[] = [
    { id: 'rog-strix-x670e', name: 'ROG STRIX X670E-E Gaming WiFi', brand: 'ASUS ROG', price: 5800000, image: 'https://images.unsplash.com/photo-1591488320449-011701bb6704?w=400&q=80', specs: ['Socket AM5', 'DDR5', 'PCIe 5.0', 'WiFi 6E'], badge: { class: 'jp-badge-new', label: 'Terbaru' }, rating: 4.8, reviews: 20 },
    { id: 'rog-rtx4080-super', name: 'ROG STRIX RTX 4080 Super 16GB OC', brand: 'ASUS ROG', price: 14500000, originalPrice: 15800000, image: 'https://images.unsplash.com/photo-1622473590773-f588134b6ce7?w=400&q=80', specs: ['16GB GDDR6X', '10240 Cores', 'PCIe 4.0'], badge: { class: 'jp-badge-hot', label: 'Best Seller' }, rating: 4.9, reviews: 54 },
    { id: 'rog-crosshair-x670e', name: 'ROG Crosshair X670E Hero WiFi', brand: 'ASUS ROG', price: 7200000, image: 'https://images.unsplash.com/photo-1587202372775-e229f172b9d7?w=400&q=80', specs: ['Socket AM5', 'DDR5 x16', 'Thunderbolt 4'], rating: 4.7, reviews: 19 },
    { id: 'rog-ryujin-360', name: 'ROG Ryujin III 360 ARGB AIO', brand: 'ASUS ROG', price: 2850000, image: 'https://images.unsplash.com/photo-1593640495253-23196b27a87f?w=400&q=80', specs: ['360mm Radiator', 'ARGB Fan', 'LCD Display'], badge: { class: 'jp-badge-new', label: 'Terbaru' }, rating: 4.8, reviews: 61 },
]

// ─── PC Configurator ─────────────────────────────────────────
const selectedBudget = ref('5-10jt')
const selectedKebutuhan = ref('gaming')
const budgets = [{ id: '3-5jt', label: 'Rp 3–5 Juta' }, { id: '5-10jt', label: 'Rp 5–10 Juta' }, { id: '10-20jt', label: 'Rp 10–20 Juta' }, { id: '20jt+', label: 'Rp 20 Juta+' }]
const kebutuhans = [{ id: 'gaming', icon: 'fa-solid fa-gamepad', label: 'Gaming' }, { id: 'kreator', icon: 'fa-solid fa-palette', label: 'Kreator' }, { id: 'office', icon: 'fa-solid fa-briefcase', label: 'Office' }, { id: 'workstation', icon: 'fa-solid fa-server', label: 'Workstation' }]

// ─── Category icon mapping (Lucide → FontAwesome) ────────────
const catIconMap: Record<string, string> = {
    Gpu: 'fa-solid fa-microchip', Cpu: 'fa-solid fa-cpu',
    CircuitBoard: 'fa-solid fa-memory', HardDrive: 'fa-solid fa-hard-drive',
    Microchip: 'fa-solid fa-server', Zap: 'fa-solid fa-bolt',
    Box: 'fa-solid fa-box', PcCase: 'fa-solid fa-desktop',
    Monitor: 'fa-solid fa-desktop', BoxSelect: 'fa-solid fa-cube',
    Tv: 'fa-solid fa-tv', Keyboard: 'fa-solid fa-keyboard',
    Wifi: 'fa-solid fa-wifi', Camera: 'fa-solid fa-camera',
    FileCode: 'fa-solid fa-file-code', Database: 'fa-solid fa-database',
    Briefcase: 'fa-solid fa-briefcase',
}
const catIcon = (icon: string) => catIconMap[icon] ?? 'fa-solid fa-tag'

const fallbackCategories = [
    { id: 0, name: 'Gaming & PC Components', slug: 'gaming-pc-components', icon: 'Cpu', children: [
        { id: 1, name: 'GPU', slug: 'gpu', icon: 'Gpu', description: 'NVIDIA & AMD' },
        { id: 2, name: 'CPU', slug: 'cpu', icon: 'Cpu', description: 'Intel & AMD' },
        { id: 3, name: 'RAM', slug: 'ram', icon: 'CircuitBoard', description: 'DDR4 & DDR5' },
        { id: 4, name: 'Storage', slug: 'storage', icon: 'HardDrive', description: 'SSD & HDD' },
        { id: 5, name: 'Mobo', slug: 'mobo', icon: 'Microchip', description: 'AM5 & LGA' },
        { id: 6, name: 'PSU', slug: 'psu', icon: 'Zap', description: 'Gold/Plat' },
        { id: 7, name: 'PC Case', slug: 'pc-case', icon: 'Box', description: 'ATX & ITX' },
        { id: 8, name: 'Pre-Built', slug: 'pre-built', icon: 'PcCase', description: 'Siap pakai' },
    ]},
    { id: 0, name: 'Office & Produktivitas', slug: 'office-produktivitas', icon: 'Briefcase', children: [
        { id: 9,  name: 'PC AIO',      slug: 'pc-aio',      icon: 'Monitor',   description: 'All-in-One' },
        { id: 10, name: 'Mini PC',     slug: 'mini-pc',     icon: 'BoxSelect', description: 'Compact' },
        { id: 11, name: 'Monitor',     slug: 'monitor',     icon: 'Tv',        description: 'IPS & VA' },
        { id: 12, name: 'Keyboard',    slug: 'keyboard',    icon: 'Keyboard',  description: 'Office' },
        { id: 13, name: 'Networking',  slug: 'networking',  icon: 'Wifi',      description: 'Router' },
        { id: 14, name: 'CCTV',        slug: 'cctv',        icon: 'Camera',    description: 'Indoor & Out' },
        { id: 15, name: 'Software',    slug: 'software',    icon: 'FileCode',  description: 'Lisensi' },
        { id: 16, name: 'Enclosure',   slug: 'enclosure',   icon: 'Database',  description: 'HDD & SSD' },
    ]},
]
const categoryGroups = computed(() =>
    props.categories?.length ? props.categories : fallbackCategories
)
const catColors = ['var(--jp-primary)', '#2563EB']

// ─── Why Choose Us ───────────────────────────────────────────
const mapIcon = (icon: string) => {
    if (icon.startsWith('fa-')) return icon
    const m: Record<string, string> = {
        ShieldCheck: 'fa-solid fa-shield-halved', TruckFast: 'fa-solid fa-truck-fast',
        Headset: 'fa-solid fa-headset', CreditCard: 'fa-solid fa-credit-card',
        Certificate: 'fa-solid fa-certificate', Wrench: 'fa-solid fa-screwdriver-wrench',
        Users: 'fa-solid fa-users', RefreshCw: 'fa-solid fa-rotate',
        Store: 'fa-solid fa-store', Star: 'fa-solid fa-star',
    }
    return m[icon] ?? 'fa-solid fa-check'
}
const whyFeatures = computed(() => {
    if (props.whyChoose?.features?.length) {
        return props.whyChoose.features.map(f => ({ icon: mapIcon(f.icon), title: f.title, desc: f.description }))
    }
    return [
        { icon: 'fa-solid fa-shield-halved', title: 'Garansi Resmi Distributor', desc: 'Semua produk dari distributor resmi. Garansi original yang bisa diklaim langsung ke service center.' },
        { icon: 'fa-solid fa-truck-fast', title: 'Pengiriman Same-Day', desc: 'Order sebelum jam 14.00 WIB, produkmu tiba hari itu juga. Area Jakarta dan sekitarnya.' },
        { icon: 'fa-solid fa-headset', title: 'Konsultasi Ahli Gratis', desc: 'Tim teknisi berpengalaman siap bantu pilih komponen yang tepat via WhatsApp.' },
        { icon: 'fa-solid fa-credit-card', title: 'Cicilan 0% Mudah', desc: 'Rakit PC impian bayar lunak. Cicilan 0% hingga 24 bulan via kartu kredit dari bank terpilih.' },
        { icon: 'fa-solid fa-certificate', title: 'Produk Original 100%', desc: 'Hanya menjual produk original bukan KW. Setiap produk dilengkapi kartu garansi resmi.' },
        { icon: 'fa-solid fa-screwdriver-wrench', title: 'Rakit PC Gratis', desc: 'Beli komponen di Jaya PC, kami rakit gratis. Teknisi terlatih merakit dengan standar profesional.' },
        { icon: 'fa-solid fa-users', title: '5.000+ Pelanggan Puas', desc: 'Rating 4.9 bintang dari ribuan pelanggan yang telah mempercayakan kebutuhan PC mereka ke Jaya PC.' },
        { icon: 'fa-solid fa-rotate', title: 'Stok Update Harian', desc: 'Stok diperbarui setiap hari. Produk terbaru selalu tersedia di Jaya PC.' },
    ]
})

// ─── Testimonials ─────────────────────────────────────────────
const testimonialList = computed(() => {
    if (props.testimonial?.list?.length) return props.testimonial.list
    return [
        { initials: 'AS', name: 'Andi Surya', role: 'Jakarta Selatan', content: 'Beli RTX 4070 Ti Super di Jaya PC. Harganya paling kompetitif, produk 100% original, dan dikirim same-day ke Jakarta Selatan. Sudah 3x beli di sini dan selalu memuaskan!', stars: 5, color: '' },
        { initials: 'BR', name: 'Budi Raharjo', role: 'Depok, Jawa Barat', content: 'Konsultasi dulu via WhatsApp sebelum beli. CS-nya sabar banget njelasin perbedaan tiap CPU. Akhirnya ambil Ryzen 7 7800X3D dan hasilnya luar biasa untuk gaming!', stars: 5, color: '' },
        { initials: 'CM', name: 'Cindy Maharani', role: 'Tangerang Selatan', content: 'Beli PC AIO untuk kantor — proses cepat, tim rakit profesional, garansi resmi. PC sampai dalam kondisi perfect. Sudah order 5 unit dan pasti balik lagi!', stars: 5, color: '' },
        { initials: 'DP', name: 'Doni Pratama', role: 'Bekasi, Jawa Barat', content: 'Ikut Gajian Sale dan dapat RTX 3080 dengan harga sangat terjangkau. Produk original, packaging aman, garansi resmi. Jaya PC memang juara untuk urusan promo gaming!', stars: 5, color: '' },
        { initials: 'EW', name: 'Eka Wijaya', role: 'Jakarta Barat', content: 'Gaming Point rakitan Jaya PC sudah saya pakai 8 bulan tanpa masalah. Pilihan komponen tepat, kabel management rapi, performa stabil. Worth every rupiah!', stars: 5, color: '' },
        { initials: 'FN', name: 'Fajar Nugroho', role: 'Bogor, Jawa Barat', content: 'Mau upgrade CPU tapi bingung antara AMD atau Intel. Tanya CS Jaya PC, langsung dikasih perbandingan detail dan rekomendasi sesuai budget. Service-nya top!', stars: 5, color: '' },
    ]
})

// ─── Newsletter ───────────────────────────────────────────────
const newsletterEmail = ref('')
const newsletterMsg = ref('')
const submitNewsletter = () => {
    if (!newsletterEmail.value || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(newsletterEmail.value)) { newsletterMsg.value = 'error'; return }
    newsletterMsg.value = 'success'
    newsletterEmail.value = ''
    setTimeout(() => { newsletterMsg.value = '' }, 5000)
}

// ─── Helpers ─────────────────────────────────────────────────
const fmt = (p: number) => 'Rp ' + p.toLocaleString('id-ID')
const stars = (r: number) => ({ full: Math.floor(r), half: r % 1 >= 0.5, empty: 5 - Math.floor(r) - (r % 1 >= 0.5 ? 1 : 0) })

onMounted(() => { activateSlide(0); startAutoplay() })
onUnmounted(() => stopAutoplay())
</script>

<template>
    <Head title="Jaya PC — Toko Komputer & Komponen PC Gaming Terpercaya" />

    <LandingLayout>

        <!-- ══════════════════════════════════════
             HERO CAROUSEL
        ══════════════════════════════════════ -->
        <section class="jp-hero" aria-label="Banner utama">
            <div class="jp-hero-carousel" @mouseenter="stopAutoplay" @mouseleave="startAutoplay">

                <div v-for="(slide, idx) in slides" :key="idx"
                     :class="['jp-hero-slide', { active: activeSlide === idx }]"
                     :style="{ display: currentSlide === idx ? 'block' : 'none' }">
                    <div class="jp-hero-slide-bg">
                        <img :src="slide.image" :alt="slide.alt" width="1920" height="600" :loading="idx === 0 ? 'eager' : 'lazy'">
                    </div>
                    <div class="jp-hero-slide-overlay" aria-hidden="true"></div>
                    <div class="jp-container jp-overlay-content">
                        <div class="jp-hero-content">
                            <div class="jp-hero-label">
                                <i :class="slide.labelIcon" aria-hidden="true"></i> {{ slide.label }}
                            </div>
                            <h1 class="jp-hero-title">{{ slide.title }}<br><span class="highlight">{{ slide.titleAccent }}</span></h1>
                            <p class="jp-hero-desc">{{ slide.desc }}</p>
                            <div class="jp-hero-actions">
                                <a :href="slide.cta1.href" :class="['jp-btn jp-btn-lg', slide.cta1.icon?.includes('whatsapp') ? 'jp-btn-wa' : 'jp-btn-accent']">
                                    <i v-if="slide.cta1.icon" :class="slide.cta1.icon" aria-hidden="true"></i>
                                    {{ slide.cta1.text }}
                                </a>
                                <a v-if="slide.cta2" :href="slide.cta2.href"
                                   :class="['jp-btn jp-btn-lg', slide.cta2.wa ? 'jp-btn-wa' : 'jp-btn-outline-primary']"
                                   :style="!slide.cta2.wa ? 'border-color:rgba(255,255,255,0.5);color:#fff;' : ''"
                                   :target="slide.cta2.wa ? '_blank' : undefined"
                                   :rel="slide.cta2.wa ? 'noopener' : undefined">
                                    <i v-if="slide.cta2.icon" :class="slide.cta2.icon" aria-hidden="true"></i>
                                    {{ slide.cta2.text }}
                                    <i v-if="!slide.cta2.icon" class="fa-solid fa-arrow-right"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <button class="jp-hero-prev" type="button" aria-label="Slide sebelumnya" @click="prevSlide">
                    <i class="fa-solid fa-chevron-left"></i>
                </button>
                <button class="jp-hero-next" type="button" aria-label="Slide berikutnya" @click="nextSlide">
                    <i class="fa-solid fa-chevron-right"></i>
                </button>
                <div class="jp-hero-indicators" role="tablist">
                    <button v-for="(_, i) in slides" :key="i"
                            :class="['jp-hero-dot', { active: currentSlide === i }]"
                            role="tab" :aria-selected="currentSlide === i"
                            :aria-label="`Slide ${i + 1}`" @click="goToSlide(i)"></button>
                </div>
            </div>

            <!-- Stat Bar -->
            <div class="jp-hero-stats">
                <div class="jp-container">
                    <div class="jp-hero-stats-inner">
                        <div class="jp-hero-stat-item"><div class="jp-hero-stat-number">5.000+</div><div class="jp-hero-stat-label">Pelanggan Puas</div></div>
                        <div class="jp-hero-stat-item"><div class="jp-hero-stat-number">500+</div><div class="jp-hero-stat-label">Produk Tersedia</div></div>
                        <div class="jp-hero-stat-item"><div class="jp-hero-stat-number">4.9</div><div class="jp-hero-stat-label">Rating Toko</div></div>
                        <div class="jp-hero-stat-item"><div class="jp-hero-stat-number">✓ Garansi</div><div class="jp-hero-stat-label">Resmi Distributor</div></div>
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
                    <div class="jp-trust-item"><div class="jp-trust-icon"><i class="fa-solid fa-shield-halved"></i></div><div><div class="jp-trust-text-title">Garansi Resmi</div><p class="jp-trust-text-desc">Distributor terpercaya</p></div></div>
                    <div class="jp-trust-item"><div class="jp-trust-icon"><i class="fa-solid fa-truck-fast"></i></div><div><div class="jp-trust-text-title">Pengiriman Cepat</div><p class="jp-trust-text-desc">Same-day Jakarta</p></div></div>
                    <div class="jp-trust-item"><div class="jp-trust-icon"><i class="fa-brands fa-whatsapp"></i></div><div><div class="jp-trust-text-title">Konsultasi Gratis</div><p class="jp-trust-text-desc">Expert via WhatsApp</p></div></div>
                    <div class="jp-trust-item"><div class="jp-trust-icon"><i class="fa-solid fa-credit-card"></i></div><div><div class="jp-trust-text-title">Cicilan 0%</div><p class="jp-trust-text-desc">Via kartu kredit</p></div></div>
                </div>
            </div>
        </section>

        <!-- ══════════════════════════════════════
             PARTNER BRAND (dinamis dari DB)
        ══════════════════════════════════════ -->
        <section v-if="partnerBrand" class="jp-section jp-section-sm" aria-labelledby="jpBrandTitle">
            <div class="jp-container">
                <div class="jp-section-header">
                    <div class="jp-section-header-left">
                        <div class="jp-section-label"><i class="fa-solid fa-star"></i> Partner Brand</div>
                        <h2 class="jp-section-title" id="jpBrandTitle">
                            {{ partnerBrand.brand_name }} <span class="accent">Collection</span>
                        </h2>
                        <p v-if="partnerBrand.banner_subtitle" class="jp-section-desc">{{ partnerBrand.banner_subtitle }}</p>
                    </div>
                    <div class="jp-section-header-right">
                        <Link :href="`/shop?brand=${partnerBrand.brand_slug}`" class="jp-see-all">
                            Lihat Semua Produk {{ partnerBrand.brand_name }} <i class="fa-solid fa-arrow-right"></i>
                        </Link>
                    </div>
                </div>

                <!-- Banner brand -->
                <div v-if="partnerBrand.banner_title || partnerBrand.banner_badge || partnerBrand.banner_image"
                     class="jp-brand-banner"
                     :style="{
                         background: `linear-gradient(135deg, ${partnerBrand.banner_bg_from ?? '#0a0a14'} 0%, ${partnerBrand.banner_bg_to ?? '#0d1b3e'} 100%)`,
                         borderRadius: 'var(--jp-radius-2xl)',
                         padding: 'var(--jp-space-8) var(--jp-space-10)',
                         display: 'flex',
                         alignItems: 'center',
                         justifyContent: 'space-between',
                         gap: 'var(--jp-space-8)',
                         overflow: 'hidden',
                         position: 'relative',
                         marginBottom: 'var(--jp-space-8)',
                     }">
                    <div style="position:relative;z-index:2;">
                        <div v-if="partnerBrand.banner_badge"
                             class="jp-badge jp-badge-new"
                             style="margin-bottom:var(--jp-space-3);">
                            {{ partnerBrand.banner_badge }}
                        </div>
                        <h3 v-if="partnerBrand.banner_title"
                            style="font-size:var(--jp-text-3xl);font-weight:var(--jp-fw-extrabold);color:#fff;text-transform:uppercase;line-height:1.2;margin-bottom:var(--jp-space-5);white-space:pre-line;">
                            {{ partnerBrand.banner_title }}
                        </h3>
                        <Link v-if="partnerBrand.banner_cta_text"
                              :href="partnerBrand.banner_cta_link ?? `/shop?brand=${partnerBrand.brand_slug}`"
                              class="jp-btn jp-btn-accent">
                            {{ partnerBrand.banner_cta_text }} <i class="fa-solid fa-arrow-right"></i>
                        </Link>
                    </div>
                    <div v-if="partnerBrand.banner_image" style="position:relative;z-index:2;flex-shrink:0;">
                        <img :src="partnerBrand.banner_image" :alt="partnerBrand.brand_name"
                             style="height:200px;width:auto;object-fit:contain;" loading="lazy" />
                    </div>
                </div>

                <!-- Product cards -->
                <div class="jp-product-grid" role="list">
                    <div v-for="p in partnerBrand.products" :key="p.id" class="jp-product-card-wrap" role="listitem">
                        <article class="jp-product-card">
                            <div class="jp-product-card-img">
                                <Link :href="`/product/${p.id}`">
                                    <img :src="p.image" :alt="p.name" loading="lazy" width="300" height="225">
                                </Link>
                                <div v-if="p.discount_type === 'percentage' && p.discount_value" class="jp-product-card-badges">
                                    <span class="jp-badge jp-badge-sale">{{ p.discount_value }}% OFF</span>
                                </div>
                                <div v-else-if="p.discount_type === 'fixed' && p.discount_value" class="jp-product-card-badges">
                                    <span class="jp-badge jp-badge-sale">DISKON</span>
                                </div>
                                <button class="jp-product-card-wishlist"
                                        :aria-label="isInWishlist(p.id) ? 'Hapus dari wishlist' : 'Tambah ke wishlist'"
                                        @click="toggleWishlist({ id: p.id, name: p.name, price: p.discounted_price ?? p.min_price, image: p.image, brand: partnerBrand.brand_name })">
                                    <i :class="isInWishlist(p.id) ? 'fa-solid fa-heart' : 'fa-regular fa-heart'"></i>
                                </button>
                            </div>
                            <div class="jp-product-card-body">
                                <span class="jp-product-card-brand">{{ partnerBrand.brand_name }}</span>
                                <h3 class="jp-product-card-name">
                                    <Link :href="`/product/${p.id}`">{{ p.name }}</Link>
                                </h3>
                                <div class="jp-product-card-price">
                                    <template v-if="p.discounted_price != null">
                                        <div class="jp-price jp-price-sale">{{ fmt(p.discounted_price) }}</div>
                                        <div class="jp-price-original">{{ fmt(p.min_price) }}</div>
                                    </template>
                                    <template v-else>
                                        <div class="jp-price">{{ fmt(p.min_price) }}</div>
                                    </template>
                                </div>
                            </div>
                            <div class="jp-product-card-footer">
                                <button class="jp-btn-cart"
                                        @click="addToCart({ id: p.id, name: p.name, price: p.discounted_price ?? p.min_price, image: p.image, brand: partnerBrand.brand_name })">
                                    <i class="fa-solid fa-bag-shopping"></i> Beli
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
        <section class="jp-section-surface jp-section-sm" aria-labelledby="jpKategoriTitle">
            <div class="jp-container">
                <div class="jp-section-header">
                    <div class="jp-section-header-left">
                        <div class="jp-section-label">Jelajahi Produk</div>
                        <h2 class="jp-section-title" id="jpKategoriTitle">Kategori <span class="accent">Utama</span></h2>
                    </div>
                    <div class="jp-section-header-right">
                        <Link href="/shop" class="jp-see-all">Semua Produk <i class="fa-solid fa-arrow-right"></i></Link>
                    </div>
                </div>

                <template v-for="(group, gi) in categoryGroups" :key="group.id + '-' + gi">
                    <!-- Row label -->
                    <div :style="gi > 0 ? 'margin-top:var(--jp-space-8);' : ''"
                         style="display:flex;align-items:center;gap:.5rem;margin-bottom:var(--jp-space-4);">
                        <span style="width:8px;height:8px;border-radius:50%;flex-shrink:0;"
                              :style="{ background: catColors[gi] ?? 'var(--jp-primary)' }"></span>
                        <span style="font-size:var(--jp-text-xs);font-weight:var(--jp-fw-bold);text-transform:uppercase;letter-spacing:var(--jp-ls-wider);color:var(--jp-gray-500);">{{ group.name }}</span>
                    </div>

                    <!-- 8-column card grid -->
                    <div class="jp-category-grid" role="list">
                        <div v-for="child in group.children" :key="child.id" role="listitem">
                            <Link :href="`/shop?cat=${child.slug}`" class="jp-category-card"
                                  :style="gi === 1 ? 'border-color:rgba(37,99,235,.15);' : ''">
                                <div class="jp-category-card-img"
                                     style="border-radius:var(--jp-radius-lg);display:flex;align-items:center;justify-content:center;"
                                     :style="{ background: gi === 0 ? 'var(--jp-primary-subtle)' : 'rgba(37,99,235,.08)' }">
                                    <i :class="catIcon(child.icon)"
                                       style="font-size:1.4rem;"
                                       :style="{ color: catColors[gi] ?? 'var(--jp-primary)' }" aria-hidden="true"></i>
                                </div>
                                <span class="jp-category-card-name">{{ child.name }}</span>
                                <span v-if="child.description" class="jp-category-card-count">{{ child.description }}</span>
                            </Link>
                        </div>
                    </div>
                </template>
            </div>
        </section>

        <!-- ══════════════════════════════════════
             PRODUK UNGGULAN (dari Database)
        ══════════════════════════════════════ -->
        <section v-if="featured_products?.length" class="jp-section jp-section-sm" aria-labelledby="jpFeaturedDbTitle">
            <div class="jp-container">
                <div class="jp-section-header">
                    <div class="jp-section-header-left">
                        <div class="jp-section-label"><i class="fa-solid fa-star"></i> {{ featured?.subtitle ?? 'Pilihan Terbaik' }}</div>
                        <h2 class="jp-section-title" id="jpFeaturedDbTitle">
                            <span v-if="featured?.title" v-html="featured.title"></span>
                            <template v-else>Produk <span class="accent">Unggulan</span></template>
                        </h2>
                    </div>
                    <div class="jp-section-header-right">
                        <Link href="/shop" class="jp-see-all">Lihat Semua <i class="fa-solid fa-arrow-right"></i></Link>
                    </div>
                </div>

                <div class="jp-product-grid" role="list">
                    <div v-for="p in featured_products" :key="p.id" class="jp-product-card-wrap" role="listitem">
                        <article class="jp-product-card">
                            <div class="jp-product-card-img">
                                <Link :href="`/product/${p.id}`">
                                    <img :src="p.image" :alt="p.name" loading="lazy" width="300" height="225">
                                </Link>
                                <!-- Discount badge for percentage -->
                                <div v-if="p.discount_type === 'percentage' && p.discount_value" class="jp-product-card-badges">
                                    <span class="jp-badge jp-badge-sale">{{ p.discount_value }}% OFF</span>
                                </div>
                                <div v-else-if="p.discount_type === 'fixed' && p.discount_value" class="jp-product-card-badges">
                                    <span class="jp-badge jp-badge-sale">DISKON</span>
                                </div>
                                <button
                                    class="jp-product-card-wishlist"
                                    :aria-label="isInWishlist(p.id) ? 'Hapus dari wishlist' : 'Tambah ke wishlist'"
                                    @click="toggleWishlist({ id: p.id, name: p.name, price: p.discounted_price ?? p.min_price, image: p.image, brand: p.category })"
                                >
                                    <i :class="isInWishlist(p.id) ? 'fa-solid fa-heart' : 'fa-regular fa-heart'"></i>
                                </button>
                            </div>
                            <div class="jp-product-card-body">
                                <span class="jp-product-card-brand">{{ p.category }}</span>
                                <h3 class="jp-product-card-name">
                                    <Link :href="`/product/${p.id}`">{{ p.name }}</Link>
                                </h3>
                                <div class="jp-product-card-price">
                                    <!-- With discount -->
                                    <template v-if="p.discounted_price != null">
                                        <div class="jp-price jp-price-sale">{{ fmt(p.discounted_price) }}</div>
                                        <div class="jp-price-original">{{ fmt(p.min_price) }}</div>
                                    </template>
                                    <!-- No discount -->
                                    <template v-else>
                                        <div class="jp-price">{{ fmt(p.min_price) }}</div>
                                    </template>
                                </div>
                            </div>
                            <div class="jp-product-card-footer">
                                <button class="jp-btn-cart" @click="addToCart({ id: p.id, name: p.name, price: p.discounted_price ?? p.min_price, image: p.image, brand: p.category })">
                                    <i class="fa-solid fa-bag-shopping"></i> Beli
                                </button>
                            </div>
                        </article>
                    </div>
                </div>
            </div>
        </section>

        <!-- ══════════════════════════════════════
             PRODUK UNGGULAN (Tabs)
        ══════════════════════════════════════ -->
        <section class="jp-section" aria-labelledby="jpProdukTitle">
            <div class="jp-container">
                <div class="jp-section-header">
                    <div class="jp-section-header-left">
                        <div class="jp-section-label">Pilihan Editor</div>
                        <h2 class="jp-section-title" id="jpProdukTitle">Produk <span class="accent">Unggulan</span></h2>
                    </div>
                    <div class="jp-section-header-right"><Link href="/shop" class="jp-see-all">Semua Produk <i class="fa-solid fa-arrow-right"></i></Link></div>
                </div>

                <!-- Tab buttons -->
                <div class="d-flex align-items-center gap-2 flex-wrap mb-4" role="tablist">
                    <button v-for="tab in tabs" :key="tab.id"
                            :class="['jp-btn jp-btn-sm', activeTab === tab.id ? (tab.danger ? '' : 'jp-btn-primary') : (tab.danger ? '' : 'jp-btn-outline-primary')]"
                            :style="tab.danger ? `background:var(--jp-danger);color:#fff;border-color:var(--jp-danger);${activeTab !== tab.id ? 'opacity:.7;' : ''}` : ''"
                            role="tab" :aria-selected="activeTab === tab.id"
                            @click="activeTab = tab.id">
                        <i :class="tab.icon"></i> {{ tab.label }}
                    </button>
                </div>

                <!-- Product grid -->
                <div class="jp-product-grid" role="list">
                    <div v-for="p in products[activeTab]" :key="p.id" class="jp-product-card-wrap" role="listitem">
                        <article class="jp-product-card">
                            <div class="jp-product-card-img">
                                <Link :href="`/product/${p.id}`"><img :src="p.image" :alt="p.name" loading="lazy" width="300" height="225"></Link>
                                <div v-if="p.badge" class="jp-product-card-badges"><span :class="['jp-badge', p.badge.class]">{{ p.badge.label }}</span></div>
                                <button class="jp-product-card-wishlist" @click="toggleWishlist({ id: p.id, name: p.name, price: p.price, image: p.image, brand: p.brand })">
                                    <i :class="isInWishlist(p.id) ? 'fa-solid fa-heart' : 'fa-regular fa-heart'"></i>
                                </button>
                            </div>
                            <div class="jp-product-card-body">
                                <span class="jp-product-card-brand">{{ p.brand }}</span>
                                <h3 class="jp-product-card-name"><Link :href="`/product/${p.id}`">{{ p.name }}</Link></h3>
                                <div class="jp-product-card-specs"><span v-for="s in p.specs" :key="s" class="jp-spec-chip">{{ s }}</span></div>
                                <div class="jp-product-card-price">
                                    <div :class="['jp-price', { 'jp-price-sale': p.originalPrice }]">{{ fmt(p.price) }}</div>
                                    <div v-if="p.originalPrice" class="jp-price-original">{{ fmt(p.originalPrice) }}</div>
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
                                <button class="jp-btn-cart" @click="addToCart({ id: p.id, name: p.name, price: p.price, image: p.image, brand: p.brand })">
                                    <i class="fa-solid fa-bag-shopping"></i> Beli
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
                <div class="text-center mb-5">
                    <div class="jp-section-label d-inline-flex">PC Configurator</div>
                    <h2 class="jp-section-title" id="jpConfigTitle">Rakit PC <span class="accent">Impianmu</span></h2>
                    <p class="jp-section-desc mx-auto">Pilih budget dan kebutuhan, kami carikan rekomendasi komponen terbaik.</p>
                </div>
                <div class="jp-configurator-wrap">
                    <div class="jp-configurator-steps">
                        <div class="jp-config-step"><div class="jp-config-step-number">01</div><div class="jp-config-step-content"><div class="jp-config-step-title">Pilih Budget &amp; Kebutuhan</div><p class="jp-config-step-desc">Gaming, kreator konten, atau office — kami punya solusi untuk semua kebutuhan.</p></div></div>
                        <div class="jp-config-step"><div class="jp-config-step-number">02</div><div class="jp-config-step-content"><div class="jp-config-step-title">Pilih Game atau Aplikasi</div><p class="jp-config-step-desc">Sesuaikan spek PC dengan game atau software yang kamu gunakan sehari-hari.</p></div></div>
                        <div class="jp-config-step"><div class="jp-config-step-number">03</div><div class="jp-config-step-content"><div class="jp-config-step-title">Dapatkan Rekomendasi Terbaik</div><p class="jp-config-step-desc">Tim ahli kami merekomendasikan komponen terbaik dengan harga paling kompetitif.</p></div></div>
                    </div>
                    <div class="jp-configurator-widget">
                        <div class="jp-config-widget-title"><i class="fa-solid fa-wallet"></i> 1. Pilih Budget</div>
                        <div class="jp-config-options" role="group">
                            <button v-for="b in budgets" :key="b.id" :class="['jp-config-option', { active: selectedBudget === b.id }]" type="button" @click="selectedBudget = b.id">{{ b.label }}</button>
                        </div>
                        <div class="jp-config-widget-title"><i class="fa-solid fa-sliders"></i> 2. Pilih Kebutuhan</div>
                        <div class="jp-config-options" role="group">
                            <button v-for="k in kebutuhans" :key="k.id" :class="['jp-config-option', { active: selectedKebutuhan === k.id }]" type="button" @click="selectedKebutuhan = k.id">
                                <i :class="k.icon"></i> {{ k.label }}
                            </button>
                        </div>
                        <Link :href="`/pc-builder?budget=${selectedBudget}&type=${selectedKebutuhan}`" class="jp-btn jp-btn-primary jp-btn-block jp-btn-lg mt-2">
                            <i class="fa-solid fa-magnifying-glass"></i> Lihat Rekomendasi PC
                        </Link>
                        <div class="text-center mt-3">
                            <a href="https://wa.me/6281280097479" class="jp-btn jp-btn-wa jp-btn-sm" target="_blank" rel="noopener">
                                <i class="fa-brands fa-whatsapp"></i> Tanya via WA
                            </a>
                        </div>
                    </div>
                </div>
                <div class="d-flex align-items-center justify-content-center gap-4 mt-5 flex-wrap">
                    <Link href="/pc-builder" class="jp-btn jp-btn-primary jp-btn-lg"><i class="fa-solid fa-screwdriver-wrench"></i> Mulai Rakit PC</Link>
                    <a href="https://wa.me/6281280097479" class="jp-btn jp-btn-outline-primary jp-btn-lg" target="_blank" rel="noopener"><i class="fa-solid fa-headset"></i> Tanya via WA</a>
                </div>
            </div>
        </section>

        <!-- ══════════════════════════════════════
             MENGAPA JAYA PC
        ══════════════════════════════════════ -->
        <section class="jp-section-surface" aria-labelledby="jpWhyTitle">
            <div class="jp-container">
                <div class="text-center mb-5">
                    <div class="jp-section-label d-inline-flex">{{ whyChoose?.subtitle ?? 'Keunggulan Kami' }}</div>
                    <h2 class="jp-section-title" id="jpWhyTitle" v-html="whyChoose?.title ? whyChoose.title.replace(/\?/, '<span class=\'accent\'>?</span>') : 'Mengapa <span class=\'accent\'>Jaya PC?</span>'"></h2>
                    <p class="jp-section-desc mx-auto">{{ whyChoose?.description ?? 'Lebih dari 5 tahun melayani pelanggan gaming dan profesional di seluruh Indonesia.' }}</p>
                </div>
                <div class="jp-why-grid" role="list">
                    <div v-for="f in whyFeatures" :key="f.title" class="jp-why-card" role="listitem">
                        <div class="jp-why-icon"><i :class="f.icon"></i></div>
                        <div class="jp-why-title">{{ f.title }}</div>
                        <p class="jp-why-desc">{{ f.desc }}</p>
                    </div>
                </div>
            </div>
        </section>


        <!-- ══════════════════════════════════════
             TESTIMONIAL
        ══════════════════════════════════════ -->
        <section class="jp-section" aria-labelledby="jpTestimoniTitle">
            <div class="jp-container">
                <div class="text-center mb-5">
                    <div class="jp-section-label d-inline-flex">{{ testimonial?.subtitle ?? 'Kata Pelanggan Kami' }}</div>
                    <h2 class="jp-section-title" id="jpTestimoniTitle">{{ testimonial?.title ?? 'Review Nyata' }}</h2>
                </div>
                <div class="jp-testimonial-grid" role="list">
                    <article v-for="t in testimonialList" :key="t.name" class="jp-testimonial-card" role="listitem">
                        <div class="jp-rating mb-2">
                            <div class="jp-rating-stars">
                                <i v-for="n in (t.stars ?? 5)" :key="n" class="fa-solid fa-star"></i>
                            </div>
                        </div>
                        <p class="jp-testimonial-quote">"{{ t.content }}"</p>
                        <div class="jp-testimonial-author">
                            <div class="jp-testimonial-avatar">{{ t.initials }}</div>
                            <div>
                                <div class="jp-testimonial-name">{{ t.name }}</div>
                                <div class="jp-testimonial-meta">{{ t.role }}</div>
                            </div>
                        </div>
                    </article>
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
                        <h2 class="jp-section-title" id="jpBlogTitle">Artikel <span class="accent">Terbaru</span></h2>
                    </div>
                    <div class="jp-section-header-right"><Link href="/blog" class="jp-see-all">Semua Artikel <i class="fa-solid fa-arrow-right"></i></Link></div>
                </div>
                <div class="jp-blog-grid" role="list">
                    <article v-for="post in [
                        { slug:'review-rtx5090', img:'https://images.unsplash.com/photo-1622473590773-f588134b6ce7?w=800&q=80&auto=format&fit=crop', cat:'Review GPU', catSlug:'review-gpu', title:'RTX 5090 Review: Monster GPU untuk Gaming 4K & AI Rendering di Indonesia', excerpt:'NVIDIA RTX 5090 hadir dengan 32GB GDDR7 dan arsitektur Blackwell. Apakah worthit untuk gamer Indonesia?', date:'16 Apr 2025', read:'8 mnt baca' },
                        { slug:'ryzen9-vs-i9', img:'https://images.unsplash.com/photo-1555617981-dac3880eac6e?w=800&q=80&auto=format&fit=crop', cat:'Panduan Beli', catSlug:'panduan-beli', title:'Ryzen 9 9950X vs Core i9-14900K: Mana yang Lebih Baik untuk Gaming & Editing?', excerpt:'Perbandingan lengkap dua flagship CPU terbaik 2024/2025. Kami bandingkan gaming, rendering, dan value.', date:'8 Apr 2025', read:'12 mnt baca' },
                        { slug:'panduan-ram-ddr5', img:'https://images.unsplash.com/photo-1562976540-1502c2145186?w=800&q=80&auto=format&fit=crop', cat:'Tips PC', catSlug:'tips-pc', title:'DDR4 vs DDR5: Panduan Lengkap Pilih RAM untuk PC Gaming 2025', excerpt:'Upgrade RAM tapi bingung antara DDR4 atau DDR5? Kami jelaskan perbedaan performa dan kompatibilitas.', date:'1 Apr 2025', read:'10 mnt baca' },
                    ]" :key="post.slug" class="jp-blog-card" role="listitem">
                        <div class="jp-blog-card-img"><Link :href="`/blog/${post.slug}`"><img :src="post.img" :alt="post.title" loading="lazy"></Link></div>
                        <div class="jp-blog-card-body">
                            <Link :href="`/blog?cat=${post.catSlug}`" class="jp-blog-cat">{{ post.cat }}</Link>
                            <h3 class="jp-blog-title"><Link :href="`/blog/${post.slug}`">{{ post.title }}</Link></h3>
                            <p class="jp-blog-excerpt">{{ post.excerpt }}</p>
                            <div class="jp-blog-meta">
                                <span><i class="fa-regular fa-calendar"></i> {{ post.date }}</span>
                                <span><i class="fa-regular fa-clock"></i> {{ post.read }}</span>
                                <Link :href="`/blog/${post.slug}`" class="jp-blog-read-more ms-auto">Baca <i class="fa-solid fa-arrow-right"></i></Link>
                            </div>
                        </div>
                    </article>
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
                        <div class="jp-newsletter-label"><i class="fa-solid fa-envelope-open-text"></i> Newsletter Jaya PC</div>
                        <h2 class="jp-newsletter-title" id="jpNewsletterTitle">Dapatkan Info Promo &amp;<br>Stok Terbaru!</h2>
                        <p class="jp-newsletter-desc">Subscribe dan jadilah yang pertama tahu saat ada flash sale, produk baru, dan tips PC gaming eksklusif.</p>
                    </div>
                    <div class="jp-newsletter-form">
                        <div v-if="newsletterMsg === 'success'" style="background:#d1fae5;color:#065f46;padding:.75rem 1rem;border-radius:var(--jp-radius-lg);margin-bottom:1rem;">
                            <i class="fa-solid fa-check-circle"></i> Berhasil! Terima kasih sudah subscribe.
                        </div>
                        <div v-if="newsletterMsg === 'error'" style="background:#fee2e2;color:#991b1b;padding:.75rem 1rem;border-radius:var(--jp-radius-lg);margin-bottom:1rem;">
                            <i class="fa-solid fa-exclamation-circle"></i> Email tidak valid. Coba lagi.
                        </div>
                        <div class="jp-newsletter-input-wrap">
                            <input v-model="newsletterEmail" type="email" class="jp-newsletter-input"
                                   placeholder="Masukkan email kamu..." autocomplete="email"
                                   @keydown.enter="submitNewsletter">
                            <button class="jp-btn jp-btn-accent" type="button" @click="submitNewsletter">Subscribe</button>
                        </div>
                        <p class="jp-newsletter-note">Dengan subscribe, kamu setuju dengan <a href="#">Kebijakan Privasi</a> kami. Unsubscribe kapan saja.</p>
                    </div>
                </div>
            </div>
        </section>

    </LandingLayout>
</template>