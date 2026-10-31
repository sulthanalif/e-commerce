<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, onMounted, ref, watch } from 'vue';

interface CheckinStatus {
    streak: number;
    cycle_day: number;
    cycle: number;
    next_points: number;
    days: number[];
}

const page = usePage();
const status = computed(() => (page.props as any).checkinPopup as CheckinStatus | null);
const error = computed(() => (page.props.errors as Record<string, string>)?.checkin);

// "Nanti saja" berlaku sampai besok, per browser. Poin Saya sudah punya kartu check-in sendiri.
const DISMISS_KEY = 'jp-checkin-dismissed';
const today = () => new Date().toLocaleDateString('sv'); // YYYY-MM-DD, tanggal lokal
const dismissedToday = () => {
    try {
        return localStorage.getItem(DISMISS_KEY) === today();
    } catch {
        return false;
    }
};

const dialog = ref<HTMLDialogElement>();
const saving = ref(false);
const fmt = (n: number) => new Intl.NumberFormat('id-ID').format(n);
const days = computed(() => Array.from({ length: status.value?.cycle ?? 0 }, (_, i) => i + 1));
const dayPoints = (d: number) => status.value!.days[d - 1];
const weekTotal = computed(() => status.value?.days.reduce((a, b) => a + b, 0) ?? 0);

const sync = () => {
    const el = dialog.value;
    if (!el) return;
    const show = !!status.value && !dismissedToday() && !page.url.startsWith('/my-points');
    if (show && !el.open) el.showModal();
    if (!show && el.open) el.close();
};
onMounted(sync);
watch(status, sync);

// Esc, klik backdrop, dan "Nanti saja" semua lewat sini.
const dismiss = () => {
    try {
        localStorage.setItem(DISMISS_KEY, today());
    } catch {
        // Storage diblokir: popup muncul lagi di halaman berikutnya, tidak fatal.
    }
    dialog.value?.close();
};

const checkIn = () => {
    saving.value = true;
    // Sukses: flash toast dari layout, dan checkinPopup jadi null sehingga dialog tertutup sendiri.
    router.post('/my-points/checkin', {}, { preserveScroll: true, onFinish: () => (saving.value = false) });
};
</script>

<template>
    <dialog
        ref="dialog"
        class="ckp"
        aria-labelledby="ckp-title"
        @cancel.prevent="dismiss"
        @click.self="dismiss"
    >
        <div v-if="status" class="ckp-body">
            <h2 id="ckp-title" class="ckp-title">Check-in hari ini</h2>
            <p class="ckp-text">
                <template v-if="status.streak > 0">
                    Kamu sudah {{ status.streak }} hari berturut-turut. Check-in sekarang supaya hitungannya tidak mulai dari awal.
                </template>
                <template v-else>
                    Check-in {{ status.cycle }} hari berturut-turut untuk total +{{ fmt(weekTotal) }} poin.
                </template>
            </p>

            <ol class="ckp-days" :aria-label="`Progres ${status.cycle} hari, ${status.cycle_day} hari terisi`">
                <li
                    v-for="d in days"
                    :key="d"
                    :class="['ckp-day', { 'is-done': d <= status.cycle_day, 'is-today': d === status.cycle_day + 1 }]"
                    :aria-current="d === status.cycle_day + 1 ? 'date' : undefined"
                >
                    <span class="ckp-day-num">{{ d }}</span>
                    <span class="ckp-day-pts">+{{ fmt(dayPoints(d)) }}</span>
                </li>
            </ol>

            <p v-if="error" role="alert" class="ckp-error">{{ error }}</p>

            <button type="button" class="ckp-btn" :disabled="saving" @click="checkIn">
                {{ saving ? 'Menyimpan...' : `Check-in +${fmt(status.next_points)} poin` }}
            </button>
            <div class="ckp-foot">
                <button type="button" class="ckp-later" @click="dismiss">Nanti saja</button>
                <Link href="/my-points" class="ckp-link" @click="dialog?.close()">Lihat Poin Saya</Link>
            </div>
        </div>
    </dialog>
</template>

<style scoped>
/* <dialog> bawaan: fokus terkunci di dalam, Esc menutup, dan backdrop tanpa JS tambahan.
   margin: auto ditulis ulang karena reset CSS global menolkan margin, padahal itu yang menengahkan dialog. */
.ckp {
    margin: auto;
    width: min(420px, calc(100% - 32px));
    padding: 0;
    border: 0;
    border-radius: var(--jp-radius-lg);
    box-shadow: 0 8px 24px rgba(30, 58, 138, 0.15);
}
.ckp::backdrop {
    background: rgba(15, 23, 42, 0.5);
}
.ckp-body {
    padding: var(--jp-space-6);
}
.ckp-title {
    margin: 0;
    font-size: var(--jp-text-lg);
    font-weight: 700;
    color: var(--jp-gray-900);
}
.ckp-text {
    margin: var(--jp-space-2) 0 0;
    font-size: var(--jp-text-sm);
    color: var(--jp-gray-600);
}
.ckp-days {
    display: grid;
    grid-template-columns: repeat(7, minmax(0, 1fr));
    gap: 4px;
    list-style: none;
    margin: var(--jp-space-5) 0 0;
    padding: 0;
}
.ckp-day {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 2px;
    padding: var(--jp-space-2) 0;
    border: 1px solid var(--jp-gray-200);
    border-radius: var(--jp-radius-md);
    background: var(--jp-gray-50);
    font-variant-numeric: tabular-nums;
}
.ckp-day-num {
    font-size: var(--jp-text-xs);
    color: var(--jp-gray-600);
}
.ckp-day-pts {
    font-size: var(--jp-text-xs);
    font-weight: 700;
    color: var(--jp-gray-700);
}
.ckp-day.is-done {
    background: var(--jp-primary);
    border-color: var(--jp-primary);
}
.ckp-day.is-done .ckp-day-num,
.ckp-day.is-done .ckp-day-pts {
    color: #fff;
}
/* Satu-satunya aksen oranye: kotak hari ini, yang diisi tombol di bawahnya. */
.ckp-day.is-today {
    border: 2px solid var(--jp-accent);
    background: var(--jp-accent-subtle);
}
.ckp-day.is-today .ckp-day-pts {
    color: #c2410c;
}
.ckp-error {
    margin: var(--jp-space-3) 0 0;
    font-size: var(--jp-text-sm);
    color: #b91c1c;
}
.ckp-btn {
    width: 100%;
    min-height: 48px;
    margin-top: var(--jp-space-5);
    border: 0;
    border-radius: var(--jp-radius-md);
    background: var(--jp-primary);
    color: #fff;
    font-weight: 700;
    cursor: pointer;
}
.ckp-btn:hover:not(:disabled) {
    background: var(--jp-primary-dark);
}
.ckp-btn:disabled {
    background: var(--jp-gray-200);
    color: var(--jp-gray-600);
    cursor: default;
}
.ckp-foot {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: var(--jp-space-2);
}
.ckp-later,
.ckp-link {
    display: inline-flex;
    align-items: center;
    min-height: 44px;
    padding: 0 var(--jp-space-2);
    border: 0;
    background: none;
    font-size: var(--jp-text-sm);
    font-weight: 600;
    color: var(--jp-gray-600);
    cursor: pointer;
    text-decoration: none;
}
.ckp-link {
    color: var(--jp-primary);
}
.ckp-btn:focus-visible,
.ckp-later:focus-visible,
.ckp-link:focus-visible {
    outline: 2px solid var(--jp-primary);
    outline-offset: 2px;
}
</style>
