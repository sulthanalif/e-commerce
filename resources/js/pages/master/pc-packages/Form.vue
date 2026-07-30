<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import ComponentSlotPicker from '@/components/pc-builder/ComponentSlotPicker.vue';
import { Button } from '@/components/ui/button';
import ComboBox from '@/components/ui/combo-box/ComboBox.vue';
import Input from '@/components/ui/input/Input.vue';
import Label from '@/components/ui/label/Label.vue';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import {
    mergeSlotCategories,
    mergeSlotDefs,
    type PcSlotDef,
    type ServerSlotDef,
} from '@/composables/usePcSlots';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import axios from 'axios';
import {
    AlertTriangle,
    ArrowLeft,
    Check,
    CheckCircle2,
    Loader2,
    Package,
    Shuffle,
    X,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

interface SpecRow {
    label: string;
    value: string;
}

interface SkuOption {
    id: string;
    product_id: string;
    name: string;
    brand: string;
    category: string;
    price: number;
    variant: string;
    image_url: string | null;
    specs: SpecRow[];
    compatible_product_ids: string[];
}

interface PackageItem {
    component_slot: string;
    product_sku_id: string | null;
    quantity: number;
}

interface ExistingPackage {
    id: string;
    builder_category_id: string | null;
    name: string;
    code: string | null;
    type: string;
    budget_tier: string;
    badge: string | null;
    description: string | null;
    is_active: boolean;
    enforce_compatibility: boolean;
    order: number;
    items: PackageItem[];
}

const props = defineProps<{
    products: SkuOption[];
    builderCategories: { id: string; name: string }[];
    package?: ExistingPackage;
    /** Slot milik kategori builder yang dipilih; kosong = delapan slot lama. */
    slotDefs?: ServerSlotDef[];
}>();

// Slot mengikuti kategori builder paket — ikut berganti saat kategorinya diubah,
// karena form melakukan partial reload untuk memuat ulang komponennya.
const slots = computed(() => mergeSlotDefs(props.slotDefs));
const slotCategories = computed(() => mergeSlotCategories(props.slotDefs));

const isEdit = computed(() => !!props.package);

// Satu baris per slot, kecuali slot multi (RAM/Storage) yang boleh punya
// beberapa baris — jumlah barisnya mengikuti data paket yang sudah tersimpan.
const buildInitialItems = (): PackageItem[] =>
    slots.value.flatMap((slot) => {
        const existing = (props.package?.items ?? []).filter(
            (i) => i.component_slot === slot.key,
        );
        if (!existing.length) {
            return [
                { component_slot: slot.key, product_sku_id: null, quantity: 1 },
            ];
        }
        return existing.map((i) => ({
            component_slot: slot.key,
            product_sku_id: i.product_sku_id,
            quantity: Math.max(1, i.quantity ?? 1),
        }));
    });

const form = useForm({
    builder_category_id: props.package?.builder_category_id ?? '',
    name: props.package?.name ?? '',
    code: props.package?.code ?? '',
    type: props.package?.type ?? 'gaming',
    budget_tier: props.package?.budget_tier ?? '5-10jt',
    badge: props.package?.badge ?? '',
    description: props.package?.description ?? '',
    is_active: props.package?.is_active ?? true,
    enforce_compatibility: props.package?.enforce_compatibility ?? true,
    order: props.package?.order ?? 0,
    items: buildInitialItems(),
});

/**
 * Ganti kategori builder = ganti daftar slot. Isian di slot yang sama-sama ada tetap
 * dipertahankan, slot baru dapat baris kosong, dan baris slot yang tidak dipakai
 * kategori ini dibuang supaya tidak ikut tersimpan tanpa terlihat.
 */
watch(slots, (next) => {
    const kept = form.items.filter((i) =>
        next.some((s) => s.key === i.component_slot),
    );

    const missing = next
        .filter((s) => !kept.some((i) => i.component_slot === s.key))
        .map((s) => ({
            component_slot: s.key,
            product_sku_id: null,
            quantity: 1,
        }));

    form.items = [...kept, ...missing].sort(
        (a, b) =>
            next.findIndex((s) => s.key === a.component_slot) -
            next.findIndex((s) => s.key === b.component_slot),
    );
});

const fmt = (n: number) => 'Rp ' + Math.round(n).toLocaleString('id-ID');

const builderCategoryOptions = computed(() =>
    props.builderCategories.map((c) => ({ value: c.id, label: c.name })),
);

// Aturan kompatibilitas dan daftar slot beda per kategori builder, jadi `products`
// dan `slotDefs` harus diambil ulang. preserveState menjaga isian form yang sudah ada.
const reloadingProducts = ref(false);
watch(
    () => form.builder_category_id,
    (id) => {
        if (!id) return;
        reloadingProducts.value = true;
        // router.reload sudah preserveState & preserveScroll secara bawaan,
        // jadi isian form yang sedang dikerjakan tidak ikut hilang.
        router.reload({
            only: ['products', 'slotDefs'],
            data: { builder_category_id: id },
            onFinish: () => (reloadingProducts.value = false),
        });
    },
);

const generateCode = () => {
    const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    form.code = Array.from(
        { length: 15 },
        () => chars[Math.floor(Math.random() * chars.length)],
    ).join('');
};

// --- Cek ketersediaan kode paket secara live (debounced) ---
const codeStatus = ref<'idle' | 'checking' | 'available' | 'taken'>('idle');
let codeCheckTimer: ReturnType<typeof setTimeout>;

watch(
    () => form.code,
    (code) => {
        clearTimeout(codeCheckTimer);
        const valid = /^[A-Z0-9]+$/.test(code) && code.length >= 5;
        if (!valid) {
            codeStatus.value = 'idle';
            return;
        }

        codeStatus.value = 'checking';
        codeCheckTimer = setTimeout(async () => {
            try {
                const res = await axios.get(
                    route('master.pc-packages.check-code'),
                    {
                        params: { code, exclude: props.package?.id },
                    },
                );
                codeStatus.value = res.data.available ? 'available' : 'taken';
            } catch {
                codeStatus.value = 'idle';
            }
        }, 400);
    },
);

// Base options: filtered by component category
const baseOptionsForSlot = (slotKey: string): SkuOption[] => {
    const cats = slotCategories.value[slotKey] ?? [];
    return cats.length
        ? props.products.filter((p) =>
              cats.some((c) => p.category.toUpperCase() === c.toUpperCase()),
          )
        : props.products;
};

const skuById = (id: string | null): SkuOption | undefined =>
    id ? props.products.find((p) => p.id === id) : undefined;

/** Baris-baris satu slot beserta posisinya di `form.items` (untuk edit langsung). */
const rowsForSlot = (slotKey: string) =>
    form.items
        .map((item, index) => ({ item, index }))
        .filter((r) => r.item.component_slot === slotKey);

/** Komponen pertama yang terisi di slot — jadi acuan pengecekan kompatibilitas. */
const selectedSku = (slot: string): SkuOption | undefined =>
    skuById(
        rowsForSlot(slot).find((r) => r.item.product_sku_id)?.item
            .product_sku_id ?? null,
    );

const setSkuAt = (index: number, skuId: string | null) => {
    const item = form.items[index];
    if (item) item.product_sku_id = skuId;
};

const setQtyAt = (index: number, qty: number) => {
    const item = form.items[index];
    if (item) item.quantity = qty;
};

const addRow = (slotKey: string) => {
    const rows = rowsForSlot(slotKey);
    const after = rows.length
        ? rows[rows.length - 1].index
        : form.items.length - 1;
    form.items.splice(after + 1, 0, {
        component_slot: slotKey,
        product_sku_id: null,
        quantity: 1,
    });
};

const removeRow = (index: number) => {
    const slotKey = form.items[index]?.component_slot;
    // Slot harus selalu punya minimal satu baris — baris terakhir dikosongkan, bukan dihapus.
    if (rowsForSlot(slotKey).length <= 1) {
        setSkuAt(index, null);
        setQtyAt(index, 1);
        return;
    }
    form.items.splice(index, 1);
};

const otherSelectedSkus = (slotKey: string) =>
    slots.value
        .filter((s) => s.key !== slotKey)
        .map((s) => ({ slot: s, sku: selectedSku(s.key) }))
        .filter((x): x is { slot: PcSlotDef; sku: SkuOption } => !!x.sku);

// Smart options: strictly filtered by explicit compatible-product pairs of already-selected slots.
// Only applies when form.enforce_compatibility is on — otherwise every product in the category shows up.
const skuOptionsForSlot = (slotKey: string): SkuOption[] => {
    const base = baseOptionsForSlot(slotKey);
    if (!form.enforce_compatibility) return base;

    const baseProductIds = new Set(
        base
            .filter(
                (sku) =>
                    sku && sku.product_id && typeof sku.product_id === 'string',
            )
            .map((sku) => sku.product_id.toLowerCase()),
    );

    // Find all other selected SKUs that restrict this slotKey's category
    const restrictingSkus = otherSelectedSkus(slotKey).filter((o) => {
        if (!o.sku) return false;
        const compatIds = o.sku.compatible_product_ids || [];
        return compatIds.some((id) => {
            if (!id || typeof id !== 'string') return false;
            return baseProductIds.has(id.toLowerCase());
        });
    });

    if (!restrictingSkus.length) return base;

    // Filter base options: a candidate SKU must have its product_id compatible with ALL restricting SKUs
    const filtered = base.filter((sku) => {
        if (!sku || !sku.product_id || typeof sku.product_id !== 'string')
            return false;
        return restrictingSkus.every((o) => {
            const compatIds = (o.sku.compatible_product_ids || [])
                .filter((id) => id && typeof id === 'string')
                .map((id) => id.toLowerCase());
            return compatIds.includes(sku.product_id.toLowerCase());
        });
    });

    // FALLBACK: If filtered results are empty, show all base options instead of a blank screen
    if (filtered.length === 0) {
        return base;
    }

    return filtered;
};

// Returns a hint label when a slot's options are being filtered by compatibility
const slotFilterHint = (slotKey: string): string | null => {
    if (!form.enforce_compatibility) return null;
    const base = baseOptionsForSlot(slotKey);
    const baseProductIds = new Set(
        base
            .filter(
                (sku) =>
                    sku && sku.product_id && typeof sku.product_id === 'string',
            )
            .map((sku) => sku.product_id.toLowerCase()),
    );

    const restricting = otherSelectedSkus(slotKey).filter((o) => {
        if (!o.sku) return false;
        const compatIds = o.sku.compatible_product_ids || [];
        return compatIds.some((id) => {
            if (!id || typeof id !== 'string') return false;
            return baseProductIds.has(id.toLowerCase());
        });
    });

    if (restricting.length > 0) {
        // Evaluate if filtered count would be 0
        const filteredCount = base.filter((sku) => {
            if (!sku || !sku.product_id || typeof sku.product_id !== 'string')
                return false;
            return restricting.every((o) => {
                const compatIds = (o.sku.compatible_product_ids || [])
                    .filter((id) => id && typeof id === 'string')
                    .map((id) => id.toLowerCase());
                return compatIds.includes(sku.product_id.toLowerCase());
            });
        }).length;

        if (filteredCount === 0) {
            return `Menampilkan semua (tidak ada kecocokan yang pas dengan ${restricting.map((r) => r.slot.label).join(', ')})`;
        }

        const labels = restricting.map((r) => r.slot.label).join(', ');
        return `Disesuaikan dengan ${labels}`;
    }
    return null;
};

interface CompatWarning {
    slot: string;
    label: string;
    skuName: string;
}

// Warn when a filled slot declares specific compatible products, but none of them
// are among the other currently selected components.
const compatibilityWarnings = computed((): CompatWarning[] => {
    if (!form.enforce_compatibility) return [];

    const filled = slots.value
        .map((s) => ({
            slot: s,
            sku: selectedSku(s.key),
        }))
        .filter((x): x is { slot: PcSlotDef; sku: SkuOption } => !!x.sku);

    const warnings: CompatWarning[] = [];
    for (const { slot, sku } of filled) {
        const compatIds = (sku.compatible_product_ids || [])
            .filter((id) => id && typeof id === 'string')
            .map((id) => id.toLowerCase());

        if (!compatIds.length) continue;
        const others = filled.filter((f) => f.slot.key !== slot.key);
        if (!others.length) continue;

        const hasMatch = others.some((o) => {
            if (
                !o.sku ||
                !o.sku.product_id ||
                typeof o.sku.product_id !== 'string'
            )
                return false;
            const otherCompatIds = (o.sku.compatible_product_ids || [])
                .filter((id) => id && typeof id === 'string')
                .map((id) => id.toLowerCase());

            return (
                compatIds.includes(o.sku.product_id.toLowerCase()) ||
                otherCompatIds.includes(sku.product_id.toLowerCase())
            );
        });

        if (!hasMatch) {
            warnings.push({
                slot: slot.key,
                label: slot.label,
                skuName: sku.name,
            });
        }
    }
    return warnings;
});

// Slots that have an active compatibility warning
const slotsWithWarning = computed(
    () => new Set(compatibilityWarnings.value.map((w) => w.slot)),
);

// Whether any currently selected component actually has compatibility pairs recorded
const hasCompatibilityData = computed(
    () =>
        form.enforce_compatibility &&
        slots.value.some(
            (s) => (selectedSku(s.key)?.compatible_product_ids.length ?? 0) > 0,
        ),
);

const totalPrice = computed(() =>
    form.items.reduce(
        (sum, item) =>
            sum +
            (skuById(item.product_sku_id)?.price ?? 0) * (item.quantity || 1),
        0,
    ),
);

// --- Rentang Budget: "Otomatis" menyesuaikan total harga komponen, atau di-set manual ---
const BUDGET_LABELS: Record<string, string> = {
    '0-3jt': 'Rp 0–3 Juta',
    '3-5jt': 'Rp 3–5 Juta',
    '5-10jt': 'Rp 5–10 Juta',
    '10-20jt': 'Rp 10–20 Juta',
    '20jt+': 'Rp 20 Juta+',
};
const BUDGET_RANGES: Record<string, [number, number | null]> = {
    '0-3jt': [0, 3_000_000],
    '3-5jt': [3_000_000, 5_000_000],
    '5-10jt': [5_000_000, 10_000_000],
    '10-20jt': [10_000_000, 20_000_000],
    '20jt+': [20_000_000, null],
};
const classifyBudget = (total: number): string => {
    if (total < 3_000_000) return '0-3jt';
    if (total < 5_000_000) return '3-5jt';
    if (total < 10_000_000) return '5-10jt';
    if (total < 20_000_000) return '10-20jt';
    return '20jt+';
};

// Paket baru default Otomatis; paket lama default ke nilai tersimpan (manual) — bisa dipindah balik ke Otomatis.
const budgetAutoMode = ref(!isEdit.value);

const budgetSelection = computed({
    get: () => (budgetAutoMode.value ? 'auto' : form.budget_tier),
    set: (v: string) => {
        if (v === 'auto') {
            budgetAutoMode.value = true;
            form.budget_tier = classifyBudget(totalPrice.value);
        } else {
            budgetAutoMode.value = false;
            form.budget_tier = v;
        }
    },
});

watch(totalPrice, (val) => {
    if (budgetAutoMode.value) form.budget_tier = classifyBudget(val);
});

// Mode manual: cuma info/peringatan kalau total harga di luar rentang yang dipilih — gak ngebatasin pilihan produk.
const budgetMismatch = computed(() => {
    if (budgetAutoMode.value || filledSlots.value === 0) return null;
    const range = BUDGET_RANGES[form.budget_tier];
    if (!range) return null;
    const [min, max] = range;
    if (totalPrice.value < min)
        return `Total harga (${fmt(totalPrice.value)}) masih di bawah rentang ${BUDGET_LABELS[form.budget_tier]}.`;
    if (max !== null && totalPrice.value > max)
        return `Total harga (${fmt(totalPrice.value)}) melebihi rentang ${BUDGET_LABELS[form.budget_tier]}.`;
    return null;
});

/** Jumlah slot yang sudah terisi (bukan jumlah baris — satu slot bisa banyak baris). */
const filledSlots = computed(
    () => slots.value.filter((s) => !!selectedSku(s.key)).length,
);

const submitAttempted = ref(false);

const onSubmit = () => {
    submitAttempted.value = true;

    const items = form.items.filter((i) => i.product_sku_id !== null);
    if (!items.length || !form.builder_category_id) return;

    const payload = { ...form.data(), items };

    if (isEdit.value) {
        form.transform(() => payload).put(
            route('master.pc-packages.update', props.package!.id),
            {
                preserveScroll: true,
            },
        );
    } else {
        form.transform(() => payload).post(route('master.pc-packages.store'), {
            preserveScroll: true,
        });
    }
};
</script>

<template>
    <AppLayout>
        <Head :title="isEdit ? 'Edit Paket PC' : 'Tambah Paket PC'" />

        <div class="mx-auto flex max-w-5xl flex-col gap-6 p-6">
            <!-- Back + Title -->
            <div class="flex items-center gap-3">
                <Link :href="route('master.pc-packages.index')">
                    <Button
                        variant="ghost"
                        size="sm"
                        class="gap-1.5 text-muted-foreground"
                    >
                        <ArrowLeft class="h-4 w-4" /> Kembali
                    </Button>
                </Link>
                <div class="h-5 w-px bg-slate-200" />
                <h1
                    class="flex items-center gap-2 text-xl font-bold text-primary"
                >
                    <Package class="h-5 w-5" />
                    {{ isEdit ? 'Edit Paket PC' : 'Tambah Paket PC' }}
                </h1>
            </div>

            <form
                @submit.prevent="onSubmit"
                class="grid grid-cols-1 gap-6 lg:grid-cols-3"
            >
                <!-- Left: Metadata -->
                <div class="flex flex-col gap-4 lg:col-span-1">
                    <div
                        data-tour="pc-package-form-info"
                        class="flex flex-col gap-4 rounded-xl border bg-white p-5 shadow-sm"
                    >
                        <p
                            class="text-xs font-bold tracking-wider text-slate-400 uppercase"
                        >
                            Informasi Paket
                        </p>

                        <div class="grid gap-1.5">
                            <Label class="text-xs font-semibold"
                                >Kategori Builder
                                <span class="text-red-500">*</span></Label
                            >
                            <ComboBox
                                v-model="form.builder_category_id"
                                :options="builderCategoryOptions"
                                placeholder="Pilih kategori builder..."
                                search-placeholder="Cari kategori..."
                            />
                            <p class="text-[11px] text-slate-400">
                                Menentukan aturan kompatibilitas yang dipakai
                                untuk memfilter komponen di bawah.
                                <span
                                    v-if="reloadingProducts"
                                    class="text-blue-600"
                                    >Memuat ulang komponen…</span
                                >
                            </p>
                            <InputError
                                :message="form.errors.builder_category_id"
                            />
                            <p
                                v-if="
                                    submitAttempted && !form.builder_category_id
                                "
                                class="text-[11px] text-red-600"
                            >
                                Kategori builder wajib dipilih.
                            </p>
                        </div>

                        <div class="grid gap-1.5">
                            <Label class="text-xs font-semibold"
                                >Nama Paket</Label
                            >
                            <Input
                                v-model="form.name"
                                placeholder="Gaming Mid-Range — Rp 5–10 Juta"
                            />
                            <InputError :message="form.errors.name" />
                        </div>

                        <div class="grid gap-1.5">
                            <Label class="text-xs font-semibold"
                                >Kode Paket</Label
                            >
                            <div class="flex gap-2">
                                <Input
                                    v-model="form.code"
                                    placeholder="contoh: GMR5JT01"
                                    maxlength="15"
                                    minlength="5"
                                    class="flex-1 uppercase"
                                    style="text-transform: uppercase"
                                    @input="form.code = form.code.toUpperCase()"
                                />
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    @click="generateCode"
                                    title="Generate kode otomatis"
                                >
                                    <Shuffle class="h-4 w-4" />
                                </Button>
                            </div>
                            <p
                                class="flex items-center gap-1 text-[11px]"
                                :class="{
                                    'text-slate-500':
                                        codeStatus === 'idle' ||
                                        codeStatus === 'checking',
                                    'text-emerald-600':
                                        codeStatus === 'available',
                                    'text-destructive': codeStatus === 'taken',
                                }"
                            >
                                <Loader2
                                    v-if="codeStatus === 'checking'"
                                    class="h-3 w-3 animate-spin"
                                />
                                <Check
                                    v-else-if="codeStatus === 'available'"
                                    class="h-3 w-3"
                                />
                                <X
                                    v-else-if="codeStatus === 'taken'"
                                    class="h-3 w-3"
                                />
                                <span v-if="codeStatus === 'checking'"
                                    >Mengecek ketersediaan...</span
                                >
                                <span v-else-if="codeStatus === 'available'"
                                    >Kode tersedia</span
                                >
                                <span v-else-if="codeStatus === 'taken'"
                                    >Kode sudah dipakai paket lain</span
                                >
                                <span v-else
                                    >Huruf besar & angka, 5–15 karakter. Atau
                                    klik
                                    <Shuffle class="inline h-3 w-3" /> untuk
                                    generate otomatis.</span
                                >
                            </p>
                            <InputError :message="form.errors.code" />
                        </div>

                        <div class="grid gap-1.5">
                            <Label class="text-xs font-semibold"
                                >Tipe Penggunaan</Label
                            >
                            <Select v-model="form.type">
                                <SelectTrigger class="w-full">
                                    <SelectValue placeholder="Pilih tipe..." />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="gaming"
                                        >Gaming</SelectItem
                                    >
                                    <SelectItem value="kreator"
                                        >Kreator Konten</SelectItem
                                    >
                                    <SelectItem value="office"
                                        >Office & Kerja</SelectItem
                                    >
                                    <SelectItem value="workstation"
                                        >Workstation</SelectItem
                                    >
                                    <SelectItem value="bebas"
                                        >Bebas / Lainnya</SelectItem
                                    >
                                </SelectContent>
                            </Select>
                            <InputError :message="form.errors.type" />
                        </div>

                        <div class="grid gap-1.5">
                            <Label class="text-xs font-semibold"
                                >Rentang Budget</Label
                            >
                            <Select v-model="budgetSelection">
                                <SelectTrigger class="w-full">
                                    <SelectValue
                                        placeholder="Pilih budget..."
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="auto"
                                        >Otomatis</SelectItem
                                    >
                                    <SelectItem value="0-3jt"
                                        >Rp 0–3 Juta</SelectItem
                                    >
                                    <SelectItem value="3-5jt"
                                        >Rp 3–5 Juta</SelectItem
                                    >
                                    <SelectItem value="5-10jt"
                                        >Rp 5–10 Juta</SelectItem
                                    >
                                    <SelectItem value="10-20jt"
                                        >Rp 10–20 Juta</SelectItem
                                    >
                                    <SelectItem value="20jt+"
                                        >Rp 20 Juta+</SelectItem
                                    >
                                </SelectContent>
                            </Select>
                            <p
                                v-if="budgetAutoMode"
                                class="text-[11px] text-slate-500"
                            >
                                Terdeteksi otomatis:
                                <span class="font-semibold text-blue-600">{{
                                    BUDGET_LABELS[form.budget_tier]
                                }}</span>
                                — bebas pilih produk apa saja.
                            </p>
                            <p
                                v-else-if="budgetMismatch"
                                class="flex items-center gap-1 text-[11px] text-amber-600"
                            >
                                <AlertTriangle class="h-3 w-3 flex-shrink-0" />
                                {{ budgetMismatch }}
                            </p>
                            <InputError :message="form.errors.budget_tier" />
                        </div>

                        <div class="grid gap-1.5">
                            <Label class="text-xs font-semibold"
                                >Badge
                                <span class="font-normal text-muted-foreground"
                                    >(Opsional)</span
                                ></Label
                            >
                            <Input
                                v-model="form.badge"
                                placeholder="BEST SELLER, FLAGSHIP..."
                            />
                            <InputError :message="form.errors.badge" />
                        </div>

                        <div class="grid gap-1.5">
                            <Label class="text-xs font-semibold"
                                >Deskripsi
                                <span class="font-normal text-muted-foreground"
                                    >(Opsional)</span
                                ></Label
                            >
                            <Textarea
                                v-model="form.description"
                                rows="3"
                                placeholder="Deskripsi singkat paket..."
                                class="text-xs"
                            />
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div class="grid gap-1.5">
                                <Label class="text-xs font-semibold"
                                    >Urutan</Label
                                >
                                <Input
                                    type="number"
                                    v-model="form.order"
                                    min="0"
                                />
                            </div>
                            <div class="grid gap-1.5">
                                <Label class="text-xs font-semibold"
                                    >Status</Label
                                >
                                <div class="flex h-9 items-center gap-2">
                                    <div
                                        class="relative inline-flex h-5 w-9 items-center"
                                    >
                                        <input
                                            id="is_active"
                                            type="checkbox"
                                            v-model="form.is_active"
                                            class="peer h-5 w-9 cursor-pointer appearance-none rounded-full bg-slate-200 transition-colors checked:bg-primary"
                                        />
                                        <span
                                            class="pointer-events-none absolute left-0.5 h-4 w-4 rounded-full bg-white shadow-sm transition-transform peer-checked:translate-x-4"
                                        ></span>
                                    </div>
                                    <span class="text-xs text-slate-500">{{
                                        form.is_active ? 'Aktif' : 'Non-aktif'
                                    }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="grid gap-1.5 border-t pt-1">
                            <Label class="text-xs font-semibold"
                                >Cek Kompatibilitas</Label
                            >
                            <div class="flex h-9 items-center gap-2">
                                <div
                                    class="relative inline-flex h-5 w-9 items-center"
                                >
                                    <input
                                        id="enforce_compatibility"
                                        type="checkbox"
                                        v-model="form.enforce_compatibility"
                                        class="peer h-5 w-9 cursor-pointer appearance-none rounded-full bg-slate-200 transition-colors checked:bg-primary"
                                    />
                                    <span
                                        class="pointer-events-none absolute left-0.5 h-4 w-4 rounded-full bg-white shadow-sm transition-transform peer-checked:translate-x-4"
                                    ></span>
                                </div>
                                <span class="text-xs text-slate-500">
                                    {{
                                        form.enforce_compatibility
                                            ? 'Aktif · pilihan produk dibatasi ke yang kompatibel'
                                            : 'Non-aktif · semua produk tampil bebas'
                                    }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Summary -->
                    <div
                        class="flex flex-col gap-2 rounded-xl border border-blue-200 bg-blue-50 p-4"
                    >
                        <p
                            class="text-xs font-bold tracking-wider text-blue-500 uppercase"
                        >
                            Ringkasan
                        </p>
                        <div class="flex justify-between text-sm">
                            <span class="text-slate-600">Total komponen</span>
                            <span class="font-bold text-slate-800"
                                >{{ filledSlots }} / {{ slots.length }}</span
                            >
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="text-slate-600">Estimasi total</span>
                            <span class="font-bold text-blue-700">{{
                                fmt(totalPrice)
                            }}</span>
                        </div>
                    </div>

                    <Button
                        type="submit"
                        :disabled="form.processing"
                        class="gap-2 bg-blue-600 text-xs font-bold tracking-widest uppercase hover:bg-blue-700"
                    >
                        <Loader2
                            v-if="form.processing"
                            class="h-4 w-4 animate-spin"
                        />
                        {{ isEdit ? 'Simpan Perubahan' : 'Buat Paket' }}
                    </Button>
                </div>

                <!-- Right: Component Slots -->
                <div class="flex flex-col gap-3 lg:col-span-2">
                    <div
                        data-tour="pc-package-form-components"
                        class="rounded-xl border bg-white p-5 shadow-sm"
                    >
                        <p
                            class="mb-4 text-xs font-bold tracking-wider text-slate-400 uppercase"
                        >
                            Pilih Komponen — klik slot untuk membuka pencarian
                            produk
                        </p>
                        <!-- Semua slot opsional, tapi paket kosong tidak ada isinya -->
                        <div
                            v-if="submitAttempted && filledSlots === 0"
                            class="mb-4 flex items-center gap-2 rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs text-red-700"
                        >
                            <AlertTriangle class="h-4 w-4 flex-shrink-0" />
                            Pilih minimal satu komponen sebelum menyimpan paket.
                        </div>
                        <InputError :message="form.errors.items" class="mb-3" />

                        <div class="flex flex-col gap-3">
                            <template v-for="slot in slots" :key="slot.key">
                                <ComponentSlotPicker
                                    v-for="(row, i) in rowsForSlot(slot.key)"
                                    :key="row.index"
                                    :slot="slot"
                                    :selected-sku="
                                        skuById(row.item.product_sku_id)
                                    "
                                    :options="skuOptionsForSlot(slot.key)"
                                    :has-error="false"
                                    :has-warning="
                                        i === 0 &&
                                        slotsWithWarning.has(slot.key)
                                    "
                                    :filter-hint="
                                        i === 0
                                            ? slotFilterHint(slot.key)
                                            : null
                                    "
                                    :qty="row.item.quantity"
                                    :hide-label="i > 0"
                                    :removable="
                                        rowsForSlot(slot.key).length > 1
                                    "
                                    @select="(id) => setSkuAt(row.index, id)"
                                    @update:qty="(q) => setQtyAt(row.index, q)"
                                    @remove="removeRow(row.index)"
                                />
                                <!-- Slot multi: RAM/Storage boleh diisi beberapa komponen berbeda -->
                                <button
                                    v-if="slot.multi && !!selectedSku(slot.key)"
                                    :key="`add-${slot.key}`"
                                    type="button"
                                    class="self-start rounded-lg border border-dashed border-blue-300 px-3 py-1.5 text-xs font-semibold text-blue-600 transition hover:border-blue-500 hover:bg-blue-50"
                                    @click="addRow(slot.key)"
                                >
                                    + Tambah {{ slot.short }}
                                </button>
                            </template>
                        </div>

                        <!-- Compatibility Warnings -->
                        <div
                            v-if="compatibilityWarnings.length > 0"
                            class="mt-4 flex flex-col gap-2"
                        >
                            <p
                                class="flex items-center gap-1.5 text-[10px] font-bold tracking-wider text-amber-600 uppercase"
                            >
                                <AlertTriangle class="h-3.5 w-3.5" />
                                Peringatan Kompatibilitas ({{
                                    compatibilityWarnings.length
                                }})
                            </p>
                            <div
                                v-for="(w, i) in compatibilityWarnings"
                                :key="i"
                                class="rounded-lg border border-amber-200 bg-amber-50 px-3.5 py-3 text-xs"
                            >
                                <p
                                    class="flex items-center gap-1 font-bold text-amber-800"
                                >
                                    <AlertTriangle
                                        class="h-3 w-3 flex-shrink-0"
                                    />
                                    {{ w.label }}:
                                    <span class="font-normal italic">{{
                                        w.skuName
                                    }}</span>
                                    tidak terdaftar cocok dengan komponen lain
                                    yang dipilih
                                </p>
                            </div>
                        </div>

                        <!-- All compatible -->
                        <div
                            v-else-if="hasCompatibilityData && filledSlots >= 2"
                            class="mt-4 flex items-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs text-emerald-700"
                        >
                            <CheckCircle2 class="h-4 w-4 flex-shrink-0" />
                            Semua komponen yang dipilih lolos pengecekan
                            kompatibilitas.
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
