<script setup lang="ts">
import { Button } from '@/components/ui/button';
import ComboBox from '@/components/ui/combo-box/ComboBox.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, X } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

interface Option {
    id: string;
    name: string;
}
interface SkuOption {
    value: string;
    label: string;
    category_id?: string | null;
    brand_id?: string | null;
}
interface AffOption {
    id: string;
    name: string;
    code: string;
}
interface CatItem {
    id: string;
    rate: number | null;
}
interface BrandItem {
    id: string;
    rate: number | null;
}
interface SkuItem {
    code: string;
    rate: number | null;
    is_excluded: boolean;
}
interface RuleData {
    id: string;
    name: string;
    type: 'category' | 'brand' | 'sku';
    commission_rate: number | null;
    is_active: boolean;
    start_date: string | null;
    end_date: string | null;
}

const props = defineProps<{
    rule: RuleData | null;
    categories: Option[];
    brands: Option[];
    skuOptions: SkuOption[];
    affiliateOptions: AffOption[];
    selectedCategories: CatItem[];
    selectedBrands: BrandItem[];
    selectedSkus: SkuItem[];
    selectedAffiliateIds: string[];
}>();

const isEdit = !!props.rule;

const form = useForm({
    name: props.rule?.name ?? '',
    type: props.rule?.type ?? ('category' as 'category' | 'brand' | 'sku'),
    commission_rate: props.rule?.commission_rate ?? (null as number | null),
    is_active: props.rule?.is_active ?? true,
    start_date: props.rule?.start_date ?? (null as string | null),
    end_date: props.rule?.end_date ?? (null as string | null),
    categories: props.selectedCategories.map((c) => ({ ...c })),
    brands: props.selectedBrands.map((b) => ({ ...b })),
    skus: props.selectedSkus.map((s) => ({
        ...s,
        is_excluded: s.is_excluded ?? false,
    })),
    affiliate_ids: [...props.selectedAffiliateIds],
});

// Reset target lists when type changes
watch(
    () => form.type,
    () => {
        form.categories = [];
        form.brands = [];
        form.skus = [];
    },
);

// Keep SKUs consistent when category selection changes
watch(
    () => form.categories.map((c) => c.id),
    (categoryIds) => {
        if (form.type !== 'category') return;
        const selected = new Set(categoryIds);
        form.skus = form.skus.filter((s) => {
            const opt = props.skuOptions.find((o) => o.value === s.code);
            if (!s.is_excluded) {
                // Extra SKU: remove if it now belongs to a selected category
                return !opt?.category_id || !selected.has(opt.category_id);
            } else {
                // Excluded SKU: keep only if it still belongs to a selected category
                return !!opt?.category_id && selected.has(opt.category_id);
            }
        });
    },
);

// Keep SKUs consistent when brand selection changes
watch(
    () => form.brands.map((b) => b.id),
    (brandIds) => {
        if (form.type !== 'brand') return;
        const selected = new Set(brandIds);
        form.skus = form.skus.filter((s) => {
            const opt = props.skuOptions.find((o) => o.value === s.code);
            if (!s.is_excluded) {
                // Extra SKU: remove if it now belongs to a selected brand
                return !opt?.brand_id || !selected.has(opt.brand_id);
            } else {
                // Excluded SKU: keep only if it still belongs to a selected brand
                return !!opt?.brand_id && selected.has(opt.brand_id);
            }
        });
    },
);

// ── Combobox pickers ──────────────────────────────────────────────────────────
const pickedCategory = ref<string | null>(null);
const pickedBrand = ref<string | null>(null);
const pickedSku = ref<string | null>(null);
const pickedExtraSku = ref<string | null>(null);
const pickedExcludedSku = ref<string | null>(null);
const pickedAffiliate = ref<string | null>(null);

// Default rates per tab — newly added items inherit this rate
const defaultCategoryRate = ref<number | null>(null);
const defaultBrandRate = ref<number | null>(null);
const defaultSkuRate = ref<number | null>(null);

// Auto-add on select
watch(pickedCategory, (val) => {
    if (val && !form.categories.find((c) => c.id === val)) {
        form.categories = [
            ...form.categories,
            { id: val, rate: defaultCategoryRate.value },
        ];
    }
    pickedCategory.value = null;
});
watch(pickedBrand, (val) => {
    if (val && !form.brands.find((b) => b.id === val)) {
        form.brands = [
            ...form.brands,
            { id: val, rate: defaultBrandRate.value },
        ];
    }
    pickedBrand.value = null;
});
watch(pickedSku, (val) => {
    if (val && !form.skus.find((s) => s.code === val)) {
        form.skus = [
            ...form.skus,
            { code: val, rate: defaultSkuRate.value, is_excluded: false },
        ];
    }
    pickedSku.value = null;
});
watch(pickedExtraSku, (val) => {
    const rate =
        form.type === 'category'
            ? defaultCategoryRate.value
            : defaultBrandRate.value;
    if (val && !form.skus.find((s) => s.code === val)) {
        form.skus = [...form.skus, { code: val, rate, is_excluded: false }];
    }
    pickedExtraSku.value = null;
});
watch(pickedExcludedSku, (val) => {
    if (val && !form.skus.find((s) => s.code === val)) {
        form.skus = [
            ...form.skus,
            { code: val, rate: null, is_excluded: true },
        ];
    }
    pickedExcludedSku.value = null;
});
watch(pickedAffiliate, (val) => {
    if (val && !form.affiliate_ids.includes(val)) {
        form.affiliate_ids = [...form.affiliate_ids, val];
    }
    pickedAffiliate.value = null;
});

