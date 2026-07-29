<script setup lang="ts">
import { useCart } from '@/composables/useCart';
import { usePcCompat, type CompatSku } from '@/composables/usePcCompat';
import { SLOTS } from '@/composables/usePcSlots';
import LandingLayout from '@/layouts/LandingLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

interface BaseComponent {
    item_id: string;
    slot: string;
    product_id: string;
    sku_id: string;
    name: string;
    brand: string;
    price: number;
    orig_price: number | null;
    qty: number;
    image: string;
}
interface Build {
    id: string;
    name: string;
    code: string | null;
    type: string;
    badge: string | null;
    description: string | null;
    /** Satu slot bisa berisi beberapa komponen — Storage = SSD + HDD, RAM 2 keping, dst. */
    components: Record<string, BaseComponent[]>;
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

const slotDef = (key: string) => SLOTS.find((s) => s.key === key);

/**
 * Satu baris konfigurator = satu komponen, bukan satu slot. Slot RAM/Storage
 * bisa punya beberapa baris sekaligus, dan pengunjung boleh menambah baris
 * sendiri (mis. tambah HDD di samping SSD bawaan).
 */
interface Line {
    key: string;
    slot: string;
    /** SKU bawaan build; null untuk baris yang ditambahkan pengunjung. */
    baseSkuId: string | null;
    basePrice: number;
    /** Pilihan pengunjung; null = masih pakai bawaan. */
    skuId: string | null;
    qty: number;
}

const initialLines = (): Line[] =>
    SLOTS.flatMap((s) =>
        (props.build.components[s.key] ?? []).map((c) => ({
            key: c.item_id,
            slot: s.key,
            baseSkuId: c.sku_id,
            basePrice: c.price,
            skuId: null,
            qty: Math.max(1, c.qty ?? 1),
        })),
    );

const lines = ref<Line[]>(initialLines());

const baseComponent = (line: Line) =>
    (props.build.components[line.slot] ?? []).find(
        (c) => c.item_id === line.key,
    );

const lineSku = (line: Line): SkuOption | undefined => {
    const id = line.skuId ?? line.baseSkuId;
    return id ? props.options.find((o) => o.id === id) : undefined;
};

/** Komponen pertama sebuah slot — acuan filter kompatibilitas slot lain. */
const selectedSku = (slotKey: string): SkuOption | undefined => {
    const line = lines.value.find((l) => l.slot === slotKey);
    return line ? lineSku(line) : undefined;
};

const { enforce, optionsForSlot, filterHint } = usePcCompat<SkuOption>(
    () => props.options,
    selectedSku,
);

// ─── Harga ────────────────────────────────────────────────────
/** Selisih harga opsi terhadap komponen bawaan baris — inti gaya Aftershock. */
const delta = (line: Line, opt: SkuOption) => opt.price - line.basePrice;

const deltaLabel = (line: Line, opt: SkuOption) => {
    const d = delta(line, opt);
    if (d === 0) return 'Termasuk';
    return (d > 0 ? '+ ' : '− ') + fmt(Math.abs(d));
};

const linePrice = (line: Line) =>
    (lineSku(line)?.price ?? line.basePrice) * line.qty;

const totalPrice = computed(() =>
    lines.value.reduce((sum, l) => sum + linePrice(l), 0),
);

const totalDelta = computed(() => totalPrice.value - props.build.total_price);

const isChanged = (line: Line) =>
    !line.baseSkuId ||
    (!!line.skuId && line.skuId !== line.baseSkuId) ||
    line.qty !== (baseComponent(line)?.qty ?? 1);

const changedCount = computed(() => lines.value.filter(isChanged).length);

// ─── Interaksi ────────────────────────────────────────────────
const openLine = ref<string | null>(null);
const query = ref('');

const toggleLine = (key: string) => {
    openLine.value = openLine.value === key ? null : key;
    query.value = '';
};

/** Baris tambahan hanya untuk slot multi; posisinya tepat di bawah baris slot yang sama. */
let extraSeq = 0;
const addLine = (slotKey: string) => {
    const line: Line = {
        key: `extra-${slotKey}-${++extraSeq}`,
        slot: slotKey,
        baseSkuId: null,
        basePrice: 0,
        skuId: null,
        qty: 1,
    };
    const lastIdx = lines.value.reduce(
        (acc, l, i) => (l.slot === slotKey ? i : acc),
        -1,
    );
    lines.value.splice(lastIdx + 1, 0, line);
    openLine.value = line.key;
    query.value = '';
};

const removeLine = (key: string) => {
    lines.value = lines.value.filter((l) => l.key !== key);
    if (openLine.value === key) openLine.value = null;
};

const setQty = (line: Line, qty: number) => {
    line.qty = Math.min(99, Math.max(1, qty));
};

/** Baris terakhir sebuah slot multi — tempat menaruh tombol "+ Tambah". */
const isLastOfSlot = (line: Line) =>
    !!slotDef(line.slot)?.multi &&
    lines.value.filter((l) => l.slot === line.slot).at(-1)?.key === line.key;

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

const choose = (line: Line, skuId: string) => {
    line.skuId = skuId === line.baseSkuId ? null : skuId;
    openLine.value = null;
};

const resetBuild = () => {
    lines.value = initialLines();
    openLine.value = null;
};

const added = ref(false);
const addToCart = () => {
    lines.value.forEach((line) => {
        const sku = lineSku(line);
        const base = baseComponent(line);
        // Baris tambahan yang belum diisi komponen tidak punya apa-apa untuk dibeli.
        if (!sku && !base) return;
        for (let n = 0; n < line.qty; n++) {
            addItem({
                id: sku?.product_id ?? base!.product_id,
                // SKU spesifik wajib ikut — checkout memakainya untuk stok & harga.
                sku_id: sku?.id ?? base!.sku_id,
                name: sku?.name ?? base!.name,
                price: sku?.price ?? base!.price,
                image: sku?.image_url ?? base?.image ?? '/images/default.jpg',
                brand: sku?.brand ?? base!.brand,
            });
        }
    });
    added.value = true;
    setTimeout(() => (added.value = false), 2500);
};

const displayName = (line: Line) =>
    lineSku(line)?.name ?? baseComponent(line)?.name ?? 'Belum dipilih';

const displayBrand = (line: Line) =>
    lineSku(line)?.brand ?? baseComponent(line)?.brand ?? '';

const displayImage = (line: Line) =>
    lineSku(line)?.image_url ??
    baseComponent(line)?.image ??
    '/images/default.jpg';

const slotLabel = (line: Line) => slotDef(line.slot)?.label ?? line.slot;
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

