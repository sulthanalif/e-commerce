import { onUnmounted, ref } from 'vue';

/**
 * Polling yang hemat server.
 *
 * - Jeda melebar saat sepi: 4 detik, lalu 10 detik setelah 1 menit tanpa perubahan,
 *   lalu 30 detik setelah 5 menit. `fixedMs` mematikan pelebaran (dipakai badge).
 * - Berhenti total saat tab disembunyikan, langsung jalan lagi saat tab aktif.
 * - `task` mengembalikan true kalau ada perubahan, supaya jeda kembali cepat.
 * - Tidak pernah ada dua request yang berjalan bersamaan.
 */
export function usePolling(task: () => Promise<boolean>, fixedMs?: number, backgroundMs?: number) {
    const failing = ref(false);
    let timer: ReturnType<typeof setTimeout> | undefined;
    let active = false;
    let running = false;
    let lastChange = Date.now();

    const delay = () => {
        if (fixedMs) return fixedMs;
        const idle = Date.now() - lastChange;
        if (idle < 60_000) return 4_000;
        if (idle < 300_000) return 10_000;
        return 30_000;
    };

    const schedule = () => {
        clearTimeout(timer);
        if (!active) return;
        if (document.hidden) {
            if (backgroundMs) timer = setTimeout(run, backgroundMs);
            return;
        }
        timer = setTimeout(run, delay());
    };

    const run = async () => {
        if (running) return;
        running = true;
        try {
            if (await task()) lastChange = Date.now();
            failing.value = false;
        } catch {
            failing.value = true;
        } finally {
            running = false;
            schedule();
        }
    };

    const onVisibility = () => {
        if (!active) return;
        clearTimeout(timer);
        if (!document.hidden) {
            run();
        } else if (backgroundMs) {
            timer = setTimeout(run, backgroundMs);
        }
    };
    document.addEventListener('visibilitychange', onVisibility);

    const start = (immediate = false) => {
        active = true;
        lastChange = Date.now();
        if (immediate) run();
        else schedule();
    };

    const stop = () => {
        active = false;
        clearTimeout(timer);
    };

    /** Ada aktivitas (kirim pesan, buka thread): kembali ke jeda tercepat dan cek sekarang. */
    const bump = () => {
        lastChange = Date.now();
        if (active) run();
    };

    onUnmounted(() => {
        stop();
        document.removeEventListener('visibilitychange', onVisibility);
    });

    return { start, stop, bump, failing };
}
