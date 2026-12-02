/**
 * Helper notifikasi chat: suara denting (chime) via Web Audio API,
 * kedip judul tab, dan pop-up Windows/macOS/Android Desktop Notification.
 */

let audioCtx: AudioContext | null = null;
let titleInterval: ReturnType<typeof setInterval> | null = null;
let cachedOriginalTitle = '';

function getAudioContext(): AudioContext | null {
    if (typeof window === 'undefined') return null;
    if (!audioCtx) {
        const AudioContextClass = window.AudioContext || (window as any).webkitAudioContext;
        if (AudioContextClass) {
            audioCtx = new AudioContextClass();
        }
    }
    if (audioCtx && audioCtx.state === 'suspended') {
        audioCtx.resume().catch(() => {});
    }
    return audioCtx;
}

/**
 * Mainkan suara denting 2-nada (587Hz -> 880Hz) murni dengan Web Audio API sintetis.
 * Tidak butuh file mp3 eksternal, 0 byte download, tidak terpengaruh lag jaringan.
 */
export async function playNotificationChime(): Promise<void> {
    if (typeof window === 'undefined') return;
    if (localStorage.getItem('chat_sound_enabled') === 'false') return;

    try {
        const ctx = getAudioContext();
        if (!ctx) return;

        if (ctx.state === 'suspended') {
            await ctx.resume().catch(() => {});
        }

        const now = ctx.currentTime;

        // Nada 1: D5 (587.33 Hz)
        const osc1 = ctx.createOscillator();
        const gain1 = ctx.createGain();
        osc1.type = 'sine';
        osc1.frequency.setValueAtTime(587.33, now);
        gain1.gain.setValueAtTime(0.2, now);
        gain1.gain.exponentialRampToValueAtTime(0.001, now + 0.3);
        osc1.connect(gain1);
        gain1.connect(ctx.destination);
        osc1.start(now);
        osc1.stop(now + 0.3);

        // Nada 2: A5 (880 Hz) - nada kedua yang ceria & jernih
        const osc2 = ctx.createOscillator();
        const gain2 = ctx.createGain();
        osc2.type = 'sine';
        osc2.frequency.setValueAtTime(880, now + 0.1);
        gain2.gain.setValueAtTime(0.25, now + 0.1);
        gain2.gain.exponentialRampToValueAtTime(0.001, now + 0.5);
        osc2.connect(gain2);
        gain2.connect(ctx.destination);
        osc2.start(now + 0.1);
        osc2.stop(now + 0.5);
    } catch {
        // Abaikan jika diblokir autoplay policy browser
    }
}

/** Kedipkan title tab browser agar menarik perhatian staf saat tab di background. */
export function flashDocumentTitle(message: string): void {
    if (typeof document === 'undefined') return;
    if (titleInterval) clearInterval(titleInterval);

    cachedOriginalTitle = document.title.replace(/^🔔\s*\(\d+\s*pesan\s*baru\)\s*[-|]?\s*/i, '');
    let toggled = false;

    titleInterval = setInterval(() => {
        document.title = toggled ? `🔔 (Pesan Baru!) ${cachedOriginalTitle}` : cachedOriginalTitle;
        toggled = !toggled;
    }, 1000);

    const stopFlashing = () => {
        if (titleInterval) {
            clearInterval(titleInterval);
            titleInterval = null;
        }
        document.title = cachedOriginalTitle;
        window.removeEventListener('focus', stopFlashing);
        document.removeEventListener('click', stopFlashing);
    };

    window.addEventListener('focus', stopFlashing, { once: true });
    document.addEventListener('click', stopFlashing, { once: true });
}

export function isNotificationSupported(): boolean {
    return typeof window !== 'undefined' && 'Notification' in window;
}

export function getNotificationPermission(): NotificationPermission | 'unsupported' {
    if (!isNotificationSupported()) return 'unsupported';
    return Notification.permission;
}

