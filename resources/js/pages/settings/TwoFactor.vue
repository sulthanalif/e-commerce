<script setup lang="ts">
import HeadingSmall from '@/components/HeadingSmall.vue';
import InputError from '@/components/InputError.vue';
import TwoFactorRecoveryCodes from '@/components/TwoFactorRecoveryCodes.vue';
import TwoFactorSetupModal from '@/components/TwoFactorSetupModal.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useTwoFactorAuth } from '@/composables/useTwoFactorAuth';
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { disable, enable, show } from '@/routes/two-factor';
import { BreadcrumbItem } from '@/types';
import { Form, Head } from '@inertiajs/vue3';
import { LockKeyhole, ShieldBan, ShieldCheck } from 'lucide-vue-next';
import { onUnmounted, ref } from 'vue';

const props = withDefaults(
    defineProps<{
        requiresConfirmation?: boolean;
        twoFactorEnabled?: boolean;
        passwordConfirmed?: boolean;
    }>(),
    {
        requiresConfirmation: false,
        twoFactorEnabled: false,
        passwordConfirmed: false,
    },
);

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Two-Factor Authentication',
        href: show.url(),
    },
];

const { hasSetupData, clearTwoFactorAuthData } = useTwoFactorAuth();
const showSetupModal = ref<boolean>(false);

// ── Modal konfirmasi password ───────────────────────────────────────────────
const confirmed = ref(props.passwordConfirmed);
const showPasswordModal = ref(!props.passwordConfirmed);
const password = ref('');
const passwordError = ref('');
const confirming = ref(false);

const confirmPassword = async () => {
    confirming.value = true;
    passwordError.value = '';
    try {
        // JSON supaya Fortify balas 201/422, bukan redirect ke url.intended.
        const res = await fetch(route('password.confirm.store'), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN':
                    document
                        .querySelector('meta[name="csrf-token"]')
                        ?.getAttribute('content') ?? '',
            },
            body: JSON.stringify({ password: password.value }),
        });
        if (res.ok) {
            confirmed.value = true;
            showPasswordModal.value = false;
            password.value = '';
            return;
        }
        const data = await res.json().catch(() => ({}));
        passwordError.value =
            data.errors?.password?.[0] ?? 'Gagal mengonfirmasi password.';
    } catch {
        passwordError.value = 'Gagal mengonfirmasi password.';
    } finally {
        confirming.value = false;
    }
};

onUnmounted(() => {
    clearTwoFactorAuthData();
});
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Two-Factor Authentication" />
        <SettingsLayout>
            <div class="space-y-6">
                <HeadingSmall
                    title="Two-Factor Authentication"
                    description="Lindungi akun dengan kode dari Google Authenticator saat login"
                />

                <div class="flex flex-col items-start justify-start space-y-4">
                    <Badge
                        :variant="twoFactorEnabled ? 'default' : 'destructive'"
                    >
                        {{ twoFactorEnabled ? 'Aktif' : 'Nonaktif' }}
                    </Badge>

                    <p class="text-muted-foreground">
                        {{
                            twoFactorEnabled
                                ? 'Setiap login, kamu akan diminta kode 6 digit dari aplikasi authenticator di HP.'
                                : 'Kalau diaktifkan, setiap login kamu akan diminta kode 6 digit dari aplikasi authenticator (Google Authenticator, dsb).'
                        }}
                    </p>

                    <Button v-if="!confirmed" @click="showPasswordModal = true">
                        <LockKeyhole />Konfirmasi Password
                    </Button>

                    <template v-else-if="!twoFactorEnabled">
                        <Button
                            v-if="hasSetupData"
                            @click="showSetupModal = true"
                        >
                            <ShieldCheck />Lanjutkan Setup
                        </Button>
                        <Form
                            v-else
                            v-bind="enable.form()"
                            @success="showSetupModal = true"
                            #default="{ processing }"
                        >
                            <Button type="submit" :disabled="processing">
                                <ShieldCheck />Aktifkan 2FA
                            </Button>
                        </Form>
                    </template>

                    <template v-else>
                        <TwoFactorRecoveryCodes />
                        <Form v-bind="disable.form()" #default="{ processing }">
                            <Button
                                variant="destructive"
                                type="submit"
                                :disabled="processing"
                            >
                                <ShieldBan />Nonaktifkan 2FA
                            </Button>
                        </Form>
                    </template>
                </div>

                <TwoFactorSetupModal
                    v-model:isOpen="showSetupModal"
                    :requiresConfirmation="requiresConfirmation"
                    :twoFactorEnabled="twoFactorEnabled"
                />

                <Dialog v-model:open="showPasswordModal">
                    <DialogContent>
                        <form
                            class="space-y-6"
                            @submit.prevent="confirmPassword"
                        >
                            <DialogHeader class="space-y-3">
                                <DialogTitle>Konfirmasi Password</DialogTitle>
                                <DialogDescription>
                                    Demi keamanan, masukkan password kamu
                                    sebelum mengatur two-factor authentication.
                                </DialogDescription>
                            </DialogHeader>

                            <div class="grid gap-2">
                                <Label for="confirm-password">Password</Label>
                                <Input
                                    id="confirm-password"
                                    v-model="password"
                                    type="password"
                                    autocomplete="current-password"
                                    autofocus
                                    required
                                />
                                <InputError :message="passwordError" />
                            </div>

                            <DialogFooter>
                                <Button type="submit" :disabled="confirming">
                                    {{
                                        confirming
                                            ? 'Memeriksa...'
                                            : 'Konfirmasi'
                                    }}
                                </Button>
                            </DialogFooter>
                        </form>
                    </DialogContent>
                </Dialog>
            </div>
        </SettingsLayout>
    </AppLayout>
</template>
