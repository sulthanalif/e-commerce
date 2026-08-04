<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import CompatibilityProductPickerModal from '@/components/pc-builder/CompatibilityProductPickerModal.vue';
import { Button } from '@/components/ui/button';
import ComboBox from '@/components/ui/combo-box/ComboBox.vue';
import Label from '@/components/ui/label/Label.vue';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    mergeSlotCategories,
    mergeSlotDefs,
    type ServerSlotDef,
} from '@/composables/usePcSlots';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Check,
    Loader2,
    Package,
    Plus,
    RefreshCw,
    Search,
    ShieldCheck,
    X,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

interface Slot {
    key: string;
    label: string;
    icon: string;
    category: string;
}

interface SlotProduct {
    id: string;
    name: string;
    product_code: string | null;
    category_name: string;
    image: string | null;
}

const imgSrc = (image: string | null) =>
    image ? `/storage/${image}` : '/images/default.jpg';
const onImgError = (e: Event) => {
    (e.target as HTMLImageElement).src = '/images/default.jpg';
};

const props = defineProps<{
    /** Slot milik kategori builder terpilih; kosong = delapan slot lama. */
    slotDefs?: ServerSlotDef[];
    slotProducts: SlotProduct[];
    builderCategories: { id: string; name: string }[];
    anchor?: SlotProduct;
    builderCategoryId?: string;
    compatibleIds?: string[];
}>();

const isEdit = computed(() => !!props.anchor);

// Slot ikut kategori builder. Label & ikon diambil dari kamus SLOTS di usePcSlots.ts,
// `category` dipakai untuk menyaring produk per slot.
const slotCategories = computed(() => mergeSlotCategories(props.slotDefs));
const slots = computed<Slot[]>(() =>
    mergeSlotDefs(props.slotDefs).map((s) => ({
        key: s.key,
        label: s.label,
        icon: s.icon,
        category: slotCategories.value[s.key]?.[0] ?? '',
    })),
);

// Aturan kompatibilitas selalu milik satu kategori builder — harus dipilih
// duluan sebelum anchor & komponen pasangannya bisa disentuh.
const builderCategoryId = ref(props.builderCategoryId ?? '');
const builderCategoryOptions = computed(() =>
    props.builderCategories.map((c) => ({ value: c.id, label: c.name })),
);
const builderCategoryName = computed(
    () =>
        props.builderCategories.find((c) => c.id === builderCategoryId.value)
            ?.name ?? '',
);

const reloadingSlots = ref(false);

// --- Anchor product ---
const selectedAnchor = ref<SlotProduct | null>(props.anchor ?? null);

const anchorSlot = computed(
    () =>
        slots.value.find(
            (s) => s.category === selectedAnchor.value?.category_name,
        ) ?? null,
);

const otherSlots = computed(() =>
    slots.value.filter((s) => s.key !== anchorSlot.value?.key),
);

// --- Anchor picker modal settings ---
const anchorModalOpen = ref(false);
const anchorSlotFilter = ref('all');

const anchorModalOptions = computed(() => {
    return props.slotProducts.filter((p) => {
        if (anchorSlotFilter.value && anchorSlotFilter.value !== 'all') {
            const slot = slots.value.find(
                (s) => s.key === anchorSlotFilter.value,
            );
            if (slot && p.category_name !== slot.category) return false;
        }
        return true;
    });
});

const openAnchorModal = () => {
    anchorModalOpen.value = true;
};

const onAnchorSelect = (id: string | string[]) => {
    const selectedId = Array.isArray(id) ? id[0] : id;
    const found = props.slotProducts.find((p) => p.id === selectedId);
    if (found) {
        pickAnchor(found);
    }
};

const pickAnchor = (p: SlotProduct) => {
    selectedAnchor.value = p;
    selectedIds.value = [];
};

const changeAnchor = () => {
    selectedAnchor.value = null;
    selectedIds.value = [];
};

// --- Compatible product selection ---
const selectedIds = ref<string[]>(props.compatibleIds ?? []);

const activeSlotForModal = ref<Slot | null>(null);
const compatibleModalOpen = ref(false);

