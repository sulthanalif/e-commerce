<script setup lang="ts">
import { home } from '@/routes';
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

defineProps<{
    title?: string;
    description?: string;
}>();

const page = usePage();
const appName = computed(
    () => (page.props.name as string) || 'Jaya PC Jakarta',
);
const logoSrc = computed(
    () =>
        (page.props.logo as string | null) ??
        'https://jayapc.com/wp-content/uploads/2024/12/logo-color-1.png',
);
</script>

<template>
    <div class="flex min-h-svh bg-gray-50">
        <!-- Left panel — branding (hidden on mobile) -->
        <div
            class="relative hidden flex-shrink-0 flex-col items-center justify-center overflow-hidden bg-gradient-to-br from-slate-900 via-slate-800 to-slate-900 p-12 text-white lg:flex lg:w-[420px] xl:w-[480px]"
        >
            <!-- Decorative circles -->
            <div
                class="pointer-events-none absolute -top-24 -left-24 h-72 w-72 rounded-full bg-primary/20 blur-3xl"
            />
            <div
                class="pointer-events-none absolute -right-24 -bottom-24 h-72 w-72 rounded-full bg-primary/10 blur-3xl"
            />
            <!-- Grid pattern -->
            <div
                class="absolute inset-0 opacity-5"
                style="
                    background-image:
                        linear-gradient(
                            rgba(255, 255, 255, 0.1) 1px,
                            transparent 1px
                        ),
                        linear-gradient(
                            90deg,
                            rgba(255, 255, 255, 0.1) 1px,
                            transparent 1px
                        );
                    background-size: 32px 32px;
                "
            />

            <div
                class="relative z-10 flex flex-col items-center gap-8 text-center"
            >
                <!-- Logo -->
                <a :href="home()">
                    <img
                        :src="logoSrc"
                        :alt="appName"
                        class="h-12 w-auto object-contain drop-shadow-lg"
                    />
                </a>

                <!-- Name & tagline -->
                <div class="space-y-2">
                    <h1 class="text-3xl font-extrabold tracking-tight">
                        {{ appName }}
                    </h1>
                    <p
                        class="text-sm font-medium tracking-widest text-slate-400 uppercase"
                    >
                        Panel Admin
                    </p>
                </div>

                <!-- Divider -->
                <div class="h-0.5 w-12 rounded-full bg-primary/60" />

                <p class="max-w-xs text-sm leading-relaxed text-slate-400">
                    Kelola produk, pesanan, dan pengaturan toko dari satu
                    tempat.
                </p>

                <!-- Stats decorative -->
                <div class="mt-4 grid w-full grid-cols-3 gap-4">
                    <div class="rounded-xl bg-white/5 p-3 text-center">
                        <p class="text-lg font-bold">PC</p>
                        <p class="mt-0.5 text-xs text-slate-400">Spesialis</p>
                    </div>
                    <div class="rounded-xl bg-white/5 p-3 text-center">
                        <p class="text-lg font-bold">24/7</p>
                        <p class="mt-0.5 text-xs text-slate-400">Support</p>
                    </div>
                    <div class="rounded-xl bg-white/5 p-3 text-center">
                        <p class="text-lg font-bold">JKT</p>
                        <p class="mt-0.5 text-xs text-slate-400">Jakarta</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right panel — form -->
        <div
            class="flex flex-1 flex-col items-center justify-center p-6 md:p-10"
        >
            <div class="w-full max-w-sm space-y-8">
                <!-- Mobile logo (shown only on small screens) -->
                <div class="flex flex-col items-center gap-3 lg:hidden">
                    <a :href="home()">
                        <img
                            :src="logoSrc"
                            :alt="appName"
                            class="h-9 w-auto object-contain"
                        />
                    </a>
                    <p
                        class="text-xs font-medium tracking-widest text-gray-400 uppercase"
                    >
                        Panel Admin
                    </p>
                </div>

                <!-- Form card -->
                <div
                    class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm"
                >
                    <div class="px-8 pt-7 pb-2">
                        <h2 class="text-xl font-bold text-gray-900">
                            {{ title }}
                        </h2>
                        <p
                            v-if="description"
                            class="mt-1 text-sm text-gray-500"
                        >
                            {{ description }}
                        </p>
                    </div>
                    <div class="px-8 py-7">
                        <slot />
                    </div>
                </div>

                <!-- Footer -->
                <p class="text-center text-xs text-gray-400">
                    &copy; {{ new Date().getFullYear() }} {{ appName }}. All
                    rights reserved.
                </p>
            </div>
        </div>
    </div>
</template>
