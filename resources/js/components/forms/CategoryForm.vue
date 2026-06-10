<script setup lang="ts">
import { ref, computed } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { Image as ImageIcon, Loader2 } from 'lucide-vue-next';
import { Textarea } from '@/components/ui/textarea';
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
import InputError from '@/components/InputError.vue';
import ComboBox from '@/components/ui/combo-box/ComboBox.vue';
import { Switch } from '@/components/ui/switch';

// --- Interfaces ---
interface Category {
    id: string;
    name: string;
    slug: string;
    parent?: { id: string; name: string } | null;
    image: string | null;
    icon: string;
    description: string;
    is_active: boolean;
}

interface CategoryForm {
    id: string;
    name: string;
    parent_id: string | null;
    image: File | string | null;
    icon: string | null;
    description: string;
    is_active: boolean;
    _method?: string; // Penting untuk Update File
}

// --- Props ---
const props = defineProps<{
    parentOptions: { value: string; label: string }[]
}>();

// --- State ---
const isSheetOpen = ref(false);
const titleSheet = ref('');
const descriptionSheet = ref('');
const isLoading = ref(false);
const iconPreview = ref<string | null>(null);

const form = useForm<CategoryForm>({
    id: '',
    name: '',
    parent_id: null,
    image: null,
    icon: null,
    description: '',
    is_active: true,
});

// --- Logic ---

const filteredParentOptions = computed(() => {
    // Jika sedang buat baru (id = 0), tampilkan semua
    if (!form.id) return props.parentOptions;

    // Jika sedang edit, buang opsi yang nilainya sama dengan id kategori saat ini
    return props.parentOptions.filter(option => option.value !== form.id);
});

const handleIconChange = (e: Event) => {
    const file = (e.target as HTMLInputElement).files?.[0];
    if (file) {
        form.image = file;
        // Membuat preview instan untuk memanjakan mata Yang Mulia
        iconPreview.value = URL.createObjectURL(file);
    }
};

const onSubmit = () => {
    isLoading.value = true;
    const url = form.id ? route('master.categories.update', form.id) : route('master.categories.store');

    /**
     * TRICK SAKTI: Laravel tidak bisa membaca data multipart/form-data
     * pada method PUT secara native. Kita gunakan POST namun
     * mengirimkan _method: 'put' sebagai instruksi spoofing.
     */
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
        iconPreview.value = null;
    }, 300);
}

const openCreateModal = () => {
    form.reset();
    form.clearErrors();
    form.id = '';
    iconPreview.value = null;
    titleSheet.value = 'Buat Kategori Baru';
    descriptionSheet.value = 'Tambahkan kategori baru untuk mengorganisir produk kerajaan.';
    isSheetOpen.value = true;
};

const openEditModal = (category: Category) => {
    form.clearErrors();
    form.id = category.id;
    form.name = category.name;
    form.parent_id = category.parent?.id || null;

    // Tampilkan gambar lama di preview, tapi biarkan form.image kosong
    // Kecuali user memilih file baru di input.
    form.image = null;
    iconPreview.value = category.image;
    form.icon = category.icon || null;
    form.description = category.description;
    form.is_active = !!category.is_active;

    titleSheet.value = 'Edit Kategori';
    descriptionSheet.value = 'Perbarui informasi detail pada kategori ini.';
    isSheetOpen.value = true;
};

defineExpose({
    openCreateModal,
    openEditModal
});
</script>