                            <template v-for="line in lines" :key="line.key">
                                <div
                                    class="jp-pfb-slot"
                                    :class="{ 'is-open': openLine === line.key }"
                                >
                                    <!-- Ringkasan komponen -->
                                    <button
                                        type="button"
                                        class="jp-pfb-slot-head"
                                        :aria-expanded="openLine === line.key"
                                        @click="toggleLine(line.key)"
                                    >
                                        <img
                                            :src="displayImage(line)"
                                            :alt="displayName(line)"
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
                                                {{ slotLabel(line) }}
                                                <span
                                                    v-if="isChanged(line)"
                                                    class="jp-pfb-slot-changed"
                                                    >diubah</span
                                                >
                                            </div>
                                            <div class="jp-pfb-slot-name">
                                                <span
                                                    v-if="displayBrand(line)"
                                                    class="jp-pfb-slot-brand"
                                                    >{{ displayBrand(line) }}</span
                                                >
                                                {{ displayName(line) }}
                                            </div>
                                        </div>
                                        <div class="jp-pfb-slot-right">
                                            <!-- Jumlah unit — hanya slot multi (RAM/Storage) -->
                                            <span
                                                v-if="slotDef(line.slot)?.multi"
                                                class="jp-pfb-qty"
                                                @click.stop
                                            >
                                                <button
                                                    type="button"
                                                    :disabled="line.qty <= 1"
                                                    aria-label="Kurangi jumlah"
                                                    @click="
                                                        setQty(line, line.qty - 1)
                                                    "
                                                >
                                                    −
                                                </button>
                                                <span>{{ line.qty }}</span>
                                                <button
                                                    type="button"
                                                    :disabled="line.qty >= 99"
                                                    aria-label="Tambah jumlah"
                                                    @click="
                                                        setQty(line, line.qty + 1)
                                                    "
                                                >
                                                    +
                                                </button>
                                            </span>
                                            <span class="jp-pfb-slot-price">{{
                                                fmt(linePrice(line))
                                            }}</span>
                                            <span class="jp-pfb-slot-toggle">
                                                {{
                                                    openLine === line.key
                                                        ? 'Tutup'
                                                        : 'Ubah'
                                                }}
                                                <i
                                                    class="fa-solid"
                                                    :class="
                                                        openLine === line.key
                                                            ? 'fa-chevron-up'
                                                            : 'fa-chevron-down'
                                                    "
                                                ></i>
                                            </span>
                                            <!-- Baris tambahan boleh dibuang; bawaan build tidak -->
                                            <span
                                                v-if="!line.baseSkuId"
                                                class="jp-pfb-line-remove"
                                                role="button"
                                                tabindex="0"
                                                aria-label="Hapus komponen tambahan"
                                                @click.stop="removeLine(line.key)"
                                                @keydown.enter.stop.prevent="
                                                    removeLine(line.key)
                                                "
                                            >
                                                <i class="fa-solid fa-xmark"></i>
                                            </span>
                                        </div>
                                    </button>

