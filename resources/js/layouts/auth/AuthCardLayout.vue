<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { home } from '@/routes';

defineProps<{
    title?: string;
    description?: string;
}>();

const page    = usePage();
const appName = computed(() => page.props.name as string || 'Jaya PC Jakarta');
const logoSrc = computed(() =>
    (page.props.logo as string | null) ?? 'https://jayapc.com/wp-content/uploads/2024/12/logo-color-1.png'
);
</script>

<template>
    <div class="min-h-svh flex bg-gray-50">

        <!-- Left panel — branding (hidden on mobile) -->
        <div class="hidden lg:flex lg:w-[420px] xl:w-[480px] flex-col items-center justify-center bg-gradient-to-br from-slate-900 via-slate-800 to-slate-900 text-white p-12 relative overflow-hidden flex-shrink-0">
            <!-- Decorative circles -->
            <div class="absolute -top-24 -left-24 w-72 h-72 rounded-full bg-primary/20 blur-3xl pointer-events-none" />
            <div class="absolute -bottom-24 -right-24 w-72 h-72 rounded-full bg-primary/10 blur-3xl pointer-events-none" />
            <!-- Grid pattern -->
            <div class="absolute inset-0 opacity-5"
                 style="background-image: linear-gradient(rgba(255,255,255,0.1) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,0.1) 1px, transparent 1px); background-size: 32px 32px;" />

            <div class="relative z-10 flex flex-col items-center text-center gap-8">
                <!-- Logo -->
                <a :href="home()">
                    <img :src="logoSrc" :alt="appName" class="h-12 w-auto object-contain drop-shadow-lg" />
                </a>

                <!-- Name & tagline -->
                <div class="space-y-2">
                    <h1 class="text-3xl font-extrabold tracking-tight">{{ appName }}</h1>
                    <p class="text-slate-400 text-sm font-medium uppercase tracking-widest">Panel Admin</p>
                </div>

                <!-- Divider -->
                <div class="w-12 h-0.5 rounded-full bg-primary/60" />

                <p class="text-slate-400 text-sm max-w-xs leading-relaxed">
                    Kelola produk, pesanan, dan pengaturan toko dari satu tempat.
                </p>

                <!-- Stats decorative -->
                <div class="grid grid-cols-3 gap-4 mt-4 w-full">
                    <div class="bg-white/5 rounded-xl p-3 text-center">
                        <p class="text-lg font-bold">PC</p>
                        <p class="text-xs text-slate-400 mt-0.5">Spesialis</p>
                    </div>
                    <div class="bg-white/5 rounded-xl p-3 text-center">
                        <p class="text-lg font-bold">24/7</p>
                        <p class="text-xs text-slate-400 mt-0.5">Support</p>
                    </div>
                    <div class="bg-white/5 rounded-xl p-3 text-center">
                        <p class="text-lg font-bold">JKT</p>
                        <p class="text-xs text-slate-400 mt-0.5">Jakarta</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right panel — form -->
        <div class="flex flex-1 flex-col items-center justify-center p-6 md:p-10">
            <div class="w-full max-w-sm space-y-8">

                <!-- Mobile logo (shown only on small screens) -->
                <div class="flex flex-col items-center gap-3 lg:hidden">
                    <a :href="home()">
                        <img :src="logoSrc" :alt="appName" class="h-9 w-auto object-contain" />
                    </a>
                    <p class="text-xs text-gray-400 font-medium uppercase tracking-widest">Panel Admin</p>
                </div>

                <!-- Form card -->
                <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
                    <div class="px-8 pt-7 pb-2">
                        <h2 class="text-xl font-bold text-gray-900">{{ title }}</h2>
                        <p v-if="description" class="text-sm text-gray-500 mt-1">{{ description }}</p>
                    </div>
                    <div class="px-8 py-7">
                        <slot />
                    </div>
                </div>

                <!-- Footer -->
                <p class="text-center text-xs text-gray-400">
                    &copy; {{ new Date().getFullYear() }} {{ appName }}. All rights reserved.
                </p>
            </div>
        </div>
    </div>
</template>
