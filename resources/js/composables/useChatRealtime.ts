import axios from 'axios';
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';
import { computed, onUnmounted, ref } from 'vue';

export function useChatRealtime(pusherConfig?: { enabled: boolean; key: string; cluster?: string }) {
    const isConnected = ref(false);
    const isInboxSubscribed = ref(false);
    const isPusherActive = computed(() => isConnected.value && isInboxSubscribed.value);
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
                // Pakai axios agar selalu memakai cookie XSRF-TOKEN terbaru (aman setelah login SPA Inertia).
                authorizer: (channel: any) => ({
                    authorize: (socketId: string, callback: (error: Error | null, data: any) => void) => {
                        axios
                            .post('/broadcasting/auth', {
                                socket_id: socketId,
                                channel_name: channel.name,
                            })
                            .then((res) => callback(null, res.data))
                            .catch((err) => callback(err, null));
                    },
                }),
            });

            const pusherClient = (echo.connector as any).pusher;

            if (pusherClient) {
                pusherClient.connection.bind('state_change', (states: { previous: string; current: string }) => {
                    connectionState.value = states.current;
                    isConnected.value = states.current === 'connected';
                    if (states.current !== 'connected') {
                        isInboxSubscribed.value = false;
                    }
                });

                if (pusherClient.connection.state === 'connected') {
                    isConnected.value = true;
                    connectionState.value = 'connected';
                }
            }
        } catch (e) {
            console.warn('Gagal menginisialisasi Pusher:', e);
            isConnected.value = false;
            isInboxSubscribed.value = false;
        }
    }

    const listenInbox = (callback: (data: any) => void) => {
        if (!echo) return null;
        return echo
            .private('chat.inbox')
            .subscribed(() => {
                isInboxSubscribed.value = true;
            })
            .error((err: any) => {
                console.warn('Gagal otorisasi channel private chat.inbox, beralih ke polling:', err);
                isInboxSubscribed.value = false;
            })
            .listen('.message.sent', callback);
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
        isConnected.value = false;
        isInboxSubscribed.value = false;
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
