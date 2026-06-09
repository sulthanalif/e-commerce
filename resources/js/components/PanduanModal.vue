<script setup lang="ts">
import { computed, onMounted, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { usePage } from '@inertiajs/vue3';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { usePanduan } from '@/composables/usePanduan';
import { tourList, type TourDefinition, type TourStep } from '@/components/tours/index';
import {
    LayoutGrid,
    ShoppingBag,
    PackagePlus,
    FolderTree,
    Tag,
    ClipboardList,
    FileText,
    Briefcase,
    BarChart2,
    ShieldCheck,
    Settings,
    Play,
    MapPinned,
} from 'lucide-vue-next';
import type { Driver } from 'driver.js';

const { isModalOpen, closeModal } = usePanduan();
const page = usePage();

const iconMap: Record<string, any> = {
    LayoutGrid,
    ShoppingBag,
    PackagePlus,
    FolderTree,
    Tag,
    ClipboardList,
    FileText,
    Briefcase,
    BarChart2,
    ShieldCheck,
    Settings,
    MapPinned,
};

const userPermissions = computed(() => (page.props.auth as any)?.permissions || []);

const can = (permission: string | string[]): boolean => {
    if (Array.isArray(permission)) {
        return permission.some((p) => userPermissions.value.includes(p));
    }
    return userPermissions.value.includes(permission);
};

const availableTours = computed(() =>
    tourList.filter((t) => !t.permission || can(t.permission)),
);

onMounted(async () => {
    await import('driver.js/dist/driver.css');
});

let activeDriver: Driver | null = null;

async function handleStartTour(tour: TourDefinition) {
    closeModal();

    await new Promise((r) => setTimeout(r, 200));

    const needsNav =
        tour.routeName &&
        !window.location.pathname.startsWith(
            new URL(route(tour.routeName), window.location.origin).pathname,
        );

    if (needsNav) {
        router.visit(route(tour.routeName), {
            onFinish: () => setTimeout(() => runDriver(tour.steps), 600),
        });
        return;
    }

    runDriver(tour.steps);
}

async function runDriver(steps: TourStep[], startIndex = 0) {
    const { driver } = await import('driver.js');

    const stepsToRun = steps.slice(startIndex);

    activeDriver = driver({
        showProgress: true,
        animate: true,
        overlayColor: 'rgba(0, 0, 0, 0.5)',
        nextBtnText: 'Selanjutnya →',
        prevBtnText: '← Sebelumnya',
        doneBtnText: 'Selesai ✓',
        progressText: 'Langkah {{current}} dari {{total}}',
        smoothScroll: true,
        steps: stepsToRun.map((step, idx) => {
            if (step._navigateTo) {
                return {
                    ...step,
                    popover: {
                        ...step.popover,
                        onNextClick: () => {
                            activeDriver?.destroy();
                            const routeName = step._navigateTo!;
                            router.visit(route(routeName), {
                                onFinish: () =>
                                    setTimeout(
                                        () => runDriver(steps, startIndex + idx + 1),
                                        600,
                                    ),
                            });
                        },
                    },
                };
            }
            return step;
        }),
    });

    activeDriver.drive();
}
</script>

<template>
    <Dialog :open="isModalOpen" @update:open="(v) => !v && closeModal()">
        <DialogContent class="sm:max-w-2xl max-h-[85vh] overflow-y-auto">
            <DialogHeader>
                <DialogTitle class="flex items-center gap-2 text-lg">
                    <MapPinned class="h-5 w-5 text-primary" />
                    Panduan Penggunaan Admin Panel
                </DialogTitle>
                <DialogDescription>
                    Pilih panduan interaktif di bawah untuk memulai tur langkah demi langkah. Beberapa panduan akan
                    berpindah halaman secara otomatis.
                </DialogDescription>
            </DialogHeader>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 py-2">
                <button
                    v-for="tour in availableTours"
                    :key="tour.id"
                    class="group flex items-start gap-3 rounded-lg border p-4 text-left transition-all hover:border-primary hover:bg-primary/5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                    @click="handleStartTour(tour)"
                >
                    <div
                        class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-md bg-primary/10 transition-colors group-hover:bg-primary/20"
                    >
                        <component
                            :is="iconMap[tour.icon] || MapPinned"
                            class="h-4 w-4 text-primary"
                        />
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 mb-0.5">
                            <span class="text-sm font-medium leading-tight">{{ tour.title }}</span>
                            <span
                                class="inline-flex items-center rounded-full border px-1.5 py-0.5 text-[10px] font-medium shrink-0"
                            >
                                {{ tour.steps.length }} langkah
                            </span>
                        </div>
                        <p class="text-xs text-muted-foreground line-clamp-2 leading-relaxed">
                            {{ tour.description }}
                        </p>
                    </div>
                    <Play
                        class="h-3.5 w-3.5 shrink-0 mt-1 text-muted-foreground opacity-0 transition-opacity group-hover:opacity-100"
                    />
                </button>
            </div>

            <p class="text-xs text-muted-foreground text-center pt-2 border-t">
                Tekan
                <kbd class="pointer-events-none inline-flex h-5 select-none items-center gap-1 rounded border px-1.5 font-mono text-[10px] font-medium">
                    Esc
                </kbd>
                atau klik di luar area highlight untuk menghentikan tur kapan saja.
            </p>
        </DialogContent>
    </Dialog>
</template>
