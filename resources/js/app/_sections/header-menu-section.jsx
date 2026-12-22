import {
    Menu,
    MenuButton,
    MenuItem,
    MenuItems,
    Transition,
} from "@headlessui/react";
import { ChevronDownIcon } from "@heroicons/react/24/outline";
import { Link } from "@inertiajs/react";
import React, { Fragment, useEffect, useState } from "react";
import { useSelector } from "react-redux";
import { message } from "antd";
import {
    disablePush,
    enablePush,
    getCurrentSubscription,
    isIosNotInstalled,
    isPushSupported,
    registerServiceWorker,
} from "@/app/lib/push-subscription";

export default function HeaderMenuSection({ userNavigation }) {
    const {user}=useSelector((store)=>store.accounts);
    const [pushOn, setPushOn] = useState(false);

    useEffect(() => {
        if (!isPushSupported()) return;
        registerServiceWorker()
            .then(getCurrentSubscription)
            .then((sub) => setPushOn(Boolean(sub) && Notification.permission === "granted"))
            .catch(() => {});
    }, []);

    const togglePush = async () => {
        if (!isPushSupported()) {
            message.warning(
                isIosNotInstalled()
                    ? "On iPhone/iPad, tap Share > Add to Home Screen, then open the app from your Home Screen."
                    : "This browser does not support push notifications."
            );
            return;
        }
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
        }
    };

    return (
        <Menu as="div" className="relative">
            <MenuButton className="-m-1.5 flex items-center p-1.5">
                <span className="sr-only">Open user menu</span>
                {/* <img
                    alt=""
                    src="https://images.unsplash.com/photo-1472099645785-5658abf4ff4e?ixlib=rb-1.2.1&ixid=eyJhcHBfaWQiOjEyMDd9&auto=format&fit=facearea&facepad=2&w=256&h=256&q=80"
                    className="size-8 rounded-full bg-gray-50"
                /> */}
                <span className="hidden lg:flex lg:items-center">
                    <span
                        aria-hidden="true"
                        className="ml-4 text-sm/6 font-semibold text-gray-900"
                    >
                        {user.name??'Unknown User'}
                    </span>
                    <ChevronDownIcon
                        aria-hidden="true"
                        className="ml-2 size-5 text-gray-400"
                    />
                </span>
            </MenuButton>

            <Transition
                as={Fragment}
                enter="transition ease-out duration-300"
                enterFrom="transform opacity-0 scale-95"
                enterTo="transform opacity-100 scale-100"
                leave="transition ease-in duration-300"
                leaveFrom="transform opacity-100 scale-100"
                leaveTo="transform opacity-0 scale-95"
            >
                <MenuItems className="absolute right-0 z-10 mt-2.5 w-56 origin-top-right rounded-md bg-white py-2 shadow-lg ring-1 ring-gray-900/5 focus:outline-none">
                    <MenuItem>
                        <button
                            type="button"
                            onClick={togglePush}
                            className="block w-full px-3 py-1 text-left text-sm leading-6 text-gray-900 data-[focus]:bg-gray-50"
                        >
                            {pushOn ? "Turn off phone notifications" : "Turn on phone notifications"}
                        </button>
                    </MenuItem>
                    <MenuItem>
                        <a className="block px-3 py-1 text-sm leading-6 text-gray-900 data-[focus]:bg-gray-50">
                            Settings
                        </a>
                    </MenuItem>
                    <MenuItem>
                        <Link
                            method="post"
                            as="button"
                            href={route("logout")}
                            className="block px-3 py-1 text-sm leading-6 text-gray-900 data-[focus]:bg-gray-50"
                        >
                            Logout
                        </Link>
                    </MenuItem>
                </MenuItems>
            </Transition>
        </Menu>
    );
}
