<script setup lang="ts">
import { computed } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Switch } from '@/components/ui/switch';
import { Users } from 'lucide-vue-next';

interface Settings {
    affiliate_enabled: boolean;
    affiliate_commission_rate: number;
    affiliate_min_withdrawal: number;
    affiliate_cookie_days: number;
}

const props = defineProps<{ settings: Settings }>();

const page  = usePage();
const flash = computed(() => (page.props as any).flash as { success?: string; error?: string });

const form = useForm({
    affiliate_enabled:         props.settings.affiliate_enabled,
    affiliate_commission_rate: props.settings.affiliate_commission_rate,
    affiliate_min_withdrawal:  props.settings.affiliate_min_withdrawal,
    affiliate_cookie_days:     props.settings.affiliate_cookie_days,
});

const submit = () => {
    form.put(route('admin-settings.affiliate.update'), { preserveScroll: true });
};

const breadcrumbs = [
    { title: 'Setelan', href: route('admin-settings.profile.index') },
    { title: 'Setelan Affiliate', href: route('admin-settings.affiliate.index') },
];
</script>

<template>
    <Head title="Setelan Affiliate" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-6 max-w-xl">

            <div>
                <h1 class="text-2xl font-bold tracking-tight">Setelan Affiliate</h1>
                <p class="text-sm text-muted-foreground mt-1">Konfigurasi program affiliate toko.</p>
            </div>

            <div v-if="flash.success" class="rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm px-4 py-3">
                {{ flash.success }}
            </div>
            <div v-if="flash.error" class="rounded-lg bg-red-50 border border-red-200 text-red-600 text-sm px-4 py-3">
                {{ flash.error }}
            </div>

            <form @submit.prevent="submit" class="rounded-xl border bg-card p-6 flex flex-col gap-5">
                <div class="flex items-center gap-3 pb-2 border-b">
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary/10">
                        <Users class="h-5 w-5 text-primary" />
                    </div>
                    <div>
                        <p class="font-semibold text-sm">Program Affiliate</p>
                        <p class="text-xs text-muted-foreground">Konfigurasi komisi dan aturan program affiliate</p>
                    </div>
                </div>

                <div class="flex items-center justify-between">
                    <div>
                        <Label class="font-medium">Program Aktif</Label>
                        <p class="text-xs text-muted-foreground">Aktifkan/nonaktifkan pendaftaran affiliate baru</p>
                    </div>
                    <div class="relative inline-flex h-5 w-9 items-center">
                        <input
                            id="affiliate_enabled"
                            type="checkbox"
                            v-model="form.affiliate_enabled"
                            class="peer h-5 w-9 cursor-pointer appearance-none rounded-full bg-slate-200 transition-colors checked:bg-primary"
                        />
                        <span class="pointer-events-none absolute left-0.5 h-4 w-4 rounded-full bg-white shadow-sm transition-transform peer-checked:translate-x-4"></span>
                    </div>
                </div>

                <div class="flex flex-col gap-1.5">
                    <Label for="commission_rate">Komisi (%)</Label>
                    <p class="text-xs text-muted-foreground">Persentase komisi dari total order</p>
                    <Input id="commission_rate" type="number" step="0.1" min="0" max="100"
                        v-model="form.affiliate_commission_rate" />
                    <p v-if="form.errors.affiliate_commission_rate" class="text-xs text-red-500">
                        {{ form.errors.affiliate_commission_rate }}
                    </p>
                </div>

                <div class="flex flex-col gap-1.5">
                    <Label for="min_withdrawal">Minimum Penarikan (Rp)</Label>
                    <Input id="min_withdrawal" type="number" min="0"
                        v-model="form.affiliate_min_withdrawal" />
                    <p v-if="form.errors.affiliate_min_withdrawal" class="text-xs text-red-500">
                        {{ form.errors.affiliate_min_withdrawal }}
                    </p>
                </div>

                <div class="flex flex-col gap-1.5">
                    <Label for="cookie_days">Durasi Cookie Referral (hari)</Label>
                    <p class="text-xs text-muted-foreground">Berapa lama link referral berlaku sejak diklik</p>
                    <Input id="cookie_days" type="number" min="1" max="365"
                        v-model="form.affiliate_cookie_days" />
                    <p v-if="form.errors.affiliate_cookie_days" class="text-xs text-red-500">
                        {{ form.errors.affiliate_cookie_days }}
                    </p>
                </div>

                <Button type="submit" :disabled="form.processing">
                    {{ form.processing ? 'Menyimpan...' : 'Simpan Setelan' }}
                </Button>
            </form>
        </div>
    </AppLayout>
</template>
