<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import LandingLayout from '@/layouts/LandingLayout.vue'
import { useCart } from '@/composables/useCart'

interface DbComponent {
    slot: string
    product_id: number
    name: string
    brand: string
    price: number
    orig_price: number | null
    image: string
}

interface DbPackage {
    id: number
    name: string
    type: string
    budget_tier: string
    badge: string | null
    description: string | null
    components: Record<string, DbComponent>
    total_price: number
}

const props = defineProps<{ packages?: DbPackage[] }>()

const { addItem } = useCart()

const currentStep = ref(1)
const selectedBudget = ref<string | null>(null)
const selectedKebutuhan = ref<string | null>(null)
const openFaq = ref<number | null>(null)
const addedToCart = ref(false)

const validBudgets = ['3-5jt', '5-10jt', '10-20jt', '20jt+']
const validTypes   = ['gaming', 'kreator', 'office', 'workstation']

onMounted(() => {
    const params = new URLSearchParams(window.location.search)
    const budget = params.get('budget')
    const type   = params.get('type')
    if (budget && validBudgets.includes(budget)) {
        selectedBudget.value = budget
        if (type && validTypes.includes(type)) {
            selectedKebutuhan.value = type
            currentStep.value = 3
        } else {
            currentStep.value = 2
        }
    }
})

const budgets = [
    { key: '3-5jt',   icon: 'fa-solid fa-wallet', title: 'Rp 3 – 5 Juta',   price: 'Entry Level',       desc: 'Ideal untuk gaming 1080p medium, browsing, dan pekerjaan office ringan.',              tag: 'Gaming 1080p · Office' },
    { key: '5-10jt',  icon: 'fa-solid fa-gamepad', title: 'Rp 5 – 10 Juta',  price: 'Mid-Range',         desc: 'Gaming 1080p high settings hingga 1440p. Performa seimbang untuk semua kebutuhan.',    tag: 'Gaming 1080p-1440p' },
    { key: '10-20jt', icon: 'fa-solid fa-bolt',    title: 'Rp 10 – 20 Juta', price: 'High-End',          desc: 'Gaming 1440p ultra hingga 4K. Cocok untuk kreator konten & workstation.',               tag: 'Gaming 1440p-4K · Creator' },
    { key: '20jt+',   icon: 'fa-solid fa-crown',   title: 'Rp 20 Juta+',     price: 'Flagship / Extreme', desc: 'PC gaming 4K ultra tanpa kompromi. AI workstation & rendering profesional.',          tag: 'Gaming 4K Ultra · AI' },
]

const kebutuhanList = [
    { key: 'gaming',      icon: 'fa-solid fa-gamepad',   title: 'Gaming',         price: 'Prioritas: GPU & CPU',        desc: 'Dioptimalkan untuk frame rate tinggi. GPU dan CPU adalah komponen prioritas utama.',           chips: ['FPS Tinggi','Ray Tracing','DLSS'] },
    { key: 'kreator',     icon: 'fa-solid fa-palette',   title: 'Kreator Konten', price: 'Prioritas: CPU & RAM',        desc: 'Video editing, 3D rendering, streaming. Lebih banyak core CPU dan VRAM lebih besar.',          chips: ['Video Edit 4K','3D Render','AI'] },
    { key: 'office',      icon: 'fa-solid fa-briefcase', title: 'Office & Kerja', price: 'Prioritas: Efisiensi & Hemat',desc: 'Produktivitas sehari-hari, multitasking, meeting online. Hemat listrik dan bertenaga.',         chips: ['Multitasking','Hemat Listrik','Handal'] },
    { key: 'workstation', icon: 'fa-solid fa-server',    title: 'Workstation',    price: 'Prioritas: Core & VRAM',      desc: 'CAD, simulasi, machine learning. Membutuhkan CPU core banyak dan RAM ECC.',                    chips: ['CAD / BIM','ML / AI','Simulasi'] },
]

const faqs = [
    { q: 'Apakah rekomendasi ini bisa disesuaikan?',          a: 'Tentu! Rekomendasi ini adalah titik awal. Kamu bisa konsultasikan via WhatsApp untuk penyesuaian berdasarkan game spesifik, preferensi brand, atau komponen yang sudah kamu miliki. Tim kami akan memberi saran yang paling sesuai.' },
    { q: 'Apakah harga sudah termasuk biaya rakit?',          a: 'Biaya perakitan GRATIS untuk semua pembelian komponen di Jaya PC. Estimasi waktu perakitan 1-3 hari kerja tergantung antrian dan kompleksitas build. Tim teknisi kami berpengalaman dan menggunakan standar profesional.' },
    { q: 'Bagaimana jika saya sudah punya beberapa komponen?',a: 'Konsultasikan via WhatsApp dengan menyebutkan komponen yang sudah kamu miliki (misal: RAM sudah ada, atau case sudah ada). Kami akan merekomendasikan komponen yang kompatibel dan melengkapi build-mu secara optimal.' },
    { q: 'Apakah ada garansi untuk PC rakitan?',              a: 'Setiap komponen mendapat garansi resmi dari distributor masing-masing brand (bukan garansi toko). Jika ada masalah dalam 3 hari pertama, klaim langsung ke kami. Kami juga memberikan garansi perakitan — jika ada masalah akibat kesalahan rakit, kami perbaiki gratis.' },
]

