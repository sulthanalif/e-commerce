<script setup lang="ts">
import { ref, computed } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import LandingLayout from '@/layouts/LandingLayout.vue'
import { useCart } from '@/composables/useCart'

const { addItem } = useCart()

const currentStep = ref(1)
const selectedBudget = ref<string | null>(null)
const selectedKebutuhan = ref<string | null>(null)
const openFaq = ref<number | null>(null)
const addedToCart = ref(false)

type Comp = { name: string; brand: string; price: number }
type Pkg  = { label: string; totalPrice: number; badge: string; components: Record<string, Comp> }

const budgets = [
    { key: '3-5jt',  icon: 'fa-solid fa-wallet',  title: 'Rp 3 – 5 Juta',   price: 'Entry Level',      desc: 'Ideal untuk gaming 1080p medium, browsing, dan pekerjaan office ringan.',                           tag: 'Gaming 1080p · Office' },
    { key: '5-10jt', icon: 'fa-solid fa-gamepad',  title: 'Rp 5 – 10 Juta',  price: 'Mid-Range',        desc: 'Gaming 1080p high settings hingga 1440p. Performa seimbang untuk semua kebutuhan.',                  tag: 'Gaming 1080p-1440p' },
    { key: '10-20jt',icon: 'fa-solid fa-bolt',     title: 'Rp 10 – 20 Juta', price: 'High-End',         desc: 'Gaming 1440p ultra hingga 4K. Cocok untuk kreator konten & workstation.',                            tag: 'Gaming 1440p-4K · Creator' },
    { key: '20jt+',  icon: 'fa-solid fa-crown',    title: 'Rp 20 Juta+',     price: 'Flagship / Extreme',desc: 'PC gaming 4K ultra tanpa kompromi. AI workstation & rendering profesional.',                        tag: 'Gaming 4K Ultra · AI' },
]

const kebutuhanList = [
    { key: 'gaming',      icon: 'fa-solid fa-gamepad',  title: 'Gaming',          price: 'Prioritas: GPU & CPU',       desc: 'Dioptimalkan untuk frame rate tinggi. GPU dan CPU adalah komponen prioritas utama.',                                  chips: ['FPS Tinggi','Ray Tracing','DLSS'] },
    { key: 'kreator',     icon: 'fa-solid fa-palette',  title: 'Kreator Konten',  price: 'Prioritas: CPU & RAM',       desc: 'Video editing, 3D rendering, streaming. Lebih banyak core CPU dan VRAM lebih besar.',                                chips: ['Video Edit 4K','3D Render','AI'] },
    { key: 'office',      icon: 'fa-solid fa-briefcase',title: 'Office & Kerja',  price: 'Prioritas: Efisiensi & Hemat',desc: 'Produktivitas sehari-hari, multitasking, meeting online. Hemat listrik dan bertenaga.',                              chips: ['Multitasking','Hemat Listrik','Handal'] },
    { key: 'workstation', icon: 'fa-solid fa-server',   title: 'Workstation',     price: 'Prioritas: Core & VRAM',     desc: 'CAD, simulasi, machine learning. Membutuhkan CPU core banyak dan RAM ECC.',                                          chips: ['CAD / BIM','ML / AI','Simulasi'] },
]

const faqs = [
    { q: 'Apakah rekomendasi ini bisa disesuaikan?',          a: 'Tentu! Rekomendasi ini adalah titik awal. Kamu bisa konsultasikan via WhatsApp untuk penyesuaian berdasarkan game spesifik, preferensi brand, atau komponen yang sudah kamu miliki. Tim kami akan memberi saran yang paling sesuai.' },
    { q: 'Apakah harga sudah termasuk biaya rakit?',          a: 'Biaya perakitan GRATIS untuk semua pembelian komponen di Jaya PC. Estimasi waktu perakitan 1-3 hari kerja tergantung antrian dan kompleksitas build. Tim teknisi kami berpengalaman dan menggunakan standar profesional.' },
    { q: 'Bagaimana jika saya sudah punya beberapa komponen?',a: 'Konsultasikan via WhatsApp dengan menyebutkan komponen yang sudah kamu miliki (misal: RAM sudah ada, atau case sudah ada). Kami akan merekomendasikan komponen yang kompatibel dan melengkapi build-mu secara optimal.' },
    { q: 'Apakah ada garansi untuk PC rakitan?',              a: 'Setiap komponen mendapat garansi resmi dari distributor masing-masing brand (bukan garansi toko). Jika ada masalah dalam 3 hari pertama, klaim langsung ke kami. Kami juga memberikan garansi perakitan — jika ada masalah akibat kesalahan rakit, kami perbaiki gratis.' },
]

