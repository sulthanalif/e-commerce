<script setup lang="ts">
import AppLayout from '@/layouts/app/AppSidebarLayout.vue';
import type { BreadcrumbItemType } from '@/types';
import 'vue-sonner/style.css'
import { Toaster } from '@/components/ui/sonner'
import PanduanModal from '@/components/PanduanModal.vue';
import AiChatButton from '@/components/AiChatButton.vue';
import { watch, onMounted, nextTick } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';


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

watch(() => (page.props as any).flash, (flash) => {
    nextTick(() => {
        showToast(flash);
    });
}, { deep: true });
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <slot />
        <Toaster />
        <PanduanModal />
        <AiChatButton />
    </AppLayout>
</template>