// ─── Find matching package from DB ───────────────────────────
const currentPackage = computed(() => {
    if (!selectedBudget.value || !selectedKebutuhan.value || !props.packages?.length) return null
    return props.packages.find(
        p => p.type === selectedKebutuhan.value && p.budget_tier === selectedBudget.value
    ) ?? null
})

// Template aliases to keep template unchanged
const currentPackageLabel     = computed(() => currentPackage.value?.name ?? '')
const currentPackageBadge     = computed(() => currentPackage.value?.badge ?? '')
const currentPackageComponents = computed(() => currentPackage.value?.components ?? {})
const currentPackageTotalPrice = computed(() => currentPackage.value?.total_price ?? 0)
const hasPackage               = computed(() => !!currentPackage.value)
const noPackageForSelection    = computed(() =>
    !!selectedBudget.value && !!selectedKebutuhan.value && !currentPackage.value
)

const fmt = (n: number) => 'Rp ' + Math.round(n).toLocaleString('id-ID')

const stepClass = (step: number) => {
    if (step < currentStep.value) return 'completed'
    if (step === currentStep.value) return 'active'
    return ''
}

const dividerDone = (after: number) => currentStep.value > after

const selectBudget    = (key: string) => { selectedBudget.value = key }
const selectKebutuhan = (key: string) => { selectedKebutuhan.value = key }

const goNext1 = () => { if (selectedBudget.value) currentStep.value = 2 }
const goNext2 = () => { if (selectedKebutuhan.value) currentStep.value = 3 }
const goPrev2 = () => { currentStep.value = 1 }
const goPrev3 = () => { currentStep.value = 2 }

const reset = () => {
    selectedBudget.value    = null
    selectedKebutuhan.value = null
    currentStep.value       = 1
    addedToCart.value       = false
}

const addAllToCart = () => {
    if (!currentPackage.value) return
    Object.values(currentPackage.value.components).forEach(c => {
        addItem({ id: c.product_id, name: c.name, price: c.price, image: c.image, brand: c.brand })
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

                            <!-- No package found state -->
                            <div v-if="noPackageForSelection"
                                 style="text-align:center;padding:var(--jp-space-8);color:var(--jp-gray-500);">
                                <i class="fa-solid fa-box-open" style="font-size:2.5rem;opacity:.3;display:block;margin-bottom:1rem;"></i>
                                <p style="font-size:var(--jp-text-sm);">Paket untuk pilihan ini belum tersedia.<br>Hubungi kami untuk konsultasi langsung.</p>
                            </div>

                            <div class="jp-pkg-card" v-if="hasPackage">
                                <div class="jp-pkg-card-header">
                                    <div>
                                        <div class="jp-pkg-title">{{ currentPackageLabel }}</div>
                                        <div style="font-size:var(--jp-text-xs);color:var(--jp-gray-500);margin-top:4px;">
                                            Budget: {{ selectedBudget }} · Kebutuhan: {{ selectedKebutuhan }}
                                        </div>
                                    </div>
                                    <span v-if="currentPackageBadge" class="jp-badge jp-badge-hot">{{ currentPackageBadge }}</span>
                                </div>
                                <div aria-live="polite" aria-label="Daftar komponen rekomendasi">
                                    <div v-for="(comp, slot) in currentPackageComponents" :key="slot" class="jp-builder-comp-row">
                                        <div class="jp-builder-comp-slot">{{ String(slot).toUpperCase() }}</div>
                                        <div class="jp-builder-comp-info" style="display:flex;align-items:center;gap:10px;flex:1;">
                                            <img v-if="comp.image" :src="comp.image" :alt="comp.name"
                                                 style="width:36px;height:36px;object-fit:contain;border-radius:6px;border:1px solid var(--jp-border-color);flex-shrink:0;">
                                            <div>
                                                <div class="jp-builder-comp-brand">{{ comp.brand }}</div>
                                                <Link :href="`/product/${comp.product_id}`"
                                                      class="jp-builder-comp-name"
                                                      style="color:inherit;text-decoration:none;"
                                                      @click.stop>
                                                    {{ comp.name }}
                                                </Link>
                                            </div>
                                        </div>
                                        <div style="text-align:right;flex-shrink:0;">
                                            <div class="jp-builder-comp-price" :class="{ 'jp-price-sale': comp.orig_price }">
                                                {{ fmt(comp.price) }}
                                            </div>
                                            <div v-if="comp.orig_price" style="font-size:10px;color:var(--jp-gray-400);text-decoration:line-through;">
                                                {{ fmt(comp.orig_price) }}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="jp-builder-total-row">
                                    <span class="jp-builder-total-label">Estimasi Total</span>
                                    <span class="jp-builder-total-price jp-price jp-price-sale">{{ fmt(currentPackageTotalPrice) }}</span>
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