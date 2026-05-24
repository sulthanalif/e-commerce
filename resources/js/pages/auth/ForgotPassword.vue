<script setup lang="ts">
import LandingLayout from '@/layouts/LandingLayout.vue'
import { Head, useForm, usePage } from '@inertiajs/vue3'
import { computed } from 'vue'

defineProps<{ status?: string }>()

const page    = usePage()
const siteLogo = computed(() => (page.props as any).logo as string | null)
const logoSrc  = computed(() => siteLogo.value ?? 'https://jayapc.com/wp-content/uploads/2024/12/logo-color-1.png')

const form = useForm({ email: '' })
const submit = () => form.post('/forgot-password')
</script>

<template>
    <LandingLayout>
        <Head title="Lupa Kata Sandi" />

        <section style="background: #f5f6fa; min-height: 70vh;" class="d-flex align-items-center py-5">
            <div class="container">
                <div class="row justify-content-center">
                    <div class="col-12 col-sm-10 col-md-7 col-lg-5 col-xl-4">

                        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                            <!-- Card header with logo -->
                            <div class="card-header border-0 text-center py-4" style="background: #f8f9fc;">
                                <a href="/">
                                    <img :src="logoSrc" alt="Jaya PC Jakarta" style="height: 40px; width: auto; object-fit: contain;" />
                                </a>
                            </div>

                            <div class="card-body px-4 px-md-5 py-4">
                                <h5 class="fw-bold mb-1" style="color: #1a1a2e;">Lupa Kata Sandi?</h5>
                                <p class="text-muted small mb-4">
                                    Masukkan email akun Anda. Kami akan mengirimkan tautan untuk mengatur ulang kata sandi.
                                </p>

                                <!-- Success status -->
                                <div v-if="status" class="alert d-flex align-items-center gap-2 py-3 mb-4" style="background: #d1fae5; border: 1px solid #6ee7b7; color: #065f46; border-radius: 10px;">
                                    <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="flex-shrink-0">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span class="small fw-medium">{{ status }}</span>
                                </div>

                                <form @submit.prevent="submit">
                                    <div class="mb-3">
                                        <label for="email" class="form-label fw-medium small" style="color: #374151;">
                                            Alamat Email
                                        </label>
                                        <input
                                            id="email"
                                            v-model="form.email"
                                            type="email"
                                            name="email"
                                            autocomplete="email"
                                            autofocus
                                            placeholder="email@jayapc.id"
                                            class="form-control"
                                            :class="{ 'is-invalid': form.errors.email }"
                                            style="border-radius: 8px; padding: 0.6rem 0.875rem;"
                                        />
                                        <div v-if="form.errors.email" class="invalid-feedback">{{ form.errors.email }}</div>
                                    </div>

                                    <button
                                        type="submit"
                                        class="btn w-100 fw-semibold py-2"
                                        :disabled="form.processing"
                                        style="background: #e63946; color: #fff; border-radius: 8px; border: none;"
                                    >
                                        <span v-if="form.processing" class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>
                                        {{ form.processing ? 'Mengirim...' : 'Kirim Tautan Reset' }}
                                    </button>
                                </form>

                                <p class="text-center mt-4 mb-0 small text-muted">
                                    Sudah ingat kata sandi?
                                    <a href="/" class="fw-medium ms-1" style="color: #e63946; text-decoration: none;">Kembali ke beranda</a>
                                </p>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </section>
    </LandingLayout>
</template>