                                    <!-- Daftar opsi -->
                                    <div
                                        v-if="openLine === line.key"
                                        class="jp-pfb-options"
                                    >
                                        <div class="jp-pfb-options-head">
                                            <p
                                                v-if="filterHint(line.slot)"
                                                class="jp-pfb-hint"
                                            >
                                                <i
                                                    class="fa-solid fa-circle-info"
                                                ></i>
                                                {{ filterHint(line.slot) }}
                                            </p>

                                            <input
                                                v-if="
                                                    optionsForSlot(line.slot)
                                                        .length > 8
                                                "
                                                v-model="query"
                                                type="search"
                                                class="jp-pfb-search"
                                                :placeholder="`Cari ${slotLabel(line)}...`"
                                            />

                                            <p class="jp-pfb-count">
                                                {{
                                                    matchedOptions(line.slot)
                                                        .length
                                                }}
                                                pilihan
                                                <template
                                                    v-if="hiddenCount(line.slot)"
                                                >
                                                    — menampilkan
                                                    {{ VISIBLE_LIMIT }} teratas,
                                                    cari untuk mempersempit
                                                </template>
                                            </p>
                                        </div>

                                        <button
                                            v-for="opt in visibleOptions(
                                                line.slot,
                                            )"
                                            :key="opt.id"
                                            type="button"
                                            class="jp-pfb-option"
                                            :class="{
                                                'is-active':
                                                    lineSku(line)?.id === opt.id,
                                            }"
                                            @click="choose(line, opt.id)"
                                        >
                                            <img
                                                :src="
                                                    opt.image_url ??
                                                    '/images/default.jpg'
                                                "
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
                                                    'is-plus':
                                                        delta(line, opt) > 0,
                                                    'is-minus':
                                                        delta(line, opt) < 0,
                                                }"
                                                >{{ deltaLabel(line, opt) }}</span
                                            >
                                        </button>

                                        <p
                                            v-if="!matchedOptions(line.slot).length"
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

                                <!-- Slot multi: tambah komponen sejenis (SSD + HDD, RAM kedua, dst.) -->
                                <button
                                    v-if="isLastOfSlot(line)"
                                    type="button"
                                    class="jp-pfb-add"
                                    @click="addLine(line.slot)"
                                >
                                    <i class="fa-solid fa-plus"></i>
                                    Tambah {{ slotDef(line.slot)?.short }}
                                </button>
                            </template>
                        </div>

                        <!-- ── Kanan: ringkasan ── -->
                        <aside class="jp-pfb-summary">
                            <div class="jp-pfb-summary-inner">
                                <h2 class="jp-pfb-summary-title">Ringkasan</h2>

                                <div class="jp-pfb-summary-rows">
                                    <div
                                        v-for="line in lines"
                                        :key="line.key"
                                        class="jp-pfb-summary-row"
                                    >
                                        <span class="jp-pfb-summary-slot">
                                            {{ slotLabel(line) }}
                                            <template v-if="line.qty > 1"
                                                >× {{ line.qty }}</template
                                            >
                                        </span>
                                        <span class="jp-pfb-summary-price">{{
                                            fmt(linePrice(line))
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
