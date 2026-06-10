<script setup lang="ts">
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { Image as ImageIcon, Loader2, Info } from 'lucide-vue-next';
import {
  Sheet,
  SheetContent,
  SheetDescription,
  SheetFooter,
  SheetHeader,
  SheetTitle,
} from '@/components/ui/sheet';
import { Button } from '@/components/ui/button';
import Input from '@/components/ui/input/Input.vue';
import Label from '@/components/ui/label/Label.vue';
import { Textarea } from '@/components/ui/textarea';
import InputError from '@/components/InputError.vue';
import { Switch } from '@/components/ui/switch';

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
    const url = form.id ? route('master.brands.update', form.id) : route('master.brands.store');

    // Spoofing PUT via POST untuk upload file
    if (form.id) {
        form.transform((data) => ({
            ...data,
            _method: 'put',
        })).post(url, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => closeSheet(),
            onFinish: () => isLoading.value = false,
        });
    } else {
        form.post(url, {
            preserveScroll: true,
            onSuccess: () => closeSheet(),
            onFinish: () => isLoading.value = false,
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
}

const openCreateModal = () => {
    form.reset();
    form.clearErrors();
    form.id = '';
    logoPreview.value = null;
    titleSheet.value = 'Tambah Brand Partner';
    descriptionSheet.value = 'Daftarkan produsen komponen baru ke dalam istana digital.';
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
    descriptionSheet.value = 'Perbarui profil dan status pahlawan komponen ini.';
    isSheetOpen.value = true;
};

defineExpose({ openCreateModal, openEditModal });
</script>

<template>
    <Sheet v-model:open="isSheetOpen">
        <SheetContent class="w-full sm:max-w-md h-full flex flex-col p-0 border-l shadow-2xl">
            <SheetHeader class="px-6 py-6 border-b bg-white" data-tour="brand-form-header">
                <SheetTitle class="text-xl font-bold text-primary">{{ titleSheet }}</SheetTitle>
                <SheetDescription class="italic">{{ descriptionSheet }}</SheetDescription>
            </SheetHeader>

            <div class="flex-1 overflow-y-auto px-6 py-6 bg-slate-50/30">
                <form id="brandForm" @submit.prevent="onSubmit" class="flex flex-col gap-6">

                    <div class="grid gap-2">
                        <Label for="name" class="text-xs font-bold uppercase tracking-wider">Nama Brand Partner</Label>
                        <Input id="name" v-model="form.name" required placeholder="Contoh: GIGABYTE AORUS" class="bg-white" />
                        <InputError :message="form.errors.name" />
                    </div>

                    <div class="grid gap-4">
                        <Label class="text-xs font-bold uppercase tracking-wider">Logo Brand</Label>
                        <div class="flex items-center gap-5 p-4 rounded-xl border bg-white border-dashed border-slate-300 transition-all hover:border-blue-400">
                            <div class="relative h-20 w-24 shrink-0 overflow-hidden rounded-lg border bg-slate-100 flex items-center justify-center shadow-inner">
                                <img v-if="logoPreview" :src="logoPreview.startsWith('blob:') ? logoPreview : '/storage/' + logoPreview" class="h-full w-full object-contain p-2" />
                                <ImageIcon v-else class="h-8 w-8 text-slate-300 opacity-20" />
                            </div>
                            <div class="flex-1 space-y-2">
                                <Input id="logo" type="file" accept="image/*" @change="handleLogoChange" class="text-[10px] cursor-pointer h-9 file:text-blue-600 file:font-bold" />
                                <p class="text-[9px] text-muted-foreground">Format: WEBP, PNG, SVG. Maks 2MB.</p>
                            </div>
                        </div>
                        <InputError :message="form.errors.logo" />
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div class="grid gap-2">
                            <Label for="order" class="text-xs font-bold uppercase tracking-wider">Urutan Tampilan</Label>
                            <Input id="order" type="number" v-model="form.order" class="bg-white" />
                        </div>
                        <div class="grid gap-2">
                            <Label class="text-xs font-bold uppercase tracking-wider">Status Aktif</Label>
                            <div class="flex items-center h-10 gap-3">
                                <Switch id="is_active" :checked="form.is_active" @update:checked="(val : boolean) => form.is_active = val" />
                                <span class="text-xs font-medium text-slate-500">{{ form.is_active ? 'Tampilkan' : 'Sembunyikan' }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="grid gap-2">
                        <Label for="description" class="text-xs font-bold uppercase tracking-wider text-muted-foreground flex items-center gap-2">
                             Deskripsi (Opsional) <Info class="w-3 h-3" />
                        </Label>
                        <Textarea id="description" v-model="form.description" rows="4" placeholder="Partner resmi komponen motherboard & GPU..." class="bg-white text-xs" />
                        <InputError :message="form.errors.description" />
                    </div>
                </form>
            </div>

            <SheetFooter class="px-6 py-4 border-t bg-white sm:justify-between">
                <Button type="submit" form="brandForm" :disabled="isLoading" class="bg-blue-600 hover:bg-blue-700 shadow-md shadow-blue-600/20 font-bold uppercase tracking-widest text-xs px-8">
                    <Loader2 v-if="isLoading" class="mr-2 h-4 w-4 animate-spin" /> Simpan Brand
                </Button>
                <Button type="button" variant="ghost" data-tour="brand-sheet-close" @click="closeSheet" class="text-muted-foreground">Batal</Button>
            </SheetFooter>
        </SheetContent>
    </Sheet>
</template>