// ── Select all ────────────────────────────────────────────────────────────────
const addAllCategories = () => {
    const ex = new Set(form.categories.map((c) => c.id));
    form.categories = [
        ...form.categories,
        ...categoryOptions.value
            .filter((o) => !ex.has(o.value))
            .map((o) => ({
                id: o.value,
                rate: defaultCategoryRate.value ?? null,
            })),
    ];
};
const clearAllCategories = () => {
    form.categories = [];
};
const addAllBrands = () => {
    const ex = new Set(form.brands.map((b) => b.id));
    form.brands = [
        ...form.brands,
        ...brandOptions.value
            .filter((o) => !ex.has(o.value))
            .map((o) => ({
                id: o.value,
                rate: defaultBrandRate.value ?? null,
            })),
    ];
};
const clearAllBrands = () => {
    form.brands = [];
};
const addAllSkus = () => {
    const ex = new Set(form.skus.map((s) => s.code));
    form.skus = [
        ...form.skus,
        ...skuOptions.value
            .filter((o) => !ex.has(o.value))
            .map((o) => ({
                code: o.value,
                rate: defaultSkuRate.value ?? null,
                is_excluded: false,
            })),
    ];
};
const clearAllSkus = () => {
    form.skus = [];
};
const addAllExtraSkus = () => {
    const rate =
        form.type === 'category'
            ? defaultCategoryRate.value
            : defaultBrandRate.value;
    const ex = new Set(form.skus.map((s) => s.code));
    form.skus = [
        ...form.skus,
        ...extraSkuOptions.value
            .filter((o) => !ex.has(o.value))
            .map((o) => ({
                code: o.value,
                rate: rate ?? null,
                is_excluded: false,
            })),
    ];
};
const clearAllExtraSkus = () => {
    form.skus = form.skus.filter((s) => s.is_excluded);
};
const addAllExcludedSkus = () => {
    const ex = new Set(form.skus.map((s) => s.code));
    form.skus = [
        ...form.skus,
        ...excludedSkuOptions.value
            .filter((o) => !ex.has(o.value))
            .map((o) => ({ code: o.value, rate: null, is_excluded: true })),
    ];
};
const clearAllExcludedSkus = () => {
    form.skus = form.skus.filter((s) => !s.is_excluded);
};
const addAllAffiliates = () => {
    const ex = new Set(form.affiliate_ids);
    form.affiliate_ids = [
        ...form.affiliate_ids,
        ...affiliateOptions.value
            .filter((o) => !ex.has(o.value))
            .map((o) => o.value),
    ];
};
const clearAllAffiliates = () => {
    form.affiliate_ids = [];
};

// ── Remove ────────────────────────────────────────────────────────────────────
const removeCategory = (id: string) => {
    form.categories = form.categories.filter((c) => c.id !== id);
};
const removeBrand = (id: string) => {
    form.brands = form.brands.filter((b) => b.id !== id);
};
const removeSku = (code: string) => {
    form.skus = form.skus.filter((s) => s.code !== code);
};
const removeAffiliate = (id: string) => {
    form.affiliate_ids = form.affiliate_ids.filter((x) => x !== id);
};

// ── Filtered options (exclude already-selected) ───────────────────────────────
const categoryOptions = computed(() =>
    [...props.categories]
        .sort((a, b) => a.name.localeCompare(b.name))
        .filter((c) => !form.categories.find((x) => x.id === c.id))
        .map((c) => ({ value: c.id, label: c.name })),
);
const brandOptions = computed(() =>
    [...props.brands]
        .sort((a, b) => a.name.localeCompare(b.name))
        .filter((b) => !form.brands.find((x) => x.id === b.id))
        .map((b) => ({ value: b.id, label: b.name })),
);
const skuOptions = computed(() =>
    props.skuOptions.filter((s) => !form.skus.find((x) => x.code === s.value)),
);
const extraSkuOptions = computed(() => {
    const addedCodes = new Set(form.skus.map((s) => s.code));
    const selectedCatIds = new Set(form.categories.map((c) => c.id));
    const selectedBrandIds = new Set(form.brands.map((b) => b.id));
    return props.skuOptions.filter((s) => {
        if (addedCodes.has(s.value)) return false;
        // Exclude SKUs that belong to the selected categories/brands (those are handled by the main rule)
        if (
            form.type === 'category' &&
            s.category_id &&
            selectedCatIds.has(s.category_id)
        )
            return false;
        if (
            form.type === 'brand' &&
            s.brand_id &&
            selectedBrandIds.has(s.brand_id)
        )
            return false;
        return true;
    });
});

