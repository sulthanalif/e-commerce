<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { Save } from 'lucide-vue-next';

const props = defineProps<{
    twoFactorEnabled: boolean;
    usersWithTwoFactor: number;
}>();

const form = useForm({ two_factor_enabled: props.twoFactorEnabled });

const submit = () =>
    form.put(route('authentication.update'), { preserveScroll: true });

const breadcrumbs = [
    { title: 'Autentikasi', href: route('authentication.index') },
];
</script>

<template>
    <Head title="Autentikasi" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <form @submit.prevent="submit" class="flex flex-1 flex-col gap-6 p-6">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">
                        Autentikasi
                    </h1>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Atur keamanan login untuk semua pengguna.
                    </p>
                </div>
                <Button
                    type="submit"
                    :disabled="form.processing"
                    class="px-8 shadow-lg shadow-primary/20"
                >
                    <Save class="mr-2 h-4 w-4" /> Simpan Perubahan
                </Button>
            </div>

            <Card>
                <CardContent class="flex flex-wrap items-center gap-4 pt-6">
                    <div class="relative inline-flex h-5 w-9 items-center">
                        <input
                            id="two_factor_enabled"
                            type="checkbox"
                            v-model="form.two_factor_enabled"
                            class="peer h-5 w-9 cursor-pointer appearance-none rounded-full bg-slate-200 transition-colors checked:bg-primary"
                        />
                        <span
                            class="pointer-events-none absolute left-0.5 h-4 w-4 rounded-full bg-white shadow-sm transition-transform peer-checked:translate-x-4"
                        ></span>
                    </div>
                    <div class="flex-1">
                        <Label for="two_factor_enabled" class="text-base"
                            >Two-Factor Authentication (Google
                            Authenticator)</Label
                        >
                        <p class="text-sm text-muted-foreground">
                            Kalau aktif, tiap pengguna bisa menyalakan 2FA di
                            akunnya sendiri dan wajib memasukkan kode dari
                            aplikasi authenticator saat login. Kalau dimatikan,
                            menu 2FA disembunyikan dan login tidak meminta kode
                            — data 2FA pengguna tetap tersimpan.
                        </p>
                    </div>
                    <span
                        class="rounded-full bg-primary/10 px-3 py-1 text-xs font-semibold text-primary"
                    >
                        {{ usersWithTwoFactor }} akun sudah memasang 2FA
                    </span>
                </CardContent>
            </Card>
        </form>
    </AppLayout>
</template>
