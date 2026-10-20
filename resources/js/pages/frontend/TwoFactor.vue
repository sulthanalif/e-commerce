<script setup lang="ts">
import { useTwoFactorAuth } from '@/composables/useTwoFactorAuth';
import LandingLayout from '@/layouts/LandingLayout.vue';
import {
    confirm,
    disable,
    enable,
    regenerateRecoveryCodes,
} from '@/routes/two-factor';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { onUnmounted, ref } from 'vue';

// Versi frontend untuk role user. Admin tetap pakai settings/TwoFactor (layout dashboard).
const props = defineProps<{
    twoFactorEnabled: boolean;
    passwordConfirmed: boolean;
}>();

const {
    qrCodeSvg,
    manualSetupKey,
    recoveryCodesList,
    errors,
    hasSetupData,
    fetchSetupData,
    fetchRecoveryCodes,
    clearTwoFactorAuthData,
} = useTwoFactorAuth();

// ── Konfirmasi password (inline, bukan modal) ──────────────────────────────
const confirmed = ref(props.passwordConfirmed);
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

// ── Aktifkan → scan QR → konfirmasi kode ───────────────────────────────────
const enabling = ref(false);
const startSetup = () => {
    enabling.value = true;
    router.post(
        enable.url(),
        {},
        {
            preserveScroll: true,
            onSuccess: () => fetchSetupData(),
            onFinish: () => (enabling.value = false),
        },
    );
};

const codeForm = useForm({ code: '' });
const submitCode = () => {
    codeForm.post(confirm.url(), {
        errorBag: 'confirmTwoFactorAuthentication',
        preserveScroll: true,
        onSuccess: () => {
            codeForm.reset();
            fetchRecoveryCodes();
        },
    });
};

// ── Setelah aktif ──────────────────────────────────────────────────────────
const regenerate = () => {
    router.post(
        regenerateRecoveryCodes.url(),
        {},
        { preserveScroll: true, onSuccess: () => fetchRecoveryCodes() },
    );
};

const disabling = ref(false);
const disable2fa = () => {
    if (!window.confirm('Nonaktifkan autentikasi 2 langkah?')) return;
    disabling.value = true;
    router.delete(disable.url(), {
        preserveScroll: true,
        onSuccess: () => clearTwoFactorAuthData(),
        onFinish: () => (disabling.value = false),
    });
};

onUnmounted(() => clearTwoFactorAuthData());

const s = {
    card: 'background:#fff;border:1px solid #e5e7eb;border-radius:.875rem;padding:1.75rem;margin-bottom:1.25rem;',
    h2: 'font-size:1rem;font-weight:700;color:#111827;margin:0 0 .25rem;',
    muted: 'font-size:.85rem;color:#6b7280;margin:0 0 1rem;line-height:1.5;',
    label: 'display:block;font-size:.8rem;font-weight:600;color:#374151;margin-bottom:.375rem;',
    input: 'width:100%;border:1.5px solid #d1d5db;border-radius:.5rem;padding:.625rem .875rem;font-size:.875rem;color:#111827;background:#fff;box-sizing:border-box;',
    btn: 'display:inline-flex;align-items:center;gap:.5rem;background:#0ea5e9;color:#fff;border:none;border-radius:.5rem;padding:.65rem 1.25rem;font-size:.875rem;font-weight:700;cursor:pointer;min-height:44px;',
    btnOutline:
        'display:inline-flex;align-items:center;gap:.5rem;background:transparent;color:#0369a1;border:1.5px solid #0ea5e9;border-radius:.5rem;padding:.6rem 1.1rem;font-size:.875rem;font-weight:600;cursor:pointer;min-height:44px;',
    btnDanger:
        'display:inline-flex;align-items:center;gap:.5rem;background:transparent;color:#b91c1c;border:1.5px solid #fca5a5;border-radius:.5rem;padding:.6rem 1.1rem;font-size:.875rem;font-weight:600;cursor:pointer;min-height:44px;',
    err: 'margin-top:.375rem;font-size:.75rem;color:#b91c1c;',
    code: 'font-family:ui-monospace,monospace;font-size:.85rem;background:#f3f4f6;border-radius:.5rem;padding:.75rem;word-break:break-all;',
};
</script>

