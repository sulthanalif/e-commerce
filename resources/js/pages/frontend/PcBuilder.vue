<script setup lang="ts">
import ComponentSlotPicker from '@/components/pc-builder/ComponentSlotPicker.vue';
import { useCart } from '@/composables/useCart';
import { usePcCompat } from '@/composables/usePcCompat';
import {
    mergeSlotCategories,
    mergeSlotDefs,
    type ServerSlotDef,
} from '@/composables/usePcSlots';
import LandingLayout from '@/layouts/LandingLayout.vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, nextTick, onMounted, ref, watch } from 'vue';

interface DbComponent {
    item_id: string;
    slot: string;
    product_id: string;
    name: string;
    brand: string;
    price: number;
    orig_price: number | null;
    qty: number;
    stock: number;
    image: string;
}

interface DbPackage {
    id: string;
    name: string;
    code: string | null;
    type: string;
    builder_category_id: string | null;
    budget_tier: string;
    badge: string | null;
    description: string | null;
    /** Per slot bisa berisi beberapa komponen — mis. Storage = SSD + HDD. */
    components: Record<string, DbComponent[]>;
    total_price: number;
}

interface HowItWorksStep {
    title: string;
    desc: string;
}

interface FaqItem {
    question: string;
    answer: string;
}

interface BuilderSection {
    hero_badge: string;
    hero_title: string;
    hero_desc: string | null;
    how_it_works: HowItWorksStep[];
    faq: FaqItem[];
}

interface SkuOption {
    id: string;
    product_id: string;
    name: string;
    brand: string;
    category: string;
    price: number;
    stock: number;
    variant: string;
    image_url: string | null;
    compatible_product_ids: string[];
}

const props = defineProps<{
    packages?: DbPackage[];
    section?: BuilderSection;
    products?: SkuOption[];
    /** budget_tier => unit komponen terjual, dari PcPackageService::soldByBudgetTier. */
    soldByTier?: Record<string, number>;
    /** Urut sesuai dibuat — satu tab "Rakit {name}" per kategori. */
    builderCategories?: { id: string; name: string }[];
    activeBuilderCategoryId?: string;
    /** Slot komponen milik kategori builder aktif; kosong = delapan slot lama. */
    slotDefs?: ServerSlotDef[];
    /** Master Budget Tier & Kebutuhan — diatur admin di Katalog → Budget & Kebutuhan. */
    budgetTiers?: {
        key: string;
        title: string;
        label: string | null;
        description: string | null;
        tag: string | null;
        icon: string | null;
    }[];
    packageTypes?: {
        key: string;
        title: string;
        label: string | null;
        description: string | null;
        chips: string[] | null;
        icon: string | null;
    }[];
}>();

// Tiap kategori builder punya kumpulan komponennya sendiri, jadi daftar slot ikut
// berganti saat pindah tab — bukan lagi konstanta yang sama untuk semua bentuk rakitan.
const slots = computed(() => mergeSlotDefs(props.slotDefs));
const slotCategories = computed(() => mergeSlotCategories(props.slotDefs));

const { addItem } = useCart();

const page = usePage();
const isLoggedIn = computed(() => !!(page.props.auth as any)?.user);

const currentStep = ref(1);
const selectedBuilderCategory = ref<string | null>(null);
const selectedBudget = ref<string | null>(null);
const selectedKebutuhan = ref<string | null>(null);
const openFaq = ref<number | null>(null);
const addedToCart = ref(false);

// Kunci yang sah ikut master, bukan daftar literal — dulu tautan dari beranda
// dengan ID di luar daftar ini diabaikan diam-diam.
const validBudgets = computed(() =>
    (props.budgetTiers ?? []).map((t) => t.key),
);
const validTypes = computed(() => (props.packageTypes ?? []).map((t) => t.key));

onMounted(() => {
    const params = new URLSearchParams(window.location.search);
    const budget = params.get('budget');
    const type = params.get('type');
    if (budget && validBudgets.value.includes(budget)) {
        // Link dari widget konfigurator beranda hanya membawa budget & kebutuhan.
        // Bentuk rakitannya diisi kategori builder pertama supaya langkah 1
        // tidak menghalangi tautan lama; pengunjung tetap bisa mundur & menggantinya.
        selectedBuilderCategory.value =
            props.builderCategories?.[0]?.id ?? null;
        selectedBudget.value = budget;
        if (type && validTypes.value.includes(type)) {
            selectedKebutuhan.value = type;
            currentStep.value = 4;
        } else {
            currentStep.value = 3;
        }
    }
});

// Dari master; fallback cuma dipakai kalau masternya kosong sama sekali.
const budgets = computed(() =>
    (props.budgetTiers ?? []).map((t) => ({
        key: t.key,
        icon: t.icon ?? 'fa-solid fa-wallet',
        title: t.title,
        price: t.label ?? '',
        desc: t.description ?? '',
        tag: t.tag ?? '',
    })),
);

// ─── Tier "Paling Laku" ───────────────────────────────────────
// Ditandai dari penjualan yang benar-benar tercatat; selama belum ada order
// masuk, tidak ada tier yang diberi badge dan urutannya tetap dari termurah.
const popularTier = computed(() => {
    const sold = Object.entries(props.soldByTier ?? {}).filter(
        ([, n]) => n > 0,
    );
    if (!sold.length) return null;
    return sold.sort((a, b) => b[1] - a[1])[0][0];
});

const orderedBudgets = computed(() =>
    popularTier.value
        ? [...budgets.value].sort(
              (a, b) =>
                  Number(b.key === popularTier.value) -
                  Number(a.key === popularTier.value),
          )
        : budgets.value,
);

const kebutuhanList = computed(() =>
    (props.packageTypes ?? []).map((t) => ({
        key: t.key,
        icon: t.icon ?? 'fa-solid fa-shapes',
        title: t.title,
        price: t.label ?? '',
        desc: t.description ?? '',
        chips: t.chips ?? [],
    })),
);

const faqs = computed(() =>
    (props.section?.faq ?? []).map((f) => ({ q: f.question, a: f.answer })),
);

const howItWorksSteps = computed(() => props.section?.how_it_works ?? []);

// ─── Find matching packages from DB — bisa lebih dari satu alternatif per Tipe+Budget ───
const selectedAltIndex = ref(0);

const candidatePackages = computed(() => {
    if (
        !selectedBudget.value ||
        !selectedKebutuhan.value ||
        !props.packages?.length
    )
        return [];
    // Backend (PcPackageService::formatForBuilder) sudah ->orderBy('type')->orderBy('order'),
    // jadi urutan array ini otomatis ikut `order` tanpa perlu di-sort ulang di sini.
    return props.packages.filter(
        (p) =>
            p.type === selectedKebutuhan.value &&
            p.budget_tier === selectedBudget.value &&
            // Paket lama bisa saja belum punya kategori builder — jangan disembunyikan.
            (!p.builder_category_id ||
                !selectedBuilderCategory.value ||
                p.builder_category_id === selectedBuilderCategory.value),
    );
});

watch([selectedBudget, selectedKebutuhan], () => {
    selectedAltIndex.value = 0;
});

