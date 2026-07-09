<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { Mail } from 'lucide-vue-next';
import { computed } from 'vue';

interface Settings {
    career_hrd_email: string;
}

const props = defineProps<{ settings: Settings }>();

const page = usePage();
const flash = computed(
    () => (page.props as any).flash as { success?: string; error?: string },
);

const form = useForm({
    career_hrd_email: props.settings.career_hrd_email ?? '',
});

const submit = () => {
    form.put(route('admin-settings.career.update'), { preserveScroll: true });
};

const breadcrumbs = [
    { title: 'Setelan', href: route('admin-settings.profile.index') },
    { title: 'Setelan Karir', href: route('admin-settings.career.index') },
];
</script>

<template>
    <Head title="Setelan Karir" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex max-w-xl flex-1 flex-col gap-6 p-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Setelan Karir</h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Konfigurasi email penerima notifikasi lamaran kerja.
                </p>
            </div>

            <div
                v-if="flash.success"
                class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700"
            >
                {{ flash.success }}
            </div>
            <div
                v-if="flash.error"
                class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-600"
            >
                {{ flash.error }}
            </div>

            <div
                data-tour="career-setting-card"
                class="flex flex-col gap-5 rounded-xl border bg-card p-6"
            >
                <div class="flex items-center gap-3 border-b pb-2">
                    <div
                        class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary/10"
                    >
                        <Mail class="h-5 w-5 text-primary" />
                    </div>
                    <div>
                        <p class="text-sm font-semibold">Email HRD</p>
                        <p class="text-xs text-muted-foreground">
                            Notifikasi lamaran baru akan dikirim ke alamat ini
                        </p>
                    </div>
                </div>

                <form class="flex flex-col gap-4" @submit.prevent="submit">
                    <div
                        data-tour="career-setting-email"
                        class="flex flex-col gap-1.5"
                    >
                        <Label for="hrd-email">Alamat Email HRD</Label>
                        <Input
                            id="hrd-email"
                            v-model="form.career_hrd_email"
                            type="email"
                            placeholder="hrd@perusahaan.com"
                        />
                        <p class="text-xs text-muted-foreground">
                            Kosongkan jika tidak ingin menerima notifikasi
                            email.
                        </p>
                        <p
                            v-if="form.errors.career_hrd_email"
                            class="text-xs text-destructive"
                        >
                            {{ form.errors.career_hrd_email }}
                        </p>
                    </div>

                    <div
                        data-tour="career-setting-save"
                        class="flex justify-end"
                    >
                        <Button type="submit" :disabled="form.processing">
                            {{ form.processing ? 'Menyimpan...' : 'Simpan' }}
                        </Button>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
