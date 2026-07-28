<script setup lang="ts">
import { useCart } from '@/composables/useCart';
import { usePcCompat, type CompatSku } from '@/composables/usePcCompat';
import { SLOTS } from '@/composables/usePcSlots';
import LandingLayout from '@/layouts/LandingLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

interface BaseComponent {
    slot: string;
    product_id: string;
    sku_id: string;
    name: string;
    brand: string;
    price: number;
    orig_price: number | null;
    image: string;
}
interface Build {
    id: string;
    name: string;
    code: string | null;
    type: string;
    badge: string | null;
    description: string | null;
    components: Record<string, BaseComponent>;
    total_price: number;
}
interface SkuOption extends CompatSku {
    id: string;
    product_id: string;
    name: string;
    brand: string;
    category: string;
    price: number;
    variant: string;
    image_url: string | null;
    specs: { label: string; value: string }[];
    compatible_product_ids: string[];
}

const props = defineProps<{ build: Build; options: SkuOption[] }>();

const { addItem } = useCart();

const fmt = (n: number) => 'Rp ' + Math.round(n).toLocaleString('id-ID');

// Slot yang dipakai build ini, urut sesuai urutan baku PC Builder.
const buildSlots = computed(() =>
    SLOTS.filter((s) => props.build.components[s.key]),
);

// ─── Pilihan user per slot; null = masih pakai bawaan build ───
const picked = ref<Record<string, string | null>>(
    Object.fromEntries(buildSlots.value.map((s) => [s.key, null])),
);

const baseSkuId = (slotKey: string) => props.build.components[slotKey]?.sku_id;

const selectedSku = (slotKey: string): SkuOption | undefined => {
    const id = picked.value[slotKey] ?? baseSkuId(slotKey);
    return props.options.find((o) => o.id === id);
};

const { enforce, optionsForSlot, filterHint } = usePcCompat<SkuOption>(
    () => props.options,
    selectedSku,
);

// ─── Harga ────────────────────────────────────────────────────
const basePrice = (slotKey: string) =>
    props.build.components[slotKey]?.price ?? 0;

/** Selisih harga opsi terhadap komponen bawaan slot — inti gaya Aftershock. */
const delta = (slotKey: string, opt: SkuOption) => opt.price - basePrice(slotKey);

const deltaLabel = (slotKey: string, opt: SkuOption) => {
    const d = delta(slotKey, opt);
    if (d === 0) return 'Termasuk';
    return (d > 0 ? '+ ' : '− ') + fmt(Math.abs(d));
};

const slotPrice = (slotKey: string) =>
    selectedSku(slotKey)?.price ?? basePrice(slotKey);

const totalPrice = computed(() =>
    buildSlots.value.reduce((sum, s) => sum + slotPrice(s.key), 0),
);

const totalDelta = computed(() => totalPrice.value - props.build.total_price);

const changedCount = computed(
    () =>
        buildSlots.value.filter(
            (s) => picked.value[s.key] && picked.value[s.key] !== baseSkuId(s.key),
        ).length,
);

// ─── Interaksi ────────────────────────────────────────────────
const openSlot = ref<string | null>(null);
const query = ref('');

const toggleSlot = (key: string) => {
    openSlot.value = openSlot.value === key ? null : key;
    query.value = '';
};

// Kategori seperti STORAGE bisa berisi ratusan SKU — dicari dulu, dirender secukupnya.
// ponytail: potong di 40 baris, ganti virtual scroll kalau daftar ini jadi keluhan.
const VISIBLE_LIMIT = 40;

const matchedOptions = (slotKey: string) => {
    const all = optionsForSlot(slotKey);
    const q = query.value.trim().toLowerCase();
    if (!q) return all;
    return all.filter(
        (o) =>
            o.name.toLowerCase().includes(q) ||
            o.brand.toLowerCase().includes(q) ||
            o.variant.toLowerCase().includes(q),
    );
};

const visibleOptions = (slotKey: string) =>
    matchedOptions(slotKey).slice(0, VISIBLE_LIMIT);

const hiddenCount = (slotKey: string) =>
    Math.max(0, matchedOptions(slotKey).length - VISIBLE_LIMIT);

const choose = (slotKey: string, skuId: string) => {
    picked.value[slotKey] = skuId === baseSkuId(slotKey) ? null : skuId;
    openSlot.value = null;
};

const resetBuild = () => {
    buildSlots.value.forEach((s) => (picked.value[s.key] = null));
};

const added = ref(false);
const addToCart = () => {
    buildSlots.value.forEach((s) => {
        const sku = selectedSku(s.key);
        const base = props.build.components[s.key];
        addItem({
            id: sku?.product_id ?? base.product_id,
            // SKU spesifik wajib ikut — checkout memakainya untuk stok & harga.
            sku_id: sku?.id ?? base.sku_id,
            name: sku?.name ?? base.name,
            price: sku?.price ?? base.price,
            image: sku?.image_url ?? base.image ?? '/images/default.jpg',
            brand: sku?.brand ?? base.brand,
        });
    });
    added.value = true;
    setTimeout(() => (added.value = false), 2500);
};

