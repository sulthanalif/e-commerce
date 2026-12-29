<script setup lang="ts">
// Anti-bot untuk form register, chat tamu, dan kontak. Pasangannya di server:
// CreateNewUser::rejectBots() dan trait RejectsBots.
// Field-nya ikut terkirim dua cara: lewat `name` (form HTML biasa / <Form> Inertia)
// atau lewat fields() untuk useForm().
import { usePage } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted, ref } from 'vue';

declare global {
    interface Window {
        turnstile?: {
            render: (el: HTMLElement, opts: Record<string, unknown>) => string;
            reset: (id: string) => void;
            remove: (id: string) => void;
        };
    }
}

const siteKey = usePage().props.turnstileSiteKey as string | null;

const honeypot = ref('');
const token = ref('');
const elapsed = ref(0);
const box = ref<HTMLElement | null>(null);
let widgetId: string | null = null;

const openedAt = Date.now();
const tick = setInterval(() => (elapsed.value = Date.now() - openedAt), 500);

let scriptPromise: Promise<void> | null = null;
const loadTurnstile = () =>
    (scriptPromise ??= new Promise((resolve, reject) => {
        if (window.turnstile) return resolve();
        const s = document.createElement('script');
        s.src =
            'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';
        s.async = true;
        s.onload = () => resolve();
        s.onerror = () => reject();
        document.head.appendChild(s);
    }));

onMounted(async () => {
    if (!siteKey || !box.value) return;
    try {
        await loadTurnstile();
    } catch {
        return; // server akan menolak tanpa token, pesannya muncul di error `captcha`
    }
    if (!box.value || !window.turnstile) return;
    widgetId = window.turnstile.render(box.value, {
        sitekey: siteKey,
        language: 'id',
        // Widget normal lebarnya 300px, tidak muat di layar 320px.
        size: box.value.clientWidth < 300 ? 'compact' : 'normal',
        'response-field': false,
        callback: (t: string) => (token.value = t),
        'expired-callback': () => (token.value = ''),
        'error-callback': () => (token.value = ''),
    });
});

onBeforeUnmount(() => {
    clearInterval(tick);
    if (widgetId) window.turnstile?.remove(widgetId);
});

defineExpose({
    fields: () => ({
        _hp: honeypot.value,
        _elapsed: Date.now() - openedAt,
        cf_turnstile: token.value,
    }),
    // Token Turnstile hanya bisa dipakai sekali: setelah submit gagal, minta token baru.
    reset: () => {
        token.value = '';
        if (widgetId) window.turnstile?.reset(widgetId);
    },
});
</script>

<template>
    <div
        aria-hidden="true"
        style="position: absolute; left: -10000px; width: 1px; height: 1px; overflow: hidden"
    >
        <label>
            Website
            <input
                v-model="honeypot"
                type="text"
                name="_hp"
                tabindex="-1"
                autocomplete="off"
            />
        </label>
    </div>
    <input type="hidden" name="_elapsed" :value="elapsed" />
    <input type="hidden" name="cf_turnstile" :value="token" />
    <div v-if="siteKey" ref="box" style="min-height: 65px"></div>
</template>
