<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { AlarmClock } from 'lucide-vue-next';
import { computed, onUnmounted, ref, watch } from 'vue';

interface LoginSchedule {
    ends_at: string;
    warn_minutes: number;
}

const page = usePage();
const schedule = computed(
    () => (page.props as any).loginSchedule as LoginSchedule | null,
);

const now = ref(Date.now());
const timer = window.setInterval(() => (now.value = Date.now()), 1000);
onUnmounted(() => window.clearInterval(timer));

const secondsLeft = computed(() => {
    if (!schedule.value) return null;
    return Math.floor(
        (new Date(schedule.value.ends_at).getTime() - now.value) / 1000,
    );
});

const visible = computed(
    () =>
        secondsLeft.value !== null &&
        secondsLeft.value > 0 &&
        secondsLeft.value <= (schedule.value?.warn_minutes ?? 10) * 60,
);

const countdown = computed(() => {
    const s = secondsLeft.value ?? 0;
    return `${String(Math.floor(s / 60)).padStart(2, '0')}:${String(s % 60).padStart(2, '0')}`;
});

// Logout sendiri begitu jendelanya tutup, biar tidak menunggu klik berikutnya
// baru ditendang middleware di tengah pekerjaan.
const loggingOut = ref(false);
const logoutNow = () => {
    if (loggingOut.value) return;
    loggingOut.value = true;
    router.post('/logout');
};

watch(secondsLeft, (s) => {
    if (s !== null && s <= 0) logoutNow();
});
</script>

<template>
    <div
        v-if="visible"
        role="alert"
        class="fixed inset-x-0 bottom-0 z-50 flex items-center justify-center gap-3 border-t border-amber-300 bg-amber-50 px-4 py-2.5 text-sm text-amber-900 dark:border-amber-700 dark:bg-amber-950 dark:text-amber-100"
    >
        <AlarmClock class="h-4 w-4 shrink-0" />
        <span>
            Jam kerja login berakhir dalam
            <strong class="tabular-nums">{{ countdown }}</strong
            >. Simpan pekerjaanmu — kamu akan otomatis keluar.
        </span>
    </div>
</template>
