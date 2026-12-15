/*
 * Service worker for the WellWise admin. It only shows push notifications and opens the
 * right page when one is tapped; it does not cache anything, so the admin is always current.
 */

self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (event) =>
    event.waitUntil(self.clients.claim()),
);

self.addEventListener('push', (event) => {
    let data = {};

    try {
        data = event.data ? event.data.json() : {};
    } catch {
        data = { body: event.data ? event.data.text() : '' };
    }

    event.waitUntil(
        self.registration.showNotification(data.title || 'WellWise', {
            body: data.body || '',
            icon: data.icon || '/icons/icon-192.png',
            badge: data.badge,
            tag: data.tag,
            renotify: Boolean(data.renotify && data.tag),
            data: data.data || {},
        }),
    );
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();

    const target = new URL(
        (event.notification.data && event.notification.data.url) ||
            '/admin/inbox',
        self.location.origin,
    ).href;

    event.waitUntil(
        self.clients
            .matchAll({ type: 'window', includeUncontrolled: true })
            .then((windows) => {
                const open = windows.find((w) =>
                    w.url.startsWith(self.location.origin),
                );

                if (open) {
                    return open
                        .navigate(target)
                        .then((w) => (w || open).focus());
                }

                return self.clients.openWindow(target);
            }),
    );
});