<template>
    <Sheet v-model:open="isSheetOpen">
        <SheetContent class="w-full sm:max-w-md h-full flex flex-col p-0 gap-0 border-l shadow-2xl" data-tour="category-form">

            <SheetHeader class="px-6 py-6 border-b bg-white" data-tour="category-form-header">
                <SheetTitle class="text-xl font-bold text-primary">{{ titleSheet }}</SheetTitle>
                <SheetDescription>
                    {{ descriptionSheet }}
                </SheetDescription>
            </SheetHeader>

            <div class="flex-1 overflow-y-auto px-6 py-6 bg-slate-50/30" data-tour="category-form-body">
                <form id="categoryForm" @submit.prevent="onSubmit" class="flex flex-col gap-6">
                    <div class="grid gap-2">
                        <Label for="icon" class="text-sm font-semibold">Icon Kategori</Label>
                        <Input
                            id="icon"
                            type="text"
                            placeholder="Contoh: fa-solid fa-camera"
                            v-model="form.icon"
                            class="bg-white"
                        />
                        <p class="text-[10px] text-muted-foreground italic">
                            Gunakan format Font Awesome. Contoh: <code class="bg-muted px-1 rounded">fa-solid fa-cpu</code>
                        </p>
                        <InputError :message="form.errors.icon" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="name" class="text-sm font-semibold">Nama Kategori<span class="text-destructive ml-0.5">*</span></Label>
                        <Input
                            id="name"
                            type="text"
                            required
                            placeholder="Contoh: Kamera Digital"
                            v-model="form.name"
                            class="bg-white"
                        />
                        <InputError :message="form.errors.name" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="description" class="text-sm font-semibold">Deskripsi Kategori<span class="text-destructive ml-0.5">*</span></Label>
                        <Textarea
                            id="description"
                            required
                            placeholder="Contoh: Produk elektronik seperti kamera dan aksesorisnya."
                            v-model="form.description"
                            rows="3"
                            class="bg-white"
                        />
                        <InputError :message="form.errors.description" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="parent_id" class="text-sm font-semibold">Kategori Induk</Label>
                        <ComboBox
                            v-model="form.parent_id"
                            :options="filteredParentOptions"
                            placeholder="Pilih induk (opsional)..."
                            search-placeholder="Cari kategori..."
                            empty-text="Kategori tidak ditemukan."
                            class="bg-white"
                        />
                        <InputError :message="form.errors.parent_id" />
                    </div>

                    <div class="grid gap-4">
                        <Label class="text-sm font-semibold">Gambar Kategori</Label>
                        <div class="flex items-center gap-5 p-4 rounded-xl border bg-white border-dashed border-slate-300">
                            <div class="relative h-20 w-20 shrink-0 overflow-hidden rounded-lg border bg-slate-100 shadow-inner">
                                <img
                                    v-if="iconPreview"
                                    :src="iconPreview.startsWith('blob:') ? iconPreview : '/storage/' + iconPreview"
                                    class="h-full w-full object-cover"
                                    alt="Preview"
                                />
                                <div v-else class="flex h-full w-full items-center justify-center text-slate-400">
                                    <ImageIcon class="h-8 w-8 opacity-20" />
                                </div>
                            </div>

                            <div class="flex-1 space-y-2">
                                <Input
                                    id="image"
                                    type="file"
                                    accept="image/png, image/jpeg, image/jpg"
                                    @change="handleIconChange"
                                    class="text-xs cursor-pointer h-9 file:text-primary file:font-bold"
                                />
                                <p class="text-[10px] text-muted-foreground italic">
                                    Format: JPG, PNG. Rekomendasi 1:1.
                                </p>
                            </div>
                        </div>
                        <InputError :message="form.errors.image" />
                    </div>

                    <div class="flex items-center gap-3" data-tour="category-toggle-active">
                        <div class="relative inline-flex h-5 w-9 items-center">
                            <input
                                id="is_active"
                                type="checkbox"
                                v-model="form.is_active"
                                class="peer h-5 w-9 cursor-pointer appearance-none rounded-full bg-slate-200 transition-colors checked:bg-primary"
                            />
                            <span class="pointer-events-none absolute left-0.5 h-4 w-4 rounded-full bg-white shadow-sm transition-transform peer-checked:translate-x-4"></span>
                        </div>
                        <Label for="is_active" class="text-sm font-semibold cursor-pointer">Aktifkan Kategori</Label>
                    </div>

                </form>
            </div>

            <SheetFooter class="px-6 py-4 border-t bg-white sm:justify-between">
                <Button
                    type="submit"
                    form="categoryForm"
                    :disabled="isLoading"
                    class=" bg-primary hover:opacity-90 font-semibold"
                >
                    <Loader2 v-if="isLoading" class="mr-2 h-4 w-4 animate-spin" />
                    Simpan
                </Button>
                <Button type="button" variant="ghost" data-tour="category-sheet-close" @click="closeSheet" class="text-muted-foreground hover:text-foreground">
                    Batal
                </Button>
            </SheetFooter>

        </SheetContent>
    </Sheet>
</template>
