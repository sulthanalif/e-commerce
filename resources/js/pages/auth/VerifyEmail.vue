<script setup lang="ts">
import LandingLayout from '@/layouts/LandingLayout.vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

defineProps<{ status?: string }>();

const page = usePage();
const siteLogo = computed(() => (page.props as any).logo as string | null);
const logoSrc = computed(
    () =>
        siteLogo.value ??
        'https://jayapc.com/wp-content/uploads/2024/12/logo-color-1.png',
);

const authUser = computed(
    () =>
        (page.props as any).auth?.user as {
            name: string;
            email: string;
        } | null,
);

const resendForm = useForm({});
const resend = () => resendForm.post('/email/verification-notification');

const logoutForm = useForm({});
const logout = () => logoutForm.post('/logout');
</script>

<template>
    <LandingLayout>
        <Head title="Verifikasi Email" />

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
                            <!-- Card header -->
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

                            <div
                                class="card-body px-md-5 px-4 py-4 text-center"
                            >
                                <!-- Email icon -->
                                <div class="d-flex justify-content-center mb-3">
                                    <div
                                        class="rounded-circle d-flex align-items-center justify-content-center"
                                        style="
                                            width: 64px;
                                            height: 64px;
                                            background: #fef3c7;
                                        "
                                    >
                                        <svg
                                            width="32"
                                            height="32"
                                            fill="none"
                                            viewBox="0 0 24 24"
                                            stroke="#d97706"
                                            stroke-width="1.5"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75"
                                            />
                                        </svg>
                                    </div>
                                </div>

                                <h5 class="fw-bold mb-2" style="color: #1a1a2e">
                                    Verifikasi Email Anda
                                </h5>
                                <p class="small mb-3 text-muted">
                                    Halo<template v-if="authUser?.name"
                                        >,
                                        <strong>{{
                                            authUser.name
                                        }}</strong></template
                                    >! Kami telah mengirimkan tautan verifikasi
                                    ke
                                    <strong v-if="authUser?.email">{{
                                        authUser.email
                                    }}</strong
                                    >. Klik tautan tersebut untuk mengaktifkan
                                    akun Anda.
                                </p>
                                <p class="small mb-4 text-muted">
                                    Tidak menerima email? Periksa folder spam,
                                    atau klik tombol di bawah untuk mengirim
                                    ulang.
                                </p>

                                <!-- Resend success notice -->
                                <div
                                    v-if="status === 'verification-link-sent'"
                                    class="alert d-flex align-items-center mb-4 gap-2 py-3 text-start"
                                    style="
                                        background: #d1fae5;
                                        border: 1px solid #6ee7b7;
                                        color: #065f46;
                                        border-radius: 10px;
                                    "
                                >
                                    <svg
                                        width="18"
                                        height="18"
                                        fill="none"
                                        viewBox="0 0 24 24"
                                        stroke-width="2"
                                        stroke="currentColor"
                                        class="flex-shrink-0"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                                        />
                                    </svg>
                                    <span class="small fw-medium"
                                        >Tautan verifikasi baru telah dikirim ke
                                        email Anda.</span
                                    >
                                </div>

                                <!-- Resend button -->
                                <button
                                    type="button"
                                    class="btn fw-semibold mb-3 w-100 py-2"
                                    :disabled="resendForm.processing"
                                    style="
                                        background: #e63946;
                                        color: #fff;
                                        border-radius: 8px;
                                        border: none;
                                    "
                                    @click="resend"
                                >
                                    <span
                                        v-if="resendForm.processing"
                                        class="spinner-border spinner-border-sm me-2"
                                        role="status"
                                        aria-hidden="true"
                                    ></span>
                                    {{
                                        resendForm.processing
                                            ? 'Mengirim...'
                                            : 'Kirim Ulang Email Verifikasi'
                                    }}
                                </button>

                                <!-- Logout -->
                                <button
                                    type="button"
                                    class="btn btn-link small p-0 text-muted"
                                    :disabled="logoutForm.processing"
                                    @click="logout"
                                >
                                    Keluar dari akun
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </LandingLayout>
</template>