const PACKAGES: Record<string, Pkg> = {
    'gaming-3-5jt'      : { label:'Gaming Entry — Rp 3–5 Juta',          totalPrice:4200000,  badge:'BEST VALUE',     components:{ cpu:{name:'AMD Ryzen 5 5600',          brand:'AMD',        price:1350000}, gpu:{name:'RX 6600 8GB',              brand:'AMD Radeon',price:1900000}, ram:{name:'DDR4 16GB 3200MHz',      brand:'G.Skill',  price:420000},  ssd:{name:'SSD NVMe 256GB',          brand:'Samsung',  price:280000},  psu:{name:'PSU 550W Bronze',    brand:'Corsair',  price:350000} } },
    'gaming-5-10jt'     : { label:'Gaming Mid-Range — Rp 5–10 Juta',     totalPrice:7800000,  badge:'BEST SELLER',    components:{ cpu:{name:'AMD Ryzen 5 7600X',         brand:'AMD',        price:2800000}, gpu:{name:'RTX 4060 8GB',             brand:'NVIDIA',    price:3500000}, ram:{name:'DDR5 16GB 6000MHz',      brand:'G.Skill',  price:850000},  ssd:{name:'SSD NVMe 512GB',          brand:'Samsung',  price:650000},  psu:{name:'PSU 650W Gold',      brand:'Corsair',  price:750000},  mobo:{name:'Motherboard B650M',     brand:'ASUS',     price:1200000} } },
    'gaming-10-20jt'    : { label:'Gaming High-End — Rp 10–20 Juta',     totalPrice:14500000, badge:'FLAGSHIP',       components:{ cpu:{name:'Ryzen 7 7800X3D',           brand:'AMD',        price:4200000}, gpu:{name:'RTX 4070 12GB',            brand:'NVIDIA',    price:6500000}, ram:{name:'DDR5 32GB 6000MHz',      brand:'G.Skill',  price:1500000}, ssd:{name:'SSD NVMe 1TB Samsung',    brand:'Samsung',  price:1200000}, psu:{name:'PSU 750W Gold',      brand:'Seasonic', price:950000},  mobo:{name:'Motherboard X670E',     brand:'ASUS ROG', price:2800000} } },
    'gaming-20jt+'      : { label:'Gaming Extreme — Rp 20 Juta+',        totalPrice:28000000, badge:'ULTRA',          components:{ cpu:{name:'Ryzen 9 9950X',             brand:'AMD',        price:11200000},gpu:{name:'RTX 4090 24GB',            brand:'NVIDIA',    price:22500000},ram:{name:'DDR5 64GB 6400MHz',      brand:'G.Skill',  price:2800000}, ssd:{name:'SSD NVMe 2TB Samsung 990P',brand:'Samsung', price:3200000}, psu:{name:'PSU 1000W Platinum', brand:'Corsair',  price:2500000}, mobo:{name:'ROG Crosshair X670E Hero',brand:'ASUS ROG',price:7200000} } },
    'kreator-3-5jt'     : { label:'Creator Entry — Rp 3–5 Juta',         totalPrice:4500000,  badge:'BEST VALUE',     components:{ cpu:{name:'Ryzen 5 5600',              brand:'AMD',        price:1350000},                                                                               ram:{name:'DDR4 32GB 3200MHz',      brand:'Kingston', price:650000},  ssd:{name:'SSD NVMe 512GB',          brand:'Samsung',  price:480000},  psu:{name:'PSU 550W Bronze',    brand:'Corsair',  price:350000},  mobo:{name:'Motherboard B550M',     brand:'MSI',      price:900000} } },
    'kreator-5-10jt'    : { label:'Creator Mid-Range — Rp 5–10 Juta',    totalPrice:8500000,  badge:'CREATOR',        components:{ cpu:{name:'Intel Core i7-13700K',      brand:'Intel',      price:4500000}, gpu:{name:'RTX 3060 Ti 8GB',          brand:'NVIDIA',    price:2800000}, ram:{name:'DDR4 32GB 3600MHz',      brand:'G.Skill',  price:750000},  ssd:{name:'SSD NVMe 1TB',            brand:'Samsung',  price:850000},  psu:{name:'PSU 750W Gold',      brand:'Seasonic', price:850000} } },
    'kreator-10-20jt'   : { label:'Creator Workstation — Rp 10–20 Juta', totalPrice:16800000, badge:'CREATOR',        components:{ cpu:{name:'Intel Core i9-14900K',      brand:'Intel',      price:8900000}, gpu:{name:'RTX 4070 Ti 16GB',         brand:'NVIDIA',    price:8500000}, ram:{name:'DDR5 64GB 5600MHz',      brand:'Corsair',  price:2100000}, ssd:{name:'SSD NVMe 2TB Samsung',    brand:'Samsung',  price:3200000}, psu:{name:'PSU 850W Gold',      brand:'Seasonic', price:1200000} } },
    'kreator-20jt+'     : { label:'Creator Extreme — Rp 20 Juta+',       totalPrice:25000000, badge:'ULTRA CREATOR',  components:{ cpu:{name:'Ryzen 9 9950X',             brand:'AMD',        price:11200000},gpu:{name:'RTX 4090 24GB',            brand:'NVIDIA',    price:22500000},ram:{name:'DDR5 128GB 6000MHz',     brand:'G.Skill',  price:4500000}, ssd:{name:'SSD NVMe 4TB Samsung 990P',brand:'Samsung', price:5000000}, psu:{name:'PSU 1000W Platinum', brand:'Corsair',  price:2500000} } },
    'office-3-5jt'      : { label:'Office Entry — Rp 3–5 Juta',          totalPrice:3800000,  badge:'BEST VALUE',     components:{ cpu:{name:'Intel Core i3-12100',       brand:'Intel',      price:1200000},                                                                               ram:{name:'DDR4 8GB 3200MHz',       brand:'Kingston', price:220000},  ssd:{name:'SSD NVMe 256GB',          brand:'Samsung',  price:280000},  psu:{name:'PSU 450W Bronze',    brand:'CoolerMaster',price:280000},mobo:{name:'Motherboard H610M',     brand:'MSI',      price:850000} } },
    'office-5-10jt'     : { label:'Office Mid-Range — Rp 5–10 Juta',     totalPrice:6500000,  badge:'RECOMMENDED',    components:{ cpu:{name:'Intel Core i5-13400',       brand:'Intel',      price:2500000},                                                                               ram:{name:'DDR4 16GB 3200MHz',      brand:'Kingston', price:380000},  ssd:{name:'SSD NVMe 512GB',          brand:'Samsung',  price:480000},  psu:{name:'PSU 550W Gold',      brand:'Corsair',  price:580000},  mobo:{name:'Motherboard H770M',     brand:'MSI',      price:1200000} } },
    'office-10-20jt'    : { label:'Office High-End — Rp 10–20 Juta',     totalPrice:10500000, badge:'PREMIUM OFFICE',  components:{ cpu:{name:'Intel Core i7-13700',      brand:'Intel',      price:4200000},                                                                               ram:{name:'DDR4 32GB 4800MHz',      brand:'Corsair',  price:850000},  ssd:{name:'SSD NVMe 1TB Samsung',    brand:'Samsung',  price:950000},  psu:{name:'PSU 650W Gold',      brand:'Seasonic', price:720000},  mobo:{name:'Motherboard Z790M',     brand:'ASUS',     price:2200000} } },
    'office-20jt+'      : { label:'Office Flagship — Rp 20 Juta+',       totalPrice:20000000, badge:'FLAGSHIP OFFICE', components:{ cpu:{name:'Intel Core i9-14900K',      brand:'Intel',      price:8900000},                                                                               ram:{name:'DDR5 64GB 6000MHz',      brand:'G.Skill',  price:2100000}, ssd:{name:'SSD NVMe 2TB Samsung 990P',brand:'Samsung', price:3200000}, psu:{name:'PSU 850W Gold',      brand:'Seasonic', price:1200000}, mobo:{name:'Motherboard Z790 Hero', brand:'ASUS ROG', price:4800000} } },
    'workstation-3-5jt' : { label:'Workstation Entry — Rp 3–5 Juta',     totalPrice:4800000,  badge:'ENTRY WS',       components:{ cpu:{name:'AMD Ryzen 5 5600',          brand:'AMD',        price:1350000},                                                                               ram:{name:'DDR4 16GB ECC',          brand:'Kingston', price:680000},  ssd:{name:'SSD NVMe 512GB',          brand:'Samsung',  price:480000},  psu:{name:'PSU 650W Gold',      brand:'Corsair',  price:680000},  mobo:{name:'Motherboard B550M Pro', brand:'ASRock',   price:950000} } },
    'workstation-5-10jt': { label:'Workstation Mid — Rp 5–10 Juta',      totalPrice:9200000,  badge:'WORKSTATION',    components:{ cpu:{name:'AMD Ryzen 7 5800X',         brand:'AMD',        price:3500000}, gpu:{name:'RTX 3060 12GB VRAM',       brand:'NVIDIA',    price:2800000}, ram:{name:'DDR4 32GB 3200MHz',      brand:'G.Skill',  price:750000},  ssd:{name:'SSD NVMe 1TB',            brand:'Samsung',  price:950000},  psu:{name:'PSU 750W Gold',      brand:'Corsair',  price:850000} } },
    'workstation-10-20jt':{ label:'Workstation High-End — Rp 10–20 Juta',totalPrice:17500000, badge:'PRO WORKSTATION', components:{ cpu:{name:'AMD Threadripper 3960X',    brand:'AMD',        price:10000000},                                                                              ram:{name:'DDR4 ECC 64GB',          brand:'Kingston', price:2500000}, ssd:{name:'SSD NVMe 2TB Enterprise', brand:'Samsung',  price:3000000}, psu:{name:'PSU 1000W Gold',     brand:'Seasonic', price:1500000}, mobo:{name:'TRX40 Motherboard',     brand:'ASUS Pro WS',price:5000000} } },
    'workstation-20jt+' : { label:'Workstation Extreme — Rp 20 Juta+',   totalPrice:32000000, badge:'EXTREME WS',     components:{ cpu:{name:'AMD Threadripper PRO 5975WX',brand:'AMD',       price:25000000},                                                                              ram:{name:'DDR5 ECC 128GB',         brand:'Kingston', price:6000000}, ssd:{name:'SSD NVMe 4TB Enterprise', brand:'Samsung',  price:6000000}, psu:{name:'PSU 1200W Platinum',  brand:'Seasonic', price:2800000}, mobo:{name:'WRX80 Creator Pro',     brand:'ASUS Pro WS',price:8000000} } },
}

