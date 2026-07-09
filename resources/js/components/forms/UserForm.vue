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
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import Spinner from '../ui/spinner/Spinner.vue';

// --- Props & Interfaces ---
const props = defineProps<{
    roleOptions: { value: string; label: string }[];
}>();

interface User {
    id: string;
    name: string;
    email: string;
    roles: { id: string; name: string }[];
}

interface UserForm {
    id: string;
    name: string;
    email: string;
    password: string;
    role: string;
}

const form = useForm<UserForm>({
    id: '',
    name: '',
    email: '',
    password: '',
    role: '',
});

const isSheetOpen = ref(false);
const titleSheet = ref('');
const descriptionSheet = ref('');
const isLoading = ref(false);

// --- Logic ---
const onSubmit = () => {
    isLoading.value = true;
    const url = form.id ? route('users.update', form.id) : route('users.store');
    const method = form.id ? 'put' : 'post';

    form[method](url, {
        preserveScroll: true,
        onSuccess: () => {
            closeSheet();
        },
        onFinish: () => {
            isLoading.value = false;
        },
    });
};

const closeSheet = () => {
    isSheetOpen.value = false;
    setTimeout(() => {
        form.reset();
        form.clearErrors();
    }, 300);
};

// --- Exposed Methods ---
const openCreateModal = () => {
    form.reset();
    form.clearErrors();
    form.id = '';
    titleSheet.value = 'Tambah Pengguna';
    descriptionSheet.value =
        'Tambah pengguna baru ke sistem dan tetapkan peran.';
    isSheetOpen.value = true;
};

const openEditModal = (user: User) => {
    form.clearErrors();
    form.id = user.id;
    form.name = user.name;
    form.email = user.email;
    form.password = '';
    form.role = user.roles.length > 0 ? user.roles[0].name : '';

    titleSheet.value = 'Edit Pengguna';
    descriptionSheet.value = 'Perbarui detail pengguna dan tingkat akses.';
    isSheetOpen.value = true;
};

defineExpose({
    openCreateModal,
    openEditModal,
});
</script>

<template>
    <Sheet v-model:open="isSheetOpen">
        <SheetContent
            class="flex h-full w-full flex-col gap-0 p-0 sm:max-w-md"
            data-tour="users-form"
        >
            <SheetHeader
                class="border-b px-6 py-6"
                data-tour="users-form-header"
            >
                <SheetTitle>{{ titleSheet }}</SheetTitle>
                <SheetDescription>
                    {{ descriptionSheet }}
                </SheetDescription>
            </SheetHeader>

            <div class="flex-1 overflow-y-auto px-6 py-6">
                <form
                    id="userForm"
                    @submit.prevent="onSubmit"
                    class="flex flex-col gap-6"
                >
                    <div class="grid gap-2">
                        <Label for="name" class="font-semibold"
                            >Nama Lengkap</Label
                        >
                        <Input
                            id="name"
                            type="text"
                            required
                            autofocus
                            placeholder="cth. Budi Santoso"
                            v-model="form.name"
                        />
                        <InputError :message="form.errors.name" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="email" class="font-semibold"
                            >Alamat Email</Label
                        >
                        <Input
                            id="email"
                            type="email"
                            required
                            placeholder="budi@example.com"
                            v-model="form.email"
                        />
                        <InputError :message="form.errors.email" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="roles" class="font-semibold">Peran</Label>
                        <ComboBox
                            v-model="form.role"
                            :options="props.roleOptions"
                            placeholder="Pilih peran..."
                            search-placeholder="Cari peran..."
                            empty-text="Peran tidak ditemukan."
                        />
                        <InputError :message="form.errors.role" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="password" class="font-semibold">
                            Kata Sandi
                            <span
                                v-if="form.id"
                                class="ml-1 text-xs font-normal text-muted-foreground"
                                >(Kosongkan untuk tidak mengubah)</span
                            >
                        </Label>
                        <Input
                            id="password"
                            type="password"
                            :required="!form.id"
                            placeholder="••••••••"
                            v-model="form.password"
                        />
                        <InputError :message="form.errors.password" />
                    </div>
                </form>
            </div>

            <SheetFooter
                class="mt-auto px-6 py-4 sm:justify-between dark:bg-transparent"
            >
                <Button type="submit" form="userForm" :disabled="isLoading">
                    <Spinner v-if="isLoading" class="animate-spin" />
                    Simpan
                </Button>
                <Button
                    type="button"
                    variant="ghost"
                    data-tour="users-sheet-close"
                    @click="closeSheet"
                >
                    Batal
                </Button>
            </SheetFooter>
        </SheetContent>
    </Sheet>
</template>
