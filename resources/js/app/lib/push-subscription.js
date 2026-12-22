import axios from "axios";

const urlBase64ToUint8Array = (base64) => {
    const padded = (base64 + "=".repeat((4 - (base64.length % 4)) % 4))
        .replace(/-/g, "+")
        .replace(/_/g, "/");
    return Uint8Array.from(atob(padded), (c) => c.charCodeAt(0));
};

export const isPushSupported = () =>
    "serviceWorker" in navigator && "PushManager" in window && "Notification" in window;

// iOS only exposes push to web apps added to the Home Screen.
export const isIosNotInstalled = () =>
    /iphone|ipad|ipod/i.test(navigator.userAgent) &&
    !window.navigator.standalone &&
    !window.matchMedia("(display-mode: standalone)").matches;

export const registerServiceWorker = () =>
    navigator.serviceWorker.register("/sw.js");

export async function getCurrentSubscription() {
    if (!isPushSupported()) return null;
    const registration = await navigator.serviceWorker.ready;
    return registration.pushManager.getSubscription();
}

// Must be called from a user gesture (required by iOS/Safari).
export async function enablePush() {
    const permission = await Notification.requestPermission();
    if (permission !== "granted") {
        throw new Error("Notification permission was not granted.");
    }

    const registration = await registerServiceWorker();
    await navigator.serviceWorker.ready;

    const subscription =
        (await registration.pushManager.getSubscription()) ||
        (await registration.pushManager.subscribe({
            userVisibleOnly: true,
            applicationServerKey: urlBase64ToUint8Array(
                import.meta.env.VITE_VAPID_PUBLIC_KEY
            ),
        }));

    await axios.post("/api/push-subscriptions", subscription.toJSON());
    return subscription;
}

export async function disablePush() {
    const subscription = await getCurrentSubscription();
    if (!subscription) return;

    await axios.post("/api/push-subscriptions/delete", {
        endpoint: subscription.endpoint,
    });
    await subscription.unsubscribe();
}