const currentPackage = computed<Pkg | null>(() => {
    if (!selectedBudget.value || !selectedKebutuhan.value) return null
    const key = `${selectedKebutuhan.value}-${selectedBudget.value}`
    return PACKAGES[key] ?? PACKAGES['gaming-5-10jt']
})

const fmt = (n: number) => 'Rp ' + Math.round(n).toLocaleString('id-ID')

const stepClass = (step: number) => {
    if (step < currentStep.value) return 'completed'
    if (step === currentStep.value) return 'active'
    return ''
}

const dividerDone = (after: number) => currentStep.value > after

const selectBudget = (key: string) => {
    selectedBudget.value = key
}

const selectKebutuhan = (key: string) => {
    selectedKebutuhan.value = key
}

const goNext1 = () => { if (selectedBudget.value) currentStep.value = 2 }
const goNext2 = () => { if (selectedKebutuhan.value) currentStep.value = 3 }
const goPrev2 = () => { currentStep.value = 1 }
const goPrev3 = () => { currentStep.value = 2 }

const reset = () => {
    selectedBudget.value = null
    selectedKebutuhan.value = null
    currentStep.value = 1
    addedToCart.value = false
}

const addAllToCart = () => {
    if (!currentPackage.value) return
    Object.entries(currentPackage.value.components).forEach(([slot, c]) => {
        addItem({ id: `${slot}-${selectedBudget.value}`, name: c.name, price: c.price, image: '', brand: c.brand })
    })
    addedToCart.value = true
    setTimeout(() => { addedToCart.value = false }, 2500)
}