const displayName = (slotKey: string) =>
    selectedSku(slotKey)?.name ?? props.build.components[slotKey]?.name ?? '—';

const displayBrand = (slotKey: string) =>
    selectedSku(slotKey)?.brand ?? props.build.components[slotKey]?.brand ?? '';

const displayImage = (slotKey: string) =>
    selectedSku(slotKey)?.image_url ??
    props.build.components[slotKey]?.image ??
    '/images/default.jpg';

const isChanged = (slotKey: string) =>
    !!picked.value[slotKey] && picked.value[slotKey] !== baseSkuId(slotKey);
</script>

<template>
    <Head :title="`${build.name} — Portfolio Jaya PC Jakarta`" />
    <LandingLayout>
        <main id="jp-main-content" class="jp-page-main">
            <!-- Breadcrumb -->
            <div class="jp-breadcrumb-wrap">
                <div class="jp-container">
                    <ol class="jp-breadcrumb-list">
                        <li class="jp-breadcrumb-item">
                            <Link href="/">Beranda</Link>
                        </li>
                        <li class="jp-breadcrumb-item">
                            <Link href="/portfolio">Portfolio</Link>
                        </li>
                        <li class="jp-breadcrumb-item active">{{ build.name }}</li>
                    </ol>
                </div>
            </div>

            <!-- Header -->
            <div class="jp-shop-header">
                <div class="jp-container">
                    <div class="jp-shop-header-inner">
                        <div>
                            <h1 class="jp-shop-page-title">
                                {{ build.name }}
                                <span
                                    v-if="build.badge"
                                    class="jp-badge jp-badge-hot"
                                    >{{ build.badge }}</span
                                >
                            </h1>
                            <p v-if="build.description" class="jp-shop-page-desc">
                                {{ build.description }}
                            </p>
                        </div>
                        <Link
                            href="/portfolio"
                            class="jp-btn jp-btn-outline-primary jp-btn-sm"
                        >
                            <i class="fa-solid fa-arrow-left"></i>
                            Semua build
                        </Link>
                    </div>
                </div>
            </div>

            <section class="jp-section jp-section-sm">
                <div class="jp-container">
                    <div class="jp-pfb-layout">
                        <!-- ── Kiri: konfigurator ── -->
                        <div>
                            <div class="jp-pfb-toolbar">
                                <label class="jp-pfb-compat">
                                    <input type="checkbox" v-model="enforce" />
                                    Hanya tampilkan komponen yang kompatibel
                                </label>
                                <button
                                    v-if="changedCount"
                                    type="button"
                                    class="jp-btn jp-btn-ghost jp-btn-sm"
                                    @click="resetBuild"
                                >
                                    <i class="fa-solid fa-rotate-left"></i>
                                    Kembalikan bawaan
                                </button>
                            </div>

                            <div
                                v-for="slot in buildSlots"
                                :key="slot.key"
                                class="jp-pfb-slot"
                                :class="{ 'is-open': openSlot === slot.key }"
                            >
                                <!-- Ringkasan slot -->
                                <button
                                    type="button"
                                    class="jp-pfb-slot-head"
                                    :aria-expanded="openSlot === slot.key"
                                    @click="toggleSlot(slot.key)"
                                >
                                    <img
                                        :src="displayImage(slot.key)"
                                        :alt="displayName(slot.key)"
                                        class="jp-pfb-slot-img"
                                        loading="lazy"
                                        @error="
                                            (e) =>
                                                ((e.target as HTMLImageElement).src =
                                                    '/images/default.jpg')
                                        "
                                    />
                                    <div class="jp-pfb-slot-info">
                                        <div class="jp-pfb-slot-label">
                                            {{ slot.label }}
                                            <span
                                                v-if="isChanged(slot.key)"
                                                class="jp-pfb-slot-changed"
                                                >diubah</span
                                            >
                                        </div>
                                        <div class="jp-pfb-slot-name">
                                            <span
                                                v-if="displayBrand(slot.key)"
                                                class="jp-pfb-slot-brand"
                                                >{{ displayBrand(slot.key) }}</span
                                            >
                                            {{ displayName(slot.key) }}
                                        </div>
                                    </div>
                                    <div class="jp-pfb-slot-right">
                                        <span class="jp-pfb-slot-price">{{
                                            fmt(slotPrice(slot.key))
                                        }}</span>
                                        <span class="jp-pfb-slot-toggle">
                                            {{
                                                openSlot === slot.key
                                                    ? 'Tutup'
                                                    : 'Ubah'
                                            }}
                                            <i
                                                class="fa-solid"
                                                :class="
                                                    openSlot === slot.key
                                                        ? 'fa-chevron-up'
                                                        : 'fa-chevron-down'
                                                "
                                            ></i>
                                        </span>
                                    </div>
                                </button>

                                <!-- Daftar opsi -->
                                <div
                                    v-if="openSlot === slot.key"
                                    class="jp-pfb-options"
                                >
                                    <div class="jp-pfb-options-head">
                                        <p
                                            v-if="filterHint(slot.key)"
                                            class="jp-pfb-hint"
                                        >
                                            <i class="fa-solid fa-circle-info"></i>
                                            {{ filterHint(slot.key) }}
                                        </p>

                                        <input
                                            v-if="optionsForSlot(slot.key).length > 8"
                                            v-model="query"
                                            type="search"
                                            class="jp-pfb-search"
                                            :placeholder="`Cari ${slot.label}...`"
                                        />

                                        <p class="jp-pfb-count">
                                            {{ matchedOptions(slot.key).length }}
                                            pilihan
                                            <template v-if="hiddenCount(slot.key)">
                                                — menampilkan
                                                {{ VISIBLE_LIMIT }} teratas, cari
                                                untuk mempersempit
                                            </template>
                                        </p>
                                    </div>

                                    <button
                                        v-for="opt in visibleOptions(slot.key)"
                                        :key="opt.id"
                                        type="button"
                                        class="jp-pfb-option"
                                        :class="{
                                            'is-active':
                                                selectedSku(slot.key)?.id === opt.id,
                                        }"
                                        @click="choose(slot.key, opt.id)"
                                    >
                                        <img
                                            :src="opt.image_url ?? '/images/default.jpg'"
                                            :alt="opt.name"
                                            loading="lazy"
                                            @error="
                                                (e) =>
                                                    ((e.target as HTMLImageElement).src =
                                                        '/images/default.jpg')
                                            "
                                        />
                                        <span class="jp-pfb-option-body">
                                            <span class="jp-pfb-option-name">{{
                                                opt.name
                                            }}</span>
                                            <span
                                                v-if="opt.variant"
                                                class="jp-pfb-option-variant"
                                                >{{ opt.variant }}</span
                                            >
                                        </span>
                                        <span
                                            class="jp-pfb-option-delta"
                                            :class="{
                                                'is-plus': delta(slot.key, opt) > 0,
                                                'is-minus': delta(slot.key, opt) < 0,
                                            }"
                                            >{{ deltaLabel(slot.key, opt) }}</span
                                        >
                                    </button>

                                    <p
                                        v-if="!matchedOptions(slot.key).length"
                                        class="jp-pfb-empty"
                                    >
                                        {{
                                            query
                                                ? 'Tidak ada yang cocok dengan pencarian.'
                                                : 'Belum ada alternatif untuk komponen ini.'
                                        }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- ── Kanan: ringkasan ── -->
                        <aside class="jp-pfb-summary">
                            <div class="jp-pfb-summary-inner">
                                <h2 class="jp-pfb-summary-title">Ringkasan</h2>

                                <div class="jp-pfb-summary-rows">
                                    <div
                                        v-for="slot in buildSlots"
                                        :key="slot.key"
                                        class="jp-pfb-summary-row"
                                    >
                                        <span class="jp-pfb-summary-slot">{{
                                            slot.label
                                        }}</span>
                                        <span class="jp-pfb-summary-price">{{
                                            fmt(slotPrice(slot.key))
                                        }}</span>
                                    </div>
                                </div>

                                <div class="jp-builder-total-row">
                                    <span class="jp-builder-total-label"
                                        >Total</span
                                    >
                                    <span
                                        class="jp-builder-total-price jp-price jp-price-sale"
                                        >{{ fmt(totalPrice) }}</span
                                    >
                                </div>

                                <p v-if="totalDelta !== 0" class="jp-pfb-summary-note">
                                    {{ totalDelta > 0 ? 'Naik' : 'Turun' }}
                                    {{ fmt(Math.abs(totalDelta)) }} dari konfigurasi
                                    bawaan ({{ changedCount }} komponen diubah)
                                </p>

                                <button
                                    type="button"
                                    class="jp-btn jp-btn-primary jp-btn-block jp-btn-lg"
                                    @click="addToCart"
                                >
                                    <i
                                        class="fa-solid"
                                        :class="added ? 'fa-check' : 'fa-cart-plus'"
                                    ></i>
                                    {{
                                        added
                                            ? 'Ditambahkan ke keranjang'
                                            : 'Tambah ke Keranjang'
                                    }}
                                </button>

                                <p class="jp-pfb-summary-foot">
                                    Setiap komponen masuk keranjang terpisah, jadi
                                    kamu masih bisa menyesuaikan jumlahnya sebelum
                                    checkout.
                                </p>
                            </div>
                        </aside>
                    </div>
                </div>
            </section>
        </main>
    </LandingLayout>
</template>
