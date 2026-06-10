<script setup lang="ts">
import { computed } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Mail } from 'lucide-vue-next';

interface Settings {
    career_hrd_email: string;
}

const props = defineProps<{ settings: Settings }>();

const page  = usePage();
const flash = computed(() => (page.props as any).flash as { success?: string; error?: string });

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
        <div class="flex flex-1 flex-col gap-6 p-6 max-w-xl">

            <div>
                <h1 class="text-2xl font-bold tracking-tight">Setelan Karir</h1>
                <p class="text-sm text-muted-foreground mt-1">Konfigurasi email penerima notifikasi lamaran kerja.</p>
            </div>

            <div v-if="flash.success" class="rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm px-4 py-3">
                {{ flash.success }}
            </div>
            <div v-if="flash.error" class="rounded-lg bg-red-50 border border-red-200 text-red-600 text-sm px-4 py-3">
                {{ flash.error }}
            </div>

            <div data-tour="career-setting-card" class="rounded-xl border bg-card p-6 flex flex-col gap-5">
                <div class="flex items-center gap-3 pb-2 border-b">
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary/10">
                        <Mail class="h-5 w-5 text-primary" />
                    </div>
                    <div>
                        <p class="font-semibold text-sm">Email HRD</p>
                        <p class="text-xs text-muted-foreground">Notifikasi lamaran baru akan dikirim ke alamat ini</p>
                    </div>
                </div>

                <form class="flex flex-col gap-4" @submit.prevent="submit">
                    <div data-tour="career-setting-email" class="flex flex-col gap-1.5">
                        <Label for="hrd-email">Alamat Email HRD</Label>
                        <Input
                            id="hrd-email"
                            v-model="form.career_hrd_email"
                            type="email"
                            placeholder="hrd@perusahaan.com"
                        />
                        <p class="text-xs text-muted-foreground">Kosongkan jika tidak ingin menerima notifikasi email.</p>
                        <p v-if="form.errors.career_hrd_email" class="text-xs text-destructive">{{ form.errors.career_hrd_email }}</p>
                    </div>

                    <div data-tour="career-setting-save" class="flex justify-end">
                        <Button type="submit" :disabled="form.processing">
                            {{ form.processing ? 'Menyimpan...' : 'Simpan' }}
                        </Button>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