const toggleFaq = (idx: number) => {
    openFaq.value = openFaq.value === idx ? null : idx
}
</script>

<template>
    <LandingLayout>
        <Head>
            <title>PC Configurator — Rakit PC Impianmu | Jaya PC Jakarta</title>
        </Head>

        <main id="jp-main-content" class="jp-page-main">

            <!-- Builder Hero -->
            <section class="jp-builder-hero" aria-label="Hero PC Configurator">
                <div class="jp-container">
                    <div class="jp-builder-hero-inner">
                        <div class="jp-badge jp-badge-new" style="margin:0 auto var(--jp-space-4);width:fit-content;">
                            <i class="fa-solid fa-screwdriver-wrench" aria-hidden="true"></i>
                            PC Configurator Gratis
                        </div>
                        <h1 class="jp-builder-hero-title">Rakit PC<br><span class="accent">Impianmu</span></h1>
                        <p class="jp-builder-hero-desc">
                            Pilih budget dan kebutuhan, kami carikan rekomendasi komponen terbaik dengan harga kompetitif &amp; garansi resmi distributor. Gratis, tanpa tekanan.
                        </p>
                        <div class="jp-builder-hero-badges">
                            <span class="jp-builder-hero-badge"><i class="fa-solid fa-shield-halved"></i> Garansi Resmi</span>
                            <span class="jp-builder-hero-badge"><i class="fa-solid fa-screwdriver-wrench"></i> Rakit PC Gratis</span>
                            <span class="jp-builder-hero-badge"><i class="fa-brands fa-whatsapp"></i> Konsultasi Gratis</span>
                            <span class="jp-builder-hero-badge"><i class="fa-solid fa-truck-fast"></i> Same-Day Jakarta</span>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Progress Steps -->
            <div class="jp-builder-progress" role="navigation" aria-label="Langkah konfigurasi PC">
                <div class="jp-container">
                    <div class="jp-builder-progress-inner">
                        <div :class="['jp-builder-progress-step', stepClass(1)]" :aria-current="currentStep === 1 ? 'step' : undefined">
                            <div class="jp-step-num">
                                <i v-if="currentStep > 1" class="fa-solid fa-check" style="font-size:10px;"></i>
                                <span v-else>1</span>
                            </div>
                            <span class="jp-builder-progress-step-label">Budget</span>
                        </div>
                        <div :class="['jp-builder-progress-divider', { done: dividerDone(1) }]"></div>
                        <div :class="['jp-builder-progress-step', stepClass(2)]" :aria-current="currentStep === 2 ? 'step' : undefined">
                            <div class="jp-step-num">
                                <i v-if="currentStep > 2" class="fa-solid fa-check" style="font-size:10px;"></i>
                                <span v-else>2</span>
                            </div>
                            <span class="jp-builder-progress-step-label">Kebutuhan</span>
                        </div>
                        <div :class="['jp-builder-progress-divider', { done: dividerDone(2) }]"></div>
                        <div :class="['jp-builder-progress-step', stepClass(3)]" :aria-current="currentStep === 3 ? 'step' : undefined">
                            <div class="jp-step-num">3</div>
                            <span class="jp-builder-progress-step-label">Rekomendasi</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Builder Panels -->
            <section class="jp-section" aria-label="Form konfigurasi PC">
                <div class="jp-container">
                    <div class="jp-builder-panels">

                        <!-- Panel 1: Pilih Budget -->
                        <div v-if="currentStep === 1" class="jp-builder-panel" role="region" aria-label="Pilih budget">
                            <h2 class="jp-builder-panel-title">Pilih <span class="accent">Budget</span></h2>
                            <p class="jp-builder-panel-desc">Berapa budget yang kamu siapkan untuk PC baru? Kami akan menyesuaikan komponen terbaik di rentang tersebut.</p>

                            <div class="jp-option-grid" role="group" aria-label="Pilih range budget">
                                <div
                                    v-for="b in budgets" :key="b.key"
                                    :class="['jp-option-card', { active: selectedBudget === b.key }]"
                                    role="radio" :aria-checked="selectedBudget === b.key"
                                    tabindex="0"
                                    @click="selectBudget(b.key)"
                                    @keydown.enter.prevent="selectBudget(b.key)"
                                    @keydown.space.prevent="selectBudget(b.key)"
                                >
                                    <div class="jp-option-check"><i class="fa-solid fa-check"></i></div>
                                    <div class="jp-option-icon"><i :class="b.icon" aria-hidden="true"></i></div>
                                    <div class="jp-option-title">{{ b.title }}</div>
                                    <div class="jp-option-price">{{ b.price }}</div>
                                    <div class="jp-option-desc">{{ b.desc }}</div>
                                    <div class="jp-option-tag">{{ b.tag }}</div>
                                </div>
                            </div>

                            <div class="jp-builder-nav">
                                <div></div>
                                <button class="jp-btn jp-btn-primary jp-btn-lg" type="button" :disabled="!selectedBudget" @click="goNext1" aria-label="Lanjut ke pilih kebutuhan">
                                    Lanjut — Pilih Kebutuhan <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Panel 2: Pilih Kebutuhan -->
                        <div v-if="currentStep === 2" class="jp-builder-panel" role="region" aria-label="Pilih kebutuhan PC">
                            <h2 class="jp-builder-panel-title">Untuk Apa <span class="accent">PC-nya?</span></h2>
                            <p class="jp-builder-panel-desc">Pilih kebutuhan utama PC kamu. Ini membantu kami memilih komponen dengan prioritas yang tepat untuk kamu.</p>

                            <div class="jp-option-grid" role="group" aria-label="Pilih kebutuhan PC">
                                <div
                                    v-for="k in kebutuhanList" :key="k.key"
                                    :class="['jp-option-card', { active: selectedKebutuhan === k.key }]"
                                    role="radio" :aria-checked="selectedKebutuhan === k.key"
                                    tabindex="0"
                                    @click="selectKebutuhan(k.key)"
                                    @keydown.enter.prevent="selectKebutuhan(k.key)"
                                    @keydown.space.prevent="selectKebutuhan(k.key)"
                                >
                                    <div class="jp-option-check"><i class="fa-solid fa-check"></i></div>
                                    <div class="jp-option-icon"><i :class="k.icon" aria-hidden="true"></i></div>
                                    <div class="jp-option-title">{{ k.title }}</div>
                                    <div class="jp-option-price">{{ k.price }}</div>
                                    <div class="jp-option-desc">{{ k.desc }}</div>
                                    <div style="display:flex;flex-wrap:wrap;gap:4px;margin-top:4px;">
                                        <span v-for="chip in k.chips" :key="chip" class="jp-spec-chip">{{ chip }}</span>
                                    </div>
                                </div>
                            </div>

                            <div class="jp-builder-nav">
                                <button class="jp-btn jp-btn-ghost" type="button" @click="goPrev2" aria-label="Kembali ke pilih budget">
                                    <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Kembali
                                </button>
                                <button class="jp-btn jp-btn-primary jp-btn-lg" type="button" :disabled="!selectedKebutuhan" @click="goNext2" aria-label="Lihat rekomendasi PC">
                                    Lihat Rekomendasi <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Panel 3: Rekomendasi -->
                        <div v-if="currentStep === 3" class="jp-builder-panel" role="region" aria-label="Rekomendasi komponen PC">
                            <div style="display:flex;align-items:center;gap:var(--jp-space-4);margin-bottom:var(--jp-space-6);">
                                <div>
                                    <h2 class="jp-builder-panel-title">Rekomendasi <span class="accent">Terbaik</span></h2>
                                    <p class="jp-builder-panel-desc" style="margin-bottom:0;">Berdasarkan pilihanmu — ini komponen yang kami rekomendasikan.</p>
                                </div>
                                <button class="jp-btn jp-btn-ghost jp-btn-sm" type="button" style="flex-shrink:0;" @click="reset" aria-label="Reset dan mulai ulang">
                                    <i class="fa-solid fa-rotate-left" aria-hidden="true"></i> Reset
                                </button>
                            </div>

                            <div class="jp-pkg-card" v-if="currentPackage">
                                <div class="jp-pkg-card-header">
                                    <div>
                                        <div class="jp-pkg-title">{{ currentPackage.label }}</div>
                                        <div style="font-size:var(--jp-text-xs);color:var(--jp-gray-500);margin-top:4px;">
                                            Budget: {{ selectedBudget }} · Kebutuhan: {{ selectedKebutuhan }}
                                        </div>
                                    </div>
                                    <span class="jp-badge jp-badge-hot">{{ currentPackage.badge }}</span>
                                </div>
                                <div aria-live="polite" aria-label="Daftar komponen rekomendasi">
                                    <div v-for="(comp, slot) in currentPackage.components" :key="slot" class="jp-builder-comp-row">
                                        <div class="jp-builder-comp-slot">{{ String(slot).toUpperCase() }}</div>
                                        <div class="jp-builder-comp-info">
                                            <div class="jp-builder-comp-brand">{{ comp.brand }}</div>
                                            <div class="jp-builder-comp-name">{{ comp.name }}</div>
                                        </div>
                                        <div class="jp-builder-comp-price">{{ fmt(comp.price) }}</div>
                                    </div>
                                </div>
                                <div class="jp-builder-total-row">
                                    <span class="jp-builder-total-label">Estimasi Total</span>
                                    <span class="jp-builder-total-price jp-price jp-price-sale">{{ fmt(currentPackage.totalPrice) }}</span>
                                </div>
                            </div>

                            <div style="display:flex;flex-direction:column;gap:var(--jp-space-3);">
                                <button class="jp-btn jp-btn-accent jp-btn-lg jp-btn-block" type="button" :disabled="addedToCart" @click="addAllToCart" aria-label="Tambah semua komponen ke keranjang">
                                    <i :class="addedToCart ? 'fa-solid fa-check' : 'fa-solid fa-cart-plus'" aria-hidden="true"></i>
                                    {{ addedToCart ? 'Ditambahkan!' : 'Tambah Semua ke Keranjang' }}
                                </button>
                                <a href="https://wa.me/6281280097479?text=Halo%20Jaya%20PC%2C%20saya%20sudah%20coba%20PC%20Configurator%20dan%20ingin%20konsultasi%20lebih%20lanjut" class="jp-btn jp-btn-wa jp-btn-lg jp-btn-block" target="_blank" rel="noopener" aria-label="Konsultasi rekomendasi ini via WhatsApp">
                                    <i class="fa-brands fa-whatsapp" aria-hidden="true"></i> Konsultasi via WhatsApp
                                </a>
                            </div>

                            <div style="margin-top:var(--jp-space-5);padding:var(--jp-space-4);background:var(--jp-bg-surface);border-radius:var(--jp-radius-lg);border:var(--jp-border-width) solid var(--jp-border-color);">
                                <p style="font-size:var(--jp-text-xs);color:var(--jp-gray-500);margin:0;line-height:var(--jp-lh-relaxed);">
                                    <i class="fa-solid fa-circle-info" aria-hidden="true" style="color:var(--jp-primary);margin-right:4px;"></i>
                                    Estimasi harga bisa berubah sewaktu-waktu. Konsultasikan via WhatsApp untuk mendapat harga terbaru dan rekomendasi yang lebih spesifik sesuai game atau software yang kamu gunakan.
                                </p>
                            </div>

                            <div class="jp-builder-nav">
                                <button class="jp-btn jp-btn-ghost" type="button" @click="goPrev3" aria-label="Kembali ke pilih kebutuhan">
                                    <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Ubah Pilihan
                                </button>
                                <Link href="/cart" class="jp-btn jp-btn-primary jp-btn-lg" aria-label="Lihat keranjang belanja">
                                    <i class="fa-solid fa-bag-shopping" aria-hidden="true"></i> Lihat Keranjang
                                </Link>
                            </div>
                        </div>

                    </div>
                </div>
            </section>

            <!-- How It Works -->
            <section class="jp-section-surface jp-section-sm" aria-labelledby="jpHowTitle">
                <div class="jp-container">
                    <div style="text-align:center;margin-bottom:var(--jp-space-10);">
                        <div class="jp-section-label d-inline-flex">Cara Kerja</div>
                        <h2 class="jp-section-title" id="jpHowTitle">Semudah <span class="accent">3 Langkah</span></h2>
                    </div>
                    <div class="jp-configurator-steps" style="max-width:600px;margin:0 auto;" aria-label="Langkah-langkah konfigurasi">
                        <div class="jp-config-step">
                            <div class="jp-config-step-number" aria-hidden="true">01</div>
                            <div class="jp-config-step-content">
                                <div class="jp-config-step-title">Pilih Budget &amp; Kebutuhan</div>
                                <p class="jp-config-step-desc">Tentukan budget yang tersedia dan untuk apa PC akan digunakan — gaming, kreator konten, office, atau workstation profesional.</p>
                            </div>
                        </div>
                        <div class="jp-config-step">
                            <div class="jp-config-step-number" aria-hidden="true">02</div>
                            <div class="jp-config-step-content">
                                <div class="jp-config-step-title">Dapatkan Rekomendasi Komponen</div>
                                <p class="jp-config-step-desc">Tim ahli kami merekomendasikan kombinasi komponen terbaik yang dioptimalkan untuk budget dan kebutuhanmu — GPU, CPU, RAM, SSD, dan lainnya.</p>
                            </div>
                        </div>
                        <div class="jp-config-step">
                            <div class="jp-config-step-number" aria-hidden="true">03</div>
                            <div class="jp-config-step-content">
                                <div class="jp-config-step-title">Order &amp; Kami Rakit Gratis</div>
                                <p class="jp-config-step-desc">Tambahkan ke keranjang dan checkout, atau konsultasikan via WhatsApp untuk custom build. Kami rakit PC-mu secara gratis oleh teknisi profesional.</p>
                            </div>
                        </div>
                    </div>
                    <div style="text-align:center;margin-top:var(--jp-space-8);">
                        <a href="https://wa.me/6281280097479?text=Halo%20Jaya%20PC%2C%20saya%20ingin%20konsultasi%20rakit%20PC" class="jp-btn jp-btn-wa jp-btn-lg" target="_blank" rel="noopener" aria-label="Konsultasi via WhatsApp">
                            <i class="fa-brands fa-whatsapp" aria-hidden="true"></i> Konsultasi Langsung via WhatsApp
                        </a>
                    </div>
                </div>
            </section>

            <!-- FAQ -->
            <section class="jp-section jp-section-sm" aria-labelledby="jpBuilderFaqTitle">
                <div class="jp-container">
                    <div style="max-width:640px;margin:0 auto;">
                        <div style="text-align:center;margin-bottom:var(--jp-space-8);">
                            <h2 class="jp-section-title" id="jpBuilderFaqTitle">Pertanyaan <span class="accent">Seputar Rakit PC</span></h2>
                        </div>
                        <div class="jp-faq-wrap" role="list">
                            <div v-for="(faq, idx) in faqs" :key="idx" :class="['jp-faq-item', { active: openFaq === idx }]" role="listitem">
                                <button class="jp-faq-question" type="button" :aria-expanded="openFaq === idx" @click="toggleFaq(idx)">
                                    {{ faq.q }}
                                    <div class="jp-faq-icon" aria-hidden="true">
                                        <i :class="openFaq === idx ? 'fa-solid fa-minus' : 'fa-solid fa-plus'"></i>
                                    </div>
                                </button>
                                <div class="jp-faq-answer" v-show="openFaq === idx">
                                    <p>{{ faq.a }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

        </main>
    </LandingLayout>
</template>