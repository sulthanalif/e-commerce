<script setup lang="ts">
import { computed } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

const props = defineProps<{
    settings: {
        clipper_rate_per_thousand: number;
        clipper_min_views: number;
        clipper_youtube_api_key: string;
        clipper_safe_browsing_key: string;
    };
}>();

const page      = usePage();
const flash     = computed(() => (page.props as any).flash as { success?: string; error?: string });
const isFinance = computed(() => (page.props.auth as any).roleName === 'finance');

const form = useForm({
    clipper_rate_per_thousand: props.settings.clipper_rate_per_thousand,
    clipper_min_views:         props.settings.clipper_min_views,
    clipper_youtube_api_key:   props.settings.clipper_youtube_api_key,
    clipper_safe_browsing_key: props.settings.clipper_safe_browsing_key,
});

const submit = () => form.put(route('admin-settings.clipper.update'), { preserveScroll: true });

const breadcrumbs = [{ title: 'Admin' }, { title: 'Pengaturan Clipper' }];
</script>

<template>
    <Head title="Pengaturan Clipper" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-6 max-w-2xl">
            <div>
                <h1 class="text-2xl font-bold">Pengaturan Clipper</h1>
                <p class="text-sm text-muted-foreground mt-1">Konfigurasi rate pembayaran dan API key untuk sistem clipper.</p>
            </div>

            <div v-if="flash.success" class="rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm px-4 py-3">{{ flash.success }}</div>

            <form @submit.prevent="submit" class="flex flex-col gap-6">
                <!-- Pembayaran -->
                <div class="rounded-xl border bg-card p-5 flex flex-col gap-4">
                    <h2 class="font-semibold border-b pb-2">Pembayaran</h2>
                    <div class="flex flex-col gap-1.5">
                        <Label>Rate per 1.000 Views (Rp)</Label>
                        <Input type="number" v-model="form.clipper_rate_per_thousand" min="0" step="100" />
                        <p class="text-xs text-muted-foreground">Clipper dibayar sebesar ini untuk setiap 1.000 views video.</p>
                        <p v-if="form.errors.clipper_rate_per_thousand" class="text-xs text-red-500">{{ form.errors.clipper_rate_per_thousand }}</p>
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <Label>Minimum Views untuk Disetujui</Label>
                        <Input type="number" v-model="form.clipper_min_views" min="0" step="100" />
                        <p class="text-xs text-muted-foreground">Submission tidak bisa disetujui jika view count belum mencapai angka ini.</p>
                        <p v-if="form.errors.clipper_min_views" class="text-xs text-red-500">{{ form.errors.clipper_min_views }}</p>
                    </div>
                </div>

                <!-- API Keys -->
                <div v-if="!isFinance" class="rounded-xl border bg-card p-5 flex flex-col gap-4">
                    <h2 class="font-semibold border-b pb-2">API Keys</h2>
                    <div class="flex flex-col gap-1.5">
                        <Label>YouTube Data API v3 Key</Label>
                        <Input v-model="form.clipper_youtube_api_key" type="password" autocomplete="off"
                            placeholder="AIza..." maxlength="200" />
                        <p class="text-xs text-muted-foreground">
                            Digunakan untuk auto-fetch view count video YouTube. Dapatkan di Google Cloud Console → YouTube Data API v3.
                            Jika kosong, view count harus diisi manual.
                        </p>
                        <p v-if="form.errors.clipper_youtube_api_key" class="text-xs text-red-500">{{ form.errors.clipper_youtube_api_key }}</p>
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <Label>Google Safe Browsing API Key</Label>
                        <Input v-model="form.clipper_safe_browsing_key" type="password" autocomplete="off"
                            placeholder="AIza..." maxlength="200" />
                        <p class="text-xs text-muted-foreground">
                            Digunakan untuk cek keamanan URL yang disubmit clipper. Gratis hingga 10.000 request/hari.
                            Jika kosong, link yang sudah lolos whitelist domain akan ditandai "unknown" (bukan ditolak).
                        </p>
                        <p v-if="form.errors.clipper_safe_browsing_key" class="text-xs text-red-500">{{ form.errors.clipper_safe_browsing_key }}</p>
                    </div>
                </div>

                <div>
                    <Button type="submit" :disabled="form.processing">
                        {{ form.processing ? 'Menyimpan...' : 'Simpan Pengaturan' }}
                    </Button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
