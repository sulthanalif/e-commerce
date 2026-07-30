<script setup lang="ts">
import ConfirmDialog from '@/components/AlertDialog.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import Input from '@/components/ui/input/Input.vue';
import Label from '@/components/ui/label/Label.vue';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetFooter,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { Textarea } from '@/components/ui/textarea';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { Loader2, Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface Tier {
    id: string;
    key: string;
    title: string;
    label: string | null;
    description: string | null;
    tag: string | null;
    icon: string | null;
    min_price: number;
    max_price: number | null;
    sort_order: number;
    is_active: boolean;
}

interface PcType {
    id: string;
    key: string;
    title: string;
    label: string | null;
    description: string | null;
    chips: string[] | null;
    icon: string | null;
    sort_order: number;
    is_active: boolean;
}

const props = defineProps<{ tiers: Tier[]; types: PcType[] }>();

const page = usePage();
const perms = (page.props.auth as any).permissions as Record<string, boolean>;
const canCreate = computed(() => !!perms['pc-option-create']);
const canEdit = computed(() => !!perms['pc-option-edit']);
const canDelete = computed(() => !!perms['pc-option-delete']);

const tab = ref<'tier' | 'type'>('tier');

const fmt = (n: number) => 'Rp ' + n.toLocaleString('id-ID');

// ── Budget tier ───────────────────────────────────────────────
const tierSheet = ref(false);
const tierEditingId = ref<string | null>(null);

const tierForm = useForm({
    key: '',
    title: '',
    label: '',
    description: '',
    tag: '',
    icon: '',
    min_price: 0,
    max_price: null as number | null,
    sort_order: 0,
    is_active: true,
});

const openTierCreate = () => {
    tierEditingId.value = null;
    tierForm.reset();
    tierForm.clearErrors();
    tierForm.sort_order = props.tiers.length;
    tierSheet.value = true;
};

const openTierEdit = (t: Tier) => {
    tierEditingId.value = t.id;
    tierForm.clearErrors();
    Object.assign(tierForm, {
        key: t.key,
        title: t.title,
        label: t.label ?? '',
        description: t.description ?? '',
        tag: t.tag ?? '',
        icon: t.icon ?? '',
        min_price: t.min_price,
        max_price: t.max_price,
        sort_order: t.sort_order,
        is_active: Boolean(t.is_active),
    });
    tierSheet.value = true;
};

const submitTier = () => {
    const done = {
        preserveScroll: true,
        onSuccess: () => (tierSheet.value = false),
    };
    tierEditingId.value
        ? tierForm.put(
              route('master.pc-options.tiers.update', tierEditingId.value),
              done,
          )
        : tierForm.post(route('master.pc-options.tiers.store'), done);
};

// ── Kebutuhan ─────────────────────────────────────────────────
const typeSheet = ref(false);
const typeEditingId = ref<string | null>(null);

const typeForm = useForm({
    key: '',
    title: '',
    label: '',
    description: '',
    chips: [] as string[],
    icon: '',
    sort_order: 0,
    is_active: true,
});

const chipInput = ref('');
const addChip = () => {
    const v = chipInput.value.trim();
    if (v && !typeForm.chips.includes(v)) typeForm.chips.push(v);
    chipInput.value = '';
};
const removeChip = (i: number) => typeForm.chips.splice(i, 1);

const openTypeCreate = () => {
    typeEditingId.value = null;
    typeForm.reset();
    typeForm.clearErrors();
    typeForm.sort_order = props.types.length;
    chipInput.value = '';
    typeSheet.value = true;
};

const openTypeEdit = (t: PcType) => {
    typeEditingId.value = t.id;
    typeForm.clearErrors();
    Object.assign(typeForm, {
        key: t.key,
        title: t.title,
        label: t.label ?? '',
        description: t.description ?? '',
        chips: [...(t.chips ?? [])],
        icon: t.icon ?? '',
        sort_order: t.sort_order,
        is_active: Boolean(t.is_active),
    });
    chipInput.value = '';
    typeSheet.value = true;
};

const submitType = () => {
    const done = {
        preserveScroll: true,
        onSuccess: () => (typeSheet.value = false),
    };
    typeEditingId.value
        ? typeForm.put(
              route('master.pc-options.types.update', typeEditingId.value),
              done,
          )
        : typeForm.post(route('master.pc-options.types.store'), done);
};

// ── Hapus ─────────────────────────────────────────────────────
const deleteForm = useForm({});
const deleteOpen = ref(false);
const deleteLoading = ref(false);
const deleteTarget = ref<{
    kind: 'tier' | 'type';
    id: string;
    title: string;
} | null>(null);

const openDelete = (kind: 'tier' | 'type', id: string, title: string) => {
    deleteTarget.value = { kind, id, title };
    deleteOpen.value = true;
};

const onDelete = () => {
    if (!deleteTarget.value) return;
    deleteLoading.value = true;
    const { kind, id } = deleteTarget.value;
    deleteForm.delete(
        route(
            kind === 'tier'
                ? 'master.pc-options.tiers.destroy'
                : 'master.pc-options.types.destroy',
            id,
        ),
        {
            preserveScroll: true,
            onSuccess: () => (deleteOpen.value = false),
            onFinish: () => (deleteLoading.value = false),
        },
    );
};

const breadcrumbs = [
    { title: 'Budget & Kebutuhan', href: route('master.pc-options.index') },
];
</script>

<template>
    <Head title="Budget & Kebutuhan" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">
                    Budget & Kebutuhan
                </h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Pilihan yang muncul di halaman Rakit PC, widget beranda, dan
                    dropdown form paket. Kunci tidak bisa diubah setelah dibuat
                    karena tersimpan di paket.
                </p>
            </div>

            <!-- Tab -->
            <div data-tour="pc-option-tabs" class="flex gap-2 border-b">
                <button
                    type="button"
                    :class="[
                        'border-b-2 px-4 py-2 text-sm font-semibold transition-colors',
                        tab === 'tier'
                            ? 'border-primary text-primary'
                            : 'border-transparent text-muted-foreground',
                    ]"
                    @click="tab = 'tier'"
                >
                    Budget Tier ({{ props.tiers.length }})
                </button>
                <button
                    type="button"
                    :class="[
                        'border-b-2 px-4 py-2 text-sm font-semibold transition-colors',
                        tab === 'type'
                            ? 'border-primary text-primary'
                            : 'border-transparent text-muted-foreground',
                    ]"
                    @click="tab = 'type'"
                >
                    Kebutuhan ({{ props.types.length }})
                </button>
            </div>

            <!-- Tab: Budget tier -->
            <div
                v-if="tab === 'tier'"
                data-tour="pc-option-tier-list"
                class="space-y-3"
            >
                <div class="flex justify-end">
                    <Button
                        v-if="canCreate"
                        class="gap-2"
                        @click="openTierCreate"
                    >
                        <Plus class="h-4 w-4" /> Tambah Tier
                    </Button>
                </div>

                <div
                    v-for="t in props.tiers"
                    :key="t.id"
                    class="flex flex-wrap items-center gap-3 rounded-lg border bg-card p-4"
                >
                    <i
                        v-if="t.icon"
                        :class="t.icon"
                        class="w-5 text-center text-primary"
                    ></i>
                    <div class="min-w-52 flex-1">
                        <div class="flex items-center gap-2">
                            <span class="font-semibold">{{ t.title }}</span>
                            <code
                                class="rounded bg-muted px-1.5 py-0.5 text-[11px]"
                                >{{ t.key }}</code
                            >
                        </div>
                        <p class="text-xs text-muted-foreground">
                            {{ t.label }}
                        </p>
                    </div>
                    <div class="text-sm text-muted-foreground">
                        {{ fmt(t.min_price) }} –
                        {{ t.max_price ? fmt(t.max_price) : '∞' }}
                    </div>
                    <Badge
                        variant="outline"
                        :class="
                            t.is_active
                                ? 'border-emerald-200 bg-emerald-100 text-emerald-700'
                                : 'border-slate-200 bg-slate-100 text-slate-500'
                        "
                        >{{ t.is_active ? 'Aktif' : 'Non-aktif' }}</Badge
                    >
                    <div class="flex gap-1">
                        <Button
                            v-if="canEdit"
                            variant="outline"
                            size="icon"
                            class="h-8 w-8"
                            @click="openTierEdit(t)"
                            ><Pencil class="h-3.5 w-3.5"
                        /></Button>
                        <Button
                            v-if="canDelete"
                            variant="ghost"
                            size="icon"
                            class="h-8 w-8 text-destructive"
                            @click="openDelete('tier', t.id, t.title)"
                            ><Trash2 class="h-3.5 w-3.5"
                        /></Button>
                    </div>
                </div>
            </div>

            <!-- Tab: Kebutuhan -->
            <div v-if="tab === 'type'" class="space-y-3">
                <div class="flex justify-end">
                    <Button
                        v-if="canCreate"
                        class="gap-2"
                        @click="openTypeCreate"
                    >
                        <Plus class="h-4 w-4" /> Tambah Kebutuhan
                    </Button>
                </div>

                <div
                    v-for="t in props.types"
                    :key="t.id"
                    class="flex flex-wrap items-center gap-3 rounded-lg border bg-card p-4"
                >
                    <i
                        v-if="t.icon"
                        :class="t.icon"
                        class="w-5 text-center text-primary"
                    ></i>
                    <div class="min-w-52 flex-1">
                        <div class="flex items-center gap-2">
                            <span class="font-semibold">{{ t.title }}</span>
                            <code
                                class="rounded bg-muted px-1.5 py-0.5 text-[11px]"
                                >{{ t.key }}</code
                            >
                        </div>
                        <p class="text-xs text-muted-foreground">
                            {{ t.label }}
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-1">
                        <Badge
                            v-for="(c, i) in t.chips ?? []"
                            :key="i"
                            variant="outline"
                            class="text-[10px]"
                            >{{ c }}</Badge
                        >
                    </div>
                    <Badge
                        variant="outline"
                        :class="
                            t.is_active
                                ? 'border-emerald-200 bg-emerald-100 text-emerald-700'
                                : 'border-slate-200 bg-slate-100 text-slate-500'
                        "
                        >{{ t.is_active ? 'Aktif' : 'Non-aktif' }}</Badge
                    >
                    <div class="flex gap-1">
                        <Button
                            v-if="canEdit"
                            variant="outline"
                            size="icon"
                            class="h-8 w-8"
                            @click="openTypeEdit(t)"
                            ><Pencil class="h-3.5 w-3.5"
                        /></Button>
                        <Button
                            v-if="canDelete"
                            variant="ghost"
                            size="icon"
                            class="h-8 w-8 text-destructive"
                            @click="openDelete('type', t.id, t.title)"
                            ><Trash2 class="h-3.5 w-3.5"
                        /></Button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sheet: Budget tier -->
        <Sheet v-model:open="tierSheet">
            <SheetContent class="flex w-full flex-col sm:max-w-lg">
                <SheetHeader>
                    <SheetTitle>{{
                        tierEditingId
                            ? 'Edit Budget Tier'
                            : 'Tambah Budget Tier'
                    }}</SheetTitle>
                    <SheetDescription
                        >Rentang harga ini dipakai untuk menebak tier paket dari
                        total komponennya.</SheetDescription
                    >
                </SheetHeader>

                <form
                    id="tier-form"
                    class="flex-1 space-y-4 overflow-y-auto px-4"
                    @submit.prevent="submitTier"
                >
                    <div class="space-y-2">
                        <Label for="tier-key"
                            >Kunci <span class="text-red-500">*</span></Label
                        >
                        <Input
                            id="tier-key"
                            v-model="tierForm.key"
                            :disabled="!!tierEditingId"
                            placeholder="5-10jt"
                        />
                        <p class="text-[11px] text-muted-foreground">
                            {{
                                tierEditingId
                                    ? 'Tidak bisa diubah — nilainya tersimpan di paket yang sudah ada.'
                                    : 'Huruf kecil, angka, minus, plus. Tidak bisa diubah lagi setelah disimpan.'
                            }}
                        </p>
                        <InputError :message="tierForm.errors.key" />
                    </div>

                    <div class="space-y-2">
                        <Label for="tier-title"
                            >Judul <span class="text-red-500">*</span></Label
                        >
                        <Input
                            id="tier-title"
                            v-model="tierForm.title"
                            placeholder="Rp 5 – 10 Juta"
                        />
                        <InputError :message="tierForm.errors.title" />
                    </div>

                    <div class="space-y-2">
                        <Label for="tier-label">Label</Label>
                        <Input
                            id="tier-label"
                            v-model="tierForm.label"
                            placeholder="Mid-Range"
                        />
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="space-y-2">
                            <Label for="tier-min"
                                >Batas bawah
                                <span class="text-red-500">*</span></Label
                            >
                            <Input
                                id="tier-min"
                                v-model.number="tierForm.min_price"
                                type="number"
                                min="0"
                            />
                            <InputError :message="tierForm.errors.min_price" />
                        </div>
                        <div class="space-y-2">
                            <Label for="tier-max">Batas atas</Label>
                            <Input
                                id="tier-max"
                                :model-value="tierForm.max_price ?? ''"
                                type="number"
                                placeholder="Kosong = tanpa batas"
                                @update:model-value="
                                    (v) =>
                                        (tierForm.max_price =
                                            v === '' || v === null
                                                ? null
                                                : Number(v))
                                "
                            />
                            <InputError :message="tierForm.errors.max_price" />
                        </div>
                    </div>

                    <div class="space-y-2">
                        <Label for="tier-desc">Deskripsi</Label>
                        <Textarea
                            id="tier-desc"
                            v-model="tierForm.description"
                            rows="3"
                        />
                    </div>

                    <div class="space-y-2">
                        <Label for="tier-tag">Tag</Label>
                        <Input
                            id="tier-tag"
                            v-model="tierForm.tag"
                            placeholder="Gaming 1080p-1440p"
                        />
                    </div>

                    <div class="space-y-2">
                        <Label for="tier-icon">Ikon FontAwesome</Label>
                        <Input
                            id="tier-icon"
                            v-model="tierForm.icon"
                            placeholder="fa-solid fa-gamepad"
                        />
                    </div>

                    <div class="space-y-2">
                        <Label for="tier-order">Urutan</Label>
                        <Input
                            id="tier-order"
                            v-model.number="tierForm.sort_order"
                            type="number"
                            min="0"
                        />
                    </div>

                    <div class="flex items-center gap-3">
                        <div class="relative inline-flex h-5 w-9 items-center">
                            <input
                                id="tier-active"
                                type="checkbox"
                                v-model="tierForm.is_active"
                                class="peer h-5 w-9 cursor-pointer appearance-none rounded-full bg-slate-200 transition-colors checked:bg-primary"
                            />
                            <span
                                class="pointer-events-none absolute left-0.5 h-4 w-4 rounded-full bg-white shadow-sm transition-transform peer-checked:translate-x-4"
                            ></span>
                        </div>
                        <Label
                            for="tier-active"
                            class="cursor-pointer text-sm font-semibold"
                            >Aktifkan Tier</Label
                        >
                    </div>
                </form>

                <SheetFooter>
                    <Button
                        type="submit"
                        form="tier-form"
                        :disabled="tierForm.processing"
                        class="gap-2"
                    >
                        <Loader2
                            v-if="tierForm.processing"
                            class="h-4 w-4 animate-spin"
                        />
                        {{ tierEditingId ? 'Simpan Perubahan' : 'Tambah Tier' }}
                    </Button>
                </SheetFooter>
            </SheetContent>
        </Sheet>

        <!-- Sheet: Kebutuhan -->
        <Sheet v-model:open="typeSheet">
            <SheetContent class="flex w-full flex-col sm:max-w-lg">
                <SheetHeader>
                    <SheetTitle>{{
                        typeEditingId ? 'Edit Kebutuhan' : 'Tambah Kebutuhan'
                    }}</SheetTitle>
                    <SheetDescription
                        >Muncul sebagai kartu di langkah "Untuk apa PC-nya" dan
                        dropdown Tipe di form paket.</SheetDescription
                    >
                </SheetHeader>

                <form
                    id="type-form"
                    class="flex-1 space-y-4 overflow-y-auto px-4"
                    @submit.prevent="submitType"
                >
                    <div class="space-y-2">
                        <Label for="type-key"
                            >Kunci <span class="text-red-500">*</span></Label
                        >
                        <Input
                            id="type-key"
                            v-model="typeForm.key"
                            :disabled="!!typeEditingId"
                            placeholder="gaming"
                        />
                        <p class="text-[11px] text-muted-foreground">
                            {{
                                typeEditingId
                                    ? 'Tidak bisa diubah — nilainya tersimpan di paket yang sudah ada.'
                                    : 'Huruf kecil, angka, minus. Tidak bisa diubah lagi setelah disimpan.'
                            }}
                        </p>
                        <InputError :message="typeForm.errors.key" />
                    </div>

                    <div class="space-y-2">
                        <Label for="type-title"
                            >Judul <span class="text-red-500">*</span></Label
                        >
                        <Input
                            id="type-title"
                            v-model="typeForm.title"
                            placeholder="Gaming"
                        />
                        <InputError :message="typeForm.errors.title" />
                    </div>

                    <div class="space-y-2">
                        <Label for="type-label">Label</Label>
                        <Input
                            id="type-label"
                            v-model="typeForm.label"
                            placeholder="Prioritas: GPU & CPU"
                        />
                    </div>

                    <div class="space-y-2">
                        <Label for="type-desc">Deskripsi</Label>
                        <Textarea
                            id="type-desc"
                            v-model="typeForm.description"
                            rows="3"
                        />
                    </div>

                    <div class="space-y-2">
                        <Label>Chip</Label>
                        <div class="flex gap-2">
                            <Input
                                v-model="chipInput"
                                placeholder="FPS Tinggi"
                                @keydown.enter.prevent="addChip"
                            />
                            <Button
                                type="button"
                                variant="outline"
                                @click="addChip"
                                ><Plus class="h-4 w-4"
                            /></Button>
                        </div>
                        <div
                            v-if="typeForm.chips.length"
                            class="flex flex-wrap gap-2"
                        >
                            <button
                                v-for="(c, i) in typeForm.chips"
                                :key="i"
                                type="button"
                                class="flex items-center gap-1 rounded-md border bg-muted/30 px-2 py-1 text-xs"
                                @click="removeChip(i)"
                            >
                                {{ c }}
                                <Trash2 class="h-3 w-3 text-destructive" />
                            </button>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <Label for="type-icon">Ikon FontAwesome</Label>
                        <Input
                            id="type-icon"
                            v-model="typeForm.icon"
                            placeholder="fa-solid fa-gamepad"
                        />
                    </div>

                    <div class="space-y-2">
                        <Label for="type-order">Urutan</Label>
                        <Input
                            id="type-order"
                            v-model.number="typeForm.sort_order"
                            type="number"
                            min="0"
                        />
                    </div>

                    <div class="flex items-center gap-3">
                        <div class="relative inline-flex h-5 w-9 items-center">
                            <input
                                id="type-active"
                                type="checkbox"
                                v-model="typeForm.is_active"
                                class="peer h-5 w-9 cursor-pointer appearance-none rounded-full bg-slate-200 transition-colors checked:bg-primary"
                            />
                            <span
                                class="pointer-events-none absolute left-0.5 h-4 w-4 rounded-full bg-white shadow-sm transition-transform peer-checked:translate-x-4"
                            ></span>
                        </div>
                        <Label
                            for="type-active"
                            class="cursor-pointer text-sm font-semibold"
                            >Aktifkan Kebutuhan</Label
                        >
                    </div>
                </form>

                <SheetFooter>
                    <Button
                        type="submit"
                        form="type-form"
                        :disabled="typeForm.processing"
                        class="gap-2"
                    >
                        <Loader2
                            v-if="typeForm.processing"
                            class="h-4 w-4 animate-spin"
                        />
                        {{
                            typeEditingId
                                ? 'Simpan Perubahan'
                                : 'Tambah Kebutuhan'
                        }}
                    </Button>
                </SheetFooter>
            </SheetContent>
        </Sheet>

        <ConfirmDialog
            v-model:open="deleteOpen"
            title="Hapus item ini?"
            :description="`«${deleteTarget?.title}» akan dihapus. Item yang masih dipakai paket akan ditolak.`"
            variant="destructive"
            confirm-text="Hapus"
            :is-loading="deleteLoading"
            @confirm="onDelete"
        />
    </AppLayout>
</template>
