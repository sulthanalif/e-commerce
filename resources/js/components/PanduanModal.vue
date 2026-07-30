<script setup lang="ts">
import {
    tourList,
    type TourDefinition,
    type TourStep,
} from '@/components/tours/index';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { usePanduan } from '@/composables/usePanduan';
import { router, usePage } from '@inertiajs/vue3';
import type { Driver } from 'driver.js';
import {
    AlarmClock,
    BarChart2,
    Bookmark,
    BookOpen,
    Briefcase,
    Building2,
    CalendarDays,
    ClipboardList,
    Cpu,
    FileText,
    FolderOpen,
    FolderTree,
    Gamepad2,
    Globe,
    Layers,
    LayoutGrid,
    LifeBuoy,
    ListChecks,
    MapPinned,
    MessageSquare,
    Package,
    PackagePlus,
    PanelBottom,
    PcCase,
    Play,
    Search,
    Settings,
    ShieldCheck,
    ShieldOff,
    ShoppingBag,
    Tag,
    ThumbsUp,
    Ticket,
    Wallet,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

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
    ShieldOff,
    Settings,
    MapPinned,
    Bookmark,
    Package,
    Cpu,
    Globe,
    Building2,
    Gamepad2,
    Search,
    Layers,
    ThumbsUp,
    MessageSquare,
    PanelBottom,
    LifeBuoy,
    CalendarDays,
    FolderOpen,
    ListChecks,
    Ticket,
    BookOpen,
    PcCase,
    Wallet,
    AlarmClock,
};

const categoryDefs = [
    { id: 'all', label: 'Semua', icon: MapPinned },
    { id: 'dashboard', label: 'Dashboard', icon: LayoutGrid },
    { id: 'katalog', label: 'Katalog', icon: ShoppingBag },
    { id: 'landingpage', label: 'Halaman Depan', icon: Globe },
    { id: 'blog', label: 'Blog', icon: BookOpen },
    { id: 'karir', label: 'Karir', icon: Briefcase },
    { id: 'transaksi', label: 'Transaksi', icon: ClipboardList },
    { id: 'laporan', label: 'Laporan', icon: BarChart2 },
    { id: 'akses', label: 'Manajemen Akses', icon: ShieldCheck },
    { id: 'setelan', label: 'Setelan', icon: Settings },
];

const selectedCategory = ref<string>('all');

watch(isModalOpen, (open) => {
    if (open) selectedCategory.value = 'all';
});

const userPermissions = computed(
    () =>
        ((page.props.auth as any)?.permissions as Record<string, boolean>) ||
        {},
);

const can = (permission: string | string[]): boolean => {
    if (Array.isArray(permission)) {
        return permission.some((p) => !!userPermissions.value[p]);
    }
    return !!userPermissions.value[permission];
};

const availableTours = computed(() =>
    tourList.filter((t) => !t.permission || can(t.permission)),
);

const filteredTours = computed(() => {
    if (selectedCategory.value === 'all') return availableTours.value;
    return availableTours.value.filter(
        (t) => t.category === selectedCategory.value,
    );
});

