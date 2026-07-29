<script setup lang="ts">
import AiChatButton from '@/components/AiChatButton.vue';
import LoginScheduleBanner from '@/components/LoginScheduleBanner.vue';
import PanduanModal from '@/components/PanduanModal.vue';
import { Toaster } from '@/components/ui/sonner';
import AppLayout from '@/layouts/app/AppSidebarLayout.vue';
import type { BreadcrumbItemType } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { nextTick, onMounted, watch } from 'vue';
import { toast } from 'vue-sonner';
import 'vue-sonner/style.css';

interface Props {
    breadcrumbs?: BreadcrumbItemType[];
}

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});

const page = usePage();

const showToast = (flash: any) => {
    if (flash?.success) {
        toast.success(flash.success);
    }
    if (flash?.error) {
        toast.error(flash.error);
    }
};

onMounted(() => {
    if ((page.props as any).flash) {
        nextTick(() => {
            showToast((page.props as any).flash);
        });
    }
});

watch(
    () => (page.props as any).flash,
    (flash) => {
        nextTick(() => {
            showToast(flash);
        });
    },
    { deep: true },
);
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <slot />
        <Toaster />
        <PanduanModal />
        <AiChatButton />
        <LoginScheduleBanner />
    </AppLayout>
</template>