const currentPackage = computed(
    () => candidatePackages.value[selectedAltIndex.value] ?? null,
);

// Template aliases to keep template unchanged
const currentPackageLabel = computed(() => currentPackage.value?.name ?? '');
const currentPackageBadge = computed(() => currentPackage.value?.badge ?? '');
const currentPackageComponents = computed(
    () => currentPackage.value?.components ?? {},
);

// Slot bisa berisi beberapa komponen (Storage = SSD + HDD), jadi tabel rekomendasi
// merender per komponen, urut sesuai urutan slot baku.
const flatComponents = computed(() =>
    slots.value.flatMap((s) => currentPackageComponents.value[s.key] ?? []),
);
const currentPackageTotalPrice = computed(
    () => currentPackage.value?.total_price ?? 0,
);

// Stok kurang dari qty paket juga dihitung habis — pesanannya tetap tidak bisa dipenuhi utuh.
const isCompOut = (c: DbComponent) => c.stock < c.qty;
const outOfStockComponents = computed(() =>
    flatComponents.value.filter(isCompOut),
);
const hasPackage = computed(() => !!currentPackage.value);
const noPackageForSelection = computed(
    () =>
        !!selectedBudget.value &&
        !!selectedKebutuhan.value &&
        !currentPackage.value,
);

// ─── Cek paket lewat kode (dari admin/sales), langsung lompat ke Rekomendasi ───
const codeInput = ref('');
const codeError = ref('');

const lookupCode = async () => {
    const code = codeInput.value.trim().toUpperCase();
    if (!code) return;

    const pkg = props.packages?.find((p) => p.code === code);
    if (!pkg) {
        codeError.value =
            'Kode paket tidak ditemukan. Coba cek lagi kodenya, atau konsultasikan via WhatsApp.';
        return;
    }

    codeError.value = '';
    selectedBuilderCategory.value = pkg.builder_category_id;
    selectedBudget.value = pkg.budget_tier;
    selectedKebutuhan.value = pkg.type;
    // watch([selectedBudget, selectedKebutuhan]) di atas reset selectedAltIndex ke 0 — tunggu itu
    // selesai dulu baru arahkan ke paket yang sesuai kodenya (bisa jadi bukan alternatif pertama).
    await nextTick();
    const idx = candidatePackages.value.findIndex((p) => p.id === pkg.id);
    selectedAltIndex.value = idx >= 0 ? idx : 0;
    currentStep.value = 4;
};

// ─── Rakit Sendiri — pilih bebas komponen per slot, simpan ke akun kalau login ───
const builderMode = ref<'recommend' | 'custom'>('recommend');

/** Satu tab rakit per kategori builder — labelnya sama dengan judul panelnya. */
const buildTabs = computed(() =>
    (props.builderCategories ?? []).map((c) => ({
        id: c.id,
        label: `Rakit ${c.name}`,
    })),
);

const activeCategoryId = ref(props.activeBuilderCategoryId ?? '');
const activeCategoryName = computed(
    () =>
        (props.builderCategories ?? []).find(
            (c) => c.id === activeCategoryId.value,
        )?.name ?? '',
);

// Rakitannya tetap satu — yang berganti cuma daftar komponen yang boleh dipilih,
// karena aturan kompatibilitas beda per kategori builder.
const switchingCategory = ref(false);
const openBuildTab = (id: string) => {
    builderMode.value = 'custom';
    if (id === activeCategoryId.value) return;

    activeCategoryId.value = id;
    switchingCategory.value = true;
    router.reload({
        only: ['products', 'slotDefs', 'activeBuilderCategoryId'],
        data: { builder_category_id: id },
        onFinish: () => (switchingCategory.value = false),
    });
};

interface CustomItem {
    component_slot: string;
    product_sku_id: string | null;
    quantity: number;
}

const emptyCustomItems = (): CustomItem[] =>
    slots.value.map((s) => ({
        component_slot: s.key,
        product_sku_id: null,
        quantity: 1,
    }));

const customItems = ref<CustomItem[]>(emptyCustomItems());
const buildName = ref('');
const buildSaved = ref(false);

/**
 * Pindah tab mengganti daftar slot. Pilihan di slot yang sama-sama ada tetap terbawa
 * (perilaku lama), slot baru dapat baris kosong, dan baris milik slot yang tidak ada
 * di kategori ini dibuang — kalau dibiarkan ia tak terlihat tapi ikut tersimpan.
 */
watch(slots, (next) => {
    const keys = new Set(next.map((s) => s.key));

    const kept = customItems.value.filter((i) => keys.has(i.component_slot));
    const missing = next
        .filter((s) => !kept.some((i) => i.component_slot === s.key))
        .map((s) => ({
            component_slot: s.key,
            product_sku_id: null,
            quantity: 1,
        }));

    customItems.value = [...kept, ...missing].sort(
        (a, b) =>
            next.findIndex((s) => s.key === a.component_slot) -
            next.findIndex((s) => s.key === b.component_slot),
    );
});

const customSkuById = (id: string | null): SkuOption | undefined =>
    id ? (props.products ?? []).find((p) => p.id === id) : undefined;

/** Baris satu slot + posisinya di `customItems`. Slot multi bisa punya beberapa. */
const customRows = (slotKey: string) =>
    customItems.value
        .map((item, index) => ({ item, index }))
        .filter((r) => r.item.component_slot === slotKey);

/** Komponen pertama yang terisi — acuan filter kompatibilitas slot lain. */
const selectedCustomSku = (slotKey: string): SkuOption | undefined =>
    customSkuById(
        customRows(slotKey).find((r) => r.item.product_sku_id)?.item
            .product_sku_id ?? null,
    );

const setCustomSkuAt = (index: number, skuId: string | null) => {
    const item = customItems.value[index];
    if (item) item.product_sku_id = skuId;
};

const setCustomQtyAt = (index: number, qty: number) => {
    const item = customItems.value[index];
    if (item) item.quantity = qty;
};

const addCustomRow = (slotKey: string) => {
    const rows = customRows(slotKey);
    const after = rows.length
        ? rows[rows.length - 1].index
        : customItems.value.length - 1;
    customItems.value.splice(after + 1, 0, {
        component_slot: slotKey,
        product_sku_id: null,
        quantity: 1,
    });
};

const removeCustomRow = (index: number) => {
    const slotKey = customItems.value[index]?.component_slot;
    // Baris terakhir sebuah slot dikosongkan, bukan dihapus — slot harus tetap ada.
    if (customRows(slotKey).length <= 1) {
        setCustomSkuAt(index, null);
        setCustomQtyAt(index, 1);
        return;
    }
    customItems.value.splice(index, 1);
};

const resetCustomBuild = () => {
    customItems.value = emptyCustomItems();
    buildName.value = '';
};

// Toggle kompatibilitas — saat aktif, pilihan slot lain difilter ketat ke produk yang
// terdaftar kompatibel dengan komponen yang sudah dipilih (logic di usePcCompat).
const {
    enforce: enforceCompat,
    optionsForSlot: customOptionsForSlot,
    filterHint: customSlotFilterHint,
} = usePcCompat<SkuOption>(
    () => props.products ?? [],
    selectedCustomSku,
    () => slots.value,
    () => slotCategories.value,
);

