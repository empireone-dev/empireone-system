import React, { useEffect, useRef, useState } from "react";
import { useSelector } from "react-redux";
import Layout from "../../layout";
import TicketTableSection from "./../_sections/ticket-table-section";
import store from "@/app/store/store";
import { get_tickets_by_user_thunk } from "@/app/redux/ticket-thunk";
import CreateTicketSection from "./_sections/create-ticket-section";
import FollowUpTicketSection from "./_sections/follow-up-ticket-section";
import FollowUpTicketTableSection from "./_sections/follow-up-ticket-table-section";
import { get_sites_thunk } from "@/app/redux/site-thunk";
import Skeleton from "@/app/_components/skeleton";
import PaginationSection from "../_sections/pagination-section";
import SearchSection from "../_sections/search-section";
import TicketTabsSection from "./_sections/ticket-tabs-section";

const tabs = [
    { key: "regular", label: "Regular Tickets" },
    { key: "follow_up", label: "Follow Up Tickets" },
];

export default function Ticketing() {
    const [loading, setLoading] = useState(true);
    const [activeTab, setActiveTab] = useState(() =>
        new URLSearchParams(window.location.search).get("tab") === "follow_up"
            ? "follow_up"
            : "regular"
    );
    const lastCreated = useSelector((state) => state.followUpTickets.lastCreated);
    const seenCreated = useRef(lastCreated);

    useEffect(() => {
        if (lastCreated !== seenCreated.current) {
            seenCreated.current = lastCreated;
            setActiveTab("follow_up");
        }
    }, [lastCreated]);

    useEffect(() => {
        async function get_data(params) {
            await store.dispatch(get_tickets_by_user_thunk());
            await store.dispatch(get_sites_thunk());
            setLoading(false);
        }
        get_data();
    }, []);
    return (
        <Layout>
            <div className="flex flex-col gap-4 ">
                <div className="flex flex-wrap gap-2">
                    <CreateTicketSection />
                    <FollowUpTicketSection />
                </div>
                <TicketTabsSection
                    tabs={tabs}
                    active={activeTab}
                    onChange={setActiveTab}
                />
                {activeTab === "regular" ? (
                    <div
                        role="tabpanel"
                        id="ticket-panel-regular"
                        aria-labelledby="ticket-tab-regular"
                        className="flex flex-col gap-4"
                    >
                        <SearchSection />
                        {loading ? (
                            <>
                                <Skeleton />
                                <Skeleton />
                                <Skeleton />
                            </>
                        ) : (
                            <TicketTableSection />
                        )}
                        <PaginationSection />
                    </div>
                ) : (
                    <div
                        role="tabpanel"
                        id="ticket-panel-follow_up"
                        aria-labelledby="ticket-tab-follow_up"
                    >
                        <FollowUpTicketTableSection />
                    </div>
                )}
            </div>
        </Layout>
    );
}
