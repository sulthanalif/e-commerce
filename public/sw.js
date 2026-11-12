/**
 * Service Worker untuk Web Push Notification Live Chat Jaya PC
 */

self.addEventListener('install', function (event) {
    self.skipWaiting();
});

self.addEventListener('activate', function (event) {
    event.waitUntil(self.clients.claim());
});

self.addEventListener('push', function (event) {
    if (!event.data) return;

    let payload;
    try {
        payload = event.data.json();
    } catch {
        payload = {
            title: 'Pesan Baru',
            body: event.data.text(),
        };
    }

    const title = payload.title || 'Pesan Baru dari Pelanggan';
    const options = {
        body: payload.body || 'Mengirim pesan baru.',
        icon: payload.icon || '/images/logo.png',
        badge: payload.badge || '/favicon.ico',
        tag: payload.tag || 'chat-notification',
        data: payload.data || { url: '/admin/chat' },
        renotify: true,
    };

    event.waitUntil(self.registration.showNotification(title, options));
});

self.addEventListener('notificationclick', function (event) {
    event.notification.close();

    const targetUrl = event.notification.data?.url || '/admin/chat';

    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (clientList) {
            for (let i = 0; i < clientList.length; i++) {
                const client = clientList[i];
                if (client.url.includes('/admin/chat') && 'focus' in client) {
                    if ('navigate' in client && targetUrl) {
                        client.navigate(targetUrl);
                    }
                    return client.focus();
                }
            }
            if (clients.openWindow) {
                return clients.openWindow(targetUrl);
            }
        })
    );
});
