import Echo from 'laravel-echo';
import Pusher from 'pusher-js';
import { onUnmounted, ref } from 'vue';

export function useChatRealtime(pusherConfig?: { enabled: boolean; key: string; cluster?: string }) {
    const isPusherActive = ref(false);
    const connectionState = ref<string>('disconnected');
    let echo: Echo<'pusher'> | null = null;

    if (
        typeof window !== 'undefined' &&
        pusherConfig?.enabled &&
        pusherConfig.key
    ) {
        (window as any).Pusher = Pusher;

        try {
            echo = new Echo({
                broadcaster: 'pusher',
                key: pusherConfig.key,
                cluster: pusherConfig.cluster || 'ap1',
                forceTLS: true,
            });

            const pusherClient = (echo.connector as any).pusher;

            if (pusherClient) {
                pusherClient.connection.bind('state_change', (states: { previous: string; current: string }) => {
                    connectionState.value = states.current;
                    isPusherActive.value = states.current === 'connected';
                });

                if (pusherClient.connection.state === 'connected') {
                    isPusherActive.value = true;
                    connectionState.value = 'connected';
                }
            }
        } catch (e) {
            console.warn('Gagal menginisialisasi Pusher:', e);
            isPusherActive.value = false;
        }
    }

    const listenInbox = (callback: (data: any) => void) => {
        if (!echo) return null;
        return echo.private('chat.inbox').listen('.message.sent', callback);
    };

    const listenSession = (sessionId: string, callback: (data: any) => void) => {
        if (!echo) return null;
        return echo.private(`chat.session.${sessionId}`).listen('.message.sent', callback);
    };

    const leaveSession = (sessionId: string) => {
        if (!echo) return;
        echo.leave(`chat.session.${sessionId}`);
    };

    const cleanup = () => {
        if (echo) {
            echo.disconnect();
            echo = null;
        }
        isPusherActive.value = false;
    };

    onUnmounted(() => {
        cleanup();
    });

    return {
        echo,
        isPusherActive,
        connectionState,
        listenInbox,
        listenSession,
        leaveSession,
        cleanup,
    };
}
