<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import ComboBox from '@/components/ui/combo-box/ComboBox.vue';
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
import { Loader2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';

// --- Interfaces ---
interface Category {
    id: string;
    name: string;
    slug: string;
    parent?: { id: string; name: string } | null;
    icon: string;
    description: string;
    is_active: boolean;
}

interface CategoryForm {
    id: string;
    name: string;
    parent_id: string | null;
    icon: string | null;
    description: string;
    is_active: boolean;
}

// --- Props ---
const props = defineProps<{
    parentOptions: { value: string; label: string }[];
}>();

// --- State ---
const isSheetOpen = ref(false);
const titleSheet = ref('');
const descriptionSheet = ref('');
const isLoading = ref(false);

const form = useForm<CategoryForm>({
    id: '',
    name: '',
    parent_id: null,
    icon: null,
    description: '',
    is_active: true,
});

// --- Logic ---

const filteredParentOptions = computed(() => {
    // Jika sedang buat baru (id = 0), tampilkan semua
    if (!form.id) return props.parentOptions;

    // Jika sedang edit, buang opsi yang nilainya sama dengan id kategori saat ini
    return props.parentOptions.filter((option) => option.value !== form.id);
});

const onSubmit = () => {
    isLoading.value = true;
    const url = form.id
        ? route('master.categories.update', form.id)
        : route('master.categories.store');

    if (form.id) {
        form.put(url, {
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
    }, 300);
};

const openCreateModal = () => {
    form.reset();
    form.clearErrors();
    form.id = '';
    titleSheet.value = 'Buat Kategori Baru';
    descriptionSheet.value =
        'Tambahkan kategori baru untuk mengorganisir produk kerajaan.';
    isSheetOpen.value = true;
};

const openEditModal = (category: Category) => {
    form.clearErrors();
    form.id = category.id;
    form.name = category.name;
    form.parent_id = category.parent?.id || null;
    form.icon = category.icon || null;
    form.description = category.description;
    form.is_active = !!category.is_active;

    titleSheet.value = 'Edit Kategori';
    descriptionSheet.value = 'Perbarui informasi detail pada kategori ini.';
    isSheetOpen.value = true;
};

defineExpose({
    openCreateModal,
    openEditModal,
});
</script>

<template>
    <Teleport to="head">
        <link
            rel="stylesheet"
            href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"
        />
    </Teleport>
    <Sheet v-model:open="isSheetOpen">
        <SheetContent
            class="flex h-full w-full flex-col gap-0 border-l p-0 shadow-2xl sm:max-w-md"
            data-tour="category-form"
        >
            <SheetHeader
                class="border-b bg-white px-6 py-6"
                data-tour="category-form-header"
            >
                <SheetTitle class="text-xl font-bold text-primary">{{
                    titleSheet
                }}</SheetTitle>
                <SheetDescription>
                    {{ descriptionSheet }}
                </SheetDescription>
            </SheetHeader>

            <div
                class="flex-1 overflow-y-auto bg-slate-50/30 px-6 py-6"
                data-tour="category-form-body"
            >
                <form
                    id="categoryForm"
                    @submit.prevent="onSubmit"
                    class="flex flex-col gap-6"
                >
                    <div class="grid gap-2">
                        <Label for="icon" class="text-sm font-semibold"
                            >Icon Kategori</Label
                        >
                        <div class="flex items-center gap-2">
                            <div
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-md border bg-white text-base text-primary"
                            >
                                <i v-if="form.icon" :class="form.icon"></i>
                                <span
                                    v-else
                                    class="text-[10px] text-muted-foreground"
                                    >FA</span
                                >
                            </div>
                            <Input
                                id="icon"
                                type="text"
                                placeholder="Contoh: fa-solid fa-camera"
                                v-model="form.icon"
                                class="flex-1 bg-white"
                            />
                        </div>
                        <p class="text-[10px] text-muted-foreground italic">
                            Gunakan format Font Awesome. Contoh:
                            <code class="rounded bg-muted px-1"
                                >fa-solid fa-cpu</code
                            >
                        </p>
                        <InputError :message="form.errors.icon" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="name" class="text-sm font-semibold"
                            >Nama Kategori<span class="ml-0.5 text-destructive"
                                >*</span
                            ></Label
                        >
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
                        <Label for="description" class="text-sm font-semibold"
                            >Deskripsi Kategori<span
                                class="ml-0.5 text-destructive"
                                >*</span
                            ></Label
                        >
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
                        <Label for="parent_id" class="text-sm font-semibold"
                            >Kategori Induk</Label
                        >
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

                    <div
                        class="flex items-center gap-3"
                        data-tour="category-toggle-active"
                    >
                        <div class="relative inline-flex h-5 w-9 items-center">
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
                            >Aktifkan Kategori</Label
                        >
                    </div>
                </form>
            </div>

            <SheetFooter class="border-t bg-white px-6 py-4 sm:justify-between">
                <Button
                    type="submit"
                    form="categoryForm"
                    :disabled="isLoading"
                    class="bg-primary font-semibold hover:opacity-90"
                >
                    <Loader2
                        v-if="isLoading"
                        class="mr-2 h-4 w-4 animate-spin"
                    />
                    Simpan
                </Button>
                <Button
                    type="button"
                    variant="ghost"
                    data-tour="category-sheet-close"
                    @click="closeSheet"
                    class="text-muted-foreground hover:text-foreground"
                >
                    Batal
                </Button>
            </SheetFooter>
        </SheetContent>
    </Sheet>
</template>