const customTotalPrice = computed(() =>
    customItems.value.reduce(
        (sum, item) =>
            sum +
            (customSkuById(item.product_sku_id)?.price ?? 0) *
                (item.quantity || 1),
        0,
    ),
);

// Tidak ada slot wajib — build cuma perlu berisi minimal satu komponen.
const customHasItems = computed(() =>
    customItems.value.some((i) => !!i.product_sku_id),
);

const buildForm = useForm({
    name: '',
    builder_category_id: '' as string,
    items: [] as CustomItem[],
});

const saveCustomBuild = () => {
    buildForm.name = buildName.value;
    buildForm.builder_category_id = activeCategoryId.value;
    buildForm.items = customItems.value.filter(
        (i) => i.product_sku_id !== null,
    );
    buildForm.post(route('pc-builds.store'), {
        preserveScroll: true,
        onSuccess: () => {
            buildSaved.value = true;
            setTimeout(() => {
                buildSaved.value = false;
            }, 2500);
        },
    });
};

const addCustomToCart = () => {
    customItems.value.forEach((item) => {
        const sku = customSkuById(item.product_sku_id);
        if (!sku) return;
        for (let n = 0; n < (item.quantity || 1); n++) {
            addItem({
                id: sku.product_id,
                name: sku.name,
                price: sku.price,
                image: sku.image_url ?? '/images/default.jpg',
                brand: sku.brand,
            });
        }
    });
    addedToCart.value = true;
    setTimeout(() => {
        addedToCart.value = false;
    }, 2500);
};

const fmt = (n: number) => 'Rp ' + Math.round(n).toLocaleString('id-ID');

const stepClass = (step: number) => {
    if (step < currentStep.value) return 'completed';
    if (step === currentStep.value) return 'active';
    return '';
};

const dividerDone = (after: number) => currentStep.value > after;

const selectBudget = (key: string) => {
    selectedBudget.value = key;
};
const selectKebutuhan = (key: string) => {
    selectedKebutuhan.value = key;
};
const selectBuilderCategory = (id: string) => {
    selectedBuilderCategory.value = id;
};

/** Angka kecil di kartu kategori — biar pengunjung tahu mana yang berisi. */
const packageCountFor = (id: string) =>
    (props.packages ?? []).filter((p) => p.builder_category_id === id).length;

const goToBudget = () => {
    if (selectedBuilderCategory.value) currentStep.value = 2;
};
const goToKebutuhan = () => {
    if (selectedBudget.value) currentStep.value = 3;
};
const goToHasil = () => {
    if (selectedKebutuhan.value) currentStep.value = 4;
};
const backToKategori = () => {
    currentStep.value = 1;
};
const backToBudget = () => {
    currentStep.value = 2;
};
const backToKebutuhan = () => {
    currentStep.value = 3;
};

const reset = () => {
    selectedBuilderCategory.value = null;
    selectedBudget.value = null;
    selectedKebutuhan.value = null;
    currentStep.value = 1;
    addedToCart.value = false;
};

const addAllToCart = () => {
    if (!currentPackage.value || outOfStockComponents.value.length) return;
    Object.values(currentPackage.value.components)
        .flat()
        .forEach((c) => {
            for (let n = 0; n < (c.qty || 1); n++) {
                addItem({
                    id: c.product_id,
                    name: c.name,
                    price: c.price,
                    image: c.image,
                    brand: c.brand,
                });
            }
        });
    addedToCart.value = true;
    setTimeout(() => {
        addedToCart.value = false;
    }, 2500);
};

