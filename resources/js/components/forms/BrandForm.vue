<script setup lang="ts">
import InputError from '@/components/InputError.vue';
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
import { useForm } from '@inertiajs/vue3';
import { Image as ImageIcon, Info, Loader2 } from 'lucide-vue-next';
import { ref } from 'vue';

// --- Interfaces ---
interface Brand {
    id: string;
    name: string;
    logo: string | null;
    description: string;
    is_active: boolean;
    order: number;
}

interface BrandFormState {
    id: string;
    name: string;
    logo: File | string | null;
    description: string;
    is_active: boolean;
    order: number;
    _method?: string;
}

// --- State ---
const isSheetOpen = ref(false);
const titleSheet = ref('');
const descriptionSheet = ref('');
const isLoading = ref(false);
const logoPreview = ref<string | null>(null);

const form = useForm<BrandFormState>({
    id: '',
    name: '',
    logo: null,
    description: '',
    is_active: true,
    order: 0,
});

// --- Logic ---
const handleLogoChange = (e: Event) => {
    const file = (e.target as HTMLInputElement).files?.[0];
    if (file) {
        form.logo = file;
        logoPreview.value = URL.createObjectURL(file);
    }
};

const onSubmit = () => {
    isLoading.value = true;
    const url = form.id
        ? route('master.brands.update', form.id)
        : route('master.brands.store');

    // Spoofing PUT via POST untuk upload file
    if (form.id) {
        form.transform((data) => ({
            ...data,
            _method: 'put',
        })).post(url, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => closeSheet(),
            onFinish: () => (isLoading.value = false),
        });
    } else {
        form.post(url, {
            preserveScroll: true,
            onSuccess: () => closeSheet(),
            onFinish: () => (isLoading.value = false),
        });
    }
};

const closeSheet = () => {
    isSheetOpen.value = false;
    setTimeout(() => {
        form.reset();
        form.clearErrors();
        logoPreview.value = null;
    }, 300);
};

const openCreateModal = () => {
    form.reset();
    form.clearErrors();
    form.id = '';
    logoPreview.value = null;
    titleSheet.value = 'Tambah Brand Partner';
    descriptionSheet.value =
        'Daftarkan produsen komponen baru ke dalam istana digital.';
    isSheetOpen.value = true;
};

const openEditModal = (brand: Brand) => {
    form.clearErrors();
    form.id = brand.id;
    form.name = brand.name;
    form.logo = null;
    logoPreview.value = brand.logo;
    form.description = brand.description || '';
    form.is_active = Boolean(brand.is_active);
    form.order = brand.order;

    titleSheet.value = 'Edit Brand Partner';
    descriptionSheet.value =
        'Perbarui profil dan status pahlawan komponen ini.';
    isSheetOpen.value = true;
};

defineExpose({ openCreateModal, openEditModal });
</script>

