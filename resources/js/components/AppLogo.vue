<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage();
const appLogo = computed(() => page.props.logo as string | null);
const appName = computed(
    () => (page.props.name as string) || 'Jaya PC Jakarta',
);

const logoSrc = computed(
    () =>
        appLogo.value ??
        'https://jayapc.com/wp-content/uploads/2024/12/logo-color-1.png',
);
</script>

<template>
    <img
        :src="logoSrc"
        :alt="appName"
        class="h-7 w-auto flex-shrink-0 object-contain"
    />
    <div class="ml-2 flex flex-col truncate leading-none">
        <span
            class="text-sm font-bold tracking-tight text-sidebar-foreground"
            >{{ appName }}</span
        >
        <span
            class="text-[10px] font-medium tracking-widest text-sidebar-foreground/50 uppercase"
            >Admin Panel</span
        >
    </div>
</template>