// Excluded SKU options: only SKUs FROM the selected categories/brands, not yet added
const excludedSkuOptions = computed(() => {
    const addedCodes = new Set(form.skus.map((s) => s.code));
    const selectedCatIds = new Set(form.categories.map((c) => c.id));
    const selectedBrandIds = new Set(form.brands.map((b) => b.id));
    return props.skuOptions.filter((s) => {
        if (addedCodes.has(s.value)) return false;
        if (form.type === 'category')
            return !!s.category_id && selectedCatIds.has(s.category_id);
        if (form.type === 'brand')
            return !!s.brand_id && selectedBrandIds.has(s.brand_id);
        return false;
    });
});
const affiliateOptions = computed(() =>
    props.affiliateOptions
        .filter((a) => !form.affiliate_ids.includes(a.id))
        .map((a) => ({ value: a.id, label: a.name + ' (' + a.code + ')' })),
);

// ── Display helpers ───────────────────────────────────────────────────────────
const categoryName = (id: string) =>
    props.categories.find((c) => c.id === id)?.name ?? id;
const brandName = (id: string) =>
    props.brands.find((b) => b.id === id)?.name ?? id;
const affiliateName = (id: string) => {
    const a = props.affiliateOptions.find((x) => x.id === id);
    return a ? a.name + ' (' + a.code + ')' : id;
};

// ── Client-side validation ────────────────────────────────────────────────────
const submitted = ref(false);

const clientErrors = computed(() => {
    const e: Record<string, string> = {};
    if (!form.name.trim()) e.name = 'Nama rule wajib diisi.';
    if (form.type === 'category' && form.categories.length === 0)
        e.categories = 'Pilih minimal 1 kategori.';
    if (form.type === 'brand' && form.brands.length === 0)
        e.brands = 'Pilih minimal 1 brand.';
    if (
        form.type === 'sku' &&
        form.skus.filter((s) => !s.is_excluded).length === 0
    )
        e.skus = 'Pilih minimal 1 SKU.';
    if (form.affiliate_ids.length === 0)
        e.affiliate_ids = 'Pilih minimal 1 affiliate.';
    if (
        form.commission_rate !== null &&
        form.commission_rate !== undefined &&
        (Number(form.commission_rate) < 0 || Number(form.commission_rate) > 100)
    )
        e.commission_rate = 'Rate harus antara 0–100.';
    if (form.start_date && form.end_date && form.end_date < form.start_date)
        e.end_date = 'Tanggal berakhir harus setelah tanggal mulai.';
    return e;
});

// Merge: show client error first, fall back to server error
const err = (field: string) =>
    (submitted.value ? clientErrors.value[field] : undefined) ??
    (form.errors as any)[field];

const submit = () => {
    submitted.value = true;
    if (Object.keys(clientErrors.value).length > 0) return;
    if (isEdit) {
        form.patch(route('affiliate-commission-rules.update', props.rule!.id), {
            onError: () => {},
        });
    } else {
        form.post(route('affiliate-commission-rules.store'), {
            onError: () => {},
        });
    }
};

const breadcrumbs = [
    { title: 'Affiliate' },
    {
        title: 'Rule Komisi Khusus',
        href: route('affiliate-commission-rules.index'),
    },
    { title: isEdit ? 'Edit Rule' : 'Buat Rule' },
];
</script>