<template>
    <Sheet v-model:open="isSheetOpen">
        <SheetContent
            class="flex h-full w-full flex-col border-l p-0 shadow-2xl sm:max-w-md"
        >
            <SheetHeader
                class="border-b bg-white px-6 py-6"
                data-tour="brand-form-header"
            >
                <SheetTitle class="text-xl font-bold text-primary">{{
                    titleSheet
                }}</SheetTitle>
                <SheetDescription class="italic">{{
                    descriptionSheet
                }}</SheetDescription>
            </SheetHeader>

            <div
                class="flex-1 overflow-y-auto bg-slate-50/30 px-6 py-6"
                data-tour="brand-form-body"
            >
                <form
                    id="brandForm"
                    @submit.prevent="onSubmit"
                    class="flex flex-col gap-6"
                >
                    <div class="grid gap-2">
                        <Label
                            for="name"
                            class="text-xs font-bold tracking-wider uppercase"
                            >Nama Brand Partner</Label
                        >
                        <Input
                            id="name"
                            v-model="form.name"
                            required
                            placeholder="Contoh: GIGABYTE AORUS"
                            class="bg-white"
                        />
                        <InputError :message="form.errors.name" />
                    </div>

                    <div class="grid gap-4">
                        <Label
                            class="text-xs font-bold tracking-wider uppercase"
                            >Logo Brand</Label
                        >
                        <div
                            class="flex items-center gap-5 rounded-xl border border-dashed border-slate-300 bg-white p-4 transition-all hover:border-blue-400"
                        >
                            <div
                                class="relative flex h-20 w-24 shrink-0 items-center justify-center overflow-hidden rounded-lg border bg-slate-100 shadow-inner"
                            >
                                <img
                                    v-if="logoPreview"
                                    :src="
                                        logoPreview.startsWith('blob:')
                                            ? logoPreview
                                            : '/storage/' + logoPreview
                                    "
                                    class="h-full w-full object-contain p-2"
                                />
                                <ImageIcon
                                    v-else
                                    class="h-8 w-8 text-slate-300 opacity-20"
                                />
                            </div>
                            <div class="flex-1 space-y-2">
                                <Input
                                    id="logo"
                                    type="file"
                                    accept="image/webp,image/png,image/jpeg,image/svg+xml"
                                    @change="handleLogoChange"
                                    class="h-9 cursor-pointer text-[10px] file:font-bold file:text-blue-600"
                                />
                                <div
                                    class="space-y-0.5 text-[9px] leading-relaxed text-muted-foreground"
                                >
                                    <p>
                                        <span
                                            class="font-semibold text-foreground"
                                            >Format:</span
                                        >
                                        SVG, WEBP, PNG, JPG &nbsp;·&nbsp; Maks.
                                        <span class="font-semibold">2 MB</span>
                                    </p>
                                    <p>
                                        <span
                                            class="font-semibold text-foreground"
                                            >Rekomendasi:</span
                                        >
                                        <span class="font-semibold"
                                            >200×80px & transparan</span
                                        >
                                    </p>
                                </div>
                            </div>
                        </div>
                        <InputError :message="form.errors.logo" />
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div class="grid gap-2">
                            <Label
                                for="order"
                                class="text-xs font-bold tracking-wider uppercase"
                                >Urutan Tampilan</Label
                            >
                            <Input
                                id="order"
                                type="number"
                                v-model="form.order"
                                class="bg-white"
                            />
                        </div>
                        <div class="mt-4 flex items-center gap-3">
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
                            <Label
                                for="is_active"
                                class="cursor-pointer text-sm font-semibold"
                                >Aktifkan Brand</Label
                            >
                        </div>
                    </div>

                    <div class="grid gap-2">
                        <Label
                            for="description"
                            class="flex items-center gap-2 text-xs font-bold tracking-wider text-muted-foreground uppercase"
                        >
                            Deskripsi (Opsional) <Info class="h-3 w-3" />
                        </Label>
                        <Textarea
                            id="description"
                            v-model="form.description"
                            rows="4"
                            placeholder="Partner resmi komponen motherboard & GPU..."
                            class="bg-white text-xs"
                        />
                        <InputError :message="form.errors.description" />
                    </div>
                </form>
            </div>

            <SheetFooter class="border-t bg-white px-6 py-4 sm:justify-between">
                <Button
                    type="submit"
                    form="brandForm"
                    :disabled="isLoading"
                    class="bg-blue-600 px-8 text-xs font-bold tracking-widest uppercase shadow-md shadow-blue-600/20 hover:bg-blue-700"
                >
                    <Loader2
                        v-if="isLoading"
                        class="mr-2 h-4 w-4 animate-spin"
                    />
                    Simpan Brand
                </Button>
                <Button
                    type="button"
                    variant="ghost"
                    data-tour="brand-sheet-close"
                    @click="closeSheet"
                    class="text-muted-foreground"
                    >Batal</Button
                >
            </SheetFooter>
        </SheetContent>
    </Sheet>
</template>
