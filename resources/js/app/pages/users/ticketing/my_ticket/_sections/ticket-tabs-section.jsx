import React from "react";

function classNames(...classes) {
    return classes.filter(Boolean).join(" ");
}

export default function TicketTabsSection({ tabs, active, onChange }) {
    function handleKeyDown(e, index) {
        if (e.key !== "ArrowRight" && e.key !== "ArrowLeft") return;
        e.preventDefault();
        const step = e.key === "ArrowRight" ? 1 : -1;
        const next = tabs[(index + step + tabs.length) % tabs.length];
        onChange(next.key);
        document.getElementById(`ticket-tab-${next.key}`)?.focus();
    }

    return (
        <div className="border-b border-gray-200">
            <nav
                role="tablist"
                aria-label="Ticket types"
                className="-mb-px flex space-x-8"
            >
                {tabs.map((tab, i) => {
                    const isActive = tab.key === active;
                    return (
                        <button
                            key={tab.key}
                            type="button"
                            role="tab"
                            id={`ticket-tab-${tab.key}`}
                            aria-selected={isActive}
                            aria-controls={`ticket-panel-${tab.key}`}
                            tabIndex={isActive ? 0 : -1}
                            onClick={() => onChange(tab.key)}
                            onKeyDown={(e) => handleKeyDown(e, i)}
                            className={classNames(
                                isActive
                                    ? "border-indigo-500 text-indigo-600"
                                    : "border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700",
                                "group inline-flex items-center border-b-2 px-1 py-4 text-sm font-medium"
                            )}
                        >
                            {tab.icon && (
                                <tab.icon
                                    aria-hidden="true"
                                    className="mr-2 -ml-0.5 size-5"
                                />
                            )}
                            <span>{tab.label}</span>
                        </button>
                    );
                })}
            </nav>
        </div>
    );
}