const activeSlotOptions = computed(() => {
    if (!activeSlotForModal.value) return [];
    const slot = activeSlotForModal.value;
    return props.slotProducts.filter((p) => p.category_name === slot.category);
});

const openCompatibleModal = (slot: Slot) => {
    activeSlotForModal.value = slot;
    compatibleModalOpen.value = true;
};

const onCompatibleSelect = (ids: string | string[]) => {
    if (!activeSlotForModal.value) return;
    const selected = Array.isArray(ids) ? ids : [ids];
    setValuesForSlot(activeSlotForModal.value.key, selected);
};

// Modal mengirim tiap klik kartu, jadi simpan ke server ditunda sampai modal
// ditutup — kalau tidak, satu request per kartu.
const closeCompatibleModal = () => {
    compatibleModalOpen.value = false;
    autoSave();
};

const removeCompatibleProduct = (slotKey: string, productId: string) => {
    const current = valuesForSlot(slotKey);
    const updated = current.filter((id) => id !== productId);
    setValuesForSlot(slotKey, updated);
    autoSave();
};

const getProductById = (id: string): SlotProduct | undefined => {
    return props.slotProducts.find((p) => p.id === id);
};

const slotIdSet = (slotKey: string) => {
    const slot = slots.value.find((s) => s.key === slotKey);
    if (!slot) return new Set<string>();
    return new Set(
        props.slotProducts
            .filter((p) => p.category_name === slot.category)
            .map((p) => p.id),
    );
};

const valuesForSlot = (slotKey: string): string[] => {
    const ids = slotIdSet(slotKey);
    return selectedIds.value.filter((id) => ids.has(id));
};

const setValuesForSlot = (slotKey: string, values: string[]) => {
    const ids = slotIdSet(slotKey);
    const rest = selectedIds.value.filter((id) => !ids.has(id));
    selectedIds.value = [...rest, ...values];
};

const totalSelected = computed(() => selectedIds.value.length);

// --- Form submission ---
const form = useForm({
    builder_category_id: props.builderCategoryId ?? '',
    anchor_id: props.anchor?.id ?? '',
    compatible_ids: props.compatibleIds ?? ([] as string[]),
});

watch(selectedAnchor, (a) => {
    form.anchor_id = a?.id ?? '';
});
// Ganti kategori = set aturan yang lain sama sekali, jadi pilihan direset.
watch(builderCategoryId, (id) => {
    form.builder_category_id = id;
    if (!isEdit.value) {
        selectedAnchor.value = null;
        selectedIds.value = [];
    }
    if (!id) return;
    // Tiap kategori builder punya kumpulan komponennya sendiri, jadi daftar slot
    // dan produknya diambil ulang dari server — sama seperti form paket.
    reloadingSlots.value = true;
    router.reload({
        only: ['slotDefs', 'slotProducts'],
        data: { builder_category_id: id },
        onFinish: () => (reloadingSlots.value = false),
    });
});
watch(
    selectedIds,
    (v) => {
        form.compatible_ids = v;
    },
    { deep: true },
);

const submit = (silent: boolean) => {
    if (!form.builder_category_id) return;
    if (silent && !form.anchor_id) return;

    // watch(selectedIds) baru jalan di tick berikutnya — auto-save dipanggil
    // tepat setelah pilihan berubah, jadi disalin manual biar tidak ketinggalan.
    form.compatible_ids = [...selectedIds.value];
    form.transform((d) => ({ ...d, silent }));
    // Auto-save tidak boleh memicu redirect ke index — controller balas back()
    // untuk request `silent`, jadi state form tetap utuh.
    // ponytail: back() ikut mengirim ulang slotProducts. Kalau terasa lambat,
    // pindah ke router.post dengan `only: []` supaya propsnya tidak diambil ulang.
    const opts = silent
        ? { preserveScroll: true, preserveState: true }
        : { preserveScroll: true };

    if (isEdit.value) {
        form.put(route('master.pc-compatibility.update', props.anchor!.id), opts);
    } else {
        // syncPairs mengganti utuh per (kategori × anchor), jadi store berulang aman.
        form.post(route('master.pc-compatibility.store'), opts);
    }
};

