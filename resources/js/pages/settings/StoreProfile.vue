<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import {
    CheckCircle,
    Image as ImageIcon,
    Monitor,
    Store,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface Settings {
    store_name: string;
    store_address: string;
    store_phone: string;
    store_email: string;
    whatsapp_number: string;
    app_name: string;
    app_icon: string | null;
    app_logo: string | null;
}

const props = defineProps<{
    settings: Settings;
    updated_at?: string;
    edited_by?: string;
}>();

const page = usePage();
const flash = computed(
    () => (page.props as any).flash as { success?: string; error?: string },
);

const form = useForm({
    // PHP tidak mem-parse body multipart di request PUT — harus POST + method spoofing.
    _method: 'put',
    store_name: props.settings.store_name ?? '',
    store_address: props.settings.store_address ?? '',
    store_phone: props.settings.store_phone ?? '',
    store_email: props.settings.store_email ?? '',
    whatsapp_number: props.settings.whatsapp_number ?? '',
    app_name: props.settings.app_name ?? '',
    app_icon: null as File | null,
    app_logo: null as File | null,
});

const iconPreview = ref<string | null>(props.settings.app_icon);
const logoPreview = ref<string | null>(props.settings.app_logo);

const handleIconChange = (event: Event) => {
    const input = event.target as HTMLInputElement;
    if (input.files && input.files[0]) {
        const file = input.files[0];
        form.app_icon = file;
        iconPreview.value = URL.createObjectURL(file);
    }
};

const handleLogoChange = (event: Event) => {
    const input = event.target as HTMLInputElement;
    if (input.files && input.files[0]) {
        const file = input.files[0];
        form.app_logo = file;
        logoPreview.value = URL.createObjectURL(file);
    }
};

const submit = () => {
    form.post(route('admin-settings.profile.update'), {
        forceFormData: true,
        onSuccess: () => {
            form.app_icon = null;
            form.app_logo = null;
        },
    });
};
</script>

<template>
    <AppLayout>
        <Head title="Profil Toko" />

        <div class="flex flex-1 flex-col gap-6 p-6">
            <div class="flex items-center gap-3">
                <div>
                    <h1
                        class="flex items-center gap-2 text-2xl font-bold text-gray-900"
                    >
                        <Store class="h-6 w-6 text-primary" /> Profil & Tampilan
                        Toko
                    </h1>
                    <p class="mt-1 text-sm text-gray-500">
                        Konfigurasi identitas dan branding aplikasi Anda
                    </p>
                </div>
            </div>

            <!-- Flash -->
            <div
                v-if="flash?.success"
                class="mb-4 flex max-w-2xl items-center gap-2 rounded-lg border border-green-200 bg-green-50 p-3 text-sm text-green-700"
            >
                <CheckCircle class="h-4 w-4 flex-shrink-0" />
                {{ flash.success }}
            </div>

            <form @submit.prevent="submit" class="max-w-2xl space-y-8">
                <!-- Identitas Toko (StoreSetting) -->
                <div
                    class="space-y-4 rounded-xl border border-gray-200 bg-white p-6 shadow-sm"
                    data-tour="setelan-profil-form"
                >
                    <h2
                        class="mb-2 flex items-center gap-2 font-bold text-gray-800"
                    >
                        <Store class="h-4 w-4" /> Informasi Dasar Toko
                    </h2>

                    <div class="space-y-1.5">
                        <Label for="store_name"
                            >Nama Toko (untuk Invoice/Label)</Label
                        >
                        <Input
                            id="store_name"
                            v-model="form.store_name"
                            placeholder="Jaya PC Jakarta"
                        />
                        <p
                            v-if="form.errors.store_name"
                            class="text-xs text-red-500"
                        >
                            {{ form.errors.store_name }}
                        </p>
                    </div>

                    <div class="space-y-1.5">
                        <Label for="store_address"
                            >Alamat Toko (Origin Pickup)</Label
                        >
                        <Textarea
                            id="store_address"
                            v-model="form.store_address"
                            placeholder="Jl. Raya Jakarta..."
                            rows="2"
                        />
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div class="space-y-1.5">
                            <Label for="store_phone">Nomor Telepon Toko</Label>
                            <Input
                                id="store_phone"
                                v-model="form.store_phone"
                                placeholder="021-XXXXXXXX"
                            />
                        </div>
                        <div class="space-y-1.5">
                            <Label for="store_email">Email Toko</Label>
                            <Input
                                id="store_email"
                                v-model="form.store_email"
                                type="email"
                                placeholder="toko@example.com"
                            />
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <Label for="whatsapp_number">Nomor WhatsApp CS</Label>
                        <Input
                            id="whatsapp_number"
                            v-model="form.whatsapp_number"
                            placeholder="628xxxxxxxxxx"
                        />
                        <p class="text-xs text-gray-400">
                            Digunakan pada tombol melayang WhatsApp di website.
                        </p>
                    </div>
                </div>

                <!-- Branding Aplikasi (Appearance) -->
                <div
                    class="space-y-6 rounded-xl border border-gray-200 bg-white p-6 shadow-sm"
                    data-tour="setelan-branding"
                >
                    <h2
                        class="mb-2 flex items-center gap-2 font-bold text-gray-800"
                    >
                        <Monitor class="h-4 w-4" /> Tampilan & Branding Aplikasi
                    </h2>

                    <div class="space-y-1.5">
                        <Label for="app_name"
                            >Nama Aplikasi (Browser Title)</Label
                        >
                        <Input
                            id="app_name"
                            v-model="form.app_name"
                            placeholder="Jaya PC App"
                        />
                        <p
                            v-if="form.errors.app_name"
                            class="text-xs text-red-500"
                        >
                            {{ form.errors.app_name }}
                        </p>
                    </div>

                    <!-- App Icon -->
                    <div class="space-y-3">
                        <div>
                            <Label class="text-sm font-semibold"
                                >Icon Aplikasi (Favicon)</Label
                            >
                            <p class="text-xs text-gray-500">
                                Muncul di tab browser. Format PNG/ICO,
                                disarankan 512x512.
                            </p>
                        </div>
                        <div class="flex items-center gap-4">
                            <div
                                class="flex h-16 w-16 items-center justify-center overflow-hidden rounded-lg border-2 border-dashed border-gray-200 bg-gray-50"
                            >
                                <img
                                    v-if="iconPreview"
                                    :src="iconPreview"
                                    alt="Icon"
                                    class="h-full w-full object-contain"
                                />
                                <ImageIcon
                                    v-else
                                    class="h-6 w-6 text-gray-300"
                                />
                            </div>
                            <div class="flex-1">
                                <Input
                                    type="file"
                                    accept="image/*"
                                    @change="handleIconChange"
                                    class="text-xs"
                                />
                                <p
                                    v-if="form.errors.app_icon"
                                    class="mt-1 text-xs text-red-500"
                                >
                                    {{ form.errors.app_icon }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- App Logo -->
                    <div class="space-y-3">
                        <div>
                            <Label class="text-sm font-semibold"
                                >Logo Aplikasi</Label
                            >
                            <p class="text-xs text-gray-500">
                                Muncul di sidebar panel admin dan halaman login.
                            </p>
                        </div>
                        <div class="flex items-center gap-4">
                            <div
                                class="flex h-16 w-32 items-center justify-center overflow-hidden rounded-lg border-2 border-dashed border-gray-200 bg-gray-50 px-2"
                            >
                                <img
                                    v-if="logoPreview"
                                    :src="logoPreview"
                                    alt="Logo"
                                    class="h-full w-full object-contain"
                                />
                                <ImageIcon
                                    v-else
                                    class="h-6 w-6 text-gray-300"
                                />
                            </div>
                            <div class="flex-1">
                                <Input
                                    type="file"
                                    accept="image/*"
                                    @change="handleLogoChange"
                                    class="text-xs"
                                />
                                <p
                                    v-if="form.errors.app_logo"
                                    class="mt-1 text-xs text-red-500"
                                >
                                    {{ form.errors.app_logo }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <div
                        v-if="updated_at"
                        class="flex items-center justify-between border-t border-gray-100 pt-4 text-[10px] tracking-wider text-gray-400 uppercase"
                    >
                        <span>Terakhir diperbarui: {{ updated_at }}</span>
                        <span>Oleh: {{ edited_by }}</span>
                    </div>
                </div>

                <!-- Save -->
                <div class="flex items-center gap-4">
                    <Button type="submit" :disabled="form.processing" size="lg">
                        {{
                            form.processing
                                ? 'Menyimpan...'
                                : 'Simpan Perubahan'
                        }}
                    </Button>
                    <p
                        v-if="form.recentlySuccessful"
                        class="text-sm font-medium text-green-600"
                    >
                        Berhasil disimpan!
                    </p>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