const visibleCategories = computed(() =>
    categoryDefs.filter((cat) => {
        if (cat.id === 'all') return true;
        return availableTours.value.some((t) => t.category === cat.id);
    }),
);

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
        overlayColor: 'rgba(0, 0, 0, 0.65)',
        stagePadding: 8,
        stageRadius: 10,
        popoverClass: 'jpc-tour-popover',
        nextBtnText: 'Selanjutnya →',
        prevBtnText: '← Sebelumnya',
        doneBtnText: 'Selesai ✓',
        progressText: 'Langkah {{current}} dari {{total}}',
        smoothScroll: true,
        onPopoverRender: (popover) => {
            const s = (el: HTMLElement, prop: string, val: string) =>
                el.style.setProperty(prop, val, 'important');

            const wrap = popover.wrapper as HTMLElement;
            s(wrap, 'background-color', '#ffffff');
            s(wrap, 'border-radius', '16px');
            s(
                wrap,
                'box-shadow',
                '0 10px 40px -8px rgba(0,0,0,0.22), 0 4px 16px -4px rgba(0,0,0,0.10)',
            );
            s(wrap, 'border', '1px solid #e5e7eb');
            s(wrap, 'padding', '20px');
            s(wrap, 'max-width', '320px');
            s(wrap, 'min-width', '260px');
            s(wrap, 'opacity', '1');
            s(wrap, 'color', '#111827');

            const title = wrap.querySelector(
                '.driver-popover-title',
            ) as HTMLElement | null;
            if (title) {
                s(title, 'font-size', '15px');
                s(title, 'font-weight', '700');
                s(title, 'color', '#111827');
                s(title, 'margin', '0 0 8px 0');
                s(title, 'padding-right', '24px');
                s(title, 'line-height', '1.4');
            }

            const desc = wrap.querySelector(
                '.driver-popover-description',
            ) as HTMLElement | null;
            if (desc) {
                s(desc, 'font-size', '13px');
                s(desc, 'color', '#6b7280');
                s(desc, 'line-height', '1.65');
                s(desc, 'margin', '0');
            }

            const footer = wrap.querySelector(
                '.driver-popover-footer',
            ) as HTMLElement | null;
            if (footer) {
                s(footer, 'margin-top', '16px');
                s(footer, 'padding-top', '12px');
                s(footer, 'border-top', '1px solid #f3f4f6');
                s(footer, 'display', 'flex');
                s(footer, 'align-items', 'center');
                s(footer, 'justify-content', 'space-between');
                s(footer, 'gap', '8px');
            }

            const progress = wrap.querySelector(
                '.driver-popover-progress-text',
            ) as HTMLElement | null;
            if (progress) {
                s(progress, 'font-size', '11px');
                s(progress, 'color', '#9ca3af');
                s(progress, 'font-weight', '500');
            }

            const styleBtn = (btn: HTMLElement | null, isPrimary = false) => {
                if (!btn) return;
                s(btn, 'font-size', '12px');
                s(btn, 'font-weight', '600');
                s(btn, 'padding', '6px 14px');
                s(btn, 'border-radius', '8px');
                s(btn, 'cursor', 'pointer');
                s(btn, 'line-height', '1.4');
                s(btn, 'white-space', 'nowrap');
                if (isPrimary) {
                    s(btn, 'background-color', '#3b82f6');
                    s(btn, 'color', '#ffffff');
                    s(btn, 'border', '1px solid #3b82f6');
                } else {
                    s(btn, 'background-color', '#f9fafb');
                    s(btn, 'color', '#374151');
                    s(btn, 'border', '1px solid #e5e7eb');
                }
            };

            styleBtn(wrap.querySelector('.driver-popover-prev-btn'));
            styleBtn(wrap.querySelector('.driver-popover-next-btn'), true);
            styleBtn(wrap.querySelector('.driver-popover-done-btn'), true);

            const close = wrap.querySelector(
                '.driver-popover-close-btn',
            ) as HTMLElement | null;
            if (close) {
                s(close, 'position', 'absolute');
                s(close, 'top', '12px');
                s(close, 'right', '12px');
                s(close, 'background', 'transparent');
                s(close, 'border', 'none');
                s(close, 'color', '#9ca3af');
                s(close, 'font-size', '18px');
                s(close, 'cursor', 'pointer');
                s(close, 'line-height', '1');
                s(close, 'padding', '2px');
            }
        },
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
                                        () =>
                                            runDriver(
                                                steps,
                                                startIndex + idx + 1,
                                            ),
                                        600,
                                    ),
                            });
                        },
                    },
                };
            }

            if (step._clickBeforeNext) {
                return {
                    ...step,
                    popover: {
                        ...step.popover,
                        onNextClick: () => {
                            const el = document.querySelector(
                                step._clickBeforeNext!,
                            ) as HTMLElement | null;
                            el?.click();
                            setTimeout(
                                () => activeDriver?.moveNext(),
                                step._clickDelay ?? 450,
                            );
                        },
                    },
                };
            }

            if (step._navigateByClick) {
                return {
                    ...step,
                    popover: {
                        ...step.popover,
                        onNextClick: () => {
                            activeDriver?.destroy();
                            const selectors = step._navigateByClick!;
                            const interval = step._clickIntervalMs ?? 400;

                            selectors.forEach((selector, i) => {
                                setTimeout(() => {
                                    const el = document.querySelector(
                                        selector,
                                    ) as HTMLElement | null;
                                    el?.click();
                                }, i * interval);
                            });

                            const off = router.on('finish', () => {
                                off();
                                setTimeout(
                                    () =>
                                        runDriver(steps, startIndex + idx + 1),
                                    700,
                                );
                            });
                        },
                    },
                };
            }

            if (step._scrollIntoView) {
                return {
                    ...step,
                    onHighlightStarted: (el: Element | undefined) => {
                        if (el) {
                            el.scrollIntoView({
                                behavior: 'instant' as ScrollBehavior,
                                block: 'center',
                            });
                        }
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
        <DialogContent
            class="flex max-h-[90vh] flex-col overflow-hidden sm:max-w-5xl"
        >
            <DialogHeader class="shrink-0">
                <DialogTitle class="flex items-center gap-2 text-lg">
                    <MapPinned class="h-5 w-5 text-primary" />
                    Panduan Penggunaan Admin Panel
                </DialogTitle>
                <DialogDescription>
                    Pilih kategori menu lalu klik panduan interaktif untuk
                    memulai tur langkah demi langkah.
                </DialogDescription>
            </DialogHeader>

            <!-- Category filter pills -->
            <div
                class="scrollbar-hide -mx-1 flex shrink-0 gap-1.5 overflow-x-auto px-1 pb-1"
            >
                <button
                    v-for="cat in visibleCategories"
                    :key="cat.id"
                    :class="[
                        'inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-medium whitespace-nowrap transition-all',
                        selectedCategory === cat.id
                            ? 'border-primary bg-primary text-primary-foreground shadow-sm'
                            : 'border-border bg-background text-muted-foreground hover:border-primary/50 hover:text-foreground',
                    ]"
                    @click="selectedCategory = cat.id"
                >
                    <component :is="cat.icon" class="h-3 w-3 shrink-0" />
                    {{ cat.label }}
                </button>
            </div>

            <!-- Tour grid (scrollable) -->
            <div class="-mr-1 flex-1 overflow-y-auto pr-1">
                <div
                    v-if="filteredTours.length > 0"
                    class="grid grid-cols-1 gap-3 py-1 sm:grid-cols-2 lg:grid-cols-3"
                >
                    <button
                        v-for="tour in filteredTours"
                        :key="tour.id"
                        class="group flex items-start gap-3 rounded-lg border p-4 text-left transition-all hover:border-primary hover:bg-primary/5 focus-visible:ring-2 focus-visible:ring-primary focus-visible:outline-none"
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
                        <div class="min-w-0 flex-1">
                            <div class="mb-0.5 flex items-center gap-2">
                                <span
                                    class="text-sm leading-tight font-medium"
                                    >{{ tour.title }}</span
                                >
                                <span
                                    class="inline-flex shrink-0 items-center rounded-full border px-1.5 py-0.5 text-[10px] font-medium"
                                >
                                    {{ tour.steps.length }} langkah
                                </span>
                            </div>
                            <p
                                class="line-clamp-2 text-xs leading-relaxed text-muted-foreground"
                            >
                                {{ tour.description }}
                            </p>
                        </div>
                        <Play
                            class="mt-1 h-3.5 w-3.5 shrink-0 text-muted-foreground opacity-0 transition-opacity group-hover:opacity-100"
                        />
                    </button>
                </div>

                <div
                    v-else
                    class="flex flex-col items-center justify-center py-12 text-center"
                >
                    <MapPinned
                        class="mb-3 h-10 w-10 text-muted-foreground/40"
                    />
                    <p class="text-sm text-muted-foreground">
                        Tidak ada panduan tersedia untuk kategori ini.
                    </p>
                </div>
            </div>

            <p
                class="mt-1 shrink-0 border-t pt-2 text-center text-xs text-muted-foreground"
            >
                Tekan
                <kbd
                    class="pointer-events-none inline-flex h-5 items-center gap-1 rounded border px-1.5 font-mono text-[10px] font-medium select-none"
                >
                    Esc
                </kbd>
                atau klik di luar area highlight untuk menghentikan tur kapan
                saja.
            </p>
        </DialogContent>
    </Dialog>
</template>