<template>
    <Head :title="isEdit ? 'Edit Rule Komisi' : 'Buat Rule Komisi'" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex max-w-5xl flex-1 flex-col gap-6 p-6">
            <div class="flex items-center gap-3">
                <Link :href="route('affiliate-commission-rules.index')">
                    <Button variant="ghost" size="sm"
                        ><ArrowLeft class="mr-1 h-4 w-4" />Kembali</Button
                    >
                </Link>
                <h1 class="text-2xl font-bold">
                    {{ isEdit ? 'Edit Rule Komisi' : 'Buat Rule Komisi' }}
                </h1>
            </div>

            <form
                @submit.prevent="submit"
                class="grid grid-cols-1 gap-6 lg:grid-cols-2"
            >
                <!-- Card Kiri: Target -->
                <div class="flex flex-col gap-5 rounded-xl border bg-card p-5">
                    <h2 class="font-semibold">Konfigurasi Target</h2>

                    <!-- Nama -->
                    <div class="flex flex-col gap-1.5">
                        <Label>Nama Rule</Label>
                        <Input
                            v-model="form.name"
                            placeholder="cth: GPU ASUS & MSI — 12%"
                        />
                        <p v-if="err('name')" class="text-xs text-red-500">
                            {{ err('name') }}
                        </p>
                    </div>

                    <!-- Tipe -->
                    <div class="flex flex-col gap-1.5">
                        <Label>Tipe Target</Label>
                        <div
                            class="flex overflow-hidden rounded-lg border text-sm"
                        >
                            <button
                                type="button"
                                @click="form.type = 'category'"
                                class="flex-1 py-2 font-medium transition-colors"
                                :class="
                                    form.type === 'category'
                                        ? 'bg-primary text-primary-foreground'
                                        : 'bg-background hover:bg-muted'
                                "
                            >
                                Kategori
                            </button>
                            <button
                                type="button"
                                @click="form.type = 'brand'"
                                class="flex-1 border-x py-2 font-medium transition-colors"
                                :class="
                                    form.type === 'brand'
                                        ? 'bg-primary text-primary-foreground'
                                        : 'bg-background hover:bg-muted'
                                "
                            >
                                Brand
                            </button>
                            <button
                                type="button"
                                @click="form.type = 'sku'"
                                class="flex-1 py-2 font-medium transition-colors"
                                :class="
                                    form.type === 'sku'
                                        ? 'bg-primary text-primary-foreground'
                                        : 'bg-background hover:bg-muted'
                                "
                            >
                                SKU
                            </button>
                        </div>
                    </div>

                    <!-- Target: Kategori -->
                    <template v-if="form.type === 'category'">
                        <div class="flex flex-col gap-2">
                            <div class="flex items-center justify-between">
                                <Label>Pilih Kategori</Label>
                                <div class="flex gap-2">
                                    <button
                                        type="button"
                                        @click="addAllCategories"
                                        :disabled="categoryOptions.length === 0"
                                        class="text-xs text-primary hover:underline disabled:opacity-40"
                                    >
                                        Pilih Semua
                                    </button>
                                    <button
                                        type="button"
                                        @click="clearAllCategories"
                                        :disabled="form.categories.length === 0"
                                        class="text-xs text-red-500 hover:underline disabled:opacity-40"
                                    >
                                        Hapus Semua
                                    </button>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <span
                                    class="shrink-0 text-xs text-muted-foreground"
                                    >Rate default:</span
                                >
                                <div class="relative w-32">
                                    <input
                                        type="number"
                                        v-model="defaultCategoryRate"
                                        min="0"
                                        max="100"
                                        step="0.01"
                                        placeholder="kosong = null"
                                        class="h-7 w-full rounded border bg-background px-2 pr-6 text-sm focus:ring-1 focus:ring-primary focus:outline-none"
                                    />
                                    <span
                                        class="absolute top-1/2 right-2 -translate-y-1/2 text-xs text-muted-foreground"
                                        >%</span
                                    >
                                </div>
                            </div>
                            <ComboBox
                                v-model="pickedCategory"
                                :options="categoryOptions"
                                placeholder="Cari dan pilih kategori..."
                                search-placeholder="Cari..."
                                empty-text="Tidak ditemukan"
                            />
                            <p
                                v-if="err('categories')"
                                class="text-xs text-red-500"
                            >
                                {{ err('categories') }}
                            </p>
                            <div
                                v-if="form.categories.length"
                                class="flex flex-col gap-1.5"
                            >
                                <div
                                    v-for="item in form.categories"
                                    :key="item.id"
                                    class="flex items-center gap-2 rounded-lg border bg-muted/50 px-3 py-2"
                                >
                                    <span class="flex-1 text-sm font-medium">{{
                                        categoryName(item.id)
                                    }}</span>
                                    <div class="relative w-28 shrink-0">
                                        <input
                                            type="number"
                                            v-model="item.rate"
                                            min="0"
                                            max="100"
                                            step="0.01"
                                            placeholder="Rate %"
                                            class="h-7 w-full rounded border bg-background px-2 pr-6 text-sm focus:ring-1 focus:ring-primary focus:outline-none"
                                        />
                                        <span
                                            class="absolute top-1/2 right-2 -translate-y-1/2 text-xs text-muted-foreground"
                                            >%</span
                                        >
                                    </div>
                                    <button
                                        type="button"
                                        @click="removeCategory(item.id)"
                                        class="shrink-0 text-muted-foreground hover:text-red-500"
                                    >
                                        <X class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- SKU Tambahan (di luar kategori) -->
                        <div class="flex flex-col gap-2 border-t pt-4">
                            <div class="flex items-center justify-between">
                                <Label class="text-xs text-muted-foreground"
                                    >SKU Tambahan (opsional — di luar kategori
                                    di atas)</Label
                                >
                                <div class="flex gap-2">
                                    <button
                                        type="button"
                                        @click="addAllExtraSkus"
                                        :disabled="extraSkuOptions.length === 0"
                                        class="text-xs text-primary hover:underline disabled:opacity-40"
                                    >
                                        Pilih Semua
                                    </button>
                                    <button
                                        type="button"
                                        @click="clearAllExtraSkus"
                                        :disabled="
                                            form.skus.filter(
                                                (s) => !s.is_excluded,
                                            ).length === 0
                                        "
                                        class="text-xs text-red-500 hover:underline disabled:opacity-40"
                                    >
                                        Hapus Semua
                                    </button>
                                </div>
                            </div>
                            <ComboBox
                                v-model="pickedExtraSku"
                                :options="extraSkuOptions"
                                placeholder="Cari SKU tambahan..."
                                search-placeholder="Cari SKU..."
                                empty-text="Tidak ditemukan"
                            />
                            <div
                                v-if="form.skus.some((s) => !s.is_excluded)"
                                class="flex flex-col gap-1.5"
                            >
                                <div
                                    v-for="item in form.skus.filter(
                                        (s) => !s.is_excluded,
                                    )"
                                    :key="item.code"
                                    class="flex items-center gap-2 rounded-lg border bg-muted/50 px-3 py-2"
                                >
                                    <span
                                        class="flex-1 font-mono text-xs text-muted-foreground"
                                        >{{ item.code }}</span
                                    >
                                    <div class="relative w-28 shrink-0">
                                        <input
                                            type="number"
                                            v-model="item.rate"
                                            min="0"
                                            max="100"
                                            step="0.01"
                                            placeholder="Rate %"
                                            class="h-7 w-full rounded border bg-background px-2 pr-6 text-sm focus:ring-1 focus:ring-primary focus:outline-none"
                                        />
                                        <span
                                            class="absolute top-1/2 right-2 -translate-y-1/2 text-xs text-muted-foreground"
                                            >%</span
                                        >
                                    </div>
                                    <button
                                        type="button"
                                        @click="removeSku(item.code)"
                                        class="shrink-0 text-muted-foreground hover:text-red-500"
                                    >
                                        <X class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- SKU Dikecualikan (dari dalam kategori) -->
                        <div class="flex flex-col gap-2 border-t pt-4">
                            <div class="flex items-center justify-between">
                                <Label class="text-xs text-muted-foreground"
                                    >SKU Dikecualikan (opsional — SKU dalam
                                    kategori yang tidak dilibatkan)</Label
                                >
                                <div class="flex gap-2">
                                    <button
                                        type="button"
                                        @click="addAllExcludedSkus"
                                        :disabled="
                                            excludedSkuOptions.length === 0
                                        "
                                        class="text-xs text-primary hover:underline disabled:opacity-40"
                                    >
                                        Pilih Semua
                                    </button>
                                    <button
                                        type="button"
                                        @click="clearAllExcludedSkus"
                                        :disabled="
                                            form.skus.filter(
                                                (s) => s.is_excluded,
                                            ).length === 0
                                        "
                                        class="text-xs text-red-500 hover:underline disabled:opacity-40"
                                    >
                                        Hapus Semua
                                    </button>
                                </div>
                            </div>
                            <ComboBox
                                v-model="pickedExcludedSku"
                                :options="excludedSkuOptions"
                                placeholder="Cari SKU dari kategori terpilih..."
                                search-placeholder="Cari SKU..."
                                empty-text="Pilih kategori terlebih dahulu"
                            />
                            <div
                                v-if="form.skus.some((s) => s.is_excluded)"
                                class="flex flex-col gap-1.5"
                            >
                                <div
                                    v-for="item in form.skus.filter(
                                        (s) => s.is_excluded,
                                    )"
                                    :key="item.code"
                                    class="flex items-center gap-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2"
                                >
                                    <span
                                        class="flex-1 font-mono text-xs text-red-600"
                                        >{{ item.code }}</span
                                    >
                                    <span class="shrink-0 text-xs text-red-400"
                                        >dikecualikan</span
                                    >
                                    <button
                                        type="button"
                                        @click="removeSku(item.code)"
                                        class="shrink-0 text-red-400 hover:text-red-600"
                                    >
                                        <X class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                            </div>
                        </div>
                    </template>

                    <!-- Target: Brand -->
                    <template v-if="form.type === 'brand'">
                        <div class="flex flex-col gap-2">
                            <div class="flex items-center justify-between">
                                <Label>Pilih Brand</Label>
                                <div class="flex gap-2">
                                    <button
                                        type="button"
                                        @click="addAllBrands"
                                        :disabled="brandOptions.length === 0"
                                        class="text-xs text-primary hover:underline disabled:opacity-40"
                                    >
                                        Pilih Semua
                                    </button>
                                    <button
                                        type="button"
                                        @click="clearAllBrands"
                                        :disabled="form.brands.length === 0"
                                        class="text-xs text-red-500 hover:underline disabled:opacity-40"
                                    >
                                        Hapus Semua
                                    </button>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <span
                                    class="shrink-0 text-xs text-muted-foreground"
                                    >Rate default:</span
                                >
                                <div class="relative w-32">
                                    <input
                                        type="number"
                                        v-model="defaultBrandRate"
                                        min="0"
                                        max="100"
                                        step="0.01"
                                        placeholder="kosong = null"
                                        class="h-7 w-full rounded border bg-background px-2 pr-6 text-sm focus:ring-1 focus:ring-primary focus:outline-none"
                                    />
                                    <span
                                        class="absolute top-1/2 right-2 -translate-y-1/2 text-xs text-muted-foreground"
                                        >%</span
                                    >
                                </div>
                            </div>
                            <ComboBox
                                v-model="pickedBrand"
                                :options="brandOptions"
                                placeholder="Cari dan pilih brand..."
                                search-placeholder="Cari..."
                                empty-text="Tidak ditemukan"
                            />
                            <p
                                v-if="err('brands')"
                                class="text-xs text-red-500"
                            >
                                {{ err('brands') }}
                            </p>
                            <div
                                v-if="form.brands.length"
                                class="flex flex-col gap-1.5"
                            >
                                <div
                                    v-for="item in form.brands"
                                    :key="item.id"
                                    class="flex items-center gap-2 rounded-lg border bg-muted/50 px-3 py-2"
                                >
                                    <span class="flex-1 text-sm font-medium">{{
                                        brandName(item.id)
                                    }}</span>
                                    <div class="relative w-28 shrink-0">
                                        <input
                                            type="number"
                                            v-model="item.rate"
                                            min="0"
                                            max="100"
                                            step="0.01"
                                            placeholder="Rate %"
                                            class="h-7 w-full rounded border bg-background px-2 pr-6 text-sm focus:ring-1 focus:ring-primary focus:outline-none"
                                        />
                                        <span
                                            class="absolute top-1/2 right-2 -translate-y-1/2 text-xs text-muted-foreground"
                                            >%</span
                                        >
                                    </div>
                                    <button
                                        type="button"
                                        @click="removeBrand(item.id)"
                                        class="shrink-0 text-muted-foreground hover:text-red-500"
                                    >
                                        <X class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- SKU Tambahan (di luar brand) -->
                        <div class="flex flex-col gap-2 border-t pt-4">
                            <div class="flex items-center justify-between">
                                <Label class="text-xs text-muted-foreground"
                                    >SKU Tambahan (opsional — di luar brand di
                                    atas)</Label
                                >
                                <div class="flex gap-2">
                                    <button
                                        type="button"
                                        @click="addAllExtraSkus"
                                        :disabled="extraSkuOptions.length === 0"
                                        class="text-xs text-primary hover:underline disabled:opacity-40"
                                    >
                                        Pilih Semua
                                    </button>
                                    <button
                                        type="button"
                                        @click="clearAllExtraSkus"
                                        :disabled="
                                            form.skus.filter(
                                                (s) => !s.is_excluded,
                                            ).length === 0
                                        "
                                        class="text-xs text-red-500 hover:underline disabled:opacity-40"
                                    >
                                        Hapus Semua
                                    </button>
                                </div>
                            </div>
                            <ComboBox
                                v-model="pickedExtraSku"
                                :options="extraSkuOptions"
                                placeholder="Cari SKU tambahan..."
                                search-placeholder="Cari SKU..."
                                empty-text="Tidak ditemukan"
                            />
                            <div
                                v-if="form.skus.some((s) => !s.is_excluded)"
                                class="flex flex-col gap-1.5"
                            >
                                <div
                                    v-for="item in form.skus.filter(
                                        (s) => !s.is_excluded,
                                    )"
                                    :key="item.code"
                                    class="flex items-center gap-2 rounded-lg border bg-muted/50 px-3 py-2"
                                >
                                    <span
                                        class="flex-1 font-mono text-xs text-muted-foreground"
                                        >{{ item.code }}</span
                                    >
                                    <div class="relative w-28 shrink-0">
                                        <input
                                            type="number"
                                            v-model="item.rate"
                                            min="0"
                                            max="100"
                                            step="0.01"
                                            placeholder="Rate %"
                                            class="h-7 w-full rounded border bg-background px-2 pr-6 text-sm focus:ring-1 focus:ring-primary focus:outline-none"
                                        />
                                        <span
                                            class="absolute top-1/2 right-2 -translate-y-1/2 text-xs text-muted-foreground"
                                            >%</span
                                        >
                                    </div>
                                    <button
                                        type="button"
                                        @click="removeSku(item.code)"
                                        class="shrink-0 text-muted-foreground hover:text-red-500"
                                    >
                                        <X class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- SKU Dikecualikan (dari dalam brand) -->
                        <div class="flex flex-col gap-2 border-t pt-4">
                            <div class="flex items-center justify-between">
                                <Label class="text-xs text-muted-foreground"
                                    >SKU Dikecualikan (opsional — SKU dalam
                                    brand yang tidak dilibatkan)</Label
                                >
                                <div class="flex gap-2">
                                    <button
                                        type="button"
                                        @click="addAllExcludedSkus"
                                        :disabled="
                                            excludedSkuOptions.length === 0
                                        "
                                        class="text-xs text-primary hover:underline disabled:opacity-40"
                                    >
                                        Pilih Semua
                                    </button>
                                    <button
                                        type="button"
                                        @click="clearAllExcludedSkus"
                                        :disabled="
                                            form.skus.filter(
                                                (s) => s.is_excluded,
                                            ).length === 0
                                        "
                                        class="text-xs text-red-500 hover:underline disabled:opacity-40"
                                    >
                                        Hapus Semua
                                    </button>
                                </div>
                            </div>
                            <ComboBox
                                v-model="pickedExcludedSku"
                                :options="excludedSkuOptions"
                                placeholder="Cari SKU dari brand terpilih..."
                                search-placeholder="Cari SKU..."
                                empty-text="Pilih brand terlebih dahulu"
                            />
                            <div
                                v-if="form.skus.some((s) => s.is_excluded)"
                                class="flex flex-col gap-1.5"
                            >
                                <div
                                    v-for="item in form.skus.filter(
                                        (s) => s.is_excluded,
                                    )"
                                    :key="item.code"
                                    class="flex items-center gap-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2"
                                >
                                    <span
                                        class="flex-1 font-mono text-xs text-red-600"
                                        >{{ item.code }}</span
                                    >
                                    <span class="shrink-0 text-xs text-red-400"
                                        >dikecualikan</span
                                    >
                                    <button
                                        type="button"
                                        @click="removeSku(item.code)"
                                        class="shrink-0 text-red-400 hover:text-red-600"
                                    >
                                        <X class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                            </div>
                        </div>
                    </template>

                    <!-- Target: SKU -->
                    <template v-if="form.type === 'sku'">
                        <div class="flex flex-col gap-2">
                            <div class="flex items-center justify-between">
                                <Label>Pilih SKU</Label>
                                <div class="flex gap-2">
                                    <button
                                        type="button"
                                        @click="addAllSkus"
                                        :disabled="skuOptions.length === 0"
                                        class="text-xs text-primary hover:underline disabled:opacity-40"
                                    >
                                        Pilih Semua
                                    </button>
                                    <button
                                        type="button"
                                        @click="clearAllSkus"
                                        :disabled="form.skus.length === 0"
                                        class="text-xs text-red-500 hover:underline disabled:opacity-40"
                                    >
                                        Hapus Semua
                                    </button>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <span
                                    class="shrink-0 text-xs text-muted-foreground"
                                    >Rate default:</span
                                >
                                <div class="relative w-32">
                                    <input
                                        type="number"
                                        v-model="defaultSkuRate"
                                        min="0"
                                        max="100"
                                        step="0.01"
                                        placeholder="kosong = null"
                                        class="h-7 w-full rounded border bg-background px-2 pr-6 text-sm focus:ring-1 focus:ring-primary focus:outline-none"
                                    />
                                    <span
                                        class="absolute top-1/2 right-2 -translate-y-1/2 text-xs text-muted-foreground"
                                        >%</span
                                    >
                                </div>
                            </div>
                            <ComboBox
                                v-model="pickedSku"
                                :options="skuOptions"
                                placeholder="Cari SKU atau nama produk..."
                                search-placeholder="Cari SKU..."
                                empty-text="Tidak ditemukan"
                            />
                            <p v-if="err('skus')" class="text-xs text-red-500">
                                {{ err('skus') }}
                            </p>
                            <div
                                v-if="form.skus.length"
                                class="flex flex-col gap-1.5"
                            >
                                <div
                                    v-for="item in form.skus"
                                    :key="item.code"
                                    class="flex items-center gap-2 rounded-lg border bg-muted/50 px-3 py-2"
                                >
                                    <span
                                        class="flex-1 font-mono text-xs text-muted-foreground"
                                        >{{ item.code }}</span
                                    >
                                    <div class="relative w-28 shrink-0">
                                        <input
                                            type="number"
                                            v-model="item.rate"
                                            min="0"
                                            max="100"
                                            step="0.01"
                                            placeholder="Rate %"
                                            class="h-7 w-full rounded border bg-background px-2 pr-6 text-sm focus:ring-1 focus:ring-primary focus:outline-none"
                                        />
                                        <span
                                            class="absolute top-1/2 right-2 -translate-y-1/2 text-xs text-muted-foreground"
                                            >%</span
                                        >
                                    </div>
                                    <button
                                        type="button"
                                        @click="removeSku(item.code)"
                                        class="shrink-0 text-muted-foreground hover:text-red-500"
                                    >
                                        <X class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Card Kanan: Rate, Affiliate, Status -->
                <div class="flex flex-col gap-5 rounded-xl border bg-card p-5">
                    <h2 class="font-semibold">Rate & Affiliate</h2>

                    <!-- Rate Lainnya (catch-all) -->
                    <div class="flex flex-col gap-1.5">
                        <Label
                            >Rate untuk Item Lainnya (%)
                            <span
                                class="text-xs font-normal text-muted-foreground"
                                >— opsional</span
                            ></Label
                        >
                        <div class="relative">
                            <Input
                                v-model="form.commission_rate"
                                type="number"
                                min="0"
                                max="100"
                                step="0.01"
                                placeholder="Kosong = pakai rate global setelan"
                                class="pr-8"
                            />
                            <span
                                class="absolute top-1/2 right-3 -translate-y-1/2 text-sm text-muted-foreground"
                                >%</span
                            >
                        </div>
                        <p class="text-xs text-muted-foreground">
                            Berlaku untuk item yang tidak masuk dalam daftar di
                            kiri. Jika kosong, pakai rate global affiliate.
                        </p>
                        <p
                            v-if="err('commission_rate')"
                            class="text-xs text-red-500"
                        >
                            {{ err('commission_rate') }}
                        </p>
                    </div>

                    <!-- Tanggal -->
                    <div class="flex flex-col gap-1.5">
                        <Label
                            >Periode Berlaku
                            <span
                                class="text-xs font-normal text-muted-foreground"
                                >— opsional</span
                            ></Label
                        >
                        <div class="grid grid-cols-2 gap-2">
                            <div class="flex flex-col gap-1">
                                <span class="text-xs text-muted-foreground"
                                    >Mulai</span
                                >
                                <Input v-model="form.start_date" type="date" />
                            </div>
                            <div class="flex flex-col gap-1">
                                <span class="text-xs text-muted-foreground"
                                    >Berakhir</span
                                >
                                <Input
                                    v-model="form.end_date"
                                    type="date"
                                    :min="form.start_date ?? undefined"
                                />
                            </div>
                        </div>
                        <p
                            v-if="err('start_date') || err('end_date')"
                            class="text-xs text-red-500"
                        >
                            {{ err('start_date') || err('end_date') }}
                        </p>
                    </div>

                    <!-- Affiliate -->
                    <div class="flex flex-col gap-2">
                        <div class="flex items-center justify-between">
                            <Label>Berlaku untuk Affiliate</Label>
                            <div class="flex gap-2">
                                <button
                                    type="button"
                                    @click="addAllAffiliates"
                                    :disabled="affiliateOptions.length === 0"
                                    class="text-xs text-primary hover:underline disabled:opacity-40"
                                >
                                    Pilih Semua
                                </button>
                                <button
                                    type="button"
                                    @click="clearAllAffiliates"
                                    :disabled="form.affiliate_ids.length === 0"
                                    class="text-xs text-red-500 hover:underline disabled:opacity-40"
                                >
                                    Hapus Semua
                                </button>
                            </div>
                        </div>
                        <ComboBox
                            v-model="pickedAffiliate"
                            :options="affiliateOptions"
                            placeholder="Cari dan pilih affiliate..."
                            search-placeholder="Cari affiliate..."
                            empty-text="Tidak ditemukan"
                        />
                        <p
                            v-if="err('affiliate_ids')"
                            class="text-xs text-red-500"
                        >
                            {{ err('affiliate_ids') }}
                        </p>
                        <div
                            v-if="form.affiliate_ids.length"
                            class="flex flex-col gap-1.5"
                        >
                            <div
                                v-for="id in form.affiliate_ids"
                                :key="id"
                                class="flex items-center justify-between rounded-lg border bg-muted/50 px-3 py-2 text-sm"
                            >
                                <span>{{ affiliateName(id) }}</span>
                                <button
                                    type="button"
                                    @click="removeAffiliate(id)"
                                    class="text-muted-foreground hover:text-red-500"
                                >
                                    <X class="h-3.5 w-3.5" />
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Status -->
                    <div
                        class="flex items-center justify-between border-t pt-4"
                    >
                        <Label>Status Aktif</Label>
                        <button
                            type="button"
                            @click="form.is_active = !form.is_active"
                            class="relative inline-flex h-6 w-11 items-center rounded-full transition-colors focus:outline-none"
                            :class="
                                form.is_active
                                    ? 'bg-primary'
                                    : 'bg-muted-foreground/30'
                            "
                        >
                            <span
                                class="inline-block h-4 w-4 transform rounded-full bg-white shadow transition-transform"
                                :class="
                                    form.is_active
                                        ? 'translate-x-6'
                                        : 'translate-x-1'
                                "
                            />
                        </button>
                    </div>

                    <!-- Submit -->
                    <div class="mt-auto flex gap-2 border-t pt-4">
                        <Button
                            type="submit"
                            :disabled="form.processing"
                            class="flex-1"
                        >
                            {{
                                form.processing
                                    ? 'Menyimpan...'
                                    : isEdit
                                      ? 'Perbarui Rule'
                                      : 'Simpan Rule'
                            }}
                        </Button>
                        <Link :href="route('affiliate-commission-rules.index')">
                            <Button type="button" variant="outline"
                                >Batal</Button
                            >
                        </Link>
                    </div>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
