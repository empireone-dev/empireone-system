self.addEventListener("install", () => self.skipWaiting());
self.addEventListener("activate", (event) => event.waitUntil(self.clients.claim()));

self.addEventListener("push", (event) => {
    const payload = event.data ? event.data.json() : {};

    event.waitUntil(
        self.registration.showNotification(payload.title || "EmpireOne", {
            body: payload.body,
            icon: payload.icon || "/images/E1Icon.webp",
            badge: payload.badge,
            tag: payload.tag,
            renotify: Boolean(payload.tag),
            data: payload.data || {},
        })
    );
});

self.addEventListener("notificationclick", (event) => {
    event.notification.close();
    const target = new URL(event.notification.data?.url || "/", self.location.origin).href;

    event.waitUntil(
        self.clients.matchAll({ type: "window", includeUncontrolled: true }).then((windows) => {
            for (const client of windows) {
                if ("focus" in client) {
                    return client.navigate(target).then((c) => (c || client).focus());
                }
            }
            return self.clients.openWindow(target);
        })
    );
});