const onSubmit = () => submit(false);

// Dipanggil tiap pilihan slot berubah — modal "Simpan Pilihan" & hapus produk.
const autoSave = () => submit(true);

const savedAt = ref('');
watch(
    () => form.recentlySuccessful,
    (ok) => {
        if (ok) savedAt.value = new Date().toLocaleTimeString('id-ID');
    },
);

const breadcrumbs = [
    {
        title: 'Kompatibilitas Produk',
        href: route('master.pc-compatibility.index'),
    },
    { title: isEdit.value ? 'Edit' : 'Atur Kompatibilitas' },
];
</script>

<template>
    <Head :title="isEdit ? 'Edit Kompatibilitas' : 'Atur Kompatibilitas'" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="mx-auto flex w-full max-w-4xl flex-1 flex-col gap-6 p-6">
            <!-- Back + Title -->
            <div class="flex items-center gap-3">
                <Link :href="route('master.pc-compatibility.index')">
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
                    <ShieldCheck class="h-5 w-5" />
                    {{ isEdit ? 'Edit Kompatibilitas' : 'Atur Kompatibilitas' }}
                </h1>
            </div>

            <!-- Step 0: kategori builder — aturan selalu milik satu kategori -->
            <div
                data-tour="pc-compatibility-builder-category"
                class="flex flex-col gap-2 rounded-xl border bg-white p-6 shadow-sm"
            >
                <Label
                    class="text-xs font-bold tracking-wider text-slate-400 uppercase"
                    >Kategori Builder <span class="text-red-500">*</span></Label
                >
                <div class="max-w-md">
                    <ComboBox
                        v-model="builderCategoryId"
                        :options="builderCategoryOptions"
                        :disabled="isEdit"
                        placeholder="Pilih kategori builder..."
                        search-placeholder="Cari kategori..."
                    />
                </div>
                <p class="text-xs text-slate-500">
                    <template v-if="isEdit">
                        Aturan ini milik kategori
                        <strong>{{ builderCategoryName }}</strong
                        >. Untuk kategori lain, buat aturan baru dari halaman
                        daftar.
                    </template>
                    <template v-else>
                        Aturan kompatibilitas berlaku per bentuk rakitan. Produk
                        yang sama bisa punya daftar pasangan berbeda di PC, PC
                        Mini, dan PC AIO.
                    </template>
                </p>
                <InputError :message="form.errors.builder_category_id" />
            </div>

            <!-- Belum pilih kategori: kunci langkah berikutnya -->
            <div
                v-if="!builderCategoryId"
                class="rounded-xl border border-dashed bg-slate-50/50 p-8 text-center text-sm text-slate-500"
            >
                Pilih kategori builder dulu untuk mulai menentukan produk utama
                dan pasangannya.
            </div>

            <!-- Step 1: pilih anchor (create mode only, belum pilih) -->
            <div
                v-else-if="!selectedAnchor"
                data-tour="pc-compatibility-anchor-picker"
                class="flex flex-col gap-4 rounded-xl border bg-white p-6 shadow-sm"
            >
                <div
                    class="flex flex-col items-center justify-center gap-4 rounded-xl border border-dashed border-slate-300 bg-slate-50/30 p-8 text-center"
                >
                    <div
                        class="flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400"
                    >
                        <Package class="h-6 w-6" />
                    </div>
                    <div class="max-w-sm">
                        <h3 class="font-bold text-slate-700">
                            Pilih Produk Utama (Anchor)
                        </h3>
                        <p class="mt-1 text-xs text-slate-500">
                            Pilih produk utama terlebih dahulu untuk mulai
                            mengatur daftar produk lain yang kompatibel
                            dengannya.
                        </p>
                    </div>

                    <div
                        class="flex w-full max-w-md flex-col items-stretch gap-3 pt-2 sm:flex-row"
                    >
                        <div class="flex-1">
                            <Select v-model="anchorSlotFilter">
                                <SelectTrigger class="w-full bg-white">
                                    <SelectValue placeholder="Semua kategori" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="all"
                                        >Semua Kategori</SelectItem
                                    >
                                    <SelectItem
                                        v-for="s in slots"
                                        :key="s.key"
                                        :value="s.key"
                                    >
                                        {{ s.icon }} {{ s.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                        <Button
                            type="button"
                            class="gap-2 bg-blue-600 font-bold text-white hover:bg-blue-700"
                            @click="openAnchorModal"
                        >
                            <Search class="h-4 w-4" /> Cari Produk
                        </Button>
                    </div>
                </div>
            </div>

            <!-- Step 2: atur kompatibilitas per komponen lain -->
            <form v-else @submit.prevent="onSubmit" class="flex flex-col gap-6">
                <!-- Selected Anchor Info -->
                <div
                    class="flex items-center justify-between gap-3 rounded-xl border bg-white p-5 shadow-sm"
                >
                    <div class="flex min-w-0 items-center gap-3">
                        <div class="relative h-11 w-11 shrink-0">
                            <div
                                class="absolute inset-0 flex items-center justify-center rounded-md border border-dashed bg-muted/50"
                            >
                                <Package
                                    class="h-4 w-4 text-muted-foreground opacity-30"
                                />
                            </div>
                            <img
                                :src="imgSrc(selectedAnchor.image)"
                                @error="onImgError"
                                class="absolute inset-0 h-11 w-11 rounded-md border bg-white object-cover"
                            />
                        </div>
                        <div class="min-w-0">
                            <p
                                class="text-xs font-bold tracking-wider text-slate-400 uppercase"
                            >
                                Produk Utama
                            </p>
                            <p
                                class="flex items-center gap-1.5 truncate font-semibold"
                            >
                                {{ anchorSlot?.icon }} {{ selectedAnchor.name }}
                            </p>
                            <p class="text-xs text-muted-foreground">
                                {{ selectedAnchor.product_code || '-' }} &bull;
                                {{ selectedAnchor.category_name }}
                            </p>
                        </div>
                    </div>
                    <Button
                        v-if="!isEdit"
                        type="button"
                        variant="outline"
                        size="sm"
                        class="shrink-0 gap-1.5"
                        @click="changeAnchor"
                    >
                        <RefreshCw class="h-3.5 w-3.5" /> Ganti Produk
                    </Button>
                </div>
                <InputError :message="form.errors.anchor_id" />

                <!-- Compatible Slots list -->
                <div
                    data-tour="pc-compatibility-slots"
                    class="flex flex-col gap-6 rounded-xl border bg-white p-6 shadow-sm"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h2
                                class="mb-1 text-sm font-bold tracking-wider text-slate-400 uppercase"
                            >
                                Atur Kompatibilitas ({{ totalSelected }} produk
                                dipilih)
                            </h2>
                            <p class="text-xs text-slate-500">
                                Tentukan produk dari komponen lain yang
                                kompatibel dengan produk utama di atas.
                                Perubahan tersimpan otomatis.
                            </p>
                        </div>
                        <span
                            v-if="form.processing || savedAt"
                            class="flex shrink-0 items-center gap-1.5 rounded-full border px-2.5 py-1 text-[11px] font-semibold"
                            :class="
                                form.processing
                                    ? 'border-slate-200 bg-slate-50 text-slate-500'
                                    : 'border-emerald-200 bg-emerald-50 text-emerald-700'
                            "
                        >
                            <Loader2
                                v-if="form.processing"
                                class="h-3 w-3 animate-spin"
                            />
                            <Check v-else class="h-3 w-3" />
                            {{
                                form.processing
                                    ? 'Menyimpan...'
                                    : `Tersimpan ${savedAt}`
                            }}
                        </span>
                    </div>

                    <div class="flex flex-col gap-4">
                        <div
                            v-for="slot in otherSlots"
                            :key="slot.key"
                            class="slot-container flex flex-col gap-3 rounded-xl border bg-slate-50/50 p-4"
                        >
                            <!-- Slot Header -->
                            <div
                                class="flex items-center justify-between border-b border-slate-100 pb-2"
                            >
                                <Label
                                    class="flex items-center gap-1.5 text-xs font-bold tracking-wider text-slate-700 uppercase"
                                >
                                    {{ slot.icon }} {{ slot.label }}
                                </Label>
                                <span
                                    class="rounded-full border bg-white px-2 py-0.5 text-xs font-semibold text-slate-500"
                                >
                                    {{ valuesForSlot(slot.key).length }}
                                    terpilih
                                </span>
                            </div>

                            <!-- Selected Products Grid -->
                            <div
                                v-if="valuesForSlot(slot.key).length > 0"
                                class="grid grid-cols-1 gap-2 sm:grid-cols-2"
                            >
                                <div
                                    v-for="id in valuesForSlot(slot.key)"
                                    :key="id"
                                    class="group flex items-center gap-2.5 rounded-lg border bg-white p-2 shadow-sm transition-colors hover:border-blue-300"
                                >
                                    <img
                                        :src="imgSrc(getProductById(id)?.image)"
                                        @error="onImgError"
                                        class="h-9 w-9 shrink-0 rounded-md border bg-white object-cover"
                                    />
                                    <div class="min-w-0 flex-1">
                                        <p
                                            class="truncate text-xs font-semibold text-slate-800"
                                            :title="getProductById(id)?.name"
                                        >
                                            {{ getProductById(id)?.name }}
                                        </p>
                                        <p
                                            class="truncate text-[10px] text-slate-500"
                                        >
                                            {{
                                                getProductById(id)
                                                    ?.product_code || '-'
                                            }}
                                        </p>
                                    </div>
                                    <button
                                        type="button"
                                        class="rounded p-1 text-slate-400 transition-colors hover:bg-red-50 hover:text-red-500"
                                        @click="
                                            removeCompatibleProduct(
                                                slot.key,
                                                id,
                                            )
                                        "
                                    >
                                        <X class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                            </div>

                            <!-- Empty State -->
                            <div
                                v-else
                                class="rounded-lg border border-dashed bg-white/50 py-5 text-center"
                            >
                                <p class="text-xs text-slate-400 italic">
                                    Belum ada produk kompatibel terpilih
                                </p>
                            </div>

                            <!-- Action Button -->
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                class="w-full gap-1.5 border-dashed border-blue-200 font-semibold text-blue-600 hover:bg-blue-50/50"
                                @click="openCompatibleModal(slot)"
                            >
                                <Plus class="h-3.5 w-3.5" /> Pilih Produk
                                Kompatibel
                            </Button>
                        </div>
                    </div>
                </div>

                <!-- Actions -->
                <div class="flex items-center justify-end gap-3">
                    <Link :href="route('master.pc-compatibility.index')">
                        <Button type="button" variant="outline">Batal</Button>
                    </Link>
                    <Button
                        type="submit"
                        :disabled="form.processing"
                        class="gap-2 bg-blue-600 text-xs font-bold tracking-widest uppercase hover:bg-blue-700"
                    >
                        <Loader2
                            v-if="form.processing"
                            class="h-3.5 w-3.5 animate-spin"
                        />
                        {{
                            isEdit
                                ? 'Simpan Perubahan'
                                : 'Simpan Kompatibilitas'
                        }}
                    </Button>
                </div>
            </form>
        </div>
    </AppLayout>

    <!-- Modals -->
    <!-- Modal Picker for Anchor Product (Single Select) -->
    <CompatibilityProductPickerModal
        :open="anchorModalOpen"
        slot-label="Produk Utama"
        slot-icon="🎯"
        :options="anchorModalOptions"
        :multiple="false"
        @select="onAnchorSelect"
        @close="anchorModalOpen = false"
    />

    <!-- Modal Picker for Compatible Products (Multi Select) -->
    <CompatibilityProductPickerModal
        v-if="activeSlotForModal"
        :open="compatibleModalOpen"
        :slot-label="activeSlotForModal.label"
        :slot-icon="activeSlotForModal.icon"
        :options="activeSlotOptions"
        :multiple="true"
        :model-value="valuesForSlot(activeSlotForModal.key)"
        @select="onCompatibleSelect"
        @close="closeCompatibleModal"
    />
</template>
