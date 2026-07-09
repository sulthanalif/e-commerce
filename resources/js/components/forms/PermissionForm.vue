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
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import { toast } from 'vue-sonner';
import Spinner from '../ui/spinner/Spinner.vue';

// Interface Data
interface Permission {
    id: string;
    name: string;
}

// Interface Form
interface PermissionForm {
    id: string;
    name: string;
}

// State Form
const form = useForm<PermissionForm>({
    id: '',
    name: '',
});

const isSheetOpen = ref(false);
const titleSheet = ref('');
const descriptionSheet = ref('');
const isLoading = ref(false);

const onSubmit = () => {
    isLoading.value = true;
    const url = form.id
        ? route('permissions.update', form.id)
        : route('permissions.store');
    const method = form.id ? 'put' : 'post';

    form[method](url, {
        preserveScroll: true,
        onSuccess: () => {
            toast.success(
                form.id ? 'Izin berhasil diperbarui.' : 'Izin berhasil dibuat.',
            );
            closeSheet();
        },
        onError: (errors: any) => {
            if (
                errors.message &&
                !Object.keys(errors).some((k) => k !== 'message')
            ) {
                toast.error(errors.message);
            }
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
    titleSheet.value = 'Tambah Izin';
    descriptionSheet.value = 'Tambah izin baru ke sistem.';
    isSheetOpen.value = true;
};

const openEditModal = (permission: Permission) => {
    form.clearErrors();
    form.id = permission.id;
    form.name = permission.name;
    titleSheet.value = 'Edit Izin';
    descriptionSheet.value = 'Ubah nama izin.';
    isSheetOpen.value = true;
};

defineExpose({
    openCreateModal,
    openEditModal,
});
</script>

<template>
    <Sheet v-model:open="isSheetOpen">
        <SheetContent class="flex h-full w-full flex-col gap-0 p-0 sm:max-w-md">
            <SheetHeader
                class="border-b px-6 py-6"
                data-tour="permissions-form-header"
            >
                <SheetTitle>{{ titleSheet }}</SheetTitle>
                <SheetDescription>
                    {{ descriptionSheet }}
                </SheetDescription>
            </SheetHeader>

            <div class="flex-1 overflow-y-auto px-6 py-6">
                <form
                    id="permissionForm"
                    @submit.prevent="onSubmit"
                    class="flex flex-col gap-6"
                >
                    <div class="grid gap-2" data-tour="permissions-form-body">
                        <Label for="name" class="font-semibold"
                            >Nama Izin</Label
                        >
                        <Input
                            id="name"
                            type="text"
                            required
                            autofocus
                            placeholder="cth. user-create"
                            v-model="form.name"
                        />
                        <InputError :message="form.errors.name" />
                        <p class="text-[0.8rem] text-muted-foreground">
                            Gunakan konvensi <code>resource-action</code> (cth.
                            post-edit).
                        </p>
                    </div>
                </form>
            </div>

            <SheetFooter
                class="mt-auto px-6 py-4 sm:justify-between dark:bg-transparent"
            >
                <Button
                    type="submit"
                    form="permissionForm"
                    :disabled="isLoading"
                >
                    <Spinner v-if="isLoading" class="animate-spin" />
                    Simpan
                </Button>
                <Button
                    type="button"
                    variant="ghost"
                    data-tour="permissions-sheet-close"
                    @click="closeSheet"
                >
                    Batal
                </Button>
            </SheetFooter>
        </SheetContent>
    </Sheet>
</template>
