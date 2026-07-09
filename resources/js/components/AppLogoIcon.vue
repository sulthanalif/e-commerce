<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

defineOptions({ inheritAttrs: false });

defineProps<{
    logo?: string | undefined;
    className?: HTMLAttributes['class'];
}>();
</script>

<template>
    <img v-if="logo" :src="logo" :class="className" v-bind="$attrs" />

    <svg
        v-else
        viewBox="0 0 40 40"
        fill="none"
        xmlns="http://www.w3.org/2000/svg"
        :class="className"
        v-bind="$attrs"
    >
        <!-- Monitor body -->
        <rect x="2" y="3" width="36" height="24" rx="5" fill="currentColor" />
        <!-- Screen area -->
        <rect
            x="5"
            y="6"
            width="30"
            height="18"
            rx="3"
            fill="white"
            fill-opacity="0.18"
        />
        <!-- JP text paths (J) -->
        <path
            d="M13 11 H18 V20 C18 22.2 16.5 23.5 14.5 23.5 C12.8 23.5 11.5 22.5 11 21"
            stroke="white"
            stroke-width="2"
            stroke-linecap="round"
            stroke-linejoin="round"
            fill="none"
        />
        <!-- JP text paths (P) -->
        <path
            d="M21 11 H25 C27.2 11 29 12.8 29 15 C29 17.2 27.2 19 25 19 H21 V11"
            stroke="white"
            stroke-width="2"
            stroke-linecap="round"
            stroke-linejoin="round"
            fill="none"
        />
        <line
            x1="21"
            y1="19"
            x2="21"
            y2="23"
            stroke="white"
            stroke-width="2"
            stroke-linecap="round"
        />
        <!-- Stand -->
        <path
            d="M16 27 L14.5 35"
            stroke="currentColor"
            stroke-width="2.5"
            stroke-linecap="round"
        />
        <path
            d="M24 27 L25.5 35"
            stroke="currentColor"
            stroke-width="2.5"
            stroke-linecap="round"
        />
        <rect
            x="11"
            y="33.5"
            width="18"
            height="2.5"
            rx="1.25"
            fill="currentColor"
        />
    </svg>
</template>