/** Minta izin notifikasi browser (dan aktifkan AudioContext audio) */
export async function requestNotificationPermission(): Promise<NotificationPermission | 'unsupported'> {
    if (!isNotificationSupported()) return 'unsupported';

    // Pancing AudioContext pada gesture klik user agar tidak di-suspend browser
    getAudioContext();

    try {
        const perm = await Notification.requestPermission();
        if (perm === 'granted') {
            await playNotificationChime();
        }
        return perm;
    } catch {
        return 'denied';
    }
}

/**
 * Uji coba memunculkan pop-up notifikasi desktop native browser + bunyikan denting.
 */
export async function showTestNotification(title = 'Uji Coba Notifikasi — Jaya PC Jakarta', body = 'Notifikasi browser dan desktop Anda berfungsi normal.'): Promise<boolean> {
    if (!isNotificationSupported()) return false;

    let perm = Notification.permission;
    if (perm !== 'granted') {
        perm = await requestNotificationPermission();
    }
    if (perm !== 'granted') return false;

    await playNotificationChime();

    try {
        const notif = new Notification(title, {
            body,
            icon: '/images/logo.png',
            badge: '/favicon.ico',
            tag: 'test-notification-' + Date.now(),
        });
        notif.onclick = () => {
            try {
                window.focus();
            } catch {}
            notif.close();
        };
        return true;
    } catch (e) {
        console.warn('Gagal memunculkan Notification pop-up:', e);
        return false;
    }
}

export type NotifyChatOptions = {
    customerName: string;
    body: string;
    sessionId?: string;
    onClick?: () => void;
};

/**
 * Kirim notifikasi lengkap: Audio Chime + Tab Title Flash + Windows/macOS/Android Action Center Pop-up.
 */
export function notifyIncomingChat({ customerName, body, sessionId, onClick }: NotifyChatOptions): void {
    if (typeof window === 'undefined') return;

    // 1. Suara notifikasi
    playNotificationChime();

    // 2. Kedip judul tab browser jika tab sedang di-minimize/background
    if (document.hidden || !document.hasFocus()) {
        flashDocumentTitle(customerName);
    }

    // 3. Pop-up sistem operasi (Windows Action Center / macOS / Android notification bar)
    if (isNotificationSupported() && Notification.permission === 'granted') {
        if (localStorage.getItem('chat_desktop_notif_enabled') === 'false') return;

        try {
            const snippet = body.trim().replace(/\s+/g, ' ');
            const preview = snippet.length > 80 ? snippet.slice(0, 80) + '…' : snippet;

            const notif = new Notification(`Pesan Baru dari ${customerName}`, {
                body: preview || 'Mengirim pesan baru.',
                icon: '/images/logo.png',
                badge: '/favicon.ico',
                tag: sessionId ? `chat-${sessionId}` : 'chat-incoming',
            });

            notif.onclick = () => {
                try {
                    window.focus();
                } catch {}
                if (onClick) onClick();
                notif.close();
            };
        } catch {
            // Abaikan jika browser sandbox menolak
        }
    }
}

export function urlBase64ToUint8Array(base64String: string): Uint8Array {
    const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
    const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
    const rawData = window.atob(base64);
    const outputArray = new Uint8Array(rawData.length);
    for (let i = 0; i < rawData.length; ++i) {
        outputArray[i] = rawData.charCodeAt(i);
    }
    return outputArray;
}

export async function registerServiceWorkerAndPush(vapidPublicKey?: string): Promise<boolean> {
    if (typeof window === 'undefined' || !('serviceWorker' in navigator) || !('PushManager' in window)) {
        return false;
    }

    try {
        await navigator.serviceWorker.register('/sw.js');
        if (!vapidPublicKey) return true;

        const reg = await navigator.serviceWorker.ready;
        let sub = await reg.pushManager.getSubscription();
        if (!sub) {
            sub = await reg.pushManager.subscribe({
                userVisibleOnly: true,
                applicationServerKey: urlBase64ToUint8Array(vapidPublicKey),
            });
        }

        const encoding = (PushManager as any).supportedContentEncodings?.[0] ?? 'aes128gcm';
        const axios = (await import('axios')).default;
        await axios.post('/admin/chat/push-subscriptions', { ...sub.toJSON(), encoding });
        return true;
    } catch (e) {
        console.warn('Gagal mendaftarkan Push Subscription:', e);
        return false;
    }
}