<template>
    <Head title="Autentikasi 2 Langkah" />
    <LandingLayout>
        <main
            id="jp-main-content"
            style="
                background: #f9fafb;
                min-height: 60vh;
                padding: 2.5rem 0 4rem;
            "
        >
            <div style="max-width: 720px; margin: 0 auto; padding: 0 1rem">
                <Link
                    :href="route('account.profile')"
                    style="
                        display: inline-flex;
                        align-items: center;
                        gap: 0.4rem;
                        font-size: 0.85rem;
                        color: #0369a1;
                        text-decoration: none;
                        margin-bottom: 1rem;
                    "
                >
                    <i class="fa-solid fa-arrow-left"></i> Kembali ke Akun
                </Link>

                <div :style="s.card">
                    <div
                        style="
                            display: flex;
                            align-items: center;
                            justify-content: space-between;
                            gap: 1rem;
                            flex-wrap: wrap;
                            margin-bottom: 0.75rem;
                        "
                    >
                        <h1
                            style="
                                font-size: 1.15rem;
                                font-weight: 700;
                                color: #111827;
                                margin: 0;
                            "
                        >
                            Autentikasi 2 Langkah (2FA)
                        </h1>
                        <span
                            style="
                                font-size: 0.75rem;
                                font-weight: 600;
                                border-radius: 999px;
                                padding: 0.25rem 0.7rem;
                            "
                            :style="
                                twoFactorEnabled
                                    ? 'background:#dcfce7;color:#166534;'
                                    : 'background:#f3f4f6;color:#4b5563;'
                            "
                        >
                            {{ twoFactorEnabled ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>
                    <p :style="s.muted">
                        {{
                            twoFactorEnabled
                                ? 'Saat login, kamu akan diminta kode dari aplikasi authenticator di HP.'
                                : 'Tambah lapisan keamanan: selain password, login juga butuh kode dari Google Authenticator atau aplikasi sejenis.'
                        }}
                    </p>

                    <!-- 1. Konfirmasi password -->
                    <form v-if="!confirmed" @submit.prevent="confirmPassword">
                        <label for="tf-password" :style="s.label">
                            Masukkan password untuk melanjutkan
                        </label>
                        <input
                            id="tf-password"
                            v-model="password"
                            type="password"
                            autocomplete="current-password"
                            required
                            autofocus
                            :style="s.input"
                        />
                        <p v-if="passwordError" :style="s.err" role="alert">
                            {{ passwordError }}
                        </p>
                        <button
                            type="submit"
                            :disabled="confirming || !password"
                            :style="s.btn + 'margin-top:1rem;'"
                        >
                            <i class="fa-solid fa-lock"></i>
                            {{ confirming ? 'Memeriksa...' : 'Konfirmasi' }}
                        </button>
                    </form>

                    <!-- 2. Belum aktif: mulai / lanjutkan setup -->
                    <template v-else-if="!twoFactorEnabled">
                        <button
                            v-if="!hasSetupData"
                            type="button"
                            :disabled="enabling"
                            :style="s.btn"
                            @click="startSetup"
                        >
                            <i class="fa-solid fa-shield-halved"></i>
                            {{ enabling ? 'Menyiapkan...' : 'Aktifkan 2FA' }}
                        </button>

                        <div v-else>
                            <h2 :style="s.h2">1. Scan QR code</h2>
                            <p :style="s.muted">
                                Buka aplikasi authenticator, lalu scan kode di
                                bawah.
                            </p>
                            <div
                                style="
                                    display: inline-block;
                                    background: #fff;
                                    padding: 0.75rem;
                                    border: 1px solid #e5e7eb;
                                    border-radius: 0.5rem;
                                    margin-bottom: 0.75rem;
                                "
                                v-html="qrCodeSvg"
                            ></div>
                            <p :style="s.muted + 'margin-bottom:.4rem;'">
                                Tidak bisa scan? Masukkan kunci ini manual:
                            </p>
                            <div :style="s.code + 'margin-bottom:1.5rem;'">
                                {{ manualSetupKey }}
                            </div>

                            <h2 :style="s.h2">2. Masukkan kode 6 digit</h2>
                            <form @submit.prevent="submitCode">
                                <label for="tf-code" :style="s.label">
                                    Kode dari aplikasi
                                </label>
                                <input
                                    id="tf-code"
                                    v-model="codeForm.code"
                                    inputmode="numeric"
                                    autocomplete="one-time-code"
                                    maxlength="6"
                                    required
                                    :style="s.input + 'max-width:12rem;letter-spacing:.2em;'"
                                />
                                <p
                                    v-if="codeForm.errors.code"
                                    :style="s.err"
                                    role="alert"
                                >
                                    {{ codeForm.errors.code }}
                                </p>
                                <button
                                    type="submit"
                                    :disabled="
                                        codeForm.processing ||
                                        codeForm.code.length < 6
                                    "
                                    :style="s.btn + 'margin-top:1rem;'"
                                >
                                    {{
                                        codeForm.processing
                                            ? 'Memverifikasi...'
                                            : 'Verifikasi & Aktifkan'
                                    }}
                                </button>
                            </form>
                        </div>
                    </template>

                    <!-- 3. Sudah aktif -->
                    <template v-else>
                        <h2 :style="s.h2">Kode pemulihan</h2>
                        <p :style="s.muted">
                            Simpan kode ini di tempat aman. Pakai salah satunya
                            kalau HP kamu hilang. Tiap kode hanya bisa dipakai
                            sekali.
                        </p>
                        <div
                            v-if="recoveryCodesList.length"
                            :style="
                                s.code +
                                'display:grid;grid-template-columns:repeat(auto-fill,minmax(9rem,1fr));gap:.4rem;margin-bottom:1rem;'
                            "
                        >
                            <span
                                v-for="c in recoveryCodesList"
                                :key="c"
                                >{{ c }}</span
                            >
                        </div>
                        <div
                            style="
                                display: flex;
                                gap: 0.75rem;
                                flex-wrap: wrap;
                            "
                        >
                            <button
                                v-if="!recoveryCodesList.length"
                                type="button"
                                :style="s.btnOutline"
                                @click="fetchRecoveryCodes"
                            >
                                <i class="fa-solid fa-eye"></i> Lihat kode
                            </button>
                            <button
                                v-else
                                type="button"
                                :style="s.btnOutline"
                                @click="regenerate"
                            >
                                <i class="fa-solid fa-rotate"></i> Buat kode
                                baru
                            </button>
                            <button
                                type="button"
                                :disabled="disabling"
                                :style="s.btnDanger"
                                @click="disable2fa"
                            >
                                <i class="fa-solid fa-shield"></i>
                                {{
                                    disabling
                                        ? 'Menonaktifkan...'
                                        : 'Nonaktifkan 2FA'
                                }}
                            </button>
                        </div>
                    </template>

                    <p
                        v-for="e in errors"
                        :key="e"
                        :style="s.err"
                        role="alert"
                    >
                        {{ e }}
                    </p>
                </div>
            </div>
        </main>
    </LandingLayout>
</template>
