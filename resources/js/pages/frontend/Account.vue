<script setup lang="ts">
import { Head, useForm, usePage } from '@inertiajs/vue3'
import LandingLayout from '@/layouts/LandingLayout.vue'
import { computed, ref } from 'vue'

const props = defineProps<{
    user: { name: string; email: string }
}>()

const page = usePage()
const flash = computed(() => (page.props as any).flash as { success?: string; error?: string } | null)

const profileForm = useForm({
    name: props.user.name,
    email: props.user.email,
})

const passwordForm = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
})

const submitProfile = () => {
    profileForm.patch(route('account.profile.update'), { preserveScroll: true })
}

const submitPassword = () => {
    passwordForm.put(route('account.profile.password'), {
        preserveScroll: true,
        onSuccess: () => passwordForm.reset(),
    })
}

const activeTab = ref<'profil' | 'password'>('profil')

const userInitials = computed(() => {
    return props.user.name
        .split(' ')
        .slice(0, 2)
        .map(w => w[0])
        .join('')
        .toUpperCase()
})
</script>

<template>
    <Head title="Akun Saya" />
    <LandingLayout>
        <main id="jp-main-content" style="background:#f9fafb; min-height:60vh; padding:2.5rem 0 4rem;">
            <div style="max-width:680px; margin:0 auto; padding:0 1rem;">

                <!-- Flash message -->
                <div v-if="flash?.success"
                     style="background:#f0fdf4;border:1px solid #bbf7d0;color:#166534;border-radius:.625rem;padding:.875rem 1.125rem;margin-bottom:1.25rem;font-size:.875rem;display:flex;align-items:center;gap:.625rem;">
                    <i class="fa-solid fa-circle-check" style="color:#22c55e;flex-shrink:0;"></i>
                    {{ flash.success }}
                </div>

                <!-- Avatar + User Info -->
                <div style="background:#fff;border:1px solid #e5e7eb;border-radius:.875rem;padding:1.75rem;margin-bottom:1.25rem;display:flex;align-items:center;gap:1.25rem;">
                    <div style="width:64px;height:64px;border-radius:50%;background:linear-gradient(135deg,#0ea5e9,#0284c7);display:flex;align-items:center;justify-content:center;color:#fff;font-size:1.4rem;font-weight:700;flex-shrink:0;">
                        {{ userInitials }}
                    </div>
                    <div>
                        <h1 style="font-size:1.25rem;font-weight:700;color:#111827;margin:0 0 .2rem;">{{ user.name }}</h1>
                        <p style="font-size:.875rem;color:#6b7280;margin:0;">{{ user.email }}</p>
                    </div>
                </div>

                <!-- Tabs -->
                <div style="display:flex;background:#fff;border:1px solid #e5e7eb;border-radius:.625rem;overflow:hidden;margin-bottom:1.25rem;">
                    <button type="button"
                            :style="activeTab === 'profil'
                                ? 'flex:1;padding:.75rem;font-size:.875rem;font-weight:700;border:none;background:var(--jp-accent,#0ea5e9);color:#fff;cursor:pointer;transition:background .2s;'
                                : 'flex:1;padding:.75rem;font-size:.875rem;font-weight:500;border:none;background:transparent;color:#6b7280;cursor:pointer;transition:background .2s;'"
                            @click="activeTab = 'profil'">
                        <i class="fa-regular fa-user me-1"></i> Edit Profil
                    </button>
                    <button type="button"
                            :style="activeTab === 'password'
                                ? 'flex:1;padding:.75rem;font-size:.875rem;font-weight:700;border:none;background:var(--jp-accent,#0ea5e9);color:#fff;cursor:pointer;transition:background .2s;'
                                : 'flex:1;padding:.75rem;font-size:.875rem;font-weight:500;border:none;background:transparent;color:#6b7280;cursor:pointer;transition:background .2s;'"
                            @click="activeTab = 'password'">
                        <i class="fa-solid fa-lock me-1"></i> Ganti Password
                    </button>
                </div>

                <!-- Edit Profil Form -->
                <form v-if="activeTab === 'profil'" @submit.prevent="submitProfile"
                      style="background:#fff;border:1px solid #e5e7eb;border-radius:.875rem;padding:1.75rem;display:flex;flex-direction:column;gap:1.25rem;">
                    <h2 style="font-size:1rem;font-weight:700;color:#111827;margin:0 0 .25rem;">Informasi Profil</h2>
                    <p style="font-size:.8rem;color:#6b7280;margin:-.5rem 0 0;">Perbarui nama dan alamat email akun kamu.</p>

                    <div>
                        <label style="display:block;font-size:.8rem;font-weight:600;color:#374151;margin-bottom:.375rem;">
                            Nama Lengkap
                        </label>
                        <input v-model="profileForm.name" type="text" autocomplete="name"
                               style="width:100%;border:1.5px solid #d1d5db;border-radius:.5rem;padding:.625rem .875rem;font-size:.875rem;color:#111827;background:#fff;outline:none;box-sizing:border-box;transition:border-color .2s;"
                               onfocus="this.style.borderColor='#0ea5e9'" onblur="this.style.borderColor='#d1d5db'">
                        <p v-if="profileForm.errors.name" style="margin-top:.375rem;font-size:.75rem;color:#ef4444;">
                            {{ profileForm.errors.name }}
                        </p>
                    </div>

                    <div>
                        <label style="display:block;font-size:.8rem;font-weight:600;color:#374151;margin-bottom:.375rem;">
                            Alamat Email
                        </label>
                        <input v-model="profileForm.email" type="email" autocomplete="email"
                               style="width:100%;border:1.5px solid #d1d5db;border-radius:.5rem;padding:.625rem .875rem;font-size:.875rem;color:#111827;background:#fff;outline:none;box-sizing:border-box;transition:border-color .2s;"
                               onfocus="this.style.borderColor='#0ea5e9'" onblur="this.style.borderColor='#d1d5db'">
                        <p v-if="profileForm.errors.email" style="margin-top:.375rem;font-size:.75rem;color:#ef4444;">
                            {{ profileForm.errors.email }}
                        </p>
                    </div>

                    <div style="display:flex;justify-content:flex-end;">
                        <button type="submit"
                                :disabled="profileForm.processing"
                                style="display:inline-flex;align-items:center;gap:.5rem;background:var(--jp-accent,#0ea5e9);color:#fff;border:none;border-radius:.5rem;padding:.7rem 1.5rem;font-size:.875rem;font-weight:700;cursor:pointer;transition:opacity .2s;"
                                :style="{ opacity: profileForm.processing ? '0.7' : '1' }">
                            <i class="fa-solid fa-floppy-disk"></i>
                            {{ profileForm.processing ? 'Menyimpan...' : 'Simpan Perubahan' }}
                        </button>
                    </div>
                </form>

                <!-- Ganti Password Form -->
                <form v-if="activeTab === 'password'" @submit.prevent="submitPassword"
                      style="background:#fff;border:1px solid #e5e7eb;border-radius:.875rem;padding:1.75rem;display:flex;flex-direction:column;gap:1.25rem;">
                    <h2 style="font-size:1rem;font-weight:700;color:#111827;margin:0 0 .25rem;">Ganti Password</h2>
                    <p style="font-size:.8rem;color:#6b7280;margin:-.5rem 0 0;">Pastikan password baru kamu kuat dan mudah diingat.</p>

                    <div>
                        <label style="display:block;font-size:.8rem;font-weight:600;color:#374151;margin-bottom:.375rem;">
                            Password Saat Ini
                        </label>
                        <input v-model="passwordForm.current_password" type="password" autocomplete="current-password"
                               placeholder="••••••••"
                               style="width:100%;border:1.5px solid #d1d5db;border-radius:.5rem;padding:.625rem .875rem;font-size:.875rem;color:#111827;background:#fff;outline:none;box-sizing:border-box;transition:border-color .2s;"
                               onfocus="this.style.borderColor='#0ea5e9'" onblur="this.style.borderColor='#d1d5db'">
                        <p v-if="passwordForm.errors.current_password" style="margin-top:.375rem;font-size:.75rem;color:#ef4444;">
                            {{ passwordForm.errors.current_password }}
                        </p>
                    </div>

                    <div>
                        <label style="display:block;font-size:.8rem;font-weight:600;color:#374151;margin-bottom:.375rem;">
                            Password Baru
                        </label>
                        <input v-model="passwordForm.password" type="password" autocomplete="new-password"
                               placeholder="Min. 8 karakter"
                               style="width:100%;border:1.5px solid #d1d5db;border-radius:.5rem;padding:.625rem .875rem;font-size:.875rem;color:#111827;background:#fff;outline:none;box-sizing:border-box;transition:border-color .2s;"
                               onfocus="this.style.borderColor='#0ea5e9'" onblur="this.style.borderColor='#d1d5db'">
                        <p v-if="passwordForm.errors.password" style="margin-top:.375rem;font-size:.75rem;color:#ef4444;">
                            {{ passwordForm.errors.password }}
                        </p>
                    </div>

                    <div>
                        <label style="display:block;font-size:.8rem;font-weight:600;color:#374151;margin-bottom:.375rem;">
                            Konfirmasi Password Baru
                        </label>
                        <input v-model="passwordForm.password_confirmation" type="password" autocomplete="new-password"
                               placeholder="Ulangi password baru"
                               style="width:100%;border:1.5px solid #d1d5db;border-radius:.5rem;padding:.625rem .875rem;font-size:.875rem;color:#111827;background:#fff;outline:none;box-sizing:border-box;transition:border-color .2s;"
                               onfocus="this.style.borderColor='#0ea5e9'" onblur="this.style.borderColor='#d1d5db'">
                    </div>

                    <div style="display:flex;justify-content:flex-end;">
                        <button type="submit"
                                :disabled="passwordForm.processing"
                                style="display:inline-flex;align-items:center;gap:.5rem;background:var(--jp-accent,#0ea5e9);color:#fff;border:none;border-radius:.5rem;padding:.7rem 1.5rem;font-size:.875rem;font-weight:700;cursor:pointer;transition:opacity .2s;"
                                :style="{ opacity: passwordForm.processing ? '0.7' : '1' }">
                            <i class="fa-solid fa-lock"></i>
                            {{ passwordForm.processing ? 'Memperbarui...' : 'Perbarui Password' }}
                        </button>
                    </div>
                </form>

            </div>
        </main>
    </LandingLayout>
</template>
