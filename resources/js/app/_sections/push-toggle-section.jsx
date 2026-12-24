import React, { useEffect, useState } from "react";
import { BellIcon, BellSlashIcon } from "@heroicons/react/24/outline";
import { message } from "antd";
import {
    disablePush,
    enablePush,
    getCurrentSubscription,
    isIosNotInstalled,
    isPushSupported,
    registerServiceWorker,
} from "@/app/lib/push-subscription";

export default function PushToggleSection() {
    const [pushOn, setPushOn] = useState(false);
    const [busy, setBusy] = useState(false);

    useEffect(() => {
        if (!isPushSupported()) return;
        registerServiceWorker()
            .then(getCurrentSubscription)
            .then((sub) =>
                setPushOn(Boolean(sub) && Notification.permission === "granted")
            )
            .catch(() => {});
    }, []);

    const toggle = async () => {
        if (!isPushSupported()) {
            message.warning(
                isIosNotInstalled()
                    ? "On iPhone/iPad, tap Share > Add to Home Screen, then open the app from your Home Screen."
                    : "This browser does not support push notifications."
            );
            return;
        }

        setBusy(true);
        try {
            if (pushOn) {
                await disablePush();
                setPushOn(false);
                message.success("Phone notifications turned off.");
            } else {
                await enablePush();
                setPushOn(true);
                message.success("Phone notifications turned on.");
            }
        } catch (e) {
            message.error(e.message || "Could not update notifications.");
        } finally {
            setBusy(false);
        }
    };

    const Icon = pushOn ? BellIcon : BellSlashIcon;
    const label = pushOn
        ? "Phone notifications on (tap to turn off)"
        : "Phone notifications off (tap to turn on)";

    return (
        <button
            type="button"
            onClick={toggle}
            disabled={busy}
            title={label}
            aria-label={label}
            className={`-m-1.5 p-1.5 disabled:opacity-50 ${
                pushOn ? "text-green-600" : "text-gray-400 hover:text-gray-600"
            }`}
        >
            <Icon aria-hidden="true" className="size-6" />
        </button>
    );
}
