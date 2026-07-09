<script setup lang="ts">
import LandingLayout from '@/layouts/LandingLayout.vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps<{ token: string; email: string }>();

const page = usePage();
const siteLogo = computed(() => (page.props as any).logo as string | null);
const logoSrc = computed(
    () =>
        siteLogo.value ??
        'https://jayapc.com/wp-content/uploads/2024/12/logo-color-1.png',
);

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
});

const showPassword = ref(false);
const showConfirm = ref(false);

const submit = () =>
    form.post('/reset-password', {
        onSuccess: () => form.reset('password', 'password_confirmation'),
    });
</script>

<template>
    <LandingLayout>
        <Head title="Atur Ulang Kata Sandi" />

        <section
            style="background: #f5f6fa; min-height: 70vh"
            class="d-flex align-items-center py-5"
        >
            <div class="container">
                <div class="row justify-content-center">
                    <div class="col-sm-10 col-md-7 col-lg-5 col-xl-4 col-12">
                        <div
                            class="card rounded-4 overflow-hidden border-0 shadow-sm"
                        >
                            <!-- Card header with logo -->
                            <div
                                class="card-header border-0 py-4 text-center"
                                style="background: #f8f9fc"
                            >
                                <a href="/">
                                    <img
                                        :src="logoSrc"
                                        alt="Jaya PC Jakarta"
                                        style="
                                            height: 40px;
                                            width: auto;
                                            object-fit: contain;
                                        "
                                    />
                                </a>
                            </div>

                            <div class="card-body px-md-5 px-4 py-4">
                                <h5 class="fw-bold mb-1" style="color: #1a1a2e">
                                    Atur Ulang Kata Sandi
                                </h5>
                                <p class="small mb-4 text-muted">
                                    Masukkan kata sandi baru untuk akun Anda.
                                </p>

                                <form @submit.prevent="submit">
                                    <!-- Email (readonly) -->
                                    <div class="mb-3">
                                        <label
                                            class="form-label fw-medium small"
                                            style="color: #374151"
                                            >Alamat Email</label
                                        >
                                        <input
                                            type="email"
                                            :value="form.email"
                                            readonly
                                            class="form-control"
                                            style="
                                                border-radius: 8px;
                                                padding: 0.6rem 0.875rem;
                                                background: #f3f4f6;
                                                color: #6b7280;
                                                cursor: not-allowed;
                                            "
                                        />
                                    </div>

                                    <!-- Password -->
                                    <div class="mb-3">
                                        <label
                                            for="password"
                                            class="form-label fw-medium small"
                                            style="color: #374151"
                                            >Kata Sandi Baru</label
                                        >
                                        <div
                                            class="input-group"
                                            style="
                                                border-radius: 8px;
                                                overflow: hidden;
                                            "
                                        >
                                            <input
                                                id="password"
                                                v-model="form.password"
                                                :type="
                                                    showPassword
                                                        ? 'text'
                                                        : 'password'
                                                "
                                                name="password"
                                                autocomplete="new-password"
                                                autofocus
                                                placeholder="Min. 8 karakter"
                                                class="form-control border-end-0"
                                                :class="{
                                                    'is-invalid':
                                                        form.errors.password,
                                                }"
                                                style="padding: 0.6rem 0.875rem"
                                            />
                                            <button
                                                type="button"
                                                class="btn btn-outline-secondary border-start-0"
                                                @click="
                                                    showPassword = !showPassword
                                                "
                                                style="padding: 0 0.75rem"
                                            >
                                                <svg
                                                    v-if="!showPassword"
                                                    width="16"
                                                    height="16"
                                                    fill="none"
                                                    viewBox="0 0 24 24"
                                                    stroke="currentColor"
                                                    stroke-width="2"
                                                >
                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"
                                                    />
                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"
                                                    />
                                                </svg>
                                                <svg
                                                    v-else
                                                    width="16"
                                                    height="16"
                                                    fill="none"
                                                    viewBox="0 0 24 24"
                                                    stroke="currentColor"
                                                    stroke-width="2"
                                                >
                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"
                                                    />
                                                </svg>
                                            </button>
                                            <div
                                                v-if="form.errors.password"
                                                class="invalid-feedback d-block"
                                            >
                                                {{ form.errors.password }}
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Confirm password -->
                                    <div class="mb-4">
                                        <label
                                            for="password_confirmation"
                                            class="form-label fw-medium small"
                                            style="color: #374151"
                                            >Konfirmasi Kata Sandi</label
                                        >
                                        <div
                                            class="input-group"
                                            style="
                                                border-radius: 8px;
                                                overflow: hidden;
                                            "
                                        >
                                            <input
                                                id="password_confirmation"
                                                v-model="
                                                    form.password_confirmation
                                                "
                                                :type="
                                                    showConfirm
                                                        ? 'text'
                                                        : 'password'
                                                "
                                                name="password_confirmation"
                                                autocomplete="new-password"
                                                placeholder="Ulangi kata sandi baru"
                                                class="form-control border-end-0"
                                                :class="{
                                                    'is-invalid':
                                                        form.errors
                                                            .password_confirmation,
                                                }"
                                                style="padding: 0.6rem 0.875rem"
                                            />
                                            <button
                                                type="button"
                                                class="btn btn-outline-secondary border-start-0"
                                                @click="
                                                    showConfirm = !showConfirm
                                                "
                                                style="padding: 0 0.75rem"
                                            >
                                                <svg
                                                    v-if="!showConfirm"
                                                    width="16"
                                                    height="16"
                                                    fill="none"
                                                    viewBox="0 0 24 24"
                                                    stroke="currentColor"
                                                    stroke-width="2"
                                                >
                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"
                                                    />
                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"
                                                    />
                                                </svg>
                                                <svg
                                                    v-else
                                                    width="16"
                                                    height="16"
                                                    fill="none"
                                                    viewBox="0 0 24 24"
                                                    stroke="currentColor"
                                                    stroke-width="2"
                                                >
                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"
                                                    />
                                                </svg>
                                            </button>
                                            <div
                                                v-if="
                                                    form.errors
                                                        .password_confirmation
                                                "
                                                class="invalid-feedback d-block"
                                            >
                                                {{
                                                    form.errors
                                                        .password_confirmation
                                                }}
                                            </div>
                                        </div>
                                    </div>

                                    <button
                                        type="submit"
                                        class="btn fw-semibold w-100 py-2"
                                        :disabled="form.processing"
                                        style="
                                            background: #e63946;
                                            color: #fff;
                                            border-radius: 8px;
                                            border: none;
                                        "
                                    >
                                        <span
                                            v-if="form.processing"
                                            class="spinner-border spinner-border-sm me-2"
                                            role="status"
                                            aria-hidden="true"
                                        ></span>
                                        {{
                                            form.processing
                                                ? 'Menyimpan...'
                                                : 'Simpan Kata Sandi Baru'
                                        }}
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </LandingLayout>
</template>