const toggleFaq = (idx: number) => {
    openFaq.value = openFaq.value === idx ? null : idx;
};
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
                        <div
                            class="jp-badge jp-badge-new"
                            style="
                                margin: 0 auto var(--jp-space-4);
                                width: fit-content;
                            "
                        >
                            <i
                                class="fa-solid fa-screwdriver-wrench"
                                aria-hidden="true"
                            ></i>
                            {{ section?.hero_badge }}
                        </div>
                        <h1 class="jp-builder-hero-title">
                            {{ section?.hero_title }}
                        </h1>
                        <p class="jp-builder-hero-desc">
                            {{ section?.hero_desc }}
                        </p>
                        <div class="jp-builder-hero-badges">
                            <span class="jp-builder-hero-badge"
                                ><i class="fa-solid fa-shield-halved"></i>
                                Garansi Resmi</span
                            >
                            <span class="jp-builder-hero-badge"
                                ><i class="fa-solid fa-screwdriver-wrench"></i>
                                Rakit PC Gratis</span
                            >
                            <span class="jp-builder-hero-badge"
                                ><i class="fa-brands fa-whatsapp"></i>
                                Konsultasi Gratis</span
                            >
                            <span class="jp-builder-hero-badge"
                                ><i class="fa-solid fa-truck-fast"></i> Same-Day
                                Jakarta</span
                            >
                        </div>
                    </div>
                </div>
            </section>

            <!-- Mode Toggle -->
            <section
                class="jp-section"
                style="padding-top: var(--jp-space-6); padding-bottom: 0"
                aria-label="Pilih mode rakit PC"
            >
                <div class="jp-container">
                    <div
                        style="
                            display: flex;
                            gap: var(--jp-space-2);
                            justify-content: center;
                            flex-wrap: wrap;
                        "
                    >
                        <button
                            type="button"
                            class="jp-btn"
                            :class="
                                builderMode === 'recommend'
                                    ? 'jp-btn-primary'
                                    : 'jp-btn-ghost'
                            "
                            @click="builderMode = 'recommend'"
                        >
                            <i
                                class="fa-solid fa-wand-magic-sparkles"
                                aria-hidden="true"
                            ></i>
                            Rekomendasi Otomatis
                        </button>
                        <button
                            v-for="tab in buildTabs"
                            :key="tab.id"
                            type="button"
                            class="jp-btn"
                            :class="
                                builderMode === 'custom' &&
                                activeCategoryId === tab.id
                                    ? 'jp-btn-primary'
                                    : 'jp-btn-ghost'
                            "
                            @click="openBuildTab(tab.id)"
                        >
                            <i
                                class="fa-solid fa-screwdriver-wrench"
                                aria-hidden="true"
                            ></i>
                            {{ tab.label }}
                        </button>
                    </div>
                </div>
            </section>

            <!-- Cek Kode Paket -->
            <section
                v-if="builderMode === 'recommend'"
                class="jp-section"
                style="
                    padding-top: var(--jp-space-6);
                    padding-bottom: var(--jp-space-6);
                "
                aria-label="Cek kode paket"
            >
                <div class="jp-container">
                    <div
                        style="
                            max-width: 520px;
                            margin: 0 auto;
                            background: var(--jp-bg-surface);
                            border: var(--jp-border-width) solid
                                var(--jp-border-color);
                            border-radius: var(--jp-radius-lg);
                            padding: var(--jp-space-5);
                            text-align: center;
                        "
                    >
                        <p
                            style="
                                font-size: var(--jp-text-sm);
                                font-weight: 600;
                                margin-bottom: var(--jp-space-3);
                            "
                        >
                            <i
                                class="fa-solid fa-ticket"
                                aria-hidden="true"
                                style="
                                    color: var(--jp-primary);
                                    margin-right: 6px;
                                "
                            ></i>
                            Punya Kode Paket?
                        </p>
                        <div style="display: flex; gap: var(--jp-space-2)">
                            <input
                                v-model="codeInput"
                                type="text"
                                placeholder="Contoh: GMR5JT01"
                                style="
                                    flex: 1;
                                    text-transform: uppercase;
                                    padding: 0.625rem 0.875rem;
                                    border-radius: var(--jp-radius-md);
                                    border: var(--jp-border-width) solid
                                        var(--jp-border-color);
                                    font-size: var(--jp-text-sm);
                                "
                                maxlength="15"
                                @keydown.enter.prevent="lookupCode"
                                aria-label="Kode paket"
                            />
                            <button
                                class="jp-btn jp-btn-primary"
                                type="button"
                                @click="lookupCode"
                                aria-label="Cek paket"
                            >
                                <i
                                    class="fa-solid fa-magnifying-glass"
                                    aria-hidden="true"
                                ></i>
                                Cek
                            </button>
                        </div>
                        <p
                            v-if="codeError"
                            style="
                                color: var(--jp-danger, #dc2626);
                                font-size: var(--jp-text-xs);
                                margin-top: var(--jp-space-2);
                            "
                        >
                            {{ codeError }}
                        </p>
                    </div>
                </div>
            </section>

            <!-- Progress Steps -->
            <div
                v-if="builderMode === 'recommend'"
                class="jp-builder-progress"
                role="navigation"
                aria-label="Langkah konfigurasi PC"
            >
                <div class="jp-container">
                    <div class="jp-builder-progress-inner">
                        <div
                            :class="['jp-builder-progress-step', stepClass(1)]"
                            :aria-current="
                                currentStep === 1 ? 'step' : undefined
                            "
                        >
                            <div class="jp-step-num">
                                <i
                                    v-if="currentStep > 1"
                                    class="fa-solid fa-check"
                                    style="font-size: 10px"
                                ></i>
                                <span v-else>1</span>
                            </div>
                            <span class="jp-builder-progress-step-label"
                                >Kategori</span
                            >
                        </div>
                        <div
                            :class="[
                                'jp-builder-progress-divider',
                                { done: dividerDone(1) },
                            ]"
                        ></div>
                        <div
                            :class="['jp-builder-progress-step', stepClass(2)]"
                            :aria-current="
                                currentStep === 2 ? 'step' : undefined
                            "
                        >
                            <div class="jp-step-num">
                                <i
                                    v-if="currentStep > 2"
                                    class="fa-solid fa-check"
                                    style="font-size: 10px"
                                ></i>
                                <span v-else>2</span>
                            </div>
                            <span class="jp-builder-progress-step-label"
                                >Budget</span
                            >
                        </div>
                        <div
                            :class="[
                                'jp-builder-progress-divider',
                                { done: dividerDone(2) },
                            ]"
                        ></div>
                        <div
                            :class="['jp-builder-progress-step', stepClass(3)]"
                            :aria-current="
                                currentStep === 3 ? 'step' : undefined
                            "
                        >
                            <div class="jp-step-num">
                                <i
                                    v-if="currentStep > 3"
                                    class="fa-solid fa-check"
                                    style="font-size: 10px"
                                ></i>
                                <span v-else>3</span>
                            </div>
                            <span class="jp-builder-progress-step-label"
                                >Kebutuhan</span
                            >
                        </div>
                        <div
                            :class="[
                                'jp-builder-progress-divider',
                                { done: dividerDone(3) },
                            ]"
                        ></div>
                        <div
                            :class="['jp-builder-progress-step', stepClass(4)]"
                            :aria-current="
                                currentStep === 4 ? 'step' : undefined
                            "
                        >
                            <div class="jp-step-num">4</div>
                            <span class="jp-builder-progress-step-label"
                                >Rekomendasi</span
                            >
                        </div>
                    </div>
                </div>
            </div>

            <!-- Builder Panels -->
            <section
                v-if="builderMode === 'recommend'"
                class="jp-section"
                aria-label="Form konfigurasi PC"
            >
                <div class="jp-container">
                    <div class="jp-builder-panels">
                        <!-- Panel 1: Pilih Kategori -->
                        <div
                            v-if="currentStep === 1"
                            class="jp-builder-panel"
                            role="region"
                            aria-label="Pilih kategori PC"
                        >
                            <h2 class="jp-builder-panel-title">
                                Pilih <span class="accent">Kategori</span>
                            </h2>
                            <p class="jp-builder-panel-desc">
                                Mau PC desktop biasa, yang ringkas, atau
                                all-in-one? Rekomendasi paketnya menyesuaikan
                                kategori yang kamu pilih.
                            </p>

                            <div
                                class="jp-option-grid"
                                role="group"
                                aria-label="Pilih kategori PC"
                            >
                                <div
                                    v-for="c in builderCategories ?? []"
                                    :key="c.id"
                                    :class="[
                                        'jp-option-card',
                                        {
                                            active:
                                                selectedBuilderCategory ===
                                                c.id,
                                        },
                                    ]"
                                    role="radio"
                                    :aria-checked="
                                        selectedBuilderCategory === c.id
                                    "
                                    tabindex="0"
                                    @click="selectBuilderCategory(c.id)"
                                    @keydown.enter.prevent="
                                        selectBuilderCategory(c.id)
                                    "
                                    @keydown.space.prevent="
                                        selectBuilderCategory(c.id)
                                    "
                                >
                                    <div class="jp-option-check">
                                        <i class="fa-solid fa-check"></i>
                                    </div>
                                    <div class="jp-option-icon">
                                        <i
                                            class="fa-solid fa-desktop"
                                            aria-hidden="true"
                                        ></i>
                                    </div>
                                    <div class="jp-option-title">
                                        {{ c.name }}
                                    </div>
                                    <div class="jp-option-desc">
                                        {{ packageCountFor(c.id) }} paket
                                        tersedia
                                    </div>
                                </div>
                            </div>

                            <div class="jp-builder-nav">
                                <div></div>
                                <button
                                    class="jp-btn jp-btn-primary jp-btn-lg"
                                    type="button"
                                    :disabled="!selectedBuilderCategory"
                                    @click="goToBudget"
                                    aria-label="Lanjut ke pilih budget"
                                >
                                    Lanjut — Pilih Budget
                                    <i
                                        class="fa-solid fa-arrow-right"
                                        aria-hidden="true"
                                    ></i>
                                </button>
                            </div>
                        </div>

                        <!-- Panel 2: Pilih Budget -->
                        <div
                            v-if="currentStep === 2"
                            class="jp-builder-panel"
                            role="region"
                            aria-label="Pilih budget"
                        >
                            <h2 class="jp-builder-panel-title">
                                Pilih <span class="accent">Budget</span>
                            </h2>
                            <p class="jp-builder-panel-desc">
                                Berapa budget yang kamu siapkan untuk PC baru?
                                Kami akan menyesuaikan komponen terbaik di
                                rentang tersebut.
                            </p>

                            <div
                                class="jp-option-grid"
                                role="group"
                                aria-label="Pilih range budget"
                            >
                                <div
                                    v-for="b in orderedBudgets"
                                    :key="b.key"
                                    :class="[
                                        'jp-option-card',
                                        { active: selectedBudget === b.key },
                                    ]"
                                    role="radio"
                                    :aria-checked="selectedBudget === b.key"
                                    tabindex="0"
                                    @click="selectBudget(b.key)"
                                    @keydown.enter.prevent="selectBudget(b.key)"
                                    @keydown.space.prevent="selectBudget(b.key)"
                                >
                                    <div class="jp-option-check">
                                        <i class="fa-solid fa-check"></i>
                                    </div>
                                    <div
                                        v-if="b.key === popularTier"
                                        class="jp-option-popular"
                                    >
                                        <i
                                            class="fa-solid fa-fire"
                                            aria-hidden="true"
                                        ></i>
                                        Paling Laku
                                    </div>
                                    <div class="jp-option-icon">
                                        <i
                                            :class="b.icon"
                                            aria-hidden="true"
                                        ></i>
                                    </div>
                                    <div class="jp-option-title">
                                        {{ b.title }}
                                    </div>
                                    <div class="jp-option-price">
                                        {{ b.price }}
                                    </div>
                                    <div class="jp-option-desc">
                                        {{ b.desc }}
                                    </div>
                                    <div class="jp-option-tag">{{ b.tag }}</div>
                                </div>
                            </div>

                            <div class="jp-builder-nav">
                                <button
                                    class="jp-btn jp-btn-ghost"
                                    type="button"
                                    @click="backToKategori"
                                    aria-label="Kembali ke pilih kategori"
                                >
                                    <i
                                        class="fa-solid fa-arrow-left"
                                        aria-hidden="true"
                                    ></i>
                                    Kembali
                                </button>
                                <button
                                    class="jp-btn jp-btn-primary jp-btn-lg"
                                    type="button"
                                    :disabled="!selectedBudget"
                                    @click="goToKebutuhan"
                                    aria-label="Lanjut ke pilih kebutuhan"
                                >
                                    Lanjut — Pilih Kebutuhan
                                    <i
                                        class="fa-solid fa-arrow-right"
                                        aria-hidden="true"
                                    ></i>
                                </button>
                            </div>
                        </div>

                        <!-- Panel 3: Pilih Kebutuhan -->
                        <div
                            v-if="currentStep === 3"
                            class="jp-builder-panel"
                            role="region"
                            aria-label="Pilih kebutuhan PC"
                        >
                            <h2 class="jp-builder-panel-title">
                                Untuk Apa <span class="accent">PC-nya?</span>
                            </h2>
                            <p class="jp-builder-panel-desc">
                                Pilih kebutuhan utama PC kamu. Ini membantu kami
                                memilih komponen dengan prioritas yang tepat
                                untuk kamu.
                            </p>

                            <div
                                class="jp-option-grid"
                                role="group"
                                aria-label="Pilih kebutuhan PC"
                            >
                                <div
                                    v-for="k in kebutuhanList"
                                    :key="k.key"
                                    :class="[
                                        'jp-option-card',
                                        { active: selectedKebutuhan === k.key },
                                    ]"
                                    role="radio"
                                    :aria-checked="selectedKebutuhan === k.key"
                                    tabindex="0"
                                    @click="selectKebutuhan(k.key)"
                                    @keydown.enter.prevent="
                                        selectKebutuhan(k.key)
                                    "
                                    @keydown.space.prevent="
                                        selectKebutuhan(k.key)
                                    "
                                >
                                    <div class="jp-option-check">
                                        <i class="fa-solid fa-check"></i>
                                    </div>
                                    <div class="jp-option-icon">
                                        <i
                                            :class="k.icon"
                                            aria-hidden="true"
                                        ></i>
                                    </div>
                                    <div class="jp-option-title">
                                        {{ k.title }}
                                    </div>
                                    <div class="jp-option-price">
                                        {{ k.price }}
                                    </div>
                                    <div class="jp-option-desc">
                                        {{ k.desc }}
                                    </div>
                                    <div
                                        style="
                                            display: flex;
                                            flex-wrap: wrap;
                                            gap: 4px;
                                            margin-top: 4px;
                                        "
                                    >
                                        <span
                                            v-for="chip in k.chips"
                                            :key="chip"
                                            class="jp-spec-chip"
                                            >{{ chip }}</span
                                        >
                                    </div>
                                </div>
                            </div>

                            <div class="jp-builder-nav">
                                <button
                                    class="jp-btn jp-btn-ghost"
                                    type="button"
                                    @click="backToBudget"
                                    aria-label="Kembali ke pilih budget"
                                >
                                    <i
                                        class="fa-solid fa-arrow-left"
                                        aria-hidden="true"
                                    ></i>
                                    Kembali
                                </button>
                                <button
                                    class="jp-btn jp-btn-primary jp-btn-lg"
                                    type="button"
                                    :disabled="!selectedKebutuhan"
                                    @click="goToHasil"
                                    aria-label="Lihat rekomendasi PC"
                                >
                                    Lihat Rekomendasi
                                    <i
                                        class="fa-solid fa-magnifying-glass"
                                        aria-hidden="true"
                                    ></i>
                                </button>
                            </div>
                        </div>

                        <!-- Panel 4: Rekomendasi -->
                        <div
                            v-if="currentStep === 4"
                            class="jp-builder-panel"
                            role="region"
                            aria-label="Rekomendasi komponen PC"
                        >
                            <div
                                style="
                                    display: flex;
                                    align-items: center;
                                    gap: var(--jp-space-4);
                                    margin-bottom: var(--jp-space-6);
                                "
                            >
                                <div>
                                    <h2 class="jp-builder-panel-title">
                                        Rekomendasi
                                        <span class="accent">Terbaik</span>
                                    </h2>
                                    <p
                                        class="jp-builder-panel-desc"
                                        style="margin-bottom: 0"
                                    >
                                        Berdasarkan pilihanmu — ini komponen
                                        yang kami rekomendasikan.
                                    </p>
                                </div>
                                <button
                                    class="jp-btn jp-btn-ghost jp-btn-sm"
                                    type="button"
                                    style="flex-shrink: 0"
                                    @click="reset"
                                    aria-label="Reset dan mulai ulang"
                                >
                                    <i
                                        class="fa-solid fa-rotate-left"
                                        aria-hidden="true"
                                    ></i>
                                    Reset
                                </button>
                            </div>

                            <!-- No package found state -->
                            <div
                                v-if="noPackageForSelection"
                                style="
                                    text-align: center;
                                    padding: var(--jp-space-8);
                                    color: var(--jp-gray-500);
                                "
                            >
                                <i
                                    class="fa-solid fa-box-open"
                                    style="
                                        font-size: 2.5rem;
                                        opacity: 0.3;
                                        display: block;
                                        margin-bottom: 1rem;
                                    "
                                ></i>
                                <p style="font-size: var(--jp-text-sm)">
                                    Paket untuk pilihan ini belum tersedia.<br />Hubungi
                                    kami untuk konsultasi langsung.
                                </p>
                            </div>

                            <!-- Alternatif paket lain untuk Tipe+Budget yang sama -->
                            <div
                                v-if="candidatePackages.length > 1"
                                style="
                                    display: flex;
                                    flex-wrap: wrap;
                                    gap: var(--jp-space-2);
                                    margin-bottom: var(--jp-space-4);
                                "
                            >
                                <button
                                    v-for="(pkg, i) in candidatePackages"
                                    :key="pkg.id"
                                    type="button"
                                    class="jp-btn jp-btn-sm"
                                    :class="
                                        i === selectedAltIndex
                                            ? 'jp-btn-primary'
                                            : 'jp-btn-ghost'
                                    "
                                    @click="selectedAltIndex = i"
                                >
                                    {{ pkg.name }}
                                </button>
                            </div>

                            <div class="jp-pkg-card" v-if="hasPackage">
                                <div class="jp-pkg-card-header">
                                    <div>
                                        <div class="jp-pkg-title">
                                            {{ currentPackageLabel }}
                                        </div>
                                        <div
                                            style="
                                                font-size: var(--jp-text-xs);
                                                color: var(--jp-gray-500);
                                                margin-top: 4px;
                                            "
                                        >
                                            Budget: {{ selectedBudget }} ·
                                            Kebutuhan: {{ selectedKebutuhan }}
                                        </div>
                                    </div>
                                    <span
                                        v-if="currentPackageBadge"
                                        class="jp-badge jp-badge-hot"
                                        >{{ currentPackageBadge }}</span
                                    >
                                </div>
                                <div
                                    v-if="outOfStockComponents.length"
                                    role="alert"
                                    style="
                                        margin: 10px 0;
                                        padding: 10px 12px;
                                        border: 1px solid #fca5a5;
                                        border-radius: 8px;
                                        background: #fef2f2;
                                        color: #b91c1c;
                                        font-size: var(--jp-text-xs);
                                        line-height: 1.5;
                                    "
                                >
                                    ⚠ {{ outOfStockComponents.length }} komponen
                                    stoknya habis:
                                    <strong>{{
                                        outOfStockComponents
                                            .map((c) => c.name)
                                            .join(', ')
                                    }}</strong
                                    >. Harap ganti dengan komponen lain lewat
                                    Kustomisasi sebelum melanjutkan.
                                </div>
                                <div
                                    aria-live="polite"
                                    aria-label="Daftar komponen rekomendasi"
                                >
                                    <div
                                        v-for="comp in flatComponents"
                                        :key="comp.item_id"
                                        class="jp-builder-comp-row"
                                    >
                                        <div class="jp-builder-comp-slot">
                                            {{ comp.slot.toUpperCase() }}
                                        </div>
                                        <div
                                            class="jp-builder-comp-info"
                                            style="
                                                display: flex;
                                                align-items: center;
                                                gap: 10px;
                                                flex: 1;
                                            "
                                        >
                                            <img
                                                v-if="comp.image"
                                                :src="comp.image"
                                                :alt="comp.name"
                                                style="
                                                    width: 36px;
                                                    height: 36px;
                                                    object-fit: contain;
                                                    border-radius: 6px;
                                                    border: 1px solid
                                                        var(--jp-border-color);
                                                    flex-shrink: 0;
                                                "
                                            />
                                            <div>
                                                <div
                                                    class="jp-builder-comp-brand"
                                                >
                                                    {{ comp.brand }}
                                                </div>
                                                <Link
                                                    :href="`/product/${comp.product_id}`"
                                                    class="jp-builder-comp-name"
                                                    style="
                                                        color: inherit;
                                                        text-decoration: none;
                                                    "
                                                    @click.stop
                                                >
                                                    {{ comp.name }}
                                                    <span
                                                        v-if="comp.qty > 1"
                                                        style="
                                                            font-weight: 700;
                                                            color: var(
                                                                --jp-primary
                                                            );
                                                        "
                                                        >× {{ comp.qty }}</span
                                                    >
                                                </Link>
                                                <div
                                                    v-if="isCompOut(comp)"
                                                    style="
                                                        display: inline-block;
                                                        margin-top: 3px;
                                                        padding: 1px 7px;
                                                        border-radius: 20px;
                                                        background: #ef4444;
                                                        color: #fff;
                                                        font-size: 10px;
                                                        font-weight: 700;
                                                    "
                                                >
                                                    Stok habis
                                                </div>
                                            </div>
                                        </div>
                                        <div
                                            style="
                                                text-align: right;
                                                flex-shrink: 0;
                                            "
                                        >
                                            <div
                                                class="jp-builder-comp-price"
                                                :class="{
                                                    'jp-price-sale':
                                                        comp.orig_price,
                                                }"
                                            >
                                                {{ fmt(comp.price * comp.qty) }}
                                            </div>
                                            <div
                                                v-if="comp.orig_price"
                                                style="
                                                    font-size: 10px;
                                                    color: var(--jp-gray-400);
                                                    text-decoration: line-through;
                                                "
                                            >
                                                {{ fmt(comp.orig_price) }}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="jp-builder-total-row">
                                    <span class="jp-builder-total-label"
                                        >Estimasi Total</span
                                    >
                                    <span
                                        class="jp-builder-total-price jp-price jp-price-sale"
                                        >{{
                                            fmt(currentPackageTotalPrice)
                                        }}</span
                                    >
                                </div>
                            </div>

                            <div
                                style="
                                    display: flex;
                                    flex-direction: column;
                                    gap: var(--jp-space-3);
                                "
                            >
                                <button
                                    class="jp-btn jp-btn-accent jp-btn-lg jp-btn-block"
                                    type="button"
                                    :disabled="
                                        addedToCart ||
                                        outOfStockComponents.length > 0
                                    "
                                    @click="addAllToCart"
                                    aria-label="Tambah semua komponen ke keranjang"
                                >
                                    <i
                                        :class="
                                            addedToCart
                                                ? 'fa-solid fa-check'
                                                : 'fa-solid fa-cart-plus'
                                        "
                                        aria-hidden="true"
                                    ></i>
                                    {{
                                        outOfStockComponents.length
                                            ? 'Ada Komponen Habis'
                                            : addedToCart
                                              ? 'Ditambahkan!'
                                              : 'Tambah Semua ke Keranjang'
                                    }}
                                </button>
                                <a
                                    href="https://wa.me/6281280097479?text=Halo%20Jaya%20PC%2C%20saya%20sudah%20coba%20PC%20Configurator%20dan%20ingin%20konsultasi%20lebih%20lanjut"
                                    class="jp-btn jp-btn-wa jp-btn-lg jp-btn-block"
                                    target="_blank"
                                    rel="noopener"
                                    aria-label="Konsultasi rekomendasi ini via WhatsApp"
                                >
                                    <i
                                        class="fa-brands fa-whatsapp"
                                        aria-hidden="true"
                                    ></i>
                                    Konsultasi via WhatsApp
                                </a>
                            </div>

                            <div
                                style="
                                    margin-top: var(--jp-space-5);
                                    padding: var(--jp-space-4);
                                    background: var(--jp-bg-surface);
                                    border-radius: var(--jp-radius-lg);
                                    border: var(--jp-border-width) solid
                                        var(--jp-border-color);
                                "
                            >
                                <p
                                    style="
                                        font-size: var(--jp-text-xs);
                                        color: var(--jp-gray-500);
                                        margin: 0;
                                        line-height: var(--jp-lh-relaxed);
                                    "
                                >
                                    <i
                                        class="fa-solid fa-circle-info"
                                        aria-hidden="true"
                                        style="
                                            color: var(--jp-primary);
                                            margin-right: 4px;
                                        "
                                    ></i>
                                    Estimasi harga bisa berubah sewaktu-waktu.
                                    Konsultasikan via WhatsApp untuk mendapat
                                    harga terbaru dan rekomendasi yang lebih
                                    spesifik sesuai game atau software yang kamu
                                    gunakan.
                                </p>
                            </div>

                            <div class="jp-builder-nav">
                                <button
                                    class="jp-btn jp-btn-ghost"
                                    type="button"
                                    @click="backToKebutuhan"
                                    aria-label="Kembali ke pilih kebutuhan"
                                >
                                    <i
                                        class="fa-solid fa-arrow-left"
                                        aria-hidden="true"
                                    ></i>
                                    Ubah Pilihan
                                </button>
                                <Link
                                    href="/cart"
                                    class="jp-btn jp-btn-primary jp-btn-lg"
                                    aria-label="Lihat keranjang belanja"
                                >
                                    <i
                                        class="fa-solid fa-bag-shopping"
                                        aria-hidden="true"
                                    ></i>
                                    Lihat Keranjang
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Rakit Sendiri -->
            <section
                v-if="builderMode === 'custom'"
                class="jp-section"
                aria-label="Rakit PC sendiri"
            >
                <div class="jp-container">
                    <div class="jp-builder-panels">
                        <div
                            class="jp-builder-panel"
                            role="region"
                            aria-label="Pilih komponen sendiri"
                        >
                            <div
                                style="
                                    display: flex;
                                    align-items: flex-start;
                                    justify-content: space-between;
                                    gap: var(--jp-space-4);
                                    flex-wrap: wrap;
                                "
                            >
                                <div>
                                    <h2 class="jp-builder-panel-title">
                                        Rakit
                                        <span class="accent">{{
                                            activeCategoryName || 'Sendiri'
                                        }}</span>
                                    </h2>
                                    <p class="jp-builder-panel-desc">
                                        Pilih bebas komponen yang kamu mau —
                                        merek dan model terserah kamu. Pilihan
                                        komponen mengikuti kompatibilitas
                                        <strong>{{ activeCategoryName }}</strong
                                        >.
                                        <span
                                            v-if="switchingCategory"
                                            style="color: var(--jp-primary)"
                                            >Memuat komponen…</span
                                        >
                                    </p>
                                </div>
                                <button
                                    class="jp-btn jp-btn-ghost jp-btn-sm"
                                    type="button"
                                    style="flex-shrink: 0"
                                    @click="resetCustomBuild"
                                    aria-label="Reset pilihan komponen"
                                >
                                    <i
                                        class="fa-solid fa-rotate-left"
                                        aria-hidden="true"
                                    ></i>
                                    Reset
                                </button>
                            </div>

                            <div
                                style="
                                    display: flex;
                                    align-items: center;
                                    gap: 0.75rem;
                                    margin: var(--jp-space-4) 0;
                                    padding: var(--jp-space-3) var(--jp-space-4);
                                    background: var(--jp-bg-surface);
                                    border: var(--jp-border-width) solid
                                        var(--jp-border-color);
                                    border-radius: var(--jp-radius-lg);
                                "
                            >
                                <button
                                    type="button"
                                    role="switch"
                                    :aria-checked="enforceCompat"
                                    @click="enforceCompat = !enforceCompat"
                                    :style="{
                                        position: 'relative',
                                        display: 'inline-flex',
                                        alignItems: 'center',
                                        width: '38px',
                                        height: '22px',
                                        borderRadius: '9999px',
                                        flexShrink: '0',
                                        border:
                                            '1px solid ' +
                                            (enforceCompat
                                                ? 'var(--jp-primary)'
                                                : 'var(--jp-border-color)'),
                                        background: enforceCompat
                                            ? 'var(--jp-primary)'
                                            : 'var(--jp-gray-200)',
                                        transition:
                                            'background .15s, border-color .15s',
                                        cursor: 'pointer',
                                        padding: '0',
                                    }"
                                    aria-label="Aktifkan kompatibilitas"
                                >
                                    <span
                                        :style="{
                                            position: 'absolute',
                                            top: '2px',
                                            left: enforceCompat
                                                ? '17px'
                                                : '2px',
                                            width: '16px',
                                            height: '16px',
                                            borderRadius: '9999px',
                                            background: '#fff',
                                            boxShadow:
                                                '0 1px 2px rgba(0,0,0,.25)',
                                            transition: 'left .15s',
                                        }"
                                    ></span>
                                </button>
                                <label
                                    style="
                                        font-size: var(--jp-text-sm);
                                        cursor: pointer;
                                        margin: 0;
                                    "
                                    @click="enforceCompat = !enforceCompat"
                                >
                                    <strong>Aktifkan Kompatibilitas</strong>
                                    <span
                                        style="
                                            color: var(--jp-gray-500);
                                            font-weight: 400;
                                        "
                                    >
                                        —
                                        {{
                                            enforceCompat
                                                ? 'pilihan dibatasi ke komponen yang kompatibel'
                                                : 'semua produk tampil bebas'
                                        }}
                                    </span>
                                </label>
                            </div>

                            <div
                                style="
                                    display: flex;
                                    flex-direction: column;
                                    gap: 0.75rem;
                                    margin-bottom: var(--jp-space-5);
                                "
                            >
                                <template v-for="slot in slots" :key="slot.key">
                                    <ComponentSlotPicker
                                        v-for="(row, i) in customRows(slot.key)"
                                        :key="row.index"
                                        :slot="slot"
                                        :selected-sku="
                                            customSkuById(
                                                row.item.product_sku_id,
                                            )
                                        "
                                        :options="
                                            customOptionsForSlot(slot.key)
                                        "
                                        :has-error="false"
                                        :filter-hint="
                                            i === 0
                                                ? customSlotFilterHint(slot.key)
                                                : null
                                        "
                                        :qty="row.item.quantity"
                                        :hide-label="i > 0"
                                        :removable="
                                            customRows(slot.key).length > 1
                                        "
                                        @select="
                                            (id) =>
                                                setCustomSkuAt(row.index, id)
                                        "
                                        @update:qty="
                                            (q) => setCustomQtyAt(row.index, q)
                                        "
                                        @remove="removeCustomRow(row.index)"
                                    />
                                    <button
                                        v-if="
                                            slot.multi &&
                                            !!selectedCustomSku(slot.key)
                                        "
                                        :key="`add-${slot.key}`"
                                        type="button"
                                        class="jp-add-slot-row"
                                        @click="addCustomRow(slot.key)"
                                    >
                                        + Tambah {{ slot.short }}
                                    </button>
                                </template>
                            </div>

                            <div
                                style="
                                    margin-bottom: var(--jp-space-5);
                                    padding: var(--jp-space-4);
                                    background: var(--jp-bg-surface);
                                    border-radius: var(--jp-radius-lg);
                                    border: var(--jp-border-width) solid
                                        var(--jp-border-color);
                                    display: flex;
                                    justify-content: space-between;
                                    align-items: center;
                                "
                            >
                                <span style="font-weight: 600"
                                    >Estimasi Total</span
                                >
                                <span
                                    class="jp-price jp-price-sale"
                                    style="font-size: var(--jp-text-lg)"
                                    >{{ fmt(customTotalPrice) }}</span
                                >
                            </div>

                            <div
                                style="
                                    display: flex;
                                    flex-direction: column;
                                    gap: var(--jp-space-3);
                                "
                            >
                                <button
                                    class="jp-btn jp-btn-accent jp-btn-lg jp-btn-block"
                                    type="button"
                                    :disabled="customTotalPrice === 0"
                                    @click="addCustomToCart"
                                    aria-label="Tambah build ke keranjang"
                                >
                                    <i
                                        :class="
                                            addedToCart
                                                ? 'fa-solid fa-check'
                                                : 'fa-solid fa-cart-plus'
                                        "
                                        aria-hidden="true"
                                    ></i>
                                    {{
                                        addedToCart
                                            ? 'Ditambahkan!'
                                            : 'Tambah ke Keranjang'
                                    }}
                                </button>

                                <div
                                    style="
                                        display: flex;
                                        gap: var(--jp-space-2);
                                        flex-wrap: wrap;
                                    "
                                >
                                    <input
                                        v-model="buildName"
                                        type="text"
                                        placeholder="Nama build (contoh: PC Gaming Budget Aku)"
                                        style="
                                            flex: 1;
                                            min-width: 200px;
                                            padding: 0.625rem 0.875rem;
                                            border-radius: var(--jp-radius-md);
                                            border: var(--jp-border-width) solid
                                                var(--jp-border-color);
                                            font-size: var(--jp-text-sm);
                                        "
                                        maxlength="150"
                                        aria-label="Nama build"
                                    />

                                    <a
                                        v-if="!isLoggedIn"
                                        class="jp-btn jp-btn-primary"
                                        href="#"
                                        data-bs-toggle="offcanvas"
                                        data-bs-target="#jpLoginDrawer"
                                        aria-label="Login untuk simpan build"
                                    >
                                        <i
                                            class="fa-solid fa-right-to-bracket"
                                            aria-hidden="true"
                                        ></i>
                                        Login untuk Simpan
                                    </a>
                                    <button
                                        v-else
                                        class="jp-btn jp-btn-primary"
                                        type="button"
                                        :disabled="
                                            !customHasItems ||
                                            !buildName.trim() ||
                                            buildForm.processing
                                        "
                                        @click="saveCustomBuild"
                                        aria-label="Simpan build"
                                    >
                                        <i
                                            :class="
                                                buildSaved
                                                    ? 'fa-solid fa-check'
                                                    : 'fa-solid fa-floppy-disk'
                                            "
                                            aria-hidden="true"
                                        ></i>
                                        {{
                                            buildSaved
                                                ? 'Tersimpan!'
                                                : 'Simpan Build'
                                        }}
                                    </button>
                                </div>
                                <p
                                    v-if="!customHasItems"
                                    style="
                                        font-size: var(--jp-text-xs);
                                        color: var(--jp-gray-500);
                                        margin: 0;
                                    "
                                >
                                    Pilih minimal satu komponen untuk menyimpan
                                    build.
                                </p>
                                <p
                                    v-if="
                                        buildForm.errors.name ||
                                        buildForm.errors.items
                                    "
                                    style="
                                        font-size: var(--jp-text-xs);
                                        color: var(--jp-danger, #dc2626);
                                        margin: 0;
                                    "
                                >
                                    {{
                                        buildForm.errors.name ||
                                        buildForm.errors.items
                                    }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- How It Works -->
            <section
                class="jp-section-surface jp-section-sm"
                aria-labelledby="jpHowTitle"
            >
                <div class="jp-container">
                    <div
                        style="
                            text-align: center;
                            margin-bottom: var(--jp-space-10);
                        "
                    >
                        <div class="jp-section-label d-inline-flex">
                            Cara Kerja
                        </div>
                        <h2 class="jp-section-title" id="jpHowTitle">
                            Semudah <span class="accent">3 Langkah</span>
                        </h2>
                    </div>
                    <div
                        class="jp-configurator-steps"
                        style="max-width: 600px; margin: 0 auto"
                        aria-label="Langkah-langkah konfigurasi"
                    >
                        <div
                            class="jp-config-step"
                            v-for="(step, idx) in howItWorksSteps"
                            :key="idx"
                        >
                            <div
                                class="jp-config-step-number"
                                aria-hidden="true"
                            >
                                {{ String(idx + 1).padStart(2, '0') }}
                            </div>
                            <div class="jp-config-step-content">
                                <div class="jp-config-step-title">
                                    {{ step.title }}
                                </div>
                                <p class="jp-config-step-desc">
                                    {{ step.desc }}
                                </p>
                            </div>
                        </div>
                    </div>
                    <div
                        style="
                            text-align: center;
                            margin-top: var(--jp-space-8);
                        "
                    >
                        <a
                            href="https://wa.me/6281280097479?text=Halo%20Jaya%20PC%2C%20saya%20ingin%20konsultasi%20rakit%20PC"
                            class="jp-btn jp-btn-wa jp-btn-lg"
                            target="_blank"
                            rel="noopener"
                            aria-label="Konsultasi via WhatsApp"
                        >
                            <i
                                class="fa-brands fa-whatsapp"
                                aria-hidden="true"
                            ></i>
                            Konsultasi Langsung via WhatsApp
                        </a>
                    </div>
                </div>
            </section>

            <!-- FAQ -->
            <section
                class="jp-section jp-section-sm"
                aria-labelledby="jpBuilderFaqTitle"
            >
                <div class="jp-container">
                    <div style="max-width: 640px; margin: 0 auto">
                        <div
                            style="
                                text-align: center;
                                margin-bottom: var(--jp-space-8);
                            "
                        >
                            <h2 class="jp-section-title" id="jpBuilderFaqTitle">
                                Pertanyaan
                                <span class="accent">Seputar Rakit PC</span>
                            </h2>
                        </div>
                        <div class="jp-faq-wrap" role="list">
                            <div
                                v-for="(faq, idx) in faqs"
                                :key="idx"
                                :class="[
                                    'jp-faq-item',
                                    { active: openFaq === idx },
                                ]"
                                role="listitem"
                            >
                                <button
                                    class="jp-faq-question"
                                    type="button"
                                    :aria-expanded="openFaq === idx"
                                    @click="toggleFaq(idx)"
                                >
                                    {{ faq.q }}
                                    <div class="jp-faq-icon" aria-hidden="true">
                                        <i
                                            :class="
                                                openFaq === idx
                                                    ? 'fa-solid fa-minus'
                                                    : 'fa-solid fa-plus'
                                            "
                                        ></i>
                                    </div>
                                </button>
                                <div
                                    class="jp-faq-answer"
                                    v-show="openFaq === idx"
                                >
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
